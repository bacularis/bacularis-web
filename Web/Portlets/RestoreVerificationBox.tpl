<style>
.restore-verification-no-points {
	background-color: #9c1b27 !important;
	color: #fff !important;
}
</style>
<div id="<%=$this->ClientID%>"
	class="w3-card w3-border w3-display-container <%=$this->getCompact() ? 'w3-padding-small' : 'w3-padding'%>"
	data-portlet-loader-id="<%=$this->ClientID%>_loader"
	data-portlet-loader-func="show_restore_verification_loader_<%=$this->ClientID%>"
	data-portlet-error-id="<%=$this->ClientID%>_error"
	data-portlet-error-func="show_restore_verification_error_<%=$this->ClientID%>"
>
	<i id="<%=$this->ClientID%>_loader" class="fa-solid fa-sync fa-spin w3-large w3-text-green w3-display-topright w3-margin" style="display: none" aria-hidden="true"></i>
	<div style="padding-right: 40px">
		<com:TConditional Condition="$this->getShowHeader()">
			<prop:TrueTemplate>
				<h3>
					<%[ Restore verification ]%>
					<a href="javascript:void(0);" class="w3-text-green w3-small" style="padding: 0 4px"
						title="<%[ Based on restore verification results available in the catalog. A passed test applies to its recorded scope and does not guarantee full recoverability. ]%>"
						aria-label="<%[ Based on restore verification results available in the catalog. A passed test applies to its recorded scope and does not guarantee full recoverability. ]%>"
						onclick="show_info(this.title);">
						<i class="fas fa-info-circle" aria-hidden="true"></i>
					</a>
				</h3>
			</prop:TrueTemplate>
		</com:TConditional>
		<p class="w3-small"><%[ Backup jobs by verification status ]%></p>
	</div>
	<p id="<%=$this->ClientID%>_error" class="w3-text-red" style="display: none" role="alert"></p>
	<div id="<%=$this->ClientID%>_content" style="display: none">
		<div class="w3-row">
			<div id="<%=$this->ClientID%>_chart_area" class="w3-half w3-center">
				<div id="<%=$this->ClientID%>_chart" style="height: 190px"></div>
				<div class="w3-large"><strong id="<%=$this->ClientID%>_percent"></strong></div>
				<div class="w3-small"><%[ Latest point passed ]%></div>
				<div id="<%=$this->ClientID%>_fraction" class="w3-small"></div>
				<p id="<%=$this->ClientID%>_scope" class="w3-small w3-text-grey" style="display: none"></p>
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
				<strong id="<%=$this->ClientID%>_tested"></strong>
				<div class="w3-small"><%[ Latest points tested ]%></div>
			</div>
		</div>
		<p id="<%=$this->ClientID%>_unconfirmed" class="w3-small w3-text-grey" style="display: none"></p>
		<p id="<%=$this->ClientID%>_history_error" class="w3-small w3-text-orange" style="display: none"><%[ Unable to load some restore verification history. Results are marked Unknown where needed. ]%></p>
		<com:TConditional Condition="$this->getShowDetails()">
			<prop:TrueTemplate>
				<div class="w3-border-top w3-center" style="padding-top: <%=$this->getCompact() ? '4px' : '8px'%>">
					<button id="<%=$this->ClientID%>_details_link" type="button" class="w3-button w3-green" onclick="oRestoreVerificationBox_<%=$this->ClientID%>.open_details('');"><%[ View verification details ]%></button>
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
							onclick="oRestoreVerificationBox_<%=$this->ClientID%>.close_details();"
							onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); oRestoreVerificationBox_<%=$this->ClientID%>.close_details(); }"
							aria-label="<%[ Close ]%>">&times;</span>
						<h2><%[ Restore verification details ]%></h2>
					</header>
					<div class="w3-container w3-padding">
						<p id="<%=$this->ClientID%>_details_notice" class="w3-small" style="display: none"></p>
						<table id="<%=$this->ClientID%>_table" class="display w3-table w3-striped w3-hoverable w3-margin-bottom" style="width: 100%">
							<thead>
								<tr>
									<th></th>
									<th><%[ Job ]%></th>
									<th><%[ Client ]%></th>
									<th><%[ Latest point ]%></th>
									<th><%[ Tested point ]%></th>
									<th><%[ Restore test ]%></th>
									<th><%[ Verification method ]%></th>
									<th><%[ Restore scope ]%></th>
									<th><%[ End time ]%></th>
									<th><%[ Last result ]%></th>
									<th><%[ Status ]%></th>
								</tr>
							</thead>
						</table>
						<div id="<%=$this->ClientID%>_filter" style="display: none">
							<label for="<%=$this->ClientID%>_category_filter"><%[ Verification status ]%>:</label>
							<select id="<%=$this->ClientID%>_category_filter" class="dt-select">
								<option value=""><%[ All ]%></option>
								<option value="latest_passed"><%[ Latest point passed ]%></option>
								<option value="latest_warning"><%[ Latest point passed with warnings ]%></option>
								<option value="latest_failed"><%[ Latest point failed ]%></option>
								<option value="older_tested"><%[ Older point tested ]%></option>
								<option value="no_tests"><%[ No tests found ]%></option>
								<option value="no_points"><%[ No backup points ]%></option>
								<option value="unknown"><%[ Unknown ]%></option>
							</select>
						</div>
					</div>
					<footer class="w3-container w3-center">
						<button type="button" class="w3-button w3-green w3-section" onclick="oRestoreVerificationBox_<%=$this->ClientID%>.close_details();">
							<i class="fas fa-times"></i> &nbsp;<%[ Close ]%>
						</button>
					</footer>
				</div>
			</div>
		</prop:TrueTemplate>
	</com:TConditional>
</div>
<script>
const oRestoreVerificationBox_<%=$this->ClientID%> = {
	ids: {
		root: '<%=$this->ClientID%>', loader: '<%=$this->ClientID%>_loader',
		error: '<%=$this->ClientID%>_error', content: '<%=$this->ClientID%>_content',
		chart_area: '<%=$this->ClientID%>_chart_area', chart: '<%=$this->ClientID%>_chart',
		legend: '<%=$this->ClientID%>_legend', percent: '<%=$this->ClientID%>_percent',
		fraction: '<%=$this->ClientID%>_fraction', total: '<%=$this->ClientID%>_total',
		with_points: '<%=$this->ClientID%>_with_points', tested: '<%=$this->ClientID%>_tested',
		scope: '<%=$this->ClientID%>_scope', unconfirmed: '<%=$this->ClientID%>_unconfirmed',
		history_error: '<%=$this->ClientID%>_history_error', no_jobs: '<%=$this->ClientID%>_no_jobs',
		details_link: '<%=$this->ClientID%>_details_link', modal: '<%=$this->ClientID%>_modal',
		table: '<%=$this->ClientID%>_table', filter: '<%=$this->ClientID%>_filter',
		filter_host: '<%=$this->ClientID%>_filter_host', category_filter: '<%=$this->ClientID%>_category_filter',
		details_notice: '<%=$this->ClientID%>_details_notice'
	},
	labels: {
		latest_passed: <%=BTranslate::js('Latest point passed')%>,
		latest_warning: <%=BTranslate::js('Latest point passed with warnings')%>,
		latest_failed: <%=BTranslate::js('Latest point failed')%>,
		older_tested: <%=BTranslate::js('Older point tested')%>,
		no_tests: <%=BTranslate::js('No tests found')%>,
		no_points: <%=BTranslate::js('No backup points')%>,
		unknown: <%=BTranslate::js('Unknown')%>,
		passed: <%=BTranslate::js('Passed')%>,
		completed_with_warnings: <%=BTranslate::js('Completed with warnings')%>,
		failed: <%=BTranslate::js('Failed')%>,
		failed_restore: <%=BTranslate::js('Failed during restore')%>,
		failed_verify: <%=BTranslate::js('Failed during verification')%>,
		method_rules: <%=BTranslate::js('Rule-based verification')%>,
		method_verify: <%=BTranslate::js('Native Bacula Verify job')%>,
		scope_entire: <%=BTranslate::js('Entire backup restore point')%>,
		scope_paths: <%=BTranslate::js('All paths from verification rules')%>,
		scope_random: <%=BTranslate::js('Random paths from verification rules')%>,
		scope_single: <%=BTranslate::js('Single backup')%>,
		fraction: <%=BTranslate::js('%d of %d jobs with backup points')%>,
		scope: <%=BTranslate::js('Backup point status is known for %d of %d eligible jobs.')%>,
		unconfirmed: <%=BTranslate::js('Eligibility could not be confirmed for %d backup jobs because client data is unavailable.')%>,
		details_limited: <%=BTranslate::js('Showing %d of %d backup jobs.')%>,
		context_changed: <%=BTranslate::js('API host or Director changed. Reload this page.')%>,
		unknown_history: <%=BTranslate::js('Historical verification result could not be determined.')%>,
		unknown_source: <%=BTranslate::js('Source backup metadata is unavailable.')%>,
		unknown_chronology: <%=BTranslate::js('Backup point chronology could not be determined.')%>,
		unknown_load: <%=BTranslate::js('Restore verification history could not be loaded.')%>,
		unknown_procedure: <%=BTranslate::js('The verification procedure has not produced a conclusive result.')%>,
		latest_known: <%=BTranslate::js('Latest known result among confirmed older backup points. More recent results may be unavailable.')%>
	},
	colors: {
		latest_passed: 'w3-success', latest_warning: 'w3-orange', latest_failed: 'w3-red',
		older_tested: 'w3-indigo', no_tests: 'w3-light-grey', no_points: 'restore-verification-no-points',
		unknown: 'w3-dark-grey'
	},
	statuses: ['latest_passed', 'latest_warning', 'latest_failed', 'older_tested',
		'no_tests', 'no_points', 'unknown'],
	verification_codes: {
		method_rules: '<%=\Bacularis\Common\Modules\RestoreVerificationMetadata::METHOD_RULES%>',
		method_verify: '<%=\Bacularis\Common\Modules\RestoreVerificationMetadata::METHOD_VERIFY%>',
		scope_entire: '<%=\Bacularis\Common\Modules\RestoreVerificationMetadata::SCOPE_ENTIRE%>',
		scope_paths: '<%=\Bacularis\Common\Modules\RestoreVerificationMetadata::SCOPE_PATHS%>',
		scope_random: '<%=\Bacularis\Common\Modules\RestoreVerificationMetadata::SCOPE_RANDOM%>',
		scope_single: '<%=\Bacularis\Common\Modules\RestoreVerificationMetadata::SCOPE_SINGLE%>'
	},
	show_details: <%=$this->getShowDetails() ? 'true' : 'false'%>,
	max_items: <%=$this->getMaxItems()%>,
	initial_context: <%=$this->getInitialContextJSON()%>,
	job_view_allowed: <%=$this->getJobViewAllowed() ? 'true' : 'false'%>,
	job_view_url: <%=$this->getJobViewURLTemplateJSON()%>,
	data: null, analysis: null, graph: null, table: null,
	update_cb: function(data) {
		oRestoreVerificationBox_<%=$this->ClientID%>.update(data);
	},
	update: function(data) {
		if (!data || !data.context || data.context.host !== this.initial_context.host ||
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
		this.data = data;
		if (this.analyze()) {
			this.render();
		}
	},
	analyze: function() {
		const index = oJobCatalog.index_history(this.data.latest);
		if (!index.ready || !Array.isArray(this.data.jobs) || !Array.isArray(this.data.older)) {
			this.error(<%=BTranslate::js('Unable to load latest backup points.')%>);
			return false;
		}
		const older = new Map();
		const uncertain = new Map();
		for (const source of this.data.older) {
			if (!source || source.type !== 'B' || source.jobstatus !== 'T') {
				continue;
			}
			const key = oJobCatalog.get_key(source.type, source.name, source.client, source.fileset);
			const id = Numbers.parse_non_negative_integer(source.jobid);
			if (key === null || id === null || id === 0) {
				continue;
			}
			if (typeof source.starttime !== 'string' ||
				source.starttime === '0000-00-00 00:00:00' ||
				!/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/.test(source.starttime)) {
				uncertain.set(key, 'unknown_chronology');
				continue;
			}
			const result = this.data.verification[id];
			if (!result || Numbers.parse_non_negative_integer(result.source_jobid) !== id ||
				(result.source_job_name && result.source_job_name !== source.name)) {
				uncertain.set(key, 'unknown_history');
				continue;
			}
			if (result.status === 'unknown' || result.load_error) {
				uncertain.set(key, result.load_error ? 'unknown_load' : 'unknown_procedure');
				continue;
			}
			if (!['passed', 'completed_with_warnings', 'failed'].includes(result.status)) {
				continue;
			}
			const result_id = Numbers.parse_non_negative_integer(result.result_jobid);
			if (result_id === null || result_id === 0) {
				uncertain.set(key, 'unknown_history');
				continue;
			}
			if (!older.has(key)) {
				older.set(key, []);
			}
			older.get(key).push({source: source, result: result, result_id: result_id});
		}
		const counts = {};
		for (const status of this.statuses) {
			counts[status] = 0;
		}
		const rows = [];
		let with_points = 0;
		let points_known = 0;
		let tested = 0;
		const unresolved = new Set(this.data.unresolved_names || []);
		for (const job of this.data.jobs) {
			const key = oJobCatalog.get_key(job.type, job.job, job.client, job.fileset);
			let point = oJobCatalog.get_latest(job, index);
			const id = point ? Numbers.parse_non_negative_integer(point.jobid) : null;
			const epoch = point ? Numbers.parse_non_negative_integer(point.starttime_epoch) : null;
			const valid = point && point.type === 'B' && point.jobstatus === 'T' &&
				id !== null && id > 0 && epoch !== null && epoch > 0 &&
				typeof point.starttime === 'string' &&
				/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/.test(point.starttime);
			let status = 'unknown';
			let result = null;
			let tested_id = null;
			let unknown_reason = null;
			let latest_known = false;
			if (point === null && key !== null) {
				status = 'no_points';
				points_known++;
			} else if (valid) {
				with_points++;
				points_known++;
				result = this.data.verification[id] || null;
				if (!this.data.history_error && result && !result.load_error &&
					Numbers.parse_non_negative_integer(result.source_jobid) === id &&
					(!result.source_job_name || result.source_job_name === job.job)) {
					if (['passed', 'completed_with_warnings', 'failed'].includes(result.status)) {
						status = {passed: 'latest_passed', completed_with_warnings: 'latest_warning',
							failed: 'latest_failed'}[result.status];
						tested++;
						tested_id = id;
					} else if (result.status === 'no_tests_found') {
						result = null;
					} else if (result.status === 'unknown') {
						unknown_reason = 'unknown_procedure';
					}
				} else if (result) {
					unknown_reason = result.status === 'unknown' ? 'unknown_procedure' : 'unknown_history';
				}
				if (!this.data.history_error && status === 'unknown' && !result) {
					const known = older.get(key) || [];
					const candidates = known.filter(entry =>
						entry.source.starttime < point.starttime ||
						(entry.source.starttime === point.starttime &&
							Numbers.parse_non_negative_integer(entry.source.jobid) < id));
					const chronology_uncertain = candidates.length < known.length;
					candidates.sort((a, b) => b.result_id - a.result_id);
					if (candidates.length) {
						status = 'older_tested';
						result = candidates[0].result;
						tested_id = Numbers.parse_non_negative_integer(candidates[0].source.jobid);
						latest_known = chronology_uncertain || uncertain.has(key) ||
							unresolved.has(job.job) || this.data.older_error;
					} else if (this.data.older_error) {
						unknown_reason = 'unknown_load';
					} else if (unresolved.has(job.job)) {
						unknown_reason = 'unknown_source';
					} else if (uncertain.has(key)) {
						unknown_reason = uncertain.get(key);
					} else if (chronology_uncertain) {
						unknown_reason = 'unknown_chronology';
					} else {
						status = 'no_tests';
					}
				}
				if (status === 'unknown' && !unknown_reason) {
					unknown_reason = this.data.history_error ? 'unknown_load' : 'unknown_history';
				}
			} else {
				unknown_reason = point && !valid ? 'unknown_chronology' : 'unknown_source';
			}
			counts[status]++;
			if (this.show_details) {
				rows.push({job: job.job, client: job.client, latest_id: valid ? id : null,
					latest_time: valid ? point.starttime : null, tested_id: tested_id,
					result: result, status: status, unknown_reason: unknown_reason,
					latest_known: latest_known});
			}
		}
		this.analysis = {counts: counts, rows: rows, with_points: with_points,
			points_known: points_known, tested: tested};
		return true;
	},
	render: function() {
		const total = this.data.jobs.length;
		const content = document.getElementById(this.ids.content);
		content.style.display = '';
		const chart_area = document.getElementById(this.ids.chart_area);
		chart_area.style.display = total ? '' : 'none';
		const no_jobs = document.getElementById(this.ids.no_jobs);
		no_jobs.style.display = total ? 'none' : '';
		const legend = document.getElementById(this.ids.legend);
		legend.style.display = total ? '' : 'none';
		const denominator = this.analysis.with_points;
		const percent = document.getElementById(this.ids.percent);
		percent.textContent = denominator && !this.data.history_error ?
			(100 * this.analysis.counts.latest_passed / denominator).toFixed(1) + '%' : '—';
		const fraction = document.getElementById(this.ids.fraction);
		fraction.textContent = this.data.history_error ? '—' :
			this.labels.fraction.replace('%d', this.analysis.counts.latest_passed).replace('%d', denominator);
		const total_count = document.getElementById(this.ids.total);
		total_count.textContent = total;
		const with_points = document.getElementById(this.ids.with_points);
		with_points.textContent = total === 0 || this.analysis.points_known ? denominator : '—';
		const tested = document.getElementById(this.ids.tested);
		tested.textContent = total === 0 || (this.analysis.points_known && !this.data.history_error) ?
			this.analysis.tested : '—';
		const scope = document.getElementById(this.ids.scope);
		scope.textContent = this.labels.scope.replace('%d', this.analysis.points_known).replace('%d', total);
		scope.style.display = total && this.analysis.points_known < total ? '' : 'none';
		const unconfirmed = document.getElementById(this.ids.unconfirmed);
		unconfirmed.textContent = this.labels.unconfirmed.replace('%d', this.data.unconfirmed);
		unconfirmed.style.display = this.data.unconfirmed ? '' : 'none';
		const history_error = document.getElementById(this.ids.history_error);
		history_error.style.display = this.data.history_error || this.data.older_error ? '' : 'none';
		if (this.show_details) {
			const details_link = document.getElementById(this.ids.details_link);
			details_link.style.display = total ? '' : 'none';
		}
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
			xaxis: {showLabels: false}, yaxis: {showLabels: false},
			pie: {show: true, explode: 0, sizeRatio: 0.8,
				labelFormatter: function(total, value) {
					const percent = 100 * value / total;
					return percent < 3 ? '' : percent.toFixed(1) + '%';
				}},
			legend: {show: false}, mouse: {track: false}
		});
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
		const modal = this.show_details ? document.getElementById(this.ids.modal) : null;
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
				topEnd: ['search'], bottomStart: ['info'], bottomEnd: ['paging']
			},
			columns: [
				{
					data: null,
					defaultContent: $('<button type="button" class="w3-button w3-blue"><i class="fa fa-angle-down"></i></button>').attr('aria-label', <%=BTranslate::js('Details')%>)[0].outerHTML,
					className: 'dtr-control', orderable: false, searchable: false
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
					data: 'latest_id',
					responsivePriority: 2,
					render: (data, type, row) => this.render_point(data, row.latest_time, type)
				},
				{
					data: 'tested_id',
					responsivePriority: 4,
					render: (data, type) => this.render_point(data, null, type)
				},
				{
					data: 'result',
					responsivePriority: 8,
					render: (data, type) => this.render_text(data ? data.test_name : null, type)
				},
				{
					data: 'result',
					responsivePriority: 10,
					render: (data, type) => this.render_method(data, type)
				},
				{
					data: 'result',
					responsivePriority: 11,
					render: (data, type) => this.render_scope(data, type)
				},
				{
					data: 'result',
					responsivePriority: 9,
					render: (data, type) => this.render_text(data ? data.endtime : null, type)
				},
				{
					data: 'result',
					responsivePriority: 5,
					render: (data, type, row) => this.render_result(data, type, row)
				},
				{
					data: 'status',
					name: 'status',
					responsivePriority: 2,
					render: (data, type, row) => this.render_status(data, type, row)
				}
			]
		});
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
		span.textContent = data || '—';
		return span;
	},
	render_point: function(id, time, type) {
		if (type === 'sort') {
			return id === null ? -1 : id;
		}
		if (type !== 'display') {
			return id === null ? '' : String(id);
		}
		const span = document.createElement('SPAN');
		span.textContent = id === null ? '—' : '#' + id;
		if (time) {
			span.appendChild(document.createTextNode(' · ' + time));
		}
		return span;
	},
	render_method: function(result, type) {
		if (!result) {
			return this.render_text(null, type);
		}
		const code = result ? result.method : null;
		const label = code === this.verification_codes.method_rules ? this.labels.method_rules :
			(code === this.verification_codes.method_verify ? this.labels.method_verify : this.labels.unknown);
		return this.render_text(label, type);
	},
	render_scope: function(result, type) {
		if (!result) {
			return this.render_text(null, type);
		}
		const code = result ? result.scope : null;
		const labels = {
			[this.verification_codes.scope_entire]: this.labels.scope_entire,
			[this.verification_codes.scope_paths]: this.labels.scope_paths,
			[this.verification_codes.scope_random]: this.labels.scope_random,
			[this.verification_codes.scope_single]: this.labels.scope_single
		};
		return this.render_text(labels[code] || this.labels.unknown, type);
	},
	render_result: function(result, type, row) {
		if (result && result.status === 'unknown') {
			return this.render_text(this.labels.unknown, type);
		}
		if (!result || !['passed', 'completed_with_warnings', 'failed'].includes(result.status)) {
			return this.render_text(null, type);
		}
		let label = this.labels[result.status];
		if (result.status === 'failed' && result.method === this.verification_codes.method_verify) {
			if (result.result_stage === 'restore') {
				label = this.labels.failed_restore;
			} else if (result.result_stage === 'verify') {
				label = this.labels.failed_verify;
			}
		}
		if (type !== 'display') {
			return label;
		}
		const span = document.createElement('SPAN');
		if (row && row.status === 'older_tested' && row.latest_known) {
			span.title = this.labels.latest_known;
		}
		const icon = document.createElement('I');
		icon.className = result.status === 'passed' ? 'fa-solid fa-circle-check w3-text-success' :
			(result.status === 'completed_with_warnings' ? 'fa-solid fa-triangle-exclamation w3-text-orange' :
				'fa-solid fa-circle-xmark w3-text-red');
		icon.setAttribute('aria-hidden', 'true');
		span.appendChild(icon);
		span.appendChild(document.createTextNode(' '));
		span.appendChild(document.createTextNode(label));
		const id = Numbers.parse_non_negative_integer(result.result_jobid);
		if (id !== null && id > 0) {
			span.appendChild(document.createTextNode(' · '));
			const node = this.job_view_allowed ? document.createElement('A') : document.createElement('SPAN');
			node.textContent = '#' + id;
			if (this.job_view_allowed) {
				node.href = this.job_view_url.replace('__BACULARIS_JOBID__', encodeURIComponent(String(id)));
			}
			span.appendChild(node);
		}
		return span;
	},
	render_status: function(status, type, row) {
		if (type === 'filter') {
			return status;
		}
		if (type !== 'display') {
			return this.labels[status];
		}
		const span = document.createElement('SPAN');
		if (status === 'unknown' && row && row.unknown_reason && this.labels[row.unknown_reason]) {
			span.title = this.labels[row.unknown_reason];
		}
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
	clear: function() {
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
window.oRestoreVerificationBox_<%=$this->ClientID%> = oRestoreVerificationBox_<%=$this->ClientID%>;
function show_restore_verification_error_<%=$this->ClientID%>(message) {
	oRestoreVerificationBox_<%=$this->ClientID%>.error(message);
}
function show_restore_verification_loader_<%=$this->ClientID%>(show) {
	const loader = document.getElementById(oRestoreVerificationBox_<%=$this->ClientID%>.ids.loader);
	loader.style.display = show ? '' : 'none';
}
$(function() {
	$(window).on('resize', function() {
		oRestoreVerificationBox_<%=$this->ClientID%>.draw_chart();
	});
});
</script>
