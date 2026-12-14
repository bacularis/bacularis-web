<?php
/*
 * Bacularis - Bacula web interface
 *
 * Copyright (C) 2021-2026 Marcin Haba
 *
 * The main author of Bacularis is Marcin Haba, with contributors, whose
 * full list can be found in the AUTHORS file.
 *
 * Bacula(R) - The Network Backup Solution
 * Baculum   - Bacula web interface
 *
 * Copyright (C) 2013-2021 Kern Sibbald
 *
 * The main author of Baculum is Marcin Haba.
 * The original author of Bacula is Kern Sibbald, with contributions
 * from many others, a complete list can be found in the file AUTHORS.
 *
 * You may use this file and others of this release according to the
 * license defined in the LICENSE file, which includes the Affero General
 * Public License, v3.0 ("AGPLv3") and some additional permissions and
 * terms pursuant to its AGPLv3 Section 7.
 *
 * This notice must be preserved when any source code is
 * conveyed and/or propagated.
 *
 * Bacula(R) is a registered trademark of Kern Sibbald.
 */

namespace Bacularis\Web\Portlets;

use Bacularis\Common\Modules\AuditLog;
use Bacularis\Common\Modules\Errors\BaculaConfigError;
use Bacularis\Common\Modules\Miscellaneous;
use Bacularis\Common\Modules\PluginConfigBase;
use Bacularis\Web\Modules\BaculaConfigAction;
use Bacularis\Web\Modules\HostConfig;
use Bacularis\Web\Modules\WebUserRoles;
use Bacularis\Web\Portlets\BaculaConfigDirectives;
use Prado\Prado;

/**
 * Bacula config resource list control.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Control
 */
class BaculaConfigResourceList extends Portlets
{
	public const HOST = 'Host';
	public const COMPONENT_TYPE = 'ComponentType';
	public const COMPONENT_NAME = 'ComponentName';
	public const RESOURCE_TYPE = 'ResourceType';
	public const RESOURCE_LIST = 'ResourceList';

	public function onPreRender($param)
	{
		parent::onPreRender($param);
		if ($this->getPage()->IsCallBack || $this->getPage()->IsPostBack) {
			return;
		}
		$this->prepareTable();
	}

	private function prepareTable()
	{
		$res_list = $this->getResourceList();
		$this->ResourceListHeaderRepeater->DataSource = $res_list;
		$this->ResourceListHeaderRepeater->dataBind();
		$this->ResourceListFooterRepeater->DataSource = $res_list;
		$this->ResourceListFooterRepeater->dataBind();
		$this->ResourceListColumnsRepeater->DataSource = $res_list;
		$this->ResourceListColumnsRepeater->dataBind();
	}

	public function showError($show, $errmsg = '')
	{
		$cbc = $this->getPage()->getCallbackClient();
		if ($show) {
			$errmsg_html = Miscellaneous::html_value($errmsg);
			$cbc->update($this->ClientID . '_error_msg', $errmsg_html);
			$cbc->hide($this->ClientID . '_container');
			$cbc->show($this->ClientID . '_error_msg');
		} else {
			$cbc->hide($this->ClientID . '_error_msg');
			$cbc->show($this->ClientID . '_container');
		}
	}

	public function loadResourceListTable($sender, $param)
	{
		$this->showError(false);
		$host = $this->getHost();
		$component_type = $this->getComponentType();
		$resource_type = $this->getResourceType();

		// prepare buttons and windows
		$this->ResourceTypeAddLink->Text = Miscellaneous::html_value($resource_type);
		$this->ResourceTypeAddWindowTitle->Text = Miscellaneous::html_value($resource_type);
		$this->ResourceTypeEditWindowTitle->Text = Miscellaneous::html_value($resource_type);

		if ($this->User->isInRole(WebUserRoles::ADMIN)) {
			// config bulk actions
			$this->BulkApplyConfigsJob->setHost($host);
			$this->BulkApplyConfigsJob->setComponentType($component_type);
			$this->BulkApplyConfigsJob->setResourceType($resource_type);
		}

		// data view
		$view_name = sprintf('config_resource_list_%s_%s_%s', $host, $component_type, $resource_type);
		$resource_view_desc = [
			'Name' => ['type' => 'string', 'name' => Prado::localize('Name')],
			'Description' => ['type' => 'string', 'name' => Prado::localize('Description')]
		];
		$tab_view = $this->ResourceListViews->findControl('DataView');
		$tab_view->setViewName($view_name);
		$tab_view->setViewDataFunction('get_resource_list_data' . $this->ClientID);
		$tab_view->setUpdateViewFunction('update_resource_list_table' . $this->ClientID);
		$tab_view->setDescription($resource_view_desc);
		$this->ResourceListViews->getControls()->add($tab_view);
		$writer = $this->getResponse()->createHtmlWriter(null);
		$this->ResourceListViews->render($writer);
		$cb = $this->getPage()->getCallbackClient();
		$fn = 'init_tab_view' . $this->ClientID;
		$cb->callClientFunction($fn);

		// resource list data
		$config = $this->getModule('api')->get(
			[
				'config',
				$component_type,
				$resource_type
			],
			$this->getHost()
		);
		if ($config->error === 0) {
			$res_list = $this->getResourceList();
			$directives = [];
			for ($i = 0; $i < count($config->output); $i++) {
				$data = [];
				for ($j = 0; $j < count($res_list); $j++) {
					if (property_exists($config->output[$i]->{$resource_type}, $res_list[$j]['name'])) {
						$data[$res_list[$j]['name']] = $config->output[$i]->{$resource_type}->{$res_list[$j]['name']};
					} else {
						$data[$res_list[$j]['name']] = '';
					}
				}
				$directives[] = $data;
			}
			$this->getPage()->getCallbackClient()->callClientFunction(
				'oBaculaConfigResourceList' . $this->ClientID . '.set_data',
				[$directives]
			);
		} else {
			$this->showError(true, $config->output);
		}
		if ($this->ResourceConfig->SaveDirectiveOk->Display == 'Dynamic') {
			$this->ResourceConfig->unloadDirectives();
		}
	}

	public function loadResourceWindow($sender, $param)
	{
		[$cmd, $name] = $param->getCallbackParameter();
		$copy_el_id = 'resource_window_copy_resource' . $this->ClientID;
		if (!empty($name)) {
			$this->getPage()->getCallbackClient()->callClientFunction(
				'oBaculaConfigSection.show_sections',
				[false, $this->ResourceConfig->ClientID . '_directives']
			);
			// edit existing resource
			$this->ResourceConfig->setResourceName($name);
			$this->ResourceConfig->setLoadValues(true);
			$this->ResourceConfig->setCopyMode(false);
			$this->getPage()->getCallbackClient()->hide($copy_el_id);
		} else {
			// add new resource
			$this->ResourceConfig->setResourceName(null);
			$this->ResourceConfig->setLoadValues(false);
			$this->getPage()->getCallbackClient()->callClientFunction(
				'oBaculaConfigSection.show_sections',
				[true, $this->ResourceConfig->ClientID . '_directives']
			);
			$this->loadResourcesToCopy();
			$this->getPage()->getCallbackClient()->show($copy_el_id);
		}
		$host = $this->getHost();
		$component_type = $this->getComponentType();
		$component_name = $this->getComponentName();
		$resource_type = $this->getResourceType();
		$this->ResourceConfig->setHost($host);
		$this->ResourceConfig->setComponentType($component_type);
		$this->ResourceConfig->setComponentName($component_name);
		$this->ResourceConfig->setResourceType($resource_type);
		$this->ResourceConfig->resetErrorFields();
		$this->ResourceConfig->IsDirectiveCreated = false;
		$this->ResourceConfig->raiseEvent('OnDirectiveListLoad', $this, null);
	}

	public function unloadResourceWindow($sender, $param)
	{
		$this->ResourceConfig->unloadDirectives();
	}

	private function loadResourcesToCopy()
	{
		$component_type = $this->getComponentType();
		$resource_type = $this->getResourceType();
		$resources_start = ['' => ''];
		$params = [
			'config',
			$component_type,
			$resource_type
		];
		$resources = [];
		$res = $this->getModule('api')->get($params);
		if ($res->error === 0) {
			for ($i = 0; $i < count($res->output); $i++) {
				$r = $res->output[$i]->{$resource_type}->Name;
				$resources[$r] = Miscellaneous::html_value($r);
			}
			natcasesort($resources);
		}
		$resources = array_merge($resources_start, $resources);
		$this->ResourcesToCopy->DataSource = $resources;
		$this->ResourcesToCopy->dataBind();
	}

	public function copyConfig($sender, $param)
	{
		$resource_name = $this->ResourcesToCopy->SelectedValue;
		if (!empty($resource_name)) {
			$this->ResourceConfig->setResourceName($resource_name);
			$this->ResourceConfig->setLoadValues(true);
			$this->ResourceConfig->setCopyMode(true);
			$this->ResourceConfig->raiseEvent('OnDirectiveListLoad', $this, null);
			$this->ResourceConfig->setResourceName(null);
		}
	}


	public function removeResource($sender, $param)
	{
		$host = $this->getHost();
		$api_host = is_null($host) ? $this->User->getDefaultAPIHost() : $host;
		$director = $this->getComponentName();
		if ($api_host === $this->User->getDefaultAPIHost()) {
			$session = $this->getApplication()->getSession();
			$current_director = $session->contains('director') ? $session->itemAt('director') : null;
			if ($director !== $current_director) {
				$director = null;
			}
		}
		$component_type = $this->getComponentType();
		$resource_type = $this->getResourceType();
		$resource_name = $param->getCallbackParameter();

		// Pre-remove job actions
		$plugin_manager = $this->getModule('plugin_manager');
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
		$result = $this->getModule('api')->remove(
			$params,
			$host,
			false
		);

		$component_full_name = $this->getModule('misc')->getComponentFullName($component_type);
		$amsg = "%s Component: {$component_full_name}, Resource: {$resource_type}, Name: {$resource_name}";
		if ($result->error !== 0) {
			$error_message = '';
			if ($result->error === BaculaConfigError::ERROR_CONFIG_DEPENDENCY_ERROR) {
				$error_message = BaculaConfigDirectives::getDependenciesError(
					json_decode($result->output, true),
					$resource_type,
					$resource_name
				);
			} else {
				$error_message = $result->output;
				$this->getModule('audit')->audit(
					AuditLog::TYPE_ERROR,
					AuditLog::CATEGORY_CONFIG,
					sprintf($amsg, 'Problem with removing Bacula config resource.')
				);
			}
			$this->showRemovedResourceError($error_message);
		} else {
			BaculaConfigAction::cleanupResource(
				$api_host,
				$component_type,
				$resource_type,
				$resource_name,
				$director
			);
			// Post-remove job actions
			$plugin_manager->callPluginActionByType(
				PluginConfigBase::PLUGIN_TYPE_RUN_ACTION,
				'run',
				'post-remove',
				$resource_type,
				$resource_name
			);

			$this->loadResourceListTable($sender, $param);
			$this->getModule('audit')->audit(
				AuditLog::TYPE_INFO,
				AuditLog::CATEGORY_CONFIG,
				sprintf($amsg, 'Remove Bacula config resource.')
			);
		}
	}

	public function loadResourceDeps($sender, $param)
	{
		$par = $param->getCallbackParameter();
		if (!is_array($par) || count($par) !== 2) {
			return;
		}
		[$resource_type, $resource_name] = $par;
		$host = $this->getHost();
		$component_type = $this->getComponentType();
		$result = $this->getModule('api')->get(
			[
				'config',
				$component_type
			],
			$host
		);
		$config = [];
		if (is_object($result) && $result->error === 0 && is_array($result->output)) {
			$config = json_decode(json_encode($result->output), true);
		}
		$deps = $this->getModule('data_deps')->checkDependencies(
			$component_type,
			$resource_type,
			$resource_name,
			$config
		);
		$this->getPage()->getCallbackClient()->callClientFunction(
			'oBaculaConfigResourceDeps' . $this->ClientID . '.update',
			[$deps]
		);
	}

	private function showRemovedResourceError($error_message)
	{
		$this->RemoveResourceError->Text = Miscellaneous::html_value($error_message);
		$err_win_id = 'resource_error_window' . $this->ClientID;
		$this->getPage()->getCallbackClient()->show($err_win_id);
	}

	public function renameResource($sender, $param)
	{
		$this->onRename($param);
	}

	public function onRename($param)
	{
		$this->raiseEvent('OnRename', $this, $param);
	}

	public function getHost()
	{
		return $this->getViewState(self::HOST);
	}

	/**
	 * Get host as JSON safe for JavaScript context.
	 *
	 * @return string host JSON
	 */
	public function getHostJSON(): string
	{
		$host = $this->getHost();
		if (!$host) {
			$host = HostConfig::MAIN_CATALOG_HOST;
		}
		return Miscellaneous::json_value($host);
	}

	public function setHost($host)
	{
		$this->setViewState(self::HOST, $host);
	}

	public function getComponentType()
	{
		return $this->getViewState(self::COMPONENT_TYPE);
	}

	/**
	 * Get component type as JSON safe for JavaScript context.
	 *
	 * @return string component type JSON
	 */
	public function getComponentTypeJSON(): string
	{
		$component_type = $this->getComponentType();
		return Miscellaneous::json_value($component_type);
	}

	public function setComponentType($type)
	{
		$this->setViewState(self::COMPONENT_TYPE, $type);
	}

	public function getComponentName()
	{
		return $this->getViewState(self::COMPONENT_NAME);
	}

	public function setComponentName($name)
	{
		$this->setViewState(self::COMPONENT_NAME, $name);
	}

	public function getResourceType()
	{
		return $this->getViewState(self::RESOURCE_TYPE);
	}

	public function setResourceType($type)
	{
		$this->setViewState(self::RESOURCE_TYPE, $type);
	}

	public function getResourceList()
	{
		return $this->getViewState(self::RESOURCE_LIST, []);
	}

	public function setResourceList($list)
	{
		$this->setViewState(self::RESOURCE_LIST, $list);
	}
}
