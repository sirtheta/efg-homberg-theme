<?php
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'entry' ); ?>>
		<?php
		the_content();
		wp_link_pages();
		?>
	</article>
	<?php
endwhile;
get_footer();
