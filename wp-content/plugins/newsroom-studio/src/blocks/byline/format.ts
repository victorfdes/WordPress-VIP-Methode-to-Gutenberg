const MONTHS = [
	'January',
	'February',
	'March',
	'April',
	'May',
	'June',
	'July',
	'August',
	'September',
	'October',
	'November',
	'December',
];

/**
 * Format an ISO-8601 datetime for newsroom display, e.g. "21 May 2026, 4:30pm".
 *
 * Parses the wall-clock components directly so the displayed time matches the
 * article's own offset (and the PHP renderer) rather than the browser timezone.
 * Falls back to the raw string if it can't be parsed.
 */
export function formatDateline( iso: string ): string {
	if ( ! iso ) {
		return '';
	}

	const match = iso.match(
		/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/
	);
	if ( ! match ) {
		return iso;
	}

	const [ , year, month, day, hourStr, minute ] = match;
	const monthName = MONTHS[ Number( month ) - 1 ] ?? month;

	let hour = Number( hourStr );
	const meridiem = hour >= 12 ? 'pm' : 'am';
	hour = hour % 12 || 12;

	return `${ Number( day ) } ${ monthName } ${ year }, ${ hour }:${ minute }${ meridiem }`;
}
