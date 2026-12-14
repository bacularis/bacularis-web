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
 * Show how accessible Bacula clients are covered by backup job configuration.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Control
 */
class BackupCoverageBox extends WebDataJobTemplate
{
	/**
	 * Backup coverage category identifiers.
	 */
	public const CATEGORIES = [
		'enabled_client_enabled_jobs' => 1,
		'disabled_client_enabled_jobs' => 2,
		'client_only_disabled_jobs' => 3,
		'client_no_backup' => 4
	];

	/**
	 * Check whether the current user can open client details.
	 *
	 * @return bool true if the ClientView page is allowed
	 */
	public function getClientViewAllowed(): bool
	{
		$users = $this->getModule('users');
		return $users->isPageAllowed($this->User, 'ClientView');
	}

	/**
	 * Get a JSON URL template for opening a client by name.
	 *
	 * @param bool $fallback use PRADO's generic URL for ambiguous names
	 * @return string JSON encoded URL template
	 */
	public function getClientViewURLTemplateJSON(bool $fallback = false): string
	{
		if ($fallback) {
			$url = $this->Service->constructUrl('ClientView', null, false);
			$separator = strpos($url, '?') === false ? '?' : '&';
			$url .= $separator . 'client=__BACULARIS_CLIENT_NAME__';
		} else {
			$params = ['client' => '__BACULARIS_CLIENT_NAME__'];
			$url = $this->Service->constructUrl('ClientView', $params);
		}
		return Miscellaneous::json_value($url);
	}

	/**
	 * Load and analyze the configuration available through the current API host.
	 */
	protected function loadData(): void
	{
		$api = $this->getModule('api');
		$jobs = $api->get(['jobs', 'show', '?output=json'], null, false);
		if (($jobs->error ?? null) !== 0 || !is_array($jobs->output ?? null)) {
			$message = Prado::localize('Unable to load backup jobs.');
			$this->showDataError($message);
			return;
		}

		$clients = $api->get(['clients', 'show', '?output=json'], null, false);
		if (($clients->error ?? null) !== 0 || !is_array($clients->output ?? null)) {
			$message = Prado::localize('Unable to load clients.');
			$this->showDataError($message);
			return;
		}

		$data = $this->prepareCoverage($jobs->output, $clients->output);
		if (is_null($data)) {
			$message = Prado::localize('Incomplete backup coverage data.');
			$this->showDataError($message);
			return;
		}

		$id = $this->getClientID();
		$client = $this->getPage()->getCallbackClient();
		$client->callClientFunction('oBackupCoverageBox_' . $id . '.update_cb', [$data]);
	}

	/**
	 * Classify clients from the Director's effective Job and Client resources.
	 *
	 * @param array $jobs parsed JobsShow output
	 * @param array $clients parsed ClientsShow output
	 * @return null|array coverage data, or null if required fields are missing
	 */
	private function prepareCoverage(array $jobs, array $clients): ?array
	{
		$job_counts = [];
		$total_jobs = 0;
		$enabled_jobs = 0;
		$misc = $this->getModule('misc');
		foreach ($jobs as $job) {
			if (!is_object($job) || !isset($job->jobtype)) {
				return null;
			}
			$job_type = $job->jobtype;
			if (!is_string($job_type) && !is_int($job_type)) {
				return null;
			}
			$job_type_text = (string) $job_type;
			if ($job_type_text === '' || !$misc->isValidInteger($job_type_text)) {
				return null;
			}
			if ((string) $job_type !== Miscellaneous::BACKUP_JOB_TYPE_NUM) {
				continue;
			}
			if (!isset($job->name, $job->client, $job->enabled) || !is_string($job->name) || !is_string($job->client) || $job->name === '' || $job->client === '') {
				return null;
			}
			$enabled = self::parseEnabled($job->enabled);
			if (is_null($enabled)) {
				return null;
			}
			$total_jobs++;
			if ($enabled) {
				$enabled_jobs++;
			}
			if (!key_exists($job->client, $job_counts)) {
				$job_counts[$job->client] = ['all' => 0, 'enabled' => 0];
			}
			$job_counts[$job->client]['all']++;
			if ($enabled) {
				$job_counts[$job->client]['enabled']++;
			}
		}

		$category_ids = array_values(self::CATEGORIES);
		$categories = array_fill_keys($category_ids, 0);
		$details = [];
		$seen = [];
		$show_details = $this->getShowDetails();
		foreach ($clients as $client) {
			if (!is_object($client) || !isset($client->name, $client->enabled) || !is_string($client->name) || $client->name === '' || key_exists($client->name, $seen)) {
				return null;
			}
			$enabled = self::parseEnabled($client->enabled);
			if (is_null($enabled)) {
				return null;
			}
			$seen[$client->name] = true;
			$counts = $job_counts[$client->name] ?? ['all' => 0, 'enabled' => 0];
			if ($counts['all'] === 0) {
				$category = self::CATEGORIES['client_no_backup'];
			} elseif ($counts['enabled'] === 0) {
				$category = self::CATEGORIES['client_only_disabled_jobs'];
			} elseif (!$enabled) {
				$category = self::CATEGORIES['disabled_client_enabled_jobs'];
			} else {
				$category = self::CATEGORIES['enabled_client_enabled_jobs'];
			}
			$categories[$category]++;
			if ($show_details) {
				$details[] = [
					'name' => $client->name,
					'enabled' => $enabled ? 1 : 0,
					'backup_jobs' => $counts['all'],
					'enabled_jobs' => $counts['enabled'],
					'category' => $category
				];
			}
		}

		$total_clients = count($clients);
		$covered_category = self::CATEGORIES['enabled_client_enabled_jobs'];
		$data = [
			'total_clients' => $total_clients,
			'categories' => $categories,
			'percentage' => $total_clients > 0 ? round($categories[$covered_category] * 100 / $total_clients, 1) : null,
			'total_jobs' => $total_jobs,
			'enabled_jobs' => $enabled_jobs
		];
		if ($total_clients > 0) {
			$format = Prado::localize('%d of %d clients');
			$data['coverage_label'] = sprintf($format, $categories[$covered_category], $total_clients);
		}
		if ($show_details) {
			$details_data = $this->prepareDetails($details, $total_clients);
			$data = array_merge($data, $details_data);
		}
		return $data;
	}

	/**
	 * Prepare client coverage details.
	 *
	 * @param array $details client details
	 * @param int $total_clients total number of clients
	 * @return array prepared details
	 */
	private function prepareDetails(array $details, int $total_clients): array
	{
		usort($details, function (array $a, array $b): int {
			$order = strnatcasecmp($a['name'], $b['name']);
			return $order !== 0 ? $order : strcmp($a['name'], $b['name']);
		});

		$data = [];
		$max_items = $this->getMaxItems();
		$details_count = count($details);
		if ($max_items > 0 && $details_count > $max_items) {
			$details = array_slice($details, 0, $max_items);
			$details_count = count($details);
			$format = Prado::localize('Showing %d of %d clients.');
			$data['details_notice'] = sprintf($format, $details_count, $total_clients);
		}
		$data['details'] = $details;
		return $data;
	}

	/**
	 * Read the numeric Enabled value emitted by the Director show command.
	 *
	 * @param mixed $value Enabled field
	 * @return null|bool enabled state, or null for an unknown value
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
}
