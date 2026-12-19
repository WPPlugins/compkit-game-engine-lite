<?php
/**
 * WPGenie driver — WooCommerce Lottery + WooCommerce Lottery Pick Number.
 *
 * WPGenie keeps no ticket objects. Pick Number writes:
 *   wc_lottery_pn_log            one row per ticket (log_id, order_id, ticket_number, lottery_id)
 *   wc_lottery_pn_instantwin     one row per win (log_id, order_id, user_id, ticket_number, lottery_id, prize)
 *   wc_lottery_pn_instant_prizes the prize list (ticket_number, lottery_id, prize — plain text)
 *
 * This driver turns those rows into objects with Flintop's method names so the
 * games read them unchanged. A "prize group" is a distinct prize NAME on a
 * competition, and its picture comes from includes/lottery/prize-images.php,
 * because WPGenie prizes have none.
 *
 * IDs handed out are offset so they can never collide with a real post ID —
 * the engine calls get_post_meta()/update_post_meta() on ticket IDs, which on
 * Flintop ARE posts. All three stay under the 32-bit limit. They match the
 * preview bridge that proved this on cms, so reveals recorded there still count.
 *
 * Measured against WooCommerce Lottery 2.2.11 + Pick Number 2.5.3 (Oct 2026).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'COMPKIT_WPG_TICKET_OFFSET', 1000000000 );
define( 'COMPKIT_WPG_WIN_OFFSET', 1500000000 );
define( 'COMPKIT_WPG_GROUP_OFFSET', 1800000000 );

/* ── Reading WPGenie's tables ────────────────────────────────────────── */

/** Every ticket row in an order, cached for the request. */
function compkit_wpg_order_rows( $order_id ) {
	static $cache = [];
	$order_id = (int) $order_id;
	if ( ! isset( $cache[ $order_id ] ) ) {
		global $wpdb;
		$cache[ $order_id ] = $order_id ? (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT log_id, order_id, ticket_number, lottery_id FROM {$wpdb->prefix}wc_lottery_pn_log WHERE order_id = %d ORDER BY log_id ASC",
				$order_id
			),
			ARRAY_A
		) : [];
	}
	return $cache[ $order_id ];
}

function compkit_wpg_ticket_row( $log_id ) {
	static $cache = [];
	$log_id = (int) $log_id;
	if ( ! array_key_exists( $log_id, $cache ) ) {
		global $wpdb;
		$cache[ $log_id ] = $log_id ? $wpdb->get_row(
			$wpdb->prepare(
				"SELECT log_id, order_id, ticket_number, lottery_id FROM {$wpdb->prefix}wc_lottery_pn_log WHERE log_id = %d LIMIT 1",
				$log_id
			),
			ARRAY_A
		) : null;
	}
	return $cache[ $log_id ];
}

function compkit_wpg_ticket_row_for( $order_id, $lottery_id, $ticket_number ) {
	foreach ( compkit_wpg_order_rows( $order_id ) as $row ) {
		if ( (int) $row['lottery_id'] === (int) $lottery_id && (string) $row['ticket_number'] === (string) $ticket_number ) {
			return $row;
		}
	}
	return null;
}

function compkit_wpg_win_row_for( $order_id, $lottery_id, $ticket_number ) {
	global $wpdb;
	return $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}wc_lottery_pn_instantwin WHERE order_id = %d AND lottery_id = %d AND ticket_number = %d LIMIT 1",
			(int) $order_id,
			(int) $lottery_id,
			(int) $ticket_number
		),
		ARRAY_A
	);
}

function compkit_wpg_win_row( $log_id ) {
	global $wpdb;
	return $log_id ? $wpdb->get_row(
		$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wc_lottery_pn_instantwin WHERE log_id = %d LIMIT 1", (int) $log_id ),
		ARRAY_A
	) : null;
}

/** What the customer sees: WPGenie turns numbers into letters when that option is on. */
function compkit_wpg_display_number( $ticket_number, $product ) {
	return $product ? (string) apply_filters( 'ticket_number_display_html', $ticket_number, $product ) : (string) $ticket_number;
}

/* ── Prize groups = distinct prize names ─────────────────────────────── */

/** Case and spacing never split one prize into two. */
function compkit_wpg_prize_key( $title ) {
	$title = preg_replace( '/\s+/u', ' ', trim( (string) $title ) );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $title ) : strtolower( $title );
}

/**
 * Distinct prizes on a competition, in list order.
 *
 * @return array<string,array{title:string,count:int}>
 */
function compkit_wpg_product_prizes( $product_id ) {
	static $cache = [];
	$product_id = (int) $product_id;
	if ( isset( $cache[ $product_id ] ) ) {
		return $cache[ $product_id ];
	}
	global $wpdb;
	$rows = (array) $wpdb->get_results(
		$wpdb->prepare(
			"SELECT prize, COUNT(*) AS n, MIN(ID) AS first_id FROM {$wpdb->prefix}wc_lottery_pn_instant_prizes WHERE lottery_id = %d GROUP BY prize ORDER BY first_id ASC",
			$product_id
		),
		ARRAY_A
	);
	$out = [];
	foreach ( $rows as $row ) {
		$key = compkit_wpg_prize_key( $row['prize'] );
		if ( '' === $key ) {
			continue;
		}
		if ( isset( $out[ $key ] ) ) {
			$out[ $key ]['count'] += (int) $row['n'];
		} else {
			$out[ $key ] = [ 'title' => trim( (string) $row['prize'] ), 'count' => (int) $row['n'] ];
		}
	}
	return $cache[ $product_id ] = $out;
}

/** A stable integer ID for (competition, prize name). */
function compkit_wpg_group_id( $product_id, $title ) {
	$product_id = (int) $product_id;
	$key        = compkit_wpg_prize_key( $title );
	$map        = get_post_meta( $product_id, '_ckwpg_group_ids', true );
	$map        = is_array( $map ) ? $map : [];
	if ( isset( $map[ $key ] ) ) {
		return (int) $map[ $key ];
	}
	$next = (int) get_option( 'ckwpg_group_next', COMPKIT_WPG_GROUP_OFFSET ) + 1;
	update_option( 'ckwpg_group_next', $next, false );

	$map[ $key ] = $next;
	update_post_meta( $product_id, '_ckwpg_group_ids', $map );

	$registry          = (array) get_option( 'ckwpg_group_registry', [] );
	$registry[ $next ] = [ 'product_id' => $product_id, 'title' => trim( (string) $title ) ];
	update_option( 'ckwpg_group_registry', $registry, false );

	return $next;
}

function compkit_wpg_group_info( $group_id ) {
	$registry = (array) get_option( 'ckwpg_group_registry', [] );
	return isset( $registry[ (int) $group_id ] ) ? $registry[ (int) $group_id ] : null;
}

function compkit_wpg_prize_images( $product_id ) {
	$images = get_post_meta( (int) $product_id, '_ckwpg_prize_images', true );
	return is_array( $images ) ? $images : [];
}

function compkit_wpg_prize_image_id( $product_id, $title ) {
	$images = compkit_wpg_prize_images( $product_id );
	$key    = compkit_wpg_prize_key( $title );
	return isset( $images[ $key ] ) ? (int) $images[ $key ] : 0;
}

function compkit_wpg_prize_image_url( $product_id, $title ) {
	$id  = compkit_wpg_prize_image_id( $product_id, $title );
	$url = $id ? wp_get_attachment_image_url( $id, 'large' ) : '';
	return $url ? $url : '';
}

/* ── Stand-in objects with Flintop's method names ────────────────────── */

/**
 * Methods the games guard with method_exists() simply aren't defined; anything
 * else unknown returns null rather than fataling a customer's order page.
 */
abstract class CompKit_WPG_Object {
	public function __call( $name, $args ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'CompKit WPGenie: unhandled ' . static::class . '::' . $name . '()' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		}
		return null;
	}
}

/** One ticket = one wc_lottery_pn_log row. */
class CompKit_WPG_Ticket extends CompKit_WPG_Object {

	protected $row;

	public function __construct( $id ) {
		$id        = (int) $id;
		$this->row = $id > COMPKIT_WPG_TICKET_OFFSET ? compkit_wpg_ticket_row( $id - COMPKIT_WPG_TICKET_OFFSET ) : null;
	}

	public function exists()            { return ! empty( $this->row ); }
	public function get_id()            { return $this->row ? COMPKIT_WPG_TICKET_OFFSET + (int) $this->row['log_id'] : 0; }
	public function get_product_id()    { return $this->row ? (int) $this->row['lottery_id'] : 0; }
	public function get_lottery_id()    { return $this->get_product_id(); }
	public function get_product()       { return $this->row ? wc_get_product( $this->get_product_id() ) : null; }
	public function get_order_id()      { return $this->row ? (int) $this->row['order_id'] : 0; }
	public function get_order()         { return $this->row ? wc_get_order( $this->get_order_id() ) : null; }
	public function get_ticket_number() { return $this->row ? (string) $this->row['ticket_number'] : ''; }
	public function get_status()        { return 'lty_ticket_buyer'; }
	public function has_status( $s )    { return in_array( $this->get_status(), (array) $s, true ); }

	public function get_user_id() {
		$order = $this->get_order();
		return $order ? (int) $order->get_user_id() : 0;
	}

	public function get_user_email() {
		$order = $this->get_order();
		return $order ? $order->get_billing_email() : '';
	}

	public function get_user_name() {
		$order = $this->get_order();
		return $order ? trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) : '';
	}

	/** The number as printed for the customer — letters when the competition uses them. */
	public function get_lottery_ticket_number() {
		return $this->row ? compkit_wpg_display_number( $this->row['ticket_number'], $this->get_product() ) : '';
	}
}

/** One win = one wc_lottery_pn_instantwin row. Every row is a win. */
class CompKit_WPG_Win extends CompKit_WPG_Object {

	protected $row;

	public function __construct( $id ) {
		$id        = (int) $id;
		$this->row = $id > COMPKIT_WPG_WIN_OFFSET ? compkit_wpg_win_row( $id - COMPKIT_WPG_WIN_OFFSET ) : null;
	}

	public function exists()                 { return ! empty( $this->row ); }
	public function get_id()                 { return $this->row ? COMPKIT_WPG_WIN_OFFSET + (int) $this->row['log_id'] : 0; }
	public function get_status()             { return $this->row ? 'lty_won' : ''; }
	public function has_status( $s )         { return $this->row && in_array( 'lty_won', (array) $s, true ); }
	public function get_product_id()         { return $this->row ? (int) $this->row['lottery_id'] : 0; }
	public function get_lottery_id()         { return $this->get_product_id(); }
	public function get_order_id()           { return $this->row ? (int) $this->row['order_id'] : 0; }
	public function get_user_id()            { return $this->row ? (int) $this->row['user_id'] : 0; }
	public function get_prize_title()        { return $this->row ? trim( (string) $this->row['prize'] ) : ''; }
	public function get_prize_group_title()  { return $this->get_prize_title(); }
	public function get_prize_message()      { return $this->get_prize_title(); }
	public function get_prize_group()        { return new CompKit_WPG_Group( $this->get_prize_group_id() ); }
	public function get_prize_type()         { return 'physical'; } // WPGenie prizes are text: no coupon, no gift product
	public function get_gift_product_id()    { return 0; }
	public function get_coupon_code()        { return ''; }

	public function get_ticket_id() {
		if ( ! $this->row ) {
			return 0;
		}
		$ticket = compkit_wpg_ticket_row_for( $this->row['order_id'], $this->row['lottery_id'], $this->row['ticket_number'] );
		return $ticket ? COMPKIT_WPG_TICKET_OFFSET + (int) $ticket['log_id'] : 0;
	}

	public function get_lottery_ticket_number() {
		return $this->row ? compkit_wpg_display_number( $this->row['ticket_number'], wc_get_product( $this->get_product_id() ) ) : '';
	}

	public function get_prize_group_id() {
		return $this->row ? compkit_wpg_group_id( $this->get_product_id(), $this->get_prize_title() ) : 0;
	}

	public function get_image_id() {
		return $this->row ? compkit_wpg_prize_image_id( $this->get_product_id(), $this->get_prize_title() ) : 0;
	}

	public function get_image_url() {
		return $this->row ? compkit_wpg_prize_image_url( $this->get_product_id(), $this->get_prize_title() ) : '';
	}
}

/** One distinct prize name on a competition. */
class CompKit_WPG_Group extends CompKit_WPG_Object {

	protected $id;
	protected $info;

	public function __construct( $id ) {
		$this->id   = (int) $id;
		$this->info = compkit_wpg_group_info( $this->id );
	}

	public function exists()          { return ! empty( $this->info ); }
	public function get_id()          { return $this->info ? $this->id : 0; }
	public function get_product_id()  { return $this->info ? (int) $this->info['product_id'] : 0; }
	public function get_title()       { return $this->info ? (string) $this->info['title'] : ''; }
	public function get_name()        { return $this->get_title(); }
	public function get_description() { return ''; }

	public function get_image_id() {
		return $this->info ? compkit_wpg_prize_image_id( $this->info['product_id'], $this->info['title'] ) : 0;
	}

	public function get_image_url() {
		return $this->info ? compkit_wpg_prize_image_url( $this->info['product_id'], $this->info['title'] ) : '';
	}
}

/* ── The driver API (called from lottery.php) ────────────────────────── */

function compkit_wpg_ticket( $ticket_id ) {
	return new CompKit_WPG_Ticket( $ticket_id );
}

function compkit_wpg_win_id( $ticket_id ) {
	$ticket = new CompKit_WPG_Ticket( $ticket_id );
	if ( ! $ticket->exists() ) {
		return false;
	}
	$win = compkit_wpg_win_row_for( $ticket->get_order_id(), $ticket->get_product_id(), $ticket->get_ticket_number() );
	return $win ? COMPKIT_WPG_WIN_OFFSET + (int) $win['log_id'] : false;
}

function compkit_wpg_win( $win_id ) {
	return new CompKit_WPG_Win( $win_id );
}

function compkit_wpg_prize_group( $group_id ) {
	return new CompKit_WPG_Group( $group_id );
}

function compkit_wpg_prize_group_ids( $product_id ) {
	$ids = [];
	foreach ( compkit_wpg_product_prizes( $product_id ) as $prize ) {
		$ids[] = compkit_wpg_group_id( $product_id, $prize['title'] );
	}
	return $ids;
}

/** Ticket IDs in an order, leaving out any competition that fails the game gate. */
function compkit_wpg_order_ticket_ids( WC_Order $order ) {
	$ids = [];
	foreach ( compkit_wpg_order_rows( $order->get_id() ) as $row ) {
		if ( compkit_wpg_product_ok( (int) $row['lottery_id'] ) ) {
			$ids[] = COMPKIT_WPG_TICKET_OFFSET + (int) $row['log_id'];
		}
	}
	return $ids;
}

function compkit_wpg_item_ticket_numbers( $item ) {
	$product = $item->get_product();
	$numbers = [];
	foreach ( compkit_wpg_order_rows( $item->get_order_id() ) as $row ) {
		if ( (int) $row['lottery_id'] === (int) $item->get_product_id() ) {
			$numbers[] = compkit_wpg_display_number( $row['ticket_number'], $product );
		}
	}
	return $numbers;
}

/* ── The game gate ───────────────────────────────────────────────────── */

/**
 * A WPGenie competition can only run a game when all four hold:
 *
 *   1. Use ticket numbers  (_lottery_use_pick_numbers) — no numbers, no tickets
 *   2. Instant win         (_lottery_instant_win)      — nothing to reveal without it
 *   3. at least one instant prize in its prize list
 *   4. letter ticket numbers OFF (_lottery_pick_number_alphabet) — with letters
 *      on, WPGenie compares the letter form against a numeric prize column and
 *      no instant win ever fires (proven on cms, competition #4045)
 *
 * Kris, 20 Oct 2026: "the games should not be able to be activated UNLESS
 * there is a instant win ticket number/enabled".
 *
 * WPGenie's checkboxes post their name when ticked, so presence in the form
 * means "yes" — the same as Flintop's.
 *
 * @return string[]
 */
function compkit_wpg_product_problems( $product_id, $posted = null ) {
	if ( is_array( $posted ) ) {
		$numbers = isset( $posted['_lottery_use_pick_numbers'] );
		$instant = isset( $posted['_lottery_instant_win'] );
		$letters = isset( $posted['_lottery_pick_number_alphabet'] );
	} else {
		$numbers = 'yes' === get_post_meta( $product_id, '_lottery_use_pick_numbers', true );
		$instant = 'yes' === get_post_meta( $product_id, '_lottery_instant_win', true );
		$letters = 'yes' === get_post_meta( $product_id, '_lottery_pick_number_alphabet', true );
	}

	$problems = [];
	if ( ! $numbers ) {
		$problems[] = __( '<strong>Use ticket numbers</strong> is not on — tick it on the Lottery tab', 'compkit-game-engine-lite' );
	}
	if ( ! $instant ) {
		$problems[] = __( '<strong>Instant win</strong> is not on — tick it on the Lottery tab', 'compkit-game-engine-lite' );
	}
	if ( empty( compkit_wpg_product_prizes( $product_id ) ) ) {
		$problems[] = __( 'there are no <strong>instant prizes</strong> — add or import at least one in Lottery Instant Prizes', 'compkit-game-engine-lite' );
	}
	if ( $letters ) {
		$problems[] = __( '<strong>letter ticket numbers</strong> are on — WooCommerce Lottery cannot match instant wins against letters, so no prize would ever be won; turn the alphabet option off', 'compkit-game-engine-lite' );
	}
	return $problems;
}

/** The stored settings pass the gate. Cached for the request. */
function compkit_wpg_product_ok( $product_id ) {
	static $cache = [];
	$product_id = (int) $product_id;
	if ( ! isset( $cache[ $product_id ] ) ) {
		$cache[ $product_id ] = empty( compkit_wpg_product_problems( $product_id ) );
	}
	return $cache[ $product_id ];
}

/* ── Reveal state — the engine's own order meta ──────────────────────── */

function compkit_wpg_ticket_revealed( WC_Order $order, $ticket_id ) {
	return (bool) $order->get_meta( '_playkit_revealed_ticket_' . (int) $ticket_id );
}

/**
 * A competition a game will actually run on: in a game category AND passing the
 * gate. Only these have WPGenie's win announcements held back — on anything
 * else no game reveals the win, so WPGenie must be left to announce it.
 */
function compkit_wpg_product_is_game( $product ) {
	return $product
		&& function_exists( 'compkit_product_is_game_category' ) && compkit_product_is_game_category( $product )
		&& compkit_wpg_product_ok( $product->get_id() );
}

/** True while any ticket for this competition in this order is still unplayed. */
function compkit_wpg_order_product_unplayed( WC_Order $order, $product_id ) {
	foreach ( compkit_wpg_order_rows( $order->get_id() ) as $row ) {
		if ( (int) $row['lottery_id'] !== (int) $product_id ) {
			continue;
		}
		if ( ! compkit_wpg_ticket_revealed( $order, COMPKIT_WPG_TICKET_OFFSET + (int) $row['log_id'] ) ) {
			return true;
		}
	}
	return false;
}

/* ── Boot: hooks that only exist on a WPGenie site ───────────────────── */

add_action( 'plugins_loaded', function () {
	if ( ! function_exists( 'compkit_lottery_is_wpgenie' ) || ! compkit_lottery_is_wpgenie() ) {
		return;
	}
	require_once __DIR__ . '/wpgenie-spoilers.php';
	require_once __DIR__ . '/prize-images.php';

	/*
	 * Flintop gathers add-on product tabs through its own lty_product_lottery_tab
	 * filter and merges them in; every game registers its settings tab there.
	 * WPGenie has no such filter, so the merge happens here. The entries are
	 * already in WooCommerce's tab format. Priority 50 keeps it ahead of
	 * giveaways-loader.php's priority-99 filter, which hides the tabs of games
	 * the product is not in.
	 */
	add_filter( 'woocommerce_product_data_tabs', function ( $tabs ) {
		$extra = apply_filters( 'lty_product_lottery_tab', [] );
		return is_array( $extra ) ? array_merge( $tabs, $extra ) : $tabs;
	}, 50 );
}, 20 );
