<?php
/** Eingabemasken für Termine, Predigten, Personen und Titelbilder. */
defined( 'ABSPATH' ) || exit;

function efg_add_meta_boxes() {
	add_meta_box( 'efg_event', 'Wann und wo', 'efg_event_box', 'event', 'normal', 'high' );
	add_meta_box( 'efg_sermon', 'Predigt', 'efg_sermon_box', 'sermon', 'normal', 'high' );
	add_meta_box( 'efg_speaker', 'Funktion', 'efg_speaker_box', 'speaker', 'normal', 'high' );
	add_meta_box( 'efg_hero', 'Titelbereich', 'efg_hero_box', array( 'page', 'post', 'event', 'sermon', 'speaker' ), 'normal' );
}
add_action( 'add_meta_boxes', 'efg_add_meta_boxes' );

function efg_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'efg-admin', get_theme_file_uri( 'assets/js/admin.js' ), array(), efg_asset_version( 'assets/js/admin.js' ), true );
	wp_enqueue_style( 'efg-admin', get_theme_file_uri( 'assets/css/admin.css' ), array(), efg_asset_version( 'assets/css/admin.css' ) );
}
add_action( 'admin_enqueue_scripts', 'efg_admin_assets' );

function efg_field( string $label, string $input, string $help = '' ) {
	printf( '<label class="efg-field"><span>%s</span>%s%s</label>', esc_html( $label ), $input, $help ? '<small>' . esc_html( $help ) . '</small>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput
}

function efg_text_input( string $name, string $value, string $attributes = 'type="text"' ): string {
	return sprintf( '<input name="efg[%s]" value="%s" %s>', esc_attr( $name ), esc_attr( $value ), $attributes );
}

function efg_file_input( string $name, string $value, string $mime ): string {
	return '<span class="efg-file">' . efg_text_input( $name, $value, 'type="url"' ) . '<button type="button" class="button" data-efg-file="' . esc_attr( $mime ) . '">Aus Mediathek wählen</button></span>';
}

function efg_event_box( WP_Post $post ) {
	global $wpdb;
	wp_nonce_field( 'efg_meta', 'efg_nonce' );
	$times = efg_event_times( $post->ID );
	$value = fn( $date ) => $date ? $date->format( 'Y-m-d\TH:i' ) : '';
	$places = $wpdb->get_col( "SELECT meta_value FROM $wpdb->postmeta WHERE meta_key = 'imic_event_address2' AND meta_value <> '' GROUP BY meta_value ORDER BY COUNT(*) DESC LIMIT 12" );
	echo '<div class="efg-fields efg-fields--two">';
	efg_field( 'Beginn', efg_text_input( 'start', $value( $times['start'] ), 'type="datetime-local" required' ) );
	efg_field( 'Ende', efg_text_input( 'end', $value( $times['end'] ), 'type="datetime-local"' ), 'Ganztägig: 00:00 bis 23:59.' );
	echo '</div><div class="efg-fields">';
	efg_field( 'Ort', efg_text_input( 'address', (string) get_post_meta( $post->ID, 'imic_event_address2', true ), 'type="text" list="efg-places"' ), 'Häufige Orte werden vorgeschlagen.' );
	echo '<datalist id="efg-places">';
	foreach ( $places as $place ) {
		printf( '<option value="%s">', esc_attr( $place ) );
	}
	echo '</datalist></div>';
}

function efg_sermon_box( WP_Post $post ) {
	wp_nonce_field( 'efg_meta', 'efg_nonce' );
	$meta     = fn( $key ) => (string) get_post_meta( $post->ID, $key, true );
	$date     = efg_parse_date( $meta( 'imic_sermon_date' ) );
	$selected = array_map( 'absint', get_post_meta( $post->ID, 'imic_sermon_speaker', false ) );
	$people   = get_posts( array( 'post_type' => 'speaker', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'post_status' => 'publish' ) );
	$options  = '';
	foreach ( $people as $person ) {
		$options .= sprintf( '<label><input type="checkbox" name="efg[speakers][]" value="%d"%s> %s</label>', $person->ID, checked( in_array( $person->ID, $selected, true ), true, false ), esc_html( get_the_title( $person ) ) );
	}
	echo '<div class="efg-fields">';
	efg_field( 'Predigtdatum', efg_text_input( 'sermon_date', $date ? $date->format( 'Y-m-d' ) : ( 'auto-draft' === $post->post_status ? current_datetime()->format( 'Y-m-d' ) : '' ), 'type="date"' ) );
	efg_field( 'Audio-Datei (MP3)', efg_file_input( 'audio', $meta( 'imic_self_audio' ), 'audio' ) );
	echo '<fieldset class="efg-field"><legend>Redner</legend><div class="efg-checks">' . $options . '</div><small>Neue Redner unter «Personen» erfassen.</small></fieldset>'; // phpcs:ignore WordPress.Security.EscapeOutput
	efg_field( 'YouTube-Adresse', efg_text_input( 'youtube', $meta( 'imic_youtube_video' ), 'type="url"' ) );
	efg_field( 'Vimeo-Adresse', efg_text_input( 'vimeo', $meta( 'imic_vimeo_video' ), 'type="url"' ) );
	efg_field( 'PDF', efg_file_input( 'pdf', $meta( 'imic_pdf_url' ), 'application/pdf' ) );
	echo '</div>';
}

function efg_speaker_box( WP_Post $post ) {
	wp_nonce_field( 'efg_meta', 'efg_nonce' );
	echo '<div class="efg-fields">';
	efg_field( 'Funktion', efg_text_input( 'position', (string) get_post_meta( $post->ID, 'imic_staff_position', true ) ), 'Zum Beispiel «Pastor». Auf der Seite Leitung erscheint, wer die Kategorie «Leitung» hat.' );
	echo '</div>';
}

function efg_image_picker( string $name, int $id ): string {
	return sprintf(
		'<span class="efg-image"><input type="hidden" name="%s" value="%s"><span class="efg-image__preview">%s</span><button type="button" class="button" data-efg-image>Bild wählen</button> <button type="button" class="button-link" data-efg-clear>Entfernen</button></span>',
		esc_attr( $name ),
		$id ?: '',
		$id ? wp_get_attachment_image( $id, 'medium' ) : ''
	);
}

function efg_slide_row( string $index, array $slide ): string {
	return sprintf(
		'<li class="efg-slide">%s<span class="efg-slide__fields"><label>Text <input type="text" name="efg[slides][%2$s][text]" value="%3$s"></label><label>Link (optional) <input type="url" name="efg[slides][%2$s][link]" value="%4$s"></label></span><span class="efg-slide__actions"><button type="button" class="button" data-efg-up aria-label="Nach oben">↑</button><button type="button" class="button" data-efg-down aria-label="Nach unten">↓</button><button type="button" class="button" data-efg-remove>Löschen</button></span></li>',
		efg_image_picker( "efg[slides][$index][id]", (int) $slide['id'] ),
		esc_attr( $index ),
		esc_attr( $slide['text'] ),
		esc_attr( $slide['link'] )
	);
}

function efg_hero_box( WP_Post $post ) {
	wp_nonce_field( 'efg_meta', 'efg_nonce' );
	echo '<input type="hidden" name="efg[hero]" value="1"><div class="efg-fields"><div class="efg-field"><span>Titelbild</span>';
	echo efg_image_picker( 'efg[banner]', (int) get_post_meta( $post->ID, 'imic_header_image', true ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<small>Ohne eigenes Bild erscheint das Standardbild aus Design → Customizer → EFG Homberg.</small></div>';
	if ( 'page' === $post->post_type || efg_slides( $post->ID ) ) {
		echo '<div class="efg-field"><span>Bilderfolge statt Titelbild</span><input type="hidden" name="efg[has_slides]" value="1"><ol class="efg-slides">';
		foreach ( efg_slides( $post->ID ) as $i => $slide ) {
			echo efg_slide_row( (string) $i, $slide ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</ol><template>' . efg_slide_row( '__i__', array( 'id' => 0, 'text' => '', 'link' => '' ) ) . '</template><button type="button" class="button" data-efg-add>Bild hinzufügen</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div>';
}

function efg_save_meta( int $id, WP_Post $post ) {
	if ( ! isset( $_POST['efg_nonce'], $_POST['efg'] ) || ! wp_verify_nonce( sanitize_key( $_POST['efg_nonce'] ), 'efg_meta' ) || ! is_array( $_POST['efg'] ) ) {
		return;
	}
	// Nur das Formular dieses Beitrags speichern, nicht Kopien, die andere Plugins im selben Aufruf anlegen.
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) || (int) ( $_POST['post_ID'] ?? 0 ) !== $id || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$in  = wp_unslash( $_POST['efg'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$set = function ( string $key, string $value ) use ( $id ) {
		'' === $value ? delete_post_meta( $id, $key ) : update_post_meta( $id, $key, wp_slash( $value ) );
	};
	$text = fn( string $key ) => sanitize_text_field( is_scalar( $in[ $key ] ?? '' ) ? (string) ( $in[ $key ] ?? '' ) : '' );
	$url  = fn( string $key ) => esc_url_raw( trim( is_scalar( $in[ $key ] ?? '' ) ? (string) ( $in[ $key ] ?? '' ) : '' ) );

	if ( 'event' === $post->post_type && isset( $in['start'] ) ) {
		$start = efg_parse_date( $text( 'start' ) );
		$end   = efg_parse_date( $text( 'end' ) );
		if ( $start ) {
			$end = $end && $end >= $start ? $end : $start;
			$set( 'imic_event_start_dt', $start->format( 'Y-m-d H:i' ) );
			$set( 'imic_event_end_dt', $end->format( 'Y-m-d H:i' ) );
			$set( 'imic_event_frequency_end', $end->format( 'Y-m-d' ) );
		}
		$set( 'imic_event_address2', $text( 'address' ) );
	}

	if ( 'sermon' === $post->post_type && isset( $in['sermon_date'] ) ) {
		$date = efg_parse_date( $text( 'sermon_date' ) );
		$set( 'imic_sermon_date', $date ? $date->format( 'Y-m-d' ) : '' );
		$set( 'imic_self_audio', $url( 'audio' ) );
		$set( 'imic_youtube_video', $url( 'youtube' ) );
		$set( 'imic_vimeo_video', $url( 'vimeo' ) );
		$set( 'imic_pdf_url', $url( 'pdf' ) );
		delete_post_meta( $id, 'imic_sermon_speaker' );
		foreach ( array_unique( array_filter( array_map( 'absint', (array) ( $in['speakers'] ?? array() ) ) ) ) as $speaker ) {
			add_post_meta( $id, 'imic_sermon_speaker', (string) $speaker );
		}
	}

	if ( 'speaker' === $post->post_type && isset( $in['position'] ) ) {
		$set( 'imic_staff_position', $text( 'position' ) );
	}

	if ( isset( $in['seo'] ) ) {
		$set( '_efg_seo_title', $text( 'seo_title' ) );
		$set( '_efg_seo_description', $text( 'seo_description' ) );
		$set( '_efg_seo_noindex', isset( $in['seo_noindex'] ) ? '1' : '' );
	}

	if ( isset( $in['hero'] ) ) {
		$banner = absint( $in['banner'] ?? 0 );
		$set( 'imic_header_image', $banner ? (string) $banner : '' );
		if ( isset( $in['has_slides'] ) ) {
			$slides = array();
			foreach ( (array) ( $in['slides'] ?? array() ) as $slide ) {
				if ( is_array( $slide ) && absint( $slide['id'] ?? 0 ) ) {
					$slides[] = array( 'id' => absint( $slide['id'] ), 'text' => sanitize_text_field( $slide['text'] ?? '' ), 'link' => esc_url_raw( $slide['link'] ?? '' ) );
				}
			}
			update_post_meta( $id, '_efg_slides', wp_slash( $slides ) );
		}
	}
}
add_action( 'save_post', 'efg_save_meta', 10, 2 );
