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
use Bacularis\Common\Modules\Miscellaneous;
use Bacularis\Web\Modules\HostConfig;
use Bacularis\Web\Modules\OAuth2Record;
use Prado\Prado;

/**
 * API host list module.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Module
 */
class APIHosts extends Security
{
	/**
	 * Window types.
	 */
	public const WIN_TYPE_ADD = 'add';
	public const WIN_TYPE_EDIT = 'edit';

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
		$this->initAPIHostWindow();
		$this->loadAPIBasicUsers(null, null);
	}

	/**
	 * Initialize values in API host modal window.
	 *
	 */
	public function initAPIHostWindow()
	{
		// set API host groups
		$this->setAPIHostGroups($this->APIHostGroups);
	}

	/**
	 * Set and load basic user settings to API host modal window.
	 *
	 * @param TActiveDropDownList $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function loadAPIBasicUserSettings($sender, $param)
	{
		$username = $this->APIHostBasicUserSettings->SelectedValue;
		if (!empty($username)) {
			$host = $this->APIHostSettings->SelectedValue ?: null;
			$basic_cfg = $this->getModule('api')->get(['basic', 'users', $username], $host);
			if ($basic_cfg->error === 0 && is_object($basic_cfg->output)) {
				$this->APIHostBasicLogin->Text = $basic_cfg->output->username;
			}
		}
	}

	/**
	 * Load user list in API host window.
	 *
	 * @param TActiveDropDownList $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function loadAPIBasicUsers($sender, $param)
	{
		$api = $this->getModule('api');
		$basic_users = $api->get(['basic', 'users'], null, false);
		if ($basic_users->error === 0) {
			$usernames = ['' => ''];
			for ($i = 0; $i < count($basic_users->output); $i++) {
				$usernames[$basic_users->output[$i]->username] = $basic_users->output[$i]->username;
			}
			uasort($usernames, 'strnatcasecmp');
			$this->APIHostBasicUserSettings->DataSource = $usernames;
			$this->APIHostBasicUserSettings->dataBind();
		}
	}

	/**
	 * Set and load OAuth2 client settings to API host modal window.
	 *
	 * @param TActiveDropDownList $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function loadOAuth2ClientSettings($sender, $param)
	{
		$client_id = $this->APIHostOAuth2ClientSettings->SelectedValue;
		if (!empty($client_id)) {
			$host = $this->APIHostSettings->SelectedValue ?: null;
			$oauth2_cfg = $this->getModule('api')->get(['oauth2', 'clients', $client_id], $host);
			if ($oauth2_cfg->error === 0 && is_object($oauth2_cfg->output)) {
				$this->APIHostOAuth2ClientId->Text = $oauth2_cfg->output->client_id;
				$this->APIHostOAuth2ClientSecret->Text = $oauth2_cfg->output->client_secret;
				$this->APIHostOAuth2RedirectURI->Text = $oauth2_cfg->output->redirect_uri;
				$this->APIHostOAuth2Scope->Text = $oauth2_cfg->output->scope;
			}
		}
	}

	/**
	 * Load OAuth2 client list to get OAuth2 client settings.
	 *
	 */
	private function loadAPIOAuth2Clients()
	{
		$host = $this->APIHostSettings->SelectedValue ?: null;
		$oauth2_clients = $this->getModule('api')->get(['oauth2', 'clients'], $host);
		$oauth2_client_list = ['' => ''];
		if ($oauth2_clients->error == 0 && is_array($oauth2_clients->output)) {
			for ($i = 0; $i < count($oauth2_clients->output); $i++) {
				$name = $oauth2_clients->output[$i]->name ?: $oauth2_clients->output[$i]->client_id;
				$oauth2_client_list[$oauth2_clients->output[$i]->client_id] = $name;
			}
		}
		uasort($oauth2_client_list, 'strnatcasecmp');
		$this->APIHostOAuth2ClientSettings->DataSource = $oauth2_client_list;
		$this->APIHostOAuth2ClientSettings->dataBind();
	}

	/**
	 * Set and load API hosts list.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter callback parameter
	 * @param mixed $param
	 */
	public function setAPIHostList($sender, $param)
	{
		$api_hosts = $this->getModule('host_config')->getConfig();
		$attributes = [];
		foreach ($api_hosts as $name => $host) {
			if (!$this->isValidAPIHostName($name) || !is_array($host)) {
				continue;
			}
			$auth_type = in_array($host['auth_type'] ?? null, ['basic', 'oauth2'], true)
				? $host['auth_type']
				: '';
			$attributes[] = [
				'name' => $name,
				'protocol' => $host['protocol'],
				'address' => $host['address'],
				'port' => $host['port'],
				'auth_type' => $auth_type
			];
		}

		$cb = $this->getPage()->getCallbackClient();
		$cb->callClientFunction('oAPIHosts.load_api_host_list_cb', [
			$attributes
		]);
	}

	/**
	 * Load data in API host modal window.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function loadAPIHostWindow($sender, $param)
	{
		$name = $param->getCallbackParameter();

		// prepare API host combobox
		$api_hosts = $this->getModule('host_config')->getConfig();

		if ($this->isValidAPIHostName($name) && key_exists($name, $api_hosts)) {
			$this->APIHostAddress->Text = $api_hosts[$name]['address'];
			$this->APIHostProtocol->SelectedValue = $api_hosts[$name]['protocol'];
			$this->loadTLSHostSettings($api_hosts[$name]);
			$this->APIHostPort->Text = $api_hosts[$name]['port'];
			$this->APIHostOAuth2ClientId->Text = $api_hosts[$name]['client_id'];
			$this->APIHostOAuth2ClientSecret->Text = $api_hosts[$name]['client_secret'];
			$this->APIHostOAuth2RedirectURI->Text = $api_hosts[$name]['redirect_uri'];
			$this->APIHostOAuth2Scope->Text = $api_hosts[$name]['scope'];
			$this->APIHostName->Text = $name;
			$this->APIHostBasicLogin->Text = $api_hosts[$name]['login'];
			$this->APIHostBasicPassword->Text = $api_hosts[$name]['password'];
			$cb = $this->getPage()->getCallbackClient();
			if ($api_hosts[$name]['auth_type'] == 'basic') {
				$this->APIHostAuthBasic->Checked = true;
				$cb->hide('configure_oauth2_auth');
				$cb->show('configure_basic_auth');
			} elseif ($api_hosts[$name]['auth_type'] == 'oauth2') {
				$this->APIHostAuthOAuth2->Checked = true;
				$cb->hide('configure_basic_auth');
				$cb->show('configure_oauth2_auth');
			}
		}

		$shortnames = array_values(array_filter(
			array_keys($api_hosts),
			fn ($host) => $this->isValidAPIHostName($host)
		));
		natcasesort($shortnames);

		$api_host_names = array_combine($shortnames, $shortnames);
		$this->APIHostSettings->DataSource = array_merge(['' => ''], $api_host_names);
		$this->APIHostSettings->dataBind();

		// prepare OAuth2 client combobox
		$this->loadAPIOAuth2Clients();
	}

	/**
	 * Load API host settings to API host modal window.
	 *
	 * @param TActiveDropDownList $sender sender object
	 * @param TCallbackEventParameter callback parameter
	 * @param mixed $param
	 */
	public function loadAPIHostSettings($sender, $param)
	{
		$api_host = $this->APIHostSettings->SelectedValue;
		if (!empty($api_host)) {
			$config = $this->getModule('host_config')->getConfig();
			if ($this->isValidAPIHostName($api_host) && key_exists($api_host, $config)) {
				// load OAuth2 clients to combobox from selected API host
				$this->loadAPIOAuth2Clients();

				$this->APIHostProtocol->SelectedValue = $config[$api_host]['protocol'];
				$this->loadTLSHostSettings($config[$api_host]);
				$this->APIHostAddress->Text = $config[$api_host]['address'];
				$this->APIHostPort->Text = $config[$api_host]['port'];
				$cb = $this->getPage()->getCallbackClient();
				if ($config[$api_host]['auth_type'] == 'basic') {
					$this->APIHostAuthBasic->Checked = true;
					$cb->hide('configure_oauth2_auth');
					$cb->show('configure_basic_auth');
				} elseif ($config[$api_host]['auth_type'] == 'oauth2') {
					$this->APIHostAuthOAuth2->Checked = true;
					$cb->hide('configure_basic_auth');
					$cb->show('configure_oauth2_auth');
				}
			}
		}
	}

	/**
	 * Load TLS options from an existing API host into the host form.
	 *
	 * @param array $config API host configuration
	 */
	private function loadTLSHostSettings(array $config): void
	{
		$verify = $config['tls_verify'] ?? '0';
		$this->APIHostTLSVerify->Checked = ($verify === '1' || $verify === 1);
		$ca_file = $config['tls_ca_file'] ?? '';
		$this->APIHostTLSCAFile->Text = is_string($ca_file) ? $ca_file : '';
		$cb = $this->getPage()->getCallbackClient();
		$cb->callClientFunction('oAPIHosts.update_tls_options');
		try {
			HostConfig::getTLSSettings($config);
			$cb->hide('api_host_window_error');
		} catch (\InvalidArgumentException $error) {
			$error_message = $error->getMessage();
			$message = Prado::localize($error_message);
			$safe_message = Miscellaneous::html_value($message);
			$cb->update('api_host_window_error', $safe_message);
			$cb->show('api_host_window_error');
		}
	}

	public function connectionAPITest($sender, $param)
	{
		$this->APIHostTestResultErr->Text = '';
		$host = $this->APIHostName->Text;
		if (empty($host)) {
			$host = $this->APIHostAddress->Text;
			if (empty($host)) {
				$host = false;
			}
		}
		$host_params = [
			'protocol' => $this->APIHostProtocol->SelectedValue,
			'address' => $this->APIHostAddress->Text,
			'port' => $this->APIHostPort->Text,
			'url_prefix' => '',
			'tls_verify' => $this->APIHostTLSVerify->Checked ? '1' : '0',
			'tls_ca_file' => $this->APIHostTLSCAFile->Text
		];
		try {
			HostConfig::getTLSSettings($host_params);
		} catch (\InvalidArgumentException $error) {
			$error_message = $error->getMessage();
			$message = Prado::localize($error_message);
			$this->APIHostTestResultErr->Text = Miscellaneous::html_value($message);
			$this->APIHostTestResultErr->Display = 'Dynamic';
			return;
		}

		if ($this->APIHostAuthBasic->Checked) {
			$host_params['auth_type'] = 'basic';
			$host_params['login'] = $this->APIHostBasicLogin->Text;
			$host_params['password'] = $this->APIHostBasicPassword->Text;
		} elseif ($this->APIHostAuthOAuth2->Checked) {
			$host_params['auth_type'] = 'oauth2';
			$host_params['client_id'] = $this->APIHostOAuth2ClientId->Text;
			$host_params['client_secret'] = $this->APIHostOAuth2ClientSecret->Text;
			$host_params['redirect_uri'] = $this->APIHostOAuth2RedirectURI->Text;
			$host_params['scope'] = $this->APIHostOAuth2Scope->Text;
		}
		$api = $this->getModule('api');

		// Enable API test mode
		$api->setTestMode(true);

		// Catalog test
		$host_tmp = $api->setHostParams($host, $host_params);
		$catalog = $api->get(['catalog'], $host_tmp, false);

		// Console test
		$host_tmp = $api->setHostParams($host, $host_params);
		$sess = $this->getApplication()->getSession();
		$sess->open();
		$director = null;
		if ($sess->contains('director')) {
			// Current director can't be passed to new remote host.
			$director = $sess->remove('director');
		}

		$console = $api->set(['console'], ['version'], $host_tmp, false);
		if (!is_null($director)) {
			// Revert director setting if any
			$sess->add('director', $director);
		}

		// Config test
		$host_tmp = $api->setHostParams($host, $host_params);
		$config = $api->get(['config'], $host_tmp, false);

		// Disable API test mode
		$api->unsetHostParams($host);
		$api->setTestMode(false);

		$is_catalog = (is_object($catalog) && $catalog->error === 0);
		$is_console = (is_object($console) && $console->error === 0);
		$is_config = (is_object($config) && $config->error === 0);

		$status_ok = $is_catalog;
		if ($status_ok) {
			$status_ok = $is_console;
		}

		if (!$is_catalog && is_object($catalog)) {
			$output = $this->getOutputText($catalog->output);
			$output = Miscellaneous::html_value($output);
			$this->APIHostTestResultErr->Text .= $output . '<br />';
		}
		if (!$is_console && is_object($console)) {
			$output = $this->getOutputText($console->output);
			$output = Miscellaneous::html_value($output);
			$this->APIHostTestResultErr->Text .= $output . '<br />';
		}
		if (!$is_config && is_object($config)) {
			$config_output = '';
			if (!is_string($config->output)) {
				/**
				 * For special error codes that do not provide
				 * string in output like BaculaConfigError::ERROR_CONFIG_NO_JSONTOOL_READY
				 */
				$config_output = var_export($config->output, true);
			} else {
				$config_output = $config->output;
			}
			$output = Miscellaneous::html_value($config_output);
			$this->APIHostTestResultErr->Text .= $output . '<br />';
		}

		$this->APIHostTestResultOk->Display = ($status_ok === true) ? 'Dynamic' : 'None';
		$this->APIHostTestResultErr->Display = ($status_ok === false) ? 'Dynamic' : 'None';
		$this->APIHostCatalogSupportYes->Display = ($is_catalog === true) ? 'Dynamic' : 'None';
		$this->APIHostCatalogSupportNo->Display = ($is_catalog === false) ? 'Dynamic' : 'None';
		$this->APIHostConsoleSupportYes->Display = ($is_console === true) ? 'Dynamic' : 'None';
		$this->APIHostConsoleSupportNo->Display = ($is_console === false) ? 'Dynamic' : 'None';
		$this->APIHostConfigSupportYes->Display = ($is_config === true) ? 'Dynamic' : 'None';
		$this->APIHostConfigSupportNo->Display = ($is_config === false) ? 'Dynamic' : 'None';
	}

	private function assignNewAPIHostToAPIGroups($host)
	{
		if (!$this->APIHostUseHostGroups->Checked) {
			// No use API groups checkebox checked, no assigning
			return;
		}

		$ahg = $this->getModule('host_group_config');
		$selected_indices = $this->APIHostGroups->getSelectedIndices();
		foreach ($selected_indices as $indice) {
			for ($i = 0; $i < $this->APIHostGroups->getItemCount(); $i++) {
				if ($i === $indice) {
					$host_group = $this->APIHostGroups->Items[$i]->Value;
					$config = $ahg->getHostGroupConfig($host_group);
					if (!in_array($host, $config['api_hosts'])) {
						$config['api_hosts'][] = $host;
					}
					if ($ahg->setHostGroupConfig($host_group, $config)) {
						$this->getModule('audit')->audit(
							AuditLog::TYPE_INFO,
							AuditLog::CATEGORY_APPLICATION,
							"Newly created API host assigned to API group. API host: {$host},  host group: {$host_group}"
						);
					} else {
						$this->getModule('audit')->audit(
							AuditLog::TYPE_ERROR,
							AuditLog::CATEGORY_APPLICATION,
							"Error while assigning newly created API host to API group. API host: {$host},  host group: {$host_group}"
						);
					}
				}
			}
		}
	}

	public function saveAPIHost($sender, $param)
	{
		$cfg_host = [
			'auth_type' => '',
			'login' => '',
			'password' => '',
			'client_id' => '',
			'client_secret' => '',
			'redirect_uri' => '',
			'scope' => ''
		];
		$cfg_host['protocol'] = $this->APIHostProtocol->SelectedValue;
		$cfg_host['address'] = trim($this->APIHostAddress->Text);
		$cfg_host['port'] = trim($this->APIHostPort->Text);
		$cfg_host['url_prefix'] = '';
		$cfg_host['tls_verify'] = $this->APIHostTLSVerify->Checked ? '1' : '0';
		$cfg_host['tls_ca_file'] = $this->APIHostTLSCAFile->Text;
		try {
			HostConfig::getTLSSettings($cfg_host);
		} catch (\InvalidArgumentException $error) {
			$cb = $this->getPage()->getCallbackClient();
			$error_message = $error->getMessage();
			$message = Prado::localize($error_message);
			$safe_message = Miscellaneous::html_value($message);
			$cb->update('api_host_window_error', $safe_message);
			$cb->show('api_host_window_error');
			return;
		}
		if ($this->APIHostAuthBasic->Checked == true) {
			$cfg_host['auth_type'] = 'basic';
			$cfg_host['login'] = $this->APIHostBasicLogin->Text;
			$cfg_host['password'] = $this->APIHostBasicPassword->Text;
		} elseif ($this->APIHostAuthOAuth2->Checked == true) {
			$cfg_host['auth_type'] = 'oauth2';
			$cfg_host['client_id'] = $this->APIHostOAuth2ClientId->Text;
			$cfg_host['client_secret'] = $this->APIHostOAuth2ClientSecret->Text;
			$cfg_host['redirect_uri'] = $this->APIHostOAuth2RedirectURI->Text;
			$cfg_host['scope'] = $this->APIHostOAuth2Scope->Text;
		}
		$hc = $this->getModule('host_config');
		$config = $hc->getConfig();
		$host_name = trim($this->APIHostName->Text);
		if (empty($host_name)) {
			$host_name = $cfg_host['address'];
		}
		$host_exists = key_exists($host_name, $config);
		$config[$host_name] = $cfg_host;

		$cb = $this->getPage()->getCallbackClient();
		$eid = 'api_host_window_error';
		$cb->hide($eid);
		if ($this->APIHostWindowType->Value === self::WIN_TYPE_ADD && $host_exists) {
			// API host name already exists, stop here
			$emsg = "Host '$host_name' already exists. Please choose different name.";
			$emsg = Miscellaneous::html_value($emsg);
			$cb->update($eid, $emsg);
			$cb->show($eid);
			return;
		}

		// save API host configuration
		$result = $hc->setConfig($config);
		$this->setAPIHostList(null, null);
		$cb->hide('api_host_window');

		if ($result === true) {
			if (!$host_exists) {
				$this->assignNewAPIHostToAPIGroups($host_name);
				$this->getModule('audit')->audit(
					AuditLog::TYPE_INFO,
					AuditLog::CATEGORY_APPLICATION,
					"Create API host. Name: $host_name"
				);
			} else {
				$this->getModule('audit')->audit(
					AuditLog::TYPE_INFO,
					AuditLog::CATEGORY_APPLICATION,
					"Save API host. Name: $host_name"
				);
			}
		}

		$this->onSaveAPIHost(null);
	}

	/**
	 * On save API host event.
	 *
	 * @param mixed $param event parameter
	 */
	public function onSaveAPIHost($param)
	{
		$this->raiseEvent('OnSaveAPIHost', $this, $param);
	}

	/**
	 * Remove API host action.
	 * Here is possible to remove one API host or many.
	 * This action is linked with table bulk actions.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function removeAPIHosts($sender, $param)
	{
		$names = explode('|', $param->getCallbackParameter());
		$names = array_values(array_filter(
			$names,
			fn ($name) => $this->isValidAPIHostName($name)
		));
		$hc = $this->getModule('host_config');
		$config = $hc->getConfig();
		$cfg = [];
		foreach ($config as $host => $opts) {
			if (in_array($host, $names)) {
				continue;
			}
			$cfg[$host] = $opts;
		}
		$result = $hc->setConfig($cfg);
		if ($result === true) {
			$uc = $this->getModule('user_config');
			$uc->unassignAPIHosts($names);
			$hgc = $this->getModule('host_group_config');
			$hgc->unassignHostsFromHostGroups($names);
			for ($i = 0; $i < count($names); $i++) {
				$this->getModule('audit')->audit(
					AuditLog::TYPE_INFO,
					AuditLog::CATEGORY_APPLICATION,
					"Remove API host. Name: {$names[$i]}"
				);
			}
		}

		$this->setAPIHostList($sender, $param);

		$this->onRemoveAPIHost(null);
	}

	/**
	 * On remove API host event.
	 *
	 * @param mixed $param event parameter
	 */
	public function onRemoveAPIHost($param)
	{
		$this->raiseEvent('OnRemoveAPIHost', $this, $param);
	}

	/**
	 * Load API host set resource access window.
	 *
	 * @param TActiveDropDownList $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function loadAPIHostResourceAccessWindow($sender, $param)
	{
		$this->setViewState('access_loaded_host', '');
		$this->setViewState('permissions_loaded_host', '');
		$this->setViewState('access_preview', '');
		$api_host = $param->getCallbackParameter();
		if (!is_string($api_host) || $api_host === '') {
			$api_host = $this->APIHostResourceAccessName->Value;
		}
		$error_id = 'api_host_access_window_error';
		$this->clearAPIHostResourcePermissions($this->APIHostResourcePermissions);
		$this->APIHostResourceAccessJobs->DataSource = [];
		$this->APIHostResourceAccessJobs->dataBind();
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide('api_host_access_window_preview');
		$cb->hide('api_host_access_window_access_success');
		$cb->hide('api_host_permissions_window_success');
		$cb->hide('api_host_access_window_shared');
		$cb->hide('api_host_access_window_select_jobs');
		$cb->hide('api_host_access_window_console');
		if (!$this->isValidAPIHostName($api_host) || $api_host === HostConfig::MAIN_CATALOG_HOST) {
			$this->updateError($error_id, 'Invalid API host.');
			return;
		}
		$console = null;
		$this->setSharedAPIHostNotice($api_host, 'api_host_access_window_shared');
		if ($this->setAPIHostJobs($this->APIHostResourceAccessJobs, $api_host, $error_id, $console)) {
			$this->setAPIHostConsole($console);
			$this->setViewState('access_loaded_host', $api_host);
			$cb->callClientFunction('oAPIHosts.set_save_ready_cb', ['access', true]);
		}
		if ($this->setAPIHostResourcePermissions($this->APIHostResourcePermissions, $api_host, 'api_host_permissions_window_error')) {
			$this->setViewState('permissions_loaded_host', $api_host);
			$cb->callClientFunction('oAPIHosts.set_save_ready_cb', ['permissions', true]);
		}
	}

	/**
	 * Save window with API hosts.
	 *
	 * @param TCallback $sender sender object
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function saveAPIHostResourceAccess($sender, $param)
	{
		$this->getPage()->getCallbackClient()->hide('api_host_access_window_access_success');
		$api_host = $this->APIHostResourceAccessName->Value;
		$error_id = 'api_host_access_window_error';
		if (!$this->isValidAPIHostName($api_host) || $api_host === HostConfig::MAIN_CATALOG_HOST) {
			$this->updateError($error_id, 'Invalid API host.');
			return;
		}
		$host_config = $this->getModule('host_config')->getHostConfig($api_host);
		if (count($host_config) === 0) {
			$this->updateError($error_id, 'Invalid API host.');
			return;
		}
		if ($this->getViewState('access_loaded_host', '') !== $api_host) {
			$this->updateError($error_id, 'Reload access settings before saving.');
			return;
		}
		$jobs = [];
		foreach ($this->APIHostResourceAccessJobs->getSelectedIndices() as $index) {
			if (isset($this->APIHostResourceAccessJobs->Items[$index])) {
				$jobs[] = $this->APIHostResourceAccessJobs->Items[$index]->Value;
			}
		}
		$partial = false;
		$saved = $this->saveResourceAccess(
			$api_host,
			$this->APIHostResourceAccessAllResources->Checked,
			$this->APIHostResourceAccessSelectedResources->Checked,
			$jobs,
			$error_id,
			$partial
		);
		if ($saved || $partial) {
			$this->setViewState('access_loaded_host', '');
			$this->getPage()->getCallbackClient()->callClientFunction('oAPIHosts.set_save_ready_cb', ['access', false]);
		}
		$cb = $this->getPage()->getCallbackClient();
		if ($saved || $partial) {
			$cb->hide('api_host_access_window_preview');
			$cb->callClientFunction('oAPIHosts.stop_access_preview', []);
		} else {
			$cb->callClientFunction('oAPIHosts.preview_save_rejected_cb', []);
		}
		if (!$saved) {
			$message = $partial ? 'API host resource access change may be partially applied.' :
				'API host resource access change rejected before writing.';
			$this->getModule('audit')->audit(
				AuditLog::TYPE_WARNING,
				AuditLog::CATEGORY_SECURITY,
				"$message API host: $api_host"
			);
			return;
		}
		$cb->show('api_host_access_window_access_success');
		$cb->hide($error_id);
		$console = null;
		if ($this->setAPIHostJobs($this->APIHostResourceAccessJobs, $api_host, $error_id, $console)) {
			$this->setViewState('access_loaded_host', $api_host);
			$cb->callClientFunction('oAPIHosts.set_save_ready_cb', ['access', true]);
			$this->setAPIHostConsole($console);
		}
		$this->getModule('audit')->audit(
			AuditLog::TYPE_INFO,
			AuditLog::CATEGORY_SECURITY,
			"Save API host Resource access. API host: $api_host"
		);
	}

	/**
	 * Generate Console ACL preview for the selected API host.
	 *
	 * @param TCallback $sender callback sender
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function previewAPIHostResourceAccess($sender, $param): void
	{
		$this->getPage()->getCallbackClient()->hide('api_host_access_window_access_success');
		$cb = $this->getPage()->getCallbackClient();
		$api_host = $this->APIHostResourceAccessName->Value;
		if (!$this->isValidAPIHostName($api_host) || $api_host === HostConfig::MAIN_CATALOG_HOST ||
			$this->getViewState('access_loaded_host', '') !== $api_host) {
			$this->updateError('api_host_access_window_error', 'Reload access settings before generating a preview.');
			return;
		}
		$jobs = [];
		foreach ($this->APIHostResourceAccessJobs->getSelectedIndices() as $index) {
			if (isset($this->APIHostResourceAccessJobs->Items[$index])) {
				$jobs[] = $this->APIHostResourceAccessJobs->Items[$index]->Value;
			}
		}
		$ready = $this->generateResourceAccessPreview(
			$api_host,
			$this->APIHostResourceAccessAllResources->Checked,
			$this->APIHostResourceAccessSelectedResources->Checked,
			$jobs,
			'api_host_access_window_error',
			'api_host_access_window_preview_pending'
		);
		if ($ready) {
			$cb->callClientFunction('oAPIHosts.show_access_preview_cb', [$api_host, $jobs]);
		}
	}

	/**
	 * Retry loading Resource access without changing Resource permissions.
	 *
	 * @param TCallback $sender callback sender
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function retryAPIHostResourceAccess($sender, $param): void
	{
		$api_host = $this->APIHostResourceAccessName->Value;
		$error_id = 'api_host_access_window_error';
		$this->setViewState('access_loaded_host', '');
		$this->setViewState('access_preview', '');
		if (!$this->isValidAPIHostName($api_host) || $api_host === HostConfig::MAIN_CATALOG_HOST ||
			!$this->getModule('host_config')->getHostConfig($api_host)) {
			$this->updateError($error_id, 'Invalid API host.');
			return;
		}
		$console = null;
		if ($this->setAPIHostJobs($this->APIHostResourceAccessJobs, $api_host, $error_id, $console)) {
			$this->setViewState('access_loaded_host', $api_host);
			$cb = $this->getPage()->getCallbackClient();
			$cb->callClientFunction('oAPIHosts.set_save_ready_cb', ['access', true]);
			$this->setAPIHostConsole($console);
			$cb->hide($error_id);
		}
	}

	/**
	 * Save only Resource permissions for one API host.
	 *
	 * @param TCallback $sender callback sender
	 * @param TCallbackEventParameter $param callback parameter
	 */
	public function saveAPIHostResourcePermissions($sender, $param): void
	{
		$this->getPage()->getCallbackClient()->hide('api_host_permissions_window_success');
		$api_host = $this->APIHostResourceAccessName->Value;
		$error_id = 'api_host_permissions_window_error';
		if (!$this->isValidAPIHostName($api_host) || $api_host === HostConfig::MAIN_CATALOG_HOST ||
			$this->getViewState('permissions_loaded_host', '') !== $api_host) {
			$this->updateError($error_id, 'Reload resource permissions before saving.');
			return;
		}
		$permissions = $this->APIHostResourcePermissions->getPermissions();
		if (!$this->saveResourcePermissions($api_host, $permissions, $error_id)) {
			$this->getModule('audit')->audit(
				AuditLog::TYPE_WARNING,
				AuditLog::CATEGORY_SECURITY,
				"API host Resource permissions change failed. API host: $api_host"
			);
			return;
		}
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide('api_host_access_window_preview');
		$cb->callClientFunction('oAPIHosts.stop_access_preview', []);
		$cb->callClientFunction('oAPIHosts.set_save_ready_cb', ['permissions', false]);
		$cb->show('api_host_permissions_window_success');
		$cb->hide($error_id);
		if ($this->setAPIHostResourcePermissions($this->APIHostResourcePermissions, $api_host, $error_id)) {
			$this->setViewState('permissions_loaded_host', $api_host);
			$cb->callClientFunction('oAPIHosts.set_save_ready_cb', ['permissions', true]);
		}
		if ($this->getViewState('access_loaded_host', '') !== $api_host) {
			$console = null;
			if ($this->setAPIHostJobs($this->APIHostResourceAccessJobs, $api_host, 'api_host_access_window_error', $console)) {
				$this->setViewState('access_loaded_host', $api_host);
				$cb->callClientFunction('oAPIHosts.set_save_ready_cb', ['access', true]);
				$this->setAPIHostConsole($console);
				$cb->hide('api_host_access_window_error');
			}
		}
		$this->getModule('audit')->audit(
			AuditLog::TYPE_INFO,
			AuditLog::CATEGORY_SECURITY,
			"Save API host Resource permissions. API host: $api_host"
		);
	}

	/**
	 * Set API host console state.
	 *
	 * @param bool $console assigned Console state
	 */
	private function setAPIHostConsole(bool $console): void
	{
		$cb = $this->getPage()->getCallbackClient();
		if ($console) {
			$cb->show('api_host_access_window_select_jobs');
			$cb->show('api_host_access_window_console');
			$this->APIHostResourceAccessSelectedResources->Checked = true;
		} else {
			$this->APIHostResourceAccessAllResources->Checked = true;
		}
	}

	/**
	 * Check whether an API host name is valid.
	 *
	 * @param mixed $name API host name
	 * @return bool true if the name is valid
	 */
	private function isValidAPIHostName($name): bool
	{
		return is_string($name)
			&& preg_match('/^' . HostConfig::HOST_NAME_PATTERN . '$/D', $name) === 1;
	}

	/**
	 * Convert an API response value to text.
	 *
	 * @param mixed $output API response value
	 * @return string response value as text
	 */
	private function getOutputText($output): string
	{
		return is_string($output) ? $output : var_export($output, true);
	}

}
