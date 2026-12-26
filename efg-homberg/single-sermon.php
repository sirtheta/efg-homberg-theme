<?php
get_header();
while ( have_posts() ) :
	the_post();
	$efg_id     = get_the_ID();
	$efg_people = efg_sermon_speakers( $efg_id );
	?>
	<article <?php post_class( 'entry entry--aside' ); ?>>
		<div class="entry__main">
			<?php
			echo efg_sermon_media( $efg_id ) . efg_sermon_downloads( $efg_id ); // phpcs:ignore WordPress.Security.EscapeOutput
			the_content();
			?>
		</div>
		<aside class="facts" aria-label="Angaben zur Predigt">
			<dl>
				<dt><?php echo efg_icon( 'calendar' ); // phpcs:ignore ?>Datum</dt>
				<dd><?php echo esc_html( efg_date( efg_sermon_date( $efg_id ), 'j. F Y' ) ); ?></dd>
				<?php if ( $efg_people ) : ?>
					<dt><?php echo efg_icon( 'person' ); // phpcs:ignore ?>Redner</dt>
					<?php foreach ( $efg_people as $efg_person ) : ?>
						<dd><a href="<?php echo esc_url( get_permalink( $efg_person ) ); ?>"><?php echo esc_html( get_the_title( $efg_person ) ); ?></a></dd>
					<?php endforeach; ?>
				<?php endif; ?>
			</dl>
		</aside>
	</article>
	<?php
	$efg_more = array_slice( array_filter( efg_sermons( 5 ), fn( $post ) => $post->ID !== $efg_id ), 0, 4 );
	if ( $efg_more ) {
		echo '<section class="more"><h2>Weitere Predigten</h2>' . efg_sermon_list( $efg_more, false ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
endwhile;
get_footer();
