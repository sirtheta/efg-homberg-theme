<?php
/** Titel, Beschreibung, Vorschau beim Teilen, Sitemap und Brotkrumen. */
defined( 'ABSPATH' ) || exit;

const EFG_SEO_TYPES = array( 'page', 'post', 'event', 'sermon', 'speaker' );

function efg_seo_meta( string $key ): string {
	return is_singular() ? (string) get_post_meta( get_queried_object_id(), "_efg_seo_$key", true ) : '';
}

function efg_seo_title( array $parts ): array {
	$own = efg_seo_meta( 'title' );
	if ( '' !== $own ) {
		$parts['title'] = $own;
	}
	if ( is_front_page() ) {
		unset( $parts['tagline'] );
	}
	return $parts;
}
add_filter( 'document_title_parts', 'efg_seo_title' );
add_filter( 'document_title_separator', fn() => '|' );

function efg_seo_description(): string {
	$own = efg_seo_meta( 'description' );
	if ( '' !== $own || ! is_singular() ) {
		return $own;
	}
	$post = get_queried_object();
	if ( post_password_required( $post ) ) {
		return '';
	}
	$text = $post->post_excerpt ?: wp_trim_words( strip_shortcodes( excerpt_remove_blocks( $post->post_content ) ), 28, ' …' );
	if ( 'event' === $post->post_type ) {
		$times = efg_event_times( $post->ID );
		$facts = array( $times['start'] ? efg_date( $times['start'], 'j. F Y, H:i' ) : '', get_post_meta( $post->ID, 'imic_event_address2', true ), $text );
		$text  = implode( ' · ', array_filter( $facts ) );
	} elseif ( 'sermon' === $post->post_type ) {
		$text = trim( 'Predigt · ' . efg_sermon_meta( $post->ID ) . ' · ' . $text, ' ·' );
	}
	return trim( wp_strip_all_tags( $text, true ) );
}

function efg_seo_head() {
	if ( is_404() || is_search() ) {
		return;
	}
	$description = efg_seo_description();
	$id          = get_queried_object_id();
	$slides      = is_singular() ? efg_slides( $id ) : array();
	$image       = is_singular() ? ( (int) get_post_thumbnail_id( $id ) ?: (int) ( $slides[0]['id'] ?? 0 ) ?: efg_banner_id( $id ) ) : 0;
	$image       = $image ? wp_get_attachment_image_url( $image, 'large' ) : '';

	if ( '' !== $description ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
	}
	$tags = array(
		'og:locale'      => get_locale(),
		'og:site_name'   => get_bloginfo( 'name' ),
		'og:type'        => is_singular( array( 'post', 'event', 'sermon' ) ) ? 'article' : 'website',
		'og:title'       => wp_get_document_title(),
		'og:description' => $description,
		'og:url'         => is_singular() ? wp_get_canonical_url( $id ) : '',
		'og:image'       => $image,
	);
	foreach ( array_filter( $tags ) as $property => $content ) {
		printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), esc_attr( $content ) );
	}
	$schema = efg_seo_schema( $image );
	if ( $schema ) {
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org' ) + $schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
add_action( 'wp_head', 'efg_seo_head', 1 );

function efg_seo_schema( string $image ): array {
	if ( is_front_page() ) {
		return array( '@type' => 'Church', 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ), 'logo' => (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' ) );
	}
	if ( ! is_singular( 'event' ) ) {
		return array();
	}
	$id    = get_queried_object_id();
	$times = efg_event_times( $id );
	if ( ! $times['start'] ) {
		return array();
	}
	$format  = $times['all_day'] ? 'Y-m-d' : 'c';
	$address = (string) get_post_meta( $id, 'imic_event_address2', true );
	return array_filter(
		array(
			'@type'     => 'Event',
			'name'      => get_the_title( $id ),
			'startDate' => $times['start']->format( $format ),
			'endDate'   => $times['end']->format( $format ),
			'location'  => $address ? array( '@type' => 'Place', 'name' => $address, 'address' => $address ) : null,
			'image'     => $image,
			'organizer' => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ) ),
		)
	);
}

function efg_seo_robots( array $robots ): array {
	return efg_seo_meta( 'noindex' ) ? wp_robots_no_robots( $robots ) : $robots;
}
add_filter( 'wp_robots', 'efg_seo_robots' );

/* ---------- Sitemap ---------- */

/** Nur Seiten und Beiträge. Termine, Predigten, Personen und Kategorien finden Suchmaschinen über die Links. */
add_filter( 'wp_sitemaps_add_provider', fn( $provider, $name ) => 'posts' === $name ? $provider : false, 10, 2 );
add_filter( 'wp_sitemaps_post_types', fn( $types ) => array_intersect_key( $types, array_flip( array( 'page', 'post' ) ) ) );

function efg_seo_sitemap_query( array $args ): array {
	$args['meta_query'][] = array( 'key' => '_efg_seo_noindex', 'compare' => 'NOT EXISTS' );
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'efg_seo_sitemap_query' );

/** Suchmaschinen kennen noch die frühere Adresse der Sitemap. */
function efg_seo_old_sitemap() {
	if ( is_404() && '/sitemap.xml' === wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) ) {
		wp_safe_redirect( home_url( '/wp-sitemap.xml' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'efg_seo_old_sitemap', 1 );

/* ---------- Eingabe ---------- */

function efg_seo_box( WP_Post $post ) {
	wp_nonce_field( 'efg_meta', 'efg_nonce' );
	echo '<input type="hidden" name="efg[seo]" value="1"><div class="efg-fields">';
	efg_field( 'Titel', efg_text_input( 'seo_title', (string) get_post_meta( $post->ID, '_efg_seo_title', true ) ), 'Leer lassen für den normalen Titel.' );
	efg_field( 'Beschreibung', efg_text_input( 'seo_description', (string) get_post_meta( $post->ID, '_efg_seo_description', true ), 'type="text" maxlength="200"' ), 'Ein bis zwei Sätze. Leer lassen für den Anfang des Textes.' );
	printf( '<label><input type="checkbox" name="efg[seo_noindex]" value="1"%s> Nicht in Suchmaschinen anzeigen</label></div>', checked( (bool) get_post_meta( $post->ID, '_efg_seo_noindex', true ), true, false ) );
}
add_action( 'add_meta_boxes', fn() => add_meta_box( 'efg_seo', 'Suchmaschinen', 'efg_seo_box', EFG_SEO_TYPES, 'normal', 'low' ) );

/* ---------- Brotkrumen ---------- */

function efg_breadcrumb() {
	$object = get_queried_object();
	$pages  = array();
	if ( is_page() ) {
		$pages = array_reverse( get_post_ancestors( $object ) );
	} else {
		$type  = $object instanceof WP_Post ? $object->post_type : ( $object instanceof WP_Term ? get_taxonomy( $object->taxonomy )->object_type[0] : '' );
		$pages = array( (int) get_theme_mod( "efg_parent_$type" ) );
	}
	$links = array( sprintf( '<a href="%s">%s</a>', esc_url( home_url( '/' ) ), esc_html( get_bloginfo( 'name' ) ) ) );
	foreach ( array_filter( $pages ) as $id ) {
		$links[] = sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $id ) ), esc_html( get_the_title( $id ) ) );
	}
	$current = is_singular() ? get_the_title( $object ) : ( is_search() ? 'Suche' : ( is_404() ? 'Nicht gefunden' : wp_strip_all_tags( get_the_archive_title() ) ) );
	echo '<nav class="breadcrumb" aria-label="Brotkrumen"><div class="container">' . implode( ' › ', $links ) . ' › <span aria-current="page">' . wp_kses_post( $current ) . '</span></div></nav>'; // phpcs:ignore WordPress.Security.EscapeOutput
}
