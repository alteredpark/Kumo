'use strict';
/* KumoReader: formats a date for the published-date column; shared by the column (kumo-dates.js) and the settings preview.
   date: one of DATE_FORMATS in extension.php ('' = none), time: one of TIME_FORMATS ('' = none), order: 'time' or 'date' first. */

window.kumoFormatDate = function (d, o) {
	const pad = (n) => String(n).padStart(2, '0');
	const lang = document.documentElement.lang || undefined;
	const month = d.toLocaleString(lang, { month: 'short' });
	const weekday = d.toLocaleString(lang, { weekday: 'short' });
	const DD = pad(d.getDate()), MM = pad(d.getMonth() + 1), YYYY = String(d.getFullYear()), YY = pad(d.getFullYear() % 100);
	const dates = {
		'DDMMYY': `${DD}${MM}${YY}`,
		'DD/MM/YY': `${DD}/${MM}/${YY}`,
		'DD/MM/YYYY': `${DD}/${MM}/${YYYY}`,
		'DD-MM-YYYY': `${DD}-${MM}-${YYYY}`,
		'DD.MM.YYYY': `${DD}.${MM}.${YYYY}`,
		'YYYY-MM-DD': `${YYYY}-${MM}-${DD}`,
		'MM/DD/YY': `${MM}/${DD}/${YY}`,
		'MM/DD/YYYY': `${MM}/${DD}/${YYYY}`,
		'D MMM': `${d.getDate()} ${month}`,
		'D MMM YYYY': `${d.getDate()} ${month} ${YYYY}`,
		'DDD D MMM': `${weekday} ${d.getDate()} ${month}`,
		'MMM D, YYYY': `${month} ${d.getDate()}, ${YYYY}`,
	};
	const h12 = d.getHours() % 12 || 12;
	const times = {
		'HH:mm': `${pad(d.getHours())}:${pad(d.getMinutes())}`,
		'HH:mm:ss': `${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`,
		'h:mm a': `${h12}:${pad(d.getMinutes())} ${d.getHours() < 12 ? 'am' : 'pm'}`,
	};
	if (o.date === 'relative') {	// "5 min ago", "3 h ago", "2 days ago"; older than a week: the day and month
		const rtf = new Intl.RelativeTimeFormat(lang, { numeric: 'auto', style: 'short' });
		const s = Math.round((d.getTime() - Date.now()) / 1000);
		const a = Math.abs(s);
		if (a < 60) return rtf.format(0, 'minute');
		if (a < 3600) return rtf.format(Math.round(s / 60), 'minute');
		if (a < 86400) return rtf.format(Math.round(s / 3600), 'hour');
		if (a < 7 * 86400) return rtf.format(Math.round(s / 86400), 'day');
		return dates['D MMM'];
	}
	const parts = [times[o.time] || '', dates[o.date] || ''];
	if (o.order === 'date') parts.reverse();
	return parts.filter(Boolean).join(o.sep);
};
