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
use Bacularis\Web\Modules\HostConfig;
use Bacularis\Web\Modules\OrganizationConfig;
use Bacularis\Web\Modules\WebUserConfig;
use Prado\Prado;

/**
 * User list module.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Module
 */
class Users extends Security
{
	/**
	 * Modal window types for users and roles.
	 */
	public const TYPE_ADD_WINDOW = 'add';
	public const TYPE_EDIT_WINDOW = 'edit';

	/**
	 * Initialize page.
	 *
	 * @param mixed $param oninit event parameter
	 */
	public function onInit($param)
	{
		parent::onInit($param);
		if ($this->getPage()->IsCallBack || $this->getPage()->IsPostBack) {
			return;
		}
		$this->initUserWindow();
	}

	/**
	 * Initialize values in user modal window.
	 *
	 */
	public function initUserWindow()
	{
		// set API hosts
		$this->setAPIHosts($this->UserAPIHosts, null, false);
		$this->setAPIHosts($this->UserAPIHostsValues, null, false);

		// set API host groups
		$this->setAPIHostGroups($this->UserAPIHostGroups);
		$this->setAPIHostGroups($this->UserAPIHostGroupsValues);

		// set roles
		$this->setRoles($this->UserRoles);
		$this->setRoles($this->UserRoleList);

		// set organizations
		$this->setOrganizations($this->UserOrganization);
		$this->setOrganizations($this->UserOrganizationList);
	}

	/**
	 * Set and load user list.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter callback parameter
	 * @param mixed $param
	 */
	public function setUserList($sender, $param)
	{
		$user_config = $this->getModule('user_config');
		$users = $user_config->getConfig();
		$org_config = $this->getModule('org_config');
		$orgs = $org_config->getConfig();
		// Add organization details
		$user_list = array_values($users);
		$user_list = array_map(function ($user) use ($orgs) {
			if (!empty($user['organization_id'])) {
				$user['organization_name'] = $orgs[$user['organization_id']]['full_name'] ?? 'N/A';
			} else {
				$user['organization_name'] = '-';
			}
			return $user;
		}, $user_list);
		$cb = $this->getPage()->getCallbackClient();
		$cb->callClientFunction('oUsers.load_user_list_cb', [
			$user_list
		]);
	}

	/**
	 * Load data in user modal window.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function loadUserWindow($sender, $param)
	{
		$cb = $this->getPage()->getCallbackClient();
		[
			'org_id' => $org_id,
			'user_id' => $user_id
		] = (array) $param->getCallbackParameter();
		$user_config = $this->getModule('user_config');
		$this->UserOrganizationID->Value = $org_id;
		$config = $user_config->getUserConfig($org_id, $user_id);
		if (count($config) > 0) {
			// It is done only for existing users
			$this->UserName->Text = $config['username'];
			$this->UserLongName->Text = $config['long_name'];
			$this->UserDescription->Text = $config['description'];
			$this->UserEmail->Text = $config['email'];
			$this->UserPassword->Text = '';

			// set roles
			$selected_indices = [];
			$roles = explode(',', $config['roles']);
			for ($i = 0; $i < $this->UserRoles->getItemCount(); $i++) {
				if (in_array($this->UserRoles->Items[$i]->Value, $roles)) {
					$selected_indices[] = $i;
				}
			}
			$this->UserRoles->setSelectedIndices($selected_indices);

			$selected_indices = [];
			$api_hosts = $config['api_hosts'];
			for ($i = 0; $i < $this->UserAPIHosts->getItemCount(); $i++) {
				if (in_array($this->UserAPIHosts->Items[$i]->Value, $api_hosts)) {
					$selected_indices[] = $i;
				}
			}

			$this->UserAPIHosts->setSelectedIndices($selected_indices);

			$selected_indices = [];
			$api_host_groups = $config['api_host_groups'];
			for ($i = 0; $i < $this->UserAPIHostGroups->getItemCount(); $i++) {
				if (in_array($this->UserAPIHostGroups->Items[$i]->Value, $api_host_groups)) {
					$selected_indices[] = $i;
				}
			}

			$this->UserAPIHostGroups->setSelectedIndices($selected_indices);

			if ($config['api_hosts_method'] === WebUserConfig::API_HOST_METHOD_HOSTS) {
				$this->UserAPIHostsOpt->Checked = true;
				$this->UserAPIHostGroupsOpt->Checked = false;
				$cb->show('user_window_api_hosts');
				$cb->hide('user_window_api_host_groups');
			} elseif ($config['api_hosts_method'] === WebUserConfig::API_HOST_METHOD_HOST_GROUPS) {
				$this->UserAPIHostsOpt->Checked = false;
				$this->UserAPIHostGroupsOpt->Checked = true;
				$cb->hide('user_window_api_hosts');
				$cb->show('user_window_api_host_groups');
			}
			$this->UserOrganization->SelectedValue = $config['organization_id'];
			$this->UserIps->Text = $config['ips'];
			$this->UserEnabled->Checked = ($config['enabled'] == 1);
		}

		// It is done both for new user and for edit user
		if ($this->isManageUsersAvail()) {
			$cb->show('user_window_password');
		} else {
			$cb->hide('user_window_password');
		}
	}

	/**
	 * Save user.
	 * It works both for new users and for edited users.
	 * Saves values from modal popup.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function saveUser($sender, $param)
	{
		if (!$this->UserIps->IsValid) {
			// invalid IP restriction value
			return;
		}
		$user_win_type = $this->UserWindowType->Value;
		$prev_org_id = $this->UserOrganizationID->Value;
		$user_id = $this->UserName->Text;
		$user_config = $this->getModule('user_config');
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide('user_window_username_exists');
		$cb->hide('user_window_username_org_exists');
		$user_exists = $user_config->userExists(
			$this->UserOrganization->SelectedValue,
			$user_id
		);
		if ($user_win_type === self::TYPE_ADD_WINDOW) {
			if ($user_exists) {
				$cb->show('user_window_username_exists');
				return;
			}
		} elseif ($user_win_type === self::TYPE_EDIT_WINDOW) {
			if ($prev_org_id != $this->UserOrganization->SelectedValue && $user_exists) {
				$cb->show('user_window_username_org_exists');
				return;
			}
		}
		$config = $user_config->getUserConfig($prev_org_id, $user_id);

		$config['username'] = $this->UserName->Text;
		$config['long_name'] = $this->UserLongName->Text;
		$config['description'] = $this->UserDescription->Text;
		$config['email'] = $this->UserEmail->Text;

		// set roles config values
		$selected_indices = $this->UserRoles->getSelectedIndices();
		$roles = [];
		foreach ($selected_indices as $indice) {
			for ($i = 0; $i < $this->UserRoles->getItemCount(); $i++) {
				if ($i === $indice) {
					$roles[] = $this->UserRoles->Items[$i]->Value;
				}
			}
		}
		$config['roles'] = implode(',', $roles);

		$config['api_hosts_method'] = WebUserConfig::API_HOST_METHOD_HOSTS;
		if ($this->UserAPIHostsOpt->Checked) {
			$config['api_hosts_method'] = WebUserConfig::API_HOST_METHOD_HOSTS;
		} elseif ($this->UserAPIHostGroupsOpt->Checked) {
			$config['api_hosts_method'] = WebUserConfig::API_HOST_METHOD_HOST_GROUPS;
		}
		// set API hosts config values
		$selected_indices = $this->UserAPIHosts->getSelectedIndices();
		$api_hosts = [];
		foreach ($selected_indices as $indice) {
			for ($i = 0; $i < $this->UserAPIHosts->getItemCount(); $i++) {
				if ($i === $indice) {
					$api_hosts[] = $this->UserAPIHosts->Items[$i]->Value;
				}
			}
		}
		$config['api_hosts'] = $api_hosts;

		// set API host groups config values
		$selected_indices = $this->UserAPIHostGroups->getSelectedIndices();
		$api_host_groups = [];
		foreach ($selected_indices as $indice) {
			for ($i = 0; $i < $this->UserAPIHostGroups->getItemCount(); $i++) {
				if ($i === $indice) {
					$api_host_groups[] = $this->UserAPIHostGroups->Items[$i]->Value;
				}
			}
		}
		$config['api_host_groups'] = $api_host_groups;

		$config['organization_id'] = $this->UserOrganization->SelectedValue;
		$config['ips'] = $this->trimIps($this->UserIps->Text);
		$config['enabled'] = $this->UserEnabled->Checked ? 1 : 0;
		$result = $user_config->setUserConfig($prev_org_id, $user_id, $config);
		if ($result === true && $user_id === $this->User->getName() && $prev_org_id === $this->User->getOrganization() && $prev_org_id !== $config['organization_id']) {
			/**
			 * User changed own organization group.
			 * Update organization to avoid access lost to web interface.
			 */
			$this->User->setOrganization($config['organization_id']);
		}

		// Set password if auth method supports it
		if ($result === true && !empty($this->UserPassword->Text) && $this->isManageUsersAvail()) {
			$basic = $this->getModule('basic_webuser');
			if ($this->getModule('web_config')->isAuthMethodLocal()) {
				$basic->setUsersConfig(
					$config['username'],
					$this->UserPassword->Text
				);
			} elseif ($this->getModule('web_config')->isAuthMethodBasic() &&
				isset($this->web_config['auth_basic']['user_file'])) { // Set Basic auth users password
				$opts = [];
				if (isset($this->web_config['auth_basic']['hash_alg'])) {
					$opts['hash_alg'] = $this->web_config['auth_basic']['hash_alg'];
				}

				// Setting basic users works both for adding and editing users
				$basic->setUsersConfig(
					$config['username'],
					$this->UserPassword->Text,
					false,
					null,
					$opts
				);
			}
		}

		if ($result === true) {
			$amsg = '';
			if ($user_win_type == self::TYPE_ADD_WINDOW) {
				$amsg = "Create Bacularis user. Org: '{$config['organization_id']}', User: '{$config['username']}'";
			} elseif ($user_win_type == self::TYPE_EDIT_WINDOW) {
				$amsg = "Save Bacularis user. Org: '{$config['organization_id']}', User: '{$config['username']}'";
			}
			$this->getModule('audit')->audit(
				AuditLog::TYPE_INFO,
				AuditLog::CATEGORY_APPLICATION,
				$amsg
			);
		}

		// refresh user list
		$this->setUserList($sender, $param);

		$this->onSaveUser(null);

		$cb->callClientFunction('oUsers.save_user_cb');
	}

	/**
	 * On save user event.
	 *
	 * @param mixed $param event parameter
	 */
	public function onSaveUser($param)
	{
		$this->raiseEvent('OnSaveUser', $this, $param);
	}

	/**
	 * Remove users action.
	 * Here is possible to remove one user or many.
	 * This action is linked with table bulk actions.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function removeUsers($sender, $param)
	{
		$uids = $param->getCallbackParameter();
		$uids = json_decode(json_encode($uids), true);
		$user_config = $this->getModule('user_config');
		$uids = array_map(fn ($user) => [
			'org_id' => $user['organization_id'],
			'user_id' => $user['username']
		], $uids);
		$result = $user_config->removeUsersConfig($uids);
		$org_config = $this->getModule('org_config');
		$orgs = $org_config->getConfig();
		$user_authm = array_filter(
			$uids,
			fn ($uid) => (empty($uid['org_id']) || (isset($orgs[$uid['org_id']]) && $orgs[$uid['org_id']]['auth_type'] == OrganizationConfig::AUTH_TYPE_AUTH_METHOD))
		);
		$user_ids = array_map(
			fn ($uid) => $uid['user_id'],
			$user_authm
		);
		// re-index values
		$user_ids = array_values($user_ids);

		$wcm = $this->getModule('web_config');
		if ($result === true &&
			(($this->isManageUsersAvail() && $wcm->isAuthMethodBasic() && isset($this->web_config['auth_basic']['user_file'])) ||
			$wcm->isAuthMethodLocal())) {
			// Remove basic auth users too
			$basic = $this->getModule('basic_webuser');
			$basic->removeUsers($user_ids);
		}

		if ($result === true) {
			for ($i = 0; $i < count($uids); $i++) {
				$this->getModule('audit')->audit(
					AuditLog::TYPE_INFO,
					AuditLog::CATEGORY_APPLICATION,
					"Remove Bacularis user. Org: '{$uids[$i]['org_id']}', User: '{$uids[$i]['user_id']}'"
				);
			}
		}

		// refresh user list
		$this->setUserList($sender, $param);

		$this->onRemoveUser(null);
	}

	/**
	 * On remove user event.
	 *
	 * @param mixed $param event parameter
	 */
	public function onRemoveUser($param)
	{
		$this->raiseEvent('OnRemoveUser', $this, $param);
	}

	/**
	 * Load user window with API hosts and API host groups access settings.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function loadUserAPIHostResourceAccessWindow($sender, $param)
	{
		$this->setViewState('access_loaded_host', '');
		$this->setViewState('permissions_loaded_host', '');
		$this->setViewState('access_preview', '');
		$org_id = $this->UserAPIHostResourceAccessOrgId->Value;
		$user_id = $this->UserAPIHostResourceAccessUserId->Value;
		$api_hosts = $this->getUserAPIHosts($org_id, $user_id);
		$this->setAPIHosts($this->UserAPIHostList, null, true, $api_hosts);
	}

	/**
	 * Get API hosts assigned to a Web user.
	 *
	 * @param string $org_id organization identifier
	 * @param string $user_id user identifier
	 * @return array assigned API hosts without Main
	 */
	private function getUserAPIHosts($org_id, $user_id): array
	{
		if (!is_string($org_id) || !is_string($user_id)) {
			return [];
		}
		$user = $this->getModule('user_config')->getUserConfig($org_id, $user_id);
		if (count($user) === 0) {
			return [];
		}
		$hosts = [];
		if ($user['api_hosts_method'] === WebUserConfig::API_HOST_METHOD_HOSTS) {
			$hosts = $user['api_hosts'];
		} elseif ($user['api_hosts_method'] === WebUserConfig::API_HOST_METHOD_HOST_GROUPS) {
			$groups = $this->getModule('host_group_config');
			$hosts = $groups->getAPIHostsByGroups($user['api_host_groups']);
		}
		return array_values(array_filter($hosts, function ($host) {
			return $host !== HostConfig::MAIN_CATALOG_HOST;
		}));
	}

	/**
	 * Check that the selected API host belongs to the configured Web user.
	 *
	 * @param string $api_host API host name
	 * @return bool true if the host can be managed here
	 */
	private function isUserAPIHostAllowed($api_host): bool
	{
		if (!is_string($api_host) || $api_host === '') {
			return false;
		}
		$org_id = $this->UserAPIHostResourceAccessOrgId->Value;
		$user_id = $this->UserAPIHostResourceAccessUserId->Value;
		$hosts = $this->getUserAPIHosts($org_id, $user_id);
		$host_config = $this->getModule('host_config')->getHostConfig($api_host);
		return in_array($api_host, $hosts, true) && count($host_config) > 0;
	}

	/**
	 * Set user window with API hosts and API host groups access settings.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function setUserAPIHostResourceAccessWindow($sender, $param)
	{
		$this->setViewState('access_loaded_host', '');
		$this->setViewState('permissions_loaded_host', '');
		$this->setViewState('access_preview', '');
		$api_host = $this->UserAPIHostList->getSelectedValue();
		$error_id = 'user_access_window_error';
		$this->UserAPIHostResourceAccessJobs->DataSource = [];
		$this->UserAPIHostResourceAccessJobs->dataBind();
		$this->clearAPIHostResourcePermissions($this->UserAPIHostResourcePermissions);
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide('user_access_window_preview');
		$cb->hide('user_access_window_access_success');
		$cb->hide('user_permissions_window_success');
		$cb->hide('user_access_window_shared');
		$cb->hide('user_access_window_select_jobs');
		$cb->hide('user_access_window_console');
		if (!$this->isUserAPIHostAllowed($api_host)) {
			$this->updateError($error_id, 'Selected API host is not assigned to this user.');
			return;
		}
		$this->setSharedAPIHostNotice($api_host, 'user_access_window_shared');
		$console = null;
		if ($this->setAPIHostJobs($this->UserAPIHostResourceAccessJobs, $api_host, $error_id, $console)) {
			$this->setUserAPIHostConsole($console);
			$this->setViewState('access_loaded_host', $api_host);
			$cb->callClientFunction('oUsers.set_save_ready_cb', ['access', true]);
		}
		if ($this->setAPIHostResourcePermissions($this->UserAPIHostResourcePermissions, $api_host, 'user_permissions_window_error')) {
			$this->setViewState('permissions_loaded_host', $api_host);
			$cb->callClientFunction('oUsers.set_save_ready_cb', ['permissions', true]);
		}
	}

	/**
	 * Set user API host console.
	 *
	 * @param bool $console assigned Console state
	 */
	private function setUserAPIHostConsole(bool $console): void
	{
		$cb = $this->getPage()->getCallbackClient();
		if ($console) {
			$cb->show('user_access_window_select_jobs');
			$cb->show('user_access_window_console');
			$this->UserAPIHostResourceAccessSelectedResources->Checked = true;
		} else {
			$this->UserAPIHostResourceAccessAllResources->Checked = true;
		}
	}

	/**
	 * Save user window with API hosts and API host groups.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function saveUserAPIHostResourceAccess($sender, $param)
	{
		$this->getPage()->getCallbackClient()->hide('user_access_window_access_success');
		$api_host = $this->UserAPIHostList->getSelectedValue();
		$error_id = 'user_access_window_error';
		if (!$this->isUserAPIHostAllowed($api_host)) {
			$this->updateError($error_id, 'Selected API host is not assigned to this user.');
			return;
		}
		if ($this->getViewState('access_loaded_host', '') !== $api_host) {
			$this->updateError($error_id, 'Reload access settings before saving.');
			return;
		}
		$jobs = [];
		foreach ($this->UserAPIHostResourceAccessJobs->getSelectedIndices() as $index) {
			if (isset($this->UserAPIHostResourceAccessJobs->Items[$index])) {
				$jobs[] = $this->UserAPIHostResourceAccessJobs->Items[$index]->Value;
			}
		}
		$partial = false;
		$saved = $this->saveResourceAccess(
			$api_host,
			$this->UserAPIHostResourceAccessAllResources->Checked,
			$this->UserAPIHostResourceAccessSelectedResources->Checked,
			$jobs,
			$error_id,
			$partial
		);
		if ($saved || $partial) {
			$this->setViewState('access_loaded_host', '');
			$this->getPage()->getCallbackClient()->callClientFunction('oUsers.set_save_ready_cb', ['access', false]);
		}
		$cb = $this->getPage()->getCallbackClient();
		if ($saved || $partial) {
			$cb->hide('user_access_window_preview');
			$cb->callClientFunction('oUsers.stop_access_preview', []);
		} else {
			$cb->callClientFunction('oUsers.preview_save_rejected_cb', []);
		}
		if (!$saved) {
			$message = $partial ? 'User API host resource access change may be partially applied.' :
				'User API host resource access change rejected before writing.';
			$this->getModule('audit')->audit(
				AuditLog::TYPE_WARNING,
				AuditLog::CATEGORY_SECURITY,
				"$message API host: $api_host"
			);
			return;
		}
		$cb->show('user_access_window_access_success');
		$cb->hide($error_id);
		$console = null;
		if ($this->setAPIHostJobs($this->UserAPIHostResourceAccessJobs, $api_host, $error_id, $console)) {
			$this->setViewState('access_loaded_host', $api_host);
			$cb->callClientFunction('oUsers.set_save_ready_cb', ['access', true]);
			$this->setUserAPIHostConsole($console);
		}
		$this->getModule('audit')->audit(
			AuditLog::TYPE_INFO,
			AuditLog::CATEGORY_SECURITY,
			"Save user API host Resource access. API host: $api_host"
		);
	}

	/**
	 * Generate Console ACL preview for selected Jobs.
	 *
	 * @param TCallback $sender callback sender
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function previewUserAPIHostResourceAccess($sender, $param): void
	{
		$this->getPage()->getCallbackClient()->hide('user_access_window_access_success');
		$cb = $this->getPage()->getCallbackClient();
		$api_host = $this->UserAPIHostList->getSelectedValue();
		if (!$this->isUserAPIHostAllowed($api_host) ||
			$this->getViewState('access_loaded_host', '') !== $api_host) {
			$this->updateError('user_access_window_error', 'Reload access settings before generating a preview.');
			return;
		}
		$jobs = [];
		foreach ($this->UserAPIHostResourceAccessJobs->getSelectedIndices() as $index) {
			if (isset($this->UserAPIHostResourceAccessJobs->Items[$index])) {
				$jobs[] = $this->UserAPIHostResourceAccessJobs->Items[$index]->Value;
			}
		}
		$ready = $this->generateResourceAccessPreview(
			$api_host,
			$this->UserAPIHostResourceAccessAllResources->Checked,
			$this->UserAPIHostResourceAccessSelectedResources->Checked,
			$jobs,
			'user_access_window_error',
			'user_access_window_preview_pending'
		);
		if ($ready) {
			$cb->callClientFunction('oUsers.show_access_preview_cb', [$api_host, $jobs]);
		}
	}

	/**
	 * Retry loading Resource access without changing Resource permissions.
	 *
	 * @param TCallback $sender callback sender
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function retryUserAPIHostResourceAccess($sender, $param): void
	{
		$api_host = $this->UserAPIHostList->getSelectedValue();
		$error_id = 'user_access_window_error';
		$this->setViewState('access_loaded_host', '');
		$this->setViewState('access_preview', '');
		if (!$this->isUserAPIHostAllowed($api_host)) {
			$this->updateError($error_id, 'Selected API host is not assigned to this user.');
			return;
		}
		$console = null;
		if ($this->setAPIHostJobs($this->UserAPIHostResourceAccessJobs, $api_host, $error_id, $console)) {
			$this->setViewState('access_loaded_host', $api_host);
			$cb = $this->getPage()->getCallbackClient();
			$cb->callClientFunction('oUsers.set_save_ready_cb', ['access', true]);
			$this->setUserAPIHostConsole($console);
			$cb->hide($error_id);
		}
	}

	/**
	 * Save only Resource permissions for the selected API host.
	 *
	 * @param TCallback $sender callback sender
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function saveUserAPIHostResourcePermissions($sender, $param): void
	{
		$this->getPage()->getCallbackClient()->hide('user_permissions_window_success');
		$api_host = $this->UserAPIHostList->getSelectedValue();
		$error_id = 'user_permissions_window_error';
		if (!$this->isUserAPIHostAllowed($api_host) ||
			$this->getViewState('permissions_loaded_host', '') !== $api_host) {
			$this->updateError($error_id, 'Reload resource permissions before saving.');
			return;
		}
		$permissions = $this->UserAPIHostResourcePermissions->getPermissions();
		if (!$this->saveResourcePermissions($api_host, $permissions, $error_id)) {
			$this->getModule('audit')->audit(
				AuditLog::TYPE_WARNING,
				AuditLog::CATEGORY_SECURITY,
				"User API host Resource permissions change failed. API host: $api_host"
			);
			return;
		}
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide('user_access_window_preview');
		$cb->callClientFunction('oUsers.stop_access_preview', []);
		$cb->callClientFunction('oUsers.set_save_ready_cb', ['permissions', false]);
		$cb->show('user_permissions_window_success');
		$cb->hide($error_id);
		if ($this->setAPIHostResourcePermissions($this->UserAPIHostResourcePermissions, $api_host, $error_id)) {
			$this->setViewState('permissions_loaded_host', $api_host);
			$cb->callClientFunction('oUsers.set_save_ready_cb', ['permissions', true]);
		}
		if ($this->getViewState('access_loaded_host', '') !== $api_host) {
			$console = null;
			if ($this->setAPIHostJobs($this->UserAPIHostResourceAccessJobs, $api_host, 'user_access_window_error', $console)) {
				$this->setViewState('access_loaded_host', $api_host);
				$cb->callClientFunction('oUsers.set_save_ready_cb', ['access', true]);
				$this->setUserAPIHostConsole($console);
				$cb->hide('user_access_window_error');
			}
		}
		$this->getModule('audit')->audit(
			AuditLog::TYPE_INFO,
			AuditLog::CATEGORY_SECURITY,
			"Save user API host Resource permissions. API host: $api_host"
		);
	}

	/**
	 * Assign roles to users - bulk action.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function assignUserRoles($sender, $param)
	{
		// Users and roles to assign
		$users = $param->getCallbackParameter();
		$users = array_map(
			fn ($item) => [
				'org_id' => $item->organization_id,
				'user_id' => $item->username
			],
			$users
		);
		$roles = $this->UserRoleList->getSelectedValues();
		$roles = (array) $roles;

		// Assign user roles
		$user_config = $this->getModule('user_config');
		$result = $user_config->assignUserRoles($users, $roles);

		// Refresh user list
		$this->setUserList($sender, $param);

		// Finish or report error
		$eid = 'assign_user_roles_error';
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide($eid);
		if ($result) {
			$cb->callClientFunction('oUserRolesWindow.show', [false]);
		} else {
			$emsg = Prado::localize('Error while assigning user roles.');
			$cb->update($eid, $emsg);
			$cb->show($eid);
		}
	}

	/**
	 * Unassign roles from users - bulk action.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function unassignUserRoles($sender, $param)
	{
		// Users and roles to unassign
		$users = $param->getCallbackParameter();
		$users = array_map(
			fn ($item) => [
				'org_id' => $item->organization_id,
				'user_id' => $item->username
			],
			$users
		);
		$roles = $this->UserRoleList->getSelectedValues();
		$roles = (array) $roles;

		// Unassign user roles
		$user_config = $this->getModule('user_config');
		$result = $user_config->unassignUserRoles($users, $roles);

		// Refresh user list
		$this->setUserList($sender, $param);

		// Finish or report error
		$eid = 'user_roles_error';
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide($eid);
		if ($result) {
			$cb->callClientFunction('oUserRolesWindow.show', [false]);
		} else {
			$emsg = Prado::localize('Error while unassigning user roles.');
			$cb->update($eid, $emsg);
			$cb->show($eid);
		}
	}

	/**
	 * Set user organization - bulk action.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function setUserOrganization($sender, $param)
	{
		// Users and organization identifier
		$users = $param->getCallbackParameter();
		$users = array_map(
			fn ($item) => [
				'org_id' => $item->organization_id,
				'user_id' => $item->username
			],
			$users
		);
		$org_id = $this->UserOrganizationList->getSelectedValue();

		// Set user organization
		$user_config = $this->getModule('user_config');
		$result = $user_config->setUserOrganization($users, $org_id);

		// Refresh user list
		$this->setUserList($sender, $param);

		// Finish or report error
		$eid = 'user_organization_error';
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide($eid);
		if (count($result['unassigned']) == 0 && count($result['error']) == 0) {
			$cb->callClientFunction('oUserOrganizationWindow.show', [false]);
		} elseif (count($result['error']) > 0) {
			$emsg = Prado::localize('Error while setting user organization.');
			$cb->callClientFunction(
				'oUserOrganizationWindow.set_error',
				[$emsg]
			);
		} elseif (count($result['unassigned']) > 0) {
			$org_config = $this->getModule('org_config');
			$text = 'The following selected users could not be assigned to the destination organization because the same users already exists there:';
			$emsg = Prado::localize($text);
			$conflicts = [];
			for ($i = 0; $i < count($result['unassigned']); $i++) {
				$org_cfg = $org_config->getOrganizationConfig($result['unassigned'][$i]['org_id']);
				$org = count($org_cfg) > 0 ? $org_cfg['full_name'] : ($result['unassigned'][$i]['org_id'] ?: '-');
				$conflicts[] = [
					'user_id' => $result['unassigned'][$i]['user_id'],
					'organization' => $org
				];
			}
			$cb->callClientFunction(
				'oUserOrganizationWindow.set_error',
				[$emsg, $conflicts]
			);
		}
	}

	/**
	 * Set user API hosts or API host groups - bulk action.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function setUserAPIHostsGroups($sender, $param)
	{
		// User and organization identifiers
		$users = $param->getCallbackParameter();
		$users = array_map(
			fn ($item) => [
				'org_id' => $item->organization_id,
				'user_id' => $item->username
			],
			$users
		);

		// Prepare user API host values to save
		$method = '';
		$values = [];
		if ($this->UserAPIHostsOption->Checked) {
			$method = WebUserConfig::API_HOST_METHOD_HOSTS;
			$values = $this->UserAPIHostsValues->getSelectedValues();
		} elseif ($this->UserAPIHostGroupsOption->Checked) {
			$method = WebUserConfig::API_HOST_METHOD_HOST_GROUPS;
			$values = $this->UserAPIHostGroupsValues->getSelectedValues();
		}

		// Set user API host method
		$user_config = $this->getModule('user_config');
		$result = $user_config->setUserAPIHostMethod($users, $method, $values);

		// Refresh user list
		$this->setUserList($sender, $param);

		// Finish or report error
		$eid = 'user_api_hosts_groups_error';
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide($eid);
		if ($result) {
			$cb->callClientFunction('oUserAPIHostsGroupsWindow.show', [false]);
		} else {
			$emsg = Prado::localize('Error while setting API host method for users.');
			$cb->update($eid, $emsg);
			$cb->show($eid);
		}
	}
}
