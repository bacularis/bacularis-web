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

use Bacularis\Common\Modules\AuditLog;
use Bacularis\Common\Modules\Logging;
use Bacularis\Common\Modules\PluginConfigBase;
use Prado\Prado;

/**
 * Various Bacula config actions.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Module
 */
class BaculaConfigAction
{
	/**
	 * Read Bacula configuration resources given type.
	 *
	 * @param string $component_type component type
	 * @param string $resource_type resource type
	 * @param null|string $host API host name to send request
	 * @param bool $show_error if true then it shows error as HTML error page
	 * @return object command result with output and error
	 */
	public static function readResources(string $component_type, string $resource_type, ?string $host = null, bool $show_error = true): object
	{
		$app = Prado::getApplication();
		$misc = $app->getModule('misc');
		$api = $app->getModule('api');
		$params = [
			'config',
			$component_type,
			$resource_type
		];
		$result = $api->get($params, $host, $show_error);
		$component_full_type = $misc->getComponentFullName($component_type);
		if ($result->error != 0) {
			$amsg = "%s Host: {$host}, Component: {$component_full_type}, Resource: {$resource_type}";
			$action = sprintf(
				'Problem with getting Bacula config resources: Error: %d, Output: %s',
				$result->error,
				$result->output
			);
			$audit = $app->getModule('audit');
			$audit->audit(
				AuditLog::TYPE_ERROR,
				AuditLog::CATEGORY_CONFIG,
				sprintf($amsg, $action)
			);
			return false;
		}
		return $result;
	}

	/**
	 * Read Bacula resource configuration.
	 *
	 * @param string $component_type component type
	 * @param string $resource_type resource type
	 * @param string $resource_name resource name
	 * @param null|string $host API host name to send request
	 * @param bool $show_error if true then it shows error as HTML error page
	 * @return object command result with output and error
	 */
	public static function readResource(string $component_type, string $resource_type, string $resource_name, ?string $host = null, bool $show_error = true): object
	{
		$app = Prado::getApplication();
		$misc = $app->getModule('misc');
		$api = $app->getModule('api');
		$params = [
			'config',
			$component_type,
			$resource_type,
			$resource_name
		];
		$result = $api->get($params, $host, $show_error);
		$component_full_type = $misc->getComponentFullName($component_type);
		if ($result->error != 0) {
			$amsg = "%s Host: {$host}, Component: {$component_full_type}, Resource: {$resource_type}, Name: {$resource_name}";
			$action = sprintf(
				'Problem with getting Bacula config resource: Error: %d, Output: %s',
				$result->error,
				$result->output
			);
			$audit = $app->getModule('audit');
			$audit->audit(
				AuditLog::TYPE_ERROR,
				AuditLog::CATEGORY_CONFIG,
				sprintf($amsg, $action)
			);
			return false;
		}
		return $result;
	}

	/**
	 * Create Bacula resource configuration.
	 *
	 * @param string $component_type component type
	 * @param string $resource_type resource type
	 * @param string $resource_name resource name
	 * @param array $config new Bacula resource configuration
	 * @param null|string $host API host name to send request
	 * @param bool $show_error if true then it shows error as HTML error page
	 * @return object command result with output and error
	 */
	public static function createResource(string $component_type, string $resource_type, string $resource_name, array $config, ?string $host = null, bool $show_error = true): object
	{
		$app = Prado::getApplication();
		$misc = $app->getModule('misc');
		$component_full_type = $misc->getComponentFullName($component_type);

		$plugin_manager = $app->getModule('plugin_manager');

		// Pre-create job actions
		$plugin_manager->callPluginActionByType(
			PluginConfigBase::PLUGIN_TYPE_RUN_ACTION,
			'run',
			'pre-create',
			$resource_type,
			$resource_name
		);

		$params = [
			'config',
			$component_type,
			$resource_type,
			$resource_name
		];
		$api = $app->getModule('api');
		$result = $api->create(
			$params,
			['config' => json_encode($config)],
			$host,
			$show_error
		);
		$success = ($result->error == 0);
		$host = is_null($host) ? HostConfig::MAIN_CATALOG_HOST : $host;
		$amsg = "%s Host: {$host}, Component: {$component_full_type}, Resource: {$resource_type}, Name: {$resource_name}";
		$audit = $app->getModule('audit');
		if ($success) {
			if ($component_type == 'dir') {
				$api->set(['console'], ['reload']);
			}

			// Post-create job actions
			$plugin_manager->callPluginActionByType(
				PluginConfigBase::PLUGIN_TYPE_RUN_ACTION,
				'run',
				'post-create',
				$resource_type,
				$resource_name
			);

			$action = 'Create Bacula config resource.';
			$audit->audit(
				AuditLog::TYPE_INFO,
				AuditLog::CATEGORY_CONFIG,
				sprintf($amsg, $action)
			);
		} else {
			$action = sprintf(
				'Problem with creating Bacula config resource: Error: %d, Output: %s',
				$result->error,
				$result->output
			);
			$audit->audit(
				AuditLog::TYPE_ERROR,
				AuditLog::CATEGORY_CONFIG,
				sprintf($amsg, $action)
			);
		}
		return $result;
	}

	/**
	 * Update Bacula resource configuration.
	 *
	 * @param string $component_type component type
	 * @param string $resource_type resource type
	 * @param string $resource_name resource name
	 * @param array $config new Bacula resource configuration
	 * @param null|string $host API host name to send request
	 * @param bool $show_error if true then it shows error as HTML error page
	 * @return object command result with output and error
	 */
	public static function updateResource(string $component_type, string $resource_type, string $resource_name, array $config, ?string $host = null, bool $show_error = true): object
	{
		$app = Prado::getApplication();
		$misc = $app->getModule('misc');
		$component_full_type = $misc->getComponentFullName($component_type);

		$plugin_manager = $app->getModule('plugin_manager');

		// Pre-create job actions
		$plugin_manager->callPluginActionByType(
			PluginConfigBase::PLUGIN_TYPE_RUN_ACTION,
			'run',
			'pre-update',
			$resource_type,
			$resource_name
		);

		$params = [
			'config',
			$component_type,
			$resource_type,
			$resource_name
		];
		$api = $app->getModule('api');
		$result = $api->set(
			$params,
			['config' => json_encode($config)],
			$host,
			$show_error
		);
		$success = ($result->error == 0);
		$host = is_null($host) ? HostConfig::MAIN_CATALOG_HOST : $host;
		$amsg = "%s Host: {$host}, Component: {$component_full_type}, Resource: {$resource_type}, Name: {$resource_name}";
		$audit = $app->getModule('audit');
		if ($success) {
			if ($component_type == 'dir') {
				$api->set(['console'], ['reload']);
			}

			// Post-create job actions
			$plugin_manager->callPluginActionByType(
				PluginConfigBase::PLUGIN_TYPE_RUN_ACTION,
				'run',
				'post-update',
				$resource_type,
				$resource_name
			);

			$action = 'Save Bacula config resource.';
			$audit->audit(
				AuditLog::TYPE_INFO,
				AuditLog::CATEGORY_CONFIG,
				sprintf($amsg, $action)
			);
		} else {
			$action = sprintf(
				'Problem with saving Bacula config resource: Error: %d, Output: %s',
				$result->error,
				$result->output
			);
			$audit->audit(
				AuditLog::TYPE_ERROR,
				AuditLog::CATEGORY_CONFIG,
				sprintf($amsg, $action)
			);
		}
		if ($resource_name != $config['Name']) {
			$amsg = "%s Host: {$host}, Component: {$component_full_type}, Resource: {$resource_type}, Name: {$resource_name} => {$config['Name']}";
			if ($success) {
				$action = "Rename Bacula config resource.";
				$audit->audit(
					AuditLog::TYPE_INFO,
					AuditLog::CATEGORY_CONFIG,
					sprintf($amsg, $action)
				);
			} else {
				$action = sprintf(
					'Problem while renaming Bacula config resource: Error: %d, Output: %s',
					$result->error,
					$result->output
				);
				$audit->audit(
					AuditLog::TYPE_ERROR,
					AuditLog::CATEGORY_CONFIG,
					sprintf($amsg, $action)
				);
			}
		}
		return $result;
	}

	/**
	 * Remove Bacula resource configuration.
	 *
	 * @param string $component_type component type
	 * @param string $resource_type resource type
	 * @param string $resource_name resource name
	 * @param null|string $host API host name to send request
	 * @param bool $show_error if true then it shows error as HTML error page
	 * @param null|string $component_name name of the modified Bacula component
	 * @return object command result with output and error
	 */
	public static function removeResource(
		string $component_type,
		string $resource_type,
		string $resource_name,
		?string $host = null,
		bool $show_error = true,
		?string $component_name = null
	): object
	{
		$app = Prado::getApplication();
		$default_host = $app->getUser()->getDefaultAPIHost();
		$api_host = is_null($host) ? $default_host : $host;
		$session = $app->getSession();
		if (is_null($component_name) && is_null($host)) {
			$component_name = $session->contains($component_type) ? $session->itemAt($component_type) : null;
		}
		if ($component_type === 'dir' && $api_host === $default_host) {
			$current_director = $session->contains('director') ? $session->itemAt('director') : null;
			if ($component_name !== $current_director) {
				$component_name = null;
			}
		}
		$misc = $app->getModule('misc');
		$component_full_type = $misc->getComponentFullName($component_type);

		$plugin_manager = $app->getModule('plugin_manager');

		// Pre-remove job actions
		$plugin_manager->callPluginActionByType(
			PluginConfigBase::PLUGIN_TYPE_RUN_ACTION,
			'run',
			'pre-remove',
			$resource_type,
			$resource_name
		);

		$params = [
			'config',
			$component_type,
			$resource_type,
			$resource_name
		];
		$api = $app->getModule('api');
		$result = $api->remove(
			$params,
			$host,
			$show_error
		);

		$success = ($result->error == 0);
		$host = is_null($host) ? HostConfig::MAIN_CATALOG_HOST : $host;
		$amsg = "%s Host: {$host}, Component: {$component_full_type}, Resource: {$resource_type}, Name: {$resource_name}";
		$audit = $app->getModule('audit');
		if ($success) {
			self::cleanupResource(
				$api_host,
				$component_type,
				$resource_type,
				$resource_name,
				$component_name
			);
			// Post-remove job actions
			$plugin_manager->callPluginActionByType(
				PluginConfigBase::PLUGIN_TYPE_RUN_ACTION,
				'run',
				'post-remove',
				$resource_type,
				$resource_name
			);

			$action = 'Remove Bacula config resource.';
			$audit->audit(
				AuditLog::TYPE_INFO,
				AuditLog::CATEGORY_CONFIG,
				sprintf($amsg, $action)
			);
		} else {
			$action = sprintf(
				'Problem with removing Bacula config resource: Error: %d, Output: %s',
				$result->error,
				$result->output
			);
			$audit->audit(
				AuditLog::TYPE_ERROR,
				AuditLog::CATEGORY_CONFIG,
				sprintf($amsg, $action)
			);
		}
		return $result;
	}

	/**
	 * Clean up data after a Bacula resource was deleted.
	 * Cleanup failures do not change the result of the Bacula operation.
	 *
	 * @param null|string $host API host used for deletion
	 * @param string $component_type Bacula component type
	 * @param string $resource_type Bacula resource type
	 * @param string $resource_name deleted resource name
	 * @param null|string $component_name Bacula component name
	 * @return void
	 */
	public static function cleanupResource(
		?string $host,
		string $component_type,
		string $resource_type,
		string $resource_name,
		?string $component_name = null
	): void
	{
		if ($component_type === 'dir') {
			switch ($resource_type) {
				case 'Job': {
					self::cleanupJob($host, $resource_name, $component_name);
					break;
				}
			}
		}
	}

	/**
	 * Clean up data belonging to a configured Job.
	 *
	 * @param null|string $host API host used for deletion
	 * @param string $job_name deleted Job name
	 * @param null|string $director Director whose configuration was changed
	 * @return void
	 */
	private static function cleanupJob(?string $host, string $job_name, ?string $director): void
	{
		self::cleanupJobSettings($host, $job_name, $director);
	}

	/**
	 * Remove settings after a configured Job resource was deleted.
	 *
	 * @param null|string $api_host API host used for deletion
	 * @param string $job_name deleted Job name
	 * @param null|string $director Director whose configuration was changed
	 * @return void
	 */
	private static function cleanupJobSettings(?string $api_host, string $job_name, ?string $director): void
	{
		$context = sprintf(
			'Job "%s" on API host "%s" and Director "%s"',
			$job_name,
			$api_host ?? '',
			$director ?? ''
		);
		$warning = null;
		if (!is_string($api_host) || $api_host === '' || !is_string($director) || $director === '') {
			$warning = 'incomplete resource context';
		} else {
			try {
				$app = Prado::getApplication();
				$module = $app->getModule('job_settings');
				$result = $module->removeJobSettings($api_host, $director, $job_name);
				if (!$result) {
					$warning = 'configuration write failed';
				}
			} catch (\Throwable $e) {
				$warning = $e->getMessage();
			}
		}
		if ($warning !== null) {
			try {
				Logging::log(
					Logging::CATEGORY_APPLICATION,
					"Warning: Job Settings cleanup failed for {$context}: {$warning}.",
					true
				);
			} catch (\Throwable $e) {
				// Logging must not change the result of the Bacula deletion.
			}
		}
	}
}
