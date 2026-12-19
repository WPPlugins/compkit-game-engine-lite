<?php
/**
 * Lottery request guard.
 *
 * Hardens the competition plugin's public admin-ajax requests (Flintop's
 * Lottery for WooCommerce, and CompKit Ticket Machine) before the plugin sees
 * them, in every edition of the engine. Only requests whose action starts
 * lty_ are looked at:
 *
 *   1. "order" can only be ASC or DESC. In these requests it is only ever a
 *      sort direction.
 *   2. On the requests shop pages make (list paging, ticket searches, ticket
 *      tabs, lucky dips), visitors who aren't shop staff are refused when a
 *      value looks like SQL: brackets, quotes, backslashes, comments,
 *      UNION/SELECT. A ticket-log search containing a quote or a bracket
 *      (O'Brien) is refused.
 *   3. The customer and coupon searches are admin tools, refused for anyone
 *      who isn't shop staff.
 *
 * Shop staff are never refused, and buying tickets and checkout don't go
 * through these requests. It runs happily beside the stand-alone
 * compkit-lottery-guard.php mu-plugin, which uses different function names.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', 'compkit_lty_guard', 0 );

/**
 * Runs on every admin-ajax.php request, before the lottery plugin's handlers
 * (admin-ajax fires admin_init first, then wp_ajax_*).
 */
function compkit_lty_guard() {
	if ( ! wp_doing_ajax() ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification -- a guard in front of handlers that verify their own nonces.
	$action = ( isset( $_REQUEST['action'] ) && is_scalar( $_REQUEST['action'] ) ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : '';
	if ( 0 !== strpos( $action, 'lty_' ) ) {
		return;
	}

	// 1. Sort direction: only ASC or DESC reaches the database.
	if ( isset( $_POST['order'] ) ) {
		$_POST['order'] = compkit_lty_guard_direction( sanitize_text_field( wp_unslash( $_POST['order'] ) ) );
	}
	if ( isset( $_GET['order'] ) ) {
		$_GET['order'] = compkit_lty_guard_direction( sanitize_text_field( wp_unslash( $_GET['order'] ) ) );
	}
	if ( isset( $_REQUEST['order'] ) ) {
		$_REQUEST['order'] = compkit_lty_guard_direction( sanitize_text_field( wp_unslash( $_REQUEST['order'] ) ) );
	}

	if ( compkit_lty_guard_is_staff() ) {
		return;
	}

	// 3. Admin-only searches, refused for customers and guests.
	if ( in_array( $action, array( 'lty_json_search_customers', 'lty_json_search_coupons' ), true ) ) {
		compkit_lty_guard_refuse();
	}

	// 2. The requests shop pages make: refuse anything that looks like SQL.
	$public = array(
		'lty_pagination_action',
		'lty_search_ticket_logs',
		'lty_manual_ticket_search_action',
		'lty_ticket_tab_selection',
		'lty_process_lucky_dip',
		'lty_process_regenerate_lucky_dip',
		'lty_regenerate_lucky_dip_add_to_cart',
		'lty_get_instant_winner_prize_group_tickets_html',
	);
	if ( in_array( $action, $public, true ) && compkit_lty_guard_has_sql( array_merge( $_GET, $_POST ) ) ) {
		compkit_lty_guard_refuse();
	}
	// phpcs:enable WordPress.Security.NonceVerification
}

/**
 * Shop staff: anyone who can reach the lottery plugin's admin screens.
 *
 * @return bool
 */
function compkit_lty_guard_is_staff() {
	return current_user_can( 'manage_woocommerce' ) || current_user_can( 'edit_posts' );
}

/**
 * Stops the request with a 403, in the shape the lottery plugin's own
 * scripts read ({success:false, data:{error}}).
 */
function compkit_lty_guard_refuse() {
	wp_send_json_error(
		array(
			'error'   => __( 'That request was blocked.', 'compkit-game-engine-lite' ),
			'message' => __( 'That request was blocked.', 'compkit-game-engine-lite' ),
		),
		403
	);
}

/**
 * ASC or DESC, nothing else.
 *
 * @param mixed $value Incoming value.
 * @return string
 */
function compkit_lty_guard_direction( $value ) {
	return ( is_scalar( $value ) && 'ASC' === strtoupper( trim( (string) $value ) ) ) ? 'ASC' : 'DESC';
}

/**
 * True when any key or value, at any depth, looks like an SQL injection.
 *
 * @param array $values Request values.
 * @param int   $depth  Recursion depth.
 * @return bool
 */
function compkit_lty_guard_has_sql( $values, $depth = 0 ) {
	if ( $depth > 5 ) {
		return true;
	}
	$pattern = '/[()\'"`\\\\]|--|\/\*|\bunion\b.*\bselect\b|\bselect\b.*\bfrom\b|information_schema|load_file|\boutfile\b/is';
	foreach ( (array) $values as $key => $value ) {
		if ( preg_match( $pattern, rawurldecode( (string) $key ) ) ) {
			return true;
		}
		if ( is_array( $value ) ) {
			if ( compkit_lty_guard_has_sql( $value, $depth + 1 ) ) {
				return true;
			}
			continue;
		}
		if ( is_scalar( $value ) && preg_match( $pattern, rawurldecode( (string) $value ) ) ) {
			return true;
		}
	}
	return false;
}
