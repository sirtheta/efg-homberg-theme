<?php
get_header();
while ( have_posts() ) :
	the_post();
	$efg_times   = efg_event_times( get_the_ID() );
	$efg_address = (string) get_post_meta( get_the_ID(), 'imic_event_address2', true );
	$efg_all_url = efg_calendar_url();
	?>
	<article <?php post_class( 'entry entry--aside' ); ?>>
		<?php if ( has_post_thumbnail() || '' !== trim( get_the_content() ) ) : ?>
			<div class="entry__main">
				<?php
				the_post_thumbnail( 'large', array( 'class' => 'entry__image' ) );
				the_content();
				?>
			</div>
		<?php endif; ?>
		<aside class="facts" aria-label="Angaben zum Termin">
			<dl>
				<?php if ( $efg_times['start'] ) : ?>
					<dt><?php echo efg_icon( 'calendar' ); // phpcs:ignore ?>Datum</dt>
					<dd><?php echo esc_html( efg_date( $efg_times['start'], 'j. F Y' ) ); ?></dd>
					<dt><?php echo efg_icon( 'clock' ); // phpcs:ignore ?>Zeit</dt>
					<dd><?php echo esc_html( efg_event_time_label( $efg_times ) ); ?></dd>
				<?php endif; ?>
				<?php if ( '' !== $efg_address ) : ?>
					<dt><?php echo efg_icon( 'pin' ); // phpcs:ignore ?>Ort</dt>
					<dd><?php echo esc_html( $efg_address ); ?><br><a href="<?php echo esc_url( 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $efg_address ) ); ?>" target="_blank" rel="noopener">Weg anzeigen</a></dd>
				<?php endif; ?>
			</dl>
			<?php if ( $efg_times['start'] && $efg_times['end'] >= current_datetime() ) : ?>
				<a class="button" href="<?php echo esc_url( add_query_arg( 'ics', '1', get_permalink() ) ); ?>" rel="nofollow">In Kalender speichern</a>
			<?php endif; ?>
			<?php if ( $efg_all_url ) : ?>
				<a class="button button--quiet" href="<?php echo esc_url( $efg_all_url ); ?>">Alle Termine</a>
			<?php endif; ?>
		</aside>
	</article>
	<?php
endwhile;
get_footer();
