<?php
/** Predigten, Redner und Podcast-Feed. */
defined( 'ABSPATH' ) || exit;

function efg_sermon_date( int $id ): DateTimeImmutable {
	return efg_parse_date( get_post_meta( $id, 'imic_sermon_date', true ) ) ?? get_post_datetime( $id ) ?: current_datetime();
}

/** Predigten, neuste zuerst nach Predigtdatum. */
function efg_sermons( int $number = -1, string $category = '', int $speaker = 0 ): array {
	$args = array( 'post_type' => 'sermon', 'post_status' => 'publish', 'posts_per_page' => -1, 'no_found_rows' => true );
	if ( '' !== $category ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'sermon-category', 'field' => 'slug', 'terms' => $category ) );
	}
	if ( $speaker ) {
		$args['meta_query'] = array( array( 'key' => 'imic_sermon_speaker', 'value' => (string) $speaker ) );
	}
	$posts = ( new WP_Query( $args ) )->posts;
	usort( $posts, fn( $a, $b ) => array( efg_sermon_date( $b->ID ), $b->ID ) <=> array( efg_sermon_date( $a->ID ), $a->ID ) );
	return $number > 0 ? array_slice( $posts, 0, $number ) : $posts;
}

/** @return WP_Post[] */
function efg_sermon_speakers( int $id ): array {
	$ids = array_filter( array_map( 'absint', get_post_meta( $id, 'imic_sermon_speaker', false ) ) );
	return array_values( array_filter( array_map( 'get_post', $ids ), fn( $post ) => $post && 'speaker' === $post->post_type && 'publish' === $post->post_status ) );
}

function efg_speaker_names( int $id ): string {
	return implode( ', ', array_map( 'get_the_title', efg_sermon_speakers( $id ) ) );
}

function efg_sermon_meta( int $id ): string {
	return implode( ' · ', array_filter( array( efg_date( efg_sermon_date( $id ), 'j. F Y' ), efg_speaker_names( $id ) ) ) );
}

function efg_sermon_audio( int $id ): string {
	if ( post_password_required( $id ) ) {
		return '';
	}
	return esc_url_raw( trim( (string) get_post_meta( $id, 'imic_self_audio', true ) ) );
}

function efg_audio_player( string $url ): string {
	return sprintf( '<audio class="player" controls preload="none" src="%s"></audio>', esc_url( $url ) );
}

/** Einbettungscode des Anbieters, einen Tag lang zwischengespeichert. */
function efg_oembed( string $url ): string {
	$key  = 'efg_embed_' . md5( $url );
	$html = get_transient( $key );
	if ( false === $html ) {
		$html = (string) wp_oembed_get( $url, array( 'width' => 1120 ) );
		set_transient( $key, $html, $html ? DAY_IN_SECONDS : HOUR_IN_SECONDS );
	}
	return $html;
}

/** Video und Audio einer Predigt. */
function efg_sermon_media( int $id ): string {
	if ( post_password_required( $id ) ) {
		return '';
	}
	$html = '';
	foreach ( array( 'imic_youtube_video', 'imic_vimeo_video', 'imic_soundcloud_audio' ) as $key ) {
		$url = trim( (string) get_post_meta( $id, $key, true ) );
		if ( '' !== $url ) {
			$embed = efg_oembed( $url );
			$html .= $embed ? '<div class="embed' . ( 'imic_soundcloud_audio' === $key ? '' : ' embed--video' ) . '">' . efg_ask_before_embeds( $embed ) . '</div>' : sprintf( '<p><a href="%1$s">%1$s</a></p>', esc_url( $url ) );
		}
	}
	$video = trim( (string) get_post_meta( $id, 'imic_mp4_video', true ) );
	if ( '' !== $video ) {
		$html .= sprintf( '<video class="player" controls preload="metadata" src="%s"></video>', esc_url( $video ) );
	}
	$audio = efg_sermon_audio( $id );
	return $audio ? $html . efg_audio_player( $audio ) : $html;
}

function efg_sermon_downloads( int $id ): string {
	if ( post_password_required( $id ) ) {
		return '';
	}
	$links = '';
	foreach ( array( 'imic_self_audio' => 'Audio herunterladen', 'imic_pdf_url' => 'PDF herunterladen' ) as $key => $label ) {
		$url = trim( (string) get_post_meta( $id, $key, true ) );
		if ( '' !== $url ) {
			$links .= sprintf( '<a class="button button--quiet" href="%s" download>%s%s</a>', esc_url( $url ), efg_icon( 'imic_pdf_url' === $key ? 'file' : 'download' ), esc_html( $label ) );
		}
	}
	return $links ? "<p class=\"actions\">$links</p>" : '';
}

/** Liste mit der neusten Predigt gross und allen weiteren als Zeilen. */
function efg_sermon_list( array $sermons, bool $feature_first = true ): string {
	if ( ! $sermons ) {
		return '<p class="empty">Zurzeit sind keine Predigten vorhanden.</p>';
	}
	$html = '';
	if ( $feature_first ) {
		$id    = array_shift( $sermons )->ID;
		$html .= sprintf(
			'<article class="sermon-feature"><p class="eyebrow">Neuste Predigt</p><h3><a href="%s">%s</a></h3><p class="meta">%s</p>%s</article>',
			esc_url( get_permalink( $id ) ),
			esc_html( get_the_title( $id ) ),
			esc_html( efg_sermon_meta( $id ) ),
			efg_sermon_audio( $id ) ? efg_audio_player( efg_sermon_audio( $id ) ) : ''
		);
	}
	$rows = '';
	foreach ( $sermons as $post ) {
		$audio = efg_sermon_audio( $post->ID );
		$title = get_the_title( $post );
		$rows .= sprintf(
			'<li class="sermon-item">%s<div><h3 class="sermon-item__title"><a href="%s">%s</a></h3><p class="meta">%s</p></div></li>',
			$audio ? sprintf( '<a class="play" href="%s" data-audio aria-label="%s">%s</a>', esc_url( $audio ), esc_attr( "«{$title}» anhören" ), efg_icon( 'play' ) ) : '<span class="play play--none"></span>',
			esc_url( get_permalink( $post ) ),
			esc_html( $title ),
			esc_html( efg_sermon_meta( $post->ID ) )
		);
	}
	return $html . ( $rows ? "<ul class=\"sermon-list\">$rows</ul>" : '' );
}

function efg_people_list( int $number = -1, string $category = '' ): string {
	$args = array( 'post_type' => 'speaker', 'post_status' => 'publish', 'posts_per_page' => $number > 0 ? $number : -1, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'no_found_rows' => true );
	if ( '' !== $category ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'speaker-category', 'field' => 'slug', 'terms' => $category ) );
	}
	$html = '';
	foreach ( ( new WP_Query( $args ) )->posts as $post ) {
		$html .= sprintf(
			'<li class="person"><a href="%s"><span class="person__photo">%s</span><span class="person__name">%s</span></a><span class="meta">%s</span></li>',
			esc_url( get_permalink( $post ) ),
			get_the_post_thumbnail( $post, 'medium_large', array( 'alt' => '' ) ) ?: efg_icon( 'person' ),
			esc_html( get_the_title( $post ) ),
			esc_html( (string) get_post_meta( $post->ID, 'imic_staff_position', true ) )
		);
	}
	return $html ? "<ul class=\"people\">$html</ul>" : '<p class="empty">Zurzeit sind keine Personen eingetragen.</p>';
}

/* ---------- Podcast-Feed unter /feed/?post_type=sermon, wie bisher ---------- */

function efg_is_sermon_feed(): bool {
	return is_feed() && 'sermon' === get_query_var( 'post_type' );
}

add_action( 'rss2_ns', function () {
	if ( efg_is_sermon_feed() ) {
		echo 'xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd"' . "\n";
	}
} );

add_action( 'rss2_head', function () {
	if ( ! efg_is_sermon_feed() ) {
		return;
	}
	$image = get_site_icon_url( 512 );
	printf( "<copyright>%s</copyright>\n<itunes:author>%s</itunes:author>\n<itunes:explicit>false</itunes:explicit>\n", esc_xml( wp_strip_all_tags( get_theme_mod( 'efg_copyright', get_bloginfo( 'name' ) ) ) ), esc_xml( get_bloginfo( 'name' ) ) );
	if ( $image ) {
		printf( "<itunes:image href=\"%s\" />\n", esc_url( $image ) );
	}
	echo "<itunes:category text=\"Religion &amp; Spirituality\"><itunes:category text=\"Christianity\" /></itunes:category>\n";
} );

add_action( 'rss2_item', function () {
	$id    = (int) get_the_ID();
	$audio = efg_is_sermon_feed() ? efg_sermon_audio( $id ) : '';
	if ( ! $audio ) {
		return;
	}
	$uploads = wp_get_upload_dir();
	$file    = str_replace( set_url_scheme( $uploads['baseurl'], 'https' ), $uploads['basedir'], set_url_scheme( $audio, 'https' ) );
	$length  = $file !== $audio && is_file( $file ) ? filesize( $file ) : 0;
	$type    = wp_check_filetype( (string) wp_parse_url( $audio, PHP_URL_PATH ) )['type'] ?: 'audio/mpeg';
	printf( "<itunes:author>%s</itunes:author>\n<enclosure url=\"%s\" length=\"%d\" type=\"%s\" />\n", esc_xml( efg_speaker_names( $id ) ), esc_url( $audio ), (int) $length, esc_attr( $type ) );
} );
