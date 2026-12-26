<?php
/** «Duplizieren» in den Übersichten: legt eine Kopie als Entwurf an. */
defined( 'ABSPATH' ) || exit;

function efg_duplicate_link( array $actions, WP_Post $post ): array {
	if ( current_user_can( 'edit_post', $post->ID ) && in_array( $post->post_type, array( 'page', 'post', 'event', 'sermon', 'speaker' ), true ) ) {
		$url = wp_nonce_url( admin_url( "admin.php?action=efg_duplicate&post=$post->ID" ), "efg_duplicate_$post->ID" );
		$actions['efg_duplicate'] = '<a href="' . esc_url( $url ) . '">Duplizieren</a>';
	}
	return $actions;
}
add_filter( 'post_row_actions', 'efg_duplicate_link', 10, 2 );
add_filter( 'page_row_actions', 'efg_duplicate_link', 10, 2 );

function efg_duplicate() {
	$id   = absint( $_GET['post'] ?? 0 );
	$post = get_post( $id );
	check_admin_referer( "efg_duplicate_$id" );
	if ( ! $post || ! current_user_can( 'edit_post', $id ) || ! current_user_can( get_post_type_object( $post->post_type )->cap->create_posts ) ) {
		wp_die( 'Das darfst du nicht duplizieren.' );
	}
	$data = array_intersect_key( $post->to_array(), array_flip( array( 'post_type', 'post_content', 'post_excerpt', 'post_parent', 'menu_order', 'post_password' ) ) );
	$copy = wp_insert_post( wp_slash( $data + array( 'post_title' => $post->post_title . ' (Kopie)', 'post_status' => 'draft' ) ), true );
	if ( is_wp_error( $copy ) ) {
		wp_die( esc_html( $copy->get_error_message() ) );
	}
	foreach ( get_post_meta( $id ) as $key => $values ) {
		// Ohne Bearbeitungssperren und Kalenderverknüpfung des Termin-Imports.
		if ( preg_match( '/^(_edit_|_wp_old_|_cei_)/', $key ) ) {
			continue;
		}
		foreach ( $values as $value ) {
			add_post_meta( $copy, $key, wp_slash( maybe_unserialize( $value ) ) );
		}
	}
	foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
		wp_set_object_terms( $copy, wp_get_object_terms( $id, $taxonomy, array( 'fields' => 'ids' ) ), $taxonomy );
	}
	wp_safe_redirect( get_edit_post_link( $copy, 'raw' ) );
	exit;
}
add_action( 'admin_action_efg_duplicate', 'efg_duplicate' );
