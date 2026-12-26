<?php
/** Tells WordPress about new GitHub releases. The built-in updater does the rest. */
defined( 'ABSPATH' ) || exit;

/** WordPress calls this filter on every update check because of the «Update URI» in style.css. */
function efg_theme_update( $update, array $theme, string $stylesheet ) {
	$repo = 'https://github.com/sirtheta/efg-homberg-theme';
	if ( $repo !== $theme['UpdateURI'] ) {
		return $update;
	}
	// This address redirects to the newest release. Unlike the GitHub API it has no hourly limit per server.
	$response = wp_remote_head( "$repo/releases/latest/download/efg-homberg.zip", array( 'timeout' => 10 ) );
	$package  = (string) wp_remote_retrieve_header( $response, 'location' );
	$found    = preg_match( '~^' . preg_quote( $repo, '~' ) . '/releases/download/v([\d.]+)/efg-homberg\.zip$~D', $package, $match );
	// Without an answer, report the installed version. Otherwise WordPress hides the switch for automatic updates.
	return array(
		'theme'   => $stylesheet,
		'version' => $found ? $match[1] : $theme['Version'],
		'url'     => "$repo/releases",
		'package' => $found ? $package : '',
	);
}
add_filter( 'update_themes_github.com', 'efg_theme_update', 10, 3 );
