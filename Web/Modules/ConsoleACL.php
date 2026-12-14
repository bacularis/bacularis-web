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

namespace Bacularis\Web\Modules;

use Bacularis\Common\Modules\Miscellaneous;
use Prado\Prado;

/**
 * Prepare Console ACLs for selected Jobs without changing configuration.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Module
 */
class ConsoleACL
{
	/**
	 * Prepare the Console configuration that a save would apply.
	 * This method only reads configuration. The returned configuration must not
	 * be sent to a browser because an existing Console contains a password.
	 *
	 * @param object $api API client
	 * @param string $api_host target API host
	 * @param array $jobs selected Job names
	 * @param string $name managed Console name
	 * @param string $error error message on failure
	 * @return array|null configuration, visible ACLs and existence flag
	 */
	public static function prepareForConsole(object $api, string $api_host, array $jobs, string $name, string &$error): ?array
	{
		$result = $api->get(['config', 'dir', 'Job', '?apply_jobdefs=1'], $api_host, false);
		if (!is_object($result) || $result->error !== 0 || !is_array($result->output)) {
			$error = 'Unable to load Job configuration from the selected API host.';
			return null;
		}
		$job_config = [];
		foreach ($result->output as $item) {
			if (!is_object($item) || !isset($item->Job) || !is_object($item->Job) ||
				!isset($item->Job->Name) || !is_string($item->Job->Name) || $item->Job->Name === '' ||
				key_exists($item->Job->Name, $job_config)) {
				$error = 'Invalid Job configuration.';
				return null;
			}
			$job_config[$item->Job->Name] = $item->Job;
		}
		$prepared = self::prepare($api, $api_host, $jobs, $job_config, $error);
		if ($prepared === null) {
			return null;
		}
		return self::resolveConsole($api, $api_host, $prepared, $name, $error);
	}

	/**
	 * Merge managed ACLs with an existing Console or new Console defaults.
	 *
	 * @param object $api API client
	 * @param string $api_host target API host
	 * @param array $prepared prepared managed ACLs
	 * @param string $name managed Console name
	 * @param string $error error message on failure
	 * @return array|null configuration, visible ACLs and existence flag
	 */
	public static function resolveConsole(object $api, string $api_host, array $prepared, string $name, string &$error): ?array
	{
		$result = $api->get(['config', 'dir', 'Console'], $api_host, false);
		$exists = false;
		$config = ['Name' => $name] + $prepared;
		if (!is_object($result) || !isset($result->error) || $result->error !== 0 || !is_array($result->output)) {
			$error = 'Unable to determine existing Console configuration.';
			return null;
		}
		foreach ($result->output as $item) {
			if (!is_object($item) || !isset($item->Console) || !is_object($item->Console) ||
				!isset($item->Console->Name) || !is_string($item->Console->Name) || $item->Console->Name === '') {
				$error = 'Invalid Console configuration response.';
				return null;
			}
			if ($item->Console->Name !== $name) {
				continue;
			}
			if ($exists) {
				$error = 'Invalid Console configuration response.';
				return null;
			}
			$config = json_decode(json_encode($item->Console), true);
			if (!is_array($config)) {
				$error = 'Invalid Console configuration response.';
				return null;
			}
			foreach (['JobAcl', 'ClientAcl', 'StorageAcl', 'FilesetAcl', 'PoolAcl', 'ScheduleAcl'] as $directive) {
				$config[$directive] = $prepared[$directive];
			}
			$exists = true;
		}
		$visible = [];
		foreach ($config as $directive => $value) {
			if (substr($directive, -3) === 'Acl') {
				$items = is_array($value) ? $value : [$value];
				if (is_array($value) && array_values($value) !== $value) {
					$error = 'Invalid Console ACL response.';
					return null;
				}
				foreach ($items as $item) {
					if (!is_string($item)) {
						$error = 'Invalid Console ACL response.';
						return null;
					}
				}
				$visible[$directive] = $value;
			}
		}
		ksort($visible, SORT_STRING);
		return ['config' => $config, 'acls' => $visible, 'exists' => $exists];
	}

	/**
	 * Render validated ACL values without exposing Console configuration secrets.
	 *
	 * @param array $prepared prepared access data
	 * @return string encoded HTML
	 */
	public static function renderPreview(array $prepared): string
	{
		$labels = [
			'CatalogAcl' => 'Catalogs', 'ClientAcl' => 'Clients',
			'CommandAcl' => 'Commands', 'FilesetAcl' => 'Filesets',
			'JobAcl' => 'Jobs', 'PoolAcl' => 'Pools',
			'ScheduleAcl' => 'Schedules', 'StorageAcl' => 'Storages',
			'WhereAcl' => 'Restore paths', 'PluginOptionsAcl' => 'Plugin options'
		];
		$all_labels = [
			'CatalogAcl' => 'All catalogs', 'ClientAcl' => 'All clients',
			'JobAcl' => 'All jobs', 'PoolAcl' => 'All pools',
			'StorageAcl' => 'All storages', 'WhereAcl' => 'Any path'
		];
		$action = $prepared['exists'] ? 'Update existing Console' : 'Create new Console';
		$title = Prado::localize('Console access preview');
		$action_label = Prado::localize('Action');
		$action = Prado::localize($action);
		$name_label = Prado::localize('Console name');
		$html = '<h4 style="margin-top: 0">' . Miscellaneous::html_value($title) . '</h4>';
		$html .= '<div><strong>' . Miscellaneous::html_value($action_label) . ':</strong> ';
		$html .= Miscellaneous::html_value($action) . '</div>';
		$html .= '<div><strong>' . Miscellaneous::html_value($name_label) . ':</strong> ';
		$html .= Miscellaneous::html_value($prepared['name']) . '</div>';
		foreach ($prepared['acls'] as $directive => $value) {
			$items = is_array($value) ? $value : [$value];
			$label = $labels[$directive] ?? $directive;
			if (count($items) === 1 && $items[0] === '*all*' && key_exists($directive, $all_labels)) {
				$display = Prado::localize($all_labels[$directive]);
			} else {
				$display = implode(', ', $items);
			}
			$label = Prado::localize($label);
			$html .= '<div><strong>' . Miscellaneous::html_value($label) . ':</strong> ';
			$html .= Miscellaneous::html_value($display) . '</div>';
		}
		return $html;
	}

	/**
	 * Digest the access decision without storing Console secrets in ViewState.
	 *
	 * @param array $prepared prepared access data
	 * @return string digest or empty string on encoding error
	 */
	public static function checksum(array $prepared): string
	{
		unset($prepared['config']);
		$data = json_encode($prepared);
		return $data === false ? '' : hash('sha256', $data);
	}

	/**
	 * Prepare ACL directives from effective Job and related resource configuration.
	 *
	 * @param object $api API client
	 * @param string $api_host target API host
	 * @param array $jobs selected Job names
	 * @param array $job_config effective Job resources indexed by name
	 * @param string $error error message on failure
	 * @return array|null prepared ACL directives or null on error
	 */
	public static function prepare(object $api, string $api_host, array $jobs, array $job_config, string &$error): ?array
	{
		$error = '';
		$acls = [
			'JobAcl' => [],
			'ClientAcl' => [],
			'StorageAcl' => [],
			'FilesetAcl' => [],
			'PoolAcl' => [],
			'ScheduleAcl' => [],
			'CatalogAcl' => ['*all*'],
			'WhereAcl' => ['*all*'],
			'CommandAcl' => JobInfo::COMMAND_ACL_USED_BY_WEB
		];
		if (!$jobs) {
			$error = 'Select at least one Job.';
			return null;
		}
		foreach ($jobs as $name) {
			if (!is_string($name) || $name === '') {
				$error = 'Invalid selected Job name.';
				return null;
			}
		}
		$selected = array_values(array_unique($jobs));
		sort($selected, SORT_STRING);
		$job_resources = [];
		foreach ($selected as $name) {
			if (!is_string($name) || !key_exists($name, $job_config) || !is_object($job_config[$name]) ||
				!isset($job_config[$name]->Name) || $job_config[$name]->Name !== $name) {
				$error = 'Selected Job is not present in the configuration on disk.';
				return null;
			}
			$job = $job_config[$name];
			if (!isset($job->Client, $job->Fileset, $job->Pool) ||
				!is_string($job->Client) ||
				!is_string($job->Fileset) || !is_string($job->Pool)) {
				$error = 'Selected Job has incomplete resource information.';
				return null;
			}
			if (property_exists($job, 'Storage') && $job->Storage !== null) {
				if (!is_array($job->Storage) || array_values($job->Storage) !== $job->Storage) {
					$error = 'Selected Job has invalid Storage information.';
					return null;
				}
			}
			$job_resources[$name] = [
				'StorageAcl' => [],
				'PoolAcl' => [],
				'ScheduleAcl' => []
			];
			if (!self::addValues($acls['JobAcl'], $name, $error) ||
				!self::addValues($acls['ClientAcl'], $job->Client ?? null, $error) ||
				!self::addValues($acls['FilesetAcl'], $job->Fileset ?? null, $error) ||
				!self::addValues($job_resources[$name]['StorageAcl'], $job->Storage ?? null, $error, false) ||
				!self::addValues($job_resources[$name]['PoolAcl'], $job->Pool ?? null, $error)) {
				return null;
			}
			foreach (['FullBackupPool', 'DifferentialBackupPool', 'IncrementalBackupPool', 'VirtualFullBackupPool', 'NextPool'] as $directive) {
				if (property_exists($job, $directive) && !self::addValues($job_resources[$name]['PoolAcl'], $job->{$directive}, $error, false)) {
					return null;
				}
			}
			if (property_exists($job, 'Schedule') && !self::addValues($job_resources[$name]['ScheduleAcl'], $job->Schedule, $error, false)) {
				return null;
			}
			self::addValues($acls['ScheduleAcl'], $job_resources[$name]['ScheduleAcl'], $error, false);
		}

		if ($acls['ScheduleAcl']) {
			$schedules = self::readResources($api, $api_host, 'Schedule', $error);
			if ($schedules === null) {
				return null;
			}
			foreach ($selected as $name) {
				foreach ($job_resources[$name]['ScheduleAcl'] as $schedule_name) {
					if (!key_exists($schedule_name, $schedules) || !isset($schedules[$schedule_name]->Run) || !is_array($schedules[$schedule_name]->Run)) {
						$error = 'Required Schedule configuration is unavailable or invalid.';
						return null;
					}
					foreach ($schedules[$schedule_name]->Run as $run) {
						if (!is_object($run)) {
							$error = 'Invalid Schedule Run configuration.';
							return null;
						}
						foreach (['Pool', 'FullPool', 'DifferentialPool', 'IncrementalPool', 'NextPool'] as $directive) {
							if (property_exists($run, $directive) && !self::addValues($job_resources[$name]['PoolAcl'], $run->{$directive}, $error, false)) {
								return null;
							}
						}
						if (property_exists($run, 'Storage') && !self::addValues($job_resources[$name]['StorageAcl'], $run->Storage, $error, false)) {
							return null;
						}
					}
				}
			}
		}
		foreach ($selected as $name) {
			self::addValues($acls['PoolAcl'], $job_resources[$name]['PoolAcl'], $error);
		}

		$pools = self::readResources($api, $api_host, 'Pool', $error);
		if ($pools === null) {
			return null;
		}
		foreach ($selected as $name) {
			foreach ($job_resources[$name]['PoolAcl'] as $pool_name) {
				if (!key_exists($pool_name, $pools)) {
					$error = 'Required Pool configuration is unavailable.';
					return null;
				}
				if (property_exists($pools[$pool_name], 'Storage') &&
					!self::addValues($job_resources[$name]['StorageAcl'], $pools[$pool_name]->Storage, $error, false)) {
					return null;
				}
			}
			if (!$job_resources[$name]['StorageAcl']) {
				$error = 'Selected Job has no Storage dependency.';
				return null;
			}
			self::addValues($acls['StorageAcl'], $job_resources[$name]['StorageAcl'], $error);
		}

		foreach (['ClientAcl' => 'Client', 'FilesetAcl' => 'Fileset', 'StorageAcl' => 'Storage'] as $acl => $type) {
			$resources = self::readResources($api, $api_host, $type, $error);
			if ($resources === null) {
				return null;
			}
			foreach ($acls[$acl] as $name) {
				if (!key_exists($name, $resources)) {
					$error = "Required $type configuration is unavailable.";
					return null;
				}
			}
		}
		foreach (['JobAcl', 'ClientAcl', 'StorageAcl', 'FilesetAcl', 'PoolAcl', 'ScheduleAcl'] as $acl) {
			sort($acls[$acl], SORT_STRING);
		}
		return $acls;
	}

	/**
	 * Add one or more resource names to an ACL without duplicates.
	 *
	 * @param array $values ACL values
	 * @param mixed $value resource name or list of names
	 * @param string $error error message on failure
	 * @param bool $required whether at least one value is required
	 * @return bool true if all names are valid
	 */
	private static function addValues(array &$values, $value, string &$error, bool $required = true): bool
	{
		if (!$required && ($value === null || $value === [])) {
			return true;
		}
		$items = is_array($value) ? $value : [$value];
		if (!$items) {
			$error = 'Required resource configuration is incomplete.';
			return false;
		}
		foreach ($items as $item) {
			if (!is_string($item) || $item === '') {
				$error = 'Required resource configuration is incomplete.';
				return false;
			}
			if (!in_array($item, $values, true)) {
				$values[] = $item;
			}
		}
		return true;
	}

	/**
	 * Read configured resources of one type from the selected API host.
	 *
	 * @param object $api API client
	 * @param string $api_host target API host
	 * @param string $type resource type
	 * @param string $error error message on failure
	 * @return array|null resources indexed by name or null on error
	 */
	private static function readResources(object $api, string $api_host, string $type, string &$error): ?array
	{
		$result = $api->get(['config', 'dir', $type], $api_host, false);
		if (!is_object($result) || !isset($result->error) || $result->error !== 0 ||
			!isset($result->output) || !is_array($result->output)) {
			$error = "Unable to load $type configuration from the selected API host.";
			return null;
		}
		$resources = [];
		foreach ($result->output as $item) {
			if (!is_object($item) || !isset($item->{$type}) || !is_object($item->{$type}) ||
				!isset($item->{$type}->Name) || !is_string($item->{$type}->Name) || $item->{$type}->Name === '') {
				$error = "Invalid $type configuration.";
				return null;
			}
			$resource = $item->{$type};
			if (key_exists($resource->Name, $resources)) {
				$error = "Duplicate $type configuration.";
				return null;
			}
			$resources[$resource->Name] = $resource;
		}
		return $resources;
	}
}
