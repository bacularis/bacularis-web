<div id="<%=$this->ClientID%>"
	class="w3-card w3-border w3-display-container <%=$this->getCompact() ? 'w3-padding-small' : 'w3-padding'%>"
	data-portlet-loader-id="<%=$this->ClientID%>_loader"
	data-portlet-loader-func="show_recovery_points_loader_<%=$this->ClientID%>"
	data-portlet-error-id="<%=$this->ClientID%>_error"
	data-portlet-error-func="show_recovery_points_error_<%=$this->ClientID%>"
>
	<i id="<%=$this->ClientID%>_loader" class="fa-solid fa-sync fa-spin w3-large w3-text-green w3-display-topright w3-margin" style="display: none" aria-hidden="true"></i>
	<div style="padding-right: 40px">
		<com:TConditional Condition="$this->getShowHeader()">
			<prop:TrueTemplate>
				<h3>
					<%[ Recovery points ]%>
					<a href="javascript:void(0);" class="w3-text-green w3-small" style="padding: 0 4px"
						title="<%[ Based on successful backup records visible in the Bacula catalog for enabled backup jobs and clients. Point count and history span describe visible catalog history, not guaranteed retention or recoverability. Backup chains can be inspected on demand. ]%>"
						aria-label="<%[ Based on successful backup records visible in the Bacula catalog for enabled backup jobs and clients. Point count and history span describe visible catalog history, not guaranteed retention or recoverability. Backup chains can be inspected on demand. ]%>"
						onclick="show_info(this.title);">
						<i class="fas fa-info-circle" aria-hidden="true"></i>
					</a>
				</h3>
			</prop:TrueTemplate>
		</com:TConditional>
		<p class="w3-small"><%[ Backup jobs by number of catalog points ]%></p>
	</div>
	<p id="<%=$this->ClientID%>_error" class="w3-text-red" style="display: none" role="alert"></p>
	<div id="<%=$this->ClientID%>_content" style="display: none">
		<div class="w3-row">
			<div id="<%=$this->ClientID%>_chart_area" class="w3-half w3-center">
				<div id="<%=$this->ClientID%>_chart" style="height: 190px"></div>
				<div class="w3-large"><strong id="<%=$this->ClientID%>_points"></strong></div>
				<div class="w3-small"><%[ Catalog backup points ]%></div>
				<div id="<%=$this->ClientID%>_scope" class="w3-small"></div>
			</div>
			<div class="w3-half <%=$this->getCompact() ? 'w3-padding-small' : 'w3-padding'%>">
				<div id="<%=$this->ClientID%>_legend" style="width: fit-content; max-width: 100%"></div>
			</div>
		</div>
		<p id="<%=$this->ClientID%>_no_jobs" class="w3-center" style="display: none"><%[ No eligible backup jobs found. ]%></p>
		<div class="w3-row w3-border-top w3-center <%=$this->getCompact() ? 'w3-padding-small' : 'w3-padding'%>">
			<div class="w3-third">
				<strong id="<%=$this->ClientID%>_total"></strong>
				<div class="w3-small"><%[ Total eligible backup jobs ]%></div>
			</div>
			<div class="w3-third">
				<strong id="<%=$this->ClientID%>_with_points"></strong>
				<div class="w3-small"><%[ Jobs with backup points ]%></div>
			</div>
			<div class="w3-third">
				<strong id="<%=$this->ClientID%>_with_full"></strong>
				<div class="w3-small"><%[ Jobs with Full backups ]%></div>
			</div>
		</div>
		<p id="<%=$this->ClientID%>_unconfirmed" class="w3-small w3-text-grey" style="display: none"></p>
		<p id="<%=$this->ClientID%>_history_notice" class="w3-small w3-text-grey" style="display: none"></p>
		<com:TConditional Condition="$this->getShowDetails()">
			<prop:TrueTemplate>
				<div class="w3-border-top w3-center" style="padding-top: <%=$this->getCompact() ? '4px' : '8px'%>">
					<button id="<%=$this->ClientID%>_details_link" type="button" class="w3-button w3-green" onclick="oRecoveryPointsBox_<%=$this->ClientID%>.open_details('');"><%[ View recovery point details ]%></button>
				</div>
			</prop:TrueTemplate>
		</com:TConditional>
	</div>
	<com:TConditional Condition="$this->getShowDetails()">
		<prop:TrueTemplate>
			<div id="<%=$this->ClientID%>_modal" class="w3-modal">
				<div class="w3-modal-content w3-animate-top w3-card-4" style="width: 94%; max-width: 1400px">
					<header class="w3-container w3-green">
						<span class="w3-button w3-display-topright" role="button" tabindex="0"
							onclick="oRecoveryPointsBox_<%=$this->ClientID%>.close_details();"
							onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); oRecoveryPointsBox_<%=$this->ClientID%>.close_details(); }"
							aria-label="<%[ Close ]%>">&times;</span>
						<h2><%[ Recovery point details ]%></h2>
					</header>
					<div class="w3-container w3-padding">
						<p id="<%=$this->ClientID%>_details_notice" class="w3-small" style="display: none"></p>
						<table id="<%=$this->ClientID%>_table" class="display w3-table w3-striped w3-hoverable w3-margin-bottom" style="width: 100%">
							<thead>
								<tr>
									<th></th>
									<th><%[ Job ]%></th>
									<th><%[ Client ]%></th>
									<th><%[ Points ]%></th>
									<th><%[ Oldest point ]%></th>
									<th><%[ Latest point ]%></th>
									<th><%[ History span ]%></th>
									<th><%[ Last full ]%></th>
									<th><%[ Status ]%></th>
									<th><%[ Actions ]%></th>
								</tr>
							</thead>
						</table>
						<div id="<%=$this->ClientID%>_filter" style="display: none">
							<label for="<%=$this->ClientID%>_category_filter"><%[ Recovery point status ]%>:</label>
							<select id="<%=$this->ClientID%>_category_filter" class="dt-select">
								<option value=""><%[ All ]%></option>
								<option value="multiple"><%[ Multiple backup points ]%></option>
								<option value="single"><%[ Single backup point ]%></option>
								<option value="none"><%[ No backup points found ]%></option>
								<option value="unknown"><%[ Unknown ]%></option>
							</select>
						</div>
					</div>
					<footer class="w3-container w3-center">
						<button type="button" class="w3-button w3-green w3-section" onclick="oRecoveryPointsBox_<%=$this->ClientID%>.close_details();">
							<i class="fas fa-times"></i> &nbsp;<%[ Close ]%>
						</button>
					</footer>
				</div>
			</div>
		</prop:TrueTemplate>
	</com:TConditional>
</div>
<com:TCallback ID="InspectChain" OnCallback="inspectChain">
	<prop:ClientSide.OnFailure>oRecoveryPointsBox_<%=$this->ClientID%>.chain_failure_cb(sender.options.CallbackParameter);</prop:ClientSide.OnFailure>
	<prop:ClientSide.OnException>oRecoveryPointsBox_<%=$this->ClientID%>.chain_failure_cb(sender.options.CallbackParameter);</prop:ClientSide.OnException>
</com:TCallback>
<script>
const oRecoveryPointsBox_<%=$this->ClientID%> = {
	ids: {
		root: '<%=$this->ClientID%>',
		loader: '<%=$this->ClientID%>_loader',
		error: '<%=$this->ClientID%>_error',
		content: '<%=$this->ClientID%>_content',
		chart_area: '<%=$this->ClientID%>_chart_area',
		chart: '<%=$this->ClientID%>_chart',
		legend: '<%=$this->ClientID%>_legend',
		points: '<%=$this->ClientID%>_points',
		scope: '<%=$this->ClientID%>_scope',
		total: '<%=$this->ClientID%>_total',
		with_points: '<%=$this->ClientID%>_with_points',
		with_full: '<%=$this->ClientID%>_with_full',
		unconfirmed: '<%=$this->ClientID%>_unconfirmed',
		history_notice: '<%=$this->ClientID%>_history_notice',
		no_jobs: '<%=$this->ClientID%>_no_jobs',
		details_link: '<%=$this->ClientID%>_details_link',
		modal: '<%=$this->ClientID%>_modal',
		table: '<%=$this->ClientID%>_table',
		filter: '<%=$this->ClientID%>_filter',
		filter_host: '<%=$this->ClientID%>_filter_host',
		category_filter: '<%=$this->ClientID%>_category_filter',
		details_notice: '<%=$this->ClientID%>_details_notice'
	},
	labels: {
		multiple: <%=BTranslate::js('Multiple backup points')%>,
		single: <%=BTranslate::js('Single backup point')%>,
		none: <%=BTranslate::js('No backup points found')%>,
		unknown: <%=BTranslate::js('Unknown')%>,
		catalog_chain_found: <%=BTranslate::js('Catalog chain found')%>,
		catalog_chain_issue: <%=BTranslate::js('Catalog chain issue: no Full backup was returned for this point.')%>,
		catalog_chain_unknown: <%=BTranslate::js('Catalog chain inspection is incomplete.')%>,
		inspect: <%=BTranslate::js('Inspect chain')%>,
		loading: <%=BTranslate::js('Loading backup chain...')%>,
		chain_error: <%=BTranslate::js('Unable to inspect this backup chain.')%>,
		chain_warnings: <%=BTranslate::js('%d of %d jobs in the backup chain completed with warnings. Some data may not have been backed up.')%>,
		chain_warnings_partial: <%=BTranslate::js('Jobs with warnings in the inspected portion of the chain: %d. Some data may not have been backed up.')%>,
		chain_purged: <%=BTranslate::js('File records have been purged for %d of %d jobs in the backup chain. Catalog-based file selection may be limited.')%>,
		chain_purged_partial: <%=BTranslate::js('Jobs with purged file records in the inspected portion of the chain: %d. Catalog-based file selection may be limited.')%>,
		chain_purged_help: <%=BTranslate::js('Backup data may still exist on volumes. A full restore may remain possible, but recovery can take longer.')%>,
		chain_no_warnings: <%=BTranslate::js('No warnings were detected in the inspected jobs.')%>,
		chain_no_purged: <%=BTranslate::js('No purged file records were reported in the inspected jobs.')%>,
		chain_unknown_warnings: <%=BTranslate::js('Warning information is incomplete.')%>,
		chain_unknown_purged: <%=BTranslate::js('Purged file information is incomplete.')%>,
		job_warning: <%=BTranslate::js('This job completed with warnings.')%>,
		job_purged: <%=BTranslate::js('File records have been purged for this job.')%>,
		latest_unavailable: <%=BTranslate::js('Latest point details are unavailable for some jobs. Refresh to try again.')%>,
		unconfirmed: <%=BTranslate::js('Eligibility could not be confirmed for %d backup jobs because client data is unavailable.')%>,
		scope: <%=BTranslate::js('%d of %d jobs have a reliable point count.')%>,
		details_limited: <%=BTranslate::js('Showing %d of %d backup jobs.')%>,
		context_changed: <%=BTranslate::js('API host or Director changed. Reload this page.')%>,
		jobid: <%=BTranslate::js('JobId')%>,
		level: <%=BTranslate::js('Level')%>,
		start_time: <%=BTranslate::js('Start time')%>,
		job_status: <%=BTranslate::js('Job status')%>,
		job_errors: <%=BTranslate::js('Job errors')%>,
		purged_files: <%=BTranslate::js('Purged files')%>,
		job_details: <%=BTranslate::js('Job details')%>,
		verification: <%=BTranslate::js('Restore verification')%>,
		verification_column: <%=BTranslate::js('Verification')%>,
		latest_point: <%=BTranslate::js('Latest point')%>,
		latest_verified_point: <%=BTranslate::js('Latest successfully verified point in this chain')%>,
		backup_start_time: <%=BTranslate::js('Backup start time')%>,
		no_passed_verification: <%=BTranslate::js('No passed verification results found.')%>,
		no_passed_verification_partial: <%=BTranslate::js('No passed verification results found in the inspected portion of this chain.')%>,
		verification_partial: <%=BTranslate::js('Verification coverage or backup point chronology is incomplete for this chain.')%>,
		verification_not_assessed: <%=BTranslate::js('Verification was not assessed for this chain job.')%>,
		verification_passed: <%=BTranslate::js('Passed')%>,
		verification_warnings: <%=BTranslate::js('Completed with warnings')%>,
		verification_failed: <%=BTranslate::js('Failed')%>,
		verification_restore_failed: <%=BTranslate::js('Failed during restore')%>,
		verification_verify_failed: <%=BTranslate::js('Failed during verification')%>,
		verification_no_tests: <%=BTranslate::js('No tests found')%>,
		verification_unknown: <%=BTranslate::js('Unknown')%>,
		verification_no_tests_help: <%=BTranslate::js('No restore verification results were found for this recovery point. Only results visible in the catalog to the current user are considered.')%>,
		verification_unknown_help: <%=BTranslate::js('The final result of restore verification could not be determined.')%>,
		verification_load_error: <%=BTranslate::js('Unable to load restore verification results.')%>,
		verification_restore_help: <%=BTranslate::js('The restore stage failed before native verification could be performed.')%>,
		verification_scope_help: <%=BTranslate::js('The scope describes the historical restore operation, not a guarantee that every file was checked or can be recovered.')%>,
		restore_test: <%=BTranslate::js('Restore test')%>,
		verification_method: <%=BTranslate::js('Verification method')%>,
		restore_scope: <%=BTranslate::js('Restore scope')%>,
		end_time: <%=BTranslate::js('End time')%>,
		result_jobid: <%=BTranslate::js('Result JobId')%>,
		method_rules: <%=BTranslate::js('Rule-based verification')%>,
		method_verify: <%=BTranslate::js('Native Bacula Verify job')%>,
		scope_entire: <%=BTranslate::js('Entire backup restore point')%>,
		scope_paths: <%=BTranslate::js('All paths from verification rules')%>,
		scope_random: <%=BTranslate::js('Random paths from verification rules')%>,
		scope_single: <%=BTranslate::js('Single backup')%>,
		second: [<%=BTranslate::js('second')%>, <%=BTranslate::js('seconds')%>],
		minute: [<%=BTranslate::js('minute')%>, <%=BTranslate::js('minutes')%>],
		hour: [<%=BTranslate::js('hour')%>, <%=BTranslate::js('hours')%>],
		day: [<%=BTranslate::js('day')%>, <%=BTranslate::js('days')%>]
	},
	colors: {multiple: 'w3-indigo', single: 'w3-light-blue', none: 'w3-red', unknown: 'w3-dark-grey'},
	statuses: ['multiple', 'single', 'none', 'unknown'],
	show_details: <%=$this->getShowDetails() ? 'true' : 'false'%>,
	max_items: <%=$this->getMaxItems()%>,
	initial_context: <%=$this->getInitialContextJSON()%>,
	job_view_allowed: <%=$this->getJobViewAllowed() ? 'true' : 'false'%>,
	job_view_url: <%=$this->getJobViewURLTemplateJSON()%>,
	verification_codes: {
		method_rules: '<%=\Bacularis\Common\Modules\RestoreVerificationMetadata::METHOD_RULES%>',
		method_verify: '<%=\Bacularis\Common\Modules\RestoreVerificationMetadata::METHOD_VERIFY%>',
		scope_entire: '<%=\Bacularis\Common\Modules\RestoreVerificationMetadata::SCOPE_ENTIRE%>',
		scope_paths: '<%=\Bacularis\Common\Modules\RestoreVerificationMetadata::SCOPE_PATHS%>',
		scope_random: '<%=\Bacularis\Common\Modules\RestoreVerificationMetadata::SCOPE_RANDOM%>',
		scope_single: '<%=\Bacularis\Common\Modules\RestoreVerificationMetadata::SCOPE_SINGLE%>'
	},
	data: null,
	analysis: null,
	graph: null,
	table: null,
	chain_cache: new Map(),
	chain_pending: new Map(),
	chain_generation: 0,
	chain_request: 0,
	inspection: null,
	update_cb: function(data) {
		oRecoveryPointsBox_<%=$this->ClientID%>.update(data);
	},
	update: function(data) {
		if (!data.context || data.context.host !== this.initial_context.host ||
			data.context.director !== this.initial_context.director) {
			this.error(this.labels.context_changed);
			return;
		}
		const modal = this.show_details ? document.getElementById(this.ids.modal) : null;
		if (modal && modal.style.display === 'block' &&
			oBacularisPortletData.is_auto_refresh(this.ids.root)) {
			oBacularisPortletData.defer_auto_refresh(this.ids.root);
			return;
		}
		this.close_chain();
		this.chain_cache.clear();
		this.chain_pending.clear();
		this.chain_generation++;
		this.data = data;
		this.analyze();
		this.render();
	},
	analyze: function() {
		const summary = new Map();
		const incomplete = new Set();
		let summary_ready = Array.isArray(this.data.summary);
		if (summary_ready) {
			for (const item of this.data.summary) {
				if (!item || item.type !== 'B' || typeof item.name !== 'string') {
					summary_ready = false;
					break;
				}
				const key = oJobCatalog.get_key(item.type, item.name, item.client, item.fileset);
				if (key === null) {
					incomplete.add(oJobCatalog.get_job_key(item.type, item.name));
				} else if (summary.has(key)) {
					summary_ready = false;
					break;
				} else {
					summary.set(key, item);
				}
			}
		}
		if (!summary_ready) {
			this.error(<%=BTranslate::js('Unable to load backup history summary.')%>);
			return;
		}
		const latest = oJobCatalog.index_history(this.data.latest);
		const counts = {multiple: 0, single: 0, none: 0, unknown: 0};
		const rows = [];
		let points = 0;
		let count_known = 0;
		let with_points = 0;
		let with_full = 0;
		let latest_unavailable = false;
		for (const job of this.data.jobs) {
			const key = oJobCatalog.get_key(job.type, job.job, job.client, job.fileset);
			const job_key = oJobCatalog.get_job_key(job.type, job.job);
			const item = key === null ? null : summary.get(key);
			const count = item ? Numbers.parse_non_negative_integer(item.job_count) : null;
			const oldest = item ? Numbers.parse_non_negative_integer(item.oldest_starttime_epoch) : null;
			const newest = item ? Numbers.parse_non_negative_integer(item.latest_starttime_epoch) : null;
			let status = 'unknown';
			let known_count = false;
			const catalog_latest = latest.ready && key !== null ? latest.jobs.get(key) : null;
			const incomplete_latest = latest.ready && latest.incomplete.has(job_key);
			if (key !== null && !item && !incomplete.has(job_key) &&
				!catalog_latest && !incomplete_latest) {
				status = 'none';
				known_count = true;
			} else if (item && count !== null && count > 0) {
				known_count = true;
				if (oldest !== null && newest !== null && newest >= oldest &&
					typeof item.oldest_starttime === 'string' && item.oldest_starttime !== '' &&
					typeof item.latest_starttime === 'string' && item.latest_starttime !== '') {
					status = count === 1 ? 'single' : 'multiple';
				}
			}
			if (known_count) {
				count_known++;
				points += item ? count : 0;
			}
			if (known_count && count > 0) {
				with_points++;
				if (typeof item.last_full_starttime === 'string' && item.last_full_starttime !== '' &&
					Numbers.parse_non_negative_integer(item.last_full_starttime_epoch) !== null) {
					with_full++;
				}
			}
			counts[status]++;
			if (this.show_details) {
				let last = latest.ready ? oJobCatalog.get_latest(job, latest) : undefined;
				if (last && (!item || last.type !== 'B' || last.jobstatus !== 'T' ||
					Numbers.parse_non_negative_integer(last.starttime_epoch) !== newest ||
					last.starttime !== item.latest_starttime ||
					Numbers.parse_non_negative_integer(last.jobid) === null)) {
					last = undefined;
				}
				if ((status === 'single' || status === 'multiple') && !last) {
					latest_unavailable = true;
				}
				rows.push({
					job: job.job,
					client: job.client,
					points: known_count ? (item ? count : 0) : null,
					oldest: status === 'none' ? null : (item ? item.oldest_starttime : null),
					oldest_epoch: status === 'none' ? null : oldest,
					latest: status === 'none' ? null : (item ? item.latest_starttime : null),
					latest_epoch: status === 'none' ? null : newest,
					latest_id: last && status !== 'unknown' ? Numbers.parse_non_negative_integer(last.jobid) : null,
					level: last && status !== 'unknown' ? last.level : null,
					span: status === 'single' || status === 'multiple' ? newest - oldest : null,
					last_full: item ? item.last_full_starttime : null,
					last_full_epoch: item ? Numbers.parse_non_negative_integer(item.last_full_starttime_epoch) : null,
					status: status
				});
			}
		}
		this.analysis = {counts: counts, rows: rows, points: points, count_known: count_known,
			with_points: with_points, with_full: with_full, latest_unavailable: latest_unavailable};
	},
	render: function() {
		if (!this.analysis) {
			return;
		}
		const content = document.getElementById(this.ids.content);
		content.style.display = '';
		const total = this.data.jobs.length;
		const chart_area = document.getElementById(this.ids.chart_area);
		chart_area.style.display = total ? '' : 'none';
		const no_jobs = document.getElementById(this.ids.no_jobs);
		no_jobs.style.display = total ? 'none' : '';
		const legend = document.getElementById(this.ids.legend);
		legend.style.display = total ? '' : 'none';
		if (this.show_details) {
			const details_link = document.getElementById(this.ids.details_link);
			details_link.style.display = total ? '' : 'none';
		}
		const points = document.getElementById(this.ids.points);
		points.textContent = total === 0 || this.analysis.count_known ?
			this.analysis.points.toLocaleString() : '—';
		const scope = document.getElementById(this.ids.scope);
		scope.textContent = this.labels.scope.replace('%d', this.analysis.count_known).replace('%d', total);
		const total_count = document.getElementById(this.ids.total);
		total_count.textContent = total;
		const with_points = document.getElementById(this.ids.with_points);
		with_points.textContent = total === 0 || this.analysis.count_known ? this.analysis.with_points : '—';
		const with_full = document.getElementById(this.ids.with_full);
		with_full.textContent = total === 0 || this.analysis.count_known ? this.analysis.with_full : '—';
		const unconfirmed = document.getElementById(this.ids.unconfirmed);
		unconfirmed.textContent = this.labels.unconfirmed.replace('%d', this.data.unconfirmed);
		unconfirmed.style.display = this.data.unconfirmed ? '' : 'none';
		const history_notice = document.getElementById(this.ids.history_notice);
		history_notice.textContent = this.analysis.latest_unavailable ? this.labels.latest_unavailable : '';
		history_notice.style.display = this.analysis.latest_unavailable ? '' : 'none';
		this.render_legend();
		this.draw_chart();
		this.set_details();
	},
	render_legend: function() {
		const legend = document.getElementById(this.ids.legend);
		legend.textContent = '';
		for (const status of this.statuses) {
			const row = document.createElement('DIV');
			row.style.display = 'flex';
			row.style.alignItems = 'center';
			row.style.gap = '6px';
			row.className = 'w3-padding-small';
			const swatch = document.createElement('SPAN');
			swatch.className = 'w3-col ' + this.colors[status];
			swatch.style.width = '12px';
			swatch.style.height = '12px';
			swatch.style.flex = '0 0 12px';
			swatch.setAttribute('aria-hidden', 'true');
			const label = document.createElement(this.show_details ? 'BUTTON' : 'SPAN');
			label.style.display = 'flex';
			label.style.justifyContent = 'space-between';
			label.style.gap = '12px';
			label.style.flex = '1';
			if (this.show_details) {
				label.type = 'button';
				label.style.border = '0';
				label.style.background = 'transparent';
				label.style.color = 'inherit';
				label.style.padding = '0';
				label.style.textAlign = 'left';
				label.style.cursor = 'pointer';
				label.addEventListener('click', () => this.open_details(status));
			}
			label.appendChild(document.createTextNode(this.labels[status]));
			const count = document.createElement('STRONG');
			count.style.marginLeft = 'auto';
			count.textContent = this.analysis.counts[status];
			label.appendChild(count);
			row.appendChild(swatch);
			row.appendChild(label);
			legend.appendChild(row);
		}
	},
	draw_chart: function() {
		const chart = document.getElementById(this.ids.chart);
		const root = document.getElementById(this.ids.root);
		if (this.graph) {
			this.graph.destroy();
			this.graph = null;
		}
		chart.textContent = '';
		if (!this.data || !this.data.jobs.length || !$(root).is(':visible') || chart.clientWidth === 0) {
			return;
		}
		const series = [];
		const legend = document.getElementById(this.ids.legend);
		const swatches = legend.querySelectorAll('span.w3-col');
		this.statuses.forEach((status, index) => {
			const count = this.analysis.counts[status];
			if (count > 0) {
				series.push({data: [[0, count]], color: window.getComputedStyle(swatches[index]).backgroundColor});
			}
		});
		this.graph = Flotr.draw(chart, series, {
			HtmlText: false,
			fontColor: window.getComputedStyle(root).color,
			grid: {verticalLines: false, horizontalLines: false, outlineWidth: 0},
			xaxis: {showLabels: false},
			yaxis: {showLabels: false},
			pie: {show: true, explode: 0, sizeRatio: 0.8,
				labelFormatter: function(total, value) { return (100 * value / total).toFixed(1) + '%'; }},
			legend: {show: false},
			mouse: {track: false}
		});
	},
	format_period: function(seconds) {
		if (!Number.isSafeInteger(seconds) || seconds < 0) {
			return '—';
		}
		const period = Units.format_time_period(seconds, null, true);
		const amount = Math.trunc(period.value);
		const forms = this.labels[period.format];
		return forms ? amount + ' ' + forms[amount === 1 ? 0 : 1] : '—';
	},
	set_details: function() {
		if (!this.show_details || !this.analysis) {
			return;
		}
		const rows = this.analysis.rows.slice().sort((a, b) => a.job.localeCompare(b.job));
		const limited = this.max_items > 0 && rows.length > this.max_items;
		const shown = limited ? rows.slice(0, this.max_items) : rows;
		const notice = document.getElementById(this.ids.details_notice);
		notice.textContent = limited ? this.labels.details_limited.replace('%d', shown.length).replace('%d', rows.length) : '';
		notice.style.display = limited ? '' : 'none';
		if (this.table) {
			this.table.clear().rows.add(shown).draw(false);
		} else {
			this.details = shown;
		}
	},
	open_details: function(status) {
		if (!this.show_details || !this.analysis) {
			return;
		}
		const modal = document.getElementById(this.ids.modal);
		modal.style.display = 'block';
		oBacularisPortletData.pause_auto_refresh(this.ids.root, true);
		if (!this.table) {
			this.set_table();
		} else {
			this.table.columns.adjust().responsive.recalc();
		}
		const filter = document.getElementById(this.ids.category_filter);
		filter.value = status;
		this.apply_filter();
	},
	close_details: function(reload) {
		this.close_chain();
		this.chain_cache.clear();
		this.chain_pending.clear();
		this.chain_generation++;
		const modal = document.getElementById(this.ids.modal);
		if (modal) {
			modal.style.display = 'none';
		}
		oBacularisPortletData.resume_auto_refresh(this.ids.root, reload);
	},
	apply_filter: function() {
		const filter = document.getElementById(this.ids.category_filter);
		this.table.column('status:name').search(filter.value ? '^' + filter.value + '$' : '', true, false).draw();
	},
	set_table: function() {
		this.table = $('#' + this.ids.table).DataTable({
			data: this.details,
			deferRender: true,
			autoWidth: false,
			responsive: {details: {type: 'column', display: DataTable.Responsive.display.childRow,
				renderer: DataTable.Responsive.renderer.listHiddenNodes(), target: 0}},
			order: [1, 'asc'],
			layout: {
				topStart: [{pageLength: {}}, {div: {id: this.ids.filter_host}}],
				topEnd: ['search'],
				bottomStart: ['info'],
				bottomEnd: ['paging']
			},
			columns: [
				{
					data: null,
					defaultContent: $('<button type="button" class="w3-button w3-blue"><i class="fa fa-angle-down"></i></button>').attr('aria-label', <%=BTranslate::js('Details')%>)[0].outerHTML,
					className: 'dtr-control',
					orderable: false,
					searchable: false
				},
				{
					data: 'job',
					responsivePriority: 1,
					render: (data, type) => this.render_text(data, type)
				},
				{
					data: 'client',
					responsivePriority: 3,
					render: (data, type) => this.render_text(data, type)
				},
				{
					data: 'points',
					responsivePriority: 2,
					render: (data, type) => type === 'display' ?
						(data === null ? '—' : data.toLocaleString()) : (data === null ? -1 : data)
				},
				{
					data: 'oldest',
					responsivePriority: 7,
					render: (data, type, row) => this.render_date(data, row.oldest_epoch, type)
				},
				{
					data: 'latest',
					responsivePriority: 4,
					render: (data, type, row) => this.render_latest(data, row, type)
				},
				{
					data: 'span',
					responsivePriority: 8,
					render: (data, type) => type === 'display' ?
						this.format_period(data) : (data === null ? -1 : data)
				},
				{
					data: 'last_full',
					responsivePriority: 9,
					render: (data, type, row) => this.render_date(data, row.last_full_epoch, type)
				},
				{
					data: 'status',
					name: 'status',
					responsivePriority: 5,
					render: (data, type) => this.render_status(data, type)
				},
				{
					data: 'latest_id',
					responsivePriority: 6,
					className: 'dt-center',
					orderable: false,
					searchable: false,
					render: (data, type, row) => this.render_action(data, type, row)
				}
			]
		});
		this.table.on('draw.dt', () => this.close_chain());
		const filter = document.getElementById(this.ids.filter);
		const host = document.getElementById(this.ids.filter_host);
		host.appendChild(filter);
		filter.style.display = '';
		const select = document.getElementById(this.ids.category_filter);
		select.addEventListener('change', () => this.apply_filter());
	},
	render_text: function(data, type) {
		if (type !== 'display') {
			return data || '';
		}
		const span = document.createElement('SPAN');
		span.textContent = data || '';
		return span;
	},
	render_date: function(data, epoch, type) {
		if (type === 'sort') {
			return epoch === null ? -1 : epoch;
		}
		if (type !== 'display') {
			return data || '—';
		}
		const span = document.createElement('SPAN');
		span.textContent = data || '—';
		return span;
	},
	render_latest: function(data, row, type) {
		if (type === 'sort') {
			return row.latest_epoch === null ? -1 : row.latest_epoch;
		}
		if (type !== 'display') {
			return data || '—';
		}
		const span = document.createElement('SPAN');
		span.textContent = data || '—';
		if (row.latest_id !== null) {
			span.appendChild(document.createTextNode(' '));
			const id = document.createElement('SMALL');
			id.textContent = '#' + row.latest_id +
				(row.level ? ' · ' + this.labels.level + ' ' + JobLevel.get_level(row.level) : '');
			span.appendChild(id);
		}
		return span;
	},
	render_status: function(status, type) {
		if (type === 'filter') {
			return status;
		}
		if (type !== 'display') {
			return this.labels[status];
		}
		const span = document.createElement('SPAN');
		const marker = document.createElement('SPAN');
		marker.className = 'w3-circle ' + this.colors[status];
		marker.style.display = 'inline-block';
		marker.style.width = '10px';
		marker.style.height = '10px';
		marker.style.marginRight = '6px';
		marker.setAttribute('aria-hidden', 'true');
		span.appendChild(marker);
		span.appendChild(document.createTextNode(this.labels[status]));
		return span;
	},
	render_action: function(id, type, row) {
		if (type !== 'display' || !id || !this.show_details) {
			return '';
		}
		const button = document.createElement('BUTTON');
		button.type = 'button';
		button.className = 'w3-button w3-tiny w3-blue';
		button.title = this.labels.inspect;
		button.setAttribute('aria-label', this.labels.inspect);
		const icon = document.createElement('I');
		icon.className = 'fa fa-link';
		icon.setAttribute('aria-hidden', 'true');
		button.appendChild(icon);
		button.addEventListener('click', (event) => {
			event.stopPropagation();
			this.open_chain(row, button);
		});
		return button;
	},
	open_chain: function(row, button) {
		if (this.inspection && this.inspection.jobid === row.latest_id) {
			this.close_chain();
			return;
		}
		const pending = this.chain_pending.get(row.latest_id);
		this.close_chain();
		let table_row = button.closest('tr');
		if (!table_row) {
			return;
		}
		const next_row = table_row.nextElementSibling;
		if (next_row && next_row.classList.contains('child')) {
			table_row = next_row;
		}
		const details_row = document.createElement('TR');
		const cell = document.createElement('TD');
		cell.colSpan = Math.max(1, this.table.columns(':visible').count());
		const content = document.createElement('DIV');
		content.className = 'w3-padding';
		cell.appendChild(content);
		details_row.appendChild(cell);
		table_row.insertAdjacentElement('afterend', details_row);
		this.inspection = {jobid: row.latest_id, row: details_row, content: content, loading: false, request: 0};
		const cached = this.chain_cache.get(row.latest_id);
		if (cached) {
			this.render_chain(cached);
			return;
		}
		if (pending) {
			this.inspection.loading = true;
			this.inspection.request = pending.request;
			this.show_chain_loading();
		} else {
			this.request_chain();
		}
	},
	show_chain_loading: function() {
		const content = this.inspection.content;
		content.textContent = '';
		const icon = document.createElement('I');
		icon.className = 'fa-solid fa-sync fa-spin';
		icon.setAttribute('aria-hidden', 'true');
		content.appendChild(icon);
		content.appendChild(document.createTextNode(' ' + this.labels.loading));
	},
	request_chain: function() {
		const active = this.inspection;
		active.loading = true;
		active.request = ++this.chain_request;
		this.chain_pending.set(active.jobid, {request: active.request, generation: this.chain_generation});
		this.show_chain_loading();
		const callback = <%=$this->InspectChain->ActiveControl->Javascript%>;
		callback.setCallbackParameter(String(active.jobid) + ':' + String(active.request));
		callback.dispatch();
	},
	chain_cb: function(request, jobid, data, error) {
		const box = oRecoveryPointsBox_<%=$this->ClientID%>;
		const pending = box.chain_pending.get(jobid);
		if (!pending || pending.request !== request) {
			return;
		}
		box.chain_pending.delete(jobid);
		if (pending.generation !== box.chain_generation) {
			return;
		}
		const valid = !error && data && data.context &&
			data.context.host === box.initial_context.host &&
			data.context.director === box.initial_context.director && data.jobid === jobid;
		let verification_valid = valid && Array.isArray(data.jobs) &&
			(data.verification_results === null ||
				(typeof data.verification_results === 'object' && !Array.isArray(data.verification_results))) &&
			data.verification_load_error === false;
		if (verification_valid && data.verification_results) {
			const accessible = new Set(data.jobs.filter(job => job.type === 'B' && job.jobstatus === 'T')
				.map(job => Numbers.parse_non_negative_integer(job.jobid)));
			for (const [id, result] of Object.entries(data.verification_results)) {
				const source_id = Numbers.parse_non_negative_integer(id);
				if (!result || source_id === null || source_id === 0 || !accessible.has(source_id) ||
					Numbers.parse_non_negative_integer(result.source_jobid) !== source_id) {
					verification_valid = false;
					break;
				}
			}
		}
		if (verification_valid) {
			box.chain_cache.set(jobid, data);
		}
		const active = box.inspection;
		if (!active || active.request !== request || active.jobid !== jobid) {
			return;
		}
		active.loading = false;
		if (!valid || !Array.isArray(data.jobs)) {
			box.render_chain_error(error || box.labels.context_changed);
			return;
		}
		if (!verification_valid) {
			data.verification_results = {};
			data.verification_load_error = true;
		}
		box.render_chain(data);
	},
	chain_failure_cb: function(value) {
		const box = oRecoveryPointsBox_<%=$this->ClientID%>;
		const parts = typeof value === 'string' ? value.split(':') : [];
		if (parts.length !== 2) {
			return;
		}
		const jobid = Number(parts[0]);
		const request = Number(parts[1]);
		const pending = box.chain_pending.get(jobid);
		if (!pending || pending.request !== request) {
			return;
		}
		box.chain_pending.delete(jobid);
		if (pending.generation !== box.chain_generation || !box.inspection ||
			box.inspection.jobid !== jobid || box.inspection.request !== request) {
			return;
		}
		box.inspection.loading = false;
		box.render_chain_error(box.labels.chain_error);
	},
	render_chain_error: function(message) {
		if (!this.inspection) {
			return;
		}
		const content = this.inspection.content;
		content.textContent = '';
		const alert = document.createElement('P');
		alert.className = 'w3-text-red';
		alert.setAttribute('role', 'alert');
		alert.textContent = message;
		const retry = document.createElement('BUTTON');
		retry.type = 'button';
		retry.className = 'w3-button w3-small w3-blue';
		retry.textContent = <%=BTranslate::js('Retry')%>;
		retry.addEventListener('click', () => {
			const active = this.inspection;
			if (!active || active.loading) {
				return;
			}
			const pending = this.chain_pending.get(active.jobid);
			if (pending) {
				active.loading = true;
				active.request = pending.request;
				this.show_chain_loading();
				return;
			}
			this.request_chain();
		});
		content.appendChild(alert);
		content.appendChild(retry);
	},
	render_chain: function(data) {
		if (!this.inspection) {
			return;
		}
		const content = this.inspection.content;
		content.textContent = '';
		const source = data.jobs.find(job => Number(job.jobid) === data.jobid);
		const supported = data.inspection_complete && data.jobs.every(job =>
			job.type === 'B' && ['F', 'D', 'I'].includes(job.level));
		const needs_full = source && (source.level === 'I' || source.level === 'D');
		const has_full = data.jobs.some(job => job.level === 'F');
		const issue = supported && needs_full && !has_full;
		const heading = document.createElement('P');
		heading.className = issue ? 'w3-text-red' : (supported ? 'w3-text-blue' : 'w3-text-grey');
		heading.textContent = issue ? this.labels.catalog_chain_issue :
			(supported ? this.labels.catalog_chain_found : this.labels.catalog_chain_unknown);
		content.appendChild(heading);
		const table = document.createElement('TABLE');
		table.className = 'w3-table w3-striped w3-small';
		const thead = document.createElement('THEAD');
		const header = document.createElement('TR');
		for (const [index, title] of [this.labels.jobid, this.labels.level, this.labels.start_time,
			this.labels.job_status, this.labels.job_errors, this.labels.purged_files,
			this.labels.verification_column].entries()) {
			const th = document.createElement('TH');
			if (index >= 3) {
				th.className = 'w3-center';
			}
			th.textContent = title;
			header.appendChild(th);
		}
		thead.appendChild(header);
		table.appendChild(thead);
		const tbody = document.createElement('TBODY');
		let warnings = 0;
		let purged = 0;
		let warnings_known = data.inspection_complete;
		let purged_known = data.inspection_complete;
		for (const job of data.jobs) {
			const tr = document.createElement('TR');
			const errors = Numbers.parse_non_negative_integer(job.joberrors);
			const files = Numbers.parse_non_negative_integer(job.purgedfiles);
			if (errors === null || job.jobstatus !== 'T') {
				warnings_known = false;
			} else if (errors > 0) {
				warnings++;
				tr.classList.add('w3-pale-yellow');
			}
			if (files !== 0 && files !== 1) {
				purged_known = false;
			} else if (files === 1) {
				purged++;
			}
			const id_cell = document.createElement('TD');
			if (this.job_view_allowed) {
				const link = document.createElement('A');
				link.href = this.job_view_url.replace('__BACULARIS_JOBID__', encodeURIComponent(String(job.jobid)));
				link.textContent = String(job.jobid);
				link.title = this.labels.job_details;
				id_cell.appendChild(link);
			} else {
				id_cell.textContent = String(job.jobid);
			}
			tr.appendChild(id_cell);
			const values = [JobLevel.get_level(job.level), job.starttime, job.jobstatus,
				errors === null ? '—' : errors, files === 0 ? '—' : files];
			values.forEach((value, index) => {
				const cell = document.createElement('TD');
				if (index >= 2) {
					cell.className = 'w3-center';
				}
				if (index === 2) {
					cell.appendChild(JobStatus.get_icon(job.jobstatus));
					tr.appendChild(cell);
					return;
				}
				if ((index === 3 && errors > 0 && job.jobstatus === 'T') ||
					(index === 4 && (files === 1 || (files !== 0 && files !== 1)))) {
					const icon = document.createElement('I');
					icon.className = index === 3 ? 'fa-solid fa-triangle-exclamation w3-text-orange' :
						(files === 1 ? 'fa-solid fa-file-circle-exclamation w3-text-red' :
							'fa-solid fa-question-circle w3-text-grey');
					icon.title = index === 3 ? this.labels.job_warning :
						(files === 1 ? this.labels.job_purged : this.labels.chain_unknown_purged);
					icon.setAttribute('aria-hidden', 'true');
					cell.title = icon.title;
					cell.appendChild(icon);
					if (index === 3) {
						cell.appendChild(document.createTextNode(' '));
					}
				}
				if (index !== 4 || files === 0) {
					cell.appendChild(document.createTextNode(value === null || value === undefined ? '—' : String(value)));
				}
				tr.appendChild(cell);
			});
			const verification_cell = document.createElement('TD');
			verification_cell.className = 'w3-center';
			const id = Numbers.parse_non_negative_integer(job.jobid);
			const eligible = id !== null && id > 0 && job.type === 'B' && job.jobstatus === 'T';
			if (eligible) {
				const verification = data.verification_results && data.verification_results[id];
				const valid = verification && Numbers.parse_non_negative_integer(verification.source_jobid) === id;
				const assessed = data.verification_results !== null;
				const state = this.verification_state(assessed ? (valid ? verification : null) :
					{status: 'unknown'}, data.verification_load_error);
				const marker = document.createElement('I');
				marker.className = state.icon + ' ' + state.color;
				const details = valid ? this.verification_details(verification) : [];
				const tooltip = [state.label];
				if (!assessed) {
					tooltip.push(this.labels.verification_not_assessed);
				} else if (state.note) {
					tooltip.push(state.note);
				}
				for (const field of details) {
					tooltip.push(field[0] + ': ' + field[1]);
				}
				marker.title = tooltip.join('\n');
				marker.setAttribute('role', 'img');
				marker.setAttribute('aria-label', marker.title);
				marker.setAttribute('tabindex', '0');
				verification_cell.appendChild(marker);
			} else {
				verification_cell.textContent = '—';
				verification_cell.title = this.labels.verification_not_assessed;
			}
			tr.appendChild(verification_cell);
			if (purged > 0 && files === 1) {
				tr.classList.add('w3-pale-red');
			}
			tbody.appendChild(tr);
		}
		table.appendChild(tbody);
		content.appendChild(table);
		const notes = document.createElement('DIV');
		const warning_note = document.createElement('P');
		warning_note.className = warnings ? 'w3-text-orange' : 'w3-text-grey';
		if (warnings) {
			const icon = document.createElement('I');
			icon.className = 'fa-solid fa-triangle-exclamation';
			icon.setAttribute('aria-hidden', 'true');
			warning_note.appendChild(icon);
			warning_note.appendChild(document.createTextNode(' '));
		}
		warning_note.appendChild(document.createTextNode(warnings ?
			(warnings_known ? this.labels.chain_warnings.replace('%d', warnings).replace('%d', data.jobs.length) :
				this.labels.chain_warnings_partial.replace('%d', warnings)) :
			(warnings_known ? this.labels.chain_no_warnings : this.labels.chain_unknown_warnings)));
		notes.appendChild(warning_note);
		if (warnings && !warnings_known) {
			const incomplete = document.createElement('P');
			incomplete.className = 'w3-text-grey';
			incomplete.textContent = this.labels.chain_unknown_warnings;
			notes.appendChild(incomplete);
		}
		const purged_note = document.createElement('P');
		purged_note.className = purged ? 'w3-text-red' : 'w3-text-grey';
		if (purged) {
			const icon = document.createElement('I');
			icon.className = 'fa-solid fa-file-circle-exclamation';
			icon.setAttribute('aria-hidden', 'true');
			purged_note.appendChild(icon);
			purged_note.appendChild(document.createTextNode(' '));
		}
		purged_note.appendChild(document.createTextNode(purged ?
			(purged_known ? this.labels.chain_purged.replace('%d', purged).replace('%d', data.jobs.length) :
				this.labels.chain_purged_partial.replace('%d', purged)) :
			(purged_known ? this.labels.chain_no_purged : this.labels.chain_unknown_purged)));
		notes.appendChild(purged_note);
		if (purged && !purged_known) {
			const incomplete = document.createElement('P');
			incomplete.className = 'w3-text-grey';
			incomplete.textContent = this.labels.chain_unknown_purged;
			notes.appendChild(incomplete);
		}
		if (purged) {
			const purged_help = document.createElement('P');
			purged_help.className = 'w3-small w3-text-grey';
			purged_help.textContent = this.labels.chain_purged_help;
			notes.appendChild(purged_help);
		}
		content.appendChild(notes);
		this.render_verification(content, data);
	},
	verification_state: function(result, load_error) {
		const states = {
			passed: ['fa-solid fa-circle-check', 'w3-text-success', this.labels.verification_passed],
			completed_with_warnings: ['fa-solid fa-triangle-exclamation', 'w3-text-orange', this.labels.verification_warnings],
			failed: ['fa-solid fa-circle-xmark', 'w3-text-red', this.labels.verification_failed],
			no_tests_found: ['fa-solid fa-circle-minus', 'w3-text-grey', this.labels.verification_no_tests],
			unknown: ['fa-solid fa-circle-question', 'w3-text-grey', this.labels.verification_unknown]
		};
		let status = result ? result.status : 'no_tests_found';
		if (load_error || !Object.prototype.hasOwnProperty.call(states, status)) {
			status = 'unknown';
		}
		let label = states[status][2];
		let note = '';
		if (load_error) {
			note = this.labels.verification_load_error;
		} else if (status === 'no_tests_found') {
			note = this.labels.verification_no_tests_help;
		} else if (status === 'unknown') {
			note = this.labels.verification_unknown_help;
		} else if (status === 'failed' && result.method === this.verification_codes.method_verify) {
			if (result.result_stage === 'restore') {
				label = this.labels.verification_restore_failed;
				note = this.labels.verification_restore_help;
			} else if (result.result_stage === 'verify') {
				label = this.labels.verification_verify_failed;
			}
		}
		return {status: status, icon: states[status][0], color: states[status][1],
			label: label, note: note};
	},
	verification_details: function(result) {
		if (!result || result.status === 'no_tests_found') {
			return [];
		}
		const methods = {};
		methods[this.verification_codes.method_rules] = this.labels.method_rules;
		methods[this.verification_codes.method_verify] = this.labels.method_verify;
		const scopes = {};
		scopes[this.verification_codes.scope_entire] = this.labels.scope_entire;
		scopes[this.verification_codes.scope_paths] = this.labels.scope_paths;
		scopes[this.verification_codes.scope_random] = this.labels.scope_random;
		scopes[this.verification_codes.scope_single] = this.labels.scope_single;
		const fields = [
			[this.labels.restore_test, typeof result.test_name === 'string' ? result.test_name : '—'],
			[this.labels.verification_method, methods[result.method] || this.labels.unknown],
			[this.labels.restore_scope, scopes[result.scope] || this.labels.unknown],
			[this.labels.end_time, typeof result.endtime === 'string' && result.endtime ? result.endtime : '—']
		];
		const result_id = Numbers.parse_non_negative_integer(result.result_jobid);
		if (result_id !== null && result_id > 0) {
			fields.push([this.labels.result_jobid, String(result_id), true]);
		}
		return fields;
	},
	render_verification_result: function(content, result, load_error, backup_time) {
		const state = this.verification_state(result, load_error);
		const status = document.createElement('P');
		const icon = document.createElement('I');
		icon.className = state.icon + ' ' + state.color;
		icon.setAttribute('aria-hidden', 'true');
		status.appendChild(icon);
		status.appendChild(document.createTextNode(' ' + state.label));
		content.appendChild(status);
		if (state.note) {
			const note = document.createElement('P');
			note.className = 'w3-small w3-text-grey';
			note.textContent = state.note;
			content.appendChild(note);
		}
		if (load_error || !result || !result.source_jobid || result.status === 'no_tests_found') {
			return;
		}
		const fields = this.verification_details(result);
		if (backup_time !== null) {
			fields.unshift([this.labels.backup_start_time, backup_time]);
		}
		const table = document.createElement('TABLE');
		table.className = 'w3-table w3-small';
		for (const [name, value, is_jobid] of fields) {
			const row = document.createElement('TR');
			const title = document.createElement('TH');
			title.textContent = name;
			const cell = document.createElement('TD');
			cell.style.overflowWrap = 'anywhere';
			if (is_jobid && this.job_view_allowed) {
				const link = document.createElement('A');
				link.href = this.job_view_url.replace('__BACULARIS_JOBID__', encodeURIComponent(value));
				link.textContent = value;
				link.title = this.labels.job_details;
				cell.appendChild(link);
			} else {
				cell.textContent = value;
			}
			row.appendChild(title);
			row.appendChild(cell);
			table.appendChild(row);
		}
		content.appendChild(table);
	},
	render_verification: function(content, data) {
		const separator = document.createElement('HR');
		content.appendChild(separator);
		const heading = document.createElement('H4');
		heading.textContent = this.labels.verification;
		content.appendChild(heading);
		const results = data.verification_results || {};
		const load_error = data.verification_load_error === true;
		const eligible = data.jobs.filter(job => {
			const id = Numbers.parse_non_negative_integer(job.jobid);
			return id !== null && id > 0 && job.type === 'B' && job.jobstatus === 'T';
		});
		const source = eligible.find(job => Numbers.parse_non_negative_integer(job.jobid) === data.jobid);
		const latest_heading = document.createElement('P');
		latest_heading.appendChild(document.createTextNode(this.labels.latest_point + ' — ' + this.labels.jobid + ' '));
		const source_id = String(data.jobid);
		if (source && this.job_view_allowed) {
			const link = document.createElement('A');
			link.href = this.job_view_url.replace('__BACULARIS_JOBID__', encodeURIComponent(source_id));
			link.textContent = source_id;
			link.title = this.labels.job_details;
			latest_heading.appendChild(link);
		} else {
			latest_heading.appendChild(document.createTextNode(source_id));
		}
		content.appendChild(latest_heading);
		let latest = source ? results[data.jobid] || null : {status: 'unknown'};
		if (latest && Numbers.parse_non_negative_integer(latest.source_jobid) !== data.jobid) {
			latest = {status: 'unknown'};
		}
		this.render_verification_result(content, latest, load_error, null);
		if (load_error) {
			const retry = document.createElement('BUTTON');
			retry.type = 'button';
			retry.className = 'w3-button w3-small w3-blue';
			retry.textContent = <%=BTranslate::js('Retry')%>;
			retry.addEventListener('click', () => {
				if (this.inspection && !this.inspection.loading) {
					this.chain_cache.delete(data.jobid);
					this.request_chain();
				}
			});
			content.appendChild(retry);
			return;
		}
		const scope_help = document.createElement('P');
		scope_help.className = 'w3-small w3-text-grey';
		scope_help.textContent = this.labels.verification_scope_help;
		if (!source) {
			content.appendChild(scope_help);
			return;
		}
		if (latest && latest.status === 'passed') {
			if (!data.inspection_complete) {
				const note = document.createElement('P');
				note.className = 'w3-small w3-text-grey';
				note.textContent = this.labels.verification_partial;
				content.appendChild(note);
			}
			content.appendChild(scope_help);
			return;
		}
		const older_heading = document.createElement('P');
		older_heading.textContent = this.labels.latest_verified_point;
		content.appendChild(older_heading);
		let best = null;
		let chronology_complete = data.inspection_complete && source &&
			typeof source.starttime === 'string' &&
			/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/.test(source.starttime) &&
			source.starttime !== '0000-00-00 00:00:00';
		let results_complete = true;
		for (const job of eligible) {
			const id = Numbers.parse_non_negative_integer(job.jobid);
			const result = results[id];
			const state = this.verification_state(result, false);
			if (state.status === 'unknown') {
				results_complete = false;
			}
			const time_valid = typeof job.starttime === 'string' &&
				/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/.test(job.starttime) &&
				job.starttime !== '0000-00-00 00:00:00';
			if (!time_valid) {
				chronology_complete = false;
				continue;
			}
			if (id === data.jobid) {
				continue;
			}
			if (!source || !oJobCatalog.is_newer(source, job)) {
				chronology_complete = false;
				continue;
			}
			if (state.status !== 'passed') {
				continue;
			}
			if (!best || oJobCatalog.is_newer(job, best)) {
				best = job;
			}
		}
		if (best) {
			const id = Numbers.parse_non_negative_integer(best.jobid);
			older_heading.appendChild(document.createTextNode(' — ' + this.labels.jobid + ' '));
			if (this.job_view_allowed) {
				const link = document.createElement('A');
				link.href = this.job_view_url.replace('__BACULARIS_JOBID__', encodeURIComponent(String(id)));
				link.textContent = String(id);
				link.title = this.labels.job_details;
				older_heading.appendChild(link);
			} else {
				older_heading.appendChild(document.createTextNode(String(id)));
			}
			this.render_verification_result(content, results[id], false, best.starttime);
		} else {
			const note = document.createElement('P');
			note.className = 'w3-small w3-text-grey';
			note.textContent = chronology_complete && results_complete ?
				this.labels.no_passed_verification : this.labels.no_passed_verification_partial;
			content.appendChild(note);
		}
		if (!chronology_complete || !results_complete) {
			const note = document.createElement('P');
			note.className = 'w3-small w3-text-grey';
			note.textContent = this.labels.verification_partial;
			content.appendChild(note);
		}
		content.appendChild(scope_help);
	},
	close_chain: function() {
		if (this.inspection) {
			this.inspection.row.remove();
			this.inspection = null;
		}
	},
	clear: function() {
		this.close_chain();
		this.chain_cache.clear();
		this.chain_pending.clear();
		this.chain_generation++;
		this.data = null;
		this.analysis = null;
		const content = document.getElementById(this.ids.content);
		content.style.display = 'none';
		if (this.graph) {
			this.graph.destroy();
			this.graph = null;
		}
		const chart = document.getElementById(this.ids.chart);
		chart.textContent = '';
		if (this.table) {
			this.table.clear().draw();
		}
		this.close_details(false);
	},
	error: function(message) {
		this.clear();
		const error = document.getElementById(this.ids.error);
		error.textContent = message;
		error.style.display = '';
	}
};
window.oRecoveryPointsBox_<%=$this->ClientID%> = oRecoveryPointsBox_<%=$this->ClientID%>;
function show_recovery_points_error_<%=$this->ClientID%>(message) {
	oRecoveryPointsBox_<%=$this->ClientID%>.error(message);
}
function show_recovery_points_loader_<%=$this->ClientID%>(show) {
	const loader = document.getElementById(oRecoveryPointsBox_<%=$this->ClientID%>.ids.loader);
	loader.style.display = show ? '' : 'none';
}
$(function() {
	$(window).on('resize', function() {
		oRecoveryPointsBox_<%=$this->ClientID%>.draw_chart();
	});
});
</script>
