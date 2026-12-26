<?php
/** Termin-, Predigt- und Personenarchive als Listen, alles Übrige als Karten. */
$efg_term = is_tax() ? get_queried_object() : null;
$efg_slug = $efg_term ? $efg_term->slug : '';
if ( is_post_type_archive( 'event' ) || is_tax( 'event-category' ) ) {
	$efg_html = efg_event_list( efg_upcoming_events( 50, $efg_slug ) );
	$efg_past = efg_past_events( 10, $efg_slug );
	if ( $efg_past ) {
		$efg_html .= '<section class="more"><h2>Vergangene Termine</h2>' . efg_event_list( $efg_past ) . '</section>';
	}
} elseif ( is_post_type_archive( 'sermon' ) || is_tax( 'sermon-category' ) ) {
	$efg_html = efg_sermon_list( efg_sermons( -1, $efg_slug ) );
} elseif ( is_post_type_archive( 'speaker' ) || is_tax( 'speaker-category' ) ) {
	$efg_html = efg_people_list( -1, $efg_slug );
} else {
	require __DIR__ . '/index.php';
	return;
}
get_header();
echo $efg_html; // phpcs:ignore WordPress.Security.EscapeOutput
get_footer();
