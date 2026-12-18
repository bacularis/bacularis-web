<div>
	<div class="w3-panel">
		<button type="button" id="add_user_btn" class="w3-button w3-green" onclick="oUsers.load_user_window()"><i class="fa fa-plus"></i> &nbsp;<%[ Add user ]%></button>
		<button type="button" id="new_user_wizard_btn" class="w3-button w3-green<%=!$this->getApplication()->getSession()->itemAt('dir') ? ' hide': ''%>" onclick="document.location.href='<%=$this->Service->constructUrl('NewUserWizard')%>';"><i class="fa fa-magic"></i> &nbsp;<%[ New user ]%></button>
	</div>
	<!-- Tag tools -->
	<com:Bacularis.Web.Portlets.TagTools ID="TagToolsUserList" ViewName="user_list" />
	<table id="user_list_table" class="display w3-table w3-striped w3-hoverable w3-margin-bottom selectable" style="width: 100%">
		<thead>
			<tr>
				<th></th>
				<th><%[ Username ]%></th>
				<th class="w3-center"><%[ Long name ]%></th>
				<th class="w3-center"><%[ Description ]%></th>
				<th class="w3-center"><%[ E-mail ]%></th>
				<th class="w3-center"><%[ Roles ]%></th>
				<th class="w3-center">Org ID</th>
				<th class="w3-center">Org name</th>
				<th class="w3-center"><%[ API host method ]%></th>
				<th class="w3-center"><%[ API hosts ]%></th>
				<th class="w3-center"><%[ API host groups ]%></th>
				<th class="w3-center"><%[ IP address restrictions ]%></th>
				<th class="w3-center"><%[ Enabled ]%></th>
				<th class="w3-center"><%[ Tag ]%></th>
				<th class="w3-center"><%[ Action ]%></th>
			</tr>
		</thead>
		<tbody id="user_list_body"></tbody>
		<tfoot>
			<tr>
				<th></th>
				<th><%[ Username ]%></th>
				<th class="w3-center"><%[ Long name ]%></th>
				<th class="w3-center"><%[ Description ]%></th>
				<th class="w3-center"><%[ E-mail ]%></th>
				<th class="w3-center"><%[ Roles ]%></th>
				<th class="w3-center"><%[ Org ID ]%></th>
				<th class="w3-center"><%[ Org name ]%></th>
				<th class="w3-center"><%[ API host method ]%></th>
				<th class="w3-center"><%[ API hosts ]%></th>
				<th class="w3-center"><%[ API host groups ]%></th>
				<th class="w3-center"><%[ IP address restrictions ]%></th>
				<th class="w3-center"><%[ Enabled ]%></th>
				<th class="w3-center"><%[ Tag ]%></th>
				<th class="w3-center"><%[ Action ]%></th>
			</tr>
		</tfoot>
	</table>
	<p class="info w3-hide-medium w3-hide-small"><%[ Tip: Use left-click to select table row. Use CTRL + left-click to multiple row selection. Use SHIFT + left-click to add a range of rows to selection. ]%></p>
<com:TCallback ID="UserList" OnCallback="TemplateControl.setUserList" />
<com:TCallback ID="LoadUser" OnCallback="TemplateControl.loadUserWindow" />
<com:TCallback ID="RemoveUsersAction" OnCallback="TemplateControl.removeUsers" />
<com:TCallback ID="AssignUserRolesAction" OnCallback="TemplateControl.assignUserRoles" />
<com:TCallback ID="UnassignUserRolesAction" OnCallback="TemplateControl.unassignUserRoles" />
<com:TCallback ID="SetUserOrganizationAction" OnCallback="TemplateControl.setUserOrganization" />
<com:TCallback ID="SetUserAPIHostsGroupsAction" OnCallback="TemplateControl.setUserAPIHostsGroups" />
<script>
var oUserList = {
	ids: {
		user_list: 'user_list_table',
		user_list_body: 'user_list_body'
	},
	actions: [
		{
			action: 'assign_user_roles',
			label: <%=BTranslate::js('Assign roles')%>,
			value: ['organization_id', 'username'],
			before: function() {
				const cb = () => {
					const fields = ['organization_id', 'username'];
					const table = oUserList.table;
					const selected = get_table_action_selected_items(table, fields);
					return selected;
				};
				oUserRolesWindow.set_user_func(cb);
				oUserRolesWindow.show(true, oUserRolesWindow.types.assign);
			}
		},
		{
			action: 'unassign_user_roles',
			label: <%=BTranslate::js('Unassign roles')%>,
			value: ['organization_id', 'username'],
			before: function() {
				const cb = () => {
					const fields = ['organization_id', 'username'];
					const table = oUserList.table;
					const selected = get_table_action_selected_items(table, fields);
					return selected;
				};
				oUserRolesWindow.set_user_func(cb);
				oUserRolesWindow.show(true, oUserRolesWindow.types.unassign);
			}
		},
		{
			action: 'set_user_organization',
			label: <%=BTranslate::js('Set organization')%>,
			value: ['organization_id', 'username'],
			before: function() {
				const cb = () => {
					const fields = ['organization_id', 'username'];
					const table = oUserList.table;
					const selected = get_table_action_selected_items(table, fields);
					return selected;
				};
				oUserOrganizationWindow.set_user_func(cb);
				oUserOrganizationWindow.show(true);
			}
		},
		{
			action: 'set_user_api_hosts_groups',
			label: <%=BTranslate::js('Set API hosts or groups')%>,
			value: ['organization_id', 'username'],
			before: function() {
				const cb = () => {
					const fields = ['organization_id', 'username'];
					const table = oUserList.table;
					const selected = get_table_action_selected_items(table, fields);
					return selected;
				};
				oUserAPIHostsGroupsWindow.set_user_func(cb);
				oUserAPIHostsGroupsWindow.show(true);
			}
		},
		{
			action: 'remove',
			label: <%=BTranslate::js('Remove')%>,
			value: ['organization_id', 'username'],
			callback: <%=$this->RemoveUsersAction->ActiveControl->Javascript%>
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
			oUserList.set_filters(this.table);
			this.table_toolbar.style.display = 'none';
		}
	},
	set_events: function() {
		document.getElementById(this.ids.user_list).addEventListener('click', function(e) {
			$(function() {
				const wa = (this.table.rows({selected: true}).data().length > 0) ? 'show' : 'hide';
				$(this.table_toolbar).animate({
					width: wa
				}, 'fast');
			}.bind(this));
		}.bind(this));
	},
	set_table: function() {
		this.table = $('#' + this.ids.user_list).DataTable({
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
				{data: 'username', render: render_text},
				{data: 'long_name', render: render_text},
				{
					data: 'description',
					render: render_text,
					visible: false
				},
				{
					data: 'email',
					render: render_text,
					visible: false
				},
				{data: 'roles', render: render_text},
				{
					data: 'organization_id',
					render: render_text,
					visible: false
				},
				{
					data: 'organization_name',
					render: render_text,
					visible: false
				},
				{
					data: 'api_hosts_method',
					render: (data, type, row) => {
						let ret;
						if (type == 'display') {
							ret = <%=BTranslate::js('Hosts')%>;
							if (data == 'host_groups') {
								ret = <%=BTranslate::js('Host groups')%>;
							}
						} else {
							ret = render_text(data, type, row);
						}
						return ret;
					}
				},
				{
					data: 'api_hosts',
					render: (data, type, row) => {
						const data_str = data.join(',');
						return render_string_short(data_str, type, row);
					}
				},
				{
					data: 'api_host_groups',
					render: (data, type, row) => {
						const data_str = data.join(',');
						return render_string_short(data_str, type, row);
					},
					visible: false
				},
				{
					data: 'ips',
					render: render_text,
					visible: false
				},
				{
					data: 'enabled',
					render: function(data, type, row) {
						var ret;
						if (type == 'display') {
							ret = '';
							if (data == 1) {
								var check = document.createElement('I');
								check.className = 'fas fa-check';
								ret = check.outerHTML;
							}
						} else {
							ret = data;
						}
						return ret;
					}
				},
				{
					data: 'username',
					render: (data, type, row) => {
						const id = 'username';
						const tt_obj = oTagTools_<%=$this->TagToolsUserList->ClientID%>;
						const table = oUserList;
						return render_tags(type, id, data, tt_obj, table);
					}
				},
				{
					data: 'username',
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
							oUsers.load_user_access_window(row.organization_id, data);
						});
						span.appendChild(access_btn);
						span.style.marginRight = '5px';
						btns.appendChild(span);

						var btn_edit = document.createElement('BUTTON');
						btn_edit.className = 'w3-button w3-green';
						btn_edit.type = 'button';
						var i_edit = document.createElement('I');
						i_edit.className = 'fa fa-edit';
						var label_edit = document.createTextNode(' ' + <%=BTranslate::js('Edit')%>);
						btn_edit.appendChild(i_edit);
						btn_edit.innerHTML += '&nbsp';
						btn_edit.style.marginRight = '8px';
						btn_edit.appendChild(label_edit);
						btn_edit.addEventListener('click', () => {
							oUsers.load_user_window(row.organization_id, data);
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
				targets: [ 14 ]
			},
			{
				className: "dt-center",
				targets: [ 5, 6, 7, 8, 9, 10, 12, 13, 14 ]
			}],
			select: {
				style:    'os',
				selector: 'td:not(:last-child):not(:first-child):not(:nth-last-child(2))',
				blurable: false
			},
			order: [1, 'asc'],
			drawCallback: function () {
				oUserList.set_filters(this.api());
			}
		});
	},
	set_filters: function(api) {
		api.columns([5, 6, 7, 8, 9, 10, 12]).every(function () {
			var column = this;
			var select = $('<select class="dt-select" style="max-width: 200px"><option value=""></option></select>')
			.appendTo($(column.footer()).empty())
			.on('change', function () {
				var val = dtEscapeRegex(
					$(this).val()
				);
				column
				.search(val ? '^' + val + '$' : '', true, false)
				.draw();
			});
			if ([6, 7, 8, 9, 10, 12].indexOf(column[0][0]) > -1) { // Enabled column
				let items = [];
				column.data().unique().sort().each(function (d, j) {
					if (Array.isArray(d)) {
						d = d.toString();
					}
					if (d === '' || items.indexOf(d) > -1) {
						return;
					}
					items.push(d);
				});
				for (const item of items) {
					let ds = '';
					if (column[0][0] == 8) {
						if (item === '' || item === 'hosts') {
							ds = <%=BTranslate::js('Hosts')%>;
						} else if (item === 'host_groups') {
							ds = <%=BTranslate::js('Host groups')%>;
						}
					} else if (column[0][0] == 12) {
						if (item === '1') {
							ds = <%=BTranslate::js('Enabled')%>;
						} else if (item === '0') {
							ds = <%=BTranslate::js('Disabled')%>;
						}
					} else {
						ds = item;
					}
					const option = document.createElement('option');
					option.value = item;
					option.textContent = ds;
					option.title = ds;
					option.selected = column.search() == '^' + dtEscapeRegex(item) + '$';
					select.append(option);
				}
			} else {
				column.cells('', column[0]).render('display').unique().sort().each(function(d, j) {
					if (d) {
						const option = document.createElement('option');
						option.value = d;
						option.textContent = d;
						option.selected = column.search() == '^' + dtEscapeRegex(d) + '$';
						select.append(option);
					}
				});
			}
		});
	},
	set_bulk_actions: function() {
		this.table_toolbar = get_table_toolbar(this.table, this.actions, {
			actions: <%=BTranslate::js('Select action')%>,
			ok: <%=BTranslate::js('OK')%>
		});
	}
};

var oUsers = {
	load_user_window: function(org_id, username) {
		var title_add = document.getElementById('user_window_title_add');
		var title_edit = document.getElementById('user_window_title_edit');
		var user_field_name = document.getElementById('<%=$this->UserName->ClientID%>');
		var user_field_req = document.getElementById('user_window_required');
		var user_win_type = document.getElementById('<%=$this->UserWindowType->ClientID%>');
		// callback is sent both for new and edit user because there is realized
		// checking if password is allowed to set or not
		var cb = <%=$this->LoadUser->ActiveControl->Javascript%>;
		cb.setCallbackParameter({
			org_id: org_id || '',
			user_id: username || ''
		});
		cb.dispatch();
		if (username) {
			title_add.style.display = 'none';
			title_edit.style.display = 'inline-block';
			user_field_name.setAttribute('readonly', '');
			user_field_req.style.display = 'none';
			user_win_type.value = 'edit';
		} else {
			title_add.style.display = 'inline-block';
			title_edit.style.display = 'none';
			this.clear_user_window();
			if (user_field_name.hasAttribute('readonly')) {
				user_field_name.removeAttribute('readonly');
			}
			user_field_req.style.display = 'inline';
			user_win_type.value = 'add';
		}
		document.getElementById('user_window').style.display = 'block';
		user_field_name.focus();
	},
	clear_user_window: function() {
		[
			'<%=$this->UserName->ClientID%>',
			'<%=$this->UserLongName->ClientID%>',
			'<%=$this->UserDescription->ClientID%>',
			'<%=$this->UserEmail->ClientID%>',
			'<%=$this->UserPassword->ClientID%>',
			'<%=$this->UserRoles->ClientID%>',
			'<%=$this->UserAPIHosts->ClientID%>',
			'<%=$this->UserOrganization->ClientID%>',
			'<%=$this->UserIps->ClientID%>'
		].forEach(function(id) {
			document.getElementById(id).value = '';
		});
		document.getElementById('<%=$this->UserEnabled->ClientID%>').checked = true;
	},
	load_user_list: function() {
		var cb = <%=$this->UserList->ActiveControl->Javascript%>;
		cb.dispatch();
	},
	load_user_list_cb: function(list) {
		oUserList.data = list;
		oUserList.init();
	},
	save_user_cb: function() {
		document.getElementById('user_window').style.display = 'none';
	},
	load_user_access_window: function(org_id, user_id) {
		this.clear_access_window();
		document.getElementById('<%=$this->UserAPIHostResourceAccessUserId->ClientID%>').value = user_id;
		document.getElementById('<%=$this->UserAPIHostResourceAccessOrgId->ClientID%>').value = org_id;
		const cb = <%=$this->LoadUserAPIHostResourceAccess->ActiveControl->Javascript%>;
		cb.dispatch();
		document.getElementById('user_access_window_title').textContent = user_id;
		document.getElementById('user_access_window').style.display = 'block';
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
		const button = 'user_access_window_tab_' + tab;
		const panel = 'user_access_window_' + tab + '_panel';
		W3SubTabs.open(button, panel, 'user_access_window_select_access');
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
		const access = document.getElementById('user_access_window_access_save');
		const permissions = document.getElementById('user_access_window_permissions_save');
		access.style.display = this.selected_host && this.active_access_tab === 'access' ? 'inline-block' : 'none';
		permissions.style.display = this.selected_host && this.active_access_tab === 'permissions' ? 'inline-block' : 'none';
		const access_ready = this.access_ready && !this.access_saving &&
			(!this.preview_enabled || this.preview_ready && !this.preview_loading && !this.preview_dirty);
		access.style.pointerEvents = access_ready ? '' : 'none';
		access.style.opacity = access_ready ? '' : '0.5';
		permissions.style.pointerEvents = this.permissions_ready && !this.permissions_saving ? '' : 'none';
		permissions.style.opacity = this.permissions_ready && !this.permissions_saving ? '' : '0.5';
		const selected = document.getElementById('<%=$this->UserAPIHostResourceAccessSelectedResources->ClientID%>');
		const jobs = document.getElementById('<%=$this->UserAPIHostResourceAccessJobs->ClientID%>');
		const button = document.getElementById('<%=$this->UserAPIHostResourceAccessPreview->ClientID%>');
		if (this.access_ready && !this.preview_loading && selected.checked && jobs.selectedOptions.length > 0) {
			button.classList.remove('w3-disabled');
		} else {
			button.classList.add('w3-disabled');
		}
	},
	retry_access_load: function() {
		this.access_loading = true;
		this.set_save_ready_cb('access', false);
		const loader = document.getElementById('get_api_host_loader');
		loader.style.visibility = 'visible';
		const error = document.getElementById('user_access_window_error');
		error.style.display = 'none';
		const cb = <%=$this->UserAPIHostResourceAccessRetry->ActiveControl->Javascript%>;
		cb.dispatch();
	},
	retry_access_complete: function() {
		this.access_loading = false;
		const loader = document.getElementById('get_api_host_loader');
		loader.style.visibility = 'hidden';
	},
	set_save_ready_cb: function(kind, ready) {
		const self = oUsers;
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
		const host = document.getElementById('<%=$this->UserAPIHostList->ClientID%>');
		const selected = document.getElementById('<%=$this->UserAPIHostResourceAccessSelectedResources->ClientID%>');
		const jobs = document.getElementById('<%=$this->UserAPIHostResourceAccessJobs->ClientID%>');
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
		const pending = document.getElementById('user_access_window_preview_pending');
		pending.textContent = '';
		const preview = document.getElementById('user_access_window_preview');
		if (!this.preview_shown) {
			$(preview).slideDown('fast');
			this.preview_shown = true;
		}
		preview.setAttribute('aria-busy', 'true');
		const loader = document.getElementById('user_access_window_preview_loading');
		loader.style.display = 'inline-block';
		this.update_access_actions();
	},
	show_access_preview_cb: function(host, jobs) {
		oUsers.preview_result = JSON.stringify([host, true, jobs.slice().sort()]);
	},
	preview_save_rejected_cb: function() {
		const self = oUsers;
		if (self.preview_enabled) {
			self.preview_ready = false;
			self.invalidate_access_preview();
			self.update_access_actions();
		}
	},
	finish_access_preview: function() {
		this.preview_loading = false;
		const pending = document.getElementById('user_access_window_preview_pending');
		const win = document.getElementById('user_access_window');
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
		const loader = document.getElementById('user_access_window_preview_loading');
		loader.style.display = 'none';
		const preview = document.getElementById('user_access_window_preview');
		preview.removeAttribute('aria-busy');
		const content = document.getElementById('user_access_window_preview_content');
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
		const selected = document.getElementById('<%=$this->UserAPIHostResourceAccessSelectedResources->ClientID%>');
		const jobs = document.getElementById('<%=$this->UserAPIHostResourceAccessJobs->ClientID%>');
		const loader = document.getElementById('user_access_window_preview_loading');
		if (!selected.checked || jobs.selectedOptions.length === 0) {
			loader.style.display = 'none';
			const preview = document.getElementById('user_access_window_preview');
			preview.removeAttribute('aria-busy');
			return;
		}
		loader.style.display = 'inline-block';
		const preview = document.getElementById('user_access_window_preview');
		preview.setAttribute('aria-busy', 'true');
		this.update_access_actions();
		this.preview_timer = setTimeout(() => {
			if (!this.preview_loading && this.preview_enabled) {
				this.begin_access_preview();
				const cb = <%=$this->UserAPIHostResourceAccessPreview->ActiveControl->Javascript%>;
				cb.dispatch();
			}
		}, 300);
	},
	stop_access_preview: function() {
		const self = oUsers;
		clearTimeout(self.preview_timer);
		self.preview_enabled = false;
		self.preview_ready = false;
		self.preview_result = false;
		self.preview_shown = false;
		self.preview_dirty = false;
		const loader = document.getElementById('user_access_window_preview_loading');
		loader.style.display = 'none';
		self.invalidate_access_preview();
		const preview = document.getElementById('user_access_window_preview');
		preview.removeAttribute('aria-busy');
		const content = document.getElementById('user_access_window_preview_content');
		content.textContent = '';
		const pending = document.getElementById('user_access_window_preview_pending');
		pending.textContent = '';
		self.update_access_actions();
	},
	invalidate_access_preview: function() {
		const preview = document.getElementById('user_access_window_preview');
		const content = document.getElementById('user_access_window_preview_content');
		content.style.opacity = '0.5';
		if (!this.preview_shown) {
			preview.style.display = 'none';
		}
	},
	close_access_window: function() {
		this.stop_access_preview();
		const win = document.getElementById('user_access_window');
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
		const permissions_error = document.getElementById('user_permissions_window_error');
		permissions_error.style.display = 'none';
		const access_success = document.getElementById('user_access_window_access_success');
		access_success.style.display = 'none';
		const permissions_success = document.getElementById('user_permissions_window_success');
		permissions_success.style.display = 'none';
		const shared = document.getElementById('user_access_window_shared');
		shared.style.display = 'none';
		// empty fields
		[
			'<%=$this->UserAPIHostResourceAccessJobs->ClientID%>'
		].forEach((id) => {
			$('#' + id).empty();
		});

		// reset radio buttons
		document.getElementById('<%=$this->UserAPIHostResourceAccessAllResources->ClientID%>').checked = true;
		document.getElementById('user_access_window_error').style.display = 'none';
		document.getElementById('user_access_window_console').style.display = 'none';
		document.getElementById('user_access_window_select_jobs').style.display = 'none';
		document.getElementById('user_access_window_select_access').style.display = 'none';
	}
}

$(function() {
	oUsers.load_user_list();
});
</script>
	<div id="user_window" class="w3-modal">
		<div class="w3-modal-content w3-animate-top w3-card-4">
			<header class="w3-container w3-green">
				<span onclick="document.getElementById('user_window').style.display = 'none';" class="w3-button w3-display-topright">&times;</span>
				<h2 id="user_window_title_add" style="display: none"><%[ Add user ]%></h2>
				<h2 id="user_window_title_edit" style="display: none"><%[ Edit user ]%></h2>
			</header>
			<div class="w3-container w3-margin-left w3-margin-right">
				<com:TValidationSummary
					CssClass="field_invalid-summary"
					ValidationGroup="UserGroup"
					AutoUpdate="true"
					Display="Dynamic"
					/>
				<span id="user_window_username_exists" class="error" style="display: none"><ul><li><%[ Username with the given name already exists. ]%></li></ul></span>
				<span id="user_window_username_org_exists" class="error" style="display: none"><ul><li><%[ Cannot change organization. A username with the same name already exists in the selected organization. ]%></li></ul></span>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserName" Text="<%[ Username: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveTextBox
							ID="UserName"
							AutoPostBack="false"
							MaxLength="100"
							CssClass="w3-input w3-border"
						/>
						<com:TRequiredFieldValidator
							ValidationGroup="UserGroup"
							ControlToValidate="UserName"
							ErrorMessage="<%[ Username field cannot be empty. ]%>"
							ControlCssClass="field_invalid"
							Display="None"
						/>
						<com:TRegularExpressionValidator
							ValidationGroup="UserGroup"
							RegularExpression="<%=WebUserConfig::USER_PATTERN%>"
							ControlToValidate="UserName"
							ErrorMessage="<%[ Invalid username value. ]%>"
							ControlCssClass="field_invalid"
							Display="None"
						/>
					</div> &nbsp;<i id="user_window_required" class="fa fa-asterisk w3-text-red opt_req" style="display none"></i>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserLongName" Text="<%[ Long name: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveTextBox
							ID="UserLongName"
							AutoPostBack="false"
							MaxLength="100"
							CssClass="w3-input w3-border"
						/>
					</div>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserDescription" Text="<%[ Description: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveTextBox
							ID="UserDescription"
							TextMode="MultiLine"
							Rows="3"
							AutoPostBack="false"
							MaxLength="500"
							CssClass="w3-input w3-border"
						/>
					</div>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserEmail" Text="<%[ E-mail: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveTextBox
							ID="UserEmail"
							AutoPostBack="false"
							MaxLength="500"
							CssClass="w3-input w3-border"
						/>
						<com:TRegularExpressionValidator
							ValidationGroup="UserGroup"
							RegularExpression="<%=WebUserConfig::EMAIL_ADDRESS_PATTERN%>"
							ControlToValidate="UserEmail"
							ErrorMessage="<%[ Invalid e-mail address value. ]%>"
							ControlCssClass="field_invalid"
							Display="None"
						/>
					</div>
				</div>
				<div id="user_window_password" class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserPassword" Text="<%[ Password: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveTextBox
							ID="UserPassword"
							TextMode="Password"
							AutoPostBack="false"
							MaxLength="1000"
							CssClass="w3-input w3-border"
						/>
					</div>
					<a href="javascript:void(0)" onclick="var el = document.getElementById('<%=$this->UserPassword->ClientID%>'); el.type = el.type == 'text' ? 'password' : 'text'" title="<%[ Show/hide password ]%>"><i class="fa fa-eye"></i></a>
					&nbsp;<a href="javascript:void(0)" onclick="document.getElementById('<%=$this->UserPassword->ClientID%>').value = get_random_string('ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_~!@#$%^&*()_+}{|?[]\\/.,', 10); return false;" title="<%[ Generate new password ]%>"><i class="fas fa-random"></i></a>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserRoles" Text="<%[ Roles: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveListBox
							ID="UserRoles"
							SelectionMode="Multiple"
							Rows="6"
							CssClass="w3-select w3-border"
							AutoPostBack="false"
						/>
						<com:TRequiredFieldValidator
							ValidationGroup="UserGroup"
							ControlToValidate="UserRoles"
							ErrorMessage="<%[ At least one role must be selected. ]%>"
							ControlCssClass="field_invalid"
							Display="None"
						/>
						<p style="margin: 0 16px 0 0"><%[ Use CTRL + left-click to multiple item selection ]%></p>
					</div> &nbsp;<i class="fa fa-asterisk w3-text-red opt_req"></i>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third">&nbsp;</div>
					<div class="w3-half">
						<com:TActiveRadioButton
							ID="UserAPIHostsOpt"
							GroupName="SelectAPIHosts"
							Checked="true"
							CssClass="w3-radio"
							Attributes.onclick="$('#user_window_api_host_groups').hide();$('#user_window_api_hosts').show();"
						/>
						<com:TLabel
							ForControl="UserAPIHostsOpt"
							CssClass="normal w3-radio"
							Style="vertical-align: super"
							Text="<%[ Use API hosts ]%>"
						/>
					</div>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third">&nbsp;</div>
					<div class="w3-half">
						<com:TActiveRadioButton
							ID="UserAPIHostGroupsOpt"
							GroupName="SelectAPIHosts"
							CssClass="w3-radio"
							Attributes.onclick="$('#user_window_api_hosts').hide();$('#user_window_api_host_groups').show();"
						/>
						<com:TLabel
							ForControl="UserAPIHostGroupsOpt"
							CssClass="normal w3-radio"
							Style="vertical-align: super"
							Text="<%[ Use API host groups ]%>"
						/>
					</div>
				</div>
				<div id="user_window_api_hosts" class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserAPIHosts" Text="<%[ API hosts: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveListBox
							ID="UserAPIHosts"
							SelectionMode="Multiple"
							Rows="6"
							CssClass="w3-select w3-border"
							AutoPostBack="false"
						/>
						<p style="margin: 0 16px 0 0"><%[ Use CTRL + left-click to multiple item selection ]%></p>
					</div>
				</div>
				<div id="user_window_api_host_groups" class="w3-row directive_field" style="display: none">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserAPIHostGroups" Text="<%[ API host groups: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveListBox
							ID="UserAPIHostGroups"
							SelectionMode="Multiple"
							Rows="6"
							CssClass="w3-select w3-border"
							AutoPostBack="false"
						/>
						<com:TRequiredFieldValidator
							ValidationGroup="UserGroup"
							ControlToValidate="UserAPIHostGroups"
							ErrorMessage="<%[ Field required. ]%>"
							ControlCssClass="field_invalid"
							Display="Dynamic"
						>
							<prop:ClientSide.OnValidate>
								const radio = document.getElementById('<%=$this->UserAPIHostGroupsOpt->ClientID%>');
								sender.enabled = radio.checked;
							</prop:ClientSide.OnValidate>
						</com:TRequiredFieldValidator>
						<p style="margin: 0 16px 0 0"><%[ Use CTRL + left-click to multiple item selection ]%></p>
					</div> &nbsp;<i class="fa fa-asterisk w3-text-red opt_req"></i>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserOrganization" Text="<%[ Organization: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveDropDownList
							ID="UserOrganization"
							CssClass="w3-select w3-border"
							AutoPostBack="false"
						/>
					</div>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserEnabled" Text="<%[ Enabled: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveCheckBox
							ID="UserEnabled"
							CssClass="w3-check"
							AutoPostBack="false"
						/>
					</div>
				</div>
				<i class="fas fa-wrench"></i> &nbsp;<a href="javascript:void(0)" onclick="$('#user_window_advanced_options').toggle('fast');"><%[ Advanced options ]%></a>
				<div id="user_window_advanced_options" style="display: none">
					<div class="w3-row directive_field" title="<%[ Comma separated IP addresses. Using asterisk character, there is also possible to provide subnet, for example: 192.168.1.* ]%>">
						<div class="w3-col w3-third"><com:TLabel ForControl="UserIps" Text="<%[ IP address restrictions: ]%>"/></div>
						<div class="w3-half">
							<com:TActiveTextBox
								ID="UserIps"
								AutoPostBack="false"
								MaxLength="500"
								CssClass="w3-input w3-border"
							/>
							<p><a href="javascript:void(0)" onclick="document.getElementById('<%=$this->UserIps->ClientID%>').value = '<%=$_SERVER['REMOTE_ADDR']%>';"><%[ Set your IP address ]%></a></p>
							<com:TActiveCustomValidator
								ID="UserIpsValidator"
								ValidationGroup="UserGroup"
								ControlToValidate="UserIps"
								OnServerValidate="validateIps"
								Display="Dynamic"
								ErrorMessage="<%[ Invalid IP address restrictions value. This field can have comma separated IP addresses only or subnet addresses like 192.168.1.* ]%>"
								ControlCssClass="field_invalid"
							/>
						</div>
					</div>
				</div>
			</div>
			<footer class="w3-container w3-center">
				<button type="button" class="w3-button w3-red" onclick="document.getElementById('user_window').style.display = 'none';"><i class="fas fa-times"></i> &nbsp;<%[ Cancel ]%></button>
				<com:TActiveLinkButton
					ID="UserSave"
					ValidationGroup="UserGroup"
					CausesValidation="true"
					OnCallback="saveUser"
					CssClass="w3-button w3-section w3-green w3-padding"
					Attributes.onclick="const fm = Prado.Validation.getForm(); return Prado.Validation.validate(fm, 'UserGroup');"
				>
					<i class="fa fa-save"></i> &nbsp;<%[ Save ]%>
				</com:TActiveLinkButton>
			</footer>
		</div>
		<com:TActiveHiddenField ID="UserOrganizationID" />
		<com:TActiveHiddenField ID="UserWindowType" />
	</div>
	<div id="user_access_window" class="w3-modal">
		<div class="w3-modal-content w3-animate-top w3-card-4">
			<header class="w3-container w3-green">
				<span onclick="oUsers.close_access_window();" class="w3-button w3-display-topright">&times;</span>
				<h2><span id="user_access_window_title"></span> - <%[ Set user API host access to resources ]%> &nbsp;<i id="get_api_host_loader" class="fa fa-sync w3-spin" style="visibility: hidden;"></i></h2>
			</header>
			<div class="w3-container w3-margin-left w3-margin-right w3-margin-top">
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserAPIHostList" Text="<%[ API host: ]%>"/></div>
					<div class="w3-twothird w3-show-inline-block">
						<com:TActiveDropDownList
							ID="UserAPIHostList"
							CssClass="w3-select w3-border"
							OnCallback="setUserAPIHostResourceAccessWindow"
							Attributes.onclick=""
						>
							<prop:ClientSide.OnLoading>
								oUsers.clear_access_window();
								oUsers.access_loading = true;
								document.getElementById('get_api_host_loader').style.visibility = 'visible';
								const err = document.getElementById('user_access_window_error');
								err.style.display = 'none';
								const sa = document.getElementById('user_access_window_select_access');
								sa.style.display = 'none';
							</prop:ClientSide.OnLoading>
							<prop:ClientSide.OnComplete>
								document.getElementById('get_api_host_loader').style.visibility = 'hidden';
								const el = document.getElementById('<%=$this->UserAPIHostList->ClientID%>');
								const sa = document.getElementById('user_access_window_select_access');
								sa.style.display = el.value ? 'block' : 'none';
								oUsers.selected_host = !!el.value;
								oUsers.access_loading = false;
								oUsers.update_access_actions();
						</prop:ClientSide.OnComplete>
						</com:TActiveDropDownList>
						<i class="fas fa-info-circle help_icon w3-text-green" onclick="$('#help_user_api_hosts').slideToggle('fast');"></i>
						&nbsp;<i class="fa fa-asterisk w3-text-red opt_req" style="vertical-align: top"></i>
						<br />
						<com:TRequiredFieldValidator
							ControlCssClass="field_invalid"
							Display="Dynamic"
							ControlToValidate="UserAPIHostList"
							ValidationGroup="UserAPIHostResourceAccessGroup"
							ErrorMessage="<%[ Field required. ]%>"
						/>
						<div id="help_user_api_hosts" class="directive_help" style="display: none">
							<%[ Select an API host to set resources and permissions. Please note that the 'Main' API host is not listed because the 'Main' is the full access API host and it should not be limited. ]%>
						</div>
					</div>
				</div>
				<div id="user_access_window_select_access" style="display: none">
					<p class="w3-small"><%[ Changes to this API host affect every user assigned to it. ]%></p>
					<div id="user_access_window_shared" class="w3-panel w3-pale-yellow w3-leftbar w3-border-orange w3-padding" style="display: none">
						<strong><%[ Shared API host ]%></strong><br />
						<%[ Changes to this API host's access settings will also affect other users assigned to it. ]%>
					</div>
					<div class="w3-row w3-margin-top w3-margin-bottom">
						<a href="javascript:void(0)" onclick="oUsers.show_access_tab('access');">
							<div id="user_access_window_tab_access" class="subtab_btn w3-half w3-bottombar w3-hover-light-grey w3-padding w3-border-red"><%[ Resource access ]%></div>
						</a>
						<a href="javascript:void(0)" onclick="oUsers.show_access_tab('permissions');">
							<div id="user_access_window_tab_permissions" class="subtab_btn w3-half w3-bottombar w3-hover-light-grey w3-padding"><%[ Resource permissions ]%></div>
						</a>
					</div>
					<div id="user_access_window_access_panel" class="subtab_item">
				<h3><%[ Resource access ]%></h3>
				<p class="italic"><%[ Manage access to Bacula resources through Console ACLs. ]%></p>
				<div id="user_access_window_error" class="w3-panel w3-pale-yellow w3-leftbar w3-border-orange w3-padding" style="display: none"></div>
					<div class="w3-row directive_field">
						<p><com:TActiveRadioButton
							ID="UserAPIHostResourceAccessAllResources"
							GroupName="UserAPIHostResourceAccess"
							CssClass="w3-radio"
							Attributes.onclick="$('#user_access_window_select_jobs').slideUp(); oUsers.stop_access_preview();"
							Checked="true"
							/> <label for="<%=$this->UserAPIHostResourceAccessAllResources->ClientID%>"><%[ Access to all shared API host resources (all jobs, all clients, all storages...etc.) ]%></label><br /><span class="w3-small w3-margin-left"><%[ This API host will not be limited by an assigned Console ACL. Resource permissions are unchanged. ]%></span></p>
						<p><com:TActiveRadioButton
							ID="UserAPIHostResourceAccessSelectedResources"
							GroupName="UserAPIHostResourceAccess"
							CssClass="w3-radio"
							Attributes.onclick="$('#user_access_window_select_jobs').slideDown(); oUsers.stop_access_preview();"
							/> <label for="<%=$this->UserAPIHostResourceAccessSelectedResources->ClientID%>"><%[ Access to selected resources only ]%></label></p>
					</div>
					<div id="user_access_window_select_jobs" class="w3-row directive_field" style="display: none">
						<div id="user_access_window_console" class="w3-section" style="display: none"><%[ Bacula Console ACL ]%>: <strong><%[ Assigned ]%></strong></div>
						<div class="w3-col w3-third"><com:TLabel ForControl="UserAPIHostResourceAccessJobs" Text="<%[ API host jobs: ]%>"/></div>
						<div class="w3-twothird">
							<com:TActiveListBox
								ID="UserAPIHostResourceAccessJobs"
								SelectionMode="Multiple"
								Rows="10"
								CssClass="w3-select w3-border"
								ValidationGroup="UserAPIHostResourceAccessGroup"
								AutoPostBack="false"
							Attributes.onchange="oUsers.preview_selection_changed();"
							/> &nbsp;<i class="fa fa-asterisk w3-text-red opt_req" style="vertical-align: top"></i>
							<com:TRequiredFieldValidator
								ControlCssClass="field_invalid"
								Display="Dynamic"
								ControlToValidate="UserAPIHostResourceAccessJobs"
								ValidationGroup="UserAPIHostResourceAccessGroup"
								ErrorMessage="<%[ Field required. ]%>"
							>
								<prop:ClientSide.OnValidate>
									const radio = document.getElementById('<%=$this->UserAPIHostResourceAccessSelectedResources->ClientID%>');
									sender.enabled = radio.checked;
								</prop:ClientSide.OnValidate>
							</com:TRequiredFieldValidator>

							<p style="margin: 0 16px 0 0"><%[ Use CTRL + left-click to multiple item selection ]%></p>
						</div>
						<com:TActiveLinkButton
							ID="UserAPIHostResourceAccessPreview"
							Attributes.onclick="if (this.classList.contains('w3-disabled')) { return false; } oUsers.begin_access_preview();"
							ClientSide.OnComplete="oUsers.finish_access_preview();"
							ClientSide.OnFailure="oUsers.finish_access_preview();"
							OnCallback="previewUserAPIHostResourceAccess"
							CausesValidation="false"
							CssClass="w3-button w3-green w3-section"
						>
							<i class="fa fa-eye"></i> &nbsp;<%[ Generate preview ]%>
						</com:TActiveLinkButton>
					</div>
				<div id="user_access_window_preview" class="w3-card w3-light-grey w3-round w3-section w3-display-container" style="display: none; padding: 24px; white-space: normal; overflow-wrap: anywhere">
					<i id="user_access_window_preview_loading" class="fa-solid fa-sync fa-spin w3-large w3-text-green w3-display-topright w3-margin" style="display: none" aria-hidden="true"></i>
					<div id="user_access_window_preview_content"></div>
				</div>
				<div id="user_access_window_preview_pending" style="display: none"></div>
				<div id="user_access_window_access_success" class="w3-panel w3-pale-green w3-leftbar w3-border-green w3-padding" style="display: none"><%[ Resource access saved. ]%></div>
					</div>
					<div id="user_access_window_permissions_panel" class="subtab_item" style="display: none">
						<h3><%[ Resource permissions ]%></h3>
						<p class="italic"><%[ Manage permissions for reading and modifying Bacula configuration resources. ]%></p>
						<p class="italic"><%[ By default, all resources have read-write permissions. ]%></p>
						<com:Bacularis.Common.Portlets.BaculaResourcePermissions
							ID="UserAPIHostResourcePermissions"
						/>
						<div id="user_permissions_window_error" class="w3-panel w3-pale-yellow w3-leftbar w3-border-orange w3-padding" style="display: none"></div>
						<div id="user_permissions_window_success" class="w3-panel w3-pale-green w3-leftbar w3-border-green w3-padding" style="display: none"><%[ Resource permissions saved. ]%></div>
					</div>
				</div>

			</div>
			<footer class="w3-container w3-center w3-padding">
				<button type="button" class="w3-button w3-green w3-padding" onclick="oUsers.close_access_window();"><i class="fas fa-times"></i> &nbsp;<%[ Close ]%></button>
				<span id="user_access_window_access_save" style="display: none; pointer-events: none; opacity: 0.5">
					<com:TActiveLinkButton
						ID="UserAPIHostResourceAccessSave"
						ValidationGroup="UserAPIHostResourceAccessGroup"
						CausesValidation="true"
						OnCallback="saveUserAPIHostResourceAccess"
						ClientSide.OnLoading="oUsers.access_save_started();"
						ClientSide.OnComplete="oUsers.access_save_finished();"
						ClientSide.OnFailure="oUsers.access_save_finished();"
						CssClass="w3-button w3-green w3-padding"
					>
						<i class="fa fa-save"></i> &nbsp;<%[ Save ]%>
					</com:TActiveLinkButton>
				</span>
				<span id="user_access_window_permissions_save" style="display: none; pointer-events: none; opacity: 0.5">
					<com:TActiveLinkButton
						ID="UserAPIHostResourcePermissionsSave"
						CausesValidation="false"
						OnCallback="saveUserAPIHostResourcePermissions"
						Attributes.onclick="<%=$this->UserAPIHostResourcePermissions->ClientID%>ResourcePermissions.save_user_props();"
						ClientSide.OnLoading="oUsers.permissions_save_started();"
						ClientSide.OnComplete="oUsers.permissions_save_finished();"
						ClientSide.OnFailure="oUsers.permissions_save_finished();"
						CssClass="w3-button w3-green w3-padding"
					>
						<i class="fa fa-save"></i> &nbsp;<%[ Save ]%>
					</com:TActiveLinkButton>
				</span>
			</footer>
			<com:TActiveHiddenField ID="UserAPIHostResourceAccessUserId" />
			<com:TActiveHiddenField ID="UserAPIHostResourceAccessOrgId" />
		</div>
		<com:TCallback
			ID="UserAPIHostResourceAccessRetry"
			OnCallback="retryUserAPIHostResourceAccess"
			ClientSide.OnComplete="oUsers.retry_access_complete();"
			ClientSide.OnFailure="oUsers.retry_access_complete();"
		/>
		<com:TCallback ID="LoadUserAPIHostResourceAccess" OnCallback="TemplateControl.loadUserAPIHostResourceAccessWindow">
			<prop:ClientSide.OnLoading>
				document.getElementById('get_api_host_loader').style.visibility = 'visible';
			</prop:ClientSide.OnLoading>
			<prop:ClientSide.OnComplete>
				document.getElementById('get_api_host_loader').style.visibility = 'hidden';
			</prop:ClientSide.OnComplete>
		</com:TCallback>
	</div>
	<div id="user_roles_window" class="w3-modal">
		<div class="w3-modal-content w3-animate-top w3-card-4">
			<header class="w3-container w3-green">
				<span onclick="oUserRolesWindow.show(false);" class="w3-button w3-display-topright">&times;</span>
				<h2 id="user_roles_window_title_assign" style="display: none"><%[ Assign user roles ]%></h2>
				<h2 id="user_roles_window_title_unassign" style="display: none"><%[ Unassign user roles ]%></h2>
			</header>
			<div class="w3-container w3-margin-left w3-margin-right">
				<p id="user_roles_error" class="error w3-margin-top" style="display: none"></p>
				<p id="user_roles_window_msg_assign" style="display: none">
					<%[ Select the roles you want to assign to the selected users. ]%>
				</p>
				<div id="user_roles_window_msg_unassign" style="display: none">
					<p><%[ Select the roles you want to unassign from the selected users. ]%></p>
					<p><strong><%[ Note ]%>:</strong> <%[ User must have at least one role assigned. This function protects against unassigning all roles and always keeps at least one role assigned to user. ]%></p>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserRoleList" Text="<%[ Roles: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveListBox
							ID="UserRoleList"
							SelectionMode="Multiple"
							Rows="6"
							CssClass="w3-select w3-border"
							AutoPostBack="false"
						/>
						<com:TRequiredFieldValidator
							ValidationGroup="UserRolesGroup"
							ControlToValidate="UserRoleList"
							ErrorMessage="<%[ Field required. ]%>"
							ControlCssClass="field_invalid"
							Display="Dynamic"
						/>
						<p style="margin: 0 16px 0 0"><%[ Use CTRL + left-click to multiple item selection ]%></p>
					</div> &nbsp;<i id="user_window_required" class="fa fa-asterisk w3-text-red opt_req" style="display none"></i>
				</div>
			</div>
			<footer class="w3-container w3-center w3-padding">
				<button type="button" class="w3-button w3-red w3-margin-bottom" onclick="oUserRolesWindow.show(false);"><i class="fas fa-times"></i> &nbsp;<%[ Cancel ]%></button>
				<button type="button" class="w3-button w3-green w3-margin-bottom" onclick="const fm = Prado.Validation.getForm(); return (Prado.Validation.validate(fm, 'UserRolesGroup') && oUserRolesWindow.save());"><i class="fas fa-check"></i> &nbsp;<%[ Apply ]%></button>
			</footer>
		</div>
	</div>
	<script>
var oUserRolesWindow = {
	users_func: null,
	type: null,
	types: {
		assign: 'assign',
		unassign: 'unassign'
	},
	ids: {
		win: 'user_roles_window',
		error: 'user_roles_error',
		roles: '<%=$this->UserRoleList->ClientID%>',
		title_assign: 'user_roles_window_title_assign',
		msg_assign: 'user_roles_window_msg_assign',
		title_unassign: 'user_roles_window_title_unassign',
		msg_unassign: 'user_roles_window_msg_unassign'
	},
	clear: function() {
		const roles = document.getElementById(this.ids.roles);
		for (let i = 0; i < roles.options.length; i++) {
			roles.options[i].selected = false;
		}
		const error = document.getElementById(this.ids.error);
		error.style.display = 'none';
	},
	set_user_func: function(func) {
		this.users_func = func;
	},
	set_type: function(type) {
		// Set action type
		this.type = type;

		// Prepare window for given action type
		this.prepare_type_fields();
	},
	prepare_type_fields: function() {
		const title_assign = document.getElementById(this.ids.title_assign);
		const title_unassign = document.getElementById(this.ids.title_unassign);
		const msg_assign = document.getElementById(this.ids.msg_assign);
		const msg_unassign = document.getElementById(this.ids.msg_unassign);
		if (this.type == this.types.assign) {
			title_unassign.style.display = 'none';
			msg_unassign.style.display = 'none';
			title_assign.style.display = 'block';
			msg_assign.style.display = 'block';
		} else if (this.type == this.types.unassign) {
			title_assign.style.display = 'none';
			msg_assign.style.display = 'none';
			title_unassign.style.display = 'block';
			msg_unassign.style.display = 'block';
		}
	},
	save: function() {
		const users = this.users_func();
		let cb;
		if (this.type == this.types.assign) {
			cb = <%=$this->AssignUserRolesAction->ActiveControl->Javascript%>;
		} else if (this.type == this.types.unassign) {
			cb = <%=$this->UnassignUserRolesAction->ActiveControl->Javascript%>;
		}
		cb.setCallbackParameter(users);
		cb.dispatch();
	},
	show: function(show, type) {
		const self = oUserRolesWindow;

		// Prepare given window type
		self.set_type(type);

		// Clean up before showing
		self.clear();

		// Show window
		const win = document.getElementById(self.ids.win);
		win.style.display = show ? 'block' : 'none';
	}
};
	</script>
	<div id="user_organization_window" class="w3-modal">
		<div class="w3-modal-content w3-animate-top w3-card-4">
			<header class="w3-container w3-green">
				<span onclick="oUserOrganizationWindow.show(false);" class="w3-button w3-display-topright">&times;</span>
				<h2><%[ Set user organization ]%></h2>
			</header>
			<div class="w3-container w3-margin-left w3-margin-right">
				<div id="user_organization_error" class="error w3-margin-top" style="display: none"></div>
				<p>
					<%[ Select the organization to which you want to assign the selected users. ]%>
				</p>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserOrganizationList" Text="<%[ Organization: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveDropDownList
							ID="UserOrganizationList"
							CssClass="w3-select w3-border"
							AutoPostBack="false"
						/>
					</div>
				</div>
			</div>
			<footer class="w3-container w3-center w3-padding">
				<button type="button" class="w3-button w3-red w3-margin-bottom" onclick="oUserOrganizationWindow.show(false);"><i class="fas fa-times"></i> &nbsp;<%[ Cancel ]%></button>
				<button type="button" class="w3-button w3-green w3-margin-bottom" onclick="oUserOrganizationWindow.save();"><i class="fas fa-check"></i> &nbsp;<%[ Apply ]%></button>
			</footer>
		</div>
	</div>
	<script>
var oUserOrganizationWindow = {
	users_func: null,
	ids: {
		win: 'user_organization_window',
		error: 'user_organization_error',
		organization: '<%=$this->UserOrganizationList->ClientID%>'
	},
	clear: function() {
		const organization = document.getElementById(this.ids.organization);
		organization.value = '';
		const error = document.getElementById(this.ids.error);
		error.textContent = '';
		error.style.display = 'none';
	},
	set_user_func: function(func) {
		this.users_func = func;
	},
	save: function() {
		const users = this.users_func();
		const cb = <%=$this->SetUserOrganizationAction->ActiveControl->Javascript%>;
		cb.setCallbackParameter(users);
		cb.dispatch();
	},
	set_error: function(error_text, conflicts) {
		const self = oUserOrganizationWindow;
		const error = document.getElementById(self.ids.error);
		error.textContent = '';
		error.appendChild(document.createTextNode(error_text));
		if (Array.isArray(conflicts) && conflicts.length > 0) {
			const list = document.createElement('UL');
			for (const conflict of conflicts) {
				const item = document.createElement('LI');
				item.textContent = conflict.user_id + ' (Org: ' + conflict.organization + ')';
				list.appendChild(item);
			}
			error.appendChild(list);
		}
		error.style.display = 'block';
	},
	show: function(show) {
		const self = oUserOrganizationWindow;

		// Clean up before showing
		self.clear();

		// Show window
		const win = document.getElementById(self.ids.win);
		win.style.display = show ? 'block' : 'none';
	}
};
	</script>
	<div id="user_api_hosts_groups_window" class="w3-modal">
		<div class="w3-modal-content w3-animate-top w3-card-4">
			<header class="w3-container w3-green">
				<span onclick="oUserAPIHostsGroupsWindow.show(false);" class="w3-button w3-display-topright">&times;</span>
				<h2><%[ Set API hosts or API host groups ]%></h2>
			</header>
			<div class="w3-container w3-margin-left w3-margin-right">
				<p id="user_api_hosts_groups_error" class="error w3-margin-top" style="display: none"></p>
				<p id="user_api_hosts_groups_window_msg_assign">
					<%[ Select API hosts or API host groups that you want to set for the selected users. ]%> <%[ Previous user API host setting will be overwritten by this new setting. ]%>
				</p>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third"><%[ API host method ]%>:</div>
					<div class="w3-half">
						<com:TActiveRadioButton
							ID="UserAPIHostsOption"
							GroupName="APIHostsGroups"
							Checked="true"
							CssClass="w3-radio"
							Attributes.onclick="$('#user_api_hosts_groups_window_api_host_groups').hide();$('#user_api_hosts_groups_window_api_hosts').show();"
						/>
						<com:TLabel
							ForControl="UserAPIHostsOption"
							CssClass="normal w3-radio"
							Style="vertical-align: super"
							Text="<%[ Use API hosts ]%>"
						/>
					</div>
				</div>
				<div class="w3-row directive_field">
					<div class="w3-col w3-third">&nbsp;</div>
					<div class="w3-half">
						<com:TActiveRadioButton
							ID="UserAPIHostGroupsOption"
							GroupName="APIHostsGroups"
							CssClass="w3-radio"
							Attributes.onclick="$('#user_api_hosts_groups_window_api_hosts').hide();$('#user_api_hosts_groups_window_api_host_groups').show();"
						/>
						<com:TLabel
							ForControl="UserAPIHostGroupsOption"
							CssClass="normal w3-radio"
							Style="vertical-align: super"
							Text="<%[ Use API host groups ]%>"
						/>
					</div>
				</div>
				<div id="user_api_hosts_groups_window_api_hosts" class="w3-row directive_field" style="display: none">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserAPIHostsValues" Text="<%[ API hosts: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveListBox
							ID="UserAPIHostsValues"
							SelectionMode="Multiple"
							Rows="6"
							CssClass="w3-select w3-border"
							AutoPostBack="false"
						/>
						<p style="margin: 0 16px 0 0"><%[ Use CTRL + left-click to multiple item selection ]%></p>
					</div>
				</div>
				<div id="user_api_hosts_groups_window_api_host_groups" class="w3-row directive_field" style="display: none">
					<div class="w3-col w3-third"><com:TLabel ForControl="UserAPIHostGroupsValues" Text="<%[ API host groups: ]%>"/></div>
					<div class="w3-half">
						<com:TActiveListBox
							ID="UserAPIHostGroupsValues"
							SelectionMode="Multiple"
							Rows="6"
							CssClass="w3-select w3-border"
							AutoPostBack="false"
						/>
						<com:TRequiredFieldValidator
							ValidationGroup="UserAPIHostsGroupsGroup"
							ControlToValidate="UserAPIHostGroupsValues"
							ErrorMessage="<%[ Field required. ]%>"
							ControlCssClass="field_invalid"
							Display="Dynamic"
						>
							<prop:ClientSide.OnValidate>
								const radio = document.getElementById('<%=$this->UserAPIHostGroupsOption->ClientID%>');
								sender.enabled = radio.checked;
							</prop:ClientSide.OnValidate>
						</com:TRequiredFieldValidator>
						<p style="margin: 0 16px 0 0"><%[ Use CTRL + left-click to multiple item selection ]%></p>
					</div> &nbsp;<i class="fa fa-asterisk w3-text-red opt_req"></i>
				</div>
			</div>
			<footer class="w3-container w3-center w3-padding">
				<button type="button" class="w3-button w3-red w3-margin-bottom" onclick="oUserAPIHostsGroupsWindow.show(false);"><i class="fas fa-times"></i> &nbsp;<%[ Cancel ]%></button>
				<button type="button" class="w3-button w3-green w3-margin-bottom" onclick="const fm = Prado.Validation.getForm(); return (Prado.Validation.validate(fm, 'UserAPIHostsGroupsGroup') && oUserAPIHostsGroupsWindow.save());"><i class="fas fa-check"></i> &nbsp;<%[ Apply ]%></button>
			</footer>
		</div>
	</div>
	<script>
var oUserAPIHostsGroupsWindow = {
	users_func: null,
	ids: {
		win: 'user_api_hosts_groups_window',
		error: 'user_api_hosts_groups_error',
		api_hosts_opt: '<%=$this->UserAPIHostsOption->ClientID%>',
		api_hosts_groups_opt: '<%=$this->UserAPIHostGroupsOption->ClientID%>',
		api_hosts: '<%=$this->UserAPIHostsValues->ClientID%>',
		api_hosts_groups: '<%=$this->UserAPIHostGroupsValues->ClientID%>',
		api_hosts_cont: 'user_api_hosts_groups_window_api_hosts',
		api_hosts_groups_cont: 'user_api_hosts_groups_window_api_host_groups'
	},
	clear: function() {
		// Select lists
		const api_hosts = document.getElementById(this.ids.api_hosts);
		const api_hosts_groups = document.getElementById(this.ids.api_hosts_groups);
		[api_hosts, api_hosts_groups].forEach((item) => {
			item.value = '';
		});

		// Checkboxes
		const api_hosts_opt = document.getElementById(this.ids.api_hosts_opt);
		const api_hosts_groups_opt = document.getElementById(this.ids.api_hosts_groups_opt);
		[api_hosts_opt, api_hosts_groups_opt].forEach((item) => {
			item.checked = false;
		});

		// Hide containers
		const api_hosts_cont = document.getElementById(this.ids.api_hosts_cont);
		const api_hosts_groups_cont = document.getElementById(this.ids.api_hosts_groups_cont);
		[api_hosts_cont, api_hosts_groups_cont].forEach((item) => {
			item.style.display = 'none';
		});

		// Error message
		const error = document.getElementById(this.ids.error);
		error.textContent = '';
		error.style.display = 'none';
	},
	set_user_func: function(func) {
		this.users_func = func;
	},
	save: function() {
		const users = this.users_func();
		const cb = <%=$this->SetUserAPIHostsGroupsAction->ActiveControl->Javascript%>;
		cb.setCallbackParameter(users);
		cb.dispatch();
	},
	show: function(show) {
		const self = oUserAPIHostsGroupsWindow;

		// Clean up before showing
		self.clear();

		// Show window
		const win = document.getElementById(self.ids.win);
		win.style.display = show ? 'block' : 'none';
	}
};
	</script>
</div>
