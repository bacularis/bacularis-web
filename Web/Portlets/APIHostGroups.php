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

/**
 * API host group list module.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Module
 */
class APIHostGroups extends Security
{
	/**
	 * Modal window types for users and roles.
	 */
	public const TYPE_ADD_WINDOW = 'add';
	public const TYPE_EDIT_WINDOW = 'edit';

	/**
	 * Initialize module.
	 *
	 * @param mixed $param oninit event parameter
	 */
	public function onInit($param)
	{
		parent::onInit($param);
		if ($this->getPage()->IsCallBack || $this->getPage()->IsPostBack) {
			return;
		}
		$this->initAPIHostGroupWindow();
	}

	/**
	 * Initialize values in API host group modal window.
	 *
	 */
	public function initAPIHostGroupWindow()
	{
		// set API hosts
		$this->setAPIHosts($this->APIHostGroupAPIHosts, null, false);
	}

	/**
	 * Set and load API host groups list.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function setAPIHostGroupList($sender, $param)
	{
		$api_host_groups = $this->getModule('host_group_config')->getConfig();
		$shortnames = array_keys($api_host_groups);
		$attributes = array_values($api_host_groups);
		for ($i = 0; $i < count($attributes); $i++) {
			$attributes[$i]['name'] = $shortnames[$i];
			$attributes[$i]['api_hosts_str'] = implode(',', $attributes[$i]['api_hosts']);
		}

		$cb = $this->getPage()->getCallbackClient();
		$cb->callClientFunction('oAPIHostGroups.load_api_host_group_list_cb', [
			$attributes
		]);
	}

	/**
	 * Load data in API host group modal window.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function loadAPIHostGroupWindow($sender, $param)
	{
		$name = $param->getCallbackParameter();

		// prepare API host group config
		$hgc = $this->getModule('host_group_config');
		$config = $hgc->getHostGroupConfig($name);

		if (count($config) > 0) {
			$this->APIHostGroupName->Text = $name;
			$this->APIHostGroupDescription->Text = $config['description'];

			$selected_indices = [];
			$group_hosts = $config['api_hosts'];
			for ($i = 0; $i < $this->APIHostGroupAPIHosts->getItemCount(); $i++) {
				if (in_array($this->APIHostGroupAPIHosts->Items[$i]->Value, $group_hosts)) {
					$selected_indices[] = $i;
				}
			}
			$this->APIHostGroupAPIHosts->setSelectedIndices($selected_indices);
		}

	}

	/**
	 * Save API host group.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function saveAPIHostGroup($sender, $param)
	{
		$hgc = $this->getModule('host_group_config');
		$host_group_name = trim($this->APIHostGroupName->Text);
		$host_exists = $hgc->isHostGroupConfig($host_group_name);
		$cfg_group = [];
		$cfg_group['name'] = $host_group_name;
		$cfg_group['description'] = $this->APIHostGroupDescription->Text;

		$host_group_win_type = $this->APIHostGroupWindowType->Value;
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide('api_host_group_window_group_exists');
		if ($host_group_win_type === self::TYPE_ADD_WINDOW) {
			if ($host_exists) {
				$cb->show('api_host_group_window_group_exists');
				return;
			}
		}

		// set API hosts config value
		$selected_indices = $this->APIHostGroupAPIHosts->getSelectedIndices();
		$api_hosts = [];
		foreach ($selected_indices as $indice) {
			for ($i = 0; $i < $this->APIHostGroupAPIHosts->getItemCount(); $i++) {
				if ($i === $indice) {
					$api_hosts[] = $this->APIHostGroupAPIHosts->Items[$i]->Value;
				}
			}
		}
		$cfg_group['api_hosts'] = $api_hosts;

		$config[$host_group_name] = $cfg_group;
		$result = $hgc->setHostGroupConfig($host_group_name, $cfg_group);
		$this->setAPIHostGroupList(null, null);
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide('api_host_group_window');

		if ($result === true) {
			if (!$host_exists) {
				$this->getModule('audit')->audit(
					AuditLog::TYPE_INFO,
					AuditLog::CATEGORY_APPLICATION,
					"Create API host group. Name: $host_group_name"
				);
			} else {
				$this->getModule('audit')->audit(
					AuditLog::TYPE_INFO,
					AuditLog::CATEGORY_APPLICATION,
					"Save API host group. Name: $host_group_name"
				);
			}
		}

		// refresh API host group window
		$this->initAPIHostGroupWindow();

		$this->onSaveAPIHostGroup(null);
	}

	/**
	 * On save API host group event.
	 *
	 * @param mixed $param event parameter
	 */
	public function onSaveAPIHostGroup($param)
	{
		$this->raiseEvent('OnSaveAPIHostGroup', $this, $param);
	}

	/**
	 * Remove API host group action.
	 * Here is possible to remove one API host group or many.
	 * This action is linked with table bulk actions.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function removeAPIHostGroups($sender, $param)
	{
		$names = explode('|', $param->getCallbackParameter());
		$hgc = $this->getModule('host_group_config');
		$result = $hgc->removeHostGroupsConfig($names);
		if ($result === true) {
			for ($i = 0; $i < count($names); $i++) {
				$this->getModule('audit')->audit(
					AuditLog::TYPE_INFO,
					AuditLog::CATEGORY_APPLICATION,
					"Remove API host group. Name: {$names[$i]}"
				);
			}
		}
		$this->setAPIHostGroupList(null, null);

		$this->onRemoveAPIHostGroup(null);
	}

	/**
	 * On remove API host group event.
	 *
	 * @param mixed $param event parameter
	 */
	public function onRemoveAPIHostGroup($param)
	{
		$this->raiseEvent('OnRemoveAPIHostGroup', $this, $param);
	}

	/**
	 * Load API host groups access settings window.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function loadAPIHostGroupAPIHostResourceAccessWindow($sender, $param)
	{
		$this->setViewState('access_loaded_host', '');
		$this->setViewState('permissions_loaded_host', '');
		$this->setViewState('access_preview', '');
		$group = $this->APIHostGroupAPIHostResourceAccessName->Value;
		$hosts = $this->getGroupAPIHosts($group);
		$this->setAPIHosts($this->APIHostGroupAPIHostList, null, true, $hosts);
	}

	/**
	 * Get API hosts assigned to a host group, excluding Main.
	 *
	 * @param string $group API host group name
	 * @return array API host names
	 */
	private function getGroupAPIHosts($group): array
	{
		$groups = $this->getModule('host_group_config');
		if (!is_string($group) || !$groups->isHostGroupConfig($group)) {
			return [];
		}
		$hosts = $groups->getAPIHostsByGroups([$group]);
		return array_values(array_filter($hosts, function ($host) {
			return $host !== HostConfig::MAIN_CATALOG_HOST;
		}));
	}

	/**
	 * Check that the selected API host belongs to the host group.
	 *
	 * @param string $api_host API host name
	 * @return bool true if host can be managed here
	 */
	private function isGroupAPIHostAllowed($api_host): bool
	{
		if (!is_string($api_host) || $api_host === '') {
			return false;
		}
		$group = $this->APIHostGroupAPIHostResourceAccessName->Value;
		$hosts = $this->getGroupAPIHosts($group);
		$host_config = $this->getModule('host_config')->getHostConfig($api_host);
		return in_array($api_host, $hosts, true) && count($host_config) > 0;
	}

	/**
	 * Set API host groups access settings window.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function setAPIHostGroupAPIHostResourceAccessWindow($sender, $param)
	{
		$this->setViewState('access_loaded_host', '');
		$this->setViewState('permissions_loaded_host', '');
		$this->setViewState('access_preview', '');
		$api_host = $this->APIHostGroupAPIHostList->getSelectedValue();
		$error_id = 'api_host_group_access_window_error';
		$this->APIHostGroupAPIHostResourceAccessJobs->DataSource = [];
		$this->APIHostGroupAPIHostResourceAccessJobs->dataBind();
		$this->clearAPIHostResourcePermissions($this->APIHostGroupResourcePermissions);
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide('api_host_group_access_window_preview');
		$cb->hide('api_host_group_access_window_access_success');
		$cb->hide('api_host_group_permissions_window_success');
		$cb->hide('api_host_group_access_window_shared');
		$cb->hide('api_host_group_access_window_select_jobs');
		$cb->hide('api_host_group_access_window_console');
		if (!$this->isGroupAPIHostAllowed($api_host)) {
			$this->updateError($error_id, 'Selected API host is not assigned to this group.');
			return;
		}
		$console = null;
		$this->setSharedAPIHostNotice($api_host, 'api_host_group_access_window_shared');
		if ($this->setAPIHostJobs($this->APIHostGroupAPIHostResourceAccessJobs, $api_host, $error_id, $console)) {
			$this->setAPIHostGroupAPIHostConsole($console);
			$this->setViewState('access_loaded_host', $api_host);
			$cb->callClientFunction('oAPIHostGroups.set_save_ready_cb', ['access', true]);
		}
		if ($this->setAPIHostResourcePermissions($this->APIHostGroupResourcePermissions, $api_host, 'api_host_group_permissions_window_error')) {
			$this->setViewState('permissions_loaded_host', $api_host);
			$cb->callClientFunction('oAPIHostGroups.set_save_ready_cb', ['permissions', true]);
		}
	}

	/**
	 * Set API host group console state.
	 *
	 * @param bool $console assigned Console state
	 */
	private function setAPIHostGroupAPIHostConsole(bool $console): void
	{
		$cb = $this->getPage()->getCallbackClient();
		if ($console) {
			$cb->show('api_host_group_access_window_select_jobs');
			$cb->show('api_host_group_access_window_console');
			$this->APIHostGroupAPIHostResourceAccessSelectedResources->Checked = true;
		} else {
			$this->APIHostGroupAPIHostResourceAccessAllResources->Checked = true;
		}
	}

	/**
	 * Save API host groups access settings window.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function saveAPIHostGroupAPIHostResourceAccess($sender, $param)
	{
		$this->getPage()->getCallbackClient()->hide('api_host_group_access_window_access_success');
		$api_host = $this->APIHostGroupAPIHostList->getSelectedValue();
		$error_id = 'api_host_group_access_window_error';
		if (!$this->isGroupAPIHostAllowed($api_host)) {
			$this->updateError($error_id, 'Selected API host is not assigned to this group.');
			return;
		}
		if ($this->getViewState('access_loaded_host', '') !== $api_host) {
			$this->updateError($error_id, 'Reload access settings before saving.');
			return;
		}
		$jobs = [];
		foreach ($this->APIHostGroupAPIHostResourceAccessJobs->getSelectedIndices() as $index) {
			if (isset($this->APIHostGroupAPIHostResourceAccessJobs->Items[$index])) {
				$jobs[] = $this->APIHostGroupAPIHostResourceAccessJobs->Items[$index]->Value;
			}
		}
		$partial = false;
		$saved = $this->saveResourceAccess(
			$api_host,
			$this->APIHostGroupAPIHostResourceAccessAllResources->Checked,
			$this->APIHostGroupAPIHostResourceAccessSelectedResources->Checked,
			$jobs,
			$error_id,
			$partial
		);
		if ($saved || $partial) {
			$this->setViewState('access_loaded_host', '');
			$this->getPage()->getCallbackClient()->callClientFunction('oAPIHostGroups.set_save_ready_cb', ['access', false]);
		}
		$cb = $this->getPage()->getCallbackClient();
		if ($saved || $partial) {
			$cb->hide('api_host_group_access_window_preview');
			$cb->callClientFunction('oAPIHostGroups.stop_access_preview', []);
		} else {
			$cb->callClientFunction('oAPIHostGroups.preview_save_rejected_cb', []);
		}
		if (!$saved) {
			$message = $partial ? 'API host group resource access change may be partially applied.' :
				'API host group resource access change rejected before writing.';
			$this->getModule('audit')->audit(
				AuditLog::TYPE_WARNING,
				AuditLog::CATEGORY_SECURITY,
				"$message API host: $api_host"
			);
			return;
		}
		$cb->show('api_host_group_access_window_access_success');
		$cb->hide($error_id);
		$console = null;
		if ($this->setAPIHostJobs($this->APIHostGroupAPIHostResourceAccessJobs, $api_host, $error_id, $console)) {
			$this->setViewState('access_loaded_host', $api_host);
			$cb->callClientFunction('oAPIHostGroups.set_save_ready_cb', ['access', true]);
			$this->setAPIHostGroupAPIHostConsole($console);
		}
		$this->getModule('audit')->audit(
			AuditLog::TYPE_INFO,
			AuditLog::CATEGORY_SECURITY,
			"Save API host group Resource access. API host: $api_host"
		);
	}

	/**
	 * Generate Console ACL preview for a host assigned to this group.
	 *
	 * @param TCallback $sender callback sender
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function previewAPIHostGroupResourceAccess($sender, $param): void
	{
		$this->getPage()->getCallbackClient()->hide('api_host_group_access_window_access_success');
		$cb = $this->getPage()->getCallbackClient();
		$api_host = $this->APIHostGroupAPIHostList->getSelectedValue();
		if (!$this->isGroupAPIHostAllowed($api_host) ||
			$this->getViewState('access_loaded_host', '') !== $api_host) {
			$this->updateError('api_host_group_access_window_error', 'Reload access settings before generating a preview.');
			return;
		}
		$jobs = [];
		foreach ($this->APIHostGroupAPIHostResourceAccessJobs->getSelectedIndices() as $index) {
			if (isset($this->APIHostGroupAPIHostResourceAccessJobs->Items[$index])) {
				$jobs[] = $this->APIHostGroupAPIHostResourceAccessJobs->Items[$index]->Value;
			}
		}
		$ready = $this->generateResourceAccessPreview(
			$api_host,
			$this->APIHostGroupAPIHostResourceAccessAllResources->Checked,
			$this->APIHostGroupAPIHostResourceAccessSelectedResources->Checked,
			$jobs,
			'api_host_group_access_window_error',
			'api_host_group_access_window_preview_pending'
		);
		if ($ready) {
			$cb->callClientFunction('oAPIHostGroups.show_access_preview_cb', [$api_host, $jobs]);
		}
	}

	/**
	 * Retry loading Resource access without changing Resource permissions.
	 *
	 * @param TCallback $sender callback sender
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function retryAPIHostGroupResourceAccess($sender, $param): void
	{
		$api_host = $this->APIHostGroupAPIHostList->getSelectedValue();
		$error_id = 'api_host_group_access_window_error';
		$this->setViewState('access_loaded_host', '');
		$this->setViewState('access_preview', '');
		if (!$this->isGroupAPIHostAllowed($api_host)) {
			$this->updateError($error_id, 'Selected API host is not assigned to this group.');
			return;
		}
		$console = null;
		if ($this->setAPIHostJobs($this->APIHostGroupAPIHostResourceAccessJobs, $api_host, $error_id, $console)) {
			$this->setViewState('access_loaded_host', $api_host);
			$cb = $this->getPage()->getCallbackClient();
			$cb->callClientFunction('oAPIHostGroups.set_save_ready_cb', ['access', true]);
			$this->setAPIHostGroupAPIHostConsole($console);
			$cb->hide($error_id);
		}
	}

	/**
	 * Save only Resource permissions for a host assigned to this group.
	 *
	 * @param TCallback $sender callback sender
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function saveAPIHostGroupResourcePermissions($sender, $param): void
	{
		$this->getPage()->getCallbackClient()->hide('api_host_group_permissions_window_success');
		$api_host = $this->APIHostGroupAPIHostList->getSelectedValue();
		$error_id = 'api_host_group_permissions_window_error';
		if (!$this->isGroupAPIHostAllowed($api_host) ||
			$this->getViewState('permissions_loaded_host', '') !== $api_host) {
			$this->updateError($error_id, 'Reload resource permissions before saving.');
			return;
		}
		$permissions = $this->APIHostGroupResourcePermissions->getPermissions();
		if (!$this->saveResourcePermissions($api_host, $permissions, $error_id)) {
			$this->getModule('audit')->audit(
				AuditLog::TYPE_WARNING,
				AuditLog::CATEGORY_SECURITY,
				"API host group Resource permissions change failed. API host: $api_host"
			);
			return;
		}
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide('api_host_group_access_window_preview');
		$cb->callClientFunction('oAPIHostGroups.stop_access_preview', []);
		$cb->callClientFunction('oAPIHostGroups.set_save_ready_cb', ['permissions', false]);
		$cb->show('api_host_group_permissions_window_success');
		$cb->hide($error_id);
		if ($this->setAPIHostResourcePermissions($this->APIHostGroupResourcePermissions, $api_host, $error_id)) {
			$this->setViewState('permissions_loaded_host', $api_host);
			$cb->callClientFunction('oAPIHostGroups.set_save_ready_cb', ['permissions', true]);
		}
		if ($this->getViewState('access_loaded_host', '') !== $api_host) {
			$console = null;
			if ($this->setAPIHostJobs($this->APIHostGroupAPIHostResourceAccessJobs, $api_host, 'api_host_group_access_window_error', $console)) {
				$this->setViewState('access_loaded_host', $api_host);
				$cb->callClientFunction('oAPIHostGroups.set_save_ready_cb', ['access', true]);
				$this->setAPIHostGroupAPIHostConsole($console);
				$cb->hide('api_host_group_access_window_error');
			}
		}
		$this->getModule('audit')->audit(
			AuditLog::TYPE_INFO,
			AuditLog::CATEGORY_SECURITY,
			"Save API host group Resource permissions. API host: $api_host"
		);
	}
}
