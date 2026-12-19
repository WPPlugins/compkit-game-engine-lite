<?php
/**
 * The lottery layer — the one way the engine and the games read competitions.
 *
 * CompKit runs on top of a competition plugin it does not own. Two are
 * supported, and they store everything differently:
 *
 *   flintop  Giveaway for WooCommerce by Flintop, and CompKit Ticket Machine
 *            (our GPL fork of it). Tickets, wins and prize groups are posts,
 *            read through Flintop's lty_* functions.
 *   wpgenie  WooCommerce Lottery + Pick Number by WPGenie. Tickets and wins are
 *            rows in Pick Number's own tables; prizes are plain text.
 *
 * Nothing outside this folder calls lty_* any more. Every game asks these
 * compkit_lottery_* functions, which hand back objects with Flintop's method
 * names (get_lottery_ticket_number(), has_status( 'lty_won' ), get_image_url()
 * …) whichever plugin is behind them. On Flintop they ARE Flintop's objects, so
 * nothing changes there; on WPGenie, driver-wpgenie.php builds stand-ins.
 *
 * Only one competition plugin can run on a site: Flintop and WPGenie both
 * declare WC_Product_Lottery, so they cannot be active together.
 *
 * See docs/ai/lottery-adapter.md.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/driver-flintop.php';
require_once __DIR__ . '/driver-wpgenie.php';

/**
 * Which competition plugin this site runs.
 *
 *   'wpgenie'       WooCommerce Lottery + Pick Number — supported
 *   'flintop'       Giveaway for WooCommerce / CompKit Ticket Machine — supported
 *   'wpgenie-no-pn' WooCommerce Lottery without Pick Number — NOT supported:
 *                   no ticket numbers and no instant wins, so nothing to reveal
 *   'none'          nothing CompKit can run on
 *
 * Decided once plugins have loaded and cached for the request. Asked earlier,
 * it answers without caching, because a competition plugin that sorts after
 * this one alphabetically has not been included yet.
 */
function compkit_lottery_driver() {
	static $driver = null;

	if ( null !== $driver ) {
		return $driver;
	}

	if ( defined( 'WC_LOTTERY_PN' ) ) {
		$found = 'wpgenie';
	} elseif ( function_exists( 'lty_get_lottery_ticket' ) || function_exists( 'cktm_get_lottery_ticket' ) ) {
		$found = 'flintop'; // Flintop, Ticket Machine, or Ticket Machine Lite (cktm_ names)
	} elseif ( defined( 'WCL_DB_VERSION' ) ) {
		$found = 'wpgenie-no-pn';
	} else {
		$found = 'none';
	}

	if ( did_action( 'plugins_loaded' ) ) {
		$driver = $found;
	}

	return $found;
}

/** True when a supported competition plugin is running and games can work. */
function compkit_lottery_active() {
	$driver = compkit_lottery_driver();
	return 'wpgenie' === $driver || 'flintop' === $driver;
}

function compkit_lottery_is_wpgenie() {
	return 'wpgenie' === compkit_lottery_driver();
}

/**
 * What the admin header shows: which plugin was found, its version, and
 * whether CompKit can run on it.
 *
 * @return array{name:string,detail:string,ok:bool}
 */
function compkit_lottery_label() {
	$driver = compkit_lottery_driver();

	if ( 'wpgenie' === $driver ) {
		$core = compkit_lottery_plugin_version( 'wc-lottery.php' );
		return [
			'name'   => 'WooCommerce Lottery (WPGenie)',
			'detail' => trim( ( $core ? 'v' . $core . ' ' : '' ) . '+ Pick Number v' . WC_LOTTERY_PN ),
			'ok'     => true,
		];
	}

	if ( 'flintop' === $driver ) {
		$fork = compkit_lottery_plugin_version( 'compkit-ticket-machine.php' );
		// Ticket Machine switches itself off when Flintop's plugin is active too
		// (it only shows a notice then), so being active is not the same as
		// running. Name the plugin that is really doing the work. A running Ticket
		// Machine aliases FP_Lottery to itself, so FP_Lottery alone proves nothing.
		$fork_off = $fork && ( ( function_exists( 'cktm_conflicting_plugin' ) && cktm_conflicting_plugin() )
			|| ( class_exists( 'FP_Lottery', false ) && ! is_a( 'FP_Lottery', 'CompKit_Ticket_Machine', true ) ) );
		if ( $fork && ! $fork_off ) {
			$name = defined( 'CKTM_LITE' ) ? 'CompKit Ticket Machine Lite' : 'CompKit Ticket Machine';
			return [ 'name' => $name, 'detail' => 'v' . $fork, 'ok' => true ];
		}
		$flintop = compkit_lottery_plugin_version( 'lottery-for-woocommerce.php' );
		$detail  = $flintop ? 'v' . $flintop : '';
		if ( $fork_off ) {
			$detail = trim( $detail . ' (Ticket Machine is switched off)' );
		}
		return [
			'name'   => 'Giveaway for WooCommerce (Flintop)',
			'detail' => $detail,
			'ok'     => true,
		];
	}

	if ( 'wpgenie-no-pn' === $driver ) {
		return [
			'name'   => 'WooCommerce Lottery (WPGenie)',
			'detail' => 'Pick Number missing — games cannot run',
			'ok'     => false,
		];
	}

	return [ 'name' => 'No competition plugin found', 'detail' => 'games cannot run', 'ok' => false ];
}

/**
 * Version of an active plugin, matched by its main FILE name ('wc-lottery.php'),
 * or '' when no active plugin has that file. Matched by file rather than full
 * basename because the folder is whatever the zip was called on that site.
 * Admin-only use (the header); get_plugins() reads every plugin header.
 */
function compkit_lottery_plugin_version( $main_file ) {
	static $cache = [];
	if ( array_key_exists( $main_file, $cache ) ) {
		return $cache[ $main_file ];
	}
	$cache[ $main_file ] = '';
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$active = (array) get_option( 'active_plugins', [] );
	if ( is_multisite() ) {
		$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', [] ) ) );
	}
	foreach ( $active as $basename ) {
		if ( basename( $basename ) === $main_file ) {
			$all = get_plugins();
			$cache[ $main_file ] = isset( $all[ $basename ]['Version'] ) ? (string) $all[ $basename ]['Version'] : '';
			break;
		}
	}
	return $cache[ $main_file ];
}

/* ── Tickets, wins, prize groups ─────────────────────────────────────── */

/**
 * A ticket object (Flintop's LTY_Lottery_Ticket, or a stand-in), or null.
 * Callers check ->exists() as they always have.
 */
function compkit_lottery_ticket( $ticket_id ) {
	switch ( compkit_lottery_driver() ) {
		case 'flintop':
			return compkit_flintop_ticket( $ticket_id );
		case 'wpgenie':
			return compkit_wpg_ticket( $ticket_id );
	}
	return null;
}

/** The winner-log ID for a ticket, or false when the ticket did not win. */
function compkit_lottery_win_id( $ticket_id ) {
	switch ( compkit_lottery_driver() ) {
		case 'flintop':
			return compkit_flintop_win_id( $ticket_id );
		case 'wpgenie':
			return compkit_wpg_win_id( $ticket_id );
	}
	return false;
}

/** A winner-log object; ->has_status( 'lty_won' ) is true for a win. */
function compkit_lottery_win( $win_id ) {
	switch ( compkit_lottery_driver() ) {
		case 'flintop':
			return compkit_flintop_win( $win_id );
		case 'wpgenie':
			return compkit_wpg_win( $win_id );
	}
	return null;
}

/** A prize group object: get_title(), get_image_url(), get_image_id(), get_description(). */
function compkit_lottery_prize_group( $group_id ) {
	switch ( compkit_lottery_driver() ) {
		case 'flintop':
			return compkit_flintop_prize_group( $group_id );
		case 'wpgenie':
			return compkit_wpg_prize_group( $group_id );
	}
	return null;
}

/** Every prize group ID on a competition, in display order. */
function compkit_lottery_prize_group_ids( $product_id ) {
	switch ( compkit_lottery_driver() ) {
		case 'flintop':
			return compkit_flintop_prize_group_ids( $product_id );
		case 'wpgenie':
			return compkit_wpg_prize_group_ids( $product_id );
	}
	return [];
}

/**
 * Ticket IDs in an order, across every competition in it.
 *
 * On WPGenie, tickets on a competition that fails the game gate are left out —
 * which is how a product that cannot run a game shows no game anywhere.
 *
 * @param WC_Order|int $order
 * @return int[]
 */
function compkit_lottery_order_ticket_ids( $order ) {
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
	if ( ! $order ) {
		return [];
	}
	switch ( compkit_lottery_driver() ) {
		case 'flintop':
			return compkit_flintop_order_ticket_ids( $order );
		case 'wpgenie':
			return compkit_wpg_order_ticket_ids( $order );
	}
	return [];
}

/**
 * The ticket NUMBERS bought on one order line, as the customer sees them.
 *
 * @param WC_Order_Item_Product $item
 * @return string[]
 */
function compkit_lottery_item_ticket_numbers( $item ) {
	if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
		return [];
	}
	switch ( compkit_lottery_driver() ) {
		case 'flintop':
			return compkit_flintop_item_ticket_numbers( $item );
		case 'wpgenie':
			return compkit_wpg_item_ticket_numbers( $item );
	}
	return [];
}

/* ── The game gate ───────────────────────────────────────────────────── */

/**
 * Why this competition cannot have a game, as readable sentences — or an
 * empty array when it can.
 *
 * $posted is the product form being saved ($_POST) when called from the save
 * gate, so the answer reflects what is being saved rather than what was saved
 * last time. Null means read the stored settings.
 *
 * @return string[]
 */
function compkit_lottery_product_problems( $product_id, $posted = null ) {
	switch ( compkit_lottery_driver() ) {
		case 'flintop':
			return compkit_flintop_product_problems( $product_id, $posted );
		case 'wpgenie':
			return compkit_wpg_product_problems( $product_id, $posted );
		case 'wpgenie-no-pn':
			return [ __( 'WooCommerce Lottery Pick Number is not active — CompKit games need its ticket numbers and instant wins', 'compkit-game-engine-lite' ) ];
	}
	return [ __( 'no supported competition plugin is active', 'compkit-game-engine-lite' ) ];
}

/**
 * Will a game actually run on this competition's orders?
 *
 * On WPGenie, a competition that fails the gate hands no tickets to the games,
 * so no game renders — and anything that hides content because "the game will
 * show it instead" (the ticket-number lines on the order page) must not hide
 * it then. On Flintop this was never gated at render time, so it stays true.
 */
function compkit_lottery_product_can_play( $product_id ) {
	return compkit_lottery_is_wpgenie() ? compkit_wpg_product_ok( $product_id ) : true;
}

/**
 * What the product editor's category lock needs to re-check live, without a
 * save: which fields to watch, and the message shown while locked.
 *
 * @return array{driver:string,ready_on_load:bool,message:string}
 */
function compkit_lottery_editor_gate( $product_id ) {
	$driver = compkit_lottery_driver();

	if ( 'wpgenie' === $driver ) {
		return [
			'driver'        => 'wpgenie',
			'ready_on_load' => empty( compkit_wpg_product_problems( $product_id ) ),
			'has_prizes'    => ! empty( compkit_wpg_product_prizes( $product_id ) ),
			'message'       => __( '🔒 To add a game, first turn on <strong>Use ticket numbers</strong> and <strong>Instant win</strong>, add at least one <strong>instant prize</strong>, and turn letter ticket numbers off. The games then appear here.', 'compkit-game-engine-lite' ),
		];
	}

	return [
		'driver'        => $driver,
		'ready_on_load' => ! empty( compkit_lottery_prize_group_ids( $product_id ) ),
		'has_prizes'    => false,
		'message'       => __( '🔒 To add a game, first turn on <strong>Instant Win Prizes</strong> and add a <strong>Prize Group</strong>. The games then appear here.', 'compkit-game-engine-lite' ),
	];
}

/*
 * The preview bridge (CompKit WPGenie Bridge, used to prove WPGenie support on
 * the cms test site in Oct 2026) did all of this by pretending to be Flintop.
 * The engine now does it natively and detects WPGenie before Flintop, so the
 * bridge is ignored — but it should not be left running.
 */
add_action( 'admin_notices', function () {
	if ( defined( 'CKWPG_VERSION' ) && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-warning"><p><strong>CompKit WPGenie Bridge</strong> is no longer needed: WooCommerce Lottery support is now built into the game engine. Deactivate and delete the bridge plugin.</p></div>';
	}
} );
