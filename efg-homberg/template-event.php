<?php
/**
 * Template Name: Kalender
 * Keep the file name: the calendar page stores it as its template.
 */
// phpcs:disable WordPress.Security.NonceVerification
$efg_now      = current_datetime();
$efg_month    = isset( $_GET['monat'] ) && is_string( $_GET['monat'] ) && preg_match( '/^20\d\d-(0[1-9]|1[0-2])$/D', $_GET['monat'] ) ? $_GET['monat'] : $efg_now->format( 'Y-m' );
$efg_category = isset( $_GET['kategorie'] ) && is_string( $_GET['kategorie'] ) ? sanitize_title( wp_unslash( $_GET['kategorie'] ) ) : '';
// phpcs:enable
$efg_terms = get_terms( array( 'taxonomy' => 'event-category', 'hide_empty' => true ) );
if ( ! in_array( $efg_category, wp_list_pluck( $efg_terms, 'slug' ), true ) ) {
	$efg_category = '';
}
$efg_first = new DateTimeImmutable( "$efg_month-01", wp_timezone() );
$efg_base  = get_permalink( get_queried_object_id() );
$efg_link  = function ( string $month, string $category ) use ( $efg_base, $efg_now ) {
	return add_query_arg( array_filter( array( 'monat' => $month === $efg_now->format( 'Y-m' ) ? '' : $month, 'kategorie' => $category ) ), $efg_base );
};
if ( $efg_month !== $efg_now->format( 'Y-m' ) ) {
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
}
get_header();
the_post();
if ( '' !== trim( get_the_content() ) ) {
	echo '<div class="entry">';
	the_content();
	echo '</div>';
}
?>
<div class="calendar-bar">
	<a class="calendar-bar__step" rel="nofollow" href="<?php echo esc_url( $efg_link( $efg_first->modify( '-1 month' )->format( 'Y-m' ), $efg_category ) ); ?>" aria-label="Voriger Monat">←</a>
	<h2><?php echo esc_html( efg_date( $efg_first, 'F Y' ) ); ?></h2>
	<a class="calendar-bar__step" rel="nofollow" href="<?php echo esc_url( $efg_link( $efg_first->modify( '+1 month' )->format( 'Y-m' ), $efg_category ) ); ?>" aria-label="Nächster Monat">→</a>
	<?php if ( $efg_month !== $efg_now->format( 'Y-m' ) ) : ?>
		<a href="<?php echo esc_url( $efg_link( $efg_now->format( 'Y-m' ), $efg_category ) ); ?>">Heute</a>
	<?php endif; ?>
</div>
<ul class="filter" aria-label="Nach Kategorie filtern">
	<li><a href="<?php echo esc_url( $efg_link( $efg_month, '' ) ); ?>"<?php echo $efg_category ? '' : ' aria-current="true"'; ?>>Alle</a></li>
	<?php foreach ( $efg_terms as $efg_term ) : ?>
		<li><a href="<?php echo esc_url( $efg_link( $efg_month, $efg_term->slug ) ); ?>"<?php echo $efg_category === $efg_term->slug ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $efg_term->name ); ?></a></li>
	<?php endforeach; ?>
</ul>
<?php
echo efg_event_list( efg_month_events( $efg_month, $efg_category ), 'In diesem Monat sind keine Termine eingetragen.' ); // phpcs:ignore WordPress.Security.EscapeOutput
get_footer();
