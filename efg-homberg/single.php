<?php
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'entry' ); ?>>
		<?php
		if ( has_post_thumbnail() ) {
			the_post_thumbnail( 'large', array( 'class' => 'entry__image' ) );
		}
		the_content();
		wp_link_pages();
		?>
	</article>
	<?php
	the_post_navigation( array( 'prev_text' => '← %title', 'next_text' => '%title →' ) );
endwhile;
get_footer();
