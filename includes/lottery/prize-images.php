<?php
/**
 * WPGenie-only: loaded by driver-wpgenie.php once WPGenie is detected.
 *
 * "Prize images (CompKit)" box on the competition edit screen: one image per
 * distinct prize name, never per winning ticket - a competition can carry 500
 * rows that all say "£5 Cash".
 *
 * Saves straight away over AJAX, because WPGenie's own prize table also saves
 * in the background and the two would otherwise drift until the next Update.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes_product', function ( $post ) {
	add_meta_box( 'ckwpg-prize-images', __( 'Prize images (CompKit)', 'compkit-game-engine-lite' ), 'compkit_wpg_prize_images_box', 'product', 'normal', 'default' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ( 'post.php' === $hook || 'post-new.php' === $hook ) && 'product' === get_post_type() ) {
		wp_enqueue_media(); // the picker opens WordPress's media library
	}
} );

function compkit_wpg_prize_images_box( $post ) {
	?>
	<?php compkit_enqueue_asset( 'style', 'compkit-prize-images', 'assets/css/admin/prize-images.css', [] ); ?>
	<div class="ckwpg-head">
		<p><?php esc_html_e( 'One picture per prize. The games show it on the wheel, reels and prize cards. Every ticket with the same prize name shares it.', 'compkit-game-engine-lite' ); ?></p>
		<button type="button" class="button ckwpg-refresh"><?php esc_html_e( 'Refresh list', 'compkit-game-engine-lite' ); ?></button>
	</div>
	<div class="ckwpg-rows"><?php echo wp_kses( compkit_wpg_prize_rows_html( $post->ID ), compkit_wpg_prize_rows_allowed_html() ); ?></div>
	<?php
	compkit_enqueue_asset( 'script', 'compkit-prize-images', 'assets/js/admin/prize-images.js', [ 'jquery' ] );
	compkit_asset_data( 'compkit-prize-images', 'compkitPrizeImages', array(
		'nonce'   => wp_create_nonce( 'ckwpg_prize_image' ),
		'post_id' => (int) $post->ID,
		'title'   => __( 'Choose prize image', 'compkit-game-engine-lite' ),
		'button'  => __( 'Use this image', 'compkit-game-engine-lite' ),
	) );
	?>
	<?php
}

/**
 * The only markup the prize rows may contain, for wp_kses() when they are echoed.
 *
 * @return array
 */
function compkit_wpg_prize_rows_allowed_html() {
	return array(
		'div'    => array(
			'class'    => true,
			'style'    => true,
			'data-key' => true,
		),
		'strong' => array(),
		'span'   => array(),
		'button' => array(
			'type'  => true,
			'class' => true,
		),
	);
}

function compkit_wpg_prize_rows_html( $product_id ) {
	$prizes = compkit_wpg_product_prizes( $product_id );
	$images = compkit_wpg_prize_images( $product_id );
	$html   = '';

	if ( ! $prizes ) {
		$html .= '<div class="ckwpg-empty">' . esc_html__( 'No instant prizes yet. Add or import them in "Lottery Instant Prizes", then press Refresh list.', 'compkit-game-engine-lite' ) . '</div>';
	}

	foreach ( $prizes as $key => $prize ) {
		compkit_wpg_group_id( $product_id, $prize['title'] ); // register the group while we are here
		$image_id = isset( $images[ $key ] ) ? (int) $images[ $key ] : 0;
		$url      = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
		$html    .= compkit_wpg_prize_row_html( $key, $prize['title'], sprintf(
			/* translators: %d: number of winning tickets */
			_n( '%d ticket', '%d tickets', $prize['count'], 'compkit-game-engine-lite' ),
			$prize['count']
		), $url, false );
	}

	// Images whose prize name is no longer on the list - flagged, never silently dropped.
	foreach ( $images as $key => $image_id ) {
		if ( isset( $prizes[ $key ] ) ) {
			continue;
		}
		$url   = wp_get_attachment_image_url( (int) $image_id, 'thumbnail' );
		$html .= compkit_wpg_prize_row_html( $key, $key, __( 'No longer in the prize list - renamed or removed?', 'compkit-game-engine-lite' ), $url, true );
	}

	return $html;
}

function compkit_wpg_prize_row_html( $key, $title, $meta, $url, $orphan ) {
	$classes = 'ckwpg-row' . ( $orphan ? ' ckwpg-orphan' : '' ) . ( ! $url && ! $orphan ? ' ckwpg-missing' : '' );
	$thumb   = $url
		? '<div class="ckwpg-thumb" style="background-image:url(' . esc_url( $url ) . ')"></div>'
		: '<div class="ckwpg-thumb">?</div>';
	if ( ! $url && ! $orphan ) {
		$meta .= ' · ' . __( 'no image yet', 'compkit-game-engine-lite' );
	}
	$buttons = $orphan ? '' : '<button type="button" class="button ckwpg-choose">' . esc_html( $url ? __( 'Change image', 'compkit-game-engine-lite' ) : __( 'Choose image', 'compkit-game-engine-lite' ) ) . '</button>';
	if ( $url ) {
		$buttons .= ' <button type="button" class="button-link button-link-delete ckwpg-remove">' . esc_html__( 'Remove', 'compkit-game-engine-lite' ) . '</button>';
	}
	return '<div class="' . esc_attr( $classes ) . '" data-key="' . esc_attr( $key ) . '">' . $thumb
		. '<div class="ckwpg-name"><strong>' . esc_html( $title ) . '</strong><span>' . esc_html( $meta ) . '</span></div>'
		. '<div>' . $buttons . '</div></div>';
}

add_action( 'wp_ajax_ckwpg_prize_image', function () {
	check_ajax_referer( 'ckwpg_prize_image', 'nonce' );
	$product_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( ! $product_id || ! current_user_can( 'edit_post', $product_id ) ) {
		wp_send_json_error( 'forbidden', 403 );
	}

	if ( isset( $_POST['key'] ) ) {
		$key           = compkit_wpg_prize_key( sanitize_text_field( wp_unslash( $_POST['key'] ) ) );
		$attachment_id = isset( $_POST['attachment_id'] ) ? absint( $_POST['attachment_id'] ) : 0;
		$images        = compkit_wpg_prize_images( $product_id );
		if ( $attachment_id && wp_attachment_is_image( $attachment_id ) ) {
			$images[ $key ] = $attachment_id;
		} else {
			unset( $images[ $key ] );
		}
		update_post_meta( $product_id, '_ckwpg_prize_images', $images );
	}

	wp_send_json_success( array( 'html' => compkit_wpg_prize_rows_html( $product_id ) ) );
} );
