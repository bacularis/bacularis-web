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
 * Show visible catalog recovery points for accessible backup jobs.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Control
 */
class RecoveryPointsBox extends WebDataJobTemplate
{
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
	 * Check whether this user can open catalog job details.
	 *
	 * @return bool page access
	 */
	public function getJobViewAllowed(): bool
	{
		$users = $this->getModule('users');
		return $users->isPageAllowed($this->User, 'JobView');
	}

	/**
	 * Return a URL template for the existing JobId details page.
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
	 * Load configuration and aggregate catalog history in the same context.
	 */
	protected function loadData(): void
	{
		$context = $this->getContext();
		if (is_null($context)) {
			$message = Prado::localize('Unable to verify recovery points context.');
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
				$message = Prado::localize('Incomplete recovery points configuration data.');
				$this->showDataError($message);
				return;
			}
			$summary = $api->get(['jobs', 'summary', '?type=B&jobstatus=T'], $context['host'], false);
			if (($summary->error ?? null) !== 0 || !is_array($summary->output ?? null)) {
				$message = Prado::localize('Unable to load backup history summary.');
				$this->showDataError($message);
				return;
			}
			$history = null;
			if ($this->getShowDetails()) {
				try {
					$latest = $api->get(['jobs', 'latest', '?type=B&jobstatus=T'], $context['host'], false);
					if (($latest->error ?? null) === 0 && is_array($latest->output ?? null)) {
						$history = $latest->output;
					}
				} catch (\Exception $e) {
					// Summary counts remain useful when latest JobId details are unavailable.
				}
			}
			$this->reply([
				'context' => $context,
				'jobs' => $configured['jobs'],
				'excluded' => $configured['excluded'],
				'unconfirmed' => $configured['unconfirmed'],
				'summary' => $summary->output,
				'latest' => $history
			]);
		} catch (\Exception $e) {
			$message = Prado::localize('Unable to load recovery points data.');
			$this->showDataError($message);
		}
	}

	/**
	 * Inspect one catalog chain with native BVFS and a bulk Job read.
	 *
	 * @param mixed $sender callback control
	 * @param mixed $param callback parameter
	 */
	public function inspectChain($sender, $param): void
	{
		$context = $this->getContext();
		$value = $param->CallbackParameter;
		$misc = $this->getModule('misc');
		$message = Prado::localize('Unable to inspect this backup chain.');
		$parts = is_string($value) ? explode(':', $value) : [];
		$jobids = count($parts) === 2 ? $misc->parsePositiveIntegerList($parts[0]) : null;
		$request = count($parts) === 2 ? $misc->parsePositiveIntegerList($parts[1]) : null;
		if (is_null($jobids) || count($jobids) !== 1 ||
			is_null($request) || count($request) !== 1) {
			$this->replyChain(0, 0, null, $message);
			return;
		}
		$source_id = $jobids[0];
		$request_id = $request[0];
		if (is_null($context)) {
			$this->replyChain($request_id, $source_id, null, $message);
			return;
		}
		$api = $this->getModule('api');
		try {
			$query = '?jobid=' . $source_id . '&output=json';
			$chain = $api->get(['bvfs', 'getjobids', $query], $context['host'], false);
			if (($chain->error ?? null) !== 0 || !is_array($chain->output ?? null) || !$chain->output) {
				$this->replyChain($request_id, $source_id, null, $message);
				return;
			}
			$ids = [];
			foreach ($chain->output as $id) {
				if (!is_int($id) || $id <= 0) {
					$this->replyChain($request_id, $source_id, null, $message);
					return;
				}
				$ids[$id] = $id;
			}
			$query = '?jobids=' . implode(',', $ids) . '&limit=0';
			$jobs = $api->get(['jobs', $query], $context['host'], false);
			if (($jobs->error ?? null) !== 0 || !is_array($jobs->output ?? null)) {
				$this->replyChain($request_id, $source_id, null, $message);
				return;
			}
			$visible = [];
			foreach ($jobs->output as $job) {
				$id = is_object($job) ? $misc->parseNonNegativeInteger($job->jobid ?? null) : null;
				if (!is_null($id) && isset($ids[$id])) {
					$visible[$id] = $job;
				}
			}
			$ordered = [];
			foreach ($ids as $id) {
				if (isset($visible[$id])) {
					$ordered[] = $visible[$id];
				}
			}
			$source = $visible[$source_id] ?? null;
			$source_valid = is_object($source) && ($source->type ?? null) === 'B' &&
				($source->jobstatus ?? null) === 'T';
			$verification_results = $source_valid ? [] : null;
			$verification_load_error = false;
			if ($source_valid) {
				try {
					$history = $this->getModule('restore_verification_history');
					$verification = $history->getLatestResults($context['host']);
					$verification_load_error = $verification['load_error'];
					if (!$verification_load_error) {
						foreach ($visible as $id => $job) {
							if (($job->type ?? null) === 'B' && ($job->jobstatus ?? null) === 'T' &&
								isset($verification['results'][$id])) {
								$verification_results[$id] = $verification['results'][$id];
							}
						}
					}
				} catch (\Exception $e) {
					$verification_load_error = true;
				}
			}
			$records_valid = true;
			foreach ($ordered as $job) {
				if (!isset($job->type, $job->level, $job->jobstatus, $job->starttime) ||
					$job->jobstatus !== 'T') {
					$records_valid = false;
					break;
				}
			}
			$this->replyChain($request_id, $source_id, [
				'context' => $context,
				'jobid' => $source_id,
				'jobs' => $ordered,
				'inspection_complete' => count($ordered) === count($ids) && $source_valid && $records_valid,
				'verification_results' => $source_valid ? (object) $verification_results : null,
				'verification_load_error' => $verification_load_error
			], null);
		} catch (\Exception $e) {
			$this->replyChain($request_id, $source_id, null, $message);
		}
	}

	/**
	 * Verify the selected API host and Director through the API.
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
	 * Select visible, enabled backup jobs assigned to enabled clients.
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
	 * Send summary data to this portlet instance.
	 *
	 * @param array $data portlet data
	 */
	private function reply(array $data): void
	{
		$id = $this->getClientID();
		$client = $this->getPage()->getCallbackClient();
		$client->callClientFunction('oRecoveryPointsBox_' . $id . '.update_cb', [$data]);
	}

	/**
	 * Send a chain result or a local error to this portlet instance.
	 *
	 * @param int $request_id client request identifier
	 * @param int $source_id selected recovery point JobId
	 * @param null|array $data chain result
	 * @param null|string $error local error
	 */
	private function replyChain(int $request_id, int $source_id, ?array $data, ?string $error): void
	{
		$id = $this->getClientID();
		$client = $this->getPage()->getCallbackClient();
		$client->callClientFunction('oRecoveryPointsBox_' . $id . '.chain_cb', [$request_id, $source_id, $data, $error]);
	}
}
