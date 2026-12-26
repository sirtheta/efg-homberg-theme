<?php
/** Termine: Abfragen, Datumsangaben, Listen und Kalenderdatei. */
defined( 'ABSPATH' ) || exit;

/** Liest «2027-01-03 09:30» und das ältere «03-01-2027 09:30» in der Zeitzone der Website. */
function efg_parse_date( $value ): ?DateTimeImmutable {
	$value = is_string( $value ) ? trim( $value ) : '';
	if ( '' === $value ) {
		return null;
	}
	$date = date_create_immutable( $value, wp_timezone() );
	return $date ?: null;
}

/** @return array{start:?DateTimeImmutable,end:?DateTimeImmutable,all_day:bool} */
function efg_event_times( int $id ): array {
	$start = efg_parse_date( get_post_meta( $id, 'imic_event_start_dt', true ) );
	$end   = efg_parse_date( get_post_meta( $id, 'imic_event_end_dt', true ) );
	if ( $start && ( ! $end || $end < $start ) ) {
		$end = $start;
	}
	$all_day = $start && '00:00' === $start->format( 'H:i' ) && in_array( $end->format( 'H:i' ), array( '00:00', '23:59' ), true );
	if ( $all_day && '00:00' === $end->format( 'H:i' ) ) {
		// «7. Februar 00:00 bis 8. Februar 00:00» meint einen Tag, nicht zwei.
		$end = $end > $start ? $end->modify( '-1 minute' ) : $end->setTime( 23, 59 );
	}
	return compact( 'start', 'end', 'all_day' );
}

function efg_date( DateTimeImmutable $date, string $format ): string {
	return (string) wp_date( $format, $date->getTimestamp(), wp_timezone() );
}

/** «Sonntag, 09:30 – 11:00» beziehungsweise der Zeitraum bei mehrtägigen Terminen. */
function efg_event_time_label( array $times ): string {
	[ 'start' => $start, 'end' => $end, 'all_day' => $all_day ] = $times;
	if ( $start->format( 'Ymd' ) !== $end->format( 'Ymd' ) ) {
		$format = $all_day ? 'D, j. M' : 'D, j. M, H:i';
		return efg_date( $start, $format ) . ' – ' . efg_date( $end, $format );
	}
	$label = efg_date( $start, 'l' );
	if ( $all_day ) {
		return "$label, ganztägig";
	}
	$label .= ', ' . efg_date( $start, 'H:i' );
	return $end > $start ? $label . ' – ' . efg_date( $end, 'H:i' ) : $label;
}

/**
 * Alle veröffentlichten Termine, die am oder nach $from enden, nach Beginn sortiert.
 * imic_event_frequency_end enthält immer das Enddatum als JJJJ-MM-TT und lässt sich darum in der Datenbank vergleichen.
 */
function efg_query_events( string $category = '', string $from = '' ): array {
	$args = array(
		'post_type'      => 'event',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'no_found_rows'  => true,
	);
	if ( '' !== $from ) {
		$args['meta_query'] = array( array( 'key' => 'imic_event_frequency_end', 'value' => $from, 'compare' => '>=' ) );
	}
	if ( '' !== $category ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'event-category', 'field' => 'slug', 'terms' => $category ) );
	}
	$events = array();
	foreach ( ( new WP_Query( $args ) )->posts as $post ) {
		$times = efg_event_times( $post->ID );
		if ( $times['start'] ) {
			$events[] = array( 'post' => $post ) + $times;
		}
	}
	usort( $events, fn( $a, $b ) => array( $a['start'], $a['post']->ID ) <=> array( $b['start'], $b['post']->ID ) );
	return $events;
}

function efg_upcoming_events( int $number, string $category = '' ): array {
	$now    = current_datetime();
	$events = array_filter( efg_query_events( $category, $now->format( 'Y-m-d' ) ), fn( $event ) => $event['end'] >= $now );
	return array_slice( $events, 0, $number );
}

function efg_past_events( int $number, string $category = '' ): array {
	$now    = current_datetime();
	$events = array_filter( efg_query_events( $category ), fn( $event ) => $event['end'] < $now );
	return array_slice( array_reverse( $events ), 0, $number );
}

/** @param string $month JJJJ-MM */
function efg_month_events( string $month, string $category = '' ): array {
	$first = new DateTimeImmutable( "$month-01", wp_timezone() );
	$next  = $first->modify( '+1 month' );
	return array_values( array_filter( efg_query_events( $category, $first->format( 'Y-m-d' ) ), fn( $event ) => $event['start'] < $next && $event['end'] >= $first ) );
}

function efg_event_item( array $event ): string {
	$id      = $event['post']->ID;
	$now     = current_datetime();
	$address = (string) get_post_meta( $id, 'imic_event_address2', true );
	$badge   = '';
	if ( $event['end'] < $now ) {
		$badge = '<span class="badge badge--past">vorbei</span>';
	} elseif ( $event['start'] <= $now ) {
		$badge = '<span class="badge">läuft gerade</span>';
	}
	return sprintf(
		'<li class="event-item"><time class="date-tile" datetime="%s"><span class="date-tile__day">%s</span><span class="date-tile__month">%s</span></time><div class="event-item__body"><h3 class="event-item__title"><a href="%s">%s</a>%s</h3><p class="meta">%s%s</p>%s</div></li>',
		esc_attr( $event['start']->format( 'c' ) ),
		esc_html( efg_date( $event['start'], 'j' ) ),
		esc_html( efg_date( $event['start'], $event['start']->format( 'Y' ) === $now->format( 'Y' ) ? 'M' : 'M Y' ) ),
		esc_url( get_permalink( $id ) ),
		esc_html( get_the_title( $id ) ),
		$badge,
		efg_icon( 'clock' ),
		esc_html( efg_event_time_label( $event ) ),
		'' !== $address ? '<p class="meta">' . efg_icon( 'pin' ) . esc_html( $address ) . '</p>' : ''
	);
}

function efg_event_list( array $events, string $empty = 'Zurzeit sind keine Termine eingetragen.' ): string {
	return $events ? '<ul class="event-list">' . implode( '', array_map( 'efg_event_item', $events ) ) . '</ul>' : '<p class="empty">' . esc_html( $empty ) . '</p>';
}

/** Link zur Seite mit dem Kalender-Template, falls vorhanden. */
function efg_calendar_url(): string {
	$pages = get_posts( array( 'post_type' => 'page', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wp_page_template', 'meta_value' => 'template-event.php' ) );
	return $pages ? (string) get_permalink( $pages[0] ) : '';
}

/* ---------- Kalenderdatei (.ics) ---------- */

function efg_ics_text( string $text ): string {
	return addcslashes( str_replace( "\r", '', html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ), "\\,;\n" );
}

function efg_event_ics( int $id ): string {
	$times = efg_event_times( $id );
	$utc   = new DateTimeZone( 'UTC' );
	$lines = array( 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//EFG Homberg//Website//DE', 'BEGIN:VEVENT', 'UID:event-' . $id . '@' . wp_parse_url( home_url(), PHP_URL_HOST ), 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ) );
	if ( $times['all_day'] ) {
		$lines[] = 'DTSTART;VALUE=DATE:' . $times['start']->format( 'Ymd' );
		$lines[] = 'DTEND;VALUE=DATE:' . $times['end']->modify( '+1 day' )->format( 'Ymd' );
	} else {
		$lines[] = 'DTSTART:' . $times['start']->setTimezone( $utc )->format( 'Ymd\THis\Z' );
		$lines[] = 'DTEND:' . $times['end']->setTimezone( $utc )->format( 'Ymd\THis\Z' );
	}
	$lines[] = 'SUMMARY:' . efg_ics_text( get_post_field( 'post_title', $id ) );
	$lines[] = 'LOCATION:' . efg_ics_text( (string) get_post_meta( $id, 'imic_event_address2', true ) );
	$lines[] = 'URL:' . get_permalink( $id );
	$lines[] = 'END:VEVENT';
	$lines[] = 'END:VCALENDAR';

	// Zeilen über 75 Bytes müssen umbrochen werden, ohne Umlaute zu zerteilen.
	$folded = array_map( function ( $line ) { return implode( "\r\n ", preg_split( '/(?<=\G.{36})/us', $line, -1, PREG_SPLIT_NO_EMPTY ) ); }, $lines );
	return implode( "\r\n", $folded ) . "\r\n";
}

function efg_serve_ics() {
	if ( ! isset( $_GET['ics'] ) || ! is_singular( 'event' ) || post_password_required() ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$id = get_queried_object_id();
	if ( ! efg_event_times( $id )['start'] ) {
		return;
	}
	nocache_headers();
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="termin-' . $id . '.ics"' );
	echo efg_event_ics( $id ); // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}
add_action( 'template_redirect', 'efg_serve_ics' );
