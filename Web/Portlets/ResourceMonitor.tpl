<script>
var oMonitor;
var default_refresh_interval = 60000;
var default_fast_refresh_interval = 10000;
var last_callback_time = 0;
var callback_time_offset = 0;
var oData;
var MonitorCalls = [];
var MonitorCallsInterval = [];
let DATA_AGE = <%=$this->job_age_on_job_status_graph%>;
$(function() {
/**
 * Resource monitor supporting two request modes:
 *
 * Main refresh:
 * Periodically refreshes resources according to their individual
 * intervals and executes common UI and Monitor callbacks.
 *
 * Resources-only refresh:
 * Performs initial loading of deferred or on-demand resources
 * without affecting the main refresh schedule.
 *
 * Resource options:
 *   interval - minimum time between resource refreshes (seconds)
 *   delay    - initial loading delay after the first successful
 *              main response (seconds)
 *   cb       - callback executed after a successful resource fetch
 *
 * Only one Monitor request can be active at a time.
 */
	const oBacularisMonitor = {
		refresh: {},
		loaded: {},
		deferred: {},
		main_ready_at: null,
		next_main_refresh: null,
		monitor_request: null,
		requested_resources: [],
		pending_resources: new Set(),
		force_refresh_pending: false,
		automatic_refresh_pending: false,
		monitor_context: null,
		timeout_handler: null,
		local_param_keys: ['interval', 'delay', 'cb'],
		resource_data_keys: {
			jobs: ['jobs', 'terminated_jobs'],
			clients: ['clients'],
			pools: ['pools'],
			job_totals: ['jobtotals'],
			dbsize: ['dbsize'],
			status_schedule: ['status_schedule']
		},

		/**
		 * Reset resource state when the Monitor parameters or data age change.
		 * Responses belonging to the previous context are discarded.
		 */
		update_context: function(context) {
			if (this.monitor_context === context) {
				return false;
			}
			this.monitor_context = context;
			this.refresh = {};
			this.loaded = {};
			this.deferred = {};
			this.main_ready_at = null;
			this.next_main_refresh = null;
			this.requested_resources = [];
			this.pending_resources.clear();
			this.force_refresh_pending = false;
			this.automatic_refresh_pending = this.monitor_request !== null;
			oData = undefined;
			return true;
		},

		/**
		 * Check whether the resource has been successfully loaded
		 * in the current Monitor context.
		 */
		is_loaded: function(resource) {
			const monitor_params = typeof(MonitorParams) == 'object' && MonitorParams !== null ? MonitorParams : {};
			const context = JSON.stringify([monitor_params, DATA_AGE]);
			this.update_context(context);
			return typeof(resource) == 'string' && this.resource_data_keys.hasOwnProperty(resource) &&
				monitor_params.hasOwnProperty(resource) && this.loaded[resource] === true;
		},

		/**
		 * Request initial loading of selected resources without waiting
		 * for their configured delay. Already loaded or requested resources
		 * are skipped.
		 */
		load_resources: function(resources) {
			if (!Array.isArray(resources)) {
				return null;
			}
			const monitor_params = typeof(MonitorParams) == 'object' && MonitorParams !== null ? MonitorParams : {};
			const requested = resources.filter(resource => typeof(resource) == 'string' &&
				this.resource_data_keys.hasOwnProperty(resource) && monitor_params.hasOwnProperty(resource));
			if (requested.length === 0) {
				return null;
			}
			const context = JSON.stringify([monitor_params, DATA_AGE]);
			const context_changed = this.update_context(context);
			for (const resource of requested) {
				if (!this.loaded[resource] && !this.requested_resources.includes(resource)) {
					this.pending_resources.add(resource);
				}
			}
			if (this.pending_resources.size === 0 || this.monitor_request) {
				return this.monitor_request;
			}
			if (context_changed || this.next_main_refresh === null) {
				return this.request(false);
			}
			return this.main_ready_at === null ? null : this.run_scheduled();
		},
		prepare_params: function(monitor_params, force, resources_only) {
			const params = {};
			const now = Date.now();
			for (const resource of Object.keys(monitor_params)) {
				const value = monitor_params[resource];
				const interval = value && typeof(value) == 'object' && !Array.isArray(value) ? value.interval : null;
				const delay = value && typeof(value) == 'object' && !Array.isArray(value) ? value.delay : null;

				/**
				 * Resources-only requests fetch only unloaded resources
				 * whose delay has expired or which have been requested on demand.
				 */
				if (resources_only && (this.loaded[resource] || (!this.pending_resources.has(resource) &&
					(!this.deferred[resource] || now < this.deferred[resource])))) {
					continue;
				}

				// Respect the initial loading delay during non-forced main refreshes.
				if (!resources_only && !force && !this.pending_resources.has(resource) && !this.loaded[resource] && Number.isFinite(delay) && delay > 0 &&
					(this.main_ready_at === null || (this.deferred[resource] && now < this.deferred[resource]))) {
					continue;
				}

				// Skip resources whose individual refresh interval has not elapsed.
				if (!resources_only && !force && this.resource_data_keys.hasOwnProperty(resource) && Number.isFinite(interval) && interval > 0 && this.refresh[resource] && now < this.refresh[resource]) {
					continue;
				}

				if (value && typeof(value) == 'object' && !Array.isArray(value)) {
					// Full object resource value
					const resource_params = {};
					for (const key of Object.keys(value)) {
						// Exclude client-side Monitor options from the server request.
						if (!this.local_param_keys.includes(key)) {
							resource_params[key] = value[key];
						}
					}
					params[resource] = Object.keys(resource_params).length > 0 ? resource_params : null;
				} else {
					// Simple flat resource value
					params[resource] = value;
				}
			}
			return params;
		},

		/**
		 * Expand the compact job response into the original oData format,
		 * restoring terminated and running job arrays.
		 */
		expand_jobs: function(response, fetched_resources, params, resources_only) {
			const has_indices = response.hasOwnProperty('running_job_indices');
			const has_source = response.hasOwnProperty('running_jobs_from_jobs');
			if (!fetched_resources.includes('jobs')) {
				if (has_indices || has_source) {
					throw new Error('Invalid Monitor job data.');
				}
				return;
			}
			if (!params.hasOwnProperty('jobs')) {
				throw new Error('Invalid Monitor job data.');
			}
			if (!has_indices && !has_source) {
				if (!Array.isArray(response.jobs) || !Array.isArray(response.terminated_jobs) || !Array.isArray(response.running_jobs)) {
					throw new Error('Invalid Monitor job data.');
				}
				return;
			}
			const running_from_jobs = response.running_jobs_from_jobs === true;
			const expected_source = !resources_only && (!params.jobs || params.jobs === '0' ||
				(Array.isArray(params.jobs) && params.jobs.length === 0));
			if (!has_indices || !Array.isArray(response.jobs) || !Array.isArray(response.running_job_indices) ||
				response.hasOwnProperty('terminated_jobs') || running_from_jobs !== expected_source ||
				(has_source && !running_from_jobs) ||
				(running_from_jobs ? response.hasOwnProperty('running_jobs') : !Array.isArray(response.running_jobs))) {
				throw new Error('Invalid Monitor job data.');
			}
			const indices = new Set();
			for (const index of response.running_job_indices) {
				if (!Number.isInteger(index) || index < 0 || index >= response.jobs.length || indices.has(index)) {
					throw new Error('Invalid Monitor job data.');
				}
				indices.add(index);
			}
			for (const job of response.jobs) {
				if (!job || typeof(job) != 'object' || Array.isArray(job)) {
					throw new Error('Invalid Monitor job data.');
				}
			}
			response.terminated_jobs = [];
			if (running_from_jobs) {
				response.running_jobs = [];
			}
			response.jobs.forEach((job, index) => {
				if (indices.has(index)) {
					if (running_from_jobs) {
						response.running_jobs.push({...job});
					}
				} else {
					response.terminated_jobs.push({...job});
				}
			});
			delete response.running_job_indices;
			delete response.running_jobs_from_jobs;
		},

		/**
		 * Merge the response while preserving previously loaded data
		 * for resources not fetched in the current request.
		 */
		merge_data: function(response, fetched_resources, resources_only) {
			const data = Object.assign({}, oData, response);
			delete data.fetched_resources;

			// Resources-only requests must not replace the main Monitor state.
			if (resources_only && oData) {
				data.running_jobs = oData.running_jobs;
				data.messages = oData.messages;
				data.error = oData.error;
			}
			if (oData) {
				for (const resource of Object.keys(this.resource_data_keys)) {
					if (fetched_resources.includes(resource)) {
						continue;
					}
					for (const key of this.resource_data_keys[resource]) {
						if (oData.hasOwnProperty(key)) {
							data[key] = oData[key];
						}
					}
				}
			}
			oData = data;
		},

		/**
		 * Mark successfully fetched resources as loaded.
		 * Start deferred loading timers after the first successful main response.
		 */
		update_loaded: function(params, monitor_params, fetched_resources, resources_only) {
			for (const resource of Object.keys(params)) {
				if (fetched_resources.includes(resource)) {
					this.loaded[resource] = true;
					delete this.deferred[resource];
					this.pending_resources.delete(resource);
				}
			}
			if (!resources_only && this.main_ready_at === null) {
				this.main_ready_at = Date.now();
				for (const resource of Object.keys(monitor_params)) {
					const value = monitor_params[resource];
					const delay = value && typeof(value) == 'object' && !Array.isArray(value) ? value.delay : null;
					if (!this.loaded[resource] && Number.isFinite(delay) && delay > 0) {
						this.deferred[resource] = this.main_ready_at + delay * 1000;
					}
				}
			}
		},

		/**
		 * Calculate the earliest next refresh time for each
		 * successfully fetched resource.
		 */
		update_refresh: function(params, monitor_params, fetched_resources) {
			const refreshed_at = Date.now();
			for (const resource of Object.keys(params)) {
				if (!fetched_resources.includes(resource)) {
					continue;
				}
				const value = monitor_params[resource];
				const interval = value && typeof(value) == 'object' && !Array.isArray(value) ? value.interval : null;
				if (this.resource_data_keys.hasOwnProperty(resource) && Number.isFinite(interval) && interval > 0) {
					this.refresh[resource] = refreshed_at + interval * 1000;
				}
			}
		},
		run_resource_callbacks: function(params, monitor_params, fetched_resources) {
			for (const resource of Object.keys(params)) {
				if (!fetched_resources.includes(resource)) {
					continue;
				}
				const value = monitor_params[resource];
				if (value && typeof(value.cb) == 'function') {
					value.cb(oData);
				}
			}
		},
		update_ui: function() {
			const running_jobs_len = oData.running_jobs.length;
			if (typeof(job_callback_func) == 'function') {
				job_callback_func();
			}
			const running_jobs_element = document.getElementById('running_jobs');
			running_jobs_element.textContent = running_jobs_len;
			set_page_title_value(running_jobs_len);
		},

		// Execute one-time and recurring callbacks during main refreshes.
		run_callbacks: function() {
			const calls_len = MonitorCalls.length;
			for (let i = 0; i < calls_len; i++) {
				MonitorCalls[i]();
			}
			const calls_interval_len = MonitorCallsInterval.length;
			for (let i = 0; i < calls_interval_len; i++) {
				MonitorCallsInterval[i]();
			}
			if (calls_len > 0) {
				Formatters.set_formatters();
			}
			MonitorCalls = [];
		},
		response: function(response, params, context, monitor_params, resources_only) {
			const current_params = typeof(MonitorParams) == 'object' && MonitorParams !== null ? MonitorParams : {};
			const current_context = JSON.stringify([current_params, DATA_AGE]);
			if (current_context !== this.monitor_context) {
				this.update_context(current_context);
			}
			if (context !== this.monitor_context) {
				return;
			}
			if (!response || !response.error || response.error.error !== 0) {
				if (response && response.error) {
					show_error(response.error.output, response.error.error);
					if (oData) {
						oData.error = response.error;
					}
				}
				return;
			}
			const fetched_resources = Array.isArray(response.fetched_resources) ? response.fetched_resources : [];
			this.expand_jobs(response, fetched_resources, params, resources_only);
			this.merge_data(response, fetched_resources, resources_only);
			this.update_loaded(params, monitor_params, fetched_resources, resources_only);
			this.update_refresh(params, monitor_params, fetched_resources);
			this.run_resource_callbacks(params, monitor_params, fetched_resources);
			if (!resources_only) {
				this.update_ui();
				this.run_callbacks();
			}
		},

		/**
		 * Schedule the next request at the earliest main refresh
		 * or deferred resource loading deadline.
		 */
		schedule_refresh: function() {
			let next_refresh = this.next_main_refresh;
			for (const resource of Object.keys(this.deferred)) {
				next_refresh = Math.min(next_refresh, this.deferred[resource]);
			}
			this.timeout_handler = setTimeout(() => this.run_scheduled(), Math.max(0, next_refresh - Date.now()));
		},

		/**
		 * Before the next main refresh, fetch only due deferred
		 * or on-demand resources.
		 */
		run_scheduled: function() {
			const resources_only = Date.now() < this.next_main_refresh;
			return this.request(false, resources_only);
		},

		/**
		 * Process pending requests and schedule the next refresh.
		 * Resources-only requests do not change the main refresh deadline.
		 */
		complete: function(resources_only, params, context) {
			this.monitor_request = null;
			this.requested_resources = [];
			if (this.force_refresh_pending) {
				this.force_refresh_pending = false;
				this.automatic_refresh_pending = false;
				oMonitor(true);
				return;
			}
			if (this.automatic_refresh_pending || context !== this.monitor_context) {
				this.automatic_refresh_pending = false;
				this.request(false);
				return;
			}
			if (!resources_only) {
				const running_jobs = oData && Array.isArray(oData.running_jobs) ? oData.running_jobs.length : 0;
				const refresh_interval = running_jobs > 0 ? callback_time_offset + default_fast_refresh_interval : default_refresh_interval;
				this.next_main_refresh = Date.now() + refresh_interval;
			}
			for (const resource of Object.keys(params)) {
				if (this.pending_resources.has(resource) && !this.loaded[resource]) {
					this.pending_resources.delete(resource);
					if (this.deferred[resource]) {
						this.deferred[resource] = this.next_main_refresh;
					}
				}
				if (!this.loaded[resource] && this.deferred[resource] && this.deferred[resource] <= Date.now()) {
					this.deferred[resource] = Math.max(Date.now(), this.next_main_refresh);
				}
			}
			if (this.pending_resources.size > 0 && this.main_ready_at !== null) {
				this.run_scheduled();
				return;
			}
			this.schedule_refresh();
		},

		/**
		 * Serialize Monitor requests and queue refreshes requested
		 * while another request is in progress.
		 */
		request: function(force, resources_only = false) {
			const monitor_params = typeof(MonitorParams) == 'object' && MonitorParams !== null ? MonitorParams : {};
			const context = JSON.stringify([monitor_params, DATA_AGE]);
			const context_changed = this.update_context(context);
			if (this.monitor_request) {
				if (force) {
					this.force_refresh_pending = true;
				}
				return this.monitor_request;
			}
			if (context_changed) {
				resources_only = false;
			}
			const params = this.prepare_params(monitor_params, force, resources_only);
			this.requested_resources = Object.keys(params);
			if (this.timeout_handler) {
				clearTimeout(this.timeout_handler);
				this.timeout_handler = null;
			}
			let completed = false;
			const finish = () => {
				if (!completed) {
					completed = true;
					this.complete(resources_only, params, context);
				}
			};
			const data = {
				'params': params,
				'compact_jobs': 1,
				'use_limit': <%=$this->Service->getRequestedPagePath() == "Dashboard" ? '0' : '1'%>,
				'use_age': <%=$this->Service->getRequestedPagePath() == "Dashboard" ? '1' : '0'%>,
				'age': DATA_AGE
			};
			if (resources_only) {
				data.resources_only = 1;
			}
			this.monitor_request = $.ajax('<%=$this->Service->constructUrl("Monitor")%>', {
				dataType: 'json',
				type: 'post',
				data: data,
				beforeSend: () => {
					last_callback_time = new Date().getTime();
				},
				success: response => {
					try {
						this.response(response, params, context, monitor_params, resources_only);
					} catch (error) {
						finish();
						throw error;
					}
				},
				complete: finish
			});
			return this.monitor_request;
		}
	};
	oMonitor = function(force = true) {
		return oBacularisMonitor.request(force);
	};
	oMonitor.is_loaded = function(resource) {
		return oBacularisMonitor.is_loaded(resource);
	};
	oMonitor.load_resources = function(resources) {
		return oBacularisMonitor.load_resources(resources);
	};
	oMonitor(false);
});
</script>
