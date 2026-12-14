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
 * Copyright (C) 2013-2019 Kern Sibbald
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
use Bacularis\Common\Modules\Errors\BaculaConfigError;
use Bacularis\Common\Modules\Miscellaneous;
use Bacularis\Common\Modules\PluginConfigBase;
use Bacularis\Web\Modules\BaculaConfigAction;
use Bacularis\Web\Modules\BaculumWebPage;
use Bacularis\Web\Modules\JobAction;
use Bacularis\Web\Modules\JobSettings;
use Bacularis\Web\Modules\WebUserRoles;
use Bacularis\Web\Portlets\BaculaConfigDirectives;
use Prado\Prado;
use Prado\Web\UI\ActiveControls\TCallback;
use Prado\Web\UI\ActiveControls\TCallbackEventParameter;

/**
 * Job list page.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Page
 */
class JobList extends BaculumWebPage
{
	public const USE_CACHE = true;

	public const DEFAULT_JOB_PRIORITY = 10;

	public const MAX_SCHEDULE_DAYS = 90;

	public function onInit($param)
	{
		parent::onInit($param);
		if ($this->IsPostBack || $this->IsCallBack) {
			return;
		}
		$this->setDataViews();
	}

	private function setDataViews()
	{
		$this->setJobListDataView();
		$this->setJobHistoryListDataView();
	}

	private function setJobListDataView()
	{
		$job_view_desc = [
			'job' => ['type' => 'string', 'name' => Prado::localize('Job')],
			'enabled' => ['type' => 'boolean', 'name' => Prado::localize('Enabled')],
			'priority' => ['type' => 'number', 'name' => Prado::localize('Priority')],
			'type' => ['type' => 'string', 'name' => Prado::localize('Type'), 'formatter' => 'JobType.get_type'],
			'maxjobs' => ['type' => 'number', 'name' => 'Max. con. jobs']
		];

		$this->JobViews->setViewName('job_list');
		$this->JobViews->setViewDataFunction('get_job_list_data');
		$this->JobViews->setUpdateViewFunction('update_job_list_table');
		$this->JobViews->setDescription($job_view_desc);
	}

	private function setJobHistoryListDataView()
	{
		$job_view_desc = [
			'jobid' => ['type' => 'number', 'name' => Prado::localize('JobId')],
			'name' => ['type' => 'string', 'name' => Prado::localize('Name')],
			'type' => ['type' => 'string', 'name' => Prado::localize('Type'), 'formatter' => 'JobType.get_type'],
			'level' => ['type' => 'string', 'name' => Prado::localize('Level'), 'formatter' => 'JobLevel.get_level'],
			'jobstatus' => ['type' => 'string', 'name' => Prado::localize('Job status'), 'formatter' => 'JobStatus.get_desc'],
			'client' => ['type' => 'string', 'name' => Prado::localize('Client')],
			'fileset' => ['type' => 'string', 'name' => Prado::localize('FileSet')],
			'pool' => ['type' => 'string', 'name' => Prado::localize('Pool')],
			'schedtime' => ['type' => 'isodatetime', 'name' => Prado::localize('Scheduled time')],
			'starttime' => ['type' => 'isodatetime', 'name' => Prado::localize('Start time')],
			'endtime' => ['type' => 'isodatetime', 'name' => Prado::localize('End time')],
			'realendtime' => ['type' => 'isodatetime', 'name' => Prado::localize('Real end time')],
			'jobbytes' => ['type' => 'number', 'name' => Prado::localize('Size')],
			'jobfiles' => ['type' => 'number', 'name' => Prado::localize('Files')],
			'joberrors' => ['type' => 'number', 'name' => Prado::localize('Job errors')],
			'volcount' => ['type' => 'number', 'name' => Prado::localize('Vol. count')]
		];
		$this->JobHistoryViews->setViewName('job_history');
		$this->JobHistoryViews->setViewDataFunction('get_job_history_data');
		$this->JobHistoryViews->setUpdateViewFunction('update_job_history_table');
		$this->JobHistoryViews->setDescription($job_view_desc);
	}

	public function loadRunJobModal($sender, $param)
	{
		$this->RunJobModal->loadData();
	}


	/**
	 * Load job resource list.
	 *
	 * @param TCallback $sender callback object
	 * @param TCallbackEventParameter $param event parameter
	 * @return void
	 */
	public function loadJobList($sender, $param)
	{
		$request = $param->getCallbackParameter();
		$api = $this->getModule('api');
		$result = $api->get(
			['jobs', 'show', '?output=json'],
			null,
			true,
			self::USE_CACHE
		);
		if ($result->error === 0) {
			$jobs = [];
			$show_freshness = $this->getModule('web_config')->isJobFreshnessShown();
			$context = $show_freshness ? $this->getFreshnessContext() : null;
			$job_settings = $show_freshness && $context ? $this->getModule('job_settings') : null;
			if ($job_settings) {
				try {
					$job_settings->getGlobalSettings();
				} catch (\Exception $e) {
					$job_settings = null;
				}
			}
			for ($i = 0; $i < count($result->output); $i++) {
				$resource = $result->output[$i];
				$job = [
					'job' => $resource->name,
					'enabled' => $resource->enabled,
					'priority' => $resource->priority,
					'type' => chr($resource->jobtype),
					'maxjobs' => $resource->maxjobs,
					'schedule' => ($resource->schedule ?? '')
				];
				if ($show_freshness) {
					$job['client'] = is_string($resource->client ?? null) ? $resource->client : null;
					$job['fileset'] = is_string($resource->fileset ?? null) ? $resource->fileset : null;
					$job['settings'] = null;
					if ($job_settings) {
						try {
							$settings = $job_settings->getEffectiveJobSettings(
								$context['host'],
								$context['director'],
								$resource->name
							);
							$job['settings'] = array_intersect_key($settings, JobSettings::SETTING_OPTIONS);
						} catch (\Exception $e) {
							// The job list remains usable when its settings cannot be read.
						}
					}
				}
				$jobs[] = $job;
			}
			$cb = $this->getCallbackClient();
			$cb->callClientFunction(
				'oJobList.load_job_list_cb',
				[$request, $jobs, $context]
			);
		}
	}

	/**
	 * Get the API host and Director used for this job list.
	 *
	 * @return null|array verified context, or null when it cannot be established
	 */
	private function getFreshnessContext(): ?array
	{
		$host = $this->User->getDefaultAPIHost();
		$session = $this->getApplication()->getSession();
		$director = $session->contains('director') ? $session->itemAt('director') : null;
		if (!is_string($host) || $host === '' || !is_string($director) || $director === '') {
			return null;
		}
		$api = $this->getModule('api');
		try {
			$directors = $api->get(['directors'], $host, false);
		} catch (\Exception $e) {
			return null;
		}
		if (($directors->error ?? null) !== 0 || !is_array($directors->output ?? null) ||
			!in_array($director, $directors->output, true)) {
			return null;
		}
		return ['host' => $host, 'director' => $director];
	}

	/**
	 * Load the latest successful executions for configured catalog job types.
	 *
	 * @param TCallback $sender callback source
	 * @param TCallbackEventParameter $param callback parameters
	 * @return void
	 */
	public function loadLatestJobs(TCallback $sender, TCallbackEventParameter $param): void
	{
		$request = $param->getCallbackParameter();
		$parts = is_string($request) ? explode(':', $request, 2) : [];
		$misc = $this->getModule('misc');
		$allowed_types = array_keys($misc->job_types);
		$types = count($parts) === 2 ?
			$misc->parseCharacterList($parts[1], $allowed_types) : null;
		if (count($parts) !== 2 || !$misc->isValidInteger($parts[0]) || is_null($types)) {
			return;
		}
		$shown = $this->getModule('web_config')->isJobFreshnessShown();
		$context = $shown ? $this->getFreshnessContext() : null;
		$jobs = [];
		$ok = (bool) $context;
		if ($ok) {
			$api = $this->getModule('api');
			foreach ($types as $type) {
				$query = http_build_query(['type' => $type, 'jobstatus' => 'T']);
				try {
					$result = $api->get(['jobs', 'latest', '?' . $query], $context['host'], false);
				} catch (\Exception $e) {
					$ok = false;
					break;
				}
				if (($result->error ?? null) !== 0 || !is_array($result->output ?? null)) {
					$ok = false;
					break;
				}
				foreach ($result->output as $job) {
					$jobs[] = $job;
				}
			}
		}
		$client = $this->getCallbackClient();
		$client->callClientFunction(
			'oJobList.load_latest_jobs_cb',
			[$parts[0], $context, $ok ? $jobs : null]
		);
	}

	/**
	 * Return native Bacula job tag assignments for the job history table.
	 *
	 * @param TCallback $sender callback object
	 * @param TCallbackEventParameter $param event parameter
	 * @return void
	 */
	public function loadBaculaJobTags(TCallback $sender, TCallbackEventParameter $param): void
	{
		if (!$this->getModule('web_config')->isBaculaTagsEnabled()) {
			return;
		}
		$api = $this->getModule('api');
		$result = $api->get(['tags', 'jobs'], null, false);
		if (($result->error ?? null) === 0 && is_array($result->output ?? null)) {
			$tags = Miscellaneous::json_value($result->output);
			$param->setResponseData($tags);
		}
	}

	public function loadScheduleStatus($sender, $param)
	{
		$query = [
			'days' => self::MAX_SCHEDULE_DAYS,
			'group_by' => 'name',
			'group_limit' => 20
		];
		$qparams = http_build_query($query);
		$api = $this->getModule('api');
		$result = $api->get(['schedules', 'status', '?' . $qparams]);
		if ($result->error === 0) {
			$cb = $this->getCallbackClient();
			$cb->callClientFunction(
				'oSchedule.load_schedule_status_cb',
				[$result->output]
			);
		}
	}

	/**
	 * Run multiple jobs by name event handler.
	 *
	 * @param TCallback $sender callback object
	 * @param TCallbackEventPrameter $param event parameter
	 */
	public function runJobs(TCallback $sender, TCallbackEventParameter $param): void
	{
		$result = [];
		$jobs = explode('|', $param->getCallbackParameter());
		for ($i = 0; $i < count($jobs); $i++) {
			$ret = $this->runJob($jobs[$i]);
			if ($ret->error !== 0) {
				$result[] = $ret->output;
				break;
			}
			$result[] = implode(PHP_EOL, $ret->output);
		}
		$output = implode(PHP_EOL, $result);
		$this->BulkActions->setOutput($output);
	}

	/**
	 * Run single job by name.
	 *
	 * @param string $name job name to run
	 * @return StdClass run job result object
	 */
	public function runJob(string $name): object
	{
		$result = JobAction::runJobByName($name);
		if ($result->error != 0) {
			$this->getPage()->getCallbackClient()->callClientFunction(
				'show_error',
				[nl2br($result->output), $result->error]
			);
		}
		return $result;
	}


	/**
	 * Run job again event handler.
	 *
	 * @param TCallback $sender callback object
	 * @param TCallbackEventPrameter $param event parameter
	 */
	public function runJobAgain($sender, $param)
	{
		$jobid = (int) ($param->getCallbackParameter());
		$this->rerunJob($jobid);
	}

	/**
	 * Rerun job by jobid.
	 *
	 * @param int $jobid job identifier
	 * @return object response from run job API request
	 */
	private function rerunJob($jobid)
	{
		$jobid = (int) $jobid;
		if ($jobid <= 0) {
			return;
		}
		$result = JobAction::runJobById($jobid);
		if ($result->error != 0) {
			$this->getPage()->getCallbackClient()->callClientFunction(
				'show_error',
				[nl2br($result->output), $result->error]
			);
		}
		return $result;
	}

	/**
	 * Rerun multiple jobs.
	 * Used for bulk actions.
	 *
	 * @param TCallback $sender callback object
	 * @param TCallbackEventPrameter $param event parameter
	 */
	public function rerunJobs($sender, $param)
	{
		$result = [];
		$jobids = explode('|', $param->getCallbackParameter());
		for ($i = 0; $i < count($jobids); $i++) {
			$ret = $this->rerunJob($jobids[$i]);
			if ($ret->error !== 0) {
				$result[] = $ret->output;
				break;
			}
			$result[] = implode(PHP_EOL, $ret->output);
		}
		$output = implode(PHP_EOL, $result);
		$this->BulkActions->setOutput($output);
	}

	public function cancelJob($sender, $param)
	{
		$jobid = (int) ($param->getCallbackParameter());
		$result = $this->getModule('api')->set(
			['jobs', $jobid, 'cancel'],
			[]
		);
	}

	/**
	 * Cancel multiple jobs.
	 * Used for bulk actions.
	 *
	 * @param TCallback $sender callback object
	 * @param TCallbackEventPrameter $param event parameter
	 */
	public function cancelJobs($sender, $param)
	{
		$result = [];
		$jobids = explode('|', $param->getCallbackParameter());
		for ($i = 0; $i < count($jobids); $i++) {
			$ret = $this->getModule('api')->set(
				['jobs', (int) ($jobids[$i]), 'cancel']
			);
			if ($ret->error !== 0) {
				$result[] = $ret->output;
				break;
			}
			$result[] = implode(PHP_EOL, $ret->output);
		}
		$output = implode(PHP_EOL, $result);
		$this->BulkActions->setOutput($output);
	}

	/**
	 * Delete multiple jobs.
	 * Used for bulk actions.
	 *
	 * @param TCallback $sender callback object
	 * @param TCallbackEventPrameter $param event parameter
	 */
	public function deleteJobs($sender, $param)
	{
		$result = [];
		$jobids = explode('|', $param->getCallbackParameter());
		for ($i = 0; $i < count($jobids); $i++) {
			$ret = $this->getModule('api')->remove(
				['jobs', (int) ($jobids[$i])]
			);
			if ($ret->error !== 0) {
				$result[] = $ret->output;
				break;
			}
			$result[] = implode(PHP_EOL, $ret->output);
		}
		$output = implode(PHP_EOL, $result);
		$this->BulkActions->setOutput($output);
	}

	/**
	 * Delete job configuration resources - bulk action
	 * NOTE: Action available only for users wiht admin role assigned.
	 *
	 * @param TCallback $sender callback object
	 * @param TCallbackEventPrameter $param event parameter
	 */
	public function deleteJobResources($sender, $param)
	{
		if (!$this->User->isInRole(WebUserRoles::ADMIN)) {
			// non-admin user - end
			return;
		}
		$jobs = $param->getCallbackParameter();
		if (!is_array($jobs)) {
			// this is not list - end
			return;
		}
		$error = null;
		$err_job = '';
		$api = $this->getModule('api');
		$api_host = $this->User->getDefaultAPIHost();
		$session = $this->getApplication()->getSession();
		$director = $session->contains('dir') ? $session->itemAt('dir') : null;
		$current_director = $session->contains('director') ? $session->itemAt('director') : null;
		if ($director !== $current_director) {
			$director = null;
		}
		for ($i = 0; $i < count($jobs); $i++) {
			$params = [
				'config',
				'dir',
				'Job',
				$jobs[$i]
			];
			$result = $api->remove($params);
			if ($result->error != 0) {
				$error = $result;
				$err_job = $jobs[$i];
				break;
			}
			BaculaConfigAction::cleanupResource(
				$api_host,
				'dir',
				'Job',
				$jobs[$i],
				$director
			);
			$amsg = sprintf(
				'Remove Bacula config resource. Component: %s, Resource: %s, Name: %s',
				$this->getApplication()->getSession()->itemAt('dir'),
				'Job',
				$jobs[$i]
			);
			$this->getModule('audit')->audit(
				AuditLog::TYPE_INFO,
				AuditLog::CATEGORY_CONFIG,
				$amsg
			);
		}
		$cb = $this->getCallbackClient();
		$message = '';
		if (!$error) {
			$api->set(['console'], ['reload']);

			$this->loadJobList($sender, $param);

			$cb->callClientFunction(
				'oJobListDeleteJobResourceWindow.show',
				[false]
			);
		} elseif ($error->error == BaculaConfigError::ERROR_CONFIG_DEPENDENCY_ERROR) {
			$api->set(['console'], ['reload']);

			// Other resources depend on this job so it cannot be removed.
			$message = BaculaConfigDirectives::getDependenciesError(
				json_decode($error->output, true),
				'Job',
				$err_job
			);
		} else {
			$emsg = "Error while removing job '%s'. ErrorCode: %d, ErrorMessage: '%s'";
			$message = sprintf($emsg, $err_job, $error->error, $error->output);
		}
		if ($message) {
			$cb->callClientFunction(
				'oJobListDeleteJobResourceWindow.error',
				[$message]
			);
		}
	}


	/**
	 * Load verify job list.
	 *
	 * @param TCallback $sender callback object
	 * @param TCallbackEventPrameter $param event parameter
	 */
	public function loadVerifyJobList($sender, $param)
	{
		$api = $this->getModule('api');
		$result = $api->get(
			['jobs', 'resnames', '?type=V']
		);
		if ($result->error == 0) {
			$sess = $this->getApplication()->getSession();
			$director = $sess->contains('director') ? $sess->itemAt('director') : '';
			$verify_jobs = $result->output->{$director} ?? [];
			$this->VerifyJobList->DataSource = array_combine($verify_jobs, $verify_jobs);
			$this->VerifyJobList->dataBind();
			if (count($verify_jobs) == 0) {
				$cb = $this->getCallbackClient();
				$cb->show('job_history_list_no_verify_job');
				$cb->hide('job_history_list_verify_job_btn');
			}
		}
	}

	/**
	 * Verify backup jobids - bulk action.
	 *
	 * @param TCallback $sender callback object
	 * @param TCallbackEventPrameter $param event parameter
	 */
	public function verifyJobs($sender, $param)
	{
		// Job names and jobids to verify
		$jobids = $param->getCallbackParameter();
		$verify_job = $this->VerifyJobList->getSelectedValue();

		// Verify jobids
		$error = '';
		for ($i = 0; $i < count($jobids); $i++) {
			$jobid = (int) $jobids[$i]->jobid;
			$result = $this->verifyJob($verify_job, $jobid);
			if ($result->error != 0) {
				// stop on first error
				$error = $result->output;
				break;
			}
		}

		// Finish or report error
		$eid = 'job_history_list_verify_job_error';
		$cb = $this->getPage()->getCallbackClient();
		$cb->hide($eid);
		if (!$error) {
			$cb->callClientFunction('oVerifyJobWindow.show', [false]);
		} else {
			$emsg = 'Error while starting verify job. Message: %s.';
			$emsg = sprintf($emsg, $error);
			$emsg_html = Miscellaneous::html_value($emsg);
			$cb->update($eid, $emsg_html);
			$cb->show($eid);
		}
	}

	/**
	 * Verify backup job.
	 *
	 * @param string $verify_job verify job that will do verification
	 * @param int $jobid backup job identifier to verify
	 * @return object run verify job result
	 */
	private function verifyJob(string $verify_job, int $jobid): object
	{
		// Run verify job
		$result = JobAction::runJobByName(
			$verify_job,
			['jobid' => $jobid]
		);
		return $result;
	}

	public function postSaveRestoreTest($sender, $param)
	{
		// Refresh Restore Policy list
		$this->RestorePolicies->setRestorePolicyList($sender, $param);

		// Refresh Restore Destination list
		$this->RestoreDestinations->setRestoreDestinationList($sender, $param);

		// Refresh Verification Rules list
		$this->VerificationRules->setVerificationRuleList($sender, $param);

	}

	public function postRemoveRestoreTest($sender, $param)
	{
		// Refresh Restore Policy list
		$this->RestorePolicies->setRestorePolicyList($sender, $param);

		// Refresh Restore Destination list
		$this->RestoreDestinations->setRestoreDestinationList($sender, $param);

		// Refresh Verification Rules list
		$this->VerificationRules->setVerificationRuleList($sender, $param);

	}

	public function postSaveRestorePolicy($sender, $param)
	{
		// Refresh Restore Test list
		$this->RestoreTests->setRestoreTestList($sender, $param);

		// Refresh Restore Policy list in Restore Tests
		$this->RestoreTests->setRestorePolicyList();
	}

	public function postRemoveRestorePolicy($sender, $param)
	{
		// Refresh Restore Test list
		$this->RestoreTests->setRestoreTestList($sender, $param);

		// Refresh Restore Policy list in Restore Tests
		$this->RestoreTests->setRestorePolicyList();
	}

	public function postSaveRestoreDestination($sender, $param)
	{
		// Refresh Restore Test list
		$this->RestoreTests->setRestoreTestList($sender, $param);

		// Refresh Restore Destination list in Restore Tests
		$this->RestoreTests->setRestoreDestinationList();
	}

	public function postRemoveRestoreDestination($sender, $param)
	{
		// Refresh Restore Test list
		$this->RestoreTests->setRestoreTestList($sender, $param);

		// Refresh Restore Destination list in Restore Tests
		$this->RestoreTests->setRestoreDestinationList();
	}

	public function postSaveVerificationRules($sender, $param)
	{
		// Refresh Restore Test list
		$this->RestoreTests->setRestoreTestList($sender, $param);

		// Refresh Verification Rules list in Restore Tests
		$this->RestoreTests->setVerificationRuleList();
	}

	public function postRemoveVerificationRules($sender, $param)
	{
		// Refresh Restore Test list
		$this->RestoreTests->setRestoreTestList($sender, $param);

		// Refresh Verification Rules list in Restore Tests
		$this->RestoreTests->setVerificationRuleList();
	}

	public function getNavData()
	{
		$page_url = $this->Service->constructUrl('JobList');
		$users = $this->getModule('users');
		return [
			[
				'page' => 'Dashboard'
			],
			[
				'page' => 'JobList',
				'label' => 'Jobs',
				'icon' => 'fa-solid fa-tasks fa-fw',
				'actions' => [
					[
						'address' => $page_url . '#job_history',
						'label' => 'Job history',
						'icon' => 'fa-solid fa-table-columns fa-fw'
					],
					[
						'address' => $page_url . '#job_details',
						'label' => 'Jobs',
						'icon' => 'fa-solid fa-table-columns fa-fw'
					],
					[
						'address' => $page_url . '#job_reports',
						'label' => 'Reports',
						'icon' => 'fa-solid fa-table-columns fa-fw'
					],
					[
						'address' => $page_url . '#restore_verification',
						'label' => 'Restore verification',
						'icon' => 'fa-solid fa-table-columns fa-fw',
						'visible' => $this->User->isInRole(WebUserRoles::ADMIN)
					],
					[
						'address' => $page_url . '#btn_add_job',
						'label' => 'Add job',
						'icon' => 'fa-solid fa-plus fa-fw',
						'visible' => $this->isDirConfigVisible() && $users->isPageAllowed($this->User, 'NewResource')
					],
					[
						'address' => $page_url . '#btn_new_backup_job',
						'label' => 'New backup job',
						'icon' => 'fa-solid fa-magic fa-fw',
						'visible' => $this->isDirConfigVisible() && $users->isPageAllowed($this->User, 'NewBackupJobWizard')
					],
					[
						'address' => $page_url . '#btn_new_copy_job',
						'label' => 'New copy job',
						'icon' => 'fa-solid fa-magic fa-fw',
						'visible' => $this->isDirConfigVisible() && $users->isPageAllowed($this->User, 'NewCopyJobWizard')
					],
					[
						'address' => $page_url . '#btn_new_migrate_job',
						'label' => 'New migrate job',
						'icon' => 'fa-solid fa-magic fa-fw',
						'visible' => $this->isDirConfigVisible() && $users->isPageAllowed($this->User, 'NewMigrateJobWizard')
					],
					[
						'address' => $page_url . '#btn_new_verify_job',
						'label' => 'New verify job',
						'icon' => 'fa-solid fa-magic fa-fw',
						'visible' => $this->isDirConfigVisible() && $users->isPageAllowed($this->User, 'NewVerifyJobWizard')
					],
					[
						'address' => $page_url . '#btn_new_virtual_full_job',
						'label' => 'New virtual full job',
						'icon' => 'fa-solid fa-magic fa-fw',
						'visible' => $this->isDirConfigVisible() && $users->isPageAllowed($this->User, 'NewVirtualFullJobWizard')
					],
					[
						'address' => $page_url . '#btn_run_job',
						'label' => 'Run job',
						'icon' => 'fa-solid fa-cogs fa-fw'
					]
				]
			]
		];
	}

	public function isDirConfigVisible(): bool
	{
		return ($this->getApplication()->getSession()->itemAt('dir') ? true : false);
	}
}
