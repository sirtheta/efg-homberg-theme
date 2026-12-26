<?php
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'entry entry--person' ); ?>>
		<?php the_post_thumbnail( 'medium_large', array( 'class' => 'entry__portrait' ) ); ?>
		<div><?php the_content(); ?></div>
	</article>
	<?php
	$efg_list = efg_sermons( -1, '', get_the_ID() );
	if ( $efg_list ) {
		echo '<section class="more"><h2>Predigten</h2>' . efg_sermon_list( $efg_list, false ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
endwhile;
get_footer();
