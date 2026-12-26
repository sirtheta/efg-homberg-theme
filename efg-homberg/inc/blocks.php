<?php
/** Blöcke «Termine», «Predigten» und «Personen» für den WordPress-Editor. */
defined( 'ABSPATH' ) || exit;

function efg_block_definitions(): array {
	return array(
		'events'  => array(
			'title'    => 'Termine',
			'icon'     => 'calendar-alt',
			'taxonomy' => 'event-category',
			'number'   => 5,
			'render'   => fn( $a ) => efg_event_list( ! empty( $a['past'] ) ? efg_past_events( $a['number'], $a['category'] ) : efg_upcoming_events( $a['number'], $a['category'] ) ),
		),
		'sermons' => array(
			'title'    => 'Predigten',
			'icon'     => 'microphone',
			'taxonomy' => 'sermon-category',
			'number'   => 4,
			'render'   => fn( $a ) => efg_sermon_list( efg_sermons( $a['number'], $a['category'] ) ),
		),
		'people'  => array(
			'title'    => 'Personen',
			'icon'     => 'groups',
			'taxonomy' => 'speaker-category',
			'number'   => 12,
			'render'   => fn( $a ) => efg_people_list( $a['number'], $a['category'] ),
		),
	);
}

function efg_register_blocks() {
	wp_register_script( 'efg-blocks', get_theme_file_uri( 'assets/js/blocks.js' ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ), efg_asset_version( 'assets/js/blocks.js' ), true );
	$editor = array();
	foreach ( efg_block_definitions() as $name => $block ) {
		$attributes = array(
			'number'   => array( 'type' => 'integer', 'default' => $block['number'] ),
			'category' => array( 'type' => 'string', 'default' => '' ),
			'past'     => array( 'type' => 'boolean', 'default' => false ),
		);
		register_block_type(
			"efg/$name",
			array(
				'api_version'           => 3,
				'title'                 => $block['title'],
				'icon'                  => $block['icon'],
				'category'              => 'widgets',
				'attributes'            => $attributes,
				'supports'              => array( 'html' => false ),
				'editor_script_handles' => array( 'efg-blocks' ),
				'render_callback'       => function ( $a ) use ( $block, $name ) {
					$a['number'] = max( 1, (int) $a['number'] );
					return '<div ' . get_block_wrapper_attributes() . '>' . $block['render']( $a ) . '</div>';
				},
			)
		);
		$editor[ $name ] = array( 'title' => $block['title'], 'icon' => $block['icon'], 'attributes' => $attributes, 'taxonomy' => $block['taxonomy'] );
	}
	if ( is_admin() ) {
		foreach ( $editor as &$block ) {
			$terms = get_terms( array( 'taxonomy' => $block['taxonomy'], 'hide_empty' => false ) );
			$block['categories'] = array( array( 'label' => 'Alle', 'value' => '' ) );
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$block['categories'][] = array( 'label' => $term->name, 'value' => $term->slug );
			}
		}
		unset( $block );
		wp_add_inline_script( 'efg-blocks', 'window.efgBlocks = ' . wp_json_encode( $editor ) . ';', 'before' );
	}
}
add_action( 'init', 'efg_register_blocks', 20 );
