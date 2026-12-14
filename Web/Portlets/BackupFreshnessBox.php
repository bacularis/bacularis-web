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

use Bacularis\Common\Modules\Miscellaneous;
use Bacularis\Common\Portlets\WebDataJobTemplate;
use Bacularis\Web\Modules\JobSettings;
use Bacularis\Web\Modules\WebUserRoles;
use Prado\Prado;

/**
 * Assess accessible, enabled backup jobs assigned to enabled clients.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Control
 */
class BackupFreshnessBox extends WebDataJobTemplate
{
	/**
	 * Allow automatic refresh only while the assessment is enabled.
	 *
	 * @return bool automatic refresh flag
	 */
	public function getAutoRefresh(): bool
	{
		$config = $this->getModule('web_config');
		return $config->isJobFreshnessEnabled() && parent::getAutoRefresh();
	}

	/**
	 * Check whether the current user can edit Job Settings.
	 *
	 * @return bool administrator role
	 */
	public function getSettingsEditorAllowed(): bool
	{
		return $this->User->isInRole(WebUserRoles::ADMIN);
	}

	/**
	 * Check whether this user can open Application settings.
	 *
	 * @return bool page access
	 */
	public function getApplicationSettingsAllowed(): bool
	{
		$users = $this->getModule('users');
		return $users->isPageAllowed($this->User, 'ApplicationSettings');
	}

	/**
	 * Return the Job freshness section URL.
	 *
	 * @return string Job freshness section URL
	 */
	public function getFeaturesURL(): string
	{
		$url = $this->Service->constructUrl('ApplicationSettings');
		return $url . '#job_settings';
	}

	/**
	 * Freeze the context shown by this page for callback response checks.
	 *
	 * @return string JSON encoded API host and Director
	 */
	public function getInitialContextJSON(): string
	{
		$session = $this->getApplication()->getSession();
		$director = $session->contains('director') ? $session->itemAt('director') : null;
		$context = [
			'host' => $this->User->getDefaultAPIHost(),
			'director' => $director
		];
		return Miscellaneous::json_value($context);
	}

	/**
	 * Fetch the three bulk data sources in the current verified context.
	 */
	protected function loadData(): void
	{
		$config = $this->getModule('web_config');
		if (!$config->isJobFreshnessEnabled()) {
			$this->reply(['disabled' => true]);
			return;
		}
		$context = $this->getContext();
		if (is_null($context)) {
			$message = Prado::localize('Unable to verify backup freshness context.');
			$this->showDataError($message);
			return;
		}
		$api = $this->getModule('api');
		try {
			$jobs = $api->get(['jobs', 'show', '?output=json'], $context['host'], false, true);
			if (($jobs->error ?? null) !== 0 || !is_array($jobs->output ?? null)) {
				$message = Prado::localize('Unable to load backup jobs.');
				$this->showDataError($message);
				return;
			}
			$clients = $api->get(['clients', 'show', '?output=json'], $context['host'], false, true);
			if (($clients->error ?? null) !== 0 || !is_array($clients->output ?? null)) {
				$message = Prado::localize('Unable to load clients.');
				$this->showDataError($message);
				return;
			}
			$data = $this->prepareJobs($jobs->output, $clients->output, $context);
			if (is_null($data)) {
				$message = Prado::localize('Incomplete backup freshness data.');
				$this->showDataError($message);
				return;
			}
			$data['history'] = [];
			$needs_history = false;
			foreach ($data['jobs'] as $job) {
				if (($job['settings']['freshness_max_age'] ?? 0) > 0) {
					$needs_history = true;
					break;
				}
			}
			if ($needs_history) {
				$data['history'] = null;
				try {
					$latest = $api->get(['jobs', 'latest', '?type=B&jobstatus=T'], $context['host'], false);
					if (($latest->error ?? null) === 0 && is_array($latest->output ?? null)) {
						$data['history'] = $latest->output;
					}
				} catch (\Exception $e) {
					// An unavailable history is not proof of no successful execution.
				}
			}
			$this->reply($data);
		} catch (\Exception $e) {
			$message = Prado::localize('Unable to load backup freshness data.');
			$this->showDataError($message);
		}
	}

	/**
	 * Verify the API host and Director before reading settings and history.
	 *
	 * @return null|array verified resource context
	 */
	private function getContext(): ?array
	{
		$host = $this->User->getDefaultAPIHost();
		$session = $this->getApplication()->getSession();
		$director = $session->contains('director') ? $session->itemAt('director') : null;
		if (!is_string($host) || $host === '' || !is_string($director) || $director === '') {
			return null;
		}
		$api = $this->getModule('api');
		try {
			$directors = $api->get(['directors'], $host, false);
		} catch (\Exception $e) {
			return null;
		}
		if (($directors->error ?? null) !== 0 || !is_array($directors->output ?? null) ||
			!in_array($director, $directors->output, true)) {
			return null;
		}
		return ['host' => $host, 'director' => $director];
	}

	/**
	 * Select backup jobs whose enabled client is visible to this user.
	 *
	 * @param array $jobs configured Job resources
	 * @param array $clients configured Client resources
	 * @param array $context verified API host and Director
	 * @return null|array data for the shared JavaScript assessment
	 */
	private function prepareJobs(array $jobs, array $clients, array $context): ?array
	{
		$client_enabled = [];
		foreach ($clients as $client) {
			if (!is_object($client) || !is_string($client->name ?? null) || $client->name === '' ||
				key_exists($client->name, $client_enabled)) {
				return null;
			}
			$enabled = self::parseEnabled($client->enabled ?? null);
			if (is_null($enabled)) {
				return null;
			}
			$client_enabled[$client->name] = $enabled;
		}
		$eligible = [];
		$excluded = 0;
		$unconfirmed = 0;
		$misc = $this->getModule('misc');
		$settings = $this->getModule('job_settings');
		$settings_error = false;
		try {
			$settings->getGlobalSettings();
		} catch (\Exception $e) {
			$settings = null;
			$settings_error = true;
		}
		foreach ($jobs as $job) {
			if (!is_object($job)) {
				return null;
			}
			$type = $job->jobtype ?? null;
			if (!is_string($type) && !is_int($type)) {
				return null;
			}
			$type_text = (string) $type;
			if (!$misc->isValidInteger($type_text)) {
				return null;
			}
			if ($type_text !== Miscellaneous::BACKUP_JOB_TYPE_NUM) {
				continue;
			}
			if (!is_string($job->name ?? null) || $job->name === '') {
				return null;
			}
			$enabled = self::parseEnabled($job->enabled ?? null);
			if (is_null($enabled)) {
				return null;
			}
			if (!$enabled) {
				$excluded++;
				continue;
			}
			$client = $job->client ?? null;
			if (!is_string($client) || $client === '' || !key_exists($client, $client_enabled)) {
				$unconfirmed++;
				continue;
			}
			if (!$client_enabled[$client]) {
				$excluded++;
				continue;
			}
			$effective = null;
			if ($settings) {
				try {
					$effective = $settings->getEffectiveJobSettings(
						$context['host'],
						$context['director'],
						$job->name
					);
					$effective = array_intersect_key($effective, JobSettings::SETTING_OPTIONS);
				} catch (\Exception $e) {
					// Unknown is different from an intentionally disabled maximum age.
					$settings_error = true;
				}
			}
			$eligible[] = [
				'job' => $job->name,
				'client' => $client,
				'fileset' => is_string($job->fileset ?? null) ? $job->fileset : null,
				'type' => 'B',
				'settings' => $effective
			];
		}
		return [
			'context' => $context,
			'jobs' => $eligible,
			'excluded' => $excluded,
			'unconfirmed' => $unconfirmed,
			'settings_error' => $settings_error
		];
	}

	/**
	 * Interpret the Director's numeric Enabled field.
	 *
	 * @param mixed $value Enabled value
	 * @return null|bool known state, otherwise null
	 */
	private static function parseEnabled($value): ?bool
	{
		if ($value === 1 || $value === '1') {
			return true;
		}
		if ($value === 0 || $value === '0') {
			return false;
		}
		return null;
	}

	/**
	 * Send data to this specific portlet instance.
	 *
	 * @param array $data portlet data
	 */
	private function reply(array $data): void
	{
		$id = $this->getClientID();
		$client = $this->getPage()->getCallbackClient();
		$client->callClientFunction('oBackupFreshnessBox_' . $id . '.update_cb', [$data]);
	}
}
