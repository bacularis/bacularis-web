<div id="<%=$this->ClientID%>"
	class="w3-card w3-border w3-display-container <%=$this->getCompact() ? 'w3-padding-small' : 'w3-padding'%>"
	data-portlet-loader-id="<%=$this->ClientID%>_loader"
	data-portlet-loader-func="show_backup_freshness_loader_<%=$this->ClientID%>"
	data-portlet-error-id="<%=$this->ClientID%>_error"
	data-portlet-error-func="show_backup_freshness_error_<%=$this->ClientID%>"
>
	<i id="<%=$this->ClientID%>_loader" class="fa-solid fa-sync fa-spin w3-large w3-text-green w3-display-topright w3-margin" style="display: none" aria-hidden="true"></i>
	<div style="padding-right: 40px">
		<com:TConditional Condition="$this->getShowHeader()">
			<prop:TrueTemplate>
				<h3>
					<%[ Backup freshness ]%>
					<a
						href="javascript:void(0);"
						class="w3-text-green w3-small"
						style="padding: 0 4px"
						title="<%[ Based on enabled backup jobs assigned to enabled clients and accessible to the current user. Freshness uses effective Job Settings and the scheduled time of the last successful execution. It does not verify backup recoverability. ]%> <%[ The percentage uses assessed jobs; the chart includes all eligible backup jobs. ]%>"
						aria-label="<%[ Based on enabled backup jobs assigned to enabled clients and accessible to the current user. Freshness uses effective Job Settings and the scheduled time of the last successful execution. It does not verify backup recoverability. ]%> <%[ The percentage uses assessed jobs; the chart includes all eligible backup jobs. ]%>"
						onclick="show_info(this.title);"
					>
						<i class="fas fa-info-circle" aria-hidden="true"></i>
					</a>
				</h3>
			</prop:TrueTemplate>
		</com:TConditional>
		<p class="w3-small"><%[ Backup jobs by freshness status ]%></p>
	</div>
	<p id="<%=$this->ClientID%>_error" class="w3-text-red" style="display: none" role="alert"></p>
	<div id="<%=$this->ClientID%>_disabled" class="w3-center w3-padding" style="display: <%=$this->getModule('web_config')->isJobFreshnessEnabled() ? 'none' : 'block'%>">
		<i class="fa fa-clock w3-xxlarge w3-text-green" aria-hidden="true"></i>
		<h4><%[ Set up backup freshness ]%></h4>
		<p><%[ Monitor the age of your backups and identify jobs that reach or exceed your recovery point objectives. ]%></p>
		<p class="w3-small"><%[ Configure global or individual freshness thresholds to get started. ]%></p>
		<com:TConditional Condition="$this->getApplicationSettingsAllowed()">
			<prop:TrueTemplate>
				<a class="w3-button w3-green" href="<%=$this->getFeaturesURL()%>"><%[ Configure job freshness ]%></a>
			</prop:TrueTemplate>
			<prop:FalseTemplate>
				<p class="w3-small"><%[ Contact your administrator to enable job freshness assessment. ]%></p>
			</prop:FalseTemplate>
		</com:TConditional>
	</div>
	<div id="<%=$this->ClientID%>_content" style="display: none">
		<div class="w3-row">
			<div id="<%=$this->ClientID%>_chart_area" class="w3-half w3-center">
				<div id="<%=$this->ClientID%>_chart" style="height: 190px"></div>
				<div class="w3-large">
					<strong id="<%=$this->ClientID%>_percentage"></strong>
				</div>
				<div class="w3-small"><%[ Within maximum age ]%></div>
				<div id="<%=$this->ClientID%>_assessed_label" class="w3-small"></div>
			</div>
			<div class="w3-half <%=$this->getCompact() ? 'w3-padding-small' : 'w3-padding'%>">
				<div id="<%=$this->ClientID%>_legend" style="width: fit-content; max-width: 100%"></div>
			</div>
		</div>
		<p id="<%=$this->ClientID%>_no_jobs" class="w3-center" style="display: none"><%[ No eligible backup jobs found. ]%></p>
		<div id="<%=$this->ClientID%>_no_thresholds" class="w3-center w3-small w3-padding" style="display: none">
			<p><%[ No freshness thresholds have been configured for eligible backup jobs. ]%></p>
			<com:TConditional Condition="$this->getApplicationSettingsAllowed()">
				<prop:TrueTemplate>
					<a href="<%=$this->getFeaturesURL()%>"><%[ Configure job freshness ]%></a>
				</prop:TrueTemplate>
				<prop:FalseTemplate>
					<p><%[ Contact your administrator to configure backup freshness thresholds. ]%></p>
				</prop:FalseTemplate>
			</com:TConditional>
		</div>
		<div class="w3-row w3-border-top w3-center <%=$this->getCompact() ? 'w3-padding-small' : 'w3-padding'%>">
			<div class="w3-third">
				<strong id="<%=$this->ClientID%>_total"></strong>
				<div class="w3-small"><%[ Total eligible backup jobs ]%></div>
			</div>
			<div class="w3-third">
				<strong id="<%=$this->ClientID%>_assessed"></strong>
				<div class="w3-small"><%[ Assessed jobs ]%></div>
			</div>
			<div class="w3-third">
				<strong id="<%=$this->ClientID%>_excluded"></strong>
				<div class="w3-small"><%[ Excluded backup jobs ]%></div>
			</div>
		</div>
		<p id="<%=$this->ClientID%>_unconfirmed" class="w3-small w3-text-grey" style="display: none"></p>
		<p id="<%=$this->ClientID%>_history_error" class="w3-small w3-text-red" style="display: none"></p>
		<com:TConditional Condition="$this->getShowDetails()">
			<prop:TrueTemplate>
				<div class="w3-border-top w3-center" style="padding-top: <%=$this->getCompact() ? '4px' : '8px'%>">
					<button id="<%=$this->ClientID%>_details_link" type="button" class="w3-button w3-green" onclick="oBackupFreshnessBox_<%=$this->ClientID%>.open_details('');"><%[ View freshness details ]%></button>
				</div>
			</prop:TrueTemplate>
		</com:TConditional>
	</div>
	<com:TConditional Condition="$this->getShowDetails()">
		<prop:TrueTemplate>
			<div id="<%=$this->ClientID%>_modal" class="w3-modal">
				<div class="w3-modal-content w3-animate-top w3-card-4" style="width: 90%; max-width: 1200px">
					<header class="w3-container w3-green">
						<span
							class="w3-button w3-display-topright"
							role="button"
							tabindex="0"
							onclick="oBackupFreshnessBox_<%=$this->ClientID%>.close_details();"
							onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); oBackupFreshnessBox_<%=$this->ClientID%>.close_details(); }"
							aria-label="<%[ Close ]%>"
						>&times;</span>
						<h2><%[ Backup freshness details ]%></h2>
					</header>
					<div class="w3-container w3-padding">
						<p id="<%=$this->ClientID%>_details_notice" class="w3-small" style="display: none"></p>
						<table id="<%=$this->ClientID%>_table" class="display w3-table w3-striped w3-hoverable w3-margin-bottom" style="width: 100%">
							<thead>
								<tr>
									<th></th>
									<th><%[ Job ]%></th>
									<th><%[ Client ]%></th>
									<th><%[ Backup age ]%></th>
									<th><%[ RPO ]%></th>
									<th title="<%[ RPO usage is the share of maximum age consumed since the scheduled time of the last successful execution. It does not measure a recoverable data point. ]%>"><%[ RPO usage ]%></th>
									<th><%[ Status ]%></th>
									<th><%[ Settings ]%></th>
								</tr>
							</thead>
						</table>
						<div id="<%=$this->ClientID%>_filter" style="display: none">
							<label for="<%=$this->ClientID%>_category_filter"><%[ Freshness status ]%>:</label>
							<select id="<%=$this->ClientID%>_category_filter" class="dt-select">
								<option value=""><%[ All ]%></option>
								<option value="fresh"><%[ Fresh ]%></option>
								<option value="notice"><%[ Notice ]%></option>
								<option value="warning"><%[ Warning ]%></option>
								<option value="overdue"><%[ Overdue ]%></option>
								<option value="no_successful_job"><%[ No successful job ]%></option>
								<option value="not_assessed"><%[ Not assessed ]%></option>
								<option value="unknown"><%[ Unknown ]%></option>
							</select>
						</div>
					</div>
					<footer class="w3-container w3-center">
						<button type="button" class="w3-button w3-green w3-section" onclick="oBackupFreshnessBox_<%=$this->ClientID%>.close_details();">
							<i class="fas fa-times"></i> &nbsp;<%[ Close ]%>
						</button>
					</footer>
				</div>
			</div>
		</prop:TrueTemplate>
	</com:TConditional>
	<com:TConditional Condition="$this->getShowDetails() && $this->getSettingsEditorAllowed()">
		<prop:TrueTemplate>
			<com:Bacularis.Web.Portlets.JobSettingsEditor ID="JobSettingsEditor" />
		</prop:TrueTemplate>
	</com:TConditional>
</div>
<script>
const oBackupFreshnessBox_<%=$this->ClientID%> = {
	ids: {
		root: '<%=$this->ClientID%>',
		loader: '<%=$this->ClientID%>_loader',
		error: '<%=$this->ClientID%>_error',
		disabled: '<%=$this->ClientID%>_disabled',
		content: '<%=$this->ClientID%>_content',
		chart_area: '<%=$this->ClientID%>_chart_area',
		chart: '<%=$this->ClientID%>_chart',
		legend: '<%=$this->ClientID%>_legend',
		percentage: '<%=$this->ClientID%>_percentage',
		assessed_label: '<%=$this->ClientID%>_assessed_label',
		total: '<%=$this->ClientID%>_total',
		assessed: '<%=$this->ClientID%>_assessed',
		excluded: '<%=$this->ClientID%>_excluded',
		unconfirmed: '<%=$this->ClientID%>_unconfirmed',
		history_error: '<%=$this->ClientID%>_history_error',
		no_jobs: '<%=$this->ClientID%>_no_jobs',
		no_thresholds: '<%=$this->ClientID%>_no_thresholds',
		details_link: '<%=$this->ClientID%>_details_link',
		modal: '<%=$this->ClientID%>_modal',
		table: '<%=$this->ClientID%>_table',
		filter: '<%=$this->ClientID%>_filter',
		filter_host: '<%=$this->ClientID%>_filter_host',
		category_filter: '<%=$this->ClientID%>_category_filter',
		details_notice: '<%=$this->ClientID%>_details_notice'
	},
	labels: {
		fresh: <%=BTranslate::js('Fresh')%>,
		notice: <%=BTranslate::js('Notice')%>,
		warning: <%=BTranslate::js('Warning')%>,
		overdue: <%=BTranslate::js('Overdue')%>,
		no_successful_job: <%=BTranslate::js('No successful job')%>,
		not_assessed: <%=BTranslate::js('Not assessed')%>,
		unknown: <%=BTranslate::js('Unknown')%>,
		second: [<%=BTranslate::js('second')%>, <%=BTranslate::js('seconds')%>],
		minute: [<%=BTranslate::js('minute')%>, <%=BTranslate::js('minutes')%>],
		hour: [<%=BTranslate::js('hour')%>, <%=BTranslate::js('hours')%>],
		day: [<%=BTranslate::js('day')%>, <%=BTranslate::js('days')%>],
		time_ago: <%=BTranslate::js('%time ago')%>,
		within_assessed: <%=BTranslate::js('%d of %d assessed jobs')%>,
		assessed_of: <%=BTranslate::js('%d of %d')%>,
		unconfirmed: <%=BTranslate::js('Eligibility could not be confirmed for %d backup jobs because client data is unavailable.')%>,
		history_error: <%=BTranslate::js('Latest successful job history is unavailable; affected assessments are Unknown.')%>,
		settings_error: <%=BTranslate::js('Job Settings could not be read; affected assessments are Unknown.')%>,
		context_changed: <%=BTranslate::js('API host or Director changed. Reload this page.')%>,
		details_limited: <%=BTranslate::js('Showing %d of %d backup jobs.')%>,
		no_success: <%=BTranslate::js('No successful execution found in the available job history.')%>,
		unknown_reason: <%=BTranslate::js('A reliable freshness assessment is unavailable.')%>,
		usage_help: <%=BTranslate::js('RPO usage is the share of maximum age consumed since the scheduled time of the last successful execution. It does not measure a recoverable data point.')%>,
		job_settings: <%=BTranslate::js('Job settings')%>
	},
	colors: {
		fresh: 'w3-success',
		notice: 'w3-yellow',
		warning: 'w3-orange',
		overdue: 'w3-red',
		no_successful_job: '',
		not_assessed: 'w3-light-grey',
		unknown: 'w3-dark-grey'
	},
	dark_red: '#9b1c31',
	show_details: <%=$this->getShowDetails() ? 'true' : 'false'%>,
	max_items: <%=$this->getMaxItems()%>,
	freshness_enabled: <%=$this->getModule('web_config')->isJobFreshnessEnabled() ? 'true' : 'false'%>,
	initial_context: <%=$this->getInitialContextJSON()%>,
	editor_id: '<%=($this->getShowDetails() && $this->getSettingsEditorAllowed()) ? $this->JobSettingsEditor->ClientID : ''%>',
	data: null,
	analysis: null,
	graph: null,
	table: null,
	update_cb: function(data) {
		oBackupFreshnessBox_<%=$this->ClientID%>.update(data);
	},
	update: function(data) {
		const disabled = document.getElementById(this.ids.disabled);
		disabled.style.display = data.disabled ? '' : 'none';
		if (data.disabled) {
			this.clear(true);
			return;
		}
		if (!data.context || data.context.host !== this.initial_context.host ||
			data.context.director !== this.initial_context.director) {
			this.error(this.labels.context_changed);
			return;
		}
		this.data = data;
		this.analyze();
		this.render();
	},
	analyze: function() {
		const index = oJobCatalog.index_history(this.data.history);
		const now = oJobFreshness.get_local_time_epoch();
		const counts = {};
		for (const status of Object.values(oJobFreshness.statuses)) {
			counts[status] = 0;
		}
		const rows = [];
		for (const job of this.data.jobs) {
			const latest = oJobCatalog.get_latest(job, index);
			const result = oJobFreshness.assess(latest, job.settings, now);
			counts[result.status]++;
			if (this.show_details) {
				rows.push({
					job: job.job,
					client: job.client,
					age: result.age,
					rpo: job.settings ? Numbers.parse_non_negative_integer(job.settings.freshness_max_age) : null,
					usage: result.usage,
					status: result.status,
					joberrors: latest && typeof latest === 'object' ? Numbers.parse_non_negative_integer(latest.joberrors) : null
				});
			}
		}
		const assessed = counts.fresh + counts.notice + counts.warning +
			counts.overdue + counts.no_successful_job;
		const within = counts.fresh + counts.notice + counts.warning;
		this.analysis = {
			counts: counts,
			assessed: assessed,
			percentage: assessed > 0 ? within * 100 / assessed : null,
			rows: rows,
			history_ready: index.ready
		};
	},
	render: function() {
		const content = document.getElementById(this.ids.content);
		content.style.display = '';
		const total = this.data.jobs.length;
		const chart_area = document.getElementById(this.ids.chart_area);
		chart_area.style.display = total ? '' : 'none';
		const no_jobs = document.getElementById(this.ids.no_jobs);
		no_jobs.style.display = total ? 'none' : '';
		const no_thresholds = document.getElementById(this.ids.no_thresholds);
		no_thresholds.style.display = total > 0 && this.analysis.history_ready &&
			!this.data.settings_error && this.analysis.counts.not_assessed === total ? '' : 'none';
		const legend = document.getElementById(this.ids.legend);
		legend.style.display = total ? '' : 'none';
		if (this.show_details) {
			const details_link = document.getElementById(this.ids.details_link);
			details_link.style.display = total ? '' : 'none';
		}
		const percentage = document.getElementById(this.ids.percentage);
		percentage.textContent = this.analysis.percentage === null ? '—' : this.analysis.percentage.toFixed(1) + '%';
		const assessed_label = document.getElementById(this.ids.assessed_label);
		const within = this.analysis.counts.fresh + this.analysis.counts.notice + this.analysis.counts.warning;
		assessed_label.textContent = this.labels.within_assessed.replace('%d', within).replace('%d', this.analysis.assessed);
		const total_count = document.getElementById(this.ids.total);
		total_count.textContent = total;
		const assessed_count = document.getElementById(this.ids.assessed);
		assessed_count.textContent = this.labels.assessed_of.replace('%d', this.analysis.assessed).replace('%d', total);
		const excluded_count = document.getElementById(this.ids.excluded);
		excluded_count.textContent = this.data.excluded;
		const unconfirmed = document.getElementById(this.ids.unconfirmed);
		unconfirmed.textContent = this.labels.unconfirmed.replace('%d', this.data.unconfirmed);
		unconfirmed.style.display = this.data.unconfirmed ? '' : 'none';
		const history_error = document.getElementById(this.ids.history_error);
		const warnings = [];
		if (total && !this.analysis.history_ready) {
			warnings.push(this.labels.history_error);
		}
		if (this.data.settings_error) {
			warnings.push(this.labels.settings_error);
		}
		history_error.textContent = warnings.join(' ');
		history_error.style.display = warnings.length ? '' : 'none';
		this.render_legend();
		this.draw_chart();
		this.set_details();
	},
	render_legend: function() {
		const legend = document.getElementById(this.ids.legend);
		legend.textContent = '';
		for (const status of Object.values(oJobFreshness.statuses)) {
			const row = document.createElement('DIV');
			row.className = 'w3-padding-small';
			row.style.display = 'flex';
			row.style.gap = '6px';
			const swatch = document.createElement('SPAN');
			swatch.className = 'w3-col ' + this.colors[status];
			if (status === oJobFreshness.statuses.no_successful_job) {
				swatch.style.backgroundColor = this.dark_red;
			}
			swatch.style.width = '12px';
			swatch.style.height = '12px';
			swatch.style.flex = '0 0 12px';
			swatch.style.marginTop = '5px';
			swatch.setAttribute('aria-hidden', 'true');
			const label = document.createElement(this.show_details ? 'BUTTON' : 'SPAN');
			label.style.display = 'flex';
			label.style.flex = '1';
			label.style.justifyContent = 'space-between';
			label.style.gap = '8px';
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
			count.style.flexShrink = '0';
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
		if (!this.data || this.data.jobs.length === 0 || !$(root).is(':visible') || chart.clientWidth === 0) {
			return;
		}
		const series = [];
		const swatches = document.getElementById(this.ids.legend).querySelectorAll('span.w3-col');
		Object.values(oJobFreshness.statuses).forEach((status, index) => {
			const count = this.analysis.counts[status];
			if (count > 0) {
				const color = window.getComputedStyle(swatches[index]).backgroundColor;
				series.push({data: [[0, count]], color: color});
			}
		});
		this.graph = Flotr.draw(chart, series, {
			HtmlText: false,
			fontColor: window.getComputedStyle(root).color,
			grid: {verticalLines: false, horizontalLines: false, outlineWidth: 0},
			xaxis: {showLabels: false},
			yaxis: {showLabels: false},
			pie: {
				show: true,
				explode: 0,
				sizeRatio: 0.8,
				labelFormatter: function(total, value) {
					return (100 * value / total).toFixed(1) + '%';
				}
			},
			legend: {show: false},
			mouse: {track: false}
		});
	},
	format_period: function(seconds, approximate) {
		if (!Number.isSafeInteger(seconds) || seconds < 0) {
			return '—';
		}
		const period = Units.format_time_period(seconds, null, approximate);
		const amount = approximate ? Math.trunc(period.value) : period.value;
		const forms = this.labels[period.format];
		return forms ? amount + ' ' + forms[amount === 1 ? 0 : 1] : '—';
	},
	format_age: function(age) {
		const period = this.format_period(age, true);
		return period === '—' ? period : this.labels.time_ago.replace('%time', period);
	},
	set_details: function() {
		if (!this.show_details) {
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
		if (!this.table) {
			this.set_table();
		} else {
			this.table.columns.adjust().responsive.recalc();
		}
		const filter = document.getElementById(this.ids.category_filter);
		filter.value = status;
		this.apply_filter();
	},
	close_details: function() {
		const modal = document.getElementById(this.ids.modal);
		if (modal) {
			modal.style.display = 'none';
		}
	},
	apply_filter: function() {
		const filter = document.getElementById(this.ids.category_filter);
		const value = filter.value;
		const search = value ? '^' + value + '$' : '';
		this.table.column('status:name').search(search, true, false).draw();
	},
	set_table: function() {
		this.table = $('#' + this.ids.table).DataTable({
			data: this.details,
			deferRender: true,
			autoWidth: false,
			responsive: {
				details: {
					type: 'column',
					display: DataTable.Responsive.display.childRow,
					renderer: DataTable.Responsive.renderer.listHiddenNodes(),
					target: 0
				}
			},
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
					responsivePriority: 4,
					render: (data, type) => this.render_text(data, type)
				},
				{
					data: 'age',
					responsivePriority: 2,
					render: (data, type) => type === 'sort' ? (data === null ? -1 : data) : this.format_age(data)
				},
				{
					data: 'rpo',
					responsivePriority: 5,
					render: (data, type) => type === 'sort' ? (data === null ? -1 : data) : this.format_period(data, false)
				},
				{
					data: 'usage',
					className: 'dt-left',
					responsivePriority: 6,
					render: (data, type, row) => this.render_usage(data, type, row)
				},
				{
					data: 'status',
					name: 'status',
					responsivePriority: 3,
					render: (data, type, row) => this.render_status(data, type, row)
				},
				{
					data: 'job',
					className: 'dt-center',
					responsivePriority: 7,
					visible: Boolean(this.editor_id),
					orderable: false,
					searchable: false,
					render: (data, type) => this.render_settings(data, type)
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
			return data;
		}
		const text = document.createElement('SPAN');
		text.textContent = data;
		return text;
	},
	render_status: function(status, type, row) {
		if (type === 'filter') {
			return status;
		}
		if (type !== 'display') {
			return this.labels[status];
		}
		const label = document.createElement('SPAN');
		const marker = document.createElement('SPAN');
		marker.className = 'w3-circle ' + this.colors[status];
		if (status === oJobFreshness.statuses.no_successful_job) {
			marker.style.backgroundColor = this.dark_red;
		}
		marker.style.display = 'inline-block';
		marker.style.width = '10px';
		marker.style.height = '10px';
		marker.style.marginRight = '6px';
		marker.setAttribute('aria-hidden', 'true');
		label.appendChild(marker);
		label.appendChild(document.createTextNode(this.labels[status]));
		if (status === 'no_successful_job') {
			label.title = this.labels.no_success;
		} else if (status === 'unknown') {
			label.title = this.labels.unknown_reason;
		}
		if (row.joberrors > 0) {
			label.title += (label.title ? '\n' : '') + <%=BTranslate::js('Last successful job completed with warnings.')%> + ' ' + row.joberrors;
		}
		return label;
	},
	render_usage: function(usage, type, row) {
		if (usage === null) {
			return type === 'sort' ? -1 : '—';
		}
		if (type !== 'display') {
			return usage;
		}
		const container = document.createElement('DIV');
		container.title = this.labels.usage_help;
		const text = document.createElement('SPAN');
		text.textContent = usage.toFixed(1) + '%';
		const track = document.createElement('DIV');
		track.className = 'w3-light-grey';
		track.style.width = '90px';
		track.style.height = '5px';
		const fill = document.createElement('DIV');
		fill.className = this.colors[row.status];
		if (row.status === oJobFreshness.statuses.no_successful_job) {
			fill.style.backgroundColor = this.dark_red;
		}
		fill.style.width = Math.min(100, Math.max(0, usage)) + '%';
		fill.style.height = '5px';
		track.appendChild(fill);
		container.appendChild(text);
		container.appendChild(track);
		return container;
	},
	render_settings: function(job, type) {
		if (type !== 'display' || !this.editor_id) {
			return '';
		}
		const button = document.createElement('BUTTON');
		button.type = 'button';
		button.className = 'pointer';
		button.style.border = '0';
		button.style.background = 'transparent';
		button.style.color = 'inherit';
		button.title = this.labels.job_settings;
		button.setAttribute('aria-label', this.labels.job_settings);
		const icon = document.createElement('I');
		icon.className = 'fa fa-cog';
		icon.setAttribute('aria-hidden', 'true');
		button.appendChild(icon);
		button.addEventListener('click', (event) => {
			event.stopPropagation();
			const editor = window['oJobSettingsEditor_' + this.editor_id];
			if (editor) {
				editor.open(job);
			}
		});
		return button;
	},
	clear: function(close_modal) {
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
		if (close_modal) {
			this.close_details();
		}
	},
	error: function(message) {
		this.clear(true);
		const disabled = document.getElementById(this.ids.disabled);
		disabled.style.display = 'none';
		const error = document.getElementById(this.ids.error);
		error.textContent = message;
		error.style.display = '';
	}
};
window.oBackupFreshnessBox_<%=$this->ClientID%> = oBackupFreshnessBox_<%=$this->ClientID%>;
function show_backup_freshness_error_<%=$this->ClientID%>(message) {
	oBackupFreshnessBox_<%=$this->ClientID%>.error(message);
}
function show_backup_freshness_loader_<%=$this->ClientID%>(show) {
	if (!oBackupFreshnessBox_<%=$this->ClientID%>.freshness_enabled) {
		return;
	}
	const loader = document.getElementById(oBackupFreshnessBox_<%=$this->ClientID%>.ids.loader);
	loader.style.display = show ? '' : 'none';
}
$(function() {
	$(window).on('resize', function() {
		oBackupFreshnessBox_<%=$this->ClientID%>.draw_chart();
	});
	const editor_id = oBackupFreshnessBox_<%=$this->ClientID%>.editor_id;
	if (editor_id) {
		const editor = window['oJobSettingsEditor_' + editor_id];
		const editor_window = document.getElementById('job_settings_window_' + editor_id);
		if (editor_window) {
			editor_window.style.zIndex = '4';
		}
		if (editor) {
			editor.on_saved = function(context) {
				const box = oBackupFreshnessBox_<%=$this->ClientID%>;
				if (context && box.initial_context.host === context.host &&
					box.initial_context.director === context.director) {
					oBacularisPortletData.load_after_current(box.ids.root);
				}
			};
		}
	}
});
</script>
