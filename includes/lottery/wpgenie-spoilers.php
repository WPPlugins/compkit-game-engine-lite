<?php
/**
 * WPGenie-only: loaded by driver-wpgenie.php once WPGenie is detected.
 *
 * WPGenie announces every instant win the moment an order is paid. Measured on
 * cms/finleydesign, 20 Oct 2026, there are five places:
 *
 *   1. Order page / thank-you page / order emails - Pick Number prints
 *      "Congratulations. You have won X..." on woocommerce_order_item_meta_end
 *      at priority 1, ahead of the games at 20.
 *   2. My Account -> Instant Wins lists every prize.
 *   3. The lottery_instant_win email.
 *   4. WooCommerce's processing email, which renders (1) - the engine already
 *      holds that email until the games are played.
 *   5. The competition page: the "Instant winners" tab and the instant-winner
 *      list in "Lottery History" both name the winner of every ticket.
 *
 * Only competitions in a game category are touched.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Replace a Pick Number public-class callback with a wrapper. The loader adds
 * them as [ $instance, 'method' ], so they are found by class and method name.
 */
function compkit_wpg_wrap_pick_number_callback( $hook, $method, $wrapper ) {
	global $wp_filter;
	if ( empty( $wp_filter[ $hook ] ) ) {
		return;
	}
	foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
		foreach ( $callbacks as $callback ) {
			$fn = $callback['function'];
			if ( ! is_array( $fn ) || $fn[1] !== $method ) {
				continue;
			}
			$class = is_object( $fn[0] ) ? get_class( $fn[0] ) : (string) $fn[0];
			if ( 'Wc_Lottery_Pn_Public' !== $class ) {
				continue;
			}
			remove_action( $hook, $fn, $priority );
			add_action(
				$hook,
				function () use ( $fn, $wrapper ) {
					return call_user_func( $wrapper, $fn, func_get_args() );
				},
				$priority,
				$callback['accepted_args']
			);
		}
	}
}

add_action( 'wp_loaded', function () {

	// 1. The "Congratulations" lines: hold them back until every ticket for that competition is played.
	compkit_wpg_wrap_pick_number_callback( 'woocommerce_order_item_meta_end', 'add_instant_in_order', function ( $original, $args ) {
		list( , $item, $order ) = array_pad( $args, 3, null );
		if ( $item && $order && is_a( $item, 'WC_Order_Item_Product' ) ) {
			$product = $item->get_product();
			if ( compkit_wpg_product_is_game( $product ) && compkit_wpg_order_product_unplayed( $order, $product->get_id() ) ) {
				return;
			}
		}
		call_user_func_array( $original, $args );
	} );

	// 2. My Account -> Instant Wins: list only the wins already revealed.
	compkit_wpg_wrap_pick_number_callback( 'woocommerce_account_wins-instant_endpoint', 'my_account_wins_instant_content', function ( $original, $args ) {
		compkit_wpg_render_instant_wins();
	} );
}, 20 );

/** Our own My Account -> Instant Wins: revealed wins, plus a count of what is still to play. */
function compkit_wpg_render_instant_wins() {
	global $wpdb;
	$user_id = get_current_user_id();
	$rows    = (array) $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}wc_lottery_pn_instantwin WHERE user_id = %d ORDER BY log_id DESC",
			$user_id
		),
		ARRAY_A
	);

	$shown  = array();
	$hidden = 0;
	foreach ( $rows as $row ) {
		$product = wc_get_product( (int) $row['lottery_id'] );
		$order   = wc_get_order( (int) $row['order_id'] );
		if ( $product && $order && compkit_wpg_product_is_game( $product ) ) {
			$ticket = compkit_wpg_ticket_row_for( $row['order_id'], $row['lottery_id'], $row['ticket_number'] );
			if ( ! $ticket || ! compkit_wpg_ticket_revealed( $order, COMPKIT_WPG_TICKET_OFFSET + (int) $ticket['log_id'] ) ) {
				$hidden++;
				continue;
			}
		}
		$shown[] = array( 'row' => $row, 'product' => $product );
	}

	if ( $hidden ) {
		echo '<div class="woocommerce-info">' . esc_html(
			sprintf(
				/* translators: %d: number of unplayed tickets that hold a prize */
				_n( 'You have %d ticket still to play. Open your order to reveal it.', 'You have %d tickets still to play. Open your orders to reveal them.', $hidden, 'compkit-game-engine-lite' ),
				$hidden
			)
		) . '</div>';
	}

	if ( ! $shown ) {
		if ( ! $hidden ) {
			echo '<p>' . esc_html__( 'No instant wins yet.', 'compkit-game-engine-lite' ) . '</p>';
		}
		return;
	}

	echo '<table class="woocommerce-orders-table shop_table shop_table_responsive"><thead><tr>';
	echo '<th>' . esc_html__( 'Competition', 'compkit-game-engine-lite' ) . '</th>';
	echo '<th>' . esc_html__( 'Ticket', 'compkit-game-engine-lite' ) . '</th>';
	echo '<th>' . esc_html__( 'Prize', 'compkit-game-engine-lite' ) . '</th>';
	echo '</tr></thead><tbody>';
	foreach ( $shown as $entry ) {
		$row     = $entry['row'];
		$product = $entry['product'];
		$title   = $product ? $product->get_name() : $row['lottery_title'];
		$link    = $product ? get_permalink( $product->get_id() ) : '';
		echo '<tr><td>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) ) . '</td>';
		echo '<td>' . esc_html( compkit_wpg_display_number( $row['ticket_number'], $product ) ) . '</td>';
		echo '<td>' . esc_html( $row['prize'] ) . '</td></tr>';
	}
	echo '</tbody></table>';
}

/*
 * 3. The lottery_instant_win email. Its object is the user, not the order, so
 * the order ID is caught from the trigger's data first. On game competitions
 * it is dropped outright: the engine sends its own win email as each ticket is
 * revealed, so sending WPGenie's later would only duplicate it.
 */
add_action( 'wc_lottery_instant_prizes_send_email_notification', function ( $data ) {
	$GLOBALS['compkit_wpg_email_order_id']   = is_array( $data ) && isset( $data['order_id'] ) ? (int) $data['order_id'] : 0;
	$GLOBALS['compkit_wpg_email_product_id'] = is_array( $data ) && isset( $data['product_id'] ) ? (int) $data['product_id'] : 0;
}, 1 );

add_filter( 'woocommerce_email_enabled_lottery_instant_win', function ( $enabled ) {
	// The email is sent per competition, so judge THAT competition: only one a
	// game will actually reveal gets its WPGenie email dropped.
	$product_id = isset( $GLOBALS['compkit_wpg_email_product_id'] ) ? (int) $GLOBALS['compkit_wpg_email_product_id'] : 0;
	if ( $product_id && compkit_wpg_product_is_game( wc_get_product( $product_id ) ) ) {
		return false;
	}
	return $enabled;
}, 20 );

/*
 * 5. The competition page. Both winner lists - the "Instant winners" tab and
 * the list inside "Lottery History", plus their AJAX pagination - read
 * wc_lottery_get_instant_winners(), which returns the object-cache entry
 * "wc_lottery_get_instant_winners<product id>" before touching the database
 * (and ignores its order/limit arguments in that key). Priming that entry with
 * only the revealed wins makes an unplayed winning ticket show as "-" with no
 * name, and drops it from the winner count, without copying WPGenie's templates.
 *
 * Skipped on sites with a persistent object cache: there the primed entry
 * would outlive this request and leak into other pages. Prototype limitation.
 *
 * The revealed list is worked out once and kept in a transient (10 minutes),
 * so repeated page views and logged-out pagination requests read one stored
 * row instead of re-scanning the winning tickets and their orders. It is
 * cleared the moment a ticket in that competition is played (below), and a
 * stale copy can only hide a win, never show an unplayed one.
 */
function compkit_wpg_revealed_cache_key( $product_id ) {
	return 'compkit_wpg_revealed_' . (int) $product_id;
}

function compkit_wpg_prime_revealed_winners( $product_id ) {
	$product_id = (int) $product_id;
	if ( ! $product_id || wp_using_ext_object_cache() ) {
		return;
	}

	$revealed = get_transient( compkit_wpg_revealed_cache_key( $product_id ) );
	if ( ! is_array( $revealed ) ) {
		if ( 'publish' !== get_post_status( $product_id ) ) {
			return;
		}
		$product = wc_get_product( $product_id );
		if ( ! compkit_wpg_product_is_game( $product ) ) {
			return;
		}

		global $wpdb;
		$rows = (array) $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wc_lottery_pn_instantwin WHERE lottery_id = %d", $product_id ),
			ARRAY_A
		);

		$revealed = array();
		foreach ( $rows as $row ) {
			$order  = wc_get_order( (int) $row['order_id'] );
			$ticket = $order ? compkit_wpg_ticket_row_for( $row['order_id'], $row['lottery_id'], $row['ticket_number'] ) : null;
			if ( $ticket && compkit_wpg_ticket_revealed( $order, COMPKIT_WPG_TICKET_OFFSET + (int) $ticket['log_id'] ) ) {
				$revealed[] = $row;
			}
		}
		set_transient( compkit_wpg_revealed_cache_key( $product_id ), $revealed, 10 * MINUTE_IN_SECONDS );
	}

	wp_cache_set( 'wc_lottery_get_instant_winners' . $product_id, $revealed, 'wc_lottery' );
}

/* A ticket was played: the next winner list for its competition is worked out fresh. */
add_action( 'compkit_ticket_marked_revealed', function ( $order_id ) {
	foreach ( compkit_wpg_order_rows( (int) $order_id ) as $row ) {
		delete_transient( compkit_wpg_revealed_cache_key( $row['lottery_id'] ) );
	}
}, 20 );

/*
 * template_redirect, not woocommerce_before_single_product: block themes (cms
 * runs one) render the product page without firing the classic hook.
 */
add_action( 'template_redirect', function () {
	if ( function_exists( 'is_product' ) && is_product() ) {
		compkit_wpg_prime_revealed_winners( get_queried_object_id() );
	}
}, 1 );

foreach ( array( 'pagination_instant_winners', 'pagination_history' ) as $compkit_wpg_action ) {
	foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $compkit_wpg_prefix ) {
		add_action( $compkit_wpg_prefix . $compkit_wpg_action, function () {
			// Read-only: it only works out, for WPGenie's own public winners list,
			// which winning tickets have already been revealed (cached per product),
			// so their names show and unrevealed prizes stay hidden. WPGenie's own
			// list request carries no nonce for us to check, and nothing is saved.
			compkit_wpg_prime_revealed_winners( (int) filter_input( INPUT_POST, 'product_id', FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) ) );
		}, 1 );
	}
}
