<?php
/** Titelbereich: Bilderfolge (Startseite) oder Titelbild mit Überschrift. */
defined( 'ABSPATH' ) || exit;

const EFG_HERO_WIDTH = 2880;

/** @return array<int,array{id:int,text:string,link:string}> */
function efg_slides( int $post_id ): array {
	return get_post_meta( $post_id, '_efg_slides', true ) ?: array();
}

/** Titelbild: eigenes Bild, sonst das Standardbild des Inhaltstyps. */
function efg_banner_id( int $post_id = 0, string $type = '' ): int {
	if ( $post_id ) {
		$own = (int) get_post_meta( $post_id, 'imic_header_image', true );
		if ( $own && wp_attachment_is_image( $own ) ) {
			return $own;
		}
		$type = get_post_type( $post_id );
	}
	return $type ? (int) get_theme_mod( "efg_banner_$type", 0 ) : 0;
}

/**
 * Grosses Bild, scharf auch auf hochauflösenden Bildschirmen. Einige Originale sind über 8 MB schwer.
 * Fehlt die passende Fassung noch, erscheint die nächstkleinere und nie das Original.
 */
function efg_hero_image( int $id, bool $first = true ): string {
	$meta  = wp_get_attachment_metadata( $id );
	$width = (int) ( $meta['width'] ?? 0 );
	$sizes = $meta['sizes'] ?? array();
	$size  = isset( $sizes['efg-hero'] ) ? 'efg-hero' : 'large';
	if ( isset( $sizes['efg-hero-xl'] ) ) {
		$size = 'efg-hero-xl';
	} elseif ( $width <= EFG_HERO_WIDTH ) {
		$size = 'full';
	} elseif ( ! get_transient( "efg_hero_$id" ) ) {
		set_transient( "efg_hero_$id", 1, DAY_IN_SECONDS );
		wp_schedule_single_event( time(), 'efg_resize_hero', array( $id ) );
	}
	// Das Bild füllt die Fläche. Ist es im Verhältnis breiter als diese, zählt die Höhe von 58vh.
	$ratio = $width ? round( 58 * $width / max( 1, (int) $meta['height'] ) ) : 100;
	return wp_get_attachment_image(
		$id,
		$size,
		false,
		array(
			'class'         => 'hero__image',
			'sizes'         => "max(100vw, {$ratio}vh)",
			'alt'           => '',
			'loading'       => $first ? 'eager' : 'lazy',
			'fetchpriority' => $first ? 'high' : 'low',
			'decoding'      => 'async',
		)
	);
}

function efg_hero_slider( array $slides ) {
	$count = count( $slides );
	?>
	<section class="hero hero--slider" aria-label="Willkommen" <?php echo $count > 1 ? 'data-slider' : ''; ?>>
		<div class="hero__track" <?php echo $count > 1 ? 'tabindex="0"' : ''; ?>>
			<?php foreach ( $slides as $i => $slide ) : ?>
				<div class="hero__slide" role="group" aria-label="<?php echo esc_attr( sprintf( 'Bild %d von %d', $i + 1, $count ) ); ?>">
					<?php echo efg_hero_image( (int) $slide['id'], 0 === $i ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php if ( '' !== $slide['text'] ) : ?>
						<p class="hero__text">
							<?php echo $slide['link'] ? sprintf( '<a href="%s">%s</a>', esc_url( $slide['link'] ), esc_html( $slide['text'] ) ) : esc_html( $slide['text'] ); ?>
						</p>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

function efg_hero_banner( string $title, int $image = 0, string $subtitle = '' ) {
	?>
	<header class="hero hero--banner<?php echo $image ? '' : ' hero--plain'; ?>">
		<?php echo $image ? efg_hero_image( $image ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="container hero__content">
			<h1><?php echo wp_kses_post( $title ); ?></h1>
			<?php if ( '' !== $subtitle ) : ?>
				<p class="hero__subtitle"><?php echo esc_html( $subtitle ); ?></p>
			<?php endif; ?>
		</div>
	</header>
	<?php
	efg_breadcrumb();
}

/** Titelbereich der gerade angezeigten Seite. */
function efg_hero() {
	if ( is_singular() ) {
		$id     = get_queried_object_id();
		$slides = efg_slides( $id );
		if ( $slides ) {
			efg_hero_slider( $slides );
			echo '<h1 class="screen-reader-text">' . esc_html( is_front_page() ? get_bloginfo( 'name' ) : get_the_title( $id ) ) . '</h1>';
			return;
		}
		$subtitle = '';
		if ( is_singular( 'event' ) ) {
			$times    = efg_event_times( $id );
			$subtitle = $times['start'] ? efg_date( $times['start'], 'l, j. F Y' ) : '';
		} elseif ( is_singular( 'sermon' ) ) {
			$subtitle = efg_sermon_meta( $id );
		} elseif ( is_singular( 'speaker' ) ) {
			$subtitle = (string) get_post_meta( $id, 'imic_staff_position', true );
		} elseif ( is_singular( 'post' ) ) {
			$subtitle = get_the_date( '', $id );
		}
		efg_hero_banner( get_the_title( $id ), efg_banner_id( $id ), $subtitle );
		return;
	}
	if ( is_404() ) {
		efg_hero_banner( 'Seite nicht gefunden' );
	} elseif ( is_search() ) {
		efg_hero_banner( 'Suche', 0, get_search_query( false ) );
	} elseif ( is_home() ) {
		$id = (int) get_option( 'page_for_posts' );
		efg_hero_banner( $id ? get_the_title( $id ) : 'Beiträge', $id ? efg_banner_id( $id ) : efg_banner_id( 0, 'post' ) );
	} else {
		$object = get_queried_object();
		$type   = $object instanceof WP_Term ? ( get_taxonomy( $object->taxonomy )->object_type[0] ?? 'post' ) : ( $object->name ?? 'post' );
		$title  = $object instanceof WP_Term ? $object->name : ( is_post_type_archive() ? post_type_archive_title( '', false ) : get_the_archive_title() );
		efg_hero_banner( $title, efg_banner_id( 0, (string) $type ) );
	}
}

/* ---------- Grosse Bilder im Hintergrund verkleinern ---------- */

/** Erzeugt nur die fehlenden Fassungen und lässt alle vorhandenen Dateien in Ruhe. */
function efg_resize_hero( int $id ) {
	$file = get_attached_file( $id );
	$meta = wp_get_attachment_metadata( $id );
	if ( ! $file || ! is_file( $file ) || ! is_array( $meta ) || isset( $meta['sizes']['efg-hero-xl'] ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_raise_memory_limit( 'image' );
	add_filter( 'image_editor_output_format', fn() => array( 'image/jpeg' => 'image/webp' ) );
	foreach ( array( 'efg-hero' => 1920, 'efg-hero-xl' => EFG_HERO_WIDTH ) as $name => $width ) {
		$size = isset( $meta['sizes'][ $name ] ) ? false : image_make_intermediate_size( $file, $width, $width );
		if ( $size ) {
			$meta['sizes'][ $name ] = $size;
		}
	}
	wp_update_attachment_metadata( $id, $meta );
}
add_action( 'efg_resize_hero', 'efg_resize_hero' );

add_filter( 'max_srcset_image_width', fn() => EFG_HERO_WIDTH );
// «sizes=auto» kennt den Zuschnitt der Titelbilder nicht und würde auf Handys zu kleine Bilder laden.
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
