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
use Prado\Prado;

/**
 * Assess visible Restore Verification results for configured backup jobs.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Control
 */
class RestoreVerificationBox extends WebDataJobTemplate
{
	/**
	 * Return the initially selected API host and Director to callback code.
	 *
	 * @return string JSON encoded context
	 */
	public function getInitialContextJSON(): string
	{
		$session = $this->getApplication()->getSession();
		$director = $session->contains('director') ? $session->itemAt('director') : null;
		$context = ['host' => $this->User->getDefaultAPIHost(), 'director' => $director];
		return Miscellaneous::json_value($context);
	}

	/**
	 * Check access to catalog job details.
	 *
	 * @return bool page access
	 */
	public function getJobViewAllowed(): bool
	{
		$users = $this->getModule('users');
		return $users->isPageAllowed($this->User, 'JobView');
	}

	/**
	 * Return a URL template accepted by the numeric JobView route.
	 *
	 * @return string JSON encoded URL template
	 */
	public function getJobViewURLTemplateJSON(): string
	{
		// Use a numeric placeholder to satisfy the JobView URL parameter pattern.
		$params = ['jobid' => 999999999];
		$url = $this->Service->constructUrl('JobView', $params);
		$url = str_replace('999999999', '__BACULARIS_JOBID__', $url);
		return Miscellaneous::json_value($url);
	}

	/**
	 * Load configured jobs, latest points and ACL-filtered test history in bulk.
	 */
	protected function loadData(): void
	{
		$context = $this->getContext();
		if (is_null($context)) {
			$message = Prado::localize('Unable to verify restore verification context.');
			$this->showDataError($message);
			return;
		}
		$api = $this->getModule('api');
		try {
			$jobs = $api->get(['jobs', 'show', '?output=json'], $context['host'], false, true);
			$clients = $api->get(['clients', 'show', '?output=json'], $context['host'], false, true);
			if (($jobs->error ?? null) !== 0 || !is_array($jobs->output ?? null) ||
				($clients->error ?? null) !== 0 || !is_array($clients->output ?? null)) {
				$message = Prado::localize('Unable to load backup jobs or clients.');
				$this->showDataError($message);
				return;
			}
			$configured = $this->prepareJobs($jobs->output, $clients->output);
			if (is_null($configured)) {
				$message = Prado::localize('Incomplete restore verification configuration data.');
				$this->showDataError($message);
				return;
			}
			if (!$configured['jobs']) {
				$this->reply([
					'context' => $context, 'jobs' => [], 'excluded' => $configured['excluded'],
					'unconfirmed' => $configured['unconfirmed'], 'latest' => [], 'verification' => [],
					'history_error' => false, 'older_error' => false, 'older' => [], 'unresolved_names' => []
				]);
				return;
			}
			$latest = $api->get(['jobs', 'latest', '?type=B&jobstatus=T'], $context['host'], false);
			if (($latest->error ?? null) !== 0 || !is_array($latest->output ?? null)) {
				$message = Prado::localize('Unable to load latest backup points.');
				$this->showDataError($message);
				return;
			}
			$history = $this->getModule('restore_verification_history');
			$verification = $history->getLatestResults($context['host']);
			$older = [];
			$unresolved_names = [];
			$older_error = false;
			if (!$verification['load_error']) {
				$misc = $this->getModule('misc');
				$latest_ids = [];
				foreach ($latest->output as $job) {
					$id = is_object($job) ? $misc->parseNonNegativeInteger($job->jobid ?? null) : null;
					if ($id !== null && $id > 0) {
						$latest_ids[$id] = true;
					}
				}
				$names = [];
				$unique_names = [];
				foreach ($configured['jobs'] as $job) {
					$names[$job['job']] = true;
					$unique_names[$job['job']] = key_exists($job['job'], $unique_names) ? null : $job;
				}
				$skip_older = [];
				foreach ($latest->output as $job) {
					$name = is_object($job) ? ($job->name ?? null) : null;
					$current = is_string($name) ? ($unique_names[$name] ?? null) : null;
					$id = is_object($job) ? $misc->parseNonNegativeInteger($job->jobid ?? null) : null;
					if ($current && $id !== null && ($job->type ?? null) === 'B' &&
						($job->jobstatus ?? null) === 'T' && isset($verification['results'][$id]) &&
						($job->client ?? null) === $current['client'] &&
						($job->fileset ?? null) === $current['fileset'] &&
						$verification['results'][$id]['status'] !== 'no_tests_found') {
						$skip_older[$name] = true;
					}
				}
				$older_ids = [];
				foreach ($verification['results'] as $id => $result) {
					if (isset($latest_ids[$id])) {
						continue;
					}
					$name = $result['source_job_name'];
					if (($name === null || isset($names[$name])) && !isset($skip_older[$name])) {
						$older_ids[] = $id;
					}
				}
				foreach (array_chunk($older_ids, 100) as $chunk) {
					$query = '?jobids=' . implode(',', $chunk) . '&type=B&jobstatus=T&limit=0&view=basic';
					try {
						$response = $api->get(['jobs', $query], $context['host'], false);
					} catch (\Exception $e) {
						$older_error = true;
						break;
					}
					if (($response->error ?? null) !== 0 || !is_array($response->output ?? null)) {
						$older_error = true;
						break;
					}
					foreach ($response->output as $source) {
						$id = is_object($source) ? $misc->parseNonNegativeInteger($source->jobid ?? null) : null;
						if ($id !== null && $id > 0 && in_array($id, $chunk, true) &&
							($source->type ?? null) === 'B' && ($source->jobstatus ?? null) === 'T') {
							$older[$id] = [
								'jobid' => $id,
								'type' => $source->type,
								'name' => $source->name ?? null,
								'client' => $source->client ?? null,
								'fileset' => $source->fileset ?? null,
								'jobstatus' => $source->jobstatus,
								'starttime' => $source->starttime ?? null
							];
							$claimed_name = $verification['results'][$id]['source_job_name'];
							if (is_string($claimed_name) && isset($names[$claimed_name]) &&
								(($source->name ?? null) !== $claimed_name ||
								!is_string($source->client ?? null) || $source->client === '' ||
								!is_string($source->fileset ?? null) || $source->fileset === '')) {
								$unresolved_names[$claimed_name] = true;
							}
						}
					}
				}
				foreach ($older_ids as $id) {
					if (!isset($older[$id])) {
						$name = $verification['results'][$id]['source_job_name'];
						if (is_string($name) && isset($names[$name])) {
							$unresolved_names[$name] = true;
						}
					}
				}
			}
			$visible_results = [];
			foreach ($latest_ids ?? [] as $id => $unused) {
				if (isset($verification['results'][$id])) {
					$visible_results[$id] = $verification['results'][$id];
				}
			}
			foreach ($older as $id => $unused) {
				$visible_results[$id] = $verification['results'][$id];
			}
			$this->reply([
				'context' => $context,
				'jobs' => $configured['jobs'],
				'excluded' => $configured['excluded'],
				'unconfirmed' => $configured['unconfirmed'],
				'latest' => $latest->output,
				'verification' => $visible_results,
				'history_error' => $verification['load_error'],
				'older_error' => $older_error,
				'older' => array_values($older),
				'unresolved_names' => array_keys($unresolved_names)
			]);
		} catch (\Exception $e) {
			$message = Prado::localize('Unable to load restore verification data.');
			$this->showDataError($message);
		}
	}

	/**
	 * Check selected API host and Director using the existing API context.
	 *
	 * @return null|array verified context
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
	 * Select visible enabled backup jobs assigned to enabled clients.
	 *
	 * @param array $jobs configured jobs
	 * @param array $clients configured clients
	 * @return null|array eligible jobs and exclusion counts
	 */
	private function prepareJobs(array $jobs, array $clients): ?array
	{
		$enabled_clients = [];
		foreach ($clients as $client) {
			if (!is_object($client) || !is_string($client->name ?? null) || $client->name === '' ||
				key_exists($client->name, $enabled_clients)) {
				return null;
			}
			$enabled = self::parseEnabled($client->enabled ?? null);
			if (is_null($enabled)) {
				return null;
			}
			$enabled_clients[$client->name] = $enabled;
		}
		$eligible = [];
		$excluded = 0;
		$unconfirmed = 0;
		$misc = $this->getModule('misc');
		foreach ($jobs as $job) {
			if (!is_object($job) || (!is_string($job->jobtype ?? null) && !is_int($job->jobtype ?? null))) {
				return null;
			}
			$type = (string) $job->jobtype;
			if (!$misc->isValidInteger($type)) {
				return null;
			}
			if ($type !== Miscellaneous::BACKUP_JOB_TYPE_NUM) {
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
			if (!is_string($client) || $client === '' || !key_exists($client, $enabled_clients)) {
				$unconfirmed++;
				continue;
			}
			if (!$enabled_clients[$client]) {
				$excluded++;
				continue;
			}
			$eligible[] = [
				'job' => $job->name,
				'client' => $client,
				'fileset' => is_string($job->fileset ?? null) ? $job->fileset : null,
				'type' => 'B'
			];
		}
		return ['jobs' => $eligible, 'excluded' => $excluded, 'unconfirmed' => $unconfirmed];
	}

	/**
	 * Parse the Director's Enabled field.
	 *
	 * @param mixed $value enabled value
	 * @return null|bool enabled state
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
	 * Send one portlet update through the existing callback.
	 *
	 * @param array $data portlet data
	 */
	private function reply(array $data): void
	{
		$id = $this->getClientID();
		$client = $this->getPage()->getCallbackClient();
		$client->callClientFunction('oRestoreVerificationBox_' . $id . '.update_cb', [$data]);
	}
}
