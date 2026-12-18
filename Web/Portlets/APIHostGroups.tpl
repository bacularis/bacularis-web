<div>
	<p class="w3-hide-small"><%[ The API host groups are named sets of API hosts which can be used to assign to users instead of assigning single API hosts. The API group function is more flexible solution than assigning API hosts directly and may be useful in environments where users have access to more than one API host. ]%></p>
	<div class="w3-panel">
		<button type="button" id="add_api_host_group_btn" class="w3-button w3-green" onclick="oAPIHostGroups.load_api_host_group_window()"><i class="fa fa-plus"></i> &nbsp;<%[ Add API host group ]%></button>
	</div>
	<!-- Tag tools -->
	<com:Bacularis.Web.Portlets.TagTools ID="TagToolsAPIHostGroupList" ViewName="api_host_group_list" />
	<table id="api_host_group_list_table" class="display w3-table w3-striped w3-hoverable w3-margin-bottom selectable" style="width: 100%">
		<thead>
			<tr>
				<th></th>
				<th><%[ API group name ]%></th>
				<th class="w3-center"># <%[ API hosts ]%></th>
				<th class="w3-center"><%[ API hosts ]%></th>
				<th class="w3-center"><%[ Tag ]%></th>
				<th class="w3-center"><%[ Action ]%></th>
			</tr>
		</thead>
		<tbody id="api_host_group_list_body"></tbody>
		<tfoot>
			<tr>
				<th></th>
				<th><%[ API group name ]%></th>
				<th class="w3-center"># <%[ API hosts ]%></th>
				<th class="w3-center"><%[ API hosts ]%></th>
				<th class="w3-center"><%[ Tag ]%></th>
				<th class="w3-center"><%[ Action ]%></th>
			</tr>
		</tfoot>
	</table>
	<p class="info w3-hide-medium w3-hide-small"><%[ Tip: Use left-click to select table row. Use CTRL + left-click to multiple row selection. Use SHIFT + left-click to add a range of rows to selection. ]%></p>
<com:TCallback ID="APIHostGroupList" OnCallback="TemplateControl.setAPIHostGroupList" />
<com:TCallback ID="LoadAPIHostGroup" OnCallback="TemplateControl.loadAPIHostGroupWindow" />
<com:TCallback ID="RemoveAPIHostGroupsAction" OnCallback="TemplateControl.removeAPIHostGroups" />
<script>
var oAPIHostGroupList = {
	ids: {
		api_host_group_list: 'api_host_group_list_table'
	},
	actions: [
		{
			action: 'remove',
			label: <%=BTranslate::js('Remove')%>,
			value: 'name',
			callback: <%=$this->RemoveAPIHostGroupsAction->ActiveControl->Javascript%>
		}
	],
	data: [],
	table: null,
	table_toolbar: null,
	init: function() {
		if (!this.table) {
			this.set_table();
			this.set_bulk_actions();
			this.set_events();
		} else {
			const page = this.table.page();
			this.table.clear().rows.add(this.data).draw();
			this.table.page(page).draw(false);
			oAPIHostGroupList.set_filters(this.table);
			this.table_toolbar.style.display = 'none';
		}
	},
	set_events: function() {
		document.getElementById(this.ids.api_host_group_list).addEventListener('click', function(e) {
			$(function() {
				const wa = (this.table.rows({selected: true}).data().length > 0) ? 'show' : 'hide';
				$(this.table_toolbar).animate({
					width: wa
				}, 'fast');
			}.bind(this));
		}.bind(this));
	},
	set_table: function() {
		this.table = $('#' + this.ids.api_host_group_list).DataTable({
			data: this.data,
			deferRender: true,
			autoWidth: false,
			fixedHeader: {
				header: true,
				headerOffset: $('#main_top_bar').height()
			},
			layout: {
				topStart: [
					{
						pageLength: {}
					},
					{
						buttons: ['copy', 'csv', 'colvis']
					},
					{
						div: {
							className: 'table_toolbar'
						}
					}
				],
				topEnd: [
					'search'
				],
				bottomStart: [
					'info'
				],
				bottomEnd: [
					'paging'
				]
			},
			stateSave: true,
			stateDuration: KEEP_TABLE_SETTINGS,
			columns: [
				{
					orderable: false,
					data: null,
					defaultContent: '<button type="button" class="w3-button w3-blue"><i class="fa fa-angle-down"></i></button>'
				},
				{data: 'name', render: render_text},
				{
					data: 'api_hosts',
					render: (data, type, row) => data.length
				},
				{
					data: 'api_hosts_str',
					render: render_string_short
				},
				{
					data: 'name',
					render: (data, type, row) => {
						const id = 'name';
						const tt_obj = oTagTools_<%=$this->TagToolsAPIHostGroupList->ClientID%>;
						const table = oAPIHostGroupList;
						return render_tags(type, id, data, tt_obj, table);
					}
				},
				{
					data: 'name',
					render: function (data, type, row) {
						let btns = document.createElement('DIV');

						// Set access button
						const span = document.createElement('SPAN');
						const access_btn = document.createElement('BUTTON');
						access_btn.className = 'w3-button w3-green';
						access_btn.type = 'button';
						const i = document.createElement('I');
						i.className = 'fa-solid fa-shield';
						const label = document.createTextNode(" " + <%=BTranslate::js('Set access')%>);
						access_btn.appendChild(i);
						access_btn.innerHTML += '&nbsp';
						access_btn.appendChild(label);
						access_btn.addEventListener('click', () => {
							oAPIHostGroups.load_access_window(data);
						});
						span.appendChild(access_btn);
						span.style.marginRight = '5px';
						btns.appendChild(span);

						// Edit button
						const btn_edit = document.createElement('BUTTON');
						btn_edit.className = 'w3-button w3-green';
						btn_edit.type = 'button';
						const i_edit = document.createElement('I');
						i_edit.className = 'fa fa-edit';
						const label_edit = document.createTextNode(' ' + <%=BTranslate::js('Edit')%>);
						btn_edit.appendChild(i_edit);
						btn_edit.innerHTML += '&nbsp';
						btn_edit.style.marginRight = '8px';
						btn_edit.appendChild(label_edit);
						btn_edit.addEventListener('click', () => {
							oAPIHostGroups.load_api_host_group_window(data);
						});
						btns.appendChild(btn_edit);

						return btns;
					}
				}
			],
			responsive: {
				details: {
					type: 'column',
					display: DataTable.Responsive.display.childRow,
					renderer: DataTable.Responsive.renderer.listHiddenNodes()
				}
			},
			columnDefs: [{
				className: 'dtr-control-custom',
				orderable: false,
				targets: 0
			},
			{
				className: 'action_col_long',
				orderable: false,
				targets: [ 5 ]
			},
			{
				className: "dt-center",
				targets: [ 2, 3, 4 ]
			}],
			select: {
				style:    'os',
				selector: 'td:not(:last-child):not(:first-child):not(:nth-last-child(2))',
				blurable: false
			},
			order: [1, 'asc'],
			initComplete: function () {
				oAPIHostGroupList.set_filters(this.api());
			}
		});
	},
	set_filters: function(api) {
		api.columns([2]).every(function () {
			const column = this;
			const select = $('<select class="dt-select"><option value=""></option></select>')
			.appendTo($(column.footer()).empty())
			.on('change', function () {
				const val = dtEscapeRegex(
					$(this).val()
				);
				column
				.search(val ? '^' + val + '$' : '', true, false)
				.draw();
			});
			column.cells('', column[0]).render('display').unique().sort().each(function(d, j) {
				if (column.search() == '^' + dtEscapeRegex(d) + '$' || d) {
					const option = document.createElement('OPTION');
					option.value = d;
					option.textContent = d;
					option.selected = column.search() == '^' + dtEscapeRegex(d) + '$';
					select.append(option);
				}
			});
		});
	},
	set_bulk_actions: function() {
		this.table_toolbar = get_table_toolbar(this.table, this.actions, {
			actions: <%=BTranslate::js('Select action')%>,
			ok: <%=BTranslate::js('OK')%>
		});
	}
};

var oAPIHostGroups = {
	load_api_host_group_window: function(name) {
		let title_add = document.getElementById('api_host_group_window_title_add');
		let title_edit = document.getElementById('api_host_group_window_title_edit');
		let api_host_group_win_type = document.getElementById('<%=$this->APIHostGroupWindowType->ClientID%>');
		let host_name = document.getElementById('<%=$this->APIHostGroupName->ClientID%>');
		const cb = <%=$this->LoadAPIHostGroup->ActiveControl->Javascript%>;
		cb.setCallbackParameter(name);
		cb.dispatch();
		if (name) {
			// edit existing api_host_group
			title_add.style.display = 'none';
			title_edit.style.display = 'inline-block';
			api_host_group_win_type.value = 'edit';
			host_name.setAttribute('readonly', '');
		} else {
			// add new api_host_group
			title_add.style.display = 'inline-block';
			title_edit.style.display = 'none';
			api_host_group_win_type.value = 'add';
			host_name.removeAttribute('readonly');
			this.clear_api_host_group_window();
		}
		document.getElementById('api_host_group_window').style.display = 'block';
	},
	load_api_host_group_list: function() {
		const cb = <%=$this->APIHostGroupList->ActiveControl->Javascript%>;
		cb.dispatch();
	},
	load_api_host_group_list_cb: function(list) {
		oAPIHostGroupList.data = list;
		oAPIHostGroupList.init();
	},
	clear_api_host_group_window: function() {
		[
			'<%=$this->APIHostGroupName->ClientID%>',
			'<%=$this->APIHostGroupDescription->ClientID%>',
			'<%=$this->APIHostGroupAPIHosts->ClientID%>'
		].forEach(function(id) {
			document.getElementById(id).value = '';
		});
	},
	save_api_host_group_cb: function() {
		document.getElementById('api_host_group_window').style.display = 'none';
	},
	load_access_window: function(name) {
		this.clear_access_window();
		document.getElementById('<%=$this->APIHostGroupAPIHostResourceAccessName->ClientID%>').value = name;
		const cb = <%=$this->LoadAPIHostGroupAPIHostResourceAccess->ActiveControl->Javascript%>;
		cb.setCallbackParameter(name);
		cb.dispatch();
		document.getElementById('api_host_group_access_window_title').textContent = name;
		document.getElementById('api_host_group_access_window').style.display = 'block';
	},
	access_ready: false,
	permissions_ready: false,
	selected_host: false,
	active_access_tab: 'access',
	preview_enabled: false,
	preview_loading: false,
	preview_ready: false,
	preview_result: false,
	preview_shown: false,
	preview_dirty: false,
	preview_timer: null,
	preview_snapshot: '',
	show_access_tab: function(tab) {
		this.active_access_tab = tab;
		const button = 'api_host_group_access_window_tab_' + tab;
		const panel = 'api_host_group_access_window_' + tab + '_panel';
		W3SubTabs.open(button, panel, 'api_host_group_access_window_select_access');
		this.update_access_actions();
		if (tab === 'access' && this.selected_host && !this.access_ready && !this.access_loading && !this.permissions_saving) {
			this.retry_access_load();
		}
		if (tab === 'permissions') {
			const permissions = document.getElementById(panel);
			$(permissions).find('table').each(function() {
				if ($.fn.DataTable.isDataTable(this)) {
					$(this).DataTable().columns.adjust();
				}
			});
		}
	},
	update_access_actions: function() {
		const access = document.getElementById('api_host_group_access_window_access_save');
		const permissions = document.getElementById('api_host_group_access_window_permissions_save');
		access.style.display = this.selected_host && this.active_access_tab === 'access' ? 'inline-block' : 'none';
		permissions.style.display = this.selected_host && this.active_access_tab === 'permissions' ? 'inline-block' : 'none';
		const access_ready = this.access_ready && !this.access_saving &&
			(!this.preview_enabled || this.preview_ready && !this.preview_loading && !this.preview_dirty);
		access.style.pointerEvents = access_ready ? '' : 'none';
		access.style.opacity = access_ready ? '' : '0.5';
		permissions.style.pointerEvents = this.permissions_ready && !this.permissions_saving ? '' : 'none';
		permissions.style.opacity = this.permissions_ready && !this.permissions_saving ? '' : '0.5';
		const selected = document.getElementById('<%=$this->APIHostGroupAPIHostResourceAccessSelectedResources->ClientID%>');
		const jobs = document.getElementById('<%=$this->APIHostGroupAPIHostResourceAccessJobs->ClientID%>');
		const button = document.getElementById('<%=$this->APIHostGroupAPIHostResourceAccessPreview->ClientID%>');
		if (this.access_ready && !this.preview_loading && selected.checked && jobs.selectedOptions.length > 0) {
			button.classList.remove('w3-disabled');
		} else {
			button.classList.add('w3-disabled');
		}
	},
	retry_access_load: function() {
		this.access_loading = true;
		this.set_save_ready_cb('access', false);
		const loader = document.getElementById('get_api_host_group_loader');
		loader.style.visibility = 'visible';
		const error = document.getElementById('api_host_group_access_window_error');
		error.style.display = 'none';
		const cb = <%=$this->APIHostGroupAPIHostResourceAccessRetry->ActiveControl->Javascript%>;
		cb.dispatch();
	},
	retry_access_complete: function() {
		this.access_loading = false;
		const loader = document.getElementById('get_api_host_group_loader');
		loader.style.visibility = 'hidden';
	},
	set_save_ready_cb: function(kind, ready) {
		const self = oAPIHostGroups;
		self[kind + '_ready'] = ready;
		self.update_access_actions();
	},
	access_save_started: function() {
		this.access_saving = true;
		this.update_access_actions();
	},
	access_save_finished: function() {
		this.access_saving = false;
		this.update_access_actions();
	},
	permissions_save_started: function() {
		this.permissions_saving = true;
		this.update_access_actions();
	},
	permissions_save_finished: function() {
		this.permissions_saving = false;
		this.update_access_actions();
	},
	preview_selection: function() {
		const host = document.getElementById('<%=$this->APIHostGroupAPIHostList->ClientID%>');
		const selected = document.getElementById('<%=$this->APIHostGroupAPIHostResourceAccessSelectedResources->ClientID%>');
		const jobs = document.getElementById('<%=$this->APIHostGroupAPIHostResourceAccessJobs->ClientID%>');
		const names = Array.from(jobs.selectedOptions, option => option.value).sort();
		return JSON.stringify([host.value, selected.checked, names]);
	},
	begin_access_preview: function() {
		this.preview_enabled = true;
		this.preview_loading = true;
		this.preview_dirty = false;
		this.preview_ready = false;
		this.preview_result = false;
		this.preview_snapshot = this.preview_selection();
		this.invalidate_access_preview();
		const pending = document.getElementById('api_host_group_access_window_preview_pending');
		pending.textContent = '';
		const preview = document.getElementById('api_host_group_access_window_preview');
		if (!this.preview_shown) {
			$(preview).slideDown('fast');
			this.preview_shown = true;
		}
		preview.setAttribute('aria-busy', 'true');
		const loader = document.getElementById('api_host_group_access_window_preview_loading');
		loader.style.display = 'inline-block';
		this.update_access_actions();
	},
	show_access_preview_cb: function(host, jobs) {
		oAPIHostGroups.preview_result = JSON.stringify([host, true, jobs.slice().sort()]);
	},
	preview_save_rejected_cb: function() {
		const self = oAPIHostGroups;
		if (self.preview_enabled) {
			self.preview_ready = false;
			self.invalidate_access_preview();
			self.update_access_actions();
		}
	},
	finish_access_preview: function() {
		this.preview_loading = false;
		const pending = document.getElementById('api_host_group_access_window_preview_pending');
		const win = document.getElementById('api_host_group_access_window');
		if (!this.preview_enabled || win.style.display === 'none') {
			pending.textContent = '';
			this.update_access_actions();
			return;
		}
		if (this.preview_dirty || this.preview_snapshot !== this.preview_selection()) {
			pending.textContent = '';
			this.preview_selection_changed();
			return;
		}
		const loader = document.getElementById('api_host_group_access_window_preview_loading');
		loader.style.display = 'none';
		const preview = document.getElementById('api_host_group_access_window_preview');
		preview.removeAttribute('aria-busy');
		const content = document.getElementById('api_host_group_access_window_preview_content');
		if (this.preview_result === this.preview_snapshot) {
			content.replaceChildren(...pending.childNodes);
			content.style.opacity = '';
			this.preview_ready = true;
		} else {
			pending.textContent = '';
			if (!content.hasChildNodes()) {
				preview.style.display = 'none';
				this.preview_shown = false;
			}
		}
		this.preview_result = false;
		this.update_access_actions();
	},
	preview_selection_changed: function() {
		this.invalidate_access_preview();
		if (!this.preview_enabled) {
			this.update_access_actions();
			return;
		}
		this.preview_ready = false;
		this.preview_dirty = true;
		this.update_access_actions();
		clearTimeout(this.preview_timer);
		const selected = document.getElementById('<%=$this->APIHostGroupAPIHostResourceAccessSelectedResources->ClientID%>');
		const jobs = document.getElementById('<%=$this->APIHostGroupAPIHostResourceAccessJobs->ClientID%>');
		const loader = document.getElementById('api_host_group_access_window_preview_loading');
		if (!selected.checked || jobs.selectedOptions.length === 0) {
			loader.style.display = 'none';
			const preview = document.getElementById('api_host_group_access_window_preview');
			preview.removeAttribute('aria-busy');
			return;
		}
		loader.style.display = 'inline-block';
		const preview = document.getElementById('api_host_group_access_window_preview');
		preview.setAttribute('aria-busy', 'true');
		this.update_access_actions();
		this.preview_timer = setTimeout(() => {
			if (!this.preview_loading && this.preview_enabled) {
				this.begin_access_preview();
				const cb = <%=$this->APIHostGroupAPIHostResourceAccessPreview->ActiveControl->Javascript%>;
				cb.dispatch();
			}
		}, 300);
	},
	stop_access_preview: function() {
		const self = oAPIHostGroups;
		clearTimeout(self.preview_timer);
		self.preview_enabled = false;
		self.preview_ready = false;
		self.preview_result = false;
		self.preview_shown = false;
		self.preview_dirty = false;
		const loader = document.getElementById('api_host_group_access_window_preview_loading');
		loader.style.display = 'none';
		self.invalidate_access_preview();
		const preview = document.getElementById('api_host_group_access_window_preview');
		preview.removeAttribute('aria-busy');
		const content = document.getElementById('api_host_group_access_window_preview_content');
		content.textContent = '';
		const pending = document.getElementById('api_host_group_access_window_preview_pending');
		pending.textContent = '';
		self.update_access_actions();
	},
	invalidate_access_preview: function() {
		const preview = document.getElementById('api_host_group_access_window_preview');
		const content = document.getElementById('api_host_group_access_window_preview_content');
		content.style.opacity = '0.5';
		if (!this.preview_shown) {
			preview.style.display = 'none';
		}
	},
	close_access_window: function() {
		this.stop_access_preview();
		const win = document.getElementById('api_host_group_access_window');
		win.style.display = 'none';
	},
	clear_access_window: function() {
		this.selected_host = false;
		this.access_saving = false;
		this.permissions_saving = false;
		this.set_save_ready_cb('access', false);
		this.set_save_ready_cb('permissions', false);
		this.stop_access_preview();
		this.show_access_tab('access');
		const permissions_error = document.getElementById('api_host_group_permissions_window_error');
		permissions_error.style.display = 'none';
		const access_success = document.getElementById('api_host_group_access_window_access_success');
		access_success.style.display = 'none';
		const permissions_success = document.getElementById('api_host_group_permissions_window_success');
		permissions_success.style.display = 'none';
		const shared = document.getElementById('api_host_group_access_window_shared');
		shared.style.display = 'none';
		// empty fields
		[
			'<%=$this->APIHostGroupAPIHostResourceAccessJobs->ClientID%>'
		].forEach((id) => {
			$('#' + id).empty();
		});

		// reset radio buttons
		document.getElementById('<%=$this->APIHostGroupAPIHostResourceAccessAllResources->ClientID%>').checked = true;
		document.getElementById('api_host_group_access_window_error').style.display = 'none';
		document.getElementById('api_host_group_access_window_console').style.display = 'none';
		document.getElementById('api_host_group_access_window_select_jobs').style.display = 'none';
		document.getElementById('api_host_group_access_window_select_access').style.display = 'none';
	}
};

$(function() {
	oAPIHostGroups.load_api_host_group_list();
});
	</script>
</div>
<div id="api_host_group_window" class="w3-modal">
	<div class="w3-modal-content w3-animate-top w3-card-4">
		<header class="w3-container w3-green">
			<span onclick="document.getElementById('api_host_group_window').style.display = 'none';" class="w3-button w3-display-topright">&times;</span>
			<h2 id="api_host_group_window_title_add" style="display: none"><%[ Add API host group ]%></h2>
			<h2 id="api_host_group_window_title_edit" style="display: none"><%[ Edit API host group ]%></h2>
		</header>
		<div class="w3-container w3-margin-left w3-margin-right w3-margin-top">
			<span id="api_host_group_window_group_exists" class="error" style="display: none"><ul><li><%[ API host group with the given name already exists. ]%></li></ul></span>
			<div class="w3-row directive_field">
				<div class="w3-col w3-third"><com:TLabel ForControl="APIHostGroupName" Text="<%[ API host group: ]%>"/></div>
				<div class="w3-half">
					<com:TActiveTextBox
						ID="APIHostGroupName"
						AutoPostBack="false"
						MaxLength="100"
						CssClass="w3-input w3-border"
					/>
					<com:TRequiredFieldValidator
						ValidationGroup="APIHostGroupGroup"
						ControlToValidate="APIHostGroupName"
						ErrorMessage="<%[ Field required. ]%>"
						ControlCssClass="field_invalid"
						Display="Dynamic"
					/>
					<com:TRegularExpressionValidator
						ValidationGroup="APIHostGroupGroup"
						RegularExpression="<%=HostGroupConfig::HOST_GROUP_PATTERN%>"
						ControlToValidate="APIHostGroupName"
						ErrorMessage="<%[ Invalid value. ]%>"
						ControlCssClass="field_invalid"
						Display="Dynamic"
					/>
				</div> &nbsp;<i id="api_host_group_window_required" class="fa fa-asterisk w3-text-red opt_req" style="display none"></i>
			</div>
			<div class="w3-row directive_field">
				<div class="w3-col w3-third"><com:TLabel ForControl="APIHostGroupDescription" Text="<%[ Description: ]%>"/></div>
				<div class="w3-half">
					<com:TActiveTextBox
						ID="APIHostGroupDescription"
						TextMode="MultiLine"
						Rows="3"
						AutoPostBack="false"
						MaxLength="500"
						CssClass="w3-input w3-border"
					/>
				</div>
			</div>
			<div class="w3-row directive_field">
				<div class="w3-col w3-third"><com:TLabel ForControl="APIHostGroupAPIHosts" Text="<%[ API hosts: ]%>"/></div>
				<div class="w3-half">
					<com:TActiveListBox
						ID="APIHostGroupAPIHosts"
						SelectionMode="Multiple"
						Rows="10"
						CssClass="w3-select w3-border"
						AutoPostBack="false"
					/>
					<p style="margin: 0 16px 0 0"><%[ Use CTRL + left-click to multiple item selection ]%></p>
				</div>
			</div>
		</div>
		<footer class="w3-container w3-center">
			<button type="button" class="w3-button w3-red" onclick="document.getElementById('api_host_group_window').style.display = 'none';"><i class="fas fa-times"></i> &nbsp;<%[ Cancel ]%></button>
			<com:TActiveLinkButton
				ID="APIHostGroupSave"
				ValidationGroup="APIHostGroupGroup"
				CausesValidation="true"
				OnCallback="saveAPIHostGroup"
				CssClass="w3-button w3-section w3-green w3-padding"
			>
				<i class="fa fa-save"></i> &nbsp;<%[ Save ]%>
			</com:TActiveLinkButton>
		</footer>
	</div>
	<com:TActiveHiddenField ID="APIHostGroupWindowType" />
</div>
<div id="api_host_group_access_window" class="w3-modal">
	<div class="w3-modal-content w3-animate-top w3-card-4">
		<header class="w3-container w3-green">
			<span onclick="oAPIHostGroups.close_access_window();" class="w3-button w3-display-topright">&times;</span>
			<h2><span id="api_host_group_access_window_title"></span> - <%[ Set API host group access to resources ]%> &nbsp;<i id="get_api_host_group_loader" class="fa fa-sync w3-spin" style="visibility: hidden;"></i></h2>
		</header>
		<div class="w3-container w3-margin-left w3-margin-right w3-margin-top">
			<div class="w3-row directive_field">
				<div class="w3-col w3-third"><com:TLabel ForControl="APIHostGroupAPIHostList" Text="<%[ API host: ]%>"/></div>
				<div class="w3-twothird w3-show-inline-block">
					<com:TActiveDropDownList
						ID="APIHostGroupAPIHostList"
						CssClass="w3-select w3-border"
						OnCallback="setAPIHostGroupAPIHostResourceAccessWindow"
						Attributes.onclick=""
					>
						<prop:ClientSide.OnLoading>
							oAPIHostGroups.clear_access_window();
							oAPIHostGroups.access_loading = true;
							document.getElementById('get_api_host_group_loader').style.visibility = 'visible';
							const err = document.getElementById('api_host_group_access_window_error');
							err.style.display = 'none';
							const sa = document.getElementById('api_host_group_access_window_select_access');
							sa.style.display = 'none';
						</prop:ClientSide.OnLoading>
						<prop:ClientSide.OnComplete>
							document.getElementById('get_api_host_group_loader').style.visibility = 'hidden';
							const el = document.getElementById('<%=$this->APIHostGroupAPIHostList->ClientID%>');
							const sa = document.getElementById('api_host_group_access_window_select_access');
							sa.style.display = el.value ? 'block' : 'none';
							oAPIHostGroups.selected_host = !!el.value;
							oAPIHostGroups.access_loading = false;
							oAPIHostGroups.update_access_actions();
						</prop:ClientSide.OnComplete>
					</com:TActiveDropDownList>
					<i class="fas fa-info-circle help_icon w3-text-green" onclick="$('#help_group_api_hosts').slideToggle('fast');"></i>
					&nbsp;<i class="fa fa-asterisk w3-text-red opt_req" style="vertical-align: top"></i>
					<br />
					<com:TRequiredFieldValidator
						ControlCssClass="field_invalid"
						Display="Dynamic"
						ControlToValidate="APIHostGroupAPIHostList"
						ValidationGroup="APIHostGroupAPIHostResourceAccessGroup"
						ErrorMessage="<%[ Field required. ]%>"
					/>
					<div id="help_group_api_hosts" class="directive_help" style="display: none">
						<%[ Select an API host to set resources and permissions. Please note that the 'Main' API host is not listed because the 'Main' is the full access API host and it should not be limited. ]%>
					</div>
				</div>
			</div>
			<div id="api_host_group_access_window_select_access" style="display: none">
				<p class="w3-small"><%[ Changes to this API host affect every user assigned to it. ]%></p>
				<div id="api_host_group_access_window_shared" class="w3-panel w3-pale-yellow w3-leftbar w3-border-orange w3-padding" style="display: none">
					<strong><%[ Shared API host ]%></strong><br />
					<%[ Changes to this API host's access settings will also affect other users assigned to it. ]%>
				</div>
				<div class="w3-row w3-margin-top w3-margin-bottom">
					<a href="javascript:void(0)" onclick="oAPIHostGroups.show_access_tab('access');">
						<div id="api_host_group_access_window_tab_access" class="subtab_btn w3-half w3-bottombar w3-hover-light-grey w3-padding w3-border-red"><%[ Resource access ]%></div>
					</a>
					<a href="javascript:void(0)" onclick="oAPIHostGroups.show_access_tab('permissions');">
						<div id="api_host_group_access_window_tab_permissions" class="subtab_btn w3-half w3-bottombar w3-hover-light-grey w3-padding"><%[ Resource permissions ]%></div>
					</a>
				</div>
				<div id="api_host_group_access_window_access_panel" class="subtab_item">
				<h3><%[ Resource access ]%></h3>
				<p class="italic"><%[ Manage access to Bacula resources through Console ACLs. ]%></p>
				<div id="api_host_group_access_window_error" class="w3-panel w3-pale-yellow w3-leftbar w3-border-orange w3-padding" style="display: none"></div>
				<div class="w3-row directive_field">
					<p><com:TActiveRadioButton
						ID="APIHostGroupAPIHostResourceAccessAllResources"
						GroupName="APIHostGroupAPIHostResourceAccess"
						CssClass="w3-radio"
						Attributes.onclick="$('#api_host_group_access_window_select_jobs').slideUp(); oAPIHostGroups.stop_access_preview();"
						Checked="true"
						/> <label for="<%=$this->APIHostGroupAPIHostResourceAccessAllResources->ClientID%>"><%[ Access to all shared API host resources (all jobs, all clients, all storages...etc.) ]%></label><br /><span class="w3-small w3-margin-left"><%[ This API host will not be limited by an assigned Console ACL. Resource permissions are unchanged. ]%></span></p>
					<p><com:TActiveRadioButton
						ID="APIHostGroupAPIHostResourceAccessSelectedResources"
						GroupName="APIHostGroupAPIHostResourceAccess"
						CssClass="w3-radio"
						Attributes.onclick="$('#api_host_group_access_window_select_jobs').slideDown(); oAPIHostGroups.stop_access_preview();"
						/> <label for="<%=$this->APIHostGroupAPIHostResourceAccessSelectedResources->ClientID%>"><%[ Access to selected resources only ]%></label></p>
				</div>
				<div id="api_host_group_access_window_select_jobs" class="w3-row directive_field" style="display: none">
					<div id="api_host_group_access_window_console" class="w3-section" style="display: none"><%[ Bacula Console ACL ]%>: <strong><%[ Assigned ]%></strong></div>
					<div class="w3-col w3-third"><com:TLabel ForControl="APIHostGroupAPIHostResourceAccessJobs" Text="<%[ API host jobs: ]%>"/></div>
					<div class="w3-twothird">
						<com:TActiveListBox
							ID="APIHostGroupAPIHostResourceAccessJobs"
							SelectionMode="Multiple"
							Rows="10"
							CssClass="w3-select w3-border"
							ValidationGroup="APIHostGroupAPIHostResourceAccessGroup"
							AutoPostBack="false"
							Attributes.onchange="oAPIHostGroups.preview_selection_changed();"
						/> &nbsp;<i class="fa fa-asterisk w3-text-red opt_req" style="vertical-align: top"></i>
						<com:TRequiredFieldValidator
							ControlCssClass="field_invalid"
							Display="Dynamic"
							ControlToValidate="APIHostGroupAPIHostResourceAccessJobs"
							ValidationGroup="APIHostGroupAPIHostResourceAccessGroup"
							ErrorMessage="<%[ Field required. ]%>"
						>
							<prop:ClientSide.OnValidate>
								const radio = document.getElementById('<%=$this->APIHostGroupAPIHostResourceAccessSelectedResources->ClientID%>');
								sender.enabled = radio.checked;
							</prop:ClientSide.OnValidate>
						</com:TRequiredFieldValidator>

						<p style="margin: 0 16px 0 0"><%[ Use CTRL + left-click to multiple item selection ]%></p>
					</div>
					<com:TActiveLinkButton
						ID="APIHostGroupAPIHostResourceAccessPreview"
						Attributes.onclick="if (this.classList.contains('w3-disabled')) { return false; } oAPIHostGroups.begin_access_preview();"
						ClientSide.OnComplete="oAPIHostGroups.finish_access_preview();"
						ClientSide.OnFailure="oAPIHostGroups.finish_access_preview();"
						OnCallback="previewAPIHostGroupResourceAccess"
						CausesValidation="false"
						CssClass="w3-button w3-green w3-section"
					>
						<i class="fa fa-eye"></i> &nbsp;<%[ Generate preview ]%>
					</com:TActiveLinkButton>
				</div>
					<div id="api_host_group_access_window_preview" class="w3-card w3-light-grey w3-round w3-section w3-display-container" style="display: none; padding: 24px; white-space: normal; overflow-wrap: anywhere">
						<i id="api_host_group_access_window_preview_loading" class="fa-solid fa-sync fa-spin w3-large w3-text-green w3-display-topright w3-margin" style="display: none" aria-hidden="true"></i>
						<div id="api_host_group_access_window_preview_content"></div>
					</div>
					<div id="api_host_group_access_window_preview_pending" style="display: none"></div>
						<div id="api_host_group_access_window_access_success" class="w3-panel w3-pale-green w3-leftbar w3-border-green w3-padding" style="display: none"><%[ Resource access saved. ]%></div>
					</div>
					<div id="api_host_group_access_window_permissions_panel" class="subtab_item" style="display: none">
						<h3><%[ Resource permissions ]%></h3>
					<p class="italic"><%[ Manage permissions for reading and modifying Bacula configuration resources. ]%></p>
						<p class="italic"><%[ By default, all resources have read-write permissions. ]%></p>
						<com:Bacularis.Common.Portlets.BaculaResourcePermissions
							ID="APIHostGroupResourcePermissions"
						/>
						<div id="api_host_group_permissions_window_error" class="w3-panel w3-pale-yellow w3-leftbar w3-border-orange w3-padding" style="display: none"></div>
						<div id="api_host_group_permissions_window_success" class="w3-panel w3-pale-green w3-leftbar w3-border-green w3-padding" style="display: none"><%[ Resource permissions saved. ]%></div>
					</div>
			</div>

		</div>
		<footer class="w3-container w3-center w3-padding">
					<button type="button" class="w3-button w3-green w3-padding" onclick="oAPIHostGroups.close_access_window();"><i class="fas fa-times"></i> &nbsp;<%[ Close ]%></button>
					<span id="api_host_group_access_window_access_save" style="display: none; pointer-events: none; opacity: 0.5">
						<com:TActiveLinkButton
							ID="APIHostGroupAPIHostResourceAccessSave"
							ValidationGroup="APIHostGroupAPIHostResourceAccessGroup"
							CausesValidation="true"
							OnCallback="saveAPIHostGroupAPIHostResourceAccess"
							ClientSide.OnLoading="oAPIHostGroups.access_save_started();"
							ClientSide.OnComplete="oAPIHostGroups.access_save_finished();"
							ClientSide.OnFailure="oAPIHostGroups.access_save_finished();"
							CssClass="w3-button w3-green w3-padding"
						>
							<i class="fa fa-save"></i> &nbsp;<%[ Save ]%>
						</com:TActiveLinkButton>
					</span>
					<span id="api_host_group_access_window_permissions_save" style="display: none; pointer-events: none; opacity: 0.5">
						<com:TActiveLinkButton
							ID="APIHostGroupResourcePermissionsSave"
							CausesValidation="false"
							OnCallback="saveAPIHostGroupResourcePermissions"
							Attributes.onclick="<%=$this->APIHostGroupResourcePermissions->ClientID%>ResourcePermissions.save_user_props();"
							ClientSide.OnLoading="oAPIHostGroups.permissions_save_started();"
							ClientSide.OnComplete="oAPIHostGroups.permissions_save_finished();"
							ClientSide.OnFailure="oAPIHostGroups.permissions_save_finished();"
							CssClass="w3-button w3-green w3-padding"
						>
							<i class="fa fa-save"></i> &nbsp;<%[ Save ]%>
						</com:TActiveLinkButton>
					</span>
				</footer>
		<com:TCallback
			ID="APIHostGroupAPIHostResourceAccessRetry"
			OnCallback="retryAPIHostGroupResourceAccess"
			ClientSide.OnComplete="oAPIHostGroups.retry_access_complete();"
			ClientSide.OnFailure="oAPIHostGroups.retry_access_complete();"
		/>
		<com:TActiveHiddenField ID="APIHostGroupAPIHostResourceAccessName" />
	</div>
	<com:TCallback ID="LoadAPIHostGroupAPIHostResourceAccess" OnCallback="TemplateControl.loadAPIHostGroupAPIHostResourceAccessWindow">
		<prop:ClientSide.OnLoading>
			document.getElementById('get_api_host_group_loader').style.visibility = 'visible';
		</prop:ClientSide.OnLoading>
		<prop:ClientSide.OnComplete>
			document.getElementById('get_api_host_group_loader').style.visibility = 'hidden';
		</prop:ClientSide.OnComplete>
	</com:TCallback>
</div>
