<?php
defined( 'ABSPATH' ) || exit;

foreach ( array( 'setup', 'post-types', 'events', 'sermons', 'hero', 'content', 'blocks', 'meta-boxes', 'seo', 'duplicate' ) as $efg_file ) {
	require_once __DIR__ . "/inc/$efg_file.php";
}
unset( $efg_file );
