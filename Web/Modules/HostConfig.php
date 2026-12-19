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

namespace Bacularis\Web\Modules;

use Bacularis\Common\Modules\ConfigFileModule;
use Bacularis\Common\Modules\Logging;

/**
 * Manage hosts configuration.
 * Module is responsible for get/set hosts config data.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Module
 */
class HostConfig extends ConfigFileModule
{
	/**
	 * Host config file path
	 */
	public const CONFIG_FILE_PATH = 'Bacularis.Web.Config.hosts';

	/**
	 * Host config file format
	 */
	public const CONFIG_FILE_FORMAT = 'ini';

	/**
	 * Allowed characters pattern for the API host name.
	 */
	public const HOST_NAME_PATTERN = '[a-zA-Z0-9:.\-_ ]+';

	/**
	 * Main host that provides Catalog
	 */
	public const MAIN_CATALOG_HOST = 'Main';

	/**
	 * Stores API hosts configuration for the current request.
	 */
	private $config;

	/**
	 * These host options are obligatory for each host config.
	 */
	private $host_required_options = [
		'protocol',
		'address',
		'port',
		'auth_type',
		'login',
		'password',
		'client_id',
		'client_secret',
		'redirect_uri',
		'scope'
	];

	/**
	 * Validate and read optional TLS settings for an API host.
	 *
	 * @param array $host_config API host configuration
	 * @throws \InvalidArgumentException if the TLS settings are invalid
	 * @return array TLS settings with verify and ca_file keys
	 */
	public static function getTLSSettings(array $host_config): array
	{
		$verify = key_exists('tls_verify', $host_config) ? $host_config['tls_verify'] : '0';
		if (!in_array($verify, ['0', '1', 0, 1], true)) {
			throw new \InvalidArgumentException('Invalid TLS verification setting.');
		}
		$ca_file = key_exists('tls_ca_file', $host_config) ? $host_config['tls_ca_file'] : '';
		if (!is_string($ca_file) || preg_match('/[\x00-\x1F\x7F"]/', $ca_file)) {
			throw new \InvalidArgumentException('Invalid CA certificate file path.');
		}
		if ($ca_file !== '' && $ca_file[0] !== '/') {
			throw new \InvalidArgumentException('The CA certificate file must have an absolute local path.');
		}
		$enabled = ($verify === '1' || $verify === 1);
		if ($enabled && ($host_config['protocol'] ?? '') === 'https' &&
			$ca_file !== '' && (!is_file($ca_file) || !is_readable($ca_file))) {
			throw new \InvalidArgumentException('The CA certificate file is not readable.');
		}
		return [
			'verify' => $enabled && ($host_config['protocol'] ?? '') === 'https',
			'ca_file' => $ca_file
		];
	}

	/**
	 * Get (read) host config.
	 *
	 * @param ?string $host host config name
	 * @return array config
	 */
	public function getConfig(?string $host = null)
	{
		$hosts_config = [];
		if (is_null($this->config)) {
			$this->config = $this->readConfig(self::CONFIG_FILE_PATH, self::CONFIG_FILE_FORMAT);
		}
		$config = [];
		if (is_null($host)) {
			// all hosts
			$config = $this->config;
		} elseif (key_exists($host, $this->config)) {
			// single host
			$config = [$host => $this->config[$host]];
		} else {
			return [];
		}
		// Hosts config validation per single host
		foreach ($config as $host => $host_config) {
			if ($this->isHostConfigValid([$host => $host_config]) === false) {
				/**
				 * If host config for one host is invalid, don't add this host config
				 * but continue checking next host config sections.
				 * It is because during adding new host manually, sys admin can do a typo
				 * in new host config section. I don't want that this typo causes no access
				 * to rest hosts by web interface. Validation errors are logged.
				 */
				continue;
			}
			$hosts_config[$host] = $host_config;
		}
		return $hosts_config;
	}

	/**
	 * Set (save) hosts config.
	 *
	 * @access public
	 * @param array $config config
	 * @return bool true if config saved successfully, otherwise false
	 */
	public function setConfig(array $config)
	{
		$result = false;
		if ($this->isHostConfigValid($config) === true) {
			$result = $this->writeConfig($config, self::CONFIG_FILE_PATH, self::CONFIG_FILE_FORMAT);
			$this->config = null;
		}
		return $result;
	}

	/**
	 * Get single host config.
	 *
	 * @access public
	 * @param $host host name
	 * @return array host config
	 */
	public function getHostConfig($host)
	{
		$host_config = [];
		$config = $this->getConfig($host);
		if (key_exists($host, $config)) {
			$host_config = $config[$host];
		}
		return $host_config;
	}

	/**
	 * Set single host config.
	 *
	 * @access public
	 * @param string $host host name
	 * @param array $host_config
	 * @return bool true if host config saved successfully, otherwise false
	 */
	public function setHostConfig($host, array $host_config)
	{
		$this->config = null;
		$config = $this->getConfig();
		$config[$host] = $host_config;
		$result = $this->setConfig($config);
		return $result;
	}

	/**
	 * Check if host config exists.
	 *
	 * @param string $host host name
	 * @return bool true on success, false otherwise
	 */
	public function hostConfigExists($host): bool
	{
		$config = $this->getConfig($host);
		return (key_exists($host, $config));
	}

	/**
	 * Update single host config.
	 *
	 * @access public
	 * @param string $host host name
	 * @param array $opts config options to update
	 * @return bool true if host config saved successfully, otherwise false
	 */
	public function updateHostConfig(string $host, array $opts)
	{
		$result = false;
		$this->config = null;
		$config = $this->getConfig();
		if (key_exists($host, $config)) {
			$config[$host] = array_merge($config[$host], $opts);
			$result = $this->setConfig($config);
		}
		return $result;
	}

	/**
	 * Validate hosts config.
	 *
	 * @access private
	 * @param array $config hosts config
	 * @return bool true if config valid, otherwise false
	 */
	private function isHostConfigValid(array $config)
	{
		$valid = true;
		$invalid = [
			'host' => null,
			'value' => null,
			'type' => null
		];

		foreach ($config as $host => $host_config) {
			$host = (string) $host;
			$valid_host = preg_match('/^' . self::HOST_NAME_PATTERN . '$/D', $host) === 1;
			if (!$valid_host) {
				$invalid = [
					'host' => $host,
					'value' => $host,
					'type' => 'host'
				];
				$valid = false;
				break;
			}
			for ($i = 0; $i < count($this->host_required_options); $i++) {
				if (!key_exists($this->host_required_options[$i], $host_config)) {
					$invalid = [
						'host' => $host,
						'value' => $this->host_required_options[$i],
						'type' => 'option'
					];
					$valid = false;
					break;
				}
			}
			if (!$valid) {
				break;
			}
		}
		if ($valid != true) {
			$emsg = '';
			$path = $this->getConfigRealPath(self::CONFIG_FILE_PATH);
			if ($invalid['type'] === 'option') {
				$emsg = "ERROR [$path] Required {$invalid['type']} '{$invalid['value']}' not found for host '{$invalid['host']}'.";
			} elseif ($invalid['type'] === 'host') {
				$emsg = "ERROR [$path] Invalid host name '{$invalid['host']}'.";
			} else {
				// it shouldn't happen
				$emsg = "ERROR [$path] Internal error";
			}
			Logging::log(
				Logging::CATEGORY_APPLICATION,
				$emsg
			);
		}
		return $valid;
	}
}
