<?php
/** Grundfunktionen, Dateien, Menüs, Widget-Bereiche, Einstellungen. */
defined( 'ABSPATH' ) || exit;

function efg_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo', array( 'flex-width' => true, 'flex-height' => true ) );
	add_editor_style( 'assets/css/editor.css' );
	register_nav_menus( array( 'primary-menu' => 'Hauptmenü' ) );
	add_image_size( 'efg-card', 720, 480, true );
}
add_action( 'after_setup_theme', 'efg_setup' );
add_action( 'after_switch_theme', 'flush_rewrite_rules' );

function efg_content_width() {
	$GLOBALS['content_width'] = 1120;
}
add_action( 'after_setup_theme', 'efg_content_width', 0 );

function efg_asset_version( string $file ): string {
	return (string) filemtime( get_theme_file_path( $file ) );
}

function efg_assets() {
	wp_enqueue_style( 'efg-theme', get_theme_file_uri( 'assets/css/theme.css' ), array(), efg_asset_version( 'assets/css/theme.css' ) );
	wp_enqueue_script( 'efg-theme', get_theme_file_uri( 'assets/js/theme.js' ), array(), efg_asset_version( 'assets/js/theme.js' ), array( 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'efg_assets' );

function efg_preload_font() {
	printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_theme_file_uri( 'assets/fonts/Manrope-VariableFont_wght.woff2' ) ) );
}
add_action( 'wp_head', 'efg_preload_font', 2 );

function efg_sidebars() {
	register_sidebar(
		array(
			'name'          => 'Fusszeile',
			'id'            => 'footer-sidebar',
			'before_widget' => '<div id="%1$s" class="footer-widget widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'efg_sidebars' );

function efg_customize( WP_Customize_Manager $customize ) {
	$customize->add_section( 'efg', array( 'title' => 'EFG Homberg', 'priority' => 30 ) );
	$customize->add_setting( 'efg_copyright', array( 'sanitize_callback' => 'wp_kses_post' ) );
	$customize->add_control( 'efg_copyright', array( 'label' => 'Copyright-Text', 'section' => 'efg' ) );
	$types = array( 'event' => 'Termine', 'sermon' => 'Predigten', 'speaker' => 'Personen', 'post' => 'Beiträge' );
	foreach ( $types as $type => $label ) {
		$customize->add_setting( "efg_banner_$type", array( 'sanitize_callback' => 'absint' ) );
		$customize->add_control(
			new WP_Customize_Media_Control(
				$customize,
				"efg_banner_$type",
				array( 'label' => "Titelbild: $label", 'section' => 'efg', 'mime_type' => 'image' )
			)
		);
		$customize->add_setting( "efg_parent_$type", array( 'sanitize_callback' => 'absint' ) );
		$customize->add_control( "efg_parent_$type", array( 'label' => "Übersichtsseite: $label", 'section' => 'efg', 'type' => 'dropdown-pages' ) );
	}
}
add_action( 'customize_register', 'efg_customize' );

/** Menüpunkte ohne Adresse, die nur ein Untermenü öffnen, werden zu echten Schaltflächen. */
function efg_menu_toggle( $output, $item, $depth, $args ) {
	if ( 'primary-menu' !== ( $args->theme_location ?? '' ) || ! in_array( 'menu-item-has-children', (array) $item->classes, true ) || $depth ) {
		return $output;
	}
	$icon = '<svg class="chevron" viewBox="0 0 12 8" width="10" height="7" aria-hidden="true"><path d="M1 1.5l5 5 5-5" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
	if ( empty( $item->url ) || '#' === $item->url ) {
		return '<button type="button" class="submenu-toggle" aria-expanded="false">' . esc_html( wp_strip_all_tags( $item->title ) ) . $icon . '</button>';
	}
	return $output . '<button type="button" class="submenu-toggle submenu-toggle--icon" aria-expanded="false" aria-label="' . esc_attr( 'Untermenü ' . wp_strip_all_tags( $item->title ) ) . '">' . $icon . '</button>';
}
add_filter( 'walker_nav_menu_start_el', 'efg_menu_toggle', 10, 4 );

function efg_login_logo() {
	$logo = wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'medium' );
	if ( $logo ) {
		printf( '<style>.login h1 a{background-image:url(%s);background-size:contain;width:220px;height:64px}</style>', esc_url( $logo ) );
	}
}
add_action( 'login_head', 'efg_login_logo' );
add_filter( 'login_headerurl', 'home_url' );

/** Nach automatischen Plugin- und Theme-Updates nur dann eine Mail, wenn eines fehlgeschlagen ist. */
function efg_mail_failed_updates_only( bool $send, array $results ): bool {
	return array_any( $results, fn( $update ) => true !== $update->result );
}
add_filter( 'auto_plugin_update_send_email', 'efg_mail_failed_updates_only', 10, 2 );
add_filter( 'auto_theme_update_send_email', 'efg_mail_failed_updates_only', 10, 2 );

add_filter( 'comments_open', '__return_false' ); // Die Website hat keine Kommentare.

add_filter( 'excerpt_length', fn() => 28 );
add_filter( 'excerpt_more', fn() => ' …' );

/** Kleine Symbole ohne Icon-Schrift. */
function efg_icon( string $name ): string {
	$paths = array(
		'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'pin'      => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.500C5 14.800 12 21 12 21z"/><circle cx="12" cy="9.500" r="2.500"/>',
		'calendar' => '<rect x="3.500" y="5" width="17" height="15.500" rx="2"/><path d="M3.500 10h17M8 3v4M16 3v4"/>',
		'download' => '<path d="M12 4v11m0 0l-4.500-4.500M12 15l4.500-4.500M4.500 20h15"/>',
		'play'     => '<path d="M8 5.500v13l10.500-6.500z" fill="currentColor"/>',
		'person'   => '<circle cx="12" cy="8" r="4"/><path d="M4.500 20.500c1-4 4-6 7.500-6s6.500 2 7.500 6"/>',
		'search'   => '<circle cx="10.500" cy="10.500" r="6.500"/><path d="M15.500 15.500L21 21"/>',
		'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'file'     => '<path d="M6 3.500h8l4.500 4.500v12.500H6zM14 3.500V8h4.500"/>',
	);
	return '<svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.800" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $paths[ $name ] ?? '' ) . '</svg>';
}

function efg_pagination() {
	the_posts_pagination( array( 'prev_text' => 'Zurück', 'next_text' => 'Weiter', 'mid_size' => 1 ) );
}
