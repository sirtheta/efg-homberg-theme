<?php
/**
 * Template Name: Beiträge
 * Der Dateiname ist bei der Seite «Beiträge» als Vorlage gespeichert.
 */
get_header();
$efg_page  = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$efg_posts = new WP_Query( array( 'post_type' => 'post', 'paged' => $efg_page ) );
if ( $efg_posts->have_posts() ) {
	echo '<ul class="cards">';
	while ( $efg_posts->have_posts() ) {
		$efg_posts->the_post();
		get_template_part( 'template-parts/card' );
	}
	echo '</ul>';
	echo wp_kses_post( paginate_links( array( 'total' => $efg_posts->max_num_pages, 'current' => $efg_page, 'prev_text' => 'Zurück', 'next_text' => 'Weiter' ) ) ?? '' );
	wp_reset_postdata();
} else {
	echo '<p class="empty">Es gibt noch keine Beiträge.</p>';
}
get_footer();
