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
use Bacularis\Common\Modules\RestoreVerificationMetadata;

/**
 * Read catalog results of Restore Verification for one source backup.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Module
 */
class RestoreVerificationHistory extends WebModule
{
	/**
	 * Read visible Restore and Verify jobs with an exact source JobId token.
	 *
	 * @param string $api_host current API host
	 * @param int $source_jobid selected backup JobId
	 * @return array normalized latest result with load_error flag
	 */
	public function getLatestResult(string $api_host, int $source_jobid): array
	{
		if ($source_jobid <= 0) {
			return self::emptyResult($source_jobid, 'unknown');
		}
		$query = [
			'type' => 'RV',
			'comment_contains' => "JobId: $source_jobid ",
			'view' => 'basic'
		];
		$qp = '?' . http_build_query($query);
		$api = $this->getModule('api');
		try {
			$result = $api->get(['jobs', $qp], $api_host, false);
		} catch (\Exception $e) {
			return self::emptyResult($source_jobid, 'unknown', true);
		}
		if (!is_object($result) || !property_exists($result, 'error') || $result->error != 0 ||
			!property_exists($result, 'output') || !is_array($result->output)) {
			return self::emptyResult($source_jobid, 'unknown', true);
		}
		return self::selectLatestResult($source_jobid, $result->output);
	}

	/**
	 * Read and interpret visible Restore Verification jobs in one catalog request.
	 *
	 * @param string $api_host current API host
	 * @return array results keyed by source JobId and a load_error flag
	 */
	public function getLatestResults(string $api_host): array
	{
		$query = [
			'type' => 'RV',
			'comment_contains' => 'JobId: ',
			'limit' => 0,
			'view' => 'basic'
		];
		$qp = '?' . http_build_query($query);
		$api = $this->getModule('api');
		try {
			$response = $api->get(['jobs', $qp], $api_host, false);
		} catch (\Exception $e) {
			return ['results' => [], 'load_error' => true];
		}
		if (!is_object($response) || ($response->error ?? null) !== 0 ||
			!is_array($response->output ?? null)) {
			return ['results' => [], 'load_error' => true];
		}
		foreach ($response->output as $job) {
			if (!is_object($job) || !in_array($job->type ?? null, ['R', 'V'], true) ||
				!is_string($job->comment ?? null)) {
				return ['results' => [], 'load_error' => true];
			}
		}
		$groups = self::groupJobs($response->output);
		$results = [];
		foreach ($groups as $source_jobid => $entries) {
			$results[$source_jobid] = self::selectLatestParsedResult($source_jobid, $entries);
		}
		return ['results' => $results, 'load_error' => false];
	}

	/**
	 * Interpret a correctly fetched, ACL-filtered set of catalog jobs.
	 *
	 * @param int $source_jobid selected backup JobId
	 * @param array $jobs catalog rows from /jobs
	 * @return array normalized latest result
	 */
	public static function selectLatestResult(int $source_jobid, array $jobs): array
	{
		if ($source_jobid <= 0) {
			return self::emptyResult($source_jobid, 'unknown');
		}
		foreach ($jobs as $job) {
			if (!is_object($job) || !in_array($job->type ?? null, ['R', 'V'], true)) {
				return self::emptyResult($source_jobid, 'unknown');
			}
		}
		$groups = self::groupJobs($jobs);
		return self::selectLatestParsedResult($source_jobid, $groups[$source_jobid] ?? []);
	}

	/**
	 * Parse each Comment once and group possible results by exact source JobId.
	 *
	 * @param array $jobs ACL-filtered catalog rows
	 * @return array grouped rows and metadata
	 */
	private static function groupJobs(array $jobs): array
	{
		$groups = [];
		$misc = new Miscellaneous();
		foreach ($jobs as $job) {
			if (!is_object($job)) {
				continue;
			}
			$comment = $job->comment ?? null;
			$metadata = RestoreVerificationMetadata::parse($comment);
			if ($metadata !== null) {
				$id = $metadata['source_jobid'];
				$groups[$id][] = ['job' => $job, 'metadata' => $metadata];
				continue;
			}
			if (!is_string($comment) || !in_array($job->type ?? null, ['R', 'V'], true)) {
				continue;
			}
			$prefix = ltrim($comment);
			if (strpos($prefix, 'Test Job: ') !== 0 && preg_match('/^RV[0-9]+ /', $prefix) !== 1) {
				continue;
			}
			// A malformed Comment can only make its explicitly named source uncertain.
			preg_match_all('/(?:^|\s)JobId: ([1-9][0-9]*) /', $comment, $matches);
			foreach ($matches[1] as $digits) {
				$id = $misc->parseNonNegativeInteger($digits);
				if ($id !== null) {
					$groups[$id][] = ['job' => $job, 'metadata' => null];
				}
			}
		}
		return $groups;
	}

	/**
	 * Select one source's latest terminal result from already parsed rows.
	 *
	 * @param int $source_jobid source backup JobId
	 * @param array $entries parsed catalog rows
	 * @return array normalized latest result
	 */
	private static function selectLatestParsedResult(int $source_jobid, array $entries): array
	{
		$result = self::emptyResult($source_jobid, 'no_tests_found');
		$misc = new Miscellaneous();
		$running_states = $misc->getRunningJobStates();
		$error_states = $misc->getJobStatesByType('error');
		$cancel_states = $misc->getJobStatesByType('cancel');
		$latest = null;
		$running = false;
		foreach ($entries as $entry) {
			$job = $entry['job'];
			$metadata = $entry['metadata'];
			if (!is_object($job) || !isset($job->type) || !in_array($job->type, ['R', 'V'], true)) {
				return self::emptyResult($source_jobid, 'unknown');
			}
			if ($metadata !== null && $metadata['source_jobid'] !== $source_jobid) {
				continue;
			}
			if (in_array($job->jobstatus ?? null, $running_states, true)) {
				$running = true;
				continue;
			}
			$jobid = $misc->parseNonNegativeInteger($job->jobid ?? null);
			if ($jobid === null || $jobid === 0) {
				return self::emptyResult($source_jobid, 'unknown');
			}
			if ($latest === null || $jobid > $latest['jobid']) {
				$latest = ['job' => $job, 'metadata' => $metadata, 'jobid' => $jobid];
			}
		}
		if ($latest === null) {
			return $running ? self::emptyResult($source_jobid, 'unknown') : $result;
		}
		$job = $latest['job'];
		$metadata = $latest['metadata'];
		if ($metadata === null) {
			return self::emptyResult($source_jobid, 'unknown');
		}
		$method = $metadata['method'];
		if ($metadata['version'] === 0 && $job->type === 'V') {
			$method = RestoreVerificationMetadata::METHOD_VERIFY;
		}
		$status = 'unknown';
		$is_final = ($method === RestoreVerificationMetadata::METHOD_RULES && $job->type === 'R') ||
			($method === RestoreVerificationMetadata::METHOD_VERIFY && $job->type === 'V');
		// A failed helper restore prevents the native Verify step.
		$is_helper = $method === RestoreVerificationMetadata::METHOD_VERIFY && $job->type === 'R';
		$jobstatus = $job->jobstatus ?? null;
		$joberrors = $misc->parseNonNegativeInteger($job->joberrors ?? null);
		$is_failure = is_string($jobstatus) &&
			(key_exists($jobstatus, $error_states) || key_exists($jobstatus, $cancel_states) ||
				($is_final && $job->type === 'V' && $jobstatus === 'D'));
		if ($is_final && $jobstatus === 'T' && $joberrors !== null) {
			$status = $joberrors > 0 ? 'completed_with_warnings' : 'passed';
		} elseif (($is_final || $is_helper) && $is_failure) {
			$status = 'failed';
		}
		$has_result = $is_final || ($is_helper && $is_failure);
		$stage = $has_result ? ($job->type === 'V' ? 'verify' : 'restore') : null;
		$endtime = $job->endtime ?? null;
		$endtime = is_string($endtime) && $endtime !== '0000-00-00 00:00:00' &&
			$misc->isValidBDateAndTime($endtime) ? $endtime : null;
		return [
			'source_jobid' => $source_jobid,
			'source_job_name' => $metadata['source_job_name'],
			'status' => $status,
			'test_name' => $metadata['test_name'],
			'method' => $method,
			'scope' => $metadata['scope'],
			'result_jobid' => $has_result ? $latest['jobid'] : null,
			'result_stage' => $stage,
			'jobstatus' => $has_result ? $jobstatus : null,
			'joberrors' => $has_result ? $joberrors : null,
			'endtime' => $has_result ? $endtime : null,
			'load_error' => false
		];
	}

	/**
	 * Prepare a result with no trustworthy terminal execution.
	 *
	 * @param int $source_jobid selected backup JobId
	 * @param string $status result status
	 * @param bool $load_error true if reading catalog history failed
	 * @return array normalized result
	 */
	private static function emptyResult(int $source_jobid, string $status, bool $load_error = false): array
	{
		return [
			'source_jobid' => $source_jobid,
			'source_job_name' => null,
			'status' => $status,
			'test_name' => null,
			'method' => null,
			'scope' => null,
			'result_jobid' => null,
			'result_stage' => null,
			'jobstatus' => null,
			'joberrors' => null,
			'endtime' => null,
			'load_error' => $load_error
		];
	}
}
