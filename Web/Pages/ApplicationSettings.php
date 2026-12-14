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
 * Copyright (C) 2013-2020 Kern Sibbald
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

use Bacularis\Common\Modules\AuditLog;
use Bacularis\Web\Modules\BaculumWebPage;
use Bacularis\Web\Modules\JobInfo;
use Bacularis\Web\Modules\JobSettings;
use Bacularis\Web\Modules\SearchCategory;
use Bacularis\Web\Modules\TagConfig;
use Bacularis\Web\Modules\WebConfig;
use Prado\Prado;

/**
 * Application settings class.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Page
 */
class ApplicationSettings extends BaculumWebPage
{
	public function onPreRender($param)
	{
		parent::onPreRender($param);
		$this->DecimalBytes->Checked = true;
		if (count($this->web_config) > 0) {
			$this->Language->SelectedValue = $this->web_config['baculum']['lang'];
			$this->Debug->Checked = ($this->web_config['baculum']['debug'] == 1);
			$this->MaxJobs->Text = (key_exists('max_jobs', $this->web_config['baculum']) ? (int) ($this->web_config['baculum']['max_jobs']) : JobInfo::DEFAULT_MAX_JOBS);
			$this->MaxLatestJobs->Text = (key_exists('max_latest_jobs', $this->web_config['baculum']) ? (int) ($this->web_config['baculum']['max_latest_jobs']) : JobInfo::DEFAULT_MAX_LATEST_JOBS);
			if (key_exists('keep_table_settings', $this->web_config['baculum'])) {
				if ($this->web_config['baculum']['keep_table_settings'] === '-1') {
					// keep settings until end of web browser session
					$this->KeepTableSettingsEndOfSession->Checked = true;
				} elseif ($this->web_config['baculum']['keep_table_settings'] === '0') {
					// keep settings with no time limit (persistent settings)
					$this->KeepTableSettingsNoLimit->Checked = true;
				} else {
					// keep settings for specific time (default 2 hours)
					$this->KeepTableSettingsSpecificTime->Checked = true;
					$this->KeepTableSettingsFor->setDirectiveValue($this->web_config['baculum']['keep_table_settings']);
				}
			} else {
				// default setting
				$this->KeepTableSettingsSpecificTime->Checked = true;
				$this->KeepTableSettingsFor->setDirectiveValue(WebConfig::DEF_KEEP_TABLE_SETTINGS);
			}
			if (key_exists('size_values_unit', $this->web_config['baculum'])) {
				$this->DecimalBytes->Checked = ($this->web_config['baculum']['size_values_unit'] === 'decimal');
				$this->BinaryBytes->Checked = ($this->web_config['baculum']['size_values_unit'] === 'binary');
			}
			if (key_exists('time_in_job_log', $this->web_config['baculum'])) {
				$this->TimeInJobLog->Checked = ($this->web_config['baculum']['time_in_job_log'] == 1);
			}
			if (key_exists('date_time_format', $this->web_config['baculum'])) {
				$this->DateTimeFormat->Text = $this->web_config['baculum']['date_time_format'];
			} else {
				$this->DateTimeFormat->Text = WebConfig::DEF_DATE_TIME_FORMAT;
			}
			$this->EnableMessagesLog->Checked = $this->getModule('web_config')->isMessagesLogEnabled();
			if (key_exists('job_age_on_job_status_graph', $this->web_config['baculum'])) {
				$this->JobAgeOnJobStatusGraph->setDirectiveValue($this->web_config['baculum']['job_age_on_job_status_graph']);
			} else {
				$this->JobAgeOnJobStatusGraph->setDirectiveValue(WebConfig::DEF_JOB_AGE_ON_JOB_STATUS_GRAPH);
			}
			$this->JobAgeOnJobStatusGraph->createDirective();

			// Show welcome screen
			if (key_exists('show_welcome', $this->web_config['baculum'])) {
				$this->ShowWelcome->Checked = ($this->web_config['baculum']['show_welcome'] == 1);
			}

			// Tags
			$this->EnableGlobalTags->Checked = (bool) ($this->web_config['baculum']['enable_global_tags'] ?? TagConfig::DEF_GLOBAL_TAG_ENABLED);

			$this->EnableAuditLog->Checked = (bool) ($this->web_config['baculum']['enable_audit_log'] ?? AuditLog::DEF_ENABLED);
			$this->AuditLogMaxLines->Text = $this->web_config['baculum']['audit_log_max_lines'] ?? AuditLog::DEF_MAX_LINES;
			if (key_exists('audit_log_types', $this->web_config['baculum']) && is_array($this->web_config['baculum']['audit_log_types'])) {
				$types = $this->web_config['baculum']['audit_log_types'];
				$this->LogTypeInfo->Checked = in_array(AuditLog::TYPE_INFO, $types);
				$this->LogTypeWarning->Checked = in_array(AuditLog::TYPE_WARNING, $types);
				$this->LogTypeError->Checked = in_array(AuditLog::TYPE_ERROR, $types);
			} else {
				// Default log settings (if not set in config)
				$this->LogTypeInfo->Checked = in_array(AuditLog::TYPE_INFO, AuditLog::DEF_TYPES);
				$this->LogTypeWarning->Checked = in_array(AuditLog::TYPE_WARNING, AuditLog::DEF_TYPES);
				$this->LogTypeError->Checked = in_array(AuditLog::TYPE_ERROR, AuditLog::DEF_TYPES);
			}
			if (key_exists('audit_log_categories', $this->web_config['baculum']) && is_array($this->web_config['baculum']['audit_log_categories'])) {
				$categories = $this->web_config['baculum']['audit_log_categories'];
				$this->LogCategoryConfig->Checked = in_array(AuditLog::CATEGORY_CONFIG, $categories);
				$this->LogCategoryAction->Checked = in_array(AuditLog::CATEGORY_ACTION, $categories);
				$this->LogCategoryApplication->Checked = in_array(AuditLog::CATEGORY_APPLICATION, $categories);
				$this->LogCategorySecurity->Checked = in_array(AuditLog::CATEGORY_SECURITY, $categories);
			} else {
				$this->LogCategoryConfig->Checked = in_array(AuditLog::CATEGORY_CONFIG, AuditLog::DEF_CATEGORIES);
				$this->LogCategoryAction->Checked = in_array(AuditLog::CATEGORY_ACTION, AuditLog::DEF_CATEGORIES);
				$this->LogCategoryApplication->Checked = in_array(AuditLog::CATEGORY_APPLICATION, AuditLog::DEF_CATEGORIES);
				$this->LogCategorySecurity->Checked = in_array(AuditLog::CATEGORY_SECURITY, AuditLog::DEF_CATEGORIES);
			}

			// Search box
			$categories = [];
			if (key_exists('enable_resource_search', $this->web_config['baculum'])) {
				$this->EnableSearch->Checked = ($this->web_config['baculum']['enable_resource_search'] == 1);
				$categories = $this->web_config['baculum']['resource_search_categories'] ?? [];
			} else {
				$this->EnableSearch->Checked = true; // search box is enabled by default
				$categories = SearchCategory::getAllCategories();
			}
			$this->SearchCategoryJob->Checked = in_array(SearchCategory::CATEGORY_JOB, $categories);
			$this->SearchCategoryClient->Checked = in_array(SearchCategory::CATEGORY_CLIENT, $categories);
			$this->SearchCategoryStorage->Checked = in_array(SearchCategory::CATEGORY_STORAGE, $categories);
			$this->SearchCategoryPool->Checked = in_array(SearchCategory::CATEGORY_POOL, $categories);
			$this->SearchCategoryVolume->Checked = in_array(SearchCategory::CATEGORY_VOLUME, $categories);
			$this->SearchCategoryDirConfig->Checked = in_array(SearchCategory::CATEGORY_DIR_CONFIG, $categories);
			$this->EnableBaculaTags->Checked = $this->getModule('web_config')->isBaculaTagsEnabled();
			$this->EnableJobFreshness->Checked = (bool) ($this->web_config['baculum']['enable_job_freshness'] ?? WebConfig::DEF_ENABLE_JOB_FRESHNESS);
			$this->ShowJobFreshness->Checked = (bool) ($this->web_config['baculum']['show_job_freshness'] ?? WebConfig::DEF_SHOW_JOB_FRESHNESS);
			if (!$this->IsPostBack && !$this->IsCallback) {
				$job_settings = $this->getModule('job_settings');
				$global = $job_settings->getGlobalSettings();
				$this->DefaultFreshnessMaxAge->setDirectiveValue($global[JobSettings::SETTING_OPTIONS['freshness_max_age']]);
				$this->DefaultFreshnessWarning->setDirectiveValue($global[JobSettings::SETTING_OPTIONS['freshness_warning']]);
				$this->DefaultFreshnessNotice->setDirectiveValue($global[JobSettings::SETTING_OPTIONS['freshness_notice']]);
			}

			if (!$this->IsPostBack && !$this->IsCallback) {
				$api_hosts = $this->User->getAPIHosts();
				$this->SelfTestAPIHosts->DataSource = array_combine($api_hosts, $api_hosts);
				$this->SelfTestAPIHosts->SelectedValue = $this->User->getDefaultAPIHost();
				$this->SelfTestAPIHosts->dataBind();
			}
		}
		$this->TagManager->setUsername('', TagConfig::GLOBAL_SECTION);
	}


	public function saveGeneral($sender, $param)
	{
		if (count($this->web_config) > 0) {
			$this->web_config['baculum']['lang'] = $this->Language->SelectedValue;
			$this->web_config['baculum']['debug'] = ($this->Debug->Checked === true) ? 1 : 0;
			$web_config = $this->getModule('web_config');
			$web_config->setConfig($this->web_config);
			$web_config->setLanguage($this->Language->SelectedValue);

			$this->getModule('audit')->audit(
				AuditLog::TYPE_INFO,
				AuditLog::CATEGORY_APPLICATION,
				"Save application general settings"
			);
		}
	}

	public function saveDisplay($sender, $param)
	{
		if (count($this->web_config) > 0) {
			$max_jobs = (int) ($this->MaxJobs->Text);
			$max_latest_jobs = (int) ($this->MaxLatestJobs->Text);
			$keep_table_settings = null;
			if ($this->KeepTableSettingsNoLimit->Checked) {
				$keep_table_settings = '0';
			} elseif ($this->KeepTableSettingsEndOfSession->Checked) {
				$keep_table_settings = '-1';
			} elseif ($this->KeepTableSettingsSpecificTime->Checked) {
				$keep_table_settings = $this->KeepTableSettingsFor->getValue();
			}
			$this->web_config['baculum']['max_jobs'] = $max_jobs;
			$this->web_config['baculum']['max_latest_jobs'] = $max_latest_jobs;
			$this->web_config['baculum']['keep_table_settings'] = $keep_table_settings;
			$this->web_config['baculum']['size_values_unit'] = $this->BinaryBytes->Checked ? 'binary' : 'decimal';
			$this->web_config['baculum']['time_in_job_log'] = ($this->TimeInJobLog->Checked === true) ? 1 : 0;
			$this->web_config['baculum']['date_time_format'] = $this->DateTimeFormat->Text;
			$this->web_config['baculum']['job_age_on_job_status_graph'] = $this->JobAgeOnJobStatusGraph->getValue();
			$this->web_config['baculum']['show_welcome'] = $this->ShowWelcome->Checked ? 1 : 0;
			$this->getModule('web_config')->setConfig($this->web_config);

			$this->getModule('audit')->audit(
				AuditLog::TYPE_INFO,
				AuditLog::CATEGORY_APPLICATION,
				"Save application display settings"
			);
		}
	}

	/**
	 * Save application features and global Job Settings.
	 *
	 * @param object $sender save button
	 * @param null|object $param event parameters
	 */
	public function saveFeatures($sender, $param)
	{
		if (count($this->web_config) > 0) {
			if (!$this->IsValid) {
				return;
			}
			$settings = [
				JobSettings::SETTING_OPTIONS['freshness_max_age'] => $this->DefaultFreshnessMaxAge->getValue(),
				JobSettings::SETTING_OPTIONS['freshness_warning'] => $this->DefaultFreshnessWarning->getValue(),
				JobSettings::SETTING_OPTIONS['freshness_notice'] => $this->DefaultFreshnessNotice->getValue()
			];
			try {
				$job_settings = $this->getModule('job_settings');
				$job_settings->validateGlobalSettings($settings);
			} catch (\Exception $e) {
				$this->showFeaturesError($e->getMessage());
				return;
			}
			$config = $this->web_config;
			$config['baculum']['enable_messages_log'] = ($this->EnableMessagesLog->Checked === true) ? 1 : 0;
			$config['baculum']['enable_resource_search'] = ($this->EnableSearch->Checked === true) ? 1 : 0;
			$categories = [];
			if ($this->SearchCategoryJob->Checked) {
				$categories[] = SearchCategory::CATEGORY_JOB;
			}
			if ($this->SearchCategoryClient->Checked) {
				$categories[] = SearchCategory::CATEGORY_CLIENT;
			}
			if ($this->SearchCategoryStorage->Checked) {
				$categories[] = SearchCategory::CATEGORY_STORAGE;
			}
			if ($this->SearchCategoryPool->Checked) {
				$categories[] = SearchCategory::CATEGORY_POOL;
			}
			if ($this->SearchCategoryVolume->Checked) {
				$categories[] = SearchCategory::CATEGORY_VOLUME;
			}
			if ($this->SearchCategoryDirConfig->Checked) {
				$categories[] = SearchCategory::CATEGORY_DIR_CONFIG;
			}
			$config['baculum']['resource_search_categories'] = $categories;
			$config['baculum']['enable_bacula_tags'] = $this->EnableBaculaTags->Checked ? 1 : 0;
			$config['baculum']['enable_job_freshness'] = $this->EnableJobFreshness->Checked ? 1 : 0;
			$config['baculum']['show_job_freshness'] = $this->ShowJobFreshness->Checked ? 1 : 0;
			$web_config = $this->getModule('web_config');
			$web_saved = $web_config->setConfig($config);
			if (!$web_saved) {
				$this->showFeaturesError('Unable to save application features settings.');
				return;
			}
			$this->web_config = $config;
			$audit = $this->getModule('audit');
			$audit->audit(
				AuditLog::TYPE_INFO,
				AuditLog::CATEGORY_APPLICATION,
				'Save application features settings'
			);
			try {
				$job_saved = $job_settings->setGlobalSettings($settings);
				$job_error = $job_saved ? null : 'Unable to save Job Settings.';
			} catch (\Exception $e) {
				$job_error = $e->getMessage();
			}
			if ($job_error !== null) {
				$format = Prado::localize('Application features were saved, but Job Settings were not saved: %s');
				$reason = Prado::localize($job_error);
				$message = sprintf($format, $reason);
				$this->showFeaturesError($message);
				return;
			}
			$audit->audit(
				AuditLog::TYPE_INFO,
				AuditLog::CATEGORY_APPLICATION,
				'Save global Job Settings'
			);
		}
	}

	/**
	 * Display an error related to saving the Features tab.
	 *
	 * @param string $message message or validation reason
	 */
	private function showFeaturesError(string $message): void
	{
		$message = Prado::localize($message);
		$client = $this->getCallbackClient();
		$client->callClientFunction('show_error', [$message]);
	}

	public function saveTags($sender, $param)
	{
		if (count($this->web_config) > 0) {
			$this->web_config['baculum']['enable_global_tags'] = ($this->EnableGlobalTags->Checked === true) ? 1 : 0;
			$this->getModule('web_config')->setConfig($this->web_config);

			$this->getModule('audit')->audit(
				AuditLog::TYPE_INFO,
				AuditLog::CATEGORY_APPLICATION,
				"Save application tag settings"
			);
		}
	}

	public function saveAuditLog($sender, $param)
	{
		if (count($this->web_config) > 0) {
			$this->web_config['baculum']['enable_audit_log'] = ($this->EnableAuditLog->Checked === true) ? 1 : 0;
			$this->web_config['baculum']['audit_log_max_lines'] = (int) $this->AuditLogMaxLines->Text;
			$types = [];
			if ($this->LogTypeInfo->Checked) {
				$types[] = AuditLog::TYPE_INFO;
			}
			if ($this->LogTypeWarning->Checked) {
				$types[] = AuditLog::TYPE_WARNING;
			}
			if ($this->LogTypeError->Checked) {
				$types[] = AuditLog::TYPE_ERROR;
			}
			if (count($types) > 0) {
				$this->web_config['baculum']['audit_log_types'] = $types;
			} elseif (isset($this->web_config['baculum']['audit_log_types'])) {
				unset($this->web_config['baculum']['audit_log_types']);
			}

			$categories = [];
			if ($this->LogCategoryConfig->Checked) {
				$categories[] = AuditLog::CATEGORY_CONFIG;
			}
			if ($this->LogCategoryAction->Checked) {
				$categories[] = AuditLog::CATEGORY_ACTION;
			}
			if ($this->LogCategoryApplication->Checked) {
				$categories[] = AuditLog::CATEGORY_APPLICATION;
			}
			if ($this->LogCategorySecurity->Checked) {
				$categories[] = AuditLog::CATEGORY_SECURITY;
			}
			if (count($categories) > 0) {
				$this->web_config['baculum']['audit_log_categories'] = $categories;
			} elseif (isset($this->web_config['baculum']['audit_log_categories'])) {
				unset($this->web_config['baculum']['audit_log_categories']);
			}
			$this->getModule('web_config')->setConfig($this->web_config);
		}
	}

	public function loadAuditLog($sender, $param)
	{
		$logs = $this->getModule('audit')->getLogs();
		$this->getCallbackClient()->callClientFunction(
			'oAppSettingsAuditLog.init',
			[$logs]
		);
	}

	public function startSelfTest($sender, $param): void
	{
		$api_host = $this->SelfTestAPIHosts->SelectedValue;
		$api_hosts = $this->User->getAPIHosts();
		if (!in_array($api_host, $api_hosts)) {
			// host not allowed for user
			return;
		}

		$result = $this->getModule('api')->get(
			['software', 'selftest'],
			$api_host
		);

		if ($result->error === 0) {
			$this->getCallbackClient()->callClientFunction(
				'oAppSettingsSelfTest.load_table_cb',
				[$result->output]
			);
			$this->getModule('audit')->audit(
				AuditLog::TYPE_INFO,
				AuditLog::CATEGORY_APPLICATION,
				"Run application self test for host {$api_host}"
			);
		} else {
			$this->getCallbackClient()->callClientFunction(
				'oAppSettingsSelfTest.set_error',
				[$result->output]
			);
			$this->getModule('audit')->audit(
				AuditLog::TYPE_ERROR,
				AuditLog::CATEGORY_APPLICATION,
				"Error while running application self test for host {$api_host}"
			);
		}
	}

	public function getNavData()
	{
		$page_url = $this->Service->constructUrl('ApplicationSettings');
		return [
			[
				'page' => 'Dashboard'
			],
			[
				'page' => 'ApplicationSettings',
				'label' => 'Application settings',
				'icon' => 'fa-solid fa-cog fa-fw',
				'actions' => [
					[
						'address' => $page_url . '#application_settings_general',
						'label' => 'General',
						'icon' => 'fa-solid fa-table-columns fa-fw'
					],
					[
						'address' => $page_url . '#application_settings_display',
						'label' => 'Display options',
						'icon' => 'fa-solid fa-table-columns fa-fw'
					],
					[
						'address' => $page_url . '#application_settings_tags',
						'label' => 'Tags',
						'icon' => 'fa-solid fa-table-columns fa-fw'
					],
					[
						'address' => $page_url . '#application_settings_features',
						'label' => 'Features',
						'icon' => 'fa-solid fa-table-columns fa-fw'
					],
					[
						'address' => $page_url . '#application_settings_plugins',
						'label' => 'Plugins',
						'icon' => 'fa-solid fa-table-columns fa-fw'
					],
					[
						'address' => $page_url . '#application_settings_web_server',
						'label' => 'Web server',
						'icon' => 'fa-solid fa-table-columns fa-fw'
					],
					[
						'address' => $page_url . '#application_settings_certs',
						'label' => 'SSL certs',
						'icon' => 'fa-solid fa-table-columns fa-fw'
					],
					[
						'address' => $page_url . '#application_settings_audit_log',
						'label' => 'Audit log',
						'icon' => 'fa-solid fa-table-columns fa-fw'
					],
					[
						'address' => $page_url . '#application_settings_self_test',
						'label' => 'Health self test',
						'icon' => 'fa-solid fa-table-columns fa-fw'
					],
					[
						'address' => $page_url . '#btn_settings',
						'label' => 'Settings',
						'icon' => 'fa-solid fa-magic fa-fw'
					]
				]
			]
		];
	}
}
