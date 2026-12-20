var Units = {
	units: {
		size: [
			{short: '',  long: 'B', value: 1},
			{short: 'kb', long: 'kB', value: 1000},
			{short: 'k', long: 'KiB', value: 1024},
			{short: 'mb', long: 'MB', value: 1000},
			{short: 'm', long: 'MiB', value: 1024},
			{short: 'gb', long: 'GB', value: 1000},
			{short: 'g', long: 'GiB', value: 1024},
			{short: 'tb', long: 'TB', value: 1000},
			{short: 't', long: 'TiB', value: 1024},
			{short: 'pb', long: 'PB', value: 1000},
			{short: 'p', long: 'PiB', value: 1024}
		],
		speed: [
			{short: '',  long: 'B/s', value: 1},
			{short: 'kb/s', long: 'kB/s', value: 1000},
			{short: 'k/s', long: 'KiB/s', value: 1024},
			{short: 'mb/s', long: 'MB/s', value: 1000},
			{short: 'm/s', long: 'MiB/s', value: 1024},
			{short: 'gb/s', long: 'GB/s', value: 1000},
			{short: 'g/s', long: 'GiB/s', value: 1024}
		],
		time: [
			{long: 'second', value: 1, full: 1},
			{long: 'minute', value: 60, full: 60},
			{long: 'hour', value: 60, full: 3600},
			{long: 'day', value: 24, full: 86400}
		],
		number: [
			{short: '', long: '', value: 1000},
			{short: 'k', long: 'K', value: 1000},
			{short: 'm', long: 'M', value: 1000},
			{short: 'g', long: 'G', value: 1000},
			{short: 't', long: 'T', value: 1000},
			{short: 'p', long: 'P', value: 1000},
			{short: 'e', long: 'E', value: 1000}
		]
	},
	get_size: function(size, unit_value) {
		var dec_size;
		var units = [];
		for (var u in Units.units.size) {
			if ([1, unit_value].indexOf(Units.units.size[u].value) !== -1) {
				units.push(Units.units.size[u].long);
			}
		}
		if (size === null) {
			size = 0;
		}

		var size_pattern = new RegExp('^[\\d\\.]+(' + units.join('|') + ')$');
		if (size_pattern.test(size.toString())) {
			// size is already formatted
			dec_size = size;
		} else {
			units.shift(); // remove byte unit
			size = parseInt(size, 10);
			var unit;
			dec_size = size.toString();
			while(size >= unit_value) {
				size /= unit_value;
				unit = units.shift();
			}
			if (unit) {
				dec_size = (Math.floor(size * 10) / 10).toFixed(1);
				dec_size += unit;
			} else if (size > 0) {
				dec_size += 'B';
			}
		}
		return dec_size;
	},
	get_decimal_size: function(size) {
		return this.get_size(size, 1000);
	},
	get_binary_size: function(size) {
		return this.get_size(size, 1024);
	},
	get_formatted_size: function(size) {
		var value = '';
		if (typeof(SIZE_VALUES_UNIT) === 'string') {
			if (SIZE_VALUES_UNIT === 'decimal') {
				value = this.get_decimal_size(size);
			} else if (SIZE_VALUES_UNIT === 'binary') {
				value = this.get_binary_size(size);
			}
		}
		return value;
	},
	get_number_short: function(number) {
		const num = parseInt(number) || 0;
		let num_copy = num;

		// divide the number
		let result;
		let cnt = 0;
		for (let i = 0; i < Units.units.number.length; i++) {
			result = num_copy / Units.units.number[i].value;
			if (result >= 1) {
				num_copy = result;
				cnt++;
				continue;
			}
			break;
		}

		// get unit prefix
		let unit = Units.units.number[cnt].long;

		// check rest if plus is needed
		const rest = num % Math.pow(1000, cnt);
		if (rest > 0) {
			unit += '+';
		}
		return (parseInt(num_copy, 10) + unit);
	},
	format_size: function(size_bytes, format) {
		var reminder;
		var f = this.units.size[0].long;
		for (var i = 0; i < this.units.size.length; i++) {
			if (this.units.size[i].long != format && size_bytes) {
				reminder = size_bytes % this.units.size[i].value
				if (reminder === 0) {
					size_bytes /= this.units.size[i].value;
					f = this.units.size[i].long;
					continue;
				}
				break;
			}
		}
		var ret = {value: size_bytes, format: f};
		return ret;
	},
	format_time_period: function(time_seconds, format, float_val) {
		var reminder;
		var f = this.units.time[0].long;
		for (var i = 0; i < this.units.time.length; i++) {
			if (this.units.time[i].long != format && time_seconds) {
				reminder = time_seconds % this.units.time[i].value;
				if (reminder === 0 || (float_val && time_seconds >= this.units.time[i].value)) {
					time_seconds /= this.units.time[i].value;
					f = this.units.time[i].long;
					continue;
				}
				break;
			}
		}
		var ret = {value: time_seconds, format: f};
		return ret;
	},
	format_time_duration: function(time_seconds, long_unit) {
		let ret = ''
		let val = 0;
		let pval = time_seconds;
		const funit = (val, u) => {
			let ret = '';
			if (long_unit) {
				ret = ' ' + u.long;
				if (val > 1) {
					ret += 's';
				}
			} else {
				ret = u.long[0];
			}
			return ret;
		};
		for (let i = this.units.time.length - 1; i >= 0; i--) {
			val = pval / this.units.time[i].full;
			if (val >= 1) {
				pval = time_seconds % this.units.time[i].full;
				ret += ' ' + parseInt(val, 10) + funit(val, this.units.time[i]);
			}
		}
		if (!ret) {
			ret = '0' + funit(0, this.units.time[0]);
		}
		return ret;
	},
	format_date: function(timestamp, is_utc) {
		if (typeof(timestamp) === 'string') {
			timestamp = parseInt(timestamp, 10);
		}
		if (timestamp < 9999999999) {
			timestamp *= 1000;
		}
		var d = new Date(timestamp);
		var dt = DATE_TIME_FORMAT;
		let r;
		if (dt.indexOf('Y') !== -1) { // full 4 digits year, ex. 2021
			r = is_utc ? d.getFullYear() : d.getUTCFullYear()
			dt = dt.replace(/Y/g, r);
		}
		if (dt.indexOf('y') !== -1) { // 2 digits year, ex, 21
			r = is_utc ? d.getFullYear() : d.getUTCFullYear();
			dt = dt.replace(/y/g, ('0' + r).slice(-2));
		}
		if (dt.indexOf('M') !== -1) { // 2 digits month 01..12
			r = is_utc ? d.getMonth() : d.getUTCMonth();
			dt = dt.replace(/M/g, ('0' + (r + 1)).slice(-2));
		}
		if (dt.indexOf('m') !== -1) { // 1-2 digits month 1..12
			r = is_utc ? d.getMonth() : d.getUTCMonth();
			dt = dt.replace(/m/g, (r + 1));
		}
		if (dt.indexOf('D') !== -1) { // 2 digits day 01..31
			r = is_utc ? d.getDate() : d.getUTCDate();
			dt = dt.replace(/D/g, ('0' + r).slice(-2));
		}
		if (dt.indexOf('d') !== -1) { // 1-2 digits day 1..31
			r = is_utc ? d.getDate() : d.getUTCDate();
			dt = dt.replace(/d/g, r);
		}
		if (dt.indexOf('H') !== -1) { // 2 digits 24-hour format hour 00..23
			r = is_utc ? d.getHours() : d.getUTCHours();
			dt = dt.replace(/H/g, ('0' + r).slice(-2));
		}
		if (dt.indexOf('h') !== -1) { // 1-2 digits 24-hour format hour 0..23
			r = is_utc ? d.getHours() : d.getUTCHours();
			dt = dt.replace(/h/g, r);
		}
		if (dt.indexOf('G') !== -1) { // 2 digits 12-hour format hour value 01..12
			r = is_utc ? d.getHours() : d.getUTCHours();
			var hours = r % 12;
			hours = hours ? hours : 12;
			dt = dt.replace(/G/g, ('0' + hours).slice(-2));
		}
		if (dt.indexOf('g') !== -1) { // 1-2 digits 12-hour format hour value 1..12
			r = is_utc ? d.getHours() : d.getUTCHours();
			var hours = r % 12;
			hours = hours ? hours : 12;
			dt = dt.replace(/g/g, hours);
		}
		if (dt.indexOf('I') !== -1) { // 2 digits minutes 00..59
			r = is_utc ? d.getMinutes() : d.getUTCMinutes();
			dt = dt.replace(/I/g, ('0' + r).slice(-2));
		}
		if (dt.indexOf('i') !== -1) { // 1-2 digits minutes 0..59
			r = is_utc ? d.getMinutes() : d.getUTCMinutes();
			dt = dt.replace(/i/g, r);
		}
		if (dt.indexOf('S') !== -1) { // 2 digits seconds 00..23
			r = is_utc ? d.getSeconds() : d.getUTCSeconds();
			dt = dt.replace(/S/g, ('0' + r).slice(-2));
		}
		if (dt.indexOf('s') !== -1) { // 1-2 digits seconds 0..23
			r = is_utc ? d.getSeconds() : d.getUTCSeconds();
			dt = dt.replace(/s/g, r);
		}
		if (dt.indexOf('p') !== -1) { // AM/PM value
			r = is_utc ? d.getHours() : d.getUTCHours();
			var am_pm = r >= 12 ? 'PM' : 'AM';
			dt = dt.replace(/p/g, am_pm);
		}
		if (dt.indexOf('R') !== -1) { // 24-hours format time value 17:22:41
			r = is_utc ? d.getMinutes() : d.getUTCMinutes();
			var minutes = ('0' + r).slice(-2);
			r = is_utc ? d.getSeconds() : d.getUTCSeconds();
			var seconds = ('0' + r).slice(-2);
			r = is_utc ? d.getHours() : d.getUTCHours();
			dt = dt.replace(/R/g, r + ':' + minutes + ':' + seconds);
		}
		if (dt.indexOf('r') !== -1) { // time in digits 12-hours format 11:05:12 AM
			r = is_utc ? d.getHours() : d.getUTCHours();
			var am_pm = r >= 12 ? 'PM' : 'AM';
			var hours = r % 12;
			hours = hours ? hours : 12;
			r = is_utc ? d.getMinutes() : d.getUTCMinutes();
			var minutes = ('0' + r).slice(-2);
			r = is_utc ? d.getSeconds() : d.getUTCSeconds();
			var seconds = ('0' + r).slice(-2);
			dt = dt.replace(/r/g, hours + ':' + minutes + ':' + seconds + ' ' + am_pm);
		}
		return dt;
	},
	format_date_str: function(date, is_utc) {
		var d = date;
		if (/^\d{4}-\d{2}-\d{2} \d{1,2}:\d{2}:\d{2}$/.test(d)) {
			var t = date_time_to_ts(d);
			if (typeof(t) == 'number' && t >= 0) {
				d = Units.format_date(t, is_utc);
			}
		}
		return d;
	},
	format_speed: function(speed_bytes, format, float_val, decimal) {
		var reminder;
		var f = this.units.speed[0].long;
		for (var i = 0; i < this.units.speed.length; i++) {
			if (this.units.speed[i].long != format && speed_bytes) {
				if (decimal && [1, 1000].indexOf(this.units.speed[i].value) == -1) {
					continue;
				}
				reminder = speed_bytes % this.units.speed[i].value;
				if (reminder === 0 || (float_val && speed_bytes >= this.units.speed[i].value)) {
					speed_bytes /= this.units.speed[i].value;
					f = this.units.speed[i].long;
					continue;
				}
				break;
			}
		}
		return {value: speed_bytes, format: f};
	},
	get_short_unit_by_long: function(unit_type, unit_long) {
		var unit_short = '';
		for (var i = 0; i < this.units[unit_type].length; i++) {
			if (this.units[unit_type][i].long === unit_long) {
				unit_short = this.units[unit_type][i].short;
				break;
			}
		}
		return unit_short;
	},
	get_time_diff_duration: function(ts_from, ts_to, long_unit) {
		const time_diff = ts_to - ts_from;
		return this.format_time_duration(time_diff, long_unit);
	}
}

var Strings = {
	limits: {
		label: 19
	},
	get_short_label: function(txt, len) {
		const size = len || this.limits.label;
		const cut = ((size - 2) / 2);
		let short_txt = txt;
		if (txt.length > size) {
			short_txt = txt.substr(0, cut) + '..' + txt.substr(-cut);
		}
		return short_txt;
	}
};

const Numbers = {
	parse_non_negative_integer: function(value) {
		if (typeof value !== 'number' &&
			(typeof value !== 'string' || !/^\d+$/.test(value) || /[\r\n]/.test(value))) {
			return null;
		}
		const number = Number(value);
		return Number.isSafeInteger(number) && number >= 0 ? number : null;
	},
	add_commas: function(val) {
		if (typeof(val) != 'string') {
			if ((val).toString) {
				val = val.toString();
			} else {
				// Value that is not string and does not provide method to convert to string
				return val;
			}
		}
		let result = '';
		if (val.length > 3) {
			const new_arr = [];
			const val_arr = val.split('');
			const arr_len = val_arr.length;
			for (let i = (arr_len - 1), j = 1; i >= 0; i--, j++) {
				new_arr.push(val_arr[i]);
				if (i > 0 && j % 3 == 0) {
					new_arr.push(',');
				}
			}
			result = new_arr.reverse().join('');
		} else {
			result = val;
		}
		return result;
	}
};

const PieGraphBase  = {
	pie_label_formatter: function (total, value) {
		var percents =  (100 * value / total).toFixed(1);
		if (percents >= 1) {
			percents = percents.toString() + '%';
		} else {
			percents = '';
		}
		return percents;
	},
	pie_track_formatter: function(e) {
		return e.series.label;
	},
	pie_legend_formatter: function(label) {
		var type = label.split(' ')[0];
		var a = document.createElement('A');
		a.href = this.get_addr_by_type(type);
		a.className = 'raw';
		text = document.createTextNode(label);
		a.appendChild(text);
		return a.outerHTML;
	},
	pie_mouse_handler: function(e) {
		var type = e.hit?.series?.label?.split(' ')[0];
		if (type) {
			window.location.href = this.get_addr_by_type(type);
		}
		return false;
	}
};

const PieGraphJob = {
	get_addr_by_type: function(type) {
		var job = '';
		if (window.location.pathname.startsWith('/web/job/')) {
			const job_regexp = new RegExp('([^/])+', 'g');
			const path = decodeURIComponent(window.location.pathname);
			const result = path.match(job_regexp);
			if (result) {
				job = '&job=' + result.pop();
			}
		}
		return '/web/job/history/?type=' + type + job;
	}
};

const PieGraphPool = {
	get_addr_by_type: function(volstatus) {
		var pool = '';
		if (window.location.pathname.startsWith('/web/pool/')) {
			const pool_regexp = new RegExp('([^/])+', 'g');
			const path = decodeURIComponent(window.location.pathname);
			const result = path.match(pool_regexp);
			if (result) {
				pool = '&pool=' + result.pop();
			}
		}
		return '/web/volume/?volstatus=' + volstatus + pool;
	}
};

const PieGraphClient = {
	get_addr_by_type: function(type) {
		return 'javascript:void(0);';
	}
};

var Formatters = {
	formatter: [
		{css_class: 'size', format_func: function(val) { return Units.get_formatted_size(val); }},
		{css_class: 'time', format_func: function(val) { return Units.format_time_period(val); }},
		{css_class: 'datetime', format_func: function(val) { return Units.format_date_str(val, true); }},
		{css_class: 'udatetime', format_func: function(val) { return Units.format_date(val, true); }}
	],
	set_formatters: function() {
		var elements, formatter, txt, val;
		for (var i = 0; i < Formatters.formatter.length; i++) {
			elements = document.getElementsByClassName(Formatters.formatter[i].css_class);
			formatter = Formatters.formatter[i].format_func;
			for (var j = 0; j < elements.length; j++) {
				txt = elements[j].firstChild;
				if (txt && txt.nodeType === 3) {
					val = formatter(txt.nodeValue);
					if (typeof(val) === 'object' && val.hasOwnProperty('value') && val.hasOwnProperty('format')) {
						txt.nodeValue = val.value + ' ' + val.format + ((val.value > 0) ? 's' : '');
					} else {
						txt.nodeValue = val;
					}
				}
			}
		}
	}
};

const Tag = {
	severity: [
		'trivial',
		'minor',
		'moderate',
		'major',
		'critical'
	],
	get_severity_desc: function(severity) {
		const idx = parseInt(severity, 10) - 1;
		return (this.severity[idx] || 0);
	}
};

function date_time_to_ts(datetime) {
	var d = datetime;
	if (/^\d{4}-\d{2}-\d{2} \d{1,2}:\d{2}:\d{2}$/.test(d)) {
		var dati = datetime.split(' ');
		var da = dati[0].split('-');
		var ti = dati[1].split(':');
		d = (new Date(da[0], (da[1] - 1), da[2], ti[0], ti[1], ti[2], 0)).getTime();
	}
	return d;
}

/** Data tables formatters **/

function render_date(data, type, row) {
	var t = data;
	if (t) {
		if (type == 'display') {
			t = Units.format_date_str(t);
			if (typeof(t) == 'string') {
				t = render_text(t, type, row);
			}
		} else {
			t = date_time_to_ts(t);
		}
	}
	return t;
}

function render_date_local(data, type, row) {
	var t = data;
	if (t) {
		if (type == 'display') {
			t = Units.format_date_str(t, true);
			if (typeof(t) == 'string') {
				t = render_text(t, type, row);
			}
		} else {
			t = date_time_to_ts(t);
		}
	}
	return t;
}

function render_date_ts(data, type, row) {
	var t;
	if (type == 'display' || type == 'filter') {
		t = Units.format_date(data)
	} else {
		t = data;
	}
	return t;
}

function render_date_ts_local(data, type, row) {
	var t;
	if (type == 'display' || type == 'filter') {
		t = Units.format_date(data, true)
	} else {
		t = data;
	}
	return t;
}

function render_date_ex(data, type, row) {
	var t = data;
	if (t && t != 'no date') {
		var d = (new Date(t)).getTime();
		if (type == 'display') {
			t = Units.format_date(d, true);
		} else {
			t = d;
		}
	}
	return t;
}

function render_jobstatus(data, type, row) {
	var ret;
	if (type == 'display') {
		ret = JobStatus.get_icon(data).outerHTML;
	} else {
		ret = data;
	}
	return ret;
}

function render_bytes(data, type, row) {
	var s;
	if (type == 'display') {
		if (/^\d+$/.test(data)) {
			s = Units.get_formatted_size(data);
		} else {
			s = '';
		}
	} else {
		s = data;
	}
	return s;
}
function render_level(data, type, row) {
	var ret;
	if (!data) {
		ret = '-';
	} else {
		ret = JobLevel.get_level(data);
	}
	return ret;
}

function render_time_period(data, type, row) {
	var ret;
	if (type == 'display' || type == 'filter') {
		var time = Units.format_time_period(data);
		ret = time.value + ' ' + time.format + ((time.value > 0) ? 's': '');
	} else {
		ret = data;
	}
	return ret;
}

function render_time_duration(data, type, row) {
	let ret;
	if (type == 'display' || type == 'filter') {
		ret = Units.format_time_duration(data);
	} else {
		ret = data;
	}
	return ret;
}

function render_job_duration(data, type, row) {
	let ret;
	let duration = 0;
	if (row.starttime_epoch && row.endtime_epoch) {
		duration = row.endtime_epoch - row.starttime_epoch;
	}
	if (type == 'display' || type == 'filter') {
		if (row.starttime_epoch && row.endtime_epoch) {
			ret = Units.format_time_duration(duration);
		} else {
			ret = '-';
		}
	} else {
		ret = duration;
	}
	return ret;
}

function render_string_short(data, type, row) {
	ret = data;
	if (type == 'display') {
		var span = document.createElement('SPAN');
		span.title = data;
		if (Array.isArray(data)) {
			data = data.toString();
		}
		if (data.length > 40) {
			span.textContent = data.substring(0, 40) + '...';
		} else {
			span.textContent = data;
		}
		ret = span.outerHTML;
	} else {
		ret = data;
	}
	return ret;
}

function render_tags(type, id, value, tag_obj, table) {
	let ret;
	if (type == 'display') {
		const tags = tag_obj.get_tags(id, value);
		const container = document.createElement('DIV');
		container.classList.add('pointer');
		container.style.display = 'flex';
		const add_btn = document.createElement('I');
		add_btn.classList.add('fa-solid', 'fa-tag', 'w3-large');
		add_btn.style.padding = '5px 2px';
		add_btn.addEventListener('click', function () {
			window[tag_obj.oname].open(id, value, table.table);
		});
		container.appendChild(add_btn);
		let tag, rm, label;
		for (const sel of tags) {
			tag = document.createElement('DIV');
			tag.addEventListener('click', () => {
				table.table.search('#' + sel.tag).draw();
			});
			tag.title = 'Click on tag to filter'
			rm = document.createElement('I');
			rm.classList.add('fa-solid', 'fa-times');
			rm.addEventListener('click', function (event) {
				window[tag_obj.oname].unassign(id, value, sel.tag, this, table.table);
				event.stopPropagation();
			});
			tag.appendChild(rm);
			tag.classList.add('btag_table');
			tag.style.display = 'flex';
			tag.style.color = sel.color_vals.fg;
			tag.style.backgroundColor = sel.color_vals.bg;
			label = document.createTextNode(sel.tag);
			tag.appendChild(label);
			container.appendChild(tag);
		}
		ret = container;
	} else if (type == 'sort') {
		ret = tag_obj.get_tags_sort(id, value);
	} else {
		ret = tag_obj.get_tags_search(id, value);
	}
	return ret;
}

function set_formatters() {
	Formatters.set_formatters();
}

var JobStatus = {
	st: {
		ok: ['T'],
		warning: ['W', 'D'],
		error: ['E', 'e', 'f', 'I'],
		cancel: ['A'],
		running: ['R'],
		waiting: ['C']
	},

	is_ok: function(s) {
		return (this.st.ok.indexOf(s) !== -1);
	},
	is_warning: function(s) {
		return (this.st.warning.indexOf(s) !== -1);
	},
	is_error: function(s) {
		return (this.st.error.indexOf(s) !== -1);
	},
	is_cancel: function(s) {
		return (this.st.cancel.indexOf(s) !== -1);
	},
	is_running: function(s) {
		return (this.st.running.indexOf(s) !== -1);
	},
	is_waiting: function(s) {
		return (this.st.waiting.indexOf(s) !== -1);
	},
	get_icon: function(s) {
		var css = 'fa ';
		if (this.is_ok(s)) {
			css += 'fa-check-square w3-text-success';
		} else if (this.is_error(s)) {
			css += 'fa-exclamation-circle w3-text-red';
		} else if (this.is_waiting(s)) {
			css += 'fa-hourglass-half w3-text-purple';
		} else if (this.is_running(s)) {
			css += 'fa-cog w3-text-blue w3-spin';
		} else if (this.is_cancel(s)) {
			css += 'fa-minus-square w3-text-yellow';
		} else if (this.is_warning(s)) {
			css += 'fa-exclamation-triangle w3-text-orange';
		} else {
			css += 'fa-question-circle w3-text-red';
		}
		css += ' w3-large';
		var ret = document.createElement('I');
		ret.className = css;
		ret.title = this.get_desc(s);
		return ret;
	},
	get_desc: function(s) {
		var desc;
		if (s == 'C') {
			desc = 'Created but not yet running';
		} else if (s == 'R') {
			desc = 'Running';
		} else if (s == 'B') {
			desc = 'Blocked';
		} else if (s == 'T') {
			desc = 'Terminated normally';
		} else if (s == 'W') {
			desc = 'Terminated normally with warnings';
		} else if (s == 'E') {
			desc = 'Terminated in Error';
		} else if (s == 'e') {
			desc = 'Non-fatal error';
		} else if (s == 'f') {
			desc = 'Fatal error';
		} else if (s == 'D') {
			desc = 'Verify Differences';
		} else if (s == 'A') {
			desc = 'Canceled by the user';
		} else if (s == 'I') {
			desc = 'Incomplete Job';

		/*
		 * Some statuses are used only internally by Bacula and
		 * they are not exposed to end interface.
		 */
		} else if (s == 'F') {
			desc = 'Waiting on the File daemon';
		} else if (s == 'S') {
			desc = 'Waiting on the Storage daemon';
		} else if (s == 'm') {
			desc = 'Waiting for a new Volume to be mounted';
		} else if (s == 'M') {
			desc = 'Waiting for a Mount';
		} else if (s == 's') {
			desc = 'Waiting for Storage resource';
		} else if (s == 'j') {
			desc = 'Waiting for Job resource';
		} else if (s == 'c') {
			desc = 'Waiting for Client resource';
		} else if (s == 'd') {
			desc = 'Wating for Maximum jobs';
		} else if (s == 't') {
			desc = 'Waiting for Start Time';
		} else if (s == 'p') {
			desc = 'Waiting for higher priority job to finish';
		} else if (s == 'i') {
			desc = 'Doing batch insert file records';
		} else if (s == 'a') {
			desc = 'SD despooling attributes';
		} else if (s == 'l') {
			desc = 'Doing data despooling';
		} else if (s == 'L') {
			desc = 'Committing data (last despool)';
		} else {
			desc = 'Unknown status';
		}
		return desc;
	},
	get_states: function() {
		var states = {};
		var keys = Object.keys(this.st);
		for (var i = 0; i < keys.length; i++) {
			for (var j = 0; j < this.st[keys[i]].length; j++) {
				states[this.st[keys[i]][j]] = {
					type: keys[i],
					value: this.get_desc(this.st[keys[i]][j])
				};
			}
		}
		return states;
	}
};

var JobLevel = {
	level: {
		'F': 'Full',
		'I': 'Incremental',
		'D': 'Differential',
		'B': 'Base',
		'f': 'VirtualFull',
		'V': 'InitCatalog',
		'C': 'Catalog',
		'O': 'VolumeToCatalog',
		'd': 'DiskToCatalog',
		'A': 'Data',
		' ': '-' // using by jobs without job level (ex. Admin job)
	},
	get_level: function(l) {
		var level;
		if (this.level.hasOwnProperty(l)) {
			level = this.level[l];
		} else {
			level = 'Unknown';
		}
		return level;
	}
};

var JobType = {
	type: {
		'B': 'Backup',
		'M': 'Migrated',
		'V': 'Verify',
		'R': 'Restore',
		'I': 'Internal',
		'D': 'Admin',
		'A': 'Archive',
		'C': 'Copy',
		'c': 'Copy Job',
		'g': 'Migration'
	},
	get_type: function(t) {
		var type;
		if (this.type.hasOwnProperty(t)) {
			type = this.type[t];
		} else {
			type = 'Unknown';
		}
		return type;
	},
	get_icon: function(t) {
		var css = 'fas ';
		if (t == 'B') {
			css += 'fa-file-export';
		} else if (t == 'M' || t == 'g') {
			css += 'fa-running';
		} else if (t == 'V') {
			css += 'fa-tasks';
		} else if (t == 'R') {
			css += 'fa-file-import';
		} else if (t == 'D') {
			css += 'fa-tools';
		} else if (t == 'C' || t == 'c') {
			css += 'fa-copy';
		} else {
			css += 'fa-file';
		}
		css += ' w3-large';
		var ret = document.createElement('I');
		ret.className = css;
		ret.title = this.get_type(t);
		return ret;
	}
};

var oLastJobsList = {
	last_jobs_table: null,
	ids: {
		last_jobs_list: 'last_jobs_list',
		last_jobs_list_body: 'lats_jobs_list_body'
	},
	init: function(data) {
		if (this.last_jobs_table) {
			update_job_table(this.last_jobs_table, data);
		} else {
			this.set_table(data);
		}
	},
	set_table: function(data) {
		this.last_jobs_table = $('#' + this.ids.last_jobs_list).DataTable({
			data: data,
			bInfo: false,
			paging: false,
			autoWidth: false,
			deferRender: true,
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
				{
					data: 'jobid',
					responsivePriority: 1
				},
				{
					data: 'name',
					responsivePriority: 2
				},
				{
					data: 'type',
					render: function(data, type, row) {
						return JobType.get_type(data);
					},
					visible: false,
				},
				{
					data: 'level',
					render: function(data, type, row) {
						return (['R', 'D'].indexOf(row.type) === -1 ? JobLevel.get_level(data) : '-');
					},
					responsivePriority: 3
				},
				{
					data: 'clientid',
					visible: false
				},
				{
					data: 'client',
					visible: false
				},
				{
					data: 'schedtime_epoch',
					render: render_date_ts,
					visible: false
				},
				{
					data: 'starttime_epoch',
					render: render_date_ts,
					responsivePriority: 5
				},
				{
					data: 'endtime_epoch',
					render: render_date_ts,
					visible: false
				},
				{
					data: 'realendtime_epoch',
					render: render_date_ts,
					visible: false
				},
				{
					data: 'jobtdate',
					render: render_date_ts_local,
					visible: false
				},
				{
					data: 'volsessionid',
					visible: false
				},
				{
					data: 'volsessiontime',
					render: render_date_ts_local,
					visible: false
				},
				{
					data: 'jobbytes',
					render: render_bytes
				},
				{
					data: 'readbytes',
					render: render_bytes,
					visible: false
				},
				{data: 'jobfiles'},
				{
					data: 'jobstatus',
					render: render_jobstatus,
					responsivePriority: 4
				},
				{
					data: 'joberrors',
					visible: false
				},
				{
					data: 'jobmissingfiles',
					visible: false
				},
				{
					data: 'poolid',
					visible: false
				},
				{
					data: 'pool',
					visible: false
				},
				{
					data: 'filesetid',
					visible: false
				},
				{
					data: 'fileset',
					visible: false
				},
				{
					data: 'priorjobid',
					visible: false
				},
				{
					data: 'purgedfiles',
					visible: false
				},
				{
					data: 'hasbase',
					visible: false
				},
				{
					data: 'reviewed',
					visible: false
				},
				{
					data: 'comment',
					visible: false
				},
				{
					data: 'filetable',
					visible: false,
					defaultContent: ''
				},
				{
					data: 'firstvol',
					visible: false,
					defaultContent: ''
				},
				{
					data: 'volcount',
					visible: false,
					defaultContent: ''
				}
			],
			responsive: {
				details: {
					type: 'column',
					display: DataTable.Responsive.display.childRow
				}
			},
			columnDefs: [{
				className: 'dtr-control-custom',
				orderable: false,
				targets: 0
			},
			{
				className: "dt-center",
				targets: [ 1, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31 ]
			}],
			order: [1, 'desc']
		});
		this.set_events();
	},
	set_events: function() {
		var self = this;
		$('#' + this.ids.last_jobs_list + ' tbody').on('click', 'tr', function (e) {
			var td = e.target;
			if (td.nodeName != 'TD') {
				td = $(td).closest('td');
			}
			// first cell should not be clickable, it contains the button to open row details
			if ($(td).index() > 0) {
				var data = self.last_jobs_table.row(this).data();
				document.location.href = '/web/job/history/' + data.jobid + '/'
			}
		});
	}
};

var oScheduledJobsList = {
	table: null,
	ids: {
		scheduled_jobs_list: ''
	},
	init: function(data) {
		if (!this.table) {
			this.set_table(data);
		} else {
			const page = this.table.page();
			this.table.clear().rows.add(data).draw();
			this.table.page(page).draw(false);
		}
	},
	set_table: function(data) {
		this.table = $('#' + this.ids.scheduled_jobs_list).DataTable({
			data: data,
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
			stateSave: false,
			columns: [
				{
					orderable: false,
					data: null,
					defaultContent: '<button type="button" class="w3-button w3-blue"><i class="fa fa-angle-down"></i></button>'
				},
				{
					data: 'name',
					responsivePriority: 1
				},
				{
					data: 'type',
					render: function(data, type, row) {
						return JobType.get_type(data);
					},
					responsivePriority: 5
				},
				{
					data: 'level',
					render: function(data, type, row) {
						data = data || ' ';
						return (['R', 'D'].indexOf(row.type) === -1 ? JobLevel.get_level(data) : '-');
					},
					responsivePriority: 3
				},
				{
					data: 'schedtime_epoch',
					render: render_date_ts_local,
					responsivePriority: 2
				},
				{
					data: 'schedtime_epoch',
					render: function(data, type, row) {
						let res = data;
						if (type == 'display' || type == 'filter') {
							let now = Dashboard.get_currtime_epoch();
							const sched = parseInt(data, 10);
							res = Units.get_time_diff_duration(now, sched);
						}
						return res;
					},
					responsivePriority: 4
				},
				{data: 'client'},
				{data: 'fileset'},
				{data: 'schedule'}
			],
			responsive: {
				details: {
					type: 'column',
					display: DataTable.Responsive.display.childRow
				}
			},
			columnDefs: [{
				className: 'dtr-control-custom',
				orderable: false,
				targets: 0
			},
			{
				className: "dt-center",
				targets: [ 2, 3, 4, 5, 6, 7, 8 ]
			}],
			order: [4, 'asc'],
			drawCallback: function () {
				this.api().columns([1, 2, 3, 6, 7, 8]).every(function () {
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
					column.cells('', column[0]).render('display').sort().unique().each(function(d, j) {
						const option = document.createElement('OPTION');
						option.value = d;
						option.textContent = d;
						option.selected = column.search() == '^' + dtEscapeRegex(d) + '$';
						select.append(option);
					});
				});
			}
		});
		this.set_events();
	},
	set_events: function() {
		var self = this;
		$('#' + this.ids.scheduled_jobs_list + ' tbody').on('click', 'tr', function (e) {
			var td = e.target;
			if (td.nodeName != 'TD') {
				td = $(td).closest('td');
			}
			// first cell should not be clickable, it contains the button to open row details
			if ($(td).index() > 0) {
				var data = self.table.row(this).data();
				document.location.href = '/web/job/' + data.name + '/'
			}
		});
	}
}

var Dashboard = {
	stats: null,
	txt: null,
	pie: null,
	bytes_files_graph: null,
	txt: {},
	noval: '-',
	ids: {
		clients: {
			no: 'client_no',
			most: 'client_most',
			jobs: 'client_jobs'
		},
		jobs: {
			no: 'job_no',
			most: 'job_most',
			most_count: 'job_most_count'
		},
		jobtotals: {
			total_bytes: 'jobs_total_bytes',
			total_files: 'jobs_total_files'
		},
		database: {
			type: 'database_type',
			size: 'database_size'
		},
		pools: {
			no: 'pool_no',
			most: 'pool_most',
			jobs: 'pool_jobs'
		},
		pie_summary: {
			title_id: 'jobs_summary_title',
			container_id: 'jobs_summary_graph',
			legend_container_id: 'jobs_summary_legend'
		},
		bytes_files_graph: {
			title_id: 'jobs_bytes_files_title',
			container_id: 'jobs_bytes_files_graph',
			legend_container_id: 'jobs_bytes_files_legend'
		},
		recent_jobs_list: {
			count: 'dashboard_recent_jobs_count'
		},
		scheduled_jobs_today_list: {
			table: 'dashboard_scheduled_today_job_list',
			count: 'dashboard_scheduled_today_jobs_count'
		},
		scheduled_jobs_days_list: {
			table: 'dashboard_scheduled_days_job_list',
			count: 'dashboard_scheduled_days_jobs_count'
		},
		job_age: {
			list: 'dashboard_job_age_list',
			prev: 'dashboard_job_age_prev',
			next: 'dashboard_job_age_next',
			loader: 'dashboard_job_age_loader'
		}
	},
	last_jobs_table: null,
	scheduled_jobs_today_table: null,
	scheduled_jobs_days_table: null,
	dbtype: {
		pgsql: 'PostgreSQL',
		mysql: 'MySQL',
		sqlite: 'SQLite'
	},
	set_text: function(txt) {
		this.txt = $.extend(this.txt, txt);
	},
	update_all: function(statistics) {
		this.stats = statistics;
		this.update_pie_jobstatus();
		this.update_clients();
		this.update_jobs();
		this.update_job_access();
		this.update_scheduled_jobs();
		this.update_pools();
		this.update_jobtotals();
		this.update_database();
		this.update_bytes_files_graph();
	},
	update_clients: function() {
		const client_no = Object.keys(this.stats.clients).length;
		const most_occupied_client = this.stats.jobtotals.most_occupied_client || this.noval;
		const occupancy = this.stats.jobtotals.most_occupied_client_count || this.noval;
		document.getElementById(this.ids.clients.no).textContent = client_no;
		document.getElementById(this.ids.clients.most).setAttribute('title', most_occupied_client);
		document.getElementById(this.ids.clients.most).textContent = Strings.get_short_label(most_occupied_client);
		document.getElementById(this.ids.clients.jobs).textContent = occupancy;
	},
	update_job_access: function() {
		// get last XX jobs
		var data = this.stats.jobs.slice(0, MAX_LATEST_JOBS);

		// update job count in tab
		const count = document.getElementById(this.ids.recent_jobs_list.count);
		count.textContent = data.length;

		$(function() {
			oLastJobsList.init(data);
		});
	},
	update_scheduled_jobs: function() {
		const jobs_today = [];
		let today_now_epoch = this.get_currtime_epoch();
		let job_sched_epoch;
		for (const job of oData.status_schedule) {
			job_sched_epoch = parseInt(job.schedtime_epoch, 10);
			if (job_sched_epoch < today_now_epoch) {
				// job has already started
				continue;
			}
			jobs_today.push(job);
		}
		this.update_scheduled_today_jobs(jobs_today);
		this.update_scheduled_days_jobs(jobs_today);
	},
	update_scheduled_today_jobs: function(jobs) {
		const jobs_today = [];
		let today = this.get_currtime();
		today.setHours(23, 59, 59, 999);
		let today_end_day_epoch = (today.getTime() / 1000)
		today_end_day_epoch = parseInt(today_end_day_epoch, 10);
		for (const job of jobs) {
			const job_sched_epoch = parseInt(job.schedtime_epoch, 10);
			if (job_sched_epoch > today_end_day_epoch) {
				// job scheduled for tomorrow or later
				break;
			}
			jobs_today.push(job);
		}
		$(() => {
			if (!this.scheduled_jobs_today_table) {
				this.scheduled_jobs_today_table = $.extend(true, {}, oScheduledJobsList);
				this.scheduled_jobs_today_table.ids.scheduled_jobs_list = this.ids.scheduled_jobs_today_list.table;
			}
			// update job count in tab
			const count = document.getElementById(this.ids.scheduled_jobs_today_list.count);
			count.textContent = jobs_today.length;

			// initialize table
			this.scheduled_jobs_today_table.init(jobs_today);
		});
	},
	update_scheduled_days_jobs: function(jobs) {
		$(() => {
			if (!this.scheduled_jobs_days_table) {
				this.scheduled_jobs_days_table = $.extend(true, {}, oScheduledJobsList);
				this.scheduled_jobs_days_table.ids.scheduled_jobs_list = this.ids.scheduled_jobs_days_list.table;
			}
			// update job count in tab
			const count = document.getElementById(this.ids.scheduled_jobs_days_list.count);
			count.textContent = jobs.length;

			// initialize table
			this.scheduled_jobs_days_table.init(jobs);
		});
	},
	update_jobs: function() {
		const job_no = this.stats.jobtotals.job_count || Object.keys(this.stats.jobs).length || this.noval;
		const most_occupied_job = this.stats.jobtotals.most_occupied_job || this.noval;
		const occupancy = this.stats.jobtotals.most_occupied_job_count || this.noval;

		document.getElementById(this.ids.jobs.no).textContent = job_no;
		document.getElementById(this.ids.jobs.most).setAttribute('title', most_occupied_job);
		document.getElementById(this.ids.jobs.most).textContent = Strings.get_short_label(most_occupied_job);
		document.getElementById(this.ids.jobs.most_count).textContent = occupancy;
	},
	update_jobtotals: function() {
		const bytes = document.getElementById(this.ids.jobtotals.total_bytes);
		bytes.textContent = Units.get_formatted_size(this.stats.jobtotals.bytes || 0);
		bytes.title = Numbers.add_commas(this.stats.jobtotals.bytes || 0);
		const files = document.getElementById(this.ids.jobtotals.total_files)
		files.textContent = ' ' + Units.get_number_short(this.stats.jobtotals.files || 0);
		files.title = Numbers.add_commas(this.stats.jobtotals.files || 0);
	},
	update_database: function() {
		if (this.stats.dbsize.dbsize) {
			document.getElementById(this.ids.database.type).textContent = this.dbtype[this.stats.dbsize.dbtype];
			const dbsize = document.getElementById(this.ids.database.size);
			dbsize.textContent = Units.get_formatted_size(this.stats.dbsize.dbsize);
			dbsize.title = Numbers.add_commas(this.stats.dbsize.dbsize);
		}
	},
	update_pools: function() {
		const pool_no = Object.keys(this.stats.pools).length;
		const most_occupied_pool = this.stats.jobtotals.most_occupied_pool || this.noval;
		const occupancy = this.stats.jobtotals.most_occupied_pool_count || this.noval;
		document.getElementById(this.ids.pools.no).textContent = pool_no;
		document.getElementById(this.ids.pools.most).setAttribute('title', most_occupied_pool);
		document.getElementById(this.ids.pools.most).textContent = Strings.get_short_label(most_occupied_pool);
		document.getElementById(this.ids.pools.jobs).textContent = occupancy;
	},
	update_pie_jobstatus: function() {
		if (this.pie != null) {
			this.pie.destroy();
		}
		if (!document.getElementById(this.ids.pie_summary.container_id)) {
			// no container, no update
			return;
		}
		const title = document.getElementById(this.ids.pie_summary.title_id);
		title.textContent = this.txt.js_sum_title;
		this.pie = new GraphPieClass({
			data: this.stats.jobs_summary,
			container_id: this.ids.pie_summary.container_id,
			graph_options: {
				fontColor: (ThemeMode.is_dark() ? 'white': 'black'),
				grid: {
					color: (ThemeMode.is_dark() ? 'white': 'black')
				},
				legend: {
					container: $('#' + this.ids.pie_summary.legend_container_id),
					show_percents: true,
					noColumns: 1
				}
			}
		});
	},
	update_bytes_files_graph: function() {
		if (this.bytes_files_graph != null) {
			this.bytes_files_graph.destroy();
		}
		if (!document.getElementById(this.ids.bytes_files_graph.container_id)) {
			// no container, no update
			return;
		}
		const title = document.getElementById(this.ids.bytes_files_graph.title_id);
		title.textContent = this.txt.bytes_files_title;
		const t = new Date().getTime() / 1000;
		const now = parseInt(t / 86400, 10) * 86400;
		const age = this.stats.opts?.job_age || 0;
		const def_min = age > 0 ? now - age + 86400 : null;
		const def_max = now;
		this.bytes_files_graph = new GraphLinesClass({
			data: this.stats.jobs_total_bytes_files,
			container_id: this.ids.bytes_files_graph.container_id,
			graph_options: {
				fontColor: (ThemeMode.is_dark() ? 'white': 'black'),
				grid: {
					color: (ThemeMode.is_dark() ? 'white': 'black')
				},
				xaxis: {
					min: def_min,
					max: def_max,
					def_min: def_min,
					def_max: def_max,
					mode: 'time',
					timeMode: 'UTC',
					timeUnit: 'second',
					labelsAngle: 45,
					color: (ThemeMode.is_dark() ? 'white': 'black'),
					tickFormatter: (tick) => {
						const t = new Date(tick * 1000);
						return (t.getDate() + ' ' + t.toLocaleString('default', { month: 'long' }));
					}
				},
				yaxis: {
					color: (ThemeMode.is_dark() ? 'white': 'black'),
					tickFormatter: Units.get_formatted_size.bind(Units)
				},
				y2axis: {
					color: (ThemeMode.is_dark() ? 'white': 'black'),
					tickFormatter: Units.get_number_short.bind(Units)
				},
				legend: {
					container: $('#' + this.ids.bytes_files_graph.legend_container_id)
				}
			}
		});
	},
	get_currtime: function() {
		let now;
		if (oData && oData.jobtotals && oData.jobtotals.hasOwnProperty('currtime_epoch')) {
			// get API server time
			now = new Date(oData.jobtotals.currtime_epoch * 1000);
		} else {
			// old API - get local web browser time
			now = new Date();
		}
		return now;
	},
	get_currtime_epoch: function() {
		let now = this.get_currtime();
		let now_ms = now.getTime();
		now = parseInt((now_ms / 1000), 10);
		return now;
	},
	init_job_age: function(age) {
		const list = document.getElementById(this.ids.job_age.list);
		list.value = age;
		if (list.value != age) {
			// Prepare age label
			const job_age = Units.format_time_period(age);
			const job_age_unit = job_age.format + (job_age.value > 1 ? 's' : '');
			age_label = this.txt.job_age_custom.replace('%time', job_age.value);
			age_label = age_label.replace('%unit', job_age_unit);

			// Add new age option
			const option = document.createElement('OPTION');
			const label = document.createTextNode(age_label);
			option.value = age;
			option.appendChild(label);
			list.insertBefore(option, list.options[list.options.length - 1]);
		}
		this.set_job_age(age);
	},
	set_job_age: function(age) {
		DATA_AGE = age;
		const list = document.getElementById(this.ids.job_age.list);
		list.value = age;
		this.set_job_age_dates(age);
		this.set_job_age_nav();
		this.show_job_age_loader(true);
	},
	set_job_age_prev: function() {
		const list = document.getElementById(this.ids.job_age.list);
		if (list.selectedIndex > 0) {
			list.selectedIndex--;
			this.set_job_age(list.value);
			oMonitor();
		}
	},
	set_job_age_next: function() {
		const list = document.getElementById(this.ids.job_age.list);
		if (list.selectedIndex < (list.options.length - 1)) {
			list.selectedIndex++;
			this.set_job_age(list.value);
			oMonitor();
		}
	},
	set_job_age_dates: function(age) {
		const list = document.getElementById(this.ids.job_age.list);
		if (age > 0) {
			const date_to = this.get_currtime_epoch();
			const date_from = date_to - age;
			const date_to_str = Units.format_date(date_to, true);
			const date_from_str = Units.format_date(date_from, true);
			list.title = [date_from_str, date_to_str].join(' - ');
		} else {
			list.title = '';
		}
	},
	set_job_age_nav: function() {
		const list = document.getElementById(this.ids.job_age.list);
		const prev = document.getElementById(this.ids.job_age.prev);
		const next = document.getElementById(this.ids.job_age.next);
		if (list.selectedIndex == 0) {
			prev.style.visibility = 'hidden';
			next.style.visibility = 'visible';
		} else if (list.selectedIndex == (list.options.length - 1)) {
			prev.style.visibility = 'visible';
			next.style.visibility = 'hidden';
		} else {
			prev.style.visibility = 'visible';
			next.style.visibility = 'visible';
		}

	},
	show_job_age_loader: function(show) {
		const loader = document.getElementById(this.ids.job_age.loader);
		loader.style.visibility = show ? 'visible' : 'hidden';
	}
};

var MsgEnvelope = {
	ids: {
		envelope: 'msg_envelope',
		modal: 'msg_envelope_modal',
		container: 'msg_envelope_container',
		content: 'msg_envelope_content',
		nav: 'msg_envelope_nav',
		nav_down: 'msg_envelope_nav_down',
		nav_up: 'msg_envelope_nav_up',
		search: 'msg_envelope_search',
		line_indicator: 'msg_envelope_line_indicator',
		msg_info_cnt: 'msg_envelope_info_cnt',
		msg_warning_cnt: 'msg_envelope_warning_cnt',
		msg_error_cnt: 'msg_envelope_error_cnt'
	},
	css: {
		wrong: 'span[rel="wrong"]'
	},
	warn_err_idx: -1,
	issue_regex: { // @TODO: add more regexes
		warning: [
			/Cannot find any appendable volumes/i,
			/Please mount read Volume/i,
			/Please mount append Volume/i,
			/warning: /i
		],
		error: [
			/ERR=/i,
			/error: /i,
			/\[error\]/i
		]
	},
	filters: {
		info: 'info',
		warning: 'warning',
		error: 'error'
	},
	current_filters: {
		info: false,
		warning: false,
		error: false
	},
	init: function() {
		this.set_events();
		this.set_actions();
	},
	set_events: function() {
		var container = document.getElementById(this.ids.container);
		var cont = $(container);
		document.getElementById(this.ids.envelope).addEventListener('click', function(e) {
			this.open();
			// set scroll to the bottom
			container.scrollTop = container.scrollHeight;
		}.bind(this));

		var content = document.getElementById(this.ids.content);
		document.getElementById(this.ids.nav_up).addEventListener('click', function(e) {
			var warn_err = content.querySelectorAll(this.css.wrong);
			var next;
			if (this.warn_err_idx < 0) {
				if (warn_err.length > 0) {
					this.warn_err_idx = warn_err.length - 1;
					next = $(warn_err[this.warn_err_idx]);
				}
			} else if ((warn_err.length - 1) >= this.warn_err_idx) {
				next = $(warn_err[this.warn_err_idx]).prevUntil(warn_err[this.warn_err_idx], this.css.wrong).first();
			} else {
				this.warn_err_idx = warn_err.length - 1;
				next = $(warn_err[this.warn_err_idx]);
			}
			if (next && next.length == 1) {
				this.warn_err_idx = $(warn_err).index(next);
				var pos = next.offset().top - cont.offset().top + cont.scrollTop();
				cont.animate({
					scrollTop: pos - 40
				});
				$('#' + this.ids.line_indicator).css({
					top: pos + 'px',
					left: '1px',
					display: 'block'
				});
			}
		}.bind(this));
		document.getElementById(this.ids.nav_down).addEventListener('click', function(e) {
			if (this.warn_err_idx > -1) {
				var warn_err = content.querySelectorAll(this.css.wrong);
				var prev;
				if ((warn_err.length - 1) < this.warn_err_idx) {
					this.warn_err_idx = war_err.length - 1;
				}
				var prev;
				if (this.warn_err_idx == 0 && warn_err.length == 1) {
					prev = $(warn_err[this.warn_err_idx]);
				} else {
					prev = $(warn_err[this.warn_err_idx]).nextUntil(warn_err[this.warn_err_idx], this.css.wrong).first();
				}
				if (prev.length == 1) {
					this.warn_err_idx = $(warn_err).index(prev);
					var pos = prev.offset().top - cont.offset().top + cont.scrollTop();
					cont.animate({
						scrollTop: pos - 40
					});
					$('#' + this.ids.line_indicator).css({
						top: pos + 'px',
						left: '1px',
						display: 'block'
					});
				}
			}
		}.bind(this));
		const search_field = document.getElementById(this.ids.search);
		search_field.addEventListener('keyup', function(e) {
			this.search();
		}.bind(this));
		search_field.addEventListener('focus', function(e) {
			this.search();
		}.bind(this));
	},
	set_actions: function() {
		var monitor_func = function() {
			var is_bottom = false;
			var container = document.getElementById(this.ids.container);

			// detect if before adding content, scroll is at the bottom
			if (container.scrollTop === (container.scrollHeight - container.offsetHeight)) {
				is_bottom = true
			}

			// add logs
			var logs = oData.messages;
			MsgEnvelope.set_logs(logs);

			// set scroll to the bottom
			if (is_bottom) {
				container.scrollTop = container.scrollHeight;
			}

			// set jump to menu
			var content = document.getElementById(this.ids.content);
			var warn_err = content.querySelectorAll(this.css.wrong);
			var nav = document.getElementById(this.ids.nav);
			nav.style.display = (warn_err.length == 0) ? 'none' : 'block';

			// hide line indicator if needed
			var indicator = document.getElementById(this.ids.line_indicator);
			if (warn_err.length == 0) {
				indicator.style.display = 'none';
			} else if (this.warn_err_idx > -1 && (warn_err.length -1) >= this.warn_err_idx) {
				var cont = $(container);
				var pos = $(warn_err[this.warn_err_idx]).offset().top - cont.offset().top + cont.scrollTop();
				$('#' + this.ids.line_indicator).css({
					top: pos + 'px',
					left: '1px',
					display: 'block'
				});
			}
		}.bind(this);
		MonitorCallsInterval.push(monitor_func);
	},
	open: function() {
		// hide indicator
		this.show_indicator(false);

		document.getElementById(this.ids.modal).style.display = 'block';
	},
	close: function() {
		document.getElementById(this.ids.modal).style.display = 'none';
	},
	show_indicator: function(show) {
		// reset indicator index
		this.warn_err_idx = -1;

		var indicator = document.getElementById(this.ids.line_indicator);
		indicator.style.display = show ? 'block' : 'none';
	},
	set_logs: function(logs) {
		this.find_issues(logs);
		document.getElementById(this.ids.content).innerHTML = logs.join('');
		this.set_msg_type_counters();
		this.filter_logs(this.current_filters);
		this.search(true);
	},
	mark_envelope_error: function() {
		var envelope = document.getElementById(this.ids.envelope);
		if (envelope.classList.contains('w3-success')) {
			envelope.classList.replace('w3-success', 'w3-red');
		}
		if (envelope.classList.contains('w3-orange')) {
			envelope.classList.replace('w3-orange', 'w3-red');
		}
		envelope.querySelector('I').classList.add('blink');
	},
	mark_envelope_warning: function() {
		var envelope = document.getElementById(this.ids.envelope);
		if (envelope.classList.contains('w3-success')) {
			envelope.classList.replace('w3-success', 'w3-orange');
		}
		envelope.querySelector('I').classList.add('blink');
	},
	mark_envelope_ok: function() {
		var envelope = document.getElementById(this.ids.envelope);
		if (envelope.classList.contains('w3-red')) {
			envelope.classList.replace('w3-red', 'w3-success');
		}
		if (envelope.classList.contains('w3-orange')) {
			envelope.classList.replace('w3-orange', 'w3-success');
		}
		envelope.querySelector('I').classList.remove('blink');

		// reset indicator index
		this.warn_err_idx = -1;

		// hide navigation
		var nav = document.getElementById(this.ids.nav);
		nav.style.display = 'none';

		// hide indicator
		var indicator = document.getElementById(this.ids.line_indicator);
		indicator.style.display = 'none';
	},
	find_issues: function(logs) {
		var error = warning = false;
		var logs_len = logs.length;
		if (logs_len > 0 && !logs[0]) {
			// remove first empty line
			logs.shift();
			logs_len -= 1;
		}
		OUTER:
		for (var i = 0; i < logs_len; i++) {
			for (var j = 0; j < this.issue_regex.warning.length; j++) {
				if (this.issue_regex.warning[j].test(logs[i])) {
					logs[i] = '<span class="w3-orange" rel="wrong" data-type="warning">' + logs[i] + "\n" + '</span>';
					warning = true;
					continue OUTER;
				}
			}
			for (var j = 0; j < this.issue_regex.error.length; j++) {
				if (this.issue_regex.error[j].test(logs[i])) {
					logs[i] = '<span class="w3-red" rel="wrong" data-type="error">' + logs[i] + "\n" +  '</span>';
					error = true;
					continue OUTER;
				}
			}
			logs[i] = '<span data-type="info">' + logs[i] + "\n" + '</span>';
		}

		if (error) {
			this.mark_envelope_error();
		} else if (warning) {
			this.mark_envelope_warning();
		}
	},
	set_msg_type_counters: function() {
		const info_cnt = document.getElementById(this.ids.msg_info_cnt);
		const warning_cnt = document.getElementById(this.ids.msg_warning_cnt);
		const error_cnt = document.getElementById(this.ids.msg_error_cnt);
		info_cnt.textContent = this.get_type_lines('info').length;
		warning_cnt.textContent = this.get_type_lines('warning').length;
		error_cnt.textContent = this.get_type_lines('error').length;
	},
	get_type_lines: function(type) {
		const sel = '#' + this.ids.content + ' span[data-type="' + type + '"]';
		return document.querySelectorAll(sel);
	},
	filter_logs: function(filters) {
		const sel = [];
		for (const filter in filters) {
			if (this.filters.hasOwnProperty(filter) && filters[filter] == true) {
				sel.push(filter);
			}
		}

		const content_id = '#' + this.ids.content;
		if (sel.length == 0) {
			$(content_id + ' span').show(); // show all
		} else {
			$(content_id + ' span').hide(); // hide all
			let lines;
			for (let i = 0; i < sel.length; i++) {
				lines = $(content_id + ' span[data-type="' + sel[i] + '"]');
				lines.show();
			}
		}
	},
	set_filter: function(el, filter) {

		// Set filter and filter logs
		this.current_filters[filter] = !this.current_filters[filter];
		this.filter_logs(this.current_filters);

		// run search if keyword exist
		this.search(true);

		// Enable/disable filter button
		if (this.current_filters[filter]) {
			el.classList.remove('w3-opacity');
		} else {
			el.classList.add('w3-opacity');
		}

		// Reset and hide indicator
		this.show_indicator(false);

		// Scroll to bottom
		const container = document.getElementById(this.ids.container);
		container.scrollTop = container.scrollHeight;
	},
	search: function(init) {
		// Get keyword
		const search_field = document.getElementById(this.ids.search);
		const keyword = search_field.value.trim();
		if (init && !keyword) {
			// nothing in search on init - end.
			return;
		}

		// Prepare to search
		const no_filter = !this.current_filters.info && !this.current_filters.warning && !this.current_filters.error;
		const pattern = new RegExp(keyword, 'i');
		const content_id = '#' + this.ids.content;
		const lines = document.querySelectorAll(content_id + ' span');

		// Search...
		let line_type;
		for (let i = 0; i < lines.length; i++) {
			line_type = lines[i].getAttribute('data-type');
			if (!no_filter && !this.current_filters[line_type]) {
				// filters are used but this filter is not enabled
				continue;
			}
			if (pattern.test(lines[i].textContent) || !keyword) {
				$(lines[i]).show();
			} else {
				$(lines[i]).hide();
			}
		}
	}
};

var Weather = {
	icons: [
		'weather_sunny.png',
		'weather_sun_behind_small_cloud.png',
		'weather_sun_behind_large_cloud.png',
		'weather_sun_behind_rain_cloud.png',
		'weather_cloud_with_rain.png',
		'weather_cloud_with_lighting_and_rain.png'
	],
	get_weather_icon(idx) {
		return this.icons[idx];
	},
	get_job_weather: function(jobs, last_jobs) {
		const job_weather = {};
		const jobs_len = jobs.length;
		for (let i = 0; i < jobs_len; i++) {
			if (!job_weather.hasOwnProperty(jobs[i].name)) {
				job_weather[jobs[i].name] = {count: 0, cancel: 0, error: 0, latest_jobstatus: jobs[i].jobstatus};
			}
			if (typeof(last_jobs) == 'number' && job_weather[jobs[i].name].count >= last_jobs) {
				continue;
			}
			job_weather[jobs[i].name].count++;
			if (JobStatus.is_error(jobs[i].jobstatus)) {
				job_weather[jobs[i].name].error++;
			} else if (JobStatus.is_cancel(jobs[i].jobstatus)) {
				job_weather[jobs[i].name].cancel++;
			}
		}
		return job_weather;
	}
};

function estimate_job(jobs, job, level) {
	var bytes = 0;
	var files = 0;
	var time = 0;
	var bytes_xy = 0;
	var files_xy = 0;
	var x2 = 0;
	var counter = 0;
	for (var i = 0; i < jobs.length; i++) {
		if (jobs[i].name === job && jobs[i].level === level) {
			if (jobs[i].jobbytes === 0 || jobs[i].jobfies === 0 || jobs[i].jobstatus !== 'T') {
				continue;
			}
			if (counter === 20) {
				break;
			}
			time += jobs[i].jobtdate;
			bytes += jobs[i].jobbytes;
			files += jobs[i].jobfiles;
			bytes_xy += jobs[i].jobtdate * jobs[i].jobbytes;
			files_xy += jobs[i].jobtdate * jobs[i].jobfiles;
			x2 += Math.pow(jobs[i].jobtdate, 2);
			counter++;
		}
	}
	var est;
	if (counter < 2) {
		est = {
			est_bytes: bytes,
			est_files: files
		};
	} else if (counter === 2) {
		est = {
			est_bytes: (bytes / 2),
			est_files: (files / 2)
		}
	} else {
		var divisor = (counter * x2 - Math.pow(time, 2));
		var bytes_slope = ((counter * bytes_xy) - (time * bytes)) / divisor;
		var files_slope = ((counter * files_xy) - (time * files)) / divisor;
		var bytes_intercept = (bytes / counter) - (bytes_slope * (time / counter));
		var files_intercept = (files / counter) - (files_slope * (time / counter));
		var est_bytes = bytes_intercept + (bytes_slope * parseInt((new Date).getTime() / 1000, 10));
		var est_files = files_intercept + (files_slope * parseInt((new Date).getTime() / 1000, 10));
		est = {
			est_bytes: est_bytes,
			est_files: est_files
		};
	}
	return est;
};

function get_url_param(name) {
	var url = window.location.href;
	var regex = new RegExp("[?&]" + name + "(=([^&#]*)|&|#|$)");
        var results = regex.exec(url);
	var ret;
	if (!results) {
		ret = null;
	} else if (!results[2]) {
		ret = '';
	} else {
		ret = results[2].replace(/\+/g, " ");
		ret = decodeURIComponent(ret);
	}
	return ret;
}

function openElementOnCursor(e, element, offsetX, offsetY) {
	if (!offsetX) {
		offsetX = 0;
	}
	if (!offsetY) {
		offsetY = 0;
	}
	var x = (e.clientX + offsetX).toString();
	var y = (e.clientY + offsetY).toString();
	$('#' + element).css({
		position: 'fixed',
		left: x + 'px',
		top: y + 'px',
		zIndex: 1000
	});
	$('#' + element).show();
}

function clear_node(selector) {
	var node = $(selector);
	for (var i = 0; i < node.length; i++) {
		while (node[i].firstChild) {
			node[i].removeChild(node[i].firstChild);
		}
	}
}

function show_element(element, show) {
	if (show === true) {
		$(element).show('fast');
	} else {
		$(element).hide('fast');
	}
}

/**
 * Set compatibility with Send Bacula Backup Report tool.
 * @see https://giunchi.net/send-bacula-backup-report
 */
function set_sbbr_compatibility() {
	var open = get_url_param('open');
	var id = get_url_param('id');
	if (open && id) {
		open = open.toLowerCase();
		if (open === 'job') {
			open = 'job/history';
		}
		var url = '/web/%open/%id/'.replace('%open',  open.toLowerCase()).replace('%id', id);
		document.location.href = url;
	}
}

function set_icon_css() {
	/**
	 * Problem with shaking web font icons on Firefox.
	 * Workaround to solve shaking effect in spinning elements on Firefox.
	 * Note, both using w3-spin and fa-spin causes shaking, but only disabling
	 * for a micro time this effect (css) solves this issue.
	 */
	$('.w3-spin').removeClass('w3-spin').addClass('fa-spin');
}

function sort_natural(a, b) {
	a = a.toString();
	b = b.toString();
	return a.localeCompare(b, undefined, {numeric: true});
}

function update_job_table(table_obj, new_data, data_changed_cb) {

	var current_page = table_obj.page();

	var rows = table_obj.rows();
	var old_jobs = {};
	table_obj.data().toArray().forEach(function(job) {
		old_jobs[job.jobid] = job;
	});
	var new_jobs = {};
	new_data.forEach(function(job) {
		new_jobs[job.jobid] = job;
	});

	var job_add_mod = {};
	for (var jobid in new_jobs) {
		if (!old_jobs.hasOwnProperty(jobid) || new_jobs[jobid].jobstatus != old_jobs[jobid].jobstatus) {
			job_add_mod[jobid] = new_jobs[jobid];
		}
	}
	var job_rm = {};
	for (var jobid in old_jobs) {
		if (!new_jobs.hasOwnProperty(jobid)) {
			job_rm[jobid] = old_jobs[jobid];
		}
	}

	var rows_rm_idxs = [];
	var rows_list = rows.toArray();
	var jobid;
	let data_changed = false;
	for (var i = 0; i < rows_list[0].length; i++) {
		row = rows_list[0][i];
		jobid = table_obj.row(row).data().jobid
		if (job_add_mod.hasOwnProperty(jobid)) {
			// update modified row
			table_obj.row(row).data(job_add_mod[jobid]);
			// remove modified jobs from table
			delete job_add_mod[jobid];
			data_changed = true;
			continue;
		}
		if (job_rm.hasOwnProperty(jobid)) {
			// get rows to remove
			rows_rm_idxs.push(row);
			continue;
		}
	};

	// remove old rows
	if (rows_rm_idxs.length > 0) {
		table_obj.rows(rows_rm_idxs).remove();
		data_changed = true;
	}

	// add new rows
	for (var jobid in job_add_mod) {
		table_obj.row.add(job_add_mod[jobid]);
		data_changed = true;
	}

	if (data_changed && typeof(data_changed_cb) == 'function') {
		data_changed_cb();
	}

	table_obj.page(current_page).draw(false);
}

/**
 * Do validation comma separated list basing on regular expression
 * for particular values.
 */
function validate_comma_separated_list(value, regex) {
	var valid = true;
	var vals = value.split(',');
	var val;
	for (var i = 0; i < vals.length; i++) {
		val = vals[i].trim();
		if (!val || (regex && !regex.test(val))) {
			valid = false;
			break;
		}
	}
	return valid;
}

function showTip(el, title, description, opts) {
	const main_opts = {
		stem: true,
		fixed: true,
		tipJoint: 'left middle',
		target: true,
		showOn: 'creation',
		showEffect: null,
		hideDelay: 0.05,
		shadow: false,
		offset: [-70, 0]
	};
	if (typeof(opts) == 'object') {
		// merge additional options with main options
		for (const opt in opts) {
			main_opts[opt] = opts[opt];
		}
	}
	return new Opentip(el, description, title, main_opts);
}

function is_comp_compat(serv_major, serv_minor, cli_major, cli_minor)
{
	let compat = true;

	serv_major = parseInt(serv_major, 10);
	serv_minor = parseInt(serv_minor, 10);
	cli_major = parseInt(cli_major, 10);
	cli_minor = parseInt(cli_minor, 10);

	if (isNaN(serv_major) || isNaN(cli_major) || serv_major < 1 || cli_major < 1) {
		// it means that one of parts is not comparable. Do nothing.
	} else if (serv_major < cli_major) {
		// server lower than client (major difference)
		compat = false;
	} else if (serv_major == cli_major) {
		// server lower than client (minor difference)
		if (serv_minor < cli_minor) {
			compat = false;
		}
	}
	return compat;
}

function is_serv_compat(dir_major, dir_minor, sd_major, sd_minor)
{
	let compat = true;

	dir_major = parseInt(dir_major, 10);
	dir_minor = parseInt(dir_minor, 10);
	sd_major = parseInt(sd_major, 10);
	sd_minor = parseInt(sd_minor, 10);

	if  (isNaN(dir_major) || isNaN(sd_major) || dir_major < 1 || sd_major < 1) {
		// it means that one of parts is not comparable. Do nothing.
	} else if (dir_major != sd_major || dir_minor != sd_minor) {
		// dir and sd version different
		compat = false;
	}
	return compat;
}

function parse_comp_uname(uname, def_val) {
	let def = def_val || '';
	let version = '';
	let date = '';
	let os = '';
	let distname = '';
	let distver = '';
	if (uname) {
		let host_os, os_rest, dist_rest;
		[version, date, host_os, ...os_rest] = uname.split(' ');
		host_os = [host_os].concat(os_rest).join(' ');
		[os, distname, distver, ...dist_rest ] = host_os.split(/,(?=[^\s])/);
		distver = [distver].concat(dist_rest).join(' ');
	};
	return {
		version: version || def,
		date: date || def,
		os: os || def,
		distname: distname || def,
		distver: distver || def
	};
}

function parse_comp_version(version) {
	let [major, minor, release] = version.split('.');
	return {
		major: (major ? parseInt(major, 10) : 0),
		minor: (minor ? parseInt(minor, 10) : 0),
		release: (release ? parseInt(release, 10) : 0)
	}
}

function parse_estimate_job(log) {
	const pattern = /\sestimate files=([\d,]+)\sbytes=([\d,]+)\n?$/;
	let ret;
	const result = {files: -1, bytes: -1};
	for (const l of log) {
		ret = l.match(pattern);
		if (ret) {
			result.files = parseInt(ret[1].replace(/,/g, ''), 10);
			result.bytes = parseInt(ret[2].replace(/,/g, ''), 10);
			break;
		}
	}
	return result;
}

function on_element_show(element, callback) {
	if (typeof(IntersectionObserver) != 'function') {
		// old browser, no observer
		return;
	}
	new IntersectionObserver((entries, observer) => {
		entries.forEach(entry => {
			if (entry.intersectionRatio > 0) {
				callback(element);
			}
		});
	}).observe(element);
}

function on_element_hide(element, callback) {
	if (typeof(IntersectionObserver) != 'function') {
		// old browser, no observer
		return;
	}
	new IntersectionObserver((entries, observer) => {
		entries.forEach(entry => {
			if (entry.intersectionRatio == 0) {
				callback(element);
			}
		});
	}).observe(element);
}

function set_custom_events() {
	// on visible event
	const on_visible = document.querySelectorAll('[data-on-visible]');
	let cb;
	const get_cb_visible = (el) => {
		return function() {
			eval(el.getAttribute('data-on-visible'));
		}.bind(el);
	};
	for (let i = 0; i < on_visible.length; i++) {
		cb = get_cb_visible(on_visible[i]);
		on_element_show(on_visible[i], cb);
	}

	// on invisible event
	const on_invisible = document.querySelectorAll('[data-on-invisible]');
	const get_cb_invisible = (el) => {
		return function() {
			eval(el.getAttribute('data-on-invisible'));
		}.bind(el);
	}
	for (let i = 0; i < on_invisible.length; i++) {
		cb = get_cb_invisible(on_invisible[i]);
		on_element_show(on_invisible[i], cb);
	}
}

// Set in the page title a value in parenthesis.
function set_page_title_value(value) {
	let title = document.title;
	const val = parseInt(value, 10);

	// remove previous value (if any)
	title = title.replace(/^\(\d+\) /, '');

	// set new value
	if (val > 0) {
		document.title = '(' + val + ') ' + title;
	} else {
		document.title = title;
	}
}

// Prepare search fields that supports clear button on non-webkit type web browsers
function set_custom_search_field(try_no) {
	if (typeof(try_no) == 'undefined') {
		try_no = 60;
	}
	if (jQuery.active > 0 && try_no > 0) {
		setTimeout(() => set_custom_search_field(--try_no), 500);
	} else {
		$('input[type="search"]').wrap('<span class="search_clear"></span>').after($('<span>x</span>').click(function() {
			$(this).prev('input').val('').trigger('keyup').focus();
		}));
	}
}

$(function() {
	set_custom_events();
	set_sbbr_compatibility();
	set_icon_css();
});
/** Index catalog job records for configured job matching. */
const oJobCatalog = {
	get_job_key: function(type, name) {
		if (typeof type !== 'string' || type === '' ||
			typeof name !== 'string' || name === '') {
			return null;
		}
		return JSON.stringify([type, name]);
	},
	get_key: function(type, name, client, fileset) {
		const job_key = this.get_job_key(type, name);
		if (job_key === null) {
			return null;
		}
		// Admin, Verify and Restore executions may use different Client and FileSet values.
		if (['D', 'V', 'R'].includes(type)) {
			return job_key;
		}
		if (typeof client !== 'string' || client === '' ||
			typeof fileset !== 'string' || fileset === '') {
			return null;
		}
		return JSON.stringify([type, name, client, fileset]);
	},
	is_newer: function(job, previous) {
		if (!previous) {
			return true;
		}
		// Catalog StartTime strings sort chronologically in their stored format.
		const start = typeof job.starttime === 'string' ? job.starttime : '';
		const old_start = typeof previous.starttime === 'string' ? previous.starttime : '';
		return start > old_start ||
			(start === old_start && Number(job.jobid) > Number(previous.jobid));
	},
	index_history: function(history) {
		const index = {jobs: new Map(), incomplete: new Set(), ready: false};
		if (!Array.isArray(history)) {
			return index;
		}
		for (const job of history) {
			if (!job || typeof job.type !== 'string' || typeof job.name !== 'string') {
				return {jobs: new Map(), incomplete: new Set(), ready: false};
			}
			const key = this.get_key(job.type, job.name, job.client, job.fileset);
			if (key === null) {
				const job_key = this.get_job_key(job.type, job.name);
				if (job_key !== null) {
					index.incomplete.add(job_key);
				}
				continue;
			}
			const previous = index.jobs.get(key);
			if (this.is_newer(job, previous)) {
				index.jobs.set(key, job);
			}
		}
		index.ready = true;
		return index;
	},
	get_latest: function(row, index) {
		if (!index.ready) {
			return undefined;
		}
		const key = this.get_key(row.type, row.job, row.client, row.fileset);
		if (key === null) {
			return undefined;
		}
		if (index.jobs.has(key)) {
			return index.jobs.get(key);
		}
		const job_key = this.get_job_key(row.type, row.job);
		return index.incomplete.has(job_key) ? undefined : null;
	}
};
window.oJobCatalog = oJobCatalog;

/** Assess the age of the last successful execution of a configured job. */
const oJobFreshness = {
	statuses: {
		fresh: 'fresh',
		notice: 'notice',
		warning: 'warning',
		overdue: 'overdue',
		no_successful_job: 'no_successful_job',
		not_assessed: 'not_assessed',
		unknown: 'unknown'
	},
	get_local_time_epoch: function() {
		// Represent browser-local wall time as seconds since the epoch.
		const now = new Date();
		return Math.trunc((now.getTime() - now.getTimezoneOffset() * 60000) / 1000);
	},
	get_settings: function(settings) {
		if (!settings || typeof settings !== 'object') {
			return null;
		}
		const max_age = Numbers.parse_non_negative_integer(settings.freshness_max_age);
		const warning = Numbers.parse_non_negative_integer(settings.freshness_warning);
		const notice = Numbers.parse_non_negative_integer(settings.freshness_notice);
		if (max_age === null || warning === null || notice === null ||
			(max_age === 0 && (warning !== 0 || notice !== 0)) ||
			(max_age > 0 && ((warning >= max_age && warning > 0) ||
				(notice >= max_age && notice > 0) ||
				(warning > 0 && notice > 0 && notice >= warning)))) {
			return null;
		}
		return {freshness_max_age: max_age, freshness_warning: warning, freshness_notice: notice};
	},
	get_status: function(age, settings) {
		const values = this.get_settings(settings);
		if (!values) {
			return this.statuses.unknown;
		}
		if (values.freshness_max_age === 0) {
			return this.statuses.not_assessed;
		}
		if (!Number.isSafeInteger(age) || age < 0) {
			return this.statuses.unknown;
		}
		if (age >= values.freshness_max_age) {
			return this.statuses.overdue;
		}
		if (values.freshness_warning > 0 && age >= values.freshness_warning) {
			return this.statuses.warning;
		}
		if (values.freshness_notice > 0 && age >= values.freshness_notice) {
			return this.statuses.notice;
		}
		return this.statuses.fresh;
	},
	get_usage: function(age, settings) {
		const values = this.get_settings(settings);
		if (!values || values.freshness_max_age === 0 ||
			!Number.isSafeInteger(age) || age < 0) {
			return null;
		}
		const usage = age / values.freshness_max_age * 100;
		return Number.isFinite(usage) ? usage : null;
	},
	assess: function(job, settings, now) {
		const result = {status: this.statuses.unknown, age: null, usage: null};
		const values = this.get_settings(settings);
		if (!values) {
			return result;
		}
		if (values.freshness_max_age === 0) {
			result.status = this.statuses.not_assessed;
			return result;
		}
		if (job === null) {
			result.status = this.statuses.no_successful_job;
			return result;
		}
		if (!job || job.jobstatus !== 'T') {
			return result;
		}
		const scheduled = Numbers.parse_non_negative_integer(job.schedtime_epoch);
		const current = Numbers.parse_non_negative_integer(now);
		if (scheduled === null || scheduled === 0 || current === null || current < scheduled) {
			return result;
		}
		const age = current - scheduled;
		result.status = this.get_status(age, values);
		result.age = age;
		result.usage = this.get_usage(age, values);
		return result;
	}
};
window.oJobFreshness = oJobFreshness;
