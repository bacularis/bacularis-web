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

use Bacularis\Common\Modules\AuditLog;
use Bacularis\Common\Modules\Errors\BaculaConfigError;
use Bacularis\Common\Modules\Miscellaneous;
use Bacularis\Web\Modules\BaculumWebPage;
use Bacularis\Web\Modules\ConsoleACL;
use Bacularis\Web\Modules\HostConfig;
use Bacularis\Web\Modules\JobInfo;
use Bacularis\Web\Modules\OAuth2Record;
use Bacularis\Web\Modules\WebUserConfig;
use Prado\Exceptions\TNotSupportedException;
use Prado\Prado;

/**
 * New user wizard page.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Page
 */
class NewUserWizard extends BaculumWebPage
{
	public const PREV_STEP = 'PrevStep';

	public function onLoad($param)
	{
		parent::onLoad($param);

		if ($this->IsPostBack || $this->IsCallback) {
			return;
		}
	}

	public function onPreRender($param)
	{
		parent::onPreRender($param);
		if ($this->IsCallBack) {
			return;
		}
		$step_index = $this->NewJobWizard->getActiveStepIndex();
		$prev_step = $this->getPrevStep();
		$this->setPrevStep($step_index);
		if ($prev_step > $step_index) {
			return;
		}
		switch ($step_index) {
			case 0:	{
				$this->setOrganizations();
				break;
			}
			case 1:	{
				$this->setRoles();
				$this->setRoleWindow();
				break;
			}
			case 2: {
				$this->setAPIHosts();
				$this->setAPIHostGroups();
				break;
			}
			case 3: {
				break;
			}
			case 4: {
				break;
			}
		}
	}

	/**
	 * Check that the wizard is creating a new Web user.
	 *
	 * @return bool true if the user does not exist
	 */
	private function isNewUserAvailable(): bool
	{
		$org_id = $this->Organization->getValue() ?? '';
		$user_id = $this->Username->Value;
		if (is_string($user_id) && $user_id !== '' &&
			!$this->getModule('user_config')->userExists($org_id, $user_id)) {
			$this->setViewState('duplicate_user', false);
			$this->setViewState('wizard_error', '');
			if ($this->IsCallback) {
				$this->getCallbackClient()->hide('new_user_wizard_error');
			}
			return true;
		}
		$message = 'Username with the given name already exists.';
		if (!is_string($user_id) || $user_id === '') {
			$message = 'Field required.';
		}
		$this->setViewState('duplicate_user', $message !== 'Field required.');
		$this->setWizardError($message);
		return false;
	}

	/**
	 * Show a wizard error without exposing account or API credentials.
	 *
	 * @param string $message message to display
	 */
	private function setWizardError(string $message): void
	{
		$message = Prado::localize($message);
		$this->setViewState('wizard_error', $message);
		if ($this->IsCallback) {
			$cb = $this->getCallbackClient();
			$error = Miscellaneous::html_value($message);
			$cb->update('new_user_wizard_error', $error);
			$cb->show('new_user_wizard_error');
		}
	}

	/**
	 * Stop navigation before any account or resource can be created for an existing user.
	 *
	 * @param TWizard $sender wizard control
	 * @param TWizardNavigationEventParameter $param navigation parameters
	 */
	public function wizardNext($sender, $param): void
	{
		if ($param->getCurrentStepIndex() === 0 && !$this->isNewUserAvailable()) {
			$param->setCancelNavigation(true);
		}
	}

	/**
	 * Set role list control.
	 *
	 * @param null|mixed $selected_value
	 */
	private function setRoles($selected_value = null)
	{
		// Selected values
		$selected = $this->getMultiSelectValues($this->UserRoles);

		// set roles
		$role_items = [];
		$roles = $this->getModule('user_role')->getRoles();
		$roles_orig = array_keys($roles);
		natcasesort($roles_orig);
		$roles_sort = array_values($roles_orig);
		for ($i = 0; $i < count($roles_sort); $i++) {
			$role_items[$roles_sort[$i]] = $roles[$roles_sort[$i]]['long_name'] ?: $roles_sort[$i];
		}

		// Update indices because there can be indice shift (added new indice(s))
		$selected_indices = [];
		$i = 0;
		foreach ($role_items as $role_name => $name) {
			if (in_array($role_name, $selected) || $role_name === $selected_value) {
				$selected_indices[] = $i;
			}
			$i++;
		}

		$this->UserRoles->DataSource = $role_items;
		if (count($selected_indices) > 0) {
			$this->UserRoles->setSelectedIndices($selected_indices);
		}
		$this->UserRoles->dataBind();
	}

	private function setOrganizations()
	{
		$org_config = $this->getModule('org_config');
		$orgs = $org_config->getConfig();
		$ids = array_keys($orgs);
		$names = array_map(fn ($org) => $org['full_name'], $orgs);
		$org_vals = array_combine($ids, $names);
		asort($org_vals, SORT_NATURAL | SORT_FLAG_CASE);
		$this->Organization->setData($org_vals);
		$this->Organization->createDirective();
	}

	/**
	 * Save role.
	 * Saves values from modal popup.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function saveRole($sender, $param)
	{
		if (!$this->isNewUserAvailable()) {
			return;
		}
		$role = $this->Role->Text;
		$this->getCallbackClient()->hide('role_window_role_exists');
		$config = $this->getModule('user_role')->getRole($role);
		if (count($config) > 0) {
			$this->getCallbackClient()->show('role_window_role_exists');
			return;
		}
		$config = [];
		$config['long_name'] = $this->RoleLongName->Text;
		$config['description'] = $this->RoleDescription->Text;

		$selected = $this->getMultiSelectValues($this->RoleResources);
		$config['resources'] = implode(',', $selected);
		$config['enabled'] = $this->RoleEnabled->Checked ? 1 : 0;
		$this->getModule('role_config')->setRoleConfig($role, $config);
		$this->setRoles($role);
		$this->getCallbackClient()->callClientFunction('oRoles.save_role_cb');
	}

	/**
	 * Initialize values in role modal window.
	 *
	 */
	public function setRoleWindow()
	{
		// set role resources
		$resources = $this->getModule('page_category')->getCategories(false);
		$this->RoleResources->DataSource = array_combine($resources, $resources);
		$this->RoleResources->dataBind();
	}

	/**
	 * Set API host list - generic method.
	 *
	 * @param object $control control object
	 * @param null|mixed $selected_value
	 */
	private function setAPIHostControl($control, $selected_value = null)
	{
		// get existing selection (if any)
		$selected = $this->getMultiSelectValues($control);

		$host_config = $this->getModule('host_config')->getConfig();
		$api_hosts_orig = array_keys($host_config);
		natcasesort($api_hosts_orig);
		$api_hosts = array_values($api_hosts_orig);

		// Update indices because there can be indice shift (added new indice(s))
		$selected_indices = [];
		for ($i = 0; $i < count($api_hosts); $i++) {
			if (in_array($api_hosts[$i], $selected) || $api_hosts[$i] === $selected_value) {
				$selected_indices[] = $i;
			}
		}

		$control->DataSource = array_combine($api_hosts, $api_hosts);
		if (count($selected_indices) > 0) {
			try {
				$control->setSelectedIndices($selected_indices);
			} catch (TNotSupportedException $e) {
				// for single value TDropDownList the SelectedIndices is read-only
				try {
					$control->setSelectedValue($selected_value);
				} catch (Exception $e) {
				}
			}
		}
		$control->dataBind();
	}

	/**
	 * Set API host group list - generic method.
	 *
	 * @param object $control control object
	 * @param null|mixed $selected_value
	 */
	private function setAPIHostGroupControl($control, $selected_value = null)
	{
		// get existing selection (if any)
		$selected = $this->getMultiSelectValues($control);

		$host_group_config = $this->getModule('host_group_config')->getConfig();
		$api_host_groups_orig = array_keys($host_group_config);
		natcasesort($api_host_groups_orig);
		$api_host_groups = array_values($api_host_groups_orig);

		// Update indices because there can be indice shift (added new indice(s))
		$selected_indices = [];
		for ($i = 0; $i < count($api_host_groups); $i++) {
			if (in_array($api_host_groups[$i], $selected) || $api_host_groups[$i] === $selected_value) {
				$selected_indices[] = $i;
			}
		}

		$control->DataSource = array_combine($api_host_groups, $api_host_groups);
		if (count($selected_indices) > 0) {
			try {
				$control->setSelectedIndices($selected_indices);
			} catch (TNotSupportedException $e) {
				// for single value TDropDownList the SelectedIndices is read-only
				try {
					$control->setSelectedValue($selected_value);
				} catch (Exception $e) {
				}
			}
		}
		$control->dataBind();
	}

	/**
	 * Special treating API hosts validator that needs
	 * to be enabled/disabled depending on selected option.
	 *
	 * @param mixed $sender
	 * @param mixed $param
	 */
	public function checkAPIHostsValidator($sender, $param)
	{
		$sender->enabled = $this->APIHostsOpt->Checked;
	}

	/**
	 * Special treating API host groups validator that needs
	 * to be enabled/disabled depending on selected option.
	 *
	 * @param mixed $sender
	 * @param mixed $param
	 */
	public function checkAPIHostGroupsValidator($sender, $param)
	{
		$sender->enabled = $this->APIHostGroupsOpt->Checked;
	}

	/**
	 * Set API host list control.
	 *
	 * @param string $selected_value selected value
	 */
	private function setAPIHosts($selected_value = null)
	{
		// Set API hosts in main API host list
		$this->setAPIHostControl($this->UserAPIHosts, $selected_value);

		// Set API hosts in API new host group window
		$this->setAPIHostControl($this->NewAPIHostGroupAPIHosts, $selected_value);
	}

	/**
	 * Set API host group list control.
	 *
	 * @param string $selected_value selected value
	 */
	private function setAPIHostGroups($selected_value = null)
	{
		$this->setAPIHostGroupControl($this->UserAPIHostGroups, $selected_value);
	}

	/**
	 * Load admin API host list used for creating other API host accounts.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param parameter object
	 */
	public function loadAdminAPIHosts($sender, $param)
	{
		$this->setAPIHostControl($this->AdminAPIHost, 'Main');
	}

	/**
	 * Create API host on the API host side and on Web side as well.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param event parameter
	 */
	public function createAPIHost($sender, $param)
	{
		if (!$this->isNewUserAvailable()) {
			return;
		}
		$host_config = $this->getModule('host_config');
		$admin_api_host = $this->AdminAPIHost->getSelectedValue();
		if (!$host_config->hostConfigExists($admin_api_host)) {
			return;
		}

		// Prepare parameters for API host config
		$api_host = $host_config->getHostConfig($admin_api_host);
		$new_web = [
			'auth_type' => '',
			'login' => '',
			'password' => '',
			'client_id' => '',
			'client_secret' => '',
			'redirect_uri' => '',
			'scope' => ''
		];
		$new_web['protocol'] = $api_host['protocol'];
		$new_web['address'] = $api_host['address'];
		$new_web['port'] = $api_host['port'];
		$new_web['url_prefix'] = '';
		$new_web['auth_type'] = $api_host['auth_type'];
		$new_api['name'] = $name = trim($this->NewAPIHostName->Text);
		if (empty($name)) {
			$name = $api_host['address'];
		}
		$crypto = $this->getModule('crypto');
		if ($api_host['auth_type'] === 'basic') {
			// Sanitize basic user string
			$basic_user = preg_replace('/[^a-zA-Z0-9]+/', '', $name);
			if (empty($basic_user)) {
				// if user empty, generate user name
				$basic_user = 'user' . $crypto->getRandomString(10);
			}
			$new_api['username'] = $new_web['login'] = $basic_user;
			$new_api['password'] = $new_web['password'] = $crypto->getRandomString(40);
			$new_api['bconsole_cfg_path'] = '';
		} elseif ($api_host['auth_type'] === 'oauth2') {
			$new_api['client_id'] = $new_web['client_id'] = $crypto->getRandomString(32);
			$new_api['client_secret'] = $new_web['client_secret'] = $crypto->getRandomString(50);
			$new_api['redirect_uri'] = $new_web['redirect_uri'] = $api_host['redirect_uri'];
			$new_api['scope'] = $new_web['scope'] = 'console jobs directors clients storages devices volumes pools bvfs joblog filesets schedules config oauth2';
		}

		$cb = $this->getCallbackClient();
		$eid = 'new_api_host_window_error';
		$cb->hide($eid);
		if ($host_config->hostConfigExists($name)) {
			// API host name already exists, stop here
			$emsg = "Host '$name' already exists. Please choose different name.";
			$error_message = Miscellaneous::html_value($emsg);
			$cb->update($eid, $error_message);
			$cb->show($eid);
			return;
		}


		$result = new StdClass();
		$result->error = -1;
		$result->output = 'Internal error';

		// save API host config on API side
		if ($api_host['auth_type'] === 'basic') {
			$result = $this->getModule('api')->create([
				'basic',
				'users',
				$new_api['username']
			], $new_api, $admin_api_host);
		} elseif ($api_host['auth_type'] === 'oauth2') {
			$result = $this->getModule('api')->create([
				'oauth2',
				'clients',
				$new_api['client_id']
			], $new_api, $admin_api_host);
		}

		if ($result->error === 0) {
			// save API host config on Web side
			$config = $host_config->getConfig();
			$config[$name] = $new_web;
			$result = $host_config->setConfig($config);
			if ($result !== true) {
				// Error
				$cb->update(
					$this->NewAPIHostError,
					'Error while creating API account'
				);
				$this->NewAPIHostError->Display = 'Dynamic';
			} else {
				$this->setAPIHosts($name);
				// Everything fine - close window
				$cb->callClientFunction(
					'oAPIHosts.show_new_api_host_window',
					[false]
				);
			}
		} else {
			// Error
			$error_message = Miscellaneous::html_value($result->output);
			$cb->update(
				$this->NewAPIHostError,
				$error_message
			);
			$this->NewAPIHostError->Display = 'Dynamic';
		}
	}

	/**
	 * Create API host group.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function createAPIHostGroup($sender, $param)
	{
		if (!$this->isNewUserAvailable()) {
			return;
		}
		$hgc = $this->getModule('host_group_config');
		$host_group_name = trim($this->NewAPIHostGroupName->Text);
		$host_exists = $hgc->isHostGroupConfig($host_group_name);
		$cfg_group = [];
		$cfg_group['name'] = $host_group_name;
		$cfg_group['description'] = $this->NewAPIHostGroupDescription->Text;

		if ($host_exists) {
			$this->getCallbackClient()->show('api_host_group_window_group_exists');
			return;
		}

		// set API hosts config value
		$selected_indices = $this->NewAPIHostGroupAPIHosts->getSelectedIndices();
		$api_hosts = [];
		foreach ($selected_indices as $indice) {
			for ($i = 0; $i < $this->NewAPIHostGroupAPIHosts->getItemCount(); $i++) {
				if ($i === $indice) {
					$api_hosts[] = $this->NewAPIHostGroupAPIHosts->Items[$i]->Value;
				}
			}
		}
		$cfg_group['api_hosts'] = $api_hosts;

		$config[$host_group_name] = $cfg_group;
		$result = $hgc->setHostGroupConfig($host_group_name, $cfg_group);
		$this->getCallbackClient()->hide('new_api_host_group_window');

		if ($result === true) {
			$this->getModule('audit')->audit(
				AuditLog::TYPE_INFO,
				AuditLog::CATEGORY_APPLICATION,
				"Create API host group. Name: $host_group_name"
			);
			$this->setAPIHostGroups($host_group_name);
		} else {
			$this->getModule('audit')->audit(
				AuditLog::TYPE_ERROR,
				AuditLog::CATEGORY_APPLICATION,
				"Error while creating API host group. Name: $host_group_name"
			);
			$error_message = Miscellaneous::html_value($result->output);
			$this->getCallbackClient()->update(
				$this->NewAPIHostGroupError,
				$error_message
			);
			$this->NewAPIHostGroupError->Display = 'Dynamic';
		}
	}

	/**
	 * Set resource API host list control.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param event parameter object
	 */
	public function setAPIHostList($sender, $param)
	{
		$api_hosts = $this->getAPIHostsWithConsoles();
		$this->getCallbackClient()->callClientFunction(
			'oAPIHostList.update',
			[$api_hosts]
		);
	}

	/**
	 * Get API host list with assigned console (if any)
	 *
	 * @return array api hosts with consoles
	 */
	private function getAPIHostsWithConsoles()
	{
		$host_config = $this->getModule('host_config')->getConfig();
		$ahg = $this->getModule('host_group_config');

		$hosts = [];
		$groups = [];
		if ($this->APIHostsOpt->Checked) {
			$selected_indices = $this->UserAPIHosts->getSelectedIndices();
			foreach ($selected_indices as $indice) {
				for ($i = 0; $i < $this->UserAPIHosts->getItemCount(); $i++) {
					if ($i === $indice) {
						$hosts[] = $this->UserAPIHosts->Items[$i]->Value;
					}
				}
			}
		} elseif ($this->APIHostGroupsOpt->Checked) {
			$selected_indices = $this->UserAPIHostGroups->getSelectedIndices();
			foreach ($selected_indices as $indice) {
				for ($i = 0; $i < $this->UserAPIHostGroups->getItemCount(); $i++) {
					if ($i === $indice) {
						$groups[] = $this->UserAPIHostGroups->Items[$i]->Value;
					}
				}
			}
			$hosts = $ahg->getAPIHostsByGroups($groups);
		}

		// the same API host can be in many API groups, so consider only unique API hosts
		$hosts = array_unique($hosts);
		// reindexing after making unique
		$hosts = array_values($hosts);

		$api_hosts = [];
		for ($i = 0; $i < count($hosts); $i++) {
			if (!key_exists($hosts[$i], $host_config)) {
				continue;
			}
			$console = null;
			$endpoint = [];
			if ($host_config[$hosts[$i]]['auth_type'] == 'basic') {
				$endpoint = ['basic', 'users', $host_config[$hosts[$i]]['login']];
			} elseif ($host_config[$hosts[$i]]['auth_type'] == 'oauth2') {
				$endpoint = ['oauth2', 'clients', $host_config[$hosts[$i]]['client_id']];
			}
			if ($endpoint) {
				$account = $this->getModule('api')->get($endpoint, $hosts[$i], false);
				if ($account->error === 0 && is_object($account->output) &&
					property_exists($account->output, 'bconsole_cfg_path') &&
					is_string($account->output->bconsole_cfg_path)) {
					$console = $account->output->bconsole_cfg_path !== '';
				}
			}
			$api_hosts[] = [
				'api_host' => $hosts[$i],
				'console' => $console
			];
		}
		return $api_hosts;
	}

	/**
	 * Set API host job list control.
	 *
	 * @param string $api_host API host name
	 */
	private function setAPIHostJobs($api_host): bool
	{
		$this->APIHostJobs->DataSource = [];
		$this->APIHostJobs->dataBind();
		$result = $this->getModule('api')->get(['config', 'dir', 'Job'], $api_host, false);
		if ($result->error !== 0 || !is_array($result->output)) {
			$this->setConsoleError('Unable to load configured Jobs from the selected API host.');
			return false;
		}
		$jobs = [];
		foreach ($result->output as $item) {
			if (!is_object($item) || !isset($item->Job) || !is_object($item->Job) ||
				!isset($item->Job->Name) || !is_string($item->Job->Name) || $item->Job->Name === '') {
				$this->setConsoleError('Invalid configured Job list.');
				return false;
			}
			$jobs[] = $item->Job->Name;
		}
		$current = $this->getModule('api')->get(['jobs', 'resnames'], $api_host, false);
		if ($current->error !== 0 || !is_object($current->output)) {
			$this->setConsoleError('Unable to load Jobs from the selected Director.');
			return false;
		}
		$directors = (array) $current->output;
		if (count($directors) !== 1 || !is_string(key($directors)) || key($directors) === '' ||
			!is_array(current($directors))) {
			$this->setConsoleError('Unable to identify one Director for the selected API host.');
			return false;
		}
		foreach (current($directors) as $job) {
			if (!is_string($job) || !in_array($job, $jobs, true)) {
				$this->setConsoleError('Director Job list differs from the configuration on disk.');
				return false;
			}
		}
		$this->APIHostJobs->DataSource = $jobs ? array_combine($jobs, $jobs) : [];
		$this->APIHostJobs->dataBind();
		return true;
	}

	/**
	 * Check that the selected API host belongs to this wizard's user.
	 *
	 * @param string $api_host API host name
	 * @return bool true if the host can be managed
	 */
	private function isWizardAPIHostAllowed($api_host): bool
	{
		if (!is_string($api_host) || $api_host === '' || $api_host === HostConfig::MAIN_CATALOG_HOST) {
			return false;
		}
		$host = $this->getModule('host_config')->getHostConfig($api_host);
		if (count($host) === 0) {
			return false;
		}
		$hosts = [];
		if ($this->APIHostsOpt->Checked) {
			$hosts = $this->getMultiSelectValues($this->UserAPIHosts);
		} elseif ($this->APIHostGroupsOpt->Checked) {
			$groups = $this->getMultiSelectValues($this->UserAPIHostGroups);
			$host_groups = $this->getModule('host_group_config');
			$hosts = $host_groups->getAPIHostsByGroups($groups);
		}
		return in_array($api_host, $hosts, true);
	}

	/**
	 * Set API host console list control.
	 *
	 * @param null|TCallback $sender sender object
	 * @param null|TCallbackEventParameter parameter object
	 * @param mixed $param
	 */
	public function setAPIHostConsoles($sender, $param): bool
	{
		// get existing selection (if any)
		$selected = '';
		if (is_object($param)) {
			$selected = $param->getCallbackParameter();
		}

		// get new consoles from API host
		$consoles = [];
		$api_host = $this->AccessWindowAPIHost->Value;
		if (!$this->isWizardAPIHostAllowed($api_host)) {
			$this->setConsoleError('Selected API host is not assigned to this user.');
			return false;
		}
		if ($sender !== null && $this->getViewState('access_loaded_host', '') !== $api_host) {
			$this->setConsoleError('Reload access settings before saving.');
			return false;
		}
		$result = $this->getModule('api')->get(['config', 'dir', 'Console'], $api_host, false);
		if ($result->error === 0 && is_array($result->output)) {
			foreach ($result->output as $item) {
				if (!is_object($item) || !isset($item->Console->Name) || !is_string($item->Console->Name)) {
					$this->setConsoleError('Invalid Console list.');
					return false;
				}
				$consoles[] = $item->Console->Name;
			}
		} else {
			$this->setConsoleError('Unable to load Consoles from the selected API host.');
			return false;
		}

		$this->APIHostConsoles->DataSource = $consoles ? array_combine($consoles, $consoles) : [];
		if ($selected) {
			$this->APIHostConsoles->setSelectedValue($selected);
		}
		$this->APIHostConsoles->dataBind();
		return true;
	}

	/**
	 * Set custom console control.
	 *
	 * @param mixed $api_host
	 */
	private function setAPIHostCustomConsole($api_host): bool
	{
		$component_name = $this->getTargetDirector($api_host);
		if ($component_name === '') {
			return false;
		}
		$this->ConsoleConfig->setHost($api_host);
		$this->ConsoleConfig->setComponentName($component_name);
		$this->ConsoleConfig->setLoadValues(false);
		$this->ConsoleConfig->IsDirectiveCreated = false;
		$this->ConsoleConfig->raiseEvent('OnDirectiveListLoad', $this, null);
		return true;
	}

	/**
	 * Load API host resources list control.
	 *
	 * @param TActiveDropDownList $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function loadConsoleWindow($sender, $param)
	{
		$this->setViewState('access_loaded_host', '');
		$this->setViewState('access_preview', '');
		$this->APIHostJobs->DataSource = [];
		$this->APIHostJobs->dataBind();
		$this->APIHostConsoles->DataSource = [];
		$this->APIHostConsoles->dataBind();
		$this->ConsoleConfig->setHost('');
		$this->ConsoleConfig->setComponentName('');
		$api_host = $param->getCallbackParameter();
		$this->NewAPIHostConsoleError->Display = 'None';
		if ($this->AccessWindowAPIHost->Value !== $api_host ||
			!$this->isWizardAPIHostAllowed($api_host)) {
			$this->setConsoleError('Selected API host is not assigned to this user.');
			return;
		}
		if (!$this->setAPIHostJobs($api_host)) {
			return;
		}
		if (!$this->setAPIHostConsoles(null, null)) {
			return;
		}
		if (!$this->setAPIHostCustomConsole($api_host)) {
			$this->ConsoleConfig->setHost('');
			$this->ConsoleConfig->setComponentName('');
			return;
		}
		$this->setViewState('access_loaded_host', $api_host);
		$cb = $this->getCallbackClient();
		$count = $this->getModule('user_config')->getAPIHostUserCount($api_host);
		if ($count > 0) {
			$cb->show('new_user_shared_api_host');
		} else {
			$cb->hide('new_user_shared_api_host');
		}
		$cb->callClientFunction('oConsoleWindow.set_loaded_cb', [$api_host]);
	}

	/**
	 * Preview ACLs for the selected Jobs without modifying a Console.
	 *
	 * @param TActiveLinkButton $sender callback sender
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function previewSelectedJobs($sender, $param): void
	{
		$api_host = $this->AccessWindowAPIHost->Value;
		$jobs = $this->getMultiSelectValues($this->APIHostJobs);
		$selected = array_values(array_unique($jobs));
		sort($selected, SORT_STRING);
		$selection = ConsoleACL::checksum(['host' => $api_host, 'mode' => 'selected',
			'jobs' => $selected]);
		$this->setViewState('access_preview', ['selection' => $selection, 'checksum' => null]);
		$cb = $this->getCallbackClient();
		if (!$this->isWizardAPIHostAllowed($api_host) ||
			$this->getViewState('access_loaded_host', '') !== $api_host ||
			!$this->SelectedJobs->Checked) {
			$this->setConsoleError('Reload access settings before generating a preview.');
			return;
		}
		$prepared = $this->prepareWizardConsole($api_host, $jobs);
		if ($prepared === null) {
			return;
		}
		$checksum = ConsoleACL::checksum($prepared);
		if ($checksum === '') {
			$this->setConsoleError('Unable to prepare Console ACL preview.');
			return;
		}
		$selection = ConsoleACL::checksum(['host' => $api_host, 'mode' => 'selected',
			'jobs' => $prepared['jobs']]);
		$this->setViewState('access_preview', ['selection' => $selection, 'checksum' => $checksum]);
		$this->NewAPIHostConsoleError->Display = 'None';
		$cb = $this->getCallbackClient();
		$html = ConsoleACL::renderPreview($prepared);
		$cb->update('new_user_console_preview_pending', $html);
		$cb->callClientFunction('oConsoleWindow.show_preview_cb', [$api_host, $jobs]);
	}

	/**
	 * Set all possible command ACLs used by Bacularis Web.
	 * It is used in the new console window.
	 *
	 * @param TActiveLinkButton $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function setAllCommandAcls($sender, $param)
	{
		$api_host = $this->AccessWindowAPIHost->Value;
		if (!$this->isWizardAPIHostAllowed($api_host) ||
			$this->getViewState('access_loaded_host', '') !== $api_host ||
			$this->ConsoleConfig->getHost() !== $api_host) {
			$this->setConsoleError('Reload access settings before saving.');
			return;
		}
		$config = (object) [
			"CommandAcl" => JobInfo::COMMAND_ACL_USED_BY_WEB
		];
		$this->ConsoleConfig->loadConfig($sender, $param, 'ondirectivelistload', $config);
		$this->getCallbackClient()->callClientFunction('oBaculaConfigSection.show_sections', [true]);
	}

	/**
	 * Allow saving a custom Console only for the loaded API host.
	 *
	 * @param TCustomValidator $sender sender object
	 * @param TServerValidateEventParameter $param event parameter
	 */
	public function validateConsoleHost($sender, $param): void
	{
		$target = $this->getCallbackEventTarget();
		if ($target !== $this->ConsoleConfig->Save) {
			return;
		}
		if (!$this->isNewUserAvailable()) {
			$param->IsValid = false;
			return;
		}
		$api_host = $this->AccessWindowAPIHost->Value;
		$param->IsValid = $this->isWizardAPIHostAllowed($api_host) &&
			$this->getViewState('access_loaded_host', '') === $api_host &&
			$this->ConsoleConfig->getHost() === $api_host;
		if (!$param->IsValid) {
			$this->setConsoleError('Reload access settings before saving.');
		}
	}

	/**
	 * Set access to resources for specific API host.
	 *
	 * @param TActiveLinkButton $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function setResourceAccess($sender, $param)
	{
		if (!$this->isNewUserAvailable()) {
			return;
		}
		$api_host = $this->AccessWindowAPIHost->Value;
		$this->NewAPIHostConsoleError->Display = 'None';
		if (!$this->isWizardAPIHostAllowed($api_host)) {
			$this->setConsoleError('Selected API host is not assigned to this user.');
			return;
		}
		if ($this->getViewState('access_loaded_host', '') !== $api_host) {
			$this->setConsoleError('Reload access settings before saving.');
			return;
		}
		$modes = (int) $this->SelectedJobs->Checked + (int) $this->ExistingConsole->Checked +
			(int) $this->FullAccess->Checked;
		if ($modes !== 1) {
			$this->setConsoleError('Select one access mode.');
			return;
		}
		if ($this->SelectedJobs->Checked) {
			$selected = $this->getMultiSelectValues($this->APIHostJobs);
			$saved = $this->setJobResourceAccess($api_host, $selected);
			if (!$saved) {
				$this->getCallbackClient()->callClientFunction('oConsoleWindow.preview_save_rejected_cb', []);
			} else {
				$this->getCallbackClient()->callClientFunction('oConsoleWindow.stop_preview', []);
			}
		} elseif ($this->ExistingConsole->Checked) {
			$this->setViewState('access_preview', '');
			$this->setViewState('access_loaded_host', '');
			$saved = $this->setExistingConsole($api_host);
		} elseif ($this->FullAccess->Checked) {
			$this->setViewState('access_preview', '');
			$this->setViewState('access_loaded_host', '');
			$saved = $this->setResourceConsole($api_host);
		} else {
			$this->setConsoleError('Select one access mode.');
			return;
		}
		if ($saved) {
			$this->getCallbackClient()->callClientFunction('oConsoleWindow.set_loaded_cb', ['']);
			$this->setAPIHostList(null, null);
		}
	}

	/**
	 * Show an error in the resource access window.
	 *
	 * @param string $message safe error message
	 */
	private function setConsoleError(string $message): void
	{
		$error = Miscellaneous::html_value($message);
		$cb = $this->getCallbackClient();
		$cb->update($this->NewAPIHostConsoleError, $error);
		$this->NewAPIHostConsoleError->Display = 'Dynamic';
	}

	/**
	 * Get the only Director of the selected API host.
	 *
	 * @param string $api_host API host name
	 * @return string Director name or empty string on error
	 */
	private function getTargetDirector($api_host): string
	{
		$result = $this->getModule('api')->get(['directors'], $api_host, false);
		$misc = $this->getModule('misc');
		if ($result->error !== 0 || !is_array($result->output) || count($result->output) !== 1 ||
			!is_string($result->output[0]) || !$misc->isValidName($result->output[0])) {
			$this->setConsoleError('Unable to identify one Director for the selected API host.');
			return '';
		}
		return $result->output[0];
	}

	/**
	 * Set resource access for selected Jobs and dependent resources.
	 *
	 * @param string $api_host API host name
	 * @param array $jobs Job names
	 * @return bool true on success
	 */
	private function setJobResourceAccess($api_host, $jobs): bool
	{
		$prepared = $this->prepareWizardConsole($api_host, $jobs);
		if ($prepared === null) {
			return false;
		}
		$preview = $this->getViewState('access_preview', '');
		$checksum = ConsoleACL::checksum($prepared);
		$selection = ConsoleACL::checksum(['host' => $api_host, 'mode' => 'selected',
			'jobs' => $prepared['jobs']]);
		if ($checksum === '') {
			$this->setConsoleError('Unable to prepare Console ACL preview.');
			return false;
		}
		if (is_array($preview)) {
			if (!key_exists('selection', $preview) || !key_exists('checksum', $preview) ||
				!is_string($preview['selection']) ||
				($preview['checksum'] !== null && !is_string($preview['checksum']))) {
				$this->setConsoleError('Invalid Console ACL preview.');
				return false;
			}
			if ($preview['selection'] === $selection &&
				($preview['checksum'] === null || !hash_equals($preview['checksum'], $checksum))) {
				$this->setConsoleError('The Console ACL preview is no longer up to date. Generate a new preview before saving.');
				return false;
			}
		} elseif ($preview !== '') {
			$this->setConsoleError('Invalid Console ACL preview.');
			return false;
		}
		$oauth_name = null;
		$host = $this->getModule('host_config')->getHostConfig($api_host);
		if (isset($host['auth_type']) && $host['auth_type'] === 'oauth2') {
			$client_id = $host['client_id'];
			$current = $this->getModule('api')->get(['oauth2', 'clients', $client_id], $api_host, false);
			if ($current->error !== 0 || !is_object($current->output) ||
				!isset($current->output->name) || !is_string($current->output->name)) {
				$this->setConsoleError('Unable to load API account settings.');
				return false;
			}
			$oauth_name = $current->output->name;
		}
		$this->setViewState('access_preview', '');
		$this->setViewState('access_loaded_host', '');
		$config = $prepared['config'];
		$config['Password'] = $this->getModule('crypto')->getRandomString(40);
		$config_json = json_encode($config);
		if ($config_json === false) {
			$this->setConsoleError('Unable to prepare Console configuration.');
			return false;
		}
		$api = $this->getModule('api');
		$endpoint = ['config', 'dir', 'Console', $prepared['name']];
		if ($prepared['exists']) {
			$result = $api->set($endpoint, ['config' => $config_json], $api_host, false);
		} else {
			$result = $api->create($endpoint, ['config' => $config_json], $api_host, false);
		}
		if ($result->error !== 0) {
			$this->setConsoleError('Unable to save Console configuration. Existing access may have been partially affected.');
			return false;
		}
		$director = $prepared['director'];
		$reload = $api->set([
			'console',
			'?director=' . rawurlencode($director)
		], ['reload'], $api_host, false);
		if ($reload->error !== 0 || !is_array($reload->output) || count($reload->output) !== 1 ||
			!is_string($reload->output[0]) || !preg_match('/^\*?reload$/i', trim($reload->output[0]))) {
			$this->setConsoleError('Director reload could not be confirmed. Console configuration may have been partially applied.');
			return false;
		}
		return $this->setResourceConsole($api_host, $prepared['name'], $director, $prepared['jobs'], $oauth_name);
	}

	/**
	 * Prepare the effective Console ACL for this wizard's selected Jobs.
	 *
	 * @param string $api_host target API host
	 * @param array $jobs selected Job names
	 * @return null|array prepared access or null on error
	 */
	private function prepareWizardConsole($api_host, $jobs): ?array
	{
		if (!is_array($jobs) || !$jobs) {
			$this->setConsoleError('Select at least one Job.');
			return null;
		}
		$director = $this->getTargetDirector($api_host);
		if ($director === '') {
			return null;
		}
		$api = $this->getModule('api');
		$result = $api->get(['config', 'dir', 'Job', '?apply_jobdefs=1'], $api_host, false);
		if ($result->error !== 0 || !is_array($result->output)) {
			$this->setConsoleError('Unable to load Job configuration from the selected API host.');
			return null;
		}
		$job_config = [];
		foreach ($result->output as $item) {
			if (!is_object($item) || !isset($item->Job) || !is_object($item->Job) ||
				!isset($item->Job->Name) || !is_string($item->Job->Name) || $item->Job->Name === '' ||
				key_exists($item->Job->Name, $job_config)) {
				$this->setConsoleError('Invalid Job configuration.');
				return null;
			}
			$job_config[$item->Job->Name] = $item->Job;
		}
		$current = $api->get(['jobs', 'resnames'], $api_host, false);
		if ($current->error !== 0 || !is_object($current->output)) {
			$this->setConsoleError('Unable to load Jobs from the selected Director.');
			return null;
		}
		$directors = (array) $current->output;
		if (count($directors) !== 1 || key($directors) !== $director || !is_array(current($directors))) {
			$this->setConsoleError('Director information is inconsistent for the selected API host.');
			return null;
		}
		foreach (current($directors) as $job) {
			if (!is_string($job) || !key_exists($job, $job_config)) {
				$this->setConsoleError('Director Job list differs from the configuration on disk.');
				return null;
			}
		}
		$error = '';
		$managed = ConsoleACL::prepare($api, $api_host, $jobs, $job_config, $error);
		if ($managed === null) {
			$this->setConsoleError($error);
			return null;
		}
		$name = 'Console - ' . $api_host;
		$console = ConsoleACL::resolveConsole($api, $api_host, $managed, $name, $error);
		if ($console === null) {
			$this->setConsoleError($error);
			return null;
		}
		$selected = array_values(array_unique($jobs));
		sort($selected, SORT_STRING);
		return ['host' => $api_host, 'mode' => 'selected', 'director' => $director,
			'jobs' => $selected, 'name' => $name] + $console;
	}

	/**
	 * Set existing Console for an API host.
	 *
	 * @param string $api_host API host name
	 * @return bool true on success
	 */
	private function setExistingConsole($api_host): bool
	{
		$console = $this->APIHostConsoles->getSelectedValue();
		if (!is_string($console) || $console === '') {
			$this->setConsoleError('Select a Console.');
			return false;
		}
		$director = $this->getTargetDirector($api_host);
		if ($director === '') {
			return false;
		}
		return $this->setResourceConsole($api_host, $console, $director);
	}

	/**
	 * Assign a Console or consciously grant full access to an API host.
	 *
	 * @param string $api_host API host name
	 * @param string $console Console name; empty means full access
	 * @param string $director Director name for restricted access
	 * @param null|array $expected_jobs selected Jobs for a generated Console
	 * @param null|string $oauth_name verified OAuth2 client name
	 * @return bool true on success
	 */
	private function setResourceConsole($api_host, $console = '', $director = '', ?array $expected_jobs = null, ?string $oauth_name = null): bool
	{
		$host = $this->getModule('host_config')->getHostConfig($api_host);
		if (count($host) === 0) {
			$this->setConsoleError('Selected API host does not exist.');
			return false;
		}
		$misc = $this->getModule('misc');
		if (!is_string($console) || ($console !== '' && !$misc->isValidName($console))) {
			$this->setConsoleError('Invalid Console name.');
			return false;
		}
		if ($console !== '' && (!is_string($director) || !$misc->isValidName($director))) {
			$this->setConsoleError('Invalid Director name.');
			return false;
		}
		if ($host['auth_type'] === 'basic') {
			$username = $host['login'];
			$config = ['username' => $username];
			$endpoint = ['basic', 'users', $username];
		} elseif ($host['auth_type'] === 'oauth2') {
			$client_id = $host['client_id'];
			$endpoint = ['oauth2', 'clients', $client_id];
			if ($oauth_name === null) {
				$current = $this->getModule('api')->get($endpoint, $api_host, false);
				if ($current->error !== 0 || !is_object($current->output) ||
					!isset($current->output->name) || !is_string($current->output->name)) {
					$this->setConsoleError('Unable to load API account settings.');
					return false;
				}
				$oauth_name = $current->output->name;
			}
			$config = ['client_id' => $client_id, 'name' => $oauth_name];
		} else {
			$this->setConsoleError('Unsupported API host authentication type.');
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
			$this->setConsoleError('Unable to assign Console ACL. Changes may have been partially applied.');
			return false;
		}
		if ($host['auth_type'] === 'oauth2') {
			$oa2 = new OAuth2Record();
			$oa2::deleteByPk($api_host);
		}
		if ($console !== '') {
			$jobs = $this->getModule('api')->get(['jobs', 'resnames'], $api_host, false);
			$directors = is_object($jobs->output) ? (array) $jobs->output : [];
			if ($jobs->error !== 0 || count($directors) !== 1 ||
				!key_exists($director, $directors) || !is_array($directors[$director])) {
				$this->setConsoleError('Assigned Console access could not be confirmed. Changes may have been partially applied.');
				return false;
			}
			$actual_jobs = $directors[$director];
			foreach ($actual_jobs as $job) {
				if (!is_string($job) || $job === '') {
					$this->setConsoleError('Assigned Console access could not be confirmed. Changes may have been partially applied.');
					return false;
				}
			}
			if ($expected_jobs !== null) {
				$expected = array_values(array_unique($expected_jobs));
				$actual = array_values(array_unique($actual_jobs));
				sort($expected, SORT_STRING);
				sort($actual, SORT_STRING);
				if ($expected !== $actual) {
					$this->setConsoleError('Effective Job access differs from the selected Jobs. Changes may have been partially applied.');
					return false;
				}
			}
		}
		$cb = $this->getCallbackClient();
		$cb->callClientFunction('oConsoleWindow.show', [false]);
		return true;
	}

	/**
	 * Create user.
	 *
	 * @return bool true if user configuration and required password were saved
	 */
	public function saveUser(): bool
	{
		if (!$this->isNewUserAvailable()) {
			return false;
		}
		$org_id = $this->Organization->getValue() ?? '';
		$user_id = $this->Username->Value;
		$user_config = $this->getModule('user_config');
		$config = [];
		$config['username'] = $user_id;
		$config['long_name'] = '';
		$config['description'] = '';
		$config['email'] = '';

		// set roles config values
		$roles = $this->getMultiSelectValues($this->UserRoles);
		$config['roles'] = implode(',', $roles);

		// set API hosts config values
		$api_hosts = $this->getMultiSelectValues($this->UserAPIHosts);
		$config['api_hosts'] = $api_hosts;
		$api_host_groups = $this->getMultiSelectValues($this->UserAPIHostGroups);
		$config['api_host_groups'] = $api_host_groups;
		if ($this->APIHostsOpt->Checked) {
			$config['api_hosts_method'] = WebUserConfig::API_HOST_METHOD_HOSTS;
		} elseif ($this->APIHostGroupsOpt->Checked) {
			$config['api_hosts_method'] = WebUserConfig::API_HOST_METHOD_HOST_GROUPS;
		}
		$config['organization_id'] = $org_id;
		$config['ips'] = '';
		$config['enabled'] = 1;
		$result = $user_config->setUserConfig($org_id, $user_id, $config);
		if ($result !== true) {
			$this->setWizardError('Error while writing config.');
			return false;
		}

		// Set password if auth method supports it
		if (!empty($this->UserPassword->Value) && $this->isManageUsersAvail()) {
			$basic = $this->getModule('basic_webuser');
			if ($this->getModule('web_config')->isAuthMethodLocal()) {
				$result = $basic->setUsersConfig(
					$user_id,
					$this->UserPassword->Value
				);
			} elseif ($this->getModule('web_config')->isAuthMethodBasic() &&
				isset($this->web_config['auth_basic']['user_file'])) { // Set Basic auth users password
				$opts = [];
				if (isset($this->web_config['auth_basic']['hash_alg'])) {
					$opts['hash_alg'] = $this->web_config['auth_basic']['hash_alg'];
				}

				// Setting basic users works both for adding and editing users
				$result = $basic->setUsersConfig(
					$user_id,
					$this->UserPassword->Value,
					false,
					null,
					$opts
				);
			}
			if ($result !== true) {
				$this->setWizardError('User configuration was saved, but the password could not be saved.');
				return false;
			}
		}

		$this->getModule('audit')->audit(
			AuditLog::TYPE_INFO,
			AuditLog::CATEGORY_ACTION,
			"Create new user. Org: '{$org_id}', User: '{$user_id}'"
		);
		return true;
	}

	/**
	 * Determines if user management is enabled.
	 * This checking bases on selected auth method and permission to manage users.
	 *
	 * @return bool true if managing users is enabled, otherwise false
	 */
	public function isManageUsersAvail()
	{
		$is_local = $this->getModule('web_config')->isAuthMethodLocal();
		$is_basic = $this->getModule('web_config')->isAuthMethodBasic();
		$allow_manage_users = (isset($this->web_config['auth_basic']['allow_manage_users']) &&
			$this->web_config['auth_basic']['allow_manage_users'] == 1);
		return (($is_basic && $allow_manage_users) || $is_local);
	}

	public function wizardCompleted($sender, $param)
	{
		if (!$this->saveUser()) {
			$param->setCancelNavigation(true);
			return;
		}
		$this->wizardStop(null, null);
	}

	public function wizardStop($sender, $param)
	{
		$this->goToPage('Security', null, 'user_list');
	}

	/**
	 * Set previous wizard step.
	 *
	 * @param int $step previous step number
	 */
	public function setPrevStep($step)
	{
		$step = (int) $step;
		$this->setViewState(self::PREV_STEP, $step);
	}

	/**
	 * Get previous wizard step.
	 *
	 * @return int previous wizard step
	 */
	public function getPrevStep()
	{
		return $this->getViewState(self::PREV_STEP);
	}

	/**
	 * Helper method to get multi-select control values.
	 *
	 * @param object $control multi-select control
	 * @return array selected values
	 */
	public function getMultiSelectValues($control)
	{
		$selected_indices = $control->getSelectedIndices();
		$selected = [];
		foreach ($selected_indices as $indice) {
			for ($i = 0; $i < $control->getItemCount(); $i++) {
				if ($i === $indice) {
					$selected[] = $control->Items[$i]->Value;
				}
			}
		}
		return $selected;
	}

	/**
	 * Helper method to get HTML safe multi-select control values.
	 *
	 * @param object $control multi-select control
	 * @return array selected HTML safe values
	 */
	public function getHTMLMultiSelectValues($control): array
	{
		$selected = $this->getMultiSelectValues($control);
		foreach ($selected as $index => $value) {
			$selected[$index] = Miscellaneous::html_value($value);
		}
		return $selected;
	}

	/**
	 * Get API hosts with consoles summary to display in the wizard summary step.
	 *
	 * @return string API hosts with consoles summary
	 */
	public function getAPIHostsWithConsolesSummary()
	{
		$result = [];
		$api_hosts = $this->getAPIHostsWithConsoles();
		for ($i = 0; $i < count($api_hosts); $i++) {
			$api_host = Miscellaneous::html_value($api_hosts[$i]['api_host']);
			$console = Prado::localize('Unknown');
			if ($api_hosts[$i]['console'] === true) {
				$console = Prado::localize('Yes');
			} elseif ($api_hosts[$i]['console'] === false) {
				$console = Prado::localize('No');
			}
			$result[] = Prado::localize('API host:') . ' ' . $api_host . ', ' . Prado::localize('Console:') . ' ' . $console;
		}
		return implode('<br />', $result);
	}
}
