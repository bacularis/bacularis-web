<?php
/*
 * Bacularis - Bacula web interface
 *
 * Copyright (C) 2021-2026 Marcin Haba
 *
 * The main author of Bacularis is Marcin Haba, with contributors, whose
 * full list can be found in the AUTHORS file.
 *
 * You may use this file and others of this release according to the
 * license defined in the LICENSE file, which includes the Affero General
 * Public License, v3.0 ("AGPLv3") and some additional permissions and
 * terms pursuant to its AGPLv3 Section 7.
 */

namespace Bacularis\Web\Portlets;

use Bacularis\Common\Modules\AuditLog;
use Bacularis\Common\Modules\Miscellaneous;
use Bacularis\Common\Portlets\PortletTemplate;
use Bacularis\Web\Modules\JobSettings as JobSettingsModule;
use Bacularis\Web\Modules\WebUserRoles;
use Prado\Prado;
use Prado\Web\UI\ActiveControls\TCallback;
use Prado\Web\UI\ActiveControls\TCallbackEventParameter;

/**
 * Edit additional settings of a configured Bacula job.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Control
 */
class JobSettingsEditor extends PortletTemplate
{
	private const CONTEXT = 'JobSettingsContext';

	/**
	 * Read effective values for an accessible job.
	 *
	 * @param TCallback $sender callback source
	 * @param TCallbackEventParameter $param callback parameters
	 */
	public function openSettings(TCallback $sender, TCallbackEventParameter $param): void
	{
		try {
			$this->setViewState(self::CONTEXT, null);
			$job = $param->getCallbackParameter();
			if (!is_string($job) || trim($job) === '') {
				throw new \InvalidArgumentException('Invalid job name.');
			}
			$context = $this->getContext($job);
			$settings = $this->getModule('job_settings')->getEffectiveJobSettings(
				$context['host'],
				$context['director'],
				$context['job']
			);
			$this->setViewState(self::CONTEXT, $context);
			$client_settings = array_map('strval', $settings);
			$this->reply('loaded_cb', [['context' => $context, 'settings' => $client_settings]]);
		} catch (\Exception $e) {
			$this->replyError($e);
		}
	}

	/**
	 * Copy current global settings into the editor without saving.
	 *
	 * @param TCallback $sender callback source
	 * @param TCallbackEventParameter $param callback parameters
	 */
	public function resetSettings(TCallback $sender, TCallbackEventParameter $param): void
	{
		try {
			$this->getEditingContext();
			$settings = $this->getModule('job_settings')->getGlobalSettings();
			$client_settings = array_map('strval', $settings);
			$this->reply('reset_cb', [$client_settings]);
		} catch (\Exception $e) {
			$this->replyError($e);
		}
	}

	/**
	 * Save the three concrete values shown in the editor.
	 *
	 * @param object $sender save button
	 * @param null|object $param event parameters
	 */
	public function saveSettings(object $sender, ?object $param): void
	{
		try {
			$context = $this->getEditingContext();
			if (!$this->getPage()->IsValid) {
				throw new \InvalidArgumentException('Invalid Job Settings values.');
			}
			$settings = [
				JobSettingsModule::SETTING_OPTIONS['freshness_max_age'] => $this->FreshnessMaxAge->getValue(),
				JobSettingsModule::SETTING_OPTIONS['freshness_warning'] => $this->FreshnessWarning->getValue(),
				JobSettingsModule::SETTING_OPTIONS['freshness_notice'] => $this->FreshnessNotice->getValue()
			];
			$module = $this->getModule('job_settings');
			$result = $module->setJobSettings(
				$context['host'],
				$context['director'],
				$context['job'],
				$settings
			);
			if (!$result) {
				throw new \RuntimeException('Unable to save Job Settings.');
			}
			$audit = $this->getModule('audit');
			$action = sprintf(
				'Save Job Settings for job %s on API host %s and Director %s',
				$context['job'],
				$context['host'],
				$context['director']
			);
			$audit->audit(
				AuditLog::TYPE_INFO,
				AuditLog::CATEGORY_APPLICATION,
				$action
			);
			$this->reply('saved_cb', []);
		} catch (\Exception $e) {
			$this->replyError($e);
		}
	}

	/**
	 * Check current role, API host, Director and configured job resource.
	 *
	 * @param string $job configured job name
	 * @return array trusted resource context
	 */
	private function getContext(string $job): array
	{
		if (!$this->getPage()->User->isInRole(WebUserRoles::ADMIN)) {
			throw new \RuntimeException('Access denied.');
		}
		$host = $this->getPage()->User->getDefaultAPIHost();
		$session = $this->getApplication()->getSession();
		$director = $session->contains('director') ? $session->itemAt('director') : null;
		if (!is_string($host) || $host === '' || !is_string($director) || $director === '') {
			throw new \RuntimeException('Invalid Job Settings resource context.');
		}
		$api = $this->getModule('api');
		$directors = $api->get(['directors'], $host, false);
		if (($directors->error ?? null) !== 0 || !is_array($directors->output ?? null)) {
			throw new \RuntimeException('Unable to load Directors.');
		}
		if (!in_array($director, $directors->output, true)) {
			throw new \RuntimeException('Director is not available on the selected API host.');
		}
		$jobs = $api->get(['jobs', 'show', '?output=json'], $host, false);
		if (($jobs->error ?? null) !== 0 || !is_array($jobs->output ?? null)) {
			throw new \RuntimeException('Unable to load jobs.');
		}
		foreach ($jobs->output as $resource) {
			if (!is_object($resource) || !is_string($resource->name ?? null)) {
				continue;
			}
			if ($resource->name === $job) {
				$type = $resource->jobtype ?? null;
				if (!is_string($type) && !is_int($type)) {
					throw new \RuntimeException('Invalid job type.');
				}
				$type_text = (string) $type;
				$misc = $this->getModule('misc');
				if ($type_text === '' || !$misc->isValidInteger($type_text)) {
					throw new \RuntimeException('Invalid job type.');
				}
				return [
					'host' => $host,
					'director' => $director,
					'job' => $job,
					'backup' => $type_text === Miscellaneous::BACKUP_JOB_TYPE_NUM
				];
			}
		}
		throw new \RuntimeException('Job is not available.');
	}

	/**
	 * Verify that the editor still targets the originally opened resource.
	 *
	 * @return array trusted resource context
	 */
	private function getEditingContext(): array
	{
		$opened = $this->getViewState(self::CONTEXT);
		if (!is_array($opened) || !is_string($opened['job'] ?? null)) {
			$this->setViewState(self::CONTEXT, null);
			throw new \RuntimeException('Open Job settings again.');
		}
		$host = $this->getPage()->User->getDefaultAPIHost();
		$session = $this->getApplication()->getSession();
		$director = $session->contains('director') ? $session->itemAt('director') : null;
		if ($host !== $opened['host'] || $director !== $opened['director']) {
			$this->setViewState(self::CONTEXT, null);
			throw new \RuntimeException('API host or Director changed. Open Job settings again.');
		}
		try {
			$current = $this->getContext($opened['job']);
		} catch (\RuntimeException $e) {
			$lost = [
				'Access denied.',
				'Invalid Job Settings resource context.',
				'Director is not available on the selected API host.',
				'Job is not available.',
				'Invalid job type.'
			];
			if (in_array($e->getMessage(), $lost, true)) {
				$this->setViewState(self::CONTEXT, null);
			}
			throw $e;
		}
		if ($current !== $opened) {
			$this->setViewState(self::CONTEXT, null);
			throw new \RuntimeException('Job context changed. Open Job settings again.');
		}
		return $current;
	}

	/**
	 * Send a response to this portlet instance.
	 *
	 * @param string $method JavaScript callback method
	 * @param array $arguments callback arguments
	 */
	private function reply(string $method, array $arguments): void
	{
		$id = $this->getClientID();
		$client = $this->getPage()->getCallbackClient();
		$client->callClientFunction('oJobSettingsEditor_' . $id . '.' . $method, $arguments);
	}

	/**
	 * Return a localized error message to the editor.
	 *
	 * @param \Exception $error operation failure
	 */
	private function replyError(\Exception $error): void
	{
		$reason = $error->getMessage();
		$message = Prado::localize($reason);
		$context = $this->getViewState(self::CONTEXT);
		$this->reply('error_cb', [$message, is_array($context)]);
	}
}
