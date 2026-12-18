<div>
	<p class="w3-hide-small"><%[ The API hosts define connection parameters to hosts with the Bacularis API instances. You can create the API host connections dedicated for specific users by assigning API hosts to them on the Users tab. There is possible to create many API host connections to the same Bacularis API instance. ]%></p>
	<div class="w3-panel">
		<button type="button" id="add_api_host_btn" class="w3-button w3-green" onclick="oAPIHosts.load_api_host_window()"><i class="fa fa-plus"></i> &nbsp;<%[ Add API host ]%></button>
	</div>
	<!-- Tag tools -->
	<com:Bacularis.Web.Portlets.TagTools ID="TagToolsAPIHostList" ViewName="api_host_list" />
	<table id="api_host_list_table" class="display w3-table w3-striped w3-hoverable w3-margin-bottom selectable" style="width: 100%">
		<thead>
			<tr>
				<th></th>
				<th><%[ Short name ]%></th>
				<th class="w3-center">Protocol</th>
				<th class="w3-center">IP address/hostname</th>
				<th class="w3-center">Port</th>
				<th class="w3-center">Access method</th>
				<th class="w3-center"><%[ Tag ]%></th>
				<th class="w3-center"><%[ Action ]%></th>
			</tr>
		</thead>
		<tbody id="api_host_list_body"></tbody>
		<tfoot>
			<tr>
				<th></th>
				<th><%[ Short name ]%></th>
				<th class="w3-center">Protocol</th>
				<th class="w3-center">IP address/hostname</th>
				<th class="w3-center">Port</th>
				<th class="w3-center">Access method</th>
				<th class="w3-center"><%[ Tag ]%></th>
				<th class="w3-center"><%[ Action ]%></th>
			</tr>
		</tfoot>
	</table>
	<p class="info w3-hide-medium w3-hide-small"><%[ Tip: Use left-click to select table row. Use CTRL + left-click to multiple row selection. Use SHIFT + left-click to add a range of rows to selection. ]%></p>
<com:TCallback ID="APIHostList" OnCallback="TemplateControl.setAPIHostList" />
<com:TCallback ID="LoadAPIHost" OnCallback="TemplateControl.loadAPIHostWindow" />
<com:TCallback ID="RemoveAPIHostsAction" OnCallback="TemplateControl.removeAPIHosts" />
<script>
var oAPIHostList = {
ids: {
	api_host_list: 'api_host_list_table'
},
actions: [
	{
		action: 'remove',
		label: <%=BTranslate::js('Remove')%>,
		value: 'name',
		callback: <%=$this->RemoveAPIHostsAction->ActiveControl->Javascript%>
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
		var page = this.table.page();
		this.table.clear().rows.add(this.data).draw();
		this.table.page(page).draw(false);
		oAPIHostList.set_filters(this.table);
		this.table_toolbar.style.display = 'none';
	}
},
set_events: function() {
	document.getElementById(this.ids.api_host_list).addEventListener('click', function(e) {
		$(function() {
			const wa = (this.table.rows({selected: true}).data().length > 0) ? 'show' : 'hide';
			$(this.table_toolbar).animate({
				width: wa
			}, 'fast');
	}.bind(this));
	}.bind(this));
},
set_table: function() {
	this.table = $('#' + this.ids.api_host_list).DataTable({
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
			{data: 'protocol', render: render_text},
			{data: 'address', render: render_text},
			{data: 'port', render: render_text},
			{
				data: 'auth_type',
				render: function (data, type, row) {
					var at = data;
					if (at == 'basic') {
						at = 'Basic';
					} else if (at == 'oauth2') {
						at = 'OAuth2';
					} else {
						at = '';
					}
					return at;
				}
			},
			{
				data: 'name',
				render: (data, type, row) => {
					const id = 'name';
					const tt_obj = oTagTools_<%=$this->TagToolsAPIHostList->ClientID%>;
					const table = oAPIHostList;
					return render_tags(type, id, data, tt_obj, table);
				}
			},
			{
				data: 'name',
				render: function (data, type, row) {
					if (type != 'display') {
						return data;
					}
					const btns = document.createElement('SPAN');

					// Set access button
					if (data !== 'Main') {
						const span = document.createElement('SPAN');
						const access_btn = document.createElement('BUTTON');
						access_btn.className = 'w3-button w3-green';
						access_btn.type = 'button';
						const i = document.createElement('I');
						i.className = 'fa-solid fa-shield';
						const label = document.createTextNode(" " + <%=BTranslate::js('Set access')%>);
						access_btn.appendChild(i);
						access_btn.appendChild(document.createTextNode(' '));
						access_btn.appendChild(label);
						access_btn.setAttribute('data-name', data);
						access_btn.addEventListener('click', function() {
							oAPIHosts.load_access_window(data);
						});
						span.appendChild(access_btn);
						span.style.marginRight = '5px';
						btns.appendChild(span);
					}

					// Edit button
					const btn_edit = document.createElement('BUTTON');
					btn_edit.className = 'w3-button w3-green';
					btn_edit.type = 'button';
					const i_edit = document.createElement('I');
					i_edit.className = 'fa fa-edit';
					const label_edit = document.createTextNode(' ' + <%=BTranslate::js('Edit')%>);
					btn_edit.appendChild(i_edit);
					btn_edit.appendChild(document.createTextNode(' '));
					btn_edit.style.marginRight = '8px';
					btn_edit.appendChild(label_edit);
					btn_edit.setAttribute('data-name', data);
					btn_edit.addEventListener('click', function() {
						oAPIHosts.load_api_host_window(data);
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
			targets: [ 7 ]
		},
		{
			className: "dt-center",
			targets: [ 2, 3, 4, 5, 6 ]
		}],
		select: {
			style:    'os',
			selector: 'td:not(:last-child):not(:first-child):not(:nth-last-child(2))',
			blurable: false
		},
		order: [1, 'asc'],
		initComplete: function () {
			oAPIHostList.set_filters(this.api());
		}
	});
},
set_filters: function(api) {
	api.columns([2, 3, 4, 5]).every(function () {
		var column = this;
		var select = $('<select class="dt-select"><option value=""></option></select>')
		.appendTo($(column.footer()).empty())
		.on('change', function () {
			var val = dtEscapeRegex(
				$(this).val()
			);
			column
			.search(val ? '^' + val + '$' : '', true, false)
			.draw();
		});
		column.cells('', column[0]).render('display').unique().sort().each(function(d, j) {
			if (d) {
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

var oAPIHosts = {
	update_tls_options: function() {
		const protocol = document.getElementById('<%=$this->APIHostProtocol->ClientID%>');
		const verify = document.getElementById('<%=$this->APIHostTLSVerify->ClientID%>');
		const tls_options = document.getElementById('api_host_tls_options');
		const ca_option = document.getElementById('api_host_ca_option');
		const warning = document.getElementById('api_host_tls_warning');
		const https = protocol.value === 'https';
		tls_options.style.display = https ? '' : 'none';
		ca_option.style.display = https && verify.checked ? '' : 'none';
		warning.style.display = https && !verify.checked ? '' : 'none';
	},
	load_api_host_window: function(name) {
		const window_error = document.getElementById('api_host_window_error');
		window_error.textContent = '';
		window_error.style.display = 'none';
		var title_add = document.getElementById('api_host_window_title_add');
		var title_edit = document.getElementById('api_host_window_title_edit');
		const host_groups = document.getElementById('api_host_groups');
		const host_groups_area = document.getElementById('api_host_api_host_group');
		host_groups_area.style.display = 'none';
		const host_groups_chkb = document.getElementById('<%=$this->APIHostUseHostGroups->ClientID%>');
		host_groups_chkb.checked = false;
		var api_host_win_type = document.getElementById('<%=$this->APIHostWindowType->ClientID%>');
		var host_name = document.getElementById('<%=$this->APIHostName->ClientID%>');
		// callback is sent both for new and edit api_host because there is realized
		// checking if password is allowed to set or not
		var cb = <%=$this->LoadAPIHost->ActiveControl->Javascript%>;
		cb.setCallbackParameter(name);
		cb.dispatch();
		if (name) {
			// edit existing api_host
			title_add.style.display = 'none';
			title_edit.style.display = 'inline-block';
			host_groups.style.display = 'none';
			api_host_win_type.value = 'edit';
			host_name.setAttribute('readonly', '');
		} else {
			// add new api_host
			title_add.style.display = 'inline-block';
			title_edit.style.display = 'none';
			host_groups.style.display = 'block';
			api_host_win_type.value = 'add';
			host_name.removeAttribute('readonly');
			this.clear_api_host_window();
		}
		document.getElementById('api_host_window').style.display = 'block';
	},
	load_api_host_list: function() {
		var cb = <%=$this->APIHostList->ActiveControl->Javascript%>;
		cb.dispatch();
	},
	load_api_host_list_cb: function(list) {
		oAPIHostList.data = list;
		oAPIHostList.init();
	},
	clear_api_host_window: function() {
		[
			'<%=$this->APIHostAddress->ClientID%>',
			'<%=$this->APIHostPort->ClientID%>',
			'<%=$this->APIHostOAuth2ClientId->ClientID%>',
			'<%=$this->APIHostOAuth2ClientSecret->ClientID%>',
			'<%=$this->APIHostOAuth2RedirectURI->ClientID%>',
			'<%=$this->APIHostOAuth2Scope->ClientID%>',
			'<%=$this->APIHostName->ClientID%>',
			'<%=$this->APIHostBasicLogin->ClientID%>',
			'<%=$this->APIHostBasicPassword->ClientID%>'

		].forEach(function(id) {
			document.getElementById(id).value = '';
		});

		const protocol = document.getElementById('<%=$this->APIHostProtocol->ClientID%>');
		protocol.value = 'https';
		const verify = document.getElementById('<%=$this->APIHostTLSVerify->ClientID%>');
		verify.checked = false;
		const ca_file = document.getElementById('<%=$this->APIHostTLSCAFile->ClientID%>');
		ca_file.value = '';
		this.update_tls_options();

		[
			'<%=$this->APIHostTestResultOk->ClientID%>',
			'<%=$this->APIHostTestResultErr->ClientID%>',
			'<%=$this->APIHostCatalogSupportYes->ClientID%>',
			'<%=$this->APIHostCatalogSupportNo->ClientID%>',
			'<%=$this->APIHostConsoleSupportYes->ClientID%>',
			'<%=$this->APIHostConsoleSupportNo->ClientID%>',
			'<%=$this->APIHostConfigSupportYes->ClientID%>',
			'<%=$this->APIHostConfigSupportNo->ClientID%>',
			'<%=$this->APIHostTestLoader->ClientID%>'
		].forEach(function(id) {
			document.getElementById(id).style.display= 'none';
		});
	},
	save_api_host_cb: function() {
		document.getElementById('api_host_window').style.display = 'none';
	},
	load_access_window: function(name) {
		this.clear_access_window();
		this.selected_host = true;
		this.access_loading = true;
		this.update_access_actions();
		document.getElementById('api_host_access_window_console').style.display = 'none';
		const cb = <%=$this->LoadAPIHostResourceAccess->ActiveControl->Javascript%>;
		cb.setCallbackParameter(name);
		cb.dispatch();
		document.getElementById('api_host_access_window_title').textContent = name;
		document.getElementById('api_host_access_window').style.display = 'block';
		document.getElementById('<%=$this->APIHostResourceAccessName->ClientID%>').value = name;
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
		const button = 'api_host_access_window_tab_' + tab;
		const panel = 'api_host_access_window_' + tab + '_panel';
		W3SubTabs.open(button, panel, 'api_host_access_window');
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
		const access = document.getElementById('api_host_access_window_access_save');
		const permissions = document.getElementById('api_host_access_window_permissions_save');
		access.style.display = this.selected_host && this.active_access_tab === 'access' ? 'inline-block' : 'none';
		permissions.style.display = this.selected_host && this.active_access_tab === 'permissions' ? 'inline-block' : 'none';
		const access_ready = this.access_ready && !this.access_saving &&
			(!this.preview_enabled || this.preview_ready && !this.preview_loading && !this.preview_dirty);
		access.style.pointerEvents = access_ready ? '' : 'none';
		access.style.opacity = access_ready ? '' : '0.5';
		permissions.style.pointerEvents = this.permissions_ready && !this.permissions_saving ? '' : 'none';
		permissions.style.opacity = this.permissions_ready && !this.permissions_saving ? '' : '0.5';
		const selected = document.getElementById('<%=$this->APIHostResourceAccessSelectedResources->ClientID%>');
		const jobs = document.getElementById('<%=$this->APIHostResourceAccessJobs->ClientID%>');
		const button = document.getElementById('<%=$this->APIHostResourceAccessPreview->ClientID%>');
		if (this.access_ready && !this.preview_loading && selected.checked && jobs.selectedOptions.length > 0) {
			button.classList.remove('w3-disabled');
		} else {
			button.classList.add('w3-disabled');
		}
	},
	retry_access_load: function() {
		this.access_loading = true;
		this.set_save_ready_cb('access', false);
		const loader = document.getElementById('get_api_host_window_loader');
		loader.style.visibility = 'visible';
		const error = document.getElementById('api_host_access_window_error');
		error.style.display = 'none';
		const cb = <%=$this->APIHostResourceAccessRetry->ActiveControl->Javascript%>;
		cb.dispatch();
	},
	retry_access_complete: function() {
		this.access_loading = false;
		const loader = document.getElementById('get_api_host_window_loader');
		loader.style.visibility = 'hidden';
	},
	set_save_ready_cb: function(kind, ready) {
		const self = oAPIHosts;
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
		const host = document.getElementById('<%=$this->APIHostResourceAccessName->ClientID%>');
		const selected = document.getElementById('<%=$this->APIHostResourceAccessSelectedResources->ClientID%>');
		const jobs = document.getElementById('<%=$this->APIHostResourceAccessJobs->ClientID%>');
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
		const pending = document.getElementById('api_host_access_window_preview_pending');
		pending.textContent = '';
		const preview = document.getElementById('api_host_access_window_preview');
		if (!this.preview_shown) {
			$(preview).slideDown('fast');
			this.preview_shown = true;
		}
		preview.setAttribute('aria-busy', 'true');
		const loader = document.getElementById('api_host_access_window_preview_loading');
		loader.style.display = 'inline-block';
		this.update_access_actions();
	},
	show_access_preview_cb: function(host, jobs) {
		oAPIHosts.preview_result = JSON.stringify([host, true, jobs.slice().sort()]);
	},
	preview_save_rejected_cb: function() {
		const self = oAPIHosts;
		if (self.preview_enabled) {
			self.preview_ready = false;
			self.invalidate_access_preview();
			self.update_access_actions();
		}
	},
	finish_access_preview: function() {
		this.preview_loading = false;
		const pending = document.getElementById('api_host_access_window_preview_pending');
		const win = document.getElementById('api_host_access_window');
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
		const loader = document.getElementById('api_host_access_window_preview_loading');
		loader.style.display = 'none';
		const preview = document.getElementById('api_host_access_window_preview');
		preview.removeAttribute('aria-busy');
		const content = document.getElementById('api_host_access_window_preview_content');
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
		const selected = document.getElementById('<%=$this->APIHostResourceAccessSelectedResources->ClientID%>');
		const jobs = document.getElementById('<%=$this->APIHostResourceAccessJobs->ClientID%>');
		const loader = document.getElementById('api_host_access_window_preview_loading');
		if (!selected.checked || jobs.selectedOptions.length === 0) {
			loader.style.display = 'none';
			const preview = document.getElementById('api_host_access_window_preview');
			preview.removeAttribute('aria-busy');
			return;
		}
		loader.style.display = 'inline-block';
		const preview = document.getElementById('api_host_access_window_preview');
		preview.setAttribute('aria-busy', 'true');
		this.update_access_actions();
		this.preview_timer = setTimeout(() => {
			if (!this.preview_loading && this.preview_enabled) {
				this.begin_access_preview();
				const cb = <%=$this->APIHostResourceAccessPreview->ActiveControl->Javascript%>;
				cb.dispatch();
			}
		}, 300);
	},
	stop_access_preview: function() {
		const self = oAPIHosts;
		clearTimeout(self.preview_timer);
		self.preview_enabled = false;
		self.preview_ready = false;
		self.preview_result = false;
		self.preview_shown = false;
		self.preview_dirty = false;
		const loader = document.getElementById('api_host_access_window_preview_loading');
		loader.style.display = 'none';
		self.invalidate_access_preview();
		const preview = document.getElementById('api_host_access_window_preview');
		preview.removeAttribute('aria-busy');
		const content = document.getElementById('api_host_access_window_preview_content');
		content.textContent = '';
		const pending = document.getElementById('api_host_access_window_preview_pending');
		pending.textContent = '';
		self.update_access_actions();
	},
	invalidate_access_preview: function() {
		const preview = document.getElementById('api_host_access_window_preview');
		const content = document.getElementById('api_host_access_window_preview_content');
		content.style.opacity = '0.5';
		if (!this.preview_shown) {
			preview.style.display = 'none';
		}
	},
	close_access_window: function() {
		this.stop_access_preview();
		const win = document.getElementById('api_host_access_window');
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
		const permissions_error = document.getElementById('api_host_permissions_window_error');
		permissions_error.style.display = 'none';
		const access_success = document.getElementById('api_host_access_window_access_success');
		access_success.style.display = 'none';
		const permissions_success = document.getElementById('api_host_permissions_window_success');
		permissions_success.style.display = 'none';
		const shared = document.getElementById('api_host_access_window_shared');
		shared.style.display = 'none';
		// empty fields
		[
			'<%=$this->APIHostResourceAccessJobs->ClientID%>'
		].forEach((id) => {
			$('#' + id).empty();
		});

		// reset radio buttons
		document.getElementById('<%=$this->APIHostResourceAccessAllResources->ClientID%>').checked = true;
		document.getElementById('api_host_access_window_select_jobs').style.display = 'none';
		document.getElementById('api_host_access_window_error').style.display = 'none';
	}
}

$(function() {
oAPIHosts.load_api_host_list();
});
	</script>
</div>
<div id="api_host_window" class="w3-modal">
	<div class="w3-modal-content w3-animate-top w3-card-4">
		<header class="w3-container w3-green">
			<span onclick="document.getElementById('api_host_window').style.display = 'none';" class="w3-button w3-display-topright">&times;</span>
			<h2 id="api_host_window_title_add" style="display: none"><%[ Add API host ]%></h2>
			<h2 id="api_host_window_title_edit" style="display: none"><%[ Edit API host ]%></h2>
		</header>
		<div class="w3-container w3-margin-left w3-margin-right w3-margin-top">
			<div id="api_host_window_error" class="w3-text-red" style="display: none;"></div>
			<div id="api_host_settings">
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="APIHostSettings" Text="<%[ Get existing API host settings: ]%>" /></div>
					<div class="w3-col w3-third">
						<com:TActiveDropDownList
							ID="APIHostSettings"
							CssClass="w3-select w3-border"
							CausesValidation="false"
							OnCallback="loadAPIHostSettings"
						>
							<prop:ClientSide.OnLoading>
								document.getElementById('api_host_settings_loading').style.visibility = 'visible';
							</prop:ClientSide.OnLoading>
							<prop:ClientSide.OnComplete>
								document.getElementById('api_host_settings_loading').style.visibility = 'hidden';
							</prop:ClientSide.OnComplete>
						</com:TActiveDropDownList>
					</div> &nbsp;<i id="api_host_settings_loading" class="fas fa-sync w3-spin" style="visibility: hidden; margin: 10px 5px"></i>
				</div>
			</div>
			<div class="w3-row directive_field">
				<div class="w3-col w3-third"><com:TLabel ForControl="APIHostProtocol" Text="<%[ Protocol: ]%>" /></div>
				<div class="w3-col w3-third">
					<com:TActiveDropDownList ID="APIHostProtocol" CssClass="w3-select w3-border" Width="150px" CausesValidation="false" Attributes.onchange="oAPIHosts.update_tls_options();">
						<com:TListItem Value="http" Text="HTTP" />
						<com:TListItem Value="https" Text="HTTPS" Selected="true"/>
					</com:TActiveDropDownList>&nbsp;<i class="fa fa-asterisk w3-text-red" style="line-height: 40px"></i>
					<com:TRegularExpressionValidator
						ValidationGroup="APIHostGroup"
						ControlToValidate="APIHostProtocol"
						RegularExpression="^(http|https)$"
						Text="<%[ Invalid protocol. ]%>"
						CssClass="validator-block"
						Display="Dynamic"
					/>
				</div>
			</div>
			<div id="api_host_tls_options">
				<div class="w3-row directive_field">
					<div class="w3-col w3-third">
						<com:TLabel ForControl="APIHostTLSVerify" Text="<%[ Verify TLS certificate ]%>" />
					</div>
					<div class="w3-col w3-half">
						<com:TActiveCheckBox ID="APIHostTLSVerify" CssClass="w3-check" AutoPostBack="false" Attributes.onclick="oAPIHosts.update_tls_options();" />
						<i class="fas fa-info-circle help_icon w3-text-green" onclick="$(this).next().slideToggle('fast');"></i>
						<div class="directive_help w3-padding w3-small" style="display: none;">
							<dd><%[ Verify the API server certificate and hostname when using HTTPS. ]%></dd>
						</div>
						<p id="api_host_tls_warning" class="w3-small w3-text-grey"><%[ The connection is encrypted, but the identity of the API server is not verified. ]%></p>
					</div>
				</div>
				<div id="api_host_ca_option" class="w3-row directive_field" style="display: none">
					<div class="w3-col w3-third">
						<com:TLabel ForControl="APIHostTLSCAFile" Text="<%[ CA certificate file (optional): ]%>" />
					</div>
					<div class="w3-col w3-half">
						<com:TActiveTextBox ID="APIHostTLSCAFile" CssClass="w3-input w3-border w3-show-inline-block" CausesValidation="false" />
					</div>
					<i class="fas fa-info-circle help_icon w3-text-green" style="line-height: 40px; margin-left: 2px !important;" onclick="$(this).next().slideToggle('fast');"></i>
					<div class="directive_help w3-padding w3-small" style="display: none;">
						<dd><%[ Absolute path to a trusted CA certificate file on the Bacularis Web server. Leave empty to use the default CA certificates. ]%></dd>
					</div>
				</div>
			</div>
			<div class="w3-row directive_field">
				<div class="w3-col w3-third"><com:TLabel ForControl="APIHostAddress" Text="<%[ IP Address/Hostname: ]%>" /></div>
				<div class="w3-col w3-half">
					<com:TActiveTextBox ID="APIHostAddress" CssClass="w3-input w3-border" CausesValidation="false" />
					<com:TRequiredFieldValidator ValidationGroup="APIHostGroup" CssClass="validator-block" Display="Dynamic" ControlCssClass="invalidate" ControlToValidate="APIHostAddress" Text="<%[ Please enter API address. ]%>" />
				</div>
				&nbsp;<i class="fa fa-asterisk w3-text-red" style="line-height: 40px"></i>
			</div>
			<div class="w3-row directive_field">
				<div class="w3-col w3-third"><com:TLabel ForControl="APIHostPort" Text="<%[ Port: ]%>" /></div>
				<div class="w3-col w3-third">
					<com:TActiveTextBox ID="APIHostPort" CssClass="w3-input w3-border" CausesValidation="false" Text="9097" Width="70px" Style="display: inline-block" />
					&nbsp;<i class="fa fa-asterisk w3-text-red" style="line-height: 40px"></i>
					<com:TRequiredFieldValidator ValidationGroup="APIHostGroup" CssClass="validator-block" Display="Dynamic" ControlCssClass="invalidate" ControlToValidate="APIHostPort" Text="<%[ Please enter API port. ]%>" />
					<com:TRangeValidator
						ValidationGroup="APIHostGroup"
						ControlToValidate="APIHostPort"
						DataType="Integer"
						MinValue="1"
						MaxValue="65535"
						Text="<%[ Input must be between 1 and 65535. ]%>"
						CssClass="validator-block"
						Display="Dynamic"
					/>
				</div>
			</div>
			<div class="auth_setting">
				<div class="w3-row directive_field">
					<com:TActiveRadioButton
						ID="APIHostAuthOAuth2"
						GroupName="SelectAuth"
						CssClass="w3-radio"
						Attributes.onclick="$('#configure_basic_auth').hide();$('#configure_oauth2_auth').show();"
					/>
					<com:TLabel
						ForControl="APIHostAuthOAuth2"
						CssClass="normal w3-radio"
						Style="vertical-align: super"
						Text="<%[ Use OAuth2 for authorization and authentication ]%>"
					/>
				</div>
				<div class="w3-row directive_field">
					<com:TActiveRadioButton
						ID="APIHostAuthBasic"
						GroupName="SelectAuth"
						Checked="true"
						CssClass="w3-radio"
						Attributes.onclick="$('#configure_oauth2_auth').hide();$('#configure_basic_auth').show();"
					/>
					<com:TLabel
						ForControl="APIHostAuthBasic"
						CssClass="normal w3-radio"
						Style="vertical-align: super"
						Text="<%[ Use HTTP Basic authentication ]%>"
					/>
				</div>
			</div>
			<div id="configure_basic_auth" class="w3-margin-top" style="display: <%=($this->APIHostAuthBasic->Checked === true) ? '' : 'none';%>">
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="APIHostBasicUserSettings" Text="<%[ Get existing basic user name: ]%>" /></div>
					<div class="w3-col w3-third">
						<com:TActiveDropDownList
							ID="APIHostBasicUserSettings"
							CssClass="w3-select w3-border"
							CausesValidation="false"
							OnCallback="loadAPIBasicUserSettings"
						>
							<prop:ClientSide.OnLoading>
								document.getElementById('api_host_basic_user_settings_loading').style.visibility = 'visible';
							</prop:ClientSide.OnLoading>
							<prop:ClientSide.OnComplete>
								document.getElementById('api_host_basic_user_settings_loading').style.visibility = 'hidden';
							</prop:ClientSide.OnComplete>
						</com:TActiveDropDownList>
					</div> &nbsp;<i id="api_host_basic_user_settings_loading" class="fas fa-sync w3-spin" style="visibility: hidden; margin: 10px 5px"></i>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="APIHostBasicLogin" Text="<%[ API Login: ]%>" /></div>
					<div class="w3-col w3-half">
						<com:TActiveTextBox
							ID="APIHostBasicLogin"
							CssClass="w3-input w3-border"
							CausesValidation="false"
						/>
						<com:TRequiredFieldValidator
							CssClass="validator-block"
							Display="Dynamic"
							ControlCssClass="invalidate"
							ControlToValidate="APIHostBasicLogin"
							ValidationGroup="APIHostBasic"
							Text="<%[ Please enter API login. ]%>"
						 />
					</div>
					&nbsp;<i class="fa fa-asterisk w3-text-red" style="line-height: 40px"></i>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="APIHostBasicPassword" Text="<%[ API Password: ]%>" /></div>
					<div class="w3-col w3-half">
						<com:TActiveTextBox
							ID="APIHostBasicPassword"
							TextMode="Password"
							CssClass="w3-input w3-border"
							CausesValidation="false"
							PersistPassword="true"
						/>
						<com:TRequiredFieldValidator
							CssClass="validator-block"
							Display="Dynamic"
							ControlCssClass="invalidate"
							ControlToValidate="APIHostBasicPassword"
							ValidationGroup="APIHostBasic"
							Text="<%[ Please enter API password. ]%>"
						/>
					</div>
					&nbsp;<i class="fa fa-asterisk w3-text-red" style="line-height: 40px"></i>
				</div>
			</div>
			<div id="configure_oauth2_auth" class="w3-margin-top" style="display: <%=($this->APIHostAuthOAuth2->Checked === true) ? '' : 'none';%>">
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="APIHostOAuth2ClientSettings" Text="<%[ Get existing OAuth2 client settings: ]%>" /></div>
					<div class="w3-col w3-third">
						<com:TActiveDropDownList
							ID="APIHostOAuth2ClientSettings"
							CssClass="w3-select w3-border"
							CausesValidation="false"
							OnCallback="loadOAuth2ClientSettings"
						>
							<prop:ClientSide.OnLoading>
								document.getElementById('api_host_oauth2_client_settings_loading').style.visibility = 'visible';
							</prop:ClientSide.OnLoading>
							<prop:ClientSide.OnComplete>
								document.getElementById('api_host_oauth2_client_settings_loading').style.visibility = 'hidden';
							</prop:ClientSide.OnComplete>
						</com:TActiveDropDownList>
					</div> &nbsp;<i id="api_host_oauth2_client_settings_loading" class="fas fa-sync w3-spin" style="visibility: hidden; margin: 10px 5px"></i>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="APIHostOAuth2ClientId" Text="<%[ OAuth2 Client ID: ]%>" /></div>
					<div class="w3-col w3-half">
						<com:TActiveTextBox
							ID="APIHostOAuth2ClientId"
							CssClass="w3-input w3-border"
							CausesValidation="false"
							MaxLength="32"
						/>
						<com:TRequiredFieldValidator
							CssClass="validator-block"
							Display="Dynamic"
							ControlCssClass="invalidate"
							ControlToValidate="APIHostOAuth2ClientId"
							ValidationGroup="APIHostOAuth2"
							Text="<%[ Please enter Client ID. ]%>"
						/>
						<com:TRegularExpressionValidator
							CssClass="validator-block"
							Display="Dynamic"
							ControlCssClass="invalidate"
							ControlToValidate="APIHostOAuth2ClientId"
							RegularExpression="<%=OAuth2::CLIENT_ID_PATTERN%>"
							ValidationGroup="APIHostOAuth2"
							Text="<%[ Invalid Client ID value. Client ID may contain a-z A-Z 0-9 - _ characters. ]%>"
							/>
					</div>
					&nbsp;<i class="fa fa-asterisk w3-text-red" style="line-height: 40px"></i>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="APIHostOAuth2ClientSecret" Text="<%[ OAuth2 Client Secret: ]%>" /></div>
					<div class="w3-col w3-half">
						<com:TActiveTextBox
							ID="APIHostOAuth2ClientSecret"
							CssClass="w3-input w3-border"
							CausesValidation="false"
							MaxLength="50"
						/>
						<com:TRequiredFieldValidator
							CssClass="validator-block"
							Display="Dynamic"
							ControlCssClass="invalidate"
							ControlToValidate="APIHostOAuth2ClientSecret"
							ValidationGroup="APIHostOAuth2"
							Text="<%[ Please enter Client Secret. ]%>"
						/>
						<com:TRegularExpressionValidator
							CssClass="validator-block"
							Display="Dynamic"
							ControlCssClass="invalidate"
							ControlToValidate="APIHostOAuth2ClientSecret"
							RegularExpression="<%=OAuth2::CLIENT_SECRET_PATTERN%>"
							ValidationGroup="APIHostOAuth2"
							Text="<%[ Invalid Client Secret value. Client Secret may contain any character that is not a whitespace character. ]%>"
						/>
					</div>
					&nbsp;<i class="fa fa-asterisk w3-text-red" style="line-height: 40px"></i>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="APIHostOAuth2RedirectURI" Text="<%[ OAuth2 Redirect URI (example: https://bacularis:9097/web/redirect): ]%>" /></div>
					<div class="w3-col w3-half">
						<com:TActiveTextBox
							ID="APIHostOAuth2RedirectURI"
							CssClass="w3-input w3-border"
							CausesValidation="false"
						/>
						<com:TRequiredFieldValidator
							CssClass="validator-block"
							Display="Dynamic"
							ControlCssClass="invalidate"
							ControlToValidate="APIHostOAuth2RedirectURI"
							ValidationGroup="APIHostOAuth2"
							Text="<%[ Please enter Redirect URI. ]%>"
						/>
					</div>
					&nbsp;<i class="fa fa-asterisk w3-text-red" style="line-height: 40px"></i>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="APIHostOAuth2Scope" Text="<%[ OAuth2 scopes (space separated): ]%>" /></div>
					<div class="w3-col w3-half">
						<com:TActiveTextBox
							ID="APIHostOAuth2Scope"
							CssClass="w3-input w3-border"
							CausesValidation="false"
							TextMode="MultiLine"
						/>
						<com:TRequiredFieldValidator
							CssClass="validator-block"
							Display="Dynamic"
							ControlCssClass="invalidate"
							ControlToValidate="APIHostOAuth2Scope"
							ValidationGroup="APIHostOAuth2"
							Text="<%[ Please enter OAuth2 scopes. ]%>"
						/>
					</div>
					&nbsp;<i class="fa fa-asterisk w3-text-red" style="line-height: 40px"></i>
				</div>
			</div>
			<div class="w3-row w3-section">
				<div class="w3-col w3-third"><com:TLabel ForControl="APIHostConnectionTest" Text="<%[ API connection test: ]%>" /></div>
				<div class="w3-col w3-half">
					<table border="0" cellpadding="1px" id="new_host_status">
						<tr>
							<td align="center" valign="middle">
								<com:TActiveLinkButton ID="APIHostConnectionTest" CausesValidation="true" OnCallback="connectionAPITest" CssClass="w3-button w3-green">
									<prop:ClientSide.OnLoading>
										$('#<%=$this->APIHostTestResultOk->ClientID%>').hide();
										$('#<%=$this->APIHostTestResultErr->ClientID%>').hide();
										$('#<%=$this->APIHostCatalogSupportYes->ClientID%>').hide();
										$('#<%=$this->APIHostCatalogSupportNo->ClientID%>').hide();
										$('#<%=$this->APIHostConsoleSupportYes->ClientID%>').hide();
										$('#<%=$this->APIHostConsoleSupportNo->ClientID%>').hide();
										$('#<%=$this->APIHostConfigSupportYes->ClientID%>').hide();
										$('#<%=$this->APIHostConfigSupportNo->ClientID%>').hide();
										$('#<%=$this->APIHostTestLoader->ClientID%>').show();
									</prop:ClientSide.OnLoading>
									<prop:ClientSide.OnComplete>
										$('#<%=$this->APIHostTestLoader->ClientID%>').hide();
									</prop:ClientSide.OnComplete>
									<i class="fa fa-play"></i> &nbsp;<%[ test ]%>
								</com:TActiveLinkButton>
							</td>
							<td valign="middle">
								<com:TActiveLabel ID="APIHostTestLoader" Display="None"><i class="fa fa-sync w3-spin"></i></com:TActiveLabel>
								<com:TActiveLabel ID="APIHostTestResultOk" Display="None" CssClass="w3-text-success" EnableViewState="false"><i class="fa fa-check"></i> &nbsp;<%[ OK ]%></com:TActiveLabel>
								<com:TActiveLabel ID="APIHostTestResultErr" Display="None" CssClass="w3-text-red" EnableViewState="false"><i class="fa fa-times"></i> &nbsp;<%[ Connection error ]%></com:TActiveLabel>
							</td>
						</tr>
						<tr>
							<td><%[ Catalog support ]%></td>
							<td>
								<com:TActiveLabel ID="APIHostCatalogSupportYes" Display="None" CssClass="w3-text-success" EnableViewState="false"><i class="fa fa-check"></i> &nbsp;<strong><%[ Supported ]%></strong></com:TActiveLabel>
								<com:TActiveLabel ID="APIHostCatalogSupportNo" Display="None" CssClass="w3-text-dark-grey" EnableViewState="false"><i class="fa fa-times"></i> &nbsp;<strong><%[ Not supported ]%></strong></com:TActiveLabel>
							</td>
						</tr>
						<tr>
							<td><%[ Console support ]%></td>
							<td>
								<com:TActiveLabel ID="APIHostConsoleSupportYes" Display="None" CssClass="w3-text-success" EnableViewState="false"><i class="fa fa-check"></i> &nbsp;<strong><%[ Supported ]%></strong></com:TActiveLabel>
								<com:TActiveLabel ID="APIHostConsoleSupportNo" Display="None" CssClass="w3-text-dark-grey" EnableViewState="false"><i class="fa fa-times"></i> &nbsp;<strong><%[ Not supported ]%></strong></com:TActiveLabel>
							</td>
						</tr>
						<tr>
							<td><%[ Config support ]%></td>
							<td>
								<com:TActiveLabel ID="APIHostConfigSupportYes" Display="None" CssClass="w3-text-success" EnableViewState="false"><i class="fa fa-check"></i> &nbsp;<strong><%[ Supported ]%></strong></com:TActiveLabel>
								<com:TActiveLabel ID="APIHostConfigSupportNo" Display="None" CssClass="w3-text-dark-grey" EnableViewState="false"><i class="fa fa-times"></i> &nbsp;<strong><%[ Not supported ]%></strong></com:TActiveLabel>
							</td>
						</tr>
					</table>
				</div>
			</div>
			<div class="w3-row w3-section">
				<div class="w3-col w3-third"><com:TLabel ForControl="APIHostName" Text="<%[ Short name: ]%>" /></div>
				<div class="w3-col w3-half">
					<com:TActiveTextBox
						ID="APIHostName"
						CssClass="w3-input w3-border"
						CausesValidation="false"
					/>
					<com:TRegularExpressionValidator
						ValidationGroup="APIHostGroup"
						RegularExpression="<%=HostConfig::HOST_NAME_PATTERN%>"
						ControlToValidate="APIHostName"
						ErrorMessage="<%[ Invalid value. ]%>"
						ControlCssClass="field_invalid"
						Display="Dynamic"
					/>
				</div>
			</div>
			<div id="api_host_groups" style="display: none">
				<div class="w3-row w3-section">
					<div class="w3-col w3-third"><com:TLabel ForControl="APIHostUseHostGroups" Text="<%[ Assign to API host groups: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveCheckBox
							ID="APIHostUseHostGroups"
							AutoPostBack="false"
							CssClass="w3-check"
							Attributes.onclick="const hg = $('#api_host_api_host_group'); this.checked ? hg.show() : hg.hide();"
						/>
					</div>
				</div>
				<div id="api_host_api_host_group" class="w3-row w3-section" style="display: none">
					<div class="w3-col w3-third"><com:TLabel ForControl="APIHostGroups" Text="<%[ API host groups: ]%>"/></div>
					<div class="w3-col" style="width: 400px">
						<com:TActiveListBox
							ID="APIHostGroups"
							SelectionMode="Multiple"
							Rows="6"
							CssClass="w3-select w3-border"
							AutoPostBack="false"
						/>
						<com:TRequiredFieldValidator
							ValidationGroup="APIHostGroup"
							ControlToValidate="APIHostGroups"
							ErrorMessage="<%[ Field required. ]%>"
							ControlCssClass="field_invalid"
							Display="Dynamic"
						>
							<prop:ClientSide.OnValidate>
								const radio = document.getElementById('<%=$this->APIHostUseHostGroups->ClientID%>');
								sender.enabled = radio.checked;
							</prop:ClientSide.OnValidate>
						</com:TRequiredFieldValidator>
						<p style="margin: 0 16px 0 0"><%[ Use CTRL + left-click to multiple item selection ]%></p>
					</div> &nbsp;<i class="fa fa-asterisk w3-text-red opt_req"></i>
				</div>
			</div>
		</div>
		<footer class="w3-container w3-center">
			<button type="button" class="w3-button w3-red" onclick="document.getElementById('api_host_window').style.display = 'none';"><i class="fas fa-times"></i> &nbsp;<%[ Cancel ]%></button>
			<com:TActiveLinkButton
				ID="APIHostSave"
				ValidationGroup="APIHostGroup"
				CausesValidation="true"
				OnCallback="saveAPIHost"
				CssClass="w3-button w3-section w3-green w3-padding"
				Attributes.onclick="return fields_validation()"
			>
				<i class="fa fa-save"></i> &nbsp;<%[ Save ]%>
			</com:TActiveLinkButton>
		</footer>
	</div>
<script type="text/javascript">
var fields_validation = function() {
	var basic = document.getElementById('<%=$this->APIHostAuthBasic->ClientID%>');
	var oauth2 = document.getElementById('<%=$this->APIHostAuthOAuth2->ClientID%>');
	var validation_group;
	if (basic.checked === true) {
		validation_group = 'APIHostBasic';
	} else if (oauth2.checked === true) {
		validation_group = 'APIHostOAuth2';
	}
	return Prado.Validation.validate(Prado.Validation.getForm(), validation_group);
}
</script>
	<com:TActiveHiddenField ID="APIHostWindowType" />
</div>
<div id="api_host_access_window" class="w3-modal">
	<div class="w3-modal-content w3-animate-top w3-card-4">
		<header class="w3-container w3-green">
			<span onclick="oAPIHosts.close_access_window();" class="w3-button w3-display-topright">&times;</span>
			<h2><span id="api_host_access_window_title"></span> - <%[ Set API host access to resources ]%> &nbsp;<i id="get_api_host_window_loader" class="fa fa-sync w3-spin" style="visibility: hidden;"></i></h2>
		</header>
		<div class="w3-container w3-margin-left w3-margin-right w3-margin-top">
			<p class="w3-small"><%[ Changes to this API host affect every user assigned to it. ]%></p>
			<div id="api_host_access_window_shared" class="w3-panel w3-pale-yellow w3-leftbar w3-border-orange w3-padding" style="display: none">
				<strong><%[ Shared API host ]%></strong><br />
				<%[ Changes to this API host's access settings will also affect other users assigned to it. ]%>
			</div>
			<div class="w3-row w3-margin-top w3-margin-bottom">
				<a href="javascript:void(0)" onclick="oAPIHosts.show_access_tab('access');">
					<div id="api_host_access_window_tab_access" class="subtab_btn w3-half w3-bottombar w3-hover-light-grey w3-padding w3-border-red"><%[ Resource access ]%></div>
				</a>
				<a href="javascript:void(0)" onclick="oAPIHosts.show_access_tab('permissions');">
					<div id="api_host_access_window_tab_permissions" class="subtab_btn w3-half w3-bottombar w3-hover-light-grey w3-padding"><%[ Resource permissions ]%></div>
				</a>
			</div>
			<div id="api_host_access_window_access_panel" class="subtab_item">
				<h3><%[ Resource access ]%></h3>
				<p class="italic"><%[ Manage access to Bacula resources through Console ACLs. ]%></p>
				<div id="api_host_access_window_error" class="w3-panel w3-pale-yellow w3-leftbar w3-border-orange w3-padding" style="display: none"></div>
			<div class="w3-row directive_field">
				<p><com:TActiveRadioButton
					ID="APIHostResourceAccessAllResources"
					GroupName="APIHostResourceAccess"
					CssClass="w3-radio"
					Attributes.onclick="$('#api_host_access_window_select_jobs').slideUp(); oAPIHosts.stop_access_preview();"
					Checked="true"
					/> <label for="<%=$this->APIHostResourceAccessAllResources->ClientID%>"><%[ Access to all shared API host resources (all jobs, all clients, all storages...etc.) ]%></label><br /><span class="w3-small w3-margin-left"><%[ This API host will not be limited by an assigned Console ACL. Resource permissions are unchanged. ]%></span></p>
				<p><com:TActiveRadioButton
					ID="APIHostResourceAccessSelectedResources"
					GroupName="APIHostResourceAccess"
					CssClass="w3-radio"
					Attributes.onclick="$('#api_host_access_window_select_jobs').slideDown(); oAPIHosts.stop_access_preview();"
					/> <label for="<%=$this->APIHostResourceAccessSelectedResources->ClientID%>"><%[ Access to selected resources only ]%></label></p>
			</div>

			<div id="api_host_access_window_select_jobs" class="w3-row directive_field" style="display: none">
				<div id="api_host_access_window_console" class="w3-section" style="display: none"><%[ Bacula Console ACL ]%>: <strong><%[ Assigned ]%></strong></div>
				<div class="w3-col w3-third"><com:TLabel ForControl="APIHostResourceAccessJobs" Text="<%[ API host jobs: ]%>"/></div>
				<div class="w3-twothird">
					<com:TActiveListBox
						ID="APIHostResourceAccessJobs"
						SelectionMode="Multiple"
						Rows="10"
						CssClass="w3-select w3-border"
						ValidationGroup="APIHostResourceAccessGroup"
						AutoPostBack="false"
							Attributes.onchange="oAPIHosts.preview_selection_changed();"
					/> &nbsp;<i class="fa fa-asterisk w3-text-red opt_req" style="vertical-align: top"></i>
					<com:TRequiredFieldValidator
						ControlCssClass="field_invalid"
						Display="Dynamic"
						ControlToValidate="APIHostResourceAccessJobs"
						ValidationGroup="APIHostResourceAccessGroup"
						ErrorMessage="<%[ Field required. ]%>"
					>
						<prop:ClientSide.OnValidate>
							const radio = document.getElementById('<%=$this->APIHostResourceAccessSelectedResources->ClientID%>');
							sender.enabled = radio.checked;
						</prop:ClientSide.OnValidate>
					</com:TRequiredFieldValidator>

					<p style="margin: 0 16px 0 0"><%[ Use CTRL + left-click to multiple item selection ]%></p>
				</div>
				<com:TActiveLinkButton
					ID="APIHostResourceAccessPreview"
					Attributes.onclick="if (this.classList.contains('w3-disabled')) { return false; } oAPIHosts.begin_access_preview();"
					ClientSide.OnComplete="oAPIHosts.finish_access_preview();"
					ClientSide.OnFailure="oAPIHosts.finish_access_preview();"
					OnCallback="previewAPIHostResourceAccess"
					CausesValidation="false"
					CssClass="w3-button w3-green w3-section"
				>
					<i class="fa fa-eye"></i> &nbsp;<%[ Generate preview ]%>
				</com:TActiveLinkButton>
			</div>
			<div id="api_host_access_window_preview" class="w3-card w3-light-grey w3-round w3-section w3-display-container" style="display: none; padding: 24px; white-space: normal; overflow-wrap: anywhere">
				<i id="api_host_access_window_preview_loading" class="fa-solid fa-sync fa-spin w3-large w3-text-green w3-display-topright w3-margin" style="display: none" aria-hidden="true"></i>
				<div id="api_host_access_window_preview_content"></div>
			</div>
			<div id="api_host_access_window_preview_pending" style="display: none"></div>
				<div id="api_host_access_window_access_success" class="w3-panel w3-pale-green w3-leftbar w3-border-green w3-padding" style="display: none"><%[ Resource access saved. ]%></div>
			</div>
			<div id="api_host_access_window_permissions_panel" class="subtab_item" style="display: none">
				<h3><%[ Resource permissions ]%></h3>
				<p class="italic"><%[ Manage permissions for reading and modifying Bacula configuration resources. ]%></p>
				<p class="italic"><%[ By default, all resources have read-write permissions. ]%></p>
				<com:Bacularis.Common.Portlets.BaculaResourcePermissions
					ID="APIHostResourcePermissions"
				/>
				<div id="api_host_permissions_window_error" class="w3-panel w3-pale-yellow w3-leftbar w3-border-orange w3-padding" style="display: none"></div>
				<div id="api_host_permissions_window_success" class="w3-panel w3-pale-green w3-leftbar w3-border-green w3-padding" style="display: none"><%[ Resource permissions saved. ]%></div>
			</div>
		</div>
		<footer class="w3-container w3-center w3-padding">
			<button type="button" class="w3-button w3-green w3-padding" onclick="oAPIHosts.close_access_window();"><i class="fas fa-times"></i> &nbsp;<%[ Close ]%></button>
			<span id="api_host_access_window_access_save" style="display: none; pointer-events: none; opacity: 0.5">
				<com:TActiveLinkButton
					ID="APIHostResourceAccessSave"
					ValidationGroup="APIHostResourceAccessGroup"
					CausesValidation="true"
					OnCallback="saveAPIHostResourceAccess"
					ClientSide.OnLoading="oAPIHosts.access_save_started();"
					ClientSide.OnComplete="oAPIHosts.access_save_finished();"
					ClientSide.OnFailure="oAPIHosts.access_save_finished();"
					CssClass="w3-button w3-green w3-padding"
				>
					<i class="fa fa-save"></i> &nbsp;<%[ Save ]%>
				</com:TActiveLinkButton>
			</span>
			<span id="api_host_access_window_permissions_save" style="display: none; pointer-events: none; opacity: 0.5">
				<com:TActiveLinkButton
					ID="APIHostResourcePermissionsSave"
					CausesValidation="false"
					OnCallback="saveAPIHostResourcePermissions"
					Attributes.onclick="<%=$this->APIHostResourcePermissions->ClientID%>ResourcePermissions.save_user_props();"
					ClientSide.OnLoading="oAPIHosts.permissions_save_started();"
					ClientSide.OnComplete="oAPIHosts.permissions_save_finished();"
					ClientSide.OnFailure="oAPIHosts.permissions_save_finished();"
					CssClass="w3-button w3-green w3-padding"
				>
					<i class="fa fa-save"></i> &nbsp;<%[ Save ]%>
				</com:TActiveLinkButton>
			</span>
		</footer>
		<com:TCallback
			ID="APIHostResourceAccessRetry"
			OnCallback="retryAPIHostResourceAccess"
			ClientSide.OnComplete="oAPIHosts.retry_access_complete();"
			ClientSide.OnFailure="oAPIHosts.retry_access_complete();"
		/>
		<com:TActiveHiddenField ID="APIHostResourceAccessName" />
	</div>
	<com:TCallback
		ID="LoadAPIHostResourceAccess"
		OnCallback="TemplateControl.loadAPIHostResourceAccessWindow"
	>
		<prop:ClientSide.OnLoading>
			document.getElementById('get_api_host_window_loader').style.visibility = 'visible';
			const err = document.getElementById('api_host_access_window_error');
			err.style.display = 'none';
		</prop:ClientSide.OnLoading>
		<prop:ClientSide.OnComplete>
			document.getElementById('get_api_host_window_loader').style.visibility = 'hidden';
			oAPIHosts.access_loading = false;
		</prop:ClientSide.OnComplete>
	</com:TCallback>
</div>
