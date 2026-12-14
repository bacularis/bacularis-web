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

use Bacularis\Common\Modules\AuthBasic;
use Bacularis\Common\Modules\AuthOAuth2;
use Bacularis\Common\Modules\Miscellaneous;
use Bacularis\Web\Modules\ConsoleACL;
use Bacularis\Web\Modules\OAuth2Record;
use Prado\Prado;

/**
 * Security module providing common interface for security portlets.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Control
 */
class Security extends Portlets
{
	public $web_config;

	/**
	 * Initialize page.
	 *
	 * @param mixed $param oninit event parameter
	 */
	public function onInit($param)
	{
		parent::onInit($param);
		$this->web_config = $this->getPage()->web_config;
	}

	/**
	 * Set role list control.
	 *
	 * @param object $control control which contains role list
	 * @param mixed $def_val default value or null if no default value to set
	 */
	protected function setRoles($control, $def_val = null)
	{
		// set roles
		$roles = $this->getModule('user_role')->getRoles();
		$role_items = [];
		foreach ($roles as $role_name => $role) {
			$role_items[$role_name] = $role['long_name'] ?: $role_name;
		}
		uasort($role_items, 'strnatcasecmp');
		$control->DataSource = $role_items;
		if ($def_val) {
			$control->SelectedValue = $def_val;
		}
		$control->dataBind();
	}

	/**
	 * Set API host list control.
	 *
	 * @param object $control control which contains API host list
	 * @param mixed $def_val default value or null if no default value to set
	 * @param bool $add_blank_item determines if add first blank item
	 * @param null|array $sel_api_hosts defines selected list of API hosts to set. If not set, all API hosts are taken
	 */
	protected function setAPIHosts($control, $def_val = null, $add_blank_item = true, $sel_api_hosts = null)
	{
		$api_hosts = [];
		if (is_array($sel_api_hosts)) {
			$api_hosts = $sel_api_hosts;
		} else {
			$host_config = $this->getModule('host_config')->getConfig();
			$api_hosts = array_keys($host_config);
		}
		if ($add_blank_item) {
			array_unshift($api_hosts, '');
		}
		natcasesort($api_hosts);
		$control->DataSource = array_combine($api_hosts, $api_hosts);
		if ($def_val) {
			$control->SelectedValue = $def_val;
		}
		$control->dataBind();
	}

	/**
	 * Set organization list control.
	 *
	 * @param object $control control which contains organization list
	 * @param mixed $def_val default value or null if no default value to set
	 * @param mixed $add_blank_item
	 */
	protected function setAPIHostGroups($control, $def_val = null)
	{
		$host_group_config = $this->getModule('host_group_config');
		$api_host_groups = array_keys($host_group_config->getConfig());
		natcasesort($api_host_groups);
		$control->DataSource = array_combine($api_host_groups, $api_host_groups);
		if ($def_val) {
			$control->SelectedValue = $def_val;
		}
		$control->dataBind();
	}

	/**
	 * Set organization list control.
	 *
	 * @param object $control control which contains organization list
	 * @param mixed $def_val default value or null if no default value to set
	 * @param bool $add_blank_item determines if add first blank item
	 */
	protected function setOrganizations($control, $def_val = null, $add_blank_item = true)
	{
		$org_config = $this->getModule('org_config');
		$orgs = $org_config->getConfig();
		$org_items = [];
		if ($add_blank_item) {
			$org_items = ['' => ''];
		}
		foreach ($orgs as $org_name => $org) {
			$org_items[$org_name] = $org['full_name'] ?: $org_name;
		}
		uasort($org_items, 'strnatcasecmp');
		foreach ($org_items as $org_name => $org_label) {
			$org_items[$org_name] = Miscellaneous::html_value($org_label);
		}
		$control->DataSource = $org_items;
		if ($def_val) {
			$control->SelectedValue = $def_val;
		}
		$control->dataBind();
	}

	/**
	 * Determines if user management is enabled.
	 * This checking bases on selected auth method and permission to manage users.
	 *
	 * @return bool true if managing users is enabled, otherwise false
	 */
	protected function isManageUsersAvail()
	{
		$web_config = $this->getModule('web_config');
		$is_local = $web_config->isAuthMethodLocal();
		$is_basic = $web_config->isAuthMethodBasic();
		$allow_manage_users = (isset($this->web_config['auth_basic']['allow_manage_users']) &&
			$this->web_config['auth_basic']['allow_manage_users'] == 1);
		return (($is_basic && $allow_manage_users) || $is_local);
	}

	/**
	 * Validate IP restriction address value.
	 *
	 * @param TActiveCustomValidator $sender sender object
	 * @param TServerValidateEventParameter $param event object parameter
	 */
	public function validateIps($sender, $param)
	{
		$valid = true;
		$val = trim($param->Value);
		if (!empty($val)) {
			$ips = explode(',', $val);
			for ($i = 0; $i < count($ips); $i++) {
				$ip = trim($ips[$i]);
				if (!filter_var($ip, FILTER_VALIDATE_IP) && !(strpos($ip, '*') !== false && preg_match('/^[\da-f:.*]+$/i', $ip) === 1)) {
					$valid = false;
					break;
				}
			}
		}
		$param->IsValid = $valid;
	}

	/**
	 * Simple helper that trims IP restriction address values.
	 *
	 * @param string $ips IP restriction address values
	 * @return string trimmed addresses
	 */
	protected function trimIps($ips)
	{
		$ips = trim($ips);
		if (!empty($ips)) {
			$ips = explode(',', $ips);
			$ips = array_map('trim', $ips);
			$ips = implode(',', $ips);
		}
		return $ips;
	}

	/**
	 * Check if Bacula Console ACL is assigned to given API host.
	 *
	 * @param string $api_host API host name
	 * @return bool|null true if assigned, false if unassigned, null on error
	 */
	protected function isAPIHostConsole($api_host)
	{
		$host_config = $this->getModule('host_config')->getHostConfig($api_host);
		if (count($host_config) == 0) {
			return null;
		}

		if ($host_config['auth_type'] === AuthBasic::NAME) {
			$basic_users_result = $this->getModule('api')->get(
				['basic', 'users', $host_config['login']],
				$api_host,
				false
			);
			if ($basic_users_result->error !== 0 || !is_object($basic_users_result->output) ||
				!property_exists($basic_users_result->output, 'bconsole_cfg_path') ||
				!is_string($basic_users_result->output->bconsole_cfg_path)) {
				return null;
			}
			return $basic_users_result->output->bconsole_cfg_path !== '';
		} elseif ($host_config['auth_type'] === AuthOAuth2::NAME) {
			$oauth2_client_result = $this->getModule('api')->get(
				['oauth2', 'clients', $host_config['client_id']],
				$api_host,
				false
			);

			$oa2 = new OAuth2Record();
			$oa2::deleteByPk($api_host);

			if ($oauth2_client_result->error !== 0 || !is_object($oauth2_client_result->output) ||
				!property_exists($oauth2_client_result->output, 'bconsole_cfg_path') ||
				!is_string($oauth2_client_result->output->bconsole_cfg_path)) {
				return null;
			}
			return $oauth2_client_result->output->bconsole_cfg_path !== '';
		}
		return null;
	}

	/**
	 * Update and show an error element using HTML-encoded text.
	 *
	 * @param string $error_el_id error element identifier
	 * @param mixed $error error message
	 */
	protected function updateError(string $error_el_id, $error): void
	{
		$error_html = Miscellaneous::html_value($error);
		$cb = $this->getPage()->getCallbackClient();
		$cb->update($error_el_id, $error_html);
		$cb->show($error_el_id);
	}

	/**
	 * Read configured and currently accessible Job names from one API host.
	 *
	 * @param string $api_host API host name
	 * @param string $error_el_id error element identifier
	 * @return array|null job lists or null on error
	 */
	protected function getAPIHostJobs($api_host, $error_el_id): ?array
	{
		$api = $this->getModule('api');
		$config = $api->get(['config', 'dir', 'Job'], $api_host, false);
		if ($config->error !== 0 || !is_array($config->output)) {
			$this->updateError($error_el_id, 'Unable to load configured Jobs from the selected API host.');
			return null;
		}
		$configured = [];
		foreach ($config->output as $item) {
			if (!is_object($item) || !isset($item->Job) || !is_object($item->Job) ||
				!isset($item->Job->Name) || !is_string($item->Job->Name) || $item->Job->Name === '') {
				$this->updateError($error_el_id, 'Invalid configured Job list.');
				return null;
			}
			$configured[] = $item->Job->Name;
		}
		$current = $api->get(['jobs', 'resnames'], $api_host, false);
		if ($current->error !== 0 || !is_object($current->output)) {
			$this->updateError($error_el_id, 'Unable to load Jobs from the selected Director.');
			return null;
		}
		$directors = (array) $current->output;
		if (count($directors) !== 1 || !is_string(key($directors)) || key($directors) === '') {
			$this->updateError($error_el_id, 'Unable to identify one Director for the selected API host.');
			return null;
		}
		$available = current($directors);
		if (!is_array($available)) {
			$this->updateError($error_el_id, 'Invalid Director Job list.');
			return null;
		}
		foreach ($available as $job) {
			if (!is_string($job) || $job === '' || !in_array($job, $configured, true)) {
				$this->updateError($error_el_id, 'Director Job list differs from the configuration on disk. Reload the Director before changing access.');
				return null;
			}
		}
		return ['configured' => $configured, 'available' => $available, 'director' => key($directors)];
	}

	/**
	 * Prepare access to selected Jobs and the Console that will be saved.
	 *
	 * @param string $api_host API host name
	 * @param array $jobs selected Job names
	 * @param string $error_el_id error element identifier
	 * @return array|null prepared access or null on error
	 */
	protected function prepareSelectedResourceAccess($api_host, $jobs, $error_el_id): ?array
	{
		if (!is_array($jobs) || count($jobs) === 0) {
			$this->updateError($error_el_id, 'Select at least one Job.');
			return null;
		}
		$job_lists = $this->getAPIHostJobs($api_host, $error_el_id);
		if ($job_lists === null) {
			return null;
		}
		foreach ($jobs as $job) {
			if (!is_string($job) || !in_array($job, $job_lists['configured'], true)) {
				$this->updateError($error_el_id, 'Selected Job is not present in the configuration on disk.');
				return null;
			}
		}
		$director = $this->getAPIHostDirector($api_host, $error_el_id);
		if ($director === '' || $director !== $job_lists['director']) {
			if ($director !== '') {
				$this->updateError($error_el_id, 'Director information is inconsistent for the selected API host.');
			}
			return null;
		}
		$name = 'Console - ' . $api_host;
		$error = '';
		$api = $this->getModule('api');
		$prepared = ConsoleACL::prepareForConsole($api, $api_host, $jobs, $name, $error);
		if ($prepared === null) {
			$this->updateError($error_el_id, $error);
			return null;
		}
		$selected = array_values(array_unique($jobs));
		sort($selected, SORT_STRING);
		return ['host' => $api_host, 'mode' => 'selected', 'director' => $director,
			'jobs' => $selected, 'name' => $name] + $prepared;
	}

	/**
	 * Generate a read-only Console ACL preview and retain its digest in ViewState.
	 *
	 * @param string $api_host target API host
	 * @param bool $all_resources full access selection
	 * @param bool $selected_resources restricted access selection
	 * @param array $jobs selected Job names
	 * @param string $error_el_id error element identifier
	 * @param string $preview_el_id preview element identifier
	 * @return bool true if preview is ready
	 */
	protected function generateResourceAccessPreview($api_host, $all_resources, $selected_resources, $jobs, $error_el_id, $preview_el_id): bool
	{
		$selected = array_values(array_unique($jobs));
		sort($selected, SORT_STRING);
		$mode = $selected_resources ? 'selected' : 'all';
		$selection = ConsoleACL::checksum(['host' => $api_host, 'mode' => $mode,
			'jobs' => $selected_resources ? $selected : []]);
		$this->setViewState('access_preview', ['selection' => $selection, 'checksum' => null]);
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide($preview_el_id);
		if ($all_resources === $selected_resources) {
			$this->updateError($error_el_id, 'Select one access mode.');
			return false;
		}
		if ($all_resources) {
			$assigned = $this->isAPIHostConsole($api_host);
			if ($assigned === null) {
				$this->updateError($error_el_id, 'Unable to determine Console ACL assignment.');
				return false;
			}
			$prepared = ['host' => $api_host, 'mode' => 'all', 'assigned' => $assigned];
			$message = Prado::localize('This API host will not be limited by an assigned Console ACL. Resource permissions are unchanged.');
			$html = Miscellaneous::html_value($message);
		} else {
			$prepared = $this->prepareSelectedResourceAccess($api_host, $jobs, $error_el_id);
			if ($prepared === null) {
				return false;
			}
			$html = ConsoleACL::renderPreview($prepared);
		}
		$checksum = ConsoleACL::checksum($prepared);
		if ($checksum === '') {
			$this->updateError($error_el_id, 'Unable to prepare Console ACL preview.');
			return false;
		}
		$selection = ConsoleACL::checksum(['host' => $api_host, 'mode' => $prepared['mode'],
			'jobs' => $prepared['jobs'] ?? []]);
		$this->setViewState('access_preview', ['selection' => $selection, 'checksum' => $checksum]);
		$cb->hide($error_el_id);
		$cb->update($preview_el_id, $html);
		return true;
	}

	/**
	 * Show when a host is assigned to more than one Web user.
	 *
	 * @param string $api_host API host name
	 * @param string $notice_el_id shared-host notice element
	 */
	protected function setSharedAPIHostNotice($api_host, $notice_el_id): void
	{
		$count = $this->getModule('user_config')->getAPIHostUserCount($api_host);
		$cb = $this->getPage()->getCallbackClient();
		if ($count > 1) {
			$cb->show($notice_el_id);
		} else {
			$cb->hide($notice_el_id);
		}
	}

	/**
	 * Save only Console ACL assignment for one API host.
	 *
	 * @param string $api_host API host name
	 * @param bool $all_resources full access selection
	 * @param bool $selected_resources restricted access selection
	 * @param array $jobs selected Job names
	 * @param string $error_el_id error element identifier
	 * @param bool $partial whether a write may already have occurred
	 * @return bool true on success
	 */
	protected function saveResourceAccess($api_host, $all_resources, $selected_resources, $jobs, $error_el_id, &$partial): bool
	{
		$partial = false;
		$preview = $this->getViewState('access_preview', '');
		if ($all_resources === $selected_resources) {
			$this->updateError($error_el_id, 'Select one access mode.');
			return false;
		}
		if ($all_resources) {
			$assigned = $this->isAPIHostConsole($api_host);
			if ($assigned === null) {
				$this->updateError($error_el_id, 'Unable to determine Console ACL assignment.');
				return false;
			}
			$prepared = ['host' => $api_host, 'mode' => 'all', 'assigned' => $assigned];
		} else {
			$prepared = $this->prepareSelectedResourceAccess($api_host, $jobs, $error_el_id);
			if ($prepared === null) {
				return false;
			}
		}
		$selection = ConsoleACL::checksum(['host' => $api_host, 'mode' => $prepared['mode'],
			'jobs' => $prepared['jobs'] ?? []]);
		$checksum = ConsoleACL::checksum($prepared);
		if ($checksum === '') {
			$this->updateError($error_el_id, 'Unable to prepare Console ACL preview.');
			return false;
		}
		if (is_array($preview)) {
			if (!key_exists('selection', $preview) || !key_exists('checksum', $preview) ||
				!is_string($preview['selection']) ||
				($preview['checksum'] !== null && !is_string($preview['checksum']))) {
				$this->updateError($error_el_id, 'Invalid Console ACL preview.');
				return false;
			}
			if ($preview['selection'] === $selection &&
				($preview['checksum'] === null || !hash_equals($preview['checksum'], $checksum))) {
				$this->updateError($error_el_id, 'The Console ACL preview is no longer up to date. Generate a new preview before saving.');
				return false;
			}
		} elseif ($preview !== '') {
			$this->updateError($error_el_id, 'Invalid Console ACL preview.');
			return false;
		}
		$oauth_name = null;
		$host = $this->getModule('host_config')->getHostConfig($api_host);
		if (!is_array($host) || !isset($host['auth_type'])) {
			$this->updateError($error_el_id, 'Invalid API host.');
			return false;
		}
		if ($host['auth_type'] === AuthOAuth2::NAME) {
			$client_id = $host['client_id'];
			$current = $this->getModule('api')->get(['oauth2', 'clients', $client_id], $api_host, false);
			if ($current->error !== 0 || !is_object($current->output) ||
				!isset($current->output->name) || !is_string($current->output->name)) {
				$this->updateError($error_el_id, 'Unable to load API account settings.');
				return false;
			}
			$oauth_name = $current->output->name;
		}
		$this->setViewState('access_preview', '');
		$partial = true;
		if ($all_resources) {
			return $this->setResourceConsole($api_host, '', $error_el_id, '', null, $oauth_name);
		}
		$console = $this->setJobResourceAccess($api_host, $prepared, $error_el_id);
		if ($console === '') {
			return false;
		}
		return $this->setResourceConsole($api_host, $console, $error_el_id, $prepared['director'], $prepared['jobs'], $oauth_name);
	}

	/**
	 * Save only resource permissions of an API account.
	 *
	 * @param string $api_host API host name
	 * @param array $permissions resource permissions
	 * @param string $error_el_id error element identifier
	 * @return bool true on success
	 */
	protected function saveResourcePermissions($api_host, $permissions, $error_el_id): bool
	{
		$host = $this->getModule('host_config')->getHostConfig($api_host);
		if (!$host || !is_array($permissions)) {
			$this->updateError($error_el_id, 'Invalid API host or resource permissions.');
			return false;
		}
		$misc = $this->getModule('misc');
		foreach (['dir' => 'dir_res_perm', 'sd' => 'sd_res_perm', 'fd' => 'fd_res_perm', 'bcons' => 'bcons_res_perm'] as $type => $key) {
			if (!key_exists($key, $permissions) || !is_array($permissions[$key]) ||
				!$misc->isValidResourcePermissions($type, $permissions[$key])) {
				$this->updateError($error_el_id, 'Invalid resource permissions.');
				return false;
			}
		}
		if ($host['auth_type'] === AuthBasic::NAME) {
			$identity = $host['login'];
			$endpoint = ['basic', 'users', $identity];
			$payload = ['username' => $identity] + $permissions;
		} elseif ($host['auth_type'] === AuthOAuth2::NAME) {
			$identity = $host['client_id'];
			$endpoint = ['oauth2', 'clients', $identity];
			$current = $this->getModule('api')->get($endpoint, $api_host, false);
			if ($current->error !== 0 || !is_object($current->output) ||
				!isset($current->output->name) || !is_string($current->output->name)) {
				$this->updateError($error_el_id, 'Unable to load API account resource permissions.');
				return false;
			}
			$payload = ['client_id' => $identity, 'name' => $current->output->name] + $permissions;
		} else {
			$this->updateError($error_el_id, 'Unsupported API host authentication type.');
			return false;
		}
		$result = $this->getModule('api')->set($endpoint, $payload, $api_host, false);
		if ($result->error !== 0) {
			$this->updateError($error_el_id, 'Unable to save resource permissions.');
			return false;
		}
		if ($host['auth_type'] === AuthOAuth2::NAME) {
			$oa2 = new OAuth2Record();
			$oa2::deleteByPk($api_host);
		}
		$this->setViewState('access_preview', '');
		$this->setViewState('permissions_loaded_host', '');
		return true;
	}

	/**
	 * Get the only Director configured for an API host.
	 *
	 * @param string $api_host API host name
	 * @param string $error_el_id error element identifier
	 * @return string Director name or empty string on error
	 */
	protected function getAPIHostDirector($api_host, $error_el_id): string
	{
		$result = $this->getModule('api')->get(['directors'], $api_host, false);
		$misc = $this->getModule('misc');
		if ($result->error !== 0 || !is_array($result->output) || count($result->output) !== 1 ||
			!is_string($result->output[0]) ||
			!$misc->isValidName($result->output[0])) {
			$this->updateError($error_el_id, 'Unable to identify one Director for the selected API host.');
			return '';
		}
		return $result->output[0];
	}

	/**
	 * Clear resource permission values from an access window.
	 *
	 * @param object $control resource permissions control
	 */
	protected function clearAPIHostResourcePermissions($control): void
	{
		$empty = [
			'dir_res_perm' => [],
			'sd_res_perm' => [],
			'fd_res_perm' => [],
			'bcons_res_perm' => []
		];
		$cb = $this->getPage()->getCallbackClient();
		$cb->callClientFunction($control->ClientID . 'ResourcePermissions.set_user_props', [$empty]);
	}

	/**
	 * Set API host job list control.
	 *
	 * @param object $control control to set jobs
	 * @param string $api_host API host name
	 * @param string $error_el_id error element identifier
	 * @param bool|null $console assigned Console state
	 * @return bool true if jobs were loaded
	 */
	protected function setAPIHostJobs($control, $api_host, $error_el_id, &$console): bool
	{
		$control->DataSource = [];
		$control->dataBind();
		$console = $this->isAPIHostConsole($api_host);
		if ($console === null) {
			$this->updateError($error_el_id, 'Unable to determine Console ACL assignment.');
			return false;
		}
		$jobs = $this->getAPIHostJobs($api_host, $error_el_id);
		if ($jobs === null) {
			return false;
		}
		$control->DataSource = $jobs['configured'] ? array_combine($jobs['configured'], $jobs['configured']) : [];
		$control->dataBind();
		if ($console) {
			$control->setSelectedValues($jobs['available']);
		}
		return true;
	}

	/**
	 * Set API host resource permissions control.
	 *
	 * @param object $control control to set permissions
	 * @param string $api_host API host name
	 * @param string $error_el_id error element identifier
	 */
	protected function setAPIHostResourcePermissions($control, $api_host, $error_el_id)
	{
		$state = false;
		$cb = $this->getPage()->getCallbackClient();
		$host_config = $this->getModule('host_config')->getHostConfig($api_host);
		if (count($host_config) == 0) {
			$emsg = "API host $api_host does not exist";
			$this->updateError($error_el_id, $emsg);
			return $state;
		}
		$result = null;
		if ($host_config['auth_type'] === AuthBasic::NAME) {
			$username = $host_config['login'];
			$result = $this->getModule('api')->get([
				'basic',
				'users',
				$username
			], $api_host, false);
			if ($result->error === 0) {
				$state = true;
			} else {
				$this->updateError($error_el_id, 'Unable to load API account resource permissions.');
				return $state;
			}
		} elseif ($host_config['auth_type'] === AuthOAuth2::NAME) {
			$client_id = $host_config['client_id'];
			$result = $this->getModule('api')->get([
				'oauth2',
				'clients',
				$client_id
			], $api_host, false);
			if ($result->error === 0) {
				$state = true;
			} else {
				$this->updateError($error_el_id, 'Unable to load API account resource permissions.');
				return $state;
			}
		}
		if ($result === null) {
			$this->updateError($error_el_id, 'Unsupported API host authentication type.');
			return false;
		}
		if ($state && !is_object($result->output)) {
			$this->updateError($error_el_id, 'Invalid API account response.');
			return false;
		}
		if ($state) {
			$misc = $this->getModule('misc');
			$items = $misc->objectToArray($result->output);
			$items = $misc->prepareResourcePermissionsConfig($items);
			$cb->callClientFunction(
				$control->ClientID . 'ResourcePermissions.set_user_props',
				[$items]
			);
		}
		return $state;
	}


	/**
	 * Save the already checked Console configuration and reload its Director.
	 *
	 * @param string $api_host API host name
	 * @param array $prepared prepared access data
	 * @param string $error_el_id error element identifier
	 * @return string Console name or empty string on error
	 */
	protected function setJobResourceAccess($api_host, array $prepared, $error_el_id)
	{
		$config = $prepared['config'];
		$config['Password'] = $this->getModule('crypto')->getRandomString(40);
		$config_json = json_encode($config);
		if ($config_json === false) {
			$this->updateError($error_el_id, 'Unable to prepare Console configuration.');
			return '';
		}
		$endpoint = ['config', 'dir', 'Console', $prepared['name']];
		$api = $this->getModule('api');
		if ($prepared['exists']) {
			$result = $api->set($endpoint, ['config' => $config_json], $api_host, false);
		} else {
			$result = $api->create($endpoint, ['config' => $config_json], $api_host, false);
		}
		if ($result->error !== 0) {
			$this->updateError($error_el_id, 'Unable to save Console configuration. Existing access may have been partially affected.');
			return '';
		}
		$director = $prepared['director'];
		$reload = $api->set([
			'console',
			'?director=' . rawurlencode($director)
		], ['reload'], $api_host, false);
		if ($reload->error !== 0 || !is_array($reload->output) || count($reload->output) !== 1 ||
			!is_string($reload->output[0]) || !preg_match('/^\*?reload$/i', trim($reload->output[0]))) {
			$this->updateError($error_el_id, 'Director reload could not be confirmed. Console configuration may have been partially applied.');
			return '';
		}
		return $prepared['name'];
	}

	/**
	 * Set resource access  with Consoles for given API host.
	 * If console is not given, full access is set.
	 *
	 * @param string $api_host API host name
	 * @param string $console console name
	 * @param string $error_el_id error message container element identifier
	 * @param string $director Director name for restricted access
	 * @param array|null $expected_jobs selected Jobs for a generated Console
	 * @param string|null $oauth_name existing OAuth2 client name
	 * @return bool console setting state, true for success, otherwise false
	 */
	protected function setResourceConsole($api_host, $console = '', $error_el_id = '', $director = '', ?array $expected_jobs = null, ?string $oauth_name = null): bool
	{
		$host_config = $this->getModule('host_config')->getHostConfig($api_host);
		if (count($host_config) === 0) {
			$this->updateError($error_el_id, 'Selected API host does not exist.');
			return false;
		}
		$misc = $this->getModule('misc');
		if (!is_string($console) || ($console !== '' && !$misc->isValidName($console))) {
			$this->updateError($error_el_id, 'Invalid Console name.');
			return false;
		}
		if ($console !== '' && (!is_string($director) || !$misc->isValidName($director))) {
			$this->updateError($error_el_id, 'Invalid Director name.');
			return false;
		}
		if ($host_config['auth_type'] === AuthBasic::NAME) {
			$username = $host_config['login'];
			$config = ['username' => $username];
			$endpoint = ['basic', 'users', $username];
		} elseif ($host_config['auth_type'] === AuthOAuth2::NAME) {
			if ($oauth_name === null) {
				$this->updateError($error_el_id, 'Unable to determine OAuth2 client name.');
				return false;
			}
			$client_id = $host_config['client_id'];
			$config = ['client_id' => $client_id, 'name' => $oauth_name];
			$endpoint = ['oauth2', 'clients', $client_id];
		} else {
			$this->updateError($error_el_id, 'Unsupported API host authentication type.');
			return false;
		}
		if ($console === '') {
			$config['bconsole_cfg_path'] = '';
		} else {
			$config['console'] = $console;
			$config['director'] = $director;
		}
		$result = $this->getModule('api')->set($endpoint, $config, $api_host, false);
		if ($result->error !== 0) {
			$this->updateError($error_el_id, 'Unable to assign Console ACL. Changes may have been partially applied.');
			return false;
		}
		if ($host_config['auth_type'] === AuthOAuth2::NAME) {
			$oa2 = new OAuth2Record();
			$oa2::deleteByPk($api_host);
		}
		if ($console !== '') {
			$jobs = $this->getModule('api')->get(['jobs', 'resnames'], $api_host, false);
			$directors = is_object($jobs->output) ? (array) $jobs->output : [];
			if ($jobs->error !== 0 || count($directors) !== 1 ||
				!key_exists($director, $directors) || !is_array($directors[$director])) {
				$this->updateError($error_el_id, 'Assigned Console access could not be confirmed. Changes may have been partially applied.');
				return false;
			}
			$actual_jobs = $directors[$director];
			foreach ($actual_jobs as $job) {
				if (!is_string($job) || $job === '') {
					$this->updateError($error_el_id, 'Assigned Console access could not be confirmed. Changes may have been partially applied.');
					return false;
				}
			}
			if ($expected_jobs !== null) {
				$expected = array_values(array_unique($expected_jobs));
				$actual = array_values(array_unique($actual_jobs));
				sort($expected, SORT_STRING);
				sort($actual, SORT_STRING);
				if ($expected !== $actual) {
					$this->updateError($error_el_id, 'Effective Job access differs from the selected Jobs. Changes may have been partially applied.');
					return false;
				}
			}
		}
		return true;
	}

}
