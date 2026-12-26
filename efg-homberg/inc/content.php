<?php
/** Bibelvers des Tages, Songliste und fremde Inhalte erst nach einem Klick. */
defined( 'ABSPATH' ) || exit;

/* ---------- Bibelvers ---------- */

/** Holt den Vers einmal am Tag von dailyverses.net. Der Browser der Besucher ruft dort nichts ab. */
function efg_verse(): string {
	$today = wp_date( 'Y-m-d' );
	$verse = get_option( 'efg_verse', array( 'date' => '', 'html' => '' ) );
	if ( $verse['date'] !== $today && ! get_transient( 'efg_verse_wait' ) ) {
		set_transient( 'efg_verse_wait', 1, HOUR_IN_SECONDS );
		$url      = add_query_arg( array( 'language' => 'neu', 'date' => $today, 'url' => wp_parse_url( home_url(), PHP_URL_HOST ), 'type' => 'daily2_8' ), 'https://dailyverses.net/get/verse' );
		$response = wp_remote_get( $url, array( 'timeout' => 4 ) );
		$html     = 200 === wp_remote_retrieve_response_code( $response ) ? trim( wp_remote_retrieve_body( $response ) ) : '';
		if ( str_starts_with( $html, '<div class="dailyVerses bibleText">' ) ) {
			$verse = array( 'date' => $today, 'html' => wp_kses( $html, array( 'div' => array( 'class' => true ), 'a' => array( 'href' => true, 'target' => true, 'rel' => true ), 'br' => array() ) ) );
			update_option( 'efg_verse', $verse );
		}
	}
	return $verse['html'] ?: '<div class="dailyVerses bibleText">Denn so hat Gott der Welt seine Liebe gezeigt: Er gab seinen einen und einzigartigen Sohn, damit jeder, der an ihn glaubt, nicht ins Verderben geht, sondern ewiges Leben hat.</div><div class="dailyVerses bibleVerse"><a href="https://dailyverses.net/de/johannes/3/16/neu" target="_blank" rel="noopener">Johannes 3:16</a></div>';
}

/* ---------- Songliste ---------- */

/** Liest uploads/songs/songs.csv mit den Spalten Titel und Text. */
function efg_songs(): string {
	$file = wp_get_upload_dir()['basedir'] . '/songs/songs.csv';
	if ( ! is_readable( $file ) ) {
		return '<p class="empty">Die Songliste ist zurzeit nicht verfügbar.</p>';
	}
	$search = trim( sanitize_text_field( wp_unslash( is_string( $_GET['song'] ?? '' ) ? $_GET['song'] ?? '' : '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$songs  = array();
	$handle = fopen( $file, 'r' );
	fgetcsv( $handle, null, ',', '"', '' );
	while ( $row = fgetcsv( $handle, null, ',', '"', '' ) ) {
		$row = array( trim( (string) $row[0] ), $row[1] ?? '' );
		if ( '' !== $row[0] && ( '' === $search || false !== mb_stripos( $row[0] . ' ' . $row[1], $search ) ) ) {
			$songs[] = $row;
		}
	}
	fclose( $handle );
	usort( $songs, fn( $a, $b ) => strnatcasecmp( remove_accents( $a[0] ), remove_accents( $b[0] ) ) );

	$per_page = 25;
	$pages    = (int) ceil( count( $songs ) / $per_page );
	$page     = max( 1, min( $pages, absint( $_GET['liste'] ?? 1 ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$html     = sprintf(
		'<form class="search-form" method="get" action="%s"><label><span class="screen-reader-text">Song suchen</span><input type="search" name="song" value="%s" placeholder="Titel oder Textzeile"></label><button type="submit" class="button">Suchen</button></form><p class="meta">%s</p>',
		esc_url( get_permalink() ),
		esc_attr( $search ),
		esc_html( 1 === count( $songs ) ? '1 Song' : count( $songs ) . ' Songs' )
	);
	foreach ( array_slice( $songs, ( $page - 1 ) * $per_page, $per_page ) as $song ) {
		$html .= '<details class="song"><summary>' . esc_html( $song[0] ) . '</summary><div>' . nl2br( esc_html( trim( str_replace( '<br>', "\n", $song[1] ) ) ) ) . '</div></details>';
	}
	if ( $pages > 1 ) {
		$html .= '<nav class="pagination" aria-label="Seiten der Songliste"><div class="nav-links">' . paginate_links( array( 'base' => add_query_arg( 'liste', '%#%', get_permalink() ), 'format' => '', 'current' => $page, 'total' => $pages, 'mid_size' => 1, 'prev_text' => 'Zurück', 'next_text' => 'Weiter', 'add_args' => array_filter( array( 'song' => rawurlencode( $search ) ) ) ) ) . '</div></nav>';
	}
	return '<div class="songs">' . $html . '</div>';
}

add_shortcode( 'bibleverseoftheday_neu', fn() => efg_verse() );
add_shortcode( 'wpdatatable', fn() => efg_songs() );

/* ---------- Fremde Inhalte erst nach einem Klick ---------- */

function efg_embed_service( string $host, string $path ): string {
	return match ( true ) {
		str_contains( $host, 'google.' ) && str_starts_with( $path, '/maps' ) => 'Google Maps',
		str_contains( $host, 'youtube' ) => 'YouTube',
		str_contains( $host, 'vimeo' ) => 'Vimeo',
		str_contains( $host, 'soundcloud' ) => 'SoundCloud',
		default => $host,
	};
}

function efg_ask_before_embeds( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '<iframe' ) || is_admin() || is_feed() || wp_is_serving_rest_request() ) {
		return $html;
	}
	return preg_replace_callback(
		'#<iframe\b[^>]*\ssrc=(["\'])(.*?)\1[^>]*>.*?</iframe>#is',
		function ( $match ) {
			$url  = html_entity_decode( $match[2] );
			$host = (string) wp_parse_url( $url, PHP_URL_HOST );
			// Der Reservationskalender lädt bewusst sofort. Das steht in der Datenschutzerklärung.
			if ( in_array( $host, array( '', 'calendar.google.com', wp_parse_url( home_url(), PHP_URL_HOST ) ), true ) ) {
				return $match[0];
			}
			$service = efg_embed_service( $host, (string) wp_parse_url( $url, PHP_URL_PATH ) );
			$iframe  = str_replace( 'www.youtube.com/embed', 'www.youtube-nocookie.com/embed', $match[0] );
			return sprintf(
				'<div class="embed-ask" data-embed="%s"><p>Dieser Inhalt kommt von %s. Beim Laden werden Daten dorthin übertragen.</p><button type="button" class="button">%s laden</button></div>',
				htmlspecialchars( $iframe, ENT_QUOTES ), // esc_attr() liesse &quot; aus Videotiteln zu echten Anführungszeichen werden.
				esc_html( $service ),
				esc_html( $service )
			);
		},
		$html
	);
}
add_filter( 'the_content', 'efg_ask_before_embeds', 9999 );
add_filter( 'widget_custom_html_content', 'efg_ask_before_embeds', 9999 );
