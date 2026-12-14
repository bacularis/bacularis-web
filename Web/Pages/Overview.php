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

use Bacularis\Web\Modules\BaculumWebPage;

/**
 * Overview page.
 *
 * @author Marcin Haba <marcin.haba@bacula.pl>
 * @category Page
 */
class Overview extends BaculumWebPage
{
	/**
	 * Get breadcrumb navigation data.
	 *
	 * @return array breadcrumb navigation data
	 */
	public function getNavData(): array
	{
		$page_url = $this->Service->constructUrl('Overview');
		return [
			[
				'page' => 'Dashboard'
			],
			[
				'page' => 'Overview',
				'label' => 'Overview',
				'icon' => 'fa-solid fa-chart-simple fa-fw',
				'actions' => [
					[
						'address' => $page_url . '#protection_overview',
						'label' => 'Protection overview',
						'icon' => 'fa-solid fa-table-columns fa-fw'
					]
				]
			]
		];
	}
}
