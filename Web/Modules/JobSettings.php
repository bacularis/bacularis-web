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

use Bacularis\Common\Modules\ConfigFileModule;
use Bacularis\Common\Modules\Miscellaneous;
use InvalidArgumentException;
use Prado\Prado;
use RuntimeException;

/**
 * Manage additional settings of configured Bacula jobs.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Config
 */
class JobSettings extends ConfigFileModule
{
	/** Job Settings config path in the Web configuration directory. */
	public const CONFIG_FILE_PATH = 'Bacularis.Web.Config.job_settings';

	/** Job Settings config format. */
	public const CONFIG_FILE_FORMAT = 'ini';

	/** Section containing values inherited by all jobs. */
	public const GLOBAL_SECTION = 'GLOBAL SETTINGS';

	/** Names of supported job settings. */
	public const SETTING_OPTIONS = [
		'freshness_max_age' => 'freshness_max_age',
		'freshness_warning' => 'freshness_warning',
		'freshness_notice' => 'freshness_notice'
	];

	/** Prefix distinguishing job sections from global and other sections. */
	private const JOB_PREFIX = 'JOB:';

	/** Default values for supported job settings. */
	private const DEFAULT_SETTINGS = [
		self::SETTING_OPTIONS['freshness_max_age'] => 0,
		self::SETTING_OPTIONS['freshness_warning'] => 0,
		self::SETTING_OPTIONS['freshness_notice'] => 0
	];

	/** @var null|array Job Settings configuration for this request. */
	private $config;

	/**
	 * Get Job Settings configuration.
	 *
	 * @return array configuration sections
	 */
	private function getConfig(): array
	{
		if (is_null($this->config)) {
			$exists = $this->isConfig(self::CONFIG_FILE_PATH);
			$config = $this->readConfig(self::CONFIG_FILE_PATH, self::CONFIG_FILE_FORMAT);
			if ($exists && (!isset($config[self::GLOBAL_SECTION]) || !is_array($config[self::GLOBAL_SECTION]))) {
				throw new RuntimeException('Cannot read Job Settings configuration.');
			}
			$this->config = $exists ? $config : [self::GLOBAL_SECTION => []];
		}
		return $this->config;
	}

	/**
	 * Save Job Settings configuration and invalidate its cached copy.
	 *
	 * @param array $config configuration sections
	 * @return bool true if saved successfully, otherwise false
	 */
	private function setConfig(array $config): bool
	{
		$result = $this->writeConfig($config, self::CONFIG_FILE_PATH, self::CONFIG_FILE_FORMAT);
		if ($result === true) {
			$this->config = null;
		}
		return $result;
	}

	/**
	 * Get global job settings with defaults for missing properties.
	 *
	 * @return array effective global settings
	 */
	public function getGlobalSettings(): array
	{
		$config = $this->getConfig();
		$stored = $this->extractSettings($config[self::GLOBAL_SECTION]);
		$global = array_replace(self::DEFAULT_SETTINGS, $stored);
		$this->validateThresholds($global);
		return $global;
	}

	/**
	 * Save selected global job settings.
	 *
	 * @param array $settings selected job settings
	 * @return bool true if saved successfully, otherwise false
	 */
	public function setGlobalSettings(array $settings): bool
	{
		$config = $this->prepareGlobalConfig($settings);
		return $this->setConfig($config);
	}

	/**
	 * Validate proposed global settings and their effect on individual jobs.
	 *
	 * @param array $settings proposed job settings
	 */
	public function validateGlobalSettings(array $settings): void
	{
		$this->prepareGlobalConfig($settings);
	}

	/**
	 * Prepare and validate the proposed global configuration.
	 *
	 * @param array $settings proposed job settings
	 * @return array complete configuration ready for saving
	 */
	private function prepareGlobalConfig(array $settings): array
	{
		$config = $this->getConfig();
		$settings = $this->normalizeSettings($settings);
		$stored = $this->extractSettings($config[self::GLOBAL_SECTION]);
		$global = array_replace(self::DEFAULT_SETTINGS, $stored, $settings);
		$config[self::GLOBAL_SECTION] = array_replace($config[self::GLOBAL_SECTION], $global);
		$this->validateConfig($config);
		return $config;
	}

	/**
	 * Get individual settings of a configured job.
	 * The caller supplies and verifies the resource context.
	 *
	 * @param string $api_host API host name
	 * @param string $director Director name
	 * @param string $job_name configured Job name
	 * @return array individual job settings
	 */
	public function getJobSettings(string $api_host, string $director, string $job_name): array
	{
		$section = $this->getJobSection($api_host, $director, $job_name);
		$config = $this->getConfig();
		$stored = $config[$section] ?? [];
		if (!is_array($stored)) {
			throw new RuntimeException('Invalid individual Job Settings.');
		}
		$job = $this->extractSettings($stored);
		$global = $this->getGlobalSettings();
		$effective = array_replace($global, $job);
		$this->validateThresholds($effective);
		return $job;
	}

	/**
	 * Get global settings combined with individual job settings.
	 *
	 * @param string $api_host API host name
	 * @param string $director Director name
	 * @param string $job_name configured Job name
	 * @return array effective job settings
	 */
	public function getEffectiveJobSettings(string $api_host, string $director, string $job_name): array
	{
		$global = $this->getGlobalSettings();
		$job = $this->getJobSettings($api_host, $director, $job_name);
		return array_replace($global, $job);
	}

	/**
	 * Save supplied individual job settings, including values equal to global settings.
	 *
	 * @param string $api_host API host name
	 * @param string $director Director name
	 * @param string $job_name configured Job name
	 * @param array $settings selected job settings
	 * @return bool true if saved successfully, otherwise false
	 */
	public function setJobSettings(string $api_host, string $director, string $job_name, array $settings): bool
	{
		$section = $this->getJobSection($api_host, $director, $job_name);
		$config = $this->getConfig();
		$global = $this->getGlobalSettings();
		$existing = $config[$section] ?? [];
		if (!is_array($existing)) {
			throw new RuntimeException('Invalid individual Job Settings.');
		}
		$overrides = $this->extractSettings($existing);
		$settings = $this->normalizeSettings($settings);
		$effective = array_replace($global, $overrides, $settings);
		$this->validateThresholds($effective);

		if (!$settings) {
			return true;
		}
		$config[$section] = array_replace($existing, $settings);
		return $this->setConfig($config);
	}

	/**
	 * Remove individual job settings.
	 *
	 * @param string $api_host API host name
	 * @param string $director Director name
	 * @param string $job_name configured Job name
	 * @return bool true on success, otherwise false
	 */
	public function removeJobSettings(string $api_host, string $director, string $job_name): bool
	{
		$section = $this->getJobSection($api_host, $director, $job_name);
		$config = $this->getConfig();
		if (!key_exists($section, $config)) {
			return true;
		}
		unset($config[$section]);
		return $this->setConfig($config);
	}

	/**
	 * Build an unambiguous section key from the job resource context.
	 *
	 * @param string $api_host API host name
	 * @param string $director Director name
	 * @param string $job_name configured Job name
	 * @return string encoded section name
	 */
	private function getJobSection(string $api_host, string $director, string $job_name): string
	{
		$this->validateName($api_host);
		$this->validateName($director);
		$this->validateName($job_name);
		return self::JOB_PREFIX . rawurlencode($api_host) . ':' .
			rawurlencode($director) . ':' . rawurlencode($job_name);
	}

	/**
	 * Reject empty resource names and control characters.
	 *
	 * @param string $name resource name
	 */
	private function validateName(string $name): void
	{
		if (trim($name) === '' || preg_match('/[\x00-\x1F\x7F]/', $name)) {
			throw new InvalidArgumentException('Invalid Job Settings resource name.');
		}
	}

	/**
	 * Extract and normalize supported job settings.
	 *
	 * @param array $settings job settings
	 * @return array normalized job settings
	 */
	private function extractSettings(array $settings): array
	{
		$result = [];
		foreach (self::DEFAULT_SETTINGS as $key => $default) {
			if (!key_exists($key, $settings)) {
				continue;
			}
			if (!is_int($default)) {
				throw new RuntimeException('Unsupported Job Settings value type.');
			}
			$result[$key] = $this->normalizeInteger($settings[$key]);
		}
		return $result;
	}

	/**
	 * Normalize submitted settings and reject unknown properties.
	 *
	 * @param array $settings submitted job settings
	 * @return array normalized job settings
	 */
	private function normalizeSettings(array $settings): array
	{
		foreach ($settings as $key => $value) {
			if (!key_exists($key, self::DEFAULT_SETTINGS)) {
				throw new InvalidArgumentException("Unknown Job Settings property: $key");
			}
		}
		return $this->extractSettings($settings);
	}

	/**
	 * Normalize a nonnegative integer without coercion or overflow.
	 * INI values are represented as strings.
	 *
	 * @param mixed $value setting value
	 * @return int normalized value
	 */
	private function normalizeInteger($value): int
	{
		$misc = $this->getModule('misc');
		$number = $misc->parseNonNegativeInteger($value);
		if ($number !== null) {
			return $number;
		}
		throw new InvalidArgumentException('Job Settings values must be nonnegative integers.');
	}

	/**
	 * Validate freshness threshold order in effective settings.
	 *
	 * @param array $settings complete effective job settings
	 */
	private function validateThresholds(array $settings): void
	{
		$max_age = $settings[self::SETTING_OPTIONS['freshness_max_age']];
		$warning = $settings[self::SETTING_OPTIONS['freshness_warning']];
		$notice = $settings[self::SETTING_OPTIONS['freshness_notice']];
		if (($max_age === 0 && ($notice !== 0 || $warning !== 0)) ||
			($notice > 0 && $notice >= $max_age) ||
			($warning > 0 && $warning >= $max_age) ||
			($notice > 0 && $warning > 0 && $notice >= $warning)) {
			$message = 'Invalid freshness threshold order. ' .
				'Maximum age must be greater than each enabled threshold. ' .
				'When both thresholds are enabled, Warning threshold must be greater than Notice threshold. ' .
				'A value of zero disables an optional threshold. ' .
				'If Maximum age is zero, both thresholds must also be zero.';
			throw new InvalidArgumentException($message);
		}
	}

	/**
	 * Validate effects of global settings on all individual job overrides.
	 *
	 * @param array $config complete Job Settings configuration
	 */
	private function validateConfig(array $config): void
	{
		$stored = $this->extractSettings($config[self::GLOBAL_SECTION]);
		$global = array_replace(self::DEFAULT_SETTINGS, $stored);
		$this->validateThresholds($global);
		foreach ($config as $section => $values) {
			if (strpos($section, self::JOB_PREFIX) !== 0) {
				continue;
			}
			if (!is_array($values)) {
				throw new RuntimeException('Invalid individual Job Settings.');
			}
			$job = $this->extractSettings($values);
			$effective = array_replace($global, $job);
			try {
				$this->validateThresholds($effective);
			} catch (InvalidArgumentException $e) {
				$parts = explode(':', substr($section, strlen(self::JOB_PREFIX)), 3);
				if (count($parts) === 3) {
					$format = Prado::localize('Global Job Settings conflict with job "%s" on API host "%s" and Director "%s".');
					$message = sprintf($format, rawurldecode($parts[2]), rawurldecode($parts[0]), rawurldecode($parts[1]));
				} else {
					$message = Prado::localize('Global Job Settings conflict with individual settings.');
				}
				throw new InvalidArgumentException($message, 0, $e);
			}
		}
	}
}
