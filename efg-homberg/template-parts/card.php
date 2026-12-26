<?php
/** Karte für Beiträge, Suchergebnisse und Archive. */
$efg_type = get_post_type();
$efg_meta = get_the_date();
if ( 'event' === $efg_type ) {
	$efg_times = efg_event_times( get_the_ID() );
	$efg_meta  = $efg_times['start'] ? efg_date( $efg_times['start'], 'j. F Y, H:i' ) : '';
} elseif ( 'sermon' === $efg_type ) {
	$efg_meta = efg_sermon_meta( get_the_ID() );
} elseif ( in_array( $efg_type, array( 'page', 'speaker' ), true ) ) {
	$efg_meta = '';
}
?>
<li class="card">
	<?php if ( has_post_thumbnail() ) : ?>
		<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'efg-card', array( 'alt' => '', 'class' => 'card__image' ) ); ?></a>
	<?php endif; ?>
	<div class="card__body">
		<?php if ( is_search() ) : ?>
			<p class="eyebrow"><?php echo esc_html( get_post_type_object( $efg_type )->labels->singular_name ); ?></p>
		<?php endif; ?>
		<h2 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<?php if ( $efg_meta ) : ?>
			<p class="meta"><?php echo esc_html( $efg_meta ); ?></p>
		<?php endif; ?>
		<?php the_excerpt(); ?>
	</div>
</li>
