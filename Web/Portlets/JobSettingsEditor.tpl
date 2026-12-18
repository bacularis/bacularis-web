<div id="job_settings_window_<%=$this->ClientID%>" class="w3-modal" style="display: none">
	<div class="w3-modal-content w3-card-4 w3-animate-zoom" style="width: 90%; max-width: 760px">
		<header class="w3-container w3-green">
			<span id="job_settings_close_<%=$this->ClientID%>" class="w3-button w3-display-topright" role="button" tabindex="0" onclick="oJobSettingsEditor_<%=$this->ClientID%>.close();" onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); oJobSettingsEditor_<%=$this->ClientID%>.close(); }" aria-label="<%[ Close ]%>">
				&times;
			</span>
			<h2>
				<%[ Job settings ]%>
				&nbsp;<i id="job_settings_loader_<%=$this->ClientID%>" class="fa-solid fa-sync fa-spin w3-large" style="display: none"></i>
			</h2>
		</header>
		<div class="w3-container w3-padding">
			<div id="job_settings_error_<%=$this->ClientID%>" class="w3-text-red" role="alert" style="display: none"></div>
			<p>
				<strong><%[ Job ]%>:</strong> <span id="job_settings_job_<%=$this->ClientID%>"></span>
			</p>
			<p>
				<strong><%[ API host ]%>:</strong> <span id="job_settings_host_<%=$this->ClientID%>"></span>
			</p>
			<p>
				<strong><%[ Director ]%>:</strong> <span id="job_settings_director_<%=$this->ClientID%>"></span>
			</p>
			<h3><%[ Job freshness ]%></h3>
			<com:Bacularis.Web.Portlets.DirectiveTimePeriod
				ID="FreshnessMaxAge"
				DirectiveName="FreshnessMaxAge"
				Label="<%[ Maximum age ]%>"
				ValidationGroup="<%='JobSettings_' . $this->ClientID%>"
				Show="true"
				Required="true"
				ShowResetButton="false"
				ShowRemoveButton="false"
				TimeFormat="day"
				Doc=""
			/>
			<com:Bacularis.Web.Portlets.DirectiveTimePeriod
				ID="FreshnessWarning"
				DirectiveName="FreshnessWarning"
				Label="<%[ Warning threshold ]%>"
				ValidationGroup="<%='JobSettings_' . $this->ClientID%>"
				Show="true"
				Required="true"
				ShowResetButton="false"
				ShowRemoveButton="false"
				TimeFormat="day"
				Doc=""
			/>
			<com:Bacularis.Web.Portlets.DirectiveTimePeriod
				ID="FreshnessNotice"
				DirectiveName="FreshnessNotice"
				Label="<%[ Notice threshold ]%>"
				ValidationGroup="<%='JobSettings_' . $this->ClientID%>"
				Show="true"
				Required="true"
				ShowResetButton="false"
				ShowRemoveButton="false"
				TimeFormat="day"
				Doc=""
			/>
			<p class="w3-small"><%[ Maximum allowed time since the last successful execution of this job. Set maximum age to zero to disable freshness assessment; set optional thresholds to zero to disable them. ]%></p>
			<div class="w3-row w3-margin-bottom">
				<p class="w3-small w3-left"><%[ Reset to defaults copies the current global settings to this job. ]%></p>
				<button id="job_settings_reset_<%=$this->ClientID%>" type="button" class="w3-button w3-light-grey w3-right" onclick="oJobSettingsEditor_<%=$this->ClientID%>.reset();">
					<i class="fa fa-undo"></i> &nbsp;<%[ Reset to defaults ]%>
				</button>
			</div>
		</div>
		<footer class="w3-container w3-center w3-border-top">
			<button id="job_settings_cancel_<%=$this->ClientID%>" type="button" class="w3-button w3-red w3-section" onclick="oJobSettingsEditor_<%=$this->ClientID%>.close();">
				<i class="fa fa-times"></i> &nbsp;<%[ Cancel ]%>
			</button>
			<com:TActiveLinkButton
				ID="SaveSettings"
				CssClass="w3-button w3-green w3-section"
				CausesValidation="true"
				ValidationGroup="<%='JobSettings_' . $this->ClientID%>"
				OnClick="saveSettings"
			>
				<prop:ClientSide.OnLoading>
					oJobSettingsEditor_<%=$this->ClientID%>.start();
				</prop:ClientSide.OnLoading>
				<prop:ClientSide.OnComplete>
					oJobSettingsEditor_<%=$this->ClientID%>.finish();
				</prop:ClientSide.OnComplete>
				<prop:ClientSide.OnFailure>
					oJobSettingsEditor_<%=$this->ClientID%>.failed();
				</prop:ClientSide.OnFailure>
				<prop:ClientSide.OnException>
					oJobSettingsEditor_<%=$this->ClientID%>.failed();
				</prop:ClientSide.OnException>
				<i class="fa fa-save"></i> &nbsp;<%[ Save ]%>
			</com:TActiveLinkButton>
		</footer>
	</div>
</div>
<com:TCallback ID="OpenSettings" OnCallback="openSettings">
	<prop:ClientSide.OnComplete>
		oJobSettingsEditor_<%=$this->ClientID%>.finish();
	</prop:ClientSide.OnComplete>
	<prop:ClientSide.OnFailure>
		oJobSettingsEditor_<%=$this->ClientID%>.failed();
	</prop:ClientSide.OnFailure>
	<prop:ClientSide.OnException>
		oJobSettingsEditor_<%=$this->ClientID%>.failed();
	</prop:ClientSide.OnException>
</com:TCallback>
<com:TCallback ID="ResetSettings" OnCallback="resetSettings">
	<prop:ClientSide.OnComplete>
		oJobSettingsEditor_<%=$this->ClientID%>.finish();
	</prop:ClientSide.OnComplete>
	<prop:ClientSide.OnFailure>
		oJobSettingsEditor_<%=$this->ClientID%>.failed();
	</prop:ClientSide.OnFailure>
	<prop:ClientSide.OnException>
		oJobSettingsEditor_<%=$this->ClientID%>.failed();
	</prop:ClientSide.OnException>
</com:TCallback>
<script>
const oJobSettingsEditor_<%=$this->ClientID%> = {
	ids: {
		window: 'job_settings_window_<%=$this->ClientID%>',
		job: 'job_settings_job_<%=$this->ClientID%>',
		host: 'job_settings_host_<%=$this->ClientID%>',
		director: 'job_settings_director_<%=$this->ClientID%>',
		error: 'job_settings_error_<%=$this->ClientID%>',
		loader: 'job_settings_loader_<%=$this->ClientID%>',
		save: '<%=$this->SaveSettings->ClientID%>',
		reset: 'job_settings_reset_<%=$this->ClientID%>',
		cancel: 'job_settings_cancel_<%=$this->ClientID%>',
		close: 'job_settings_close_<%=$this->ClientID%>',
		max_age_label: '<%=$this->FreshnessMaxAge->Label->ClientID%>',
		freshness_max_age: '<%=$this->FreshnessMaxAge->Directive->ClientID%>',
		freshness_max_age_unit: '<%=$this->FreshnessMaxAge->TimeFormat->ClientID%>',
		freshness_warning: '<%=$this->FreshnessWarning->Directive->ClientID%>',
		freshness_warning_unit: '<%=$this->FreshnessWarning->TimeFormat->ClientID%>',
		freshness_notice: '<%=$this->FreshnessNotice->Directive->ClientID%>',
		freshness_notice_unit: '<%=$this->FreshnessNotice->TimeFormat->ClientID%>'
	},
	attrs: {
		freshness_max_age: '<%=\Bacularis\Web\Modules\JobSettings::SETTING_OPTIONS['freshness_max_age']%>',
		freshness_warning: '<%=\Bacularis\Web\Modules\JobSettings::SETTING_OPTIONS['freshness_warning']%>',
		freshness_notice: '<%=\Bacularis\Web\Modules\JobSettings::SETTING_OPTIONS['freshness_notice']%>'
	},
	busy: false,
	context: null,
	start: function() {
		if (this.busy) {
			return false;
		}
		this.busy = true;
		this.error('');
		const loader = document.getElementById(this.ids.loader);
		loader.style.display = 'inline-block';
		this.set_actions_disabled(true);
		return true;
	},
	finish: function() {
		this.busy = false;
		const loader = document.getElementById(this.ids.loader);
		loader.style.display = 'none';
		this.set_actions_disabled(false);
	},
	set_actions_disabled: function(disabled) {
		const save = document.getElementById(this.ids.save);
		const edit_disabled = disabled || !this.context;
		save.style.pointerEvents = edit_disabled ? 'none' : '';
		save.setAttribute('aria-disabled', edit_disabled ? 'true' : 'false');
		save.tabIndex = edit_disabled ? -1 : 0;
		const reset = document.getElementById(this.ids.reset);
		reset.disabled = edit_disabled;
		const cancel = document.getElementById(this.ids.cancel);
		cancel.disabled = disabled;
		const close = document.getElementById(this.ids.close);
		close.setAttribute('aria-disabled', disabled ? 'true' : 'false');
		close.tabIndex = disabled ? -1 : 0;
	},
	failed: function() {
		this.finish();
		this.error(<%=BTranslate::js('Error while loading data.')%>);
	},
	error: function(message) {
		const error = document.getElementById(this.ids.error);
		error.textContent = message;
		error.style.display = message ? 'block' : 'none';
	},
	error_cb: function(message, valid_context) {
		const editor = oJobSettingsEditor_<%=$this->ClientID%>;
		if (!valid_context) {
			editor.context = null;
		}
		editor.error(message);
		editor.set_actions_disabled(editor.busy);
	},
	open: function(job) {
		if (!this.start()) {
			return;
		}
		this.context = null;
		const job_name = document.getElementById(this.ids.job);
		const host = document.getElementById(this.ids.host);
		const director = document.getElementById(this.ids.director);
		job_name.textContent = job;
		host.textContent = '';
		director.textContent = '';
		for (const name of Object.values(this.attrs)) {
			const value = document.getElementById(this.ids[name]);
			value.value = '';
		}
		const modal = document.getElementById(this.ids.window);
		modal.style.display = 'block';
		const cb = <%=$this->OpenSettings->ActiveControl->Javascript%>;
		cb.setCallbackParameter(job);
		cb.dispatch();
	},
	loaded_cb: function(data) {
		oJobSettingsEditor_<%=$this->ClientID%>.loaded(data);
	},
	loaded: function(data) {
		this.context = data.context;
		const job = document.getElementById(this.ids.job);
		const host = document.getElementById(this.ids.host);
		const director = document.getElementById(this.ids.director);
		job.textContent = data.context.job;
		host.textContent = data.context.host;
		director.textContent = data.context.director;
		const max_age_label = document.getElementById(this.ids.max_age_label);
		max_age_label.textContent = data.context.backup ? <%=BTranslate::js('Maximum age (RPO)')%> : <%=BTranslate::js('Maximum age')%>;
		this.set_values(data.settings);
	},
	set_values: function(settings) {
		for (const name of Object.values(this.attrs)) {
			const seconds = Number(settings[name]);
			const formatted = Number.isSafeInteger(seconds) ?
				Units.format_time_period(seconds, null, false) :
				{value: String(settings[name]), format: 'second'};
			const value = document.getElementById(this.ids[name]);
			const unit = document.getElementById(this.ids[name + '_unit']);
			value.value = formatted.value;
			unit.value = formatted.format;
		}
	},
	reset: function() {
		if (!this.context || !this.start()) {
			return;
		}
		const cb = <%=$this->ResetSettings->ActiveControl->Javascript%>;
		cb.dispatch();
	},
	reset_cb: function(settings) {
		oJobSettingsEditor_<%=$this->ClientID%>.set_values(settings);
	},
	saved_cb: function() {
		const self = oJobSettingsEditor_<%=$this->ClientID%>;
		self.close(true);
		if (typeof self.on_saved === 'function') {
			self.on_saved(self.context);
		}
	},
	close: function(force) {
		if (this.busy && !force) {
			return;
		}
		const modal = document.getElementById(this.ids.window);
		modal.style.display = 'none';
	},
};
window.oJobSettingsEditor_<%=$this->ClientID%> = oJobSettingsEditor_<%=$this->ClientID%>;
</script>
