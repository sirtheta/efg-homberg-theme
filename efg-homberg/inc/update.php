<?php
/** Meldet WordPress neue Versionen aus den GitHub-Releases. Den Rest erledigt das eingebaute Update. */
defined( 'ABSPATH' ) || exit;

/** WordPress ruft diesen Filter wegen der «Update URI» in style.css bei jeder Suche nach Updates auf. */
function efg_theme_update( $update, array $theme, string $stylesheet ) {
	if ( 'https://github.com/sirtheta/efg-homberg-theme' !== $theme['UpdateURI'] ) {
		return $update;
	}
	$response = wp_remote_get( 'https://api.github.com/repos/sirtheta/efg-homberg-theme/releases/latest', array( 'timeout' => 10 ) );
	$release  = 200 === wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : array();
	// Das ZIP kommt kurz nach dem Release dazu. Fehlt es noch, meldet sich die Version bei der nächsten Suche.
	$zip = array_find( $release['assets'] ?? array(), fn( $asset ) => 'efg-homberg.zip' === $asset['name'] );
	if ( ! $zip ) {
		return $update;
	}
	return array(
		'theme'   => $stylesheet,
		'version' => ltrim( $release['tag_name'], 'v' ),
		'url'     => $release['html_url'],
		'package' => $zip['browser_download_url'],
	);
}
add_filter( 'update_themes_github.com', 'efg_theme_update', 10, 3 );
