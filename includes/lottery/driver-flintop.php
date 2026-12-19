<?php
/**
 * Flintop driver — Giveaway for WooCommerce, and CompKit Ticket Machine.
 *
 * A straight pass-through to Flintop's own functions and objects. This is the
 * ONLY place in the engine and the games that calls lty_*, and it must stay
 * behaviour-identical to the direct calls it replaced: every Flintop and
 * Ticket Machine shop runs through here.
 *
 * Ticket Machine Lite (WordPress.org) has the same functions with the cktm_
 * prefix instead of Flintop's lty_ (since TM 1.15.4), so each call takes
 * whichever of the two the running plugin has.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The running plugin's name for one of Flintop's functions, given without its
 * prefix ('get_lottery_ticket'), or '' when neither plugin has it.
 */
function compkit_flintop_fn( $name ) {
	foreach ( array( 'cktm_', 'lty_' ) as $prefix ) {
		if ( function_exists( $prefix . $name ) ) {
			return $prefix . $name;
		}
	}
	return '';
}

function compkit_flintop_ticket( $ticket_id ) {
	$fn = compkit_flintop_fn( 'get_lottery_ticket' );
	return $fn ? $fn( $ticket_id ) : null;
}

function compkit_flintop_win_id( $ticket_id ) {
	$fn = compkit_flintop_fn( 'get_instant_winner_log_id_by_ticket_id' );
	return $fn ? $fn( $ticket_id ) : false;
}

function compkit_flintop_win( $win_id ) {
	$fn = compkit_flintop_fn( 'get_instant_winner_log' );
	return $fn ? $fn( $win_id ) : null;
}

function compkit_flintop_prize_group( $group_id ) {
	$fn = compkit_flintop_fn( 'get_instant_winner_prize_group' );
	return $fn ? $fn( $group_id ) : null;
}

function compkit_flintop_prize_group_ids( $product_id ) {
	$fn = compkit_flintop_fn( 'get_instant_winner_prize_group_ids' );
	return $fn ? (array) $fn( $product_id ) : [];
}

/**
 * Flintop writes the order's ticket IDs to order meta. HPOS stores read
 * through the order object; the post-meta fallback covers orders written
 * before HPOS sync, as compkit_order_meta_get() always has.
 */
function compkit_flintop_order_ticket_ids( WC_Order $order ) {
	$ids = $order->get_meta( 'lty_ticket_ids_in_order', true );
	if ( '' === $ids || null === $ids || [] === $ids ) {
		$ids = get_post_meta( $order->get_id(), 'lty_ticket_ids_in_order', true );
	}
	return is_array( $ids ) ? $ids : ( $ids ? (array) $ids : [] );
}

function compkit_flintop_item_ticket_numbers( $item ) {
	$numbers = $item->get_meta( '_lty_lottery_tickets' );
	return $numbers ? (array) $numbers : [];
}

/**
 * The game gate on Flintop — unchanged from what giveaways-loader.php did
 * inline: the product needs Instant Win Prizes switched on and at least one
 * prize group already saved.
 *
 * LFW renders "Instant Win Prizes" as a checkbox, so its presence in the form
 * means "yes". With no form ($posted null) only the prize groups can be read.
 */
function compkit_flintop_product_problems( $product_id, $posted = null ) {
	$problems = [];

	if ( is_array( $posted ) && ! isset( $posted['lty_instant_winners'] ) ) {
		$problems[] = __( 'Instant Win Prizes is not enabled on this product — tick the checkbox on the <strong>Instant Win Prizes</strong> tab', 'compkit-game-engine-lite' );
	}

	if ( empty( compkit_flintop_prize_group_ids( $product_id ) ) ) {
		$problems[] = __( 'no Instant Win Prize Groups are configured — add at least one group on the <strong>Instant Win Prize Groups</strong> tab and save first', 'compkit-game-engine-lite' );
	}

	return $problems;
}
