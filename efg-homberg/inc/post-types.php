<?php
/**
 * Events, sermons and people.
 *
 * Names, categories and URLs match the old theme, so all content, all links
 * and the plugin «Veranstaltungs-Import» keep working unchanged.
 */
defined( 'ABSPATH' ) || exit;

const EFG_CONTENT_TYPES = array( 'page', 'post', 'event', 'sermon', 'speaker' );

function efg_register_types() {
	$types = array(
		'event'   => array( 'Termine', 'Termin', 'dashicons-calendar-alt', array( 'title', 'editor', 'thumbnail', 'excerpt', 'author' ) ),
		'sermon'  => array( 'Predigten', 'Predigt', 'dashicons-microphone', array( 'title', 'editor', 'thumbnail', 'excerpt', 'author' ) ),
		'speaker' => array( 'Personen', 'Person', 'dashicons-businessperson', array( 'title', 'editor', 'thumbnail', 'page-attributes', 'excerpt', 'author' ) ),
	);
	foreach ( $types as $type => list( $plural, $singular, $icon, $supports ) ) {
		$slug = untrailingslashit( (string) get_option( "{$type}_structure" ) );

		register_taxonomy(
			"$type-category",
			$type,
			array(
				'label'             => "$plural: Kategorien",
				'labels'            => array( 'menu_name' => 'Kategorien', 'singular_name' => 'Kategorie' ),
				'public'            => true,
				'hierarchical'      => true,
				'show_admin_column' => true,
				'rewrite'           => array(
					'slug'         => get_option( "structure_$type-category" ) ?: "$type-category",
					'with_front'   => false,
					'hierarchical' => true,
				),
			)
		);

		register_post_type(
			$type,
			array(
				'labels'          => array(
					'name'               => $plural,
					'singular_name'      => $singular,
					'add_new'            => 'Neu hinzufügen',
					'add_new_item'       => "$singular hinzufügen",
					'edit_item'          => "$singular bearbeiten",
					'view_item'          => "$singular ansehen",
					'search_items'       => "$plural durchsuchen",
					'not_found'          => 'Nichts gefunden',
					'not_found_in_trash' => 'Nichts im Papierkorb gefunden',
				),
				'public'          => true,
				'has_archive'     => true,
				'menu_icon'       => $icon,
				'menu_position'   => 5,
				'capability_type' => 'speaker' === $type ? 'page' : 'post',
				'supports'        => $supports,
				'taxonomies'      => array( "$type-category" ),
				'rewrite'         => '' !== $slug && $slug !== $type ? array( 'slug' => $slug, 'with_front' => false ) : false,
			)
		);
	}
	register_taxonomy( 'sermon-tag', 'sermon', array( 'label' => 'Schlagwörter', 'public' => true, 'rewrite' => false, 'show_admin_column' => true ) );
}
add_action( 'init', 'efg_register_types' );

/* Admin lists: show and sort events and sermons by their own date instead of the publishing date. */

function efg_date_field( string $type ): string {
	return array( 'event' => 'imic_event_start_dt', 'sermon' => 'imic_sermon_date' )[ $type ] ?? '';
}

foreach ( array( 'event', 'sermon' ) as $efg_type ) {
	add_filter(
		"manage_{$efg_type}_posts_columns",
		function ( $columns ) {
			$first = array_slice( $columns, 0, 2, true );
			return $first + array( 'efg_date' => 'Findet statt / gehalten am' ) + $columns;
		}
	);
	add_filter( "manage_edit-{$efg_type}_sortable_columns", fn( $columns ) => $columns + array( 'efg_date' => 'efg_date' ) );
	add_action(
		"manage_{$efg_type}_posts_custom_column",
		function ( $column, $id ) {
			if ( 'efg_date' !== $column ) {
				return;
			}
			$type = get_post_type( $id );
			$date = efg_parse_date( get_post_meta( $id, efg_date_field( $type ), true ) );
			echo esc_html( $date ? wp_date( 'event' === $type ? 'D, j. M Y H:i' : 'j. M Y', $date->getTimestamp() ) : '–' );
		},
		10,
		2
	);
}
unset( $efg_type );

function efg_admin_order( WP_Query $query ) {
	if ( is_admin() && $query->is_main_query() && 'efg_date' === $query->get( 'orderby' ) ) {
		$query->set( 'meta_key', efg_date_field( (string) $query->get( 'post_type' ) ) );
		$query->set( 'orderby', 'meta_value' );
	}
}
add_action( 'pre_get_posts', 'efg_admin_order' );
