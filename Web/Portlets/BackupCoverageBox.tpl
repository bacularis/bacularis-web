<div id="<%=$this->ClientID%>"
	class="w3-card w3-border w3-display-container <%=$this->getCompact() ? 'w3-padding-small' : 'w3-padding'%>"
	data-portlet-loader-id="<%=$this->ClientID%>_loader"
	data-portlet-error-id="<%=$this->ClientID%>_error"
	data-portlet-error-func="show_backup_coverage_error_<%=$this->ClientID%>"
>
	<i id="<%=$this->ClientID%>_loader" class="fa-solid fa-sync fa-spin w3-large w3-text-green w3-display-topright w3-margin" style="display: none" aria-hidden="true"></i>
	<div style="padding-right: 40px">
		<com:TConditional Condition="$this->getShowHeader()">
			<prop:TrueTemplate>
				<h3>
					<%[ Backup coverage ]%>
					<a
						href="javascript:void(0);"
						class="w3-text-green w3-small"
						style="padding: 0 4px"
						title="<%[ This overview shows backup job configuration, not backup success or recoverability. Clients without backup jobs may be intended for restore operations only. ]%>"
						aria-label="<%[ This overview shows backup job configuration, not backup success or recoverability. Clients without backup jobs may be intended for restore operations only. ]%>"
						onclick="show_info(this.title);"
					>
						<i class="fas fa-info-circle" aria-hidden="true"></i>
					</a>
				</h3>
			</prop:TrueTemplate>
		</com:TConditional>
		<p class="w3-small"><%[ Clients by backup job configuration ]%></p>
		<p class="w3-small w3-text-grey"><%[ Based on clients and backup jobs accessible to the current user. ]%></p>
	</div>
	<p id="<%=$this->ClientID%>_error" class="w3-text-red" style="display: none" role="alert"></p>
	<div id="<%=$this->ClientID%>_content" style="display: none">
		<div class="w3-row">
			<div id="<%=$this->ClientID%>_chart_area" class="w3-half w3-center">
				<div id="<%=$this->ClientID%>_chart" style="height: 190px"></div>
				<div class="w3-large">
					<strong id="<%=$this->ClientID%>_percentage"></strong>%
				</div>
				<div id="<%=$this->ClientID%>_coverage_label" class="w3-small"></div>
			</div>
			<div class="w3-half <%=$this->getCompact() ? 'w3-padding-small' : 'w3-padding'%>">
				<div class="w3-row w3-padding-small">
					<span
						id="<%=$this->ClientID%>_category_color_<%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['enabled_client_enabled_jobs']%>"
						class="w3-col w3-success"
						style="width: 12px; height: 12px; margin-top: 5px; margin-right: 6px"
						title="<%[ Enabled clients with enabled backup jobs ]%>"
						aria-hidden="true"
					></span>
					<span class="w3-rest">
						<%[ Enabled clients with enabled backup jobs ]%>
						<strong id="<%=$this->ClientID%>_category_<%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['enabled_client_enabled_jobs']%>" class="w3-right"></strong>
					</span>
				</div>
				<div class="w3-row w3-padding-small">
					<span
						id="<%=$this->ClientID%>_category_color_<%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['disabled_client_enabled_jobs']%>"
						class="w3-col w3-orange"
						style="width: 12px; height: 12px; margin-top: 5px; margin-right: 6px"
						title="<%[ Disabled clients with enabled backup jobs ]%>"
						aria-hidden="true"
					></span>
					<span class="w3-rest">
						<%[ Disabled clients with enabled backup jobs ]%>
						<strong id="<%=$this->ClientID%>_category_<%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['disabled_client_enabled_jobs']%>" class="w3-right"></strong>
					</span>
				</div>
				<div class="w3-row w3-padding-small">
					<span
						id="<%=$this->ClientID%>_category_color_<%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['client_only_disabled_jobs']%>"
						class="w3-col w3-yellow"
						style="width: 12px; height: 12px; margin-top: 5px; margin-right: 6px"
						title="<%[ Clients with only disabled backup jobs ]%>"
						aria-hidden="true"
					></span>
					<span class="w3-rest">
						<%[ Clients with only disabled backup jobs ]%>
						<strong id="<%=$this->ClientID%>_category_<%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['client_only_disabled_jobs']%>" class="w3-right"></strong>
					</span>
				</div>
				<div class="w3-row w3-padding-small">
					<span
						id="<%=$this->ClientID%>_category_color_<%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['client_no_backup']%>"
						class="w3-col w3-red"
						style="width: 12px; height: 12px; margin-top: 5px; margin-right: 6px"
						title="<%[ Clients without backup jobs ]%>"
						aria-hidden="true"
					></span>
					<span class="w3-rest">
						<%[ Clients without backup jobs ]%>
						<strong id="<%=$this->ClientID%>_category_<%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['client_no_backup']%>" class="w3-right"></strong>
					</span>
				</div>
			</div>
		</div>
		<p id="<%=$this->ClientID%>_no_clients" class="w3-center" style="display: none"><%[ No clients found. ]%></p>
		<div class="w3-row w3-border-top w3-center <%=$this->getCompact() ? 'w3-padding-small' : 'w3-padding'%>">
			<div class="w3-third">
				<strong id="<%=$this->ClientID%>_total_clients"></strong>
				<div class="w3-small"><%[ Total clients ]%></div>
			</div>
			<div class="w3-third">
				<strong id="<%=$this->ClientID%>_total_jobs"></strong>
				<div class="w3-small"><%[ Configured backup jobs ]%></div>
			</div>
			<div class="w3-third">
				<strong id="<%=$this->ClientID%>_enabled_jobs"></strong>
				<div class="w3-small"><%[ Enabled backup jobs ]%></div>
			</div>
		</div>
		<com:TConditional Condition="$this->getShowDetails()">
			<prop:TrueTemplate>
				<div class="w3-border-top w3-center" style="padding-top: <%=$this->getCompact() ? '4px' : '8px'%>">
					<button type="button" class="w3-button w3-green" onclick="oBackupCoverageBox_<%=$this->ClientID%>.open_details();"><%[ View coverage details ]%></button>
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
							onclick="oBackupCoverageBox_<%=$this->ClientID%>.close_details();"
							onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); oBackupCoverageBox_<%=$this->ClientID%>.close_details(); }"
							aria-label="<%[ Close ]%>"
						>&times;</span>
						<h2><%[ Backup coverage details ]%></h2>
					</header>
					<div class="w3-container w3-padding">
						<p id="<%=$this->ClientID%>_details_notice" class="w3-small" style="display: none"></p>
						<table id="<%=$this->ClientID%>_table" class="display w3-table w3-striped w3-hoverable w3-margin-bottom" style="width: 100%">
							<thead>
								<tr>
									<th></th>
									<th><%[ Client ]%></th>
									<th><%[ Enabled ]%></th>
									<th><%[ Backup jobs ]%></th>
									<th><%[ Enabled jobs ]%></th>
									<com:TConditional Condition="$this->getClientViewAllowed()">
										<prop:TrueTemplate>
											<th><%[ Actions ]%></th>
										</prop:TrueTemplate>
									</com:TConditional>
									<th><%[ Client category ]%></th>
								</tr>
							</thead>
						</table>
						<div id="<%=$this->ClientID%>_filter" style="display: none">
							<label for="<%=$this->ClientID%>_category_filter"><%[ Client category ]%>:</label>
							<select id="<%=$this->ClientID%>_category_filter" class="dt-select">
								<option value=""><%[ All clients ]%></option>
								<option value="<%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['enabled_client_enabled_jobs']%>"><%[ Enabled clients with enabled backup jobs ]%></option>
								<option value="<%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['disabled_client_enabled_jobs']%>"><%[ Disabled clients with enabled backup jobs ]%></option>
								<option value="<%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['client_only_disabled_jobs']%>"><%[ Clients with only disabled backup jobs ]%></option>
								<option value="<%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['client_no_backup']%>"><%[ Clients without backup jobs ]%></option>
							</select>
						</div>
					</div>
					<footer class="w3-container w3-center">
						<button type="button" class="w3-button w3-green w3-section" onclick="oBackupCoverageBox_<%=$this->ClientID%>.close_details();">
							<i class="fas fa-times"></i> &nbsp;<%[ Close ]%>
						</button>
					</footer>
				</div>
			</div>
		</prop:TrueTemplate>
	</com:TConditional>
</div>
<script>
const oBackupCoverageBox_<%=$this->ClientID%> = {
	ids: {
		root: '<%=$this->ClientID%>',
		content: '<%=$this->ClientID%>_content',
		error: '<%=$this->ClientID%>_error',
		category_counter_prefix: '<%=$this->ClientID%>_category_',
		category_color_prefix: '<%=$this->ClientID%>_category_color_',
		chart_area: '<%=$this->ClientID%>_chart_area',
		chart: '<%=$this->ClientID%>_chart',
		percentage: '<%=$this->ClientID%>_percentage',
		coverage_label: '<%=$this->ClientID%>_coverage_label',
		no_clients: '<%=$this->ClientID%>_no_clients',
		total_clients: '<%=$this->ClientID%>_total_clients',
		total_jobs: '<%=$this->ClientID%>_total_jobs',
		enabled_jobs: '<%=$this->ClientID%>_enabled_jobs',
		modal: '<%=$this->ClientID%>_modal',
		table: '<%=$this->ClientID%>_table',
		filter: '<%=$this->ClientID%>_filter',
		filter_host: '<%=$this->ClientID%>_filter_host',
		category_filter: '<%=$this->ClientID%>_category_filter',
		details_notice: '<%=$this->ClientID%>_details_notice'
	},
	categories: {
		enabled_client_enabled_jobs: <%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['enabled_client_enabled_jobs']%>,
		disabled_client_enabled_jobs: <%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['disabled_client_enabled_jobs']%>,
		client_only_disabled_jobs: <%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['client_only_disabled_jobs']%>,
		client_no_backup: <%=\Bacularis\Web\Portlets\BackupCoverageBox::CATEGORIES['client_no_backup']%>
	},
	show_details: <%=$this->getShowDetails() ? 'true' : 'false'%>,
	client_view_allowed: <%=$this->getClientViewAllowed() ? 'true' : 'false'%>,
	client_view_url: <%=$this->getClientViewURLTemplateJSON()%>,
	client_view_fallback_url: <%=$this->getClientViewURLTemplateJSON(true)%>,
	data: null,
	graph: null,
	table: null,
	legend_ready: false,
	update_cb: function(data) {
		oBackupCoverageBox_<%=$this->ClientID%>.update(data);
	},
	update: function(data) {
		this.data = data;
		const root = document.getElementById(this.ids.root);
		const content = document.getElementById(this.ids.content);
		if (!root || !content) {
			return;
		}
		this.set_categories(data);
		this.set_legend_actions();
		this.set_totals(data);
		this.set_details(data);
		content.style.display = '';
		this.draw_chart();
	},
	set_categories: function(data) {
		const cats = Object.values(this.categories);
		for (const cat_id of cats) {
			const counter = document.getElementById(this.ids.category_counter_prefix + cat_id);
			counter.textContent = data.categories[cat_id];
		}
	},
	set_legend_actions: function() {
		if (!this.show_details || this.legend_ready) {
			return;
		}
		for (const category of Object.values(this.categories)) {
			const counter = document.getElementById(this.ids.category_counter_prefix + category);
			const label = counter.parentElement;
			label.setAttribute('role', 'button');
			label.tabIndex = 0;
			label.style.cursor = 'pointer';
			label.addEventListener('click', () => this.open_details(String(category)));
			label.addEventListener('keydown', (event) => {
				if (event.key === 'Enter' || event.key === ' ') {
					event.preventDefault();
					this.open_details(String(category));
				}
			});
		}
		this.legend_ready = true;
	},
	set_totals: function(data) {
		const has_clients = data.total_clients > 0;
		const chart_area = document.getElementById(this.ids.chart_area);
		chart_area.style.display = has_clients ? '' : 'none';
		const no_clients = document.getElementById(this.ids.no_clients);
		no_clients.style.display = has_clients ? 'none' : '';
		const percentage = document.getElementById(this.ids.percentage);
		percentage.textContent = has_clients ? data.percentage : '';
		const coverage_label = document.getElementById(this.ids.coverage_label);
		coverage_label.textContent = has_clients ? data.coverage_label : '';
		const total_clients = document.getElementById(this.ids.total_clients);
		total_clients.textContent = data.total_clients;
		const total_jobs = document.getElementById(this.ids.total_jobs);
		total_jobs.textContent = data.total_jobs;
		const enabled_jobs = document.getElementById(this.ids.enabled_jobs);
		enabled_jobs.textContent = data.enabled_jobs;
	},
	set_details: function(data) {
		if (!this.show_details) {
			return;
		}
		const notice = document.getElementById(this.ids.details_notice);
		notice.textContent = data.details_notice || '';
		notice.style.display = data.details_notice ? '' : 'none';
		if (this.table) {
			this.table.clear().rows.add(data.details).draw();
		}
	},
	clear: function() {
		this.data = null;
		const content = document.getElementById(this.ids.content);
		if (content) {
			content.style.display = 'none';
		}
		const chart = document.getElementById(this.ids.chart);
		if (this.graph) {
			this.graph.destroy();
			this.graph = null;
		}
		if (chart) {
			chart.textContent = '';
		}
		if (this.table) {
			this.table.clear().draw();
		}
		this.close_details();
	},
	error: function(message) {
		this.clear();
		const error = document.getElementById(this.ids.error);
		if (error) {
			error.textContent = message;
			error.style.display = '';
		}
	},
	draw_chart: function() {
		const chart = document.getElementById(this.ids.chart);
		const root = document.getElementById(this.ids.root);
		if (this.graph) {
			this.graph.destroy();
			this.graph = null;
		}
		if (chart) {
			chart.textContent = '';
		}
		if (!chart || !root || !this.data || this.data.total_clients === 0 || !$(root).is(':visible') || chart.clientWidth === 0) {
			return;
		}
		const series = [];
		const cats = Object.values(this.categories);
		for (const cat_id of cats) {
			const count = this.data.categories[cat_id];
			if (count > 0) {
				const swatch = document.getElementById(this.ids.category_color_prefix + cat_id);
				const color = window.getComputedStyle(swatch).backgroundColor;
				series.push({data: [[0, count]], color: color});
			}
		}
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
	open_details: function(category) {
		if (!this.show_details || !this.data) {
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
		filter.value = category || '';
		this.apply_category_filter();
	},
	close_details: function() {
		const modal = document.getElementById(this.ids.modal);
		if (modal) {
			modal.style.display = 'none';
		}
	},
	set_table: function() {
		const columns = [
			{
				data: null,
				defaultContent: $('<button type="button" class="w3-button w3-blue"><i class="fa fa-angle-down"></i></button>').attr('aria-label', <%=BTranslate::js('Details')%>)[0].outerHTML,
				className: 'dtr-control',
				orderable: false,
				searchable: false
			},
			{data: 'name', responsivePriority: 1, render: (data, type, row) => {
				if (type !== 'display') {
					return data;
				}
				const container = document.createElement('SPAN');
				const marker = document.createElement('SPAN');
				const swatch = document.getElementById(this.ids.category_color_prefix + row.category);
				marker.className = 'w3-circle';
				marker.style.display = 'inline-block';
				marker.style.width = '10px';
				marker.style.height = '10px';
				marker.style.marginRight = '6px';
				marker.style.backgroundColor = window.getComputedStyle(swatch).backgroundColor;
				marker.title = swatch.title;
				marker.setAttribute('role', 'img');
				marker.setAttribute('aria-label', swatch.title);
				const name = document.createElement('SPAN');
				name.textContent = data;
				container.appendChild(marker);
				container.appendChild(name);
				return container;
			}},
			{data: 'enabled', className: 'dt-center', responsivePriority: 4, render: function(data, type) {
				if (type !== 'display') {
					return data;
				}
				if (data === 1) {
					const check = document.createElement('I');
					check.className = 'fas fa-check';
					return check;
				}
				return '';
			}},
			{data: 'backup_jobs', responsivePriority: 5},
			{data: 'enabled_jobs', responsivePriority: 2}
		];
		if (this.client_view_allowed) {
			columns.push({
				data: 'name',
				responsivePriority: 3,
				orderable: false,
				searchable: false,
				className: 'action_col',
				render: (data, type) => this.render_client_details(data, type)
			});
		}
		columns.push({data: 'category', name: 'category', visible: false});
		this.table = $('#' + this.ids.table).DataTable({
			data: this.data.details,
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
				topStart: [
					{pageLength: {}},
					{div: {id: this.ids.filter_host}}
				],
				topEnd: ['search'],
				bottomStart: ['info'],
				bottomEnd: ['paging']
			},
			columns: columns
		});
		this.set_filters();
	},
	render_client_details: function(name, type) {
		if (type !== 'display') {
			return name;
		}
		const details = document.createElement('BUTTON');
		details.className = 'w3-button w3-green';
		details.type = 'button';
		details.title = <%=BTranslate::js('Details')%>;
		const icon = document.createElement('I');
		icon.className = 'fa fa-list-ul';
		details.appendChild(icon);
		details.addEventListener('click', () => {
			const url = this.get_client_url(name);
			window.location.href = url;
		});
		return details;
	},
	get_client_url: function(name) {
		const regular_name = /^[a-zA-Z0-9:.\-_ ]+$/.test(name) && !/^\d+$/.test(name);
		const template = regular_name ? this.client_view_url : this.client_view_fallback_url;
		return template.replace('__BACULARIS_CLIENT_NAME__', encodeURIComponent(name));
	},
	set_filters: function() {
		const filter = document.getElementById(this.ids.filter);
		const host = document.getElementById(this.ids.filter_host);
		host.appendChild(filter);
		filter.style.display = '';
		this.set_category_filter();
	},
	set_category_filter: function() {
		const select = document.getElementById(this.ids.category_filter);
		select.addEventListener('change', () => this.apply_category_filter());
	},
	apply_category_filter: function() {
		const select = document.getElementById(this.ids.category_filter);
		const column = this.table.column('category:name');
		const search = select.value ? '^' + select.value + '$' : '';
		column.search(search, true, false).draw();
	},
};
window.oBackupCoverageBox_<%=$this->ClientID%> = oBackupCoverageBox_<%=$this->ClientID%>;
function show_backup_coverage_error_<%=$this->ClientID%>(message) {
	oBackupCoverageBox_<%=$this->ClientID%>.error(message);
}
$(function() {
	$(window).on('resize', function() {
		oBackupCoverageBox_<%=$this->ClientID%>.draw_chart();
	});
});
</script>
