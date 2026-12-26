<?php
/** Beitragsübersicht, Archive und Suche. */
get_header();
if ( is_search() ) {
	get_search_form();
}
if ( is_tax() || is_category() || is_tag() ) {
	the_archive_description( '<div class="entry">', '</div>' );
}
if ( have_posts() ) {
	echo '<ul class="cards">';
	while ( have_posts() ) {
		the_post();
		get_template_part( 'template-parts/card' );
	}
	echo '</ul>';
	efg_pagination();
} else {
	echo '<p class="empty">Es wurde nichts gefunden.</p>';
}
get_footer();
