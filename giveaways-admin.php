<?php
/**
 * CompKit Lite - the WordPress.org edition's dashboard.
 *
 * Replaces the full engine's giveaways-admin.php in the Lite build (see
 * licencing/lib/corebuild.php, 'compkit-lite'). The full page is a marketplace:
 * licence keys, checkout, and a one-click installer that fetches the games from
 * the CompKit server. WordPress.org does not allow a hosted plugin to do any of
 * that, so this page does none of it. It shows what is included free, what the
 * premium games are, and links to the CompKit website - nothing here contacts a
 * server or installs code.
 *
 * Customers who buy the games install CompKit Premium from the website. Premium
 * then offers a one-click switch from this edition to the full engine.
 *
 * Self-contained on purpose: nothing else in the plugin calls into this file,
 * and it calls nothing that only exists in the full engine.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const COMPKIT_LITE_SITE = 'https://compkit.kriscreates.co.uk/';

// The free online game builder: any premium game, played with the visitor's own
// logo, words and colours. A plain link out - nothing is sent from this site.
const COMPKIT_LITE_BUILDER = 'https://demos.kriscreates.co.uk/compkit/design-your-game/';

/* ===============================
   MENU
================================ */
add_action( 'admin_menu', function () {
	add_menu_page(
		__( 'CompKit Game Engine Lite', 'compkit-game-engine-lite' ),
		__( 'CompKit Lite', 'compkit-game-engine-lite' ),
		'manage_options',
		'giveaways-addons', // the free modules hang their submenus from this slug
		'compkit_lite_dashboard',
		'dashicons-games',
		56
	);
}, 10 );

/**
 * The premium games, for the showcase only - name, colour, icon, one line, and
 * where to read about it on the website.
 */
function compkit_lite_catalogue(): array {
	$icon = function ( $file ) {
		return plugins_url( 'icons/' . $file, COMPKIT_ENGINE_PATH . 'giveaways-add-ons.php' );
	};
	$page = COMPKIT_LITE_SITE . 'premium-modules.html';
	return [
		'spin'        => [ 'Spin the Wheel', '#0091ff', $icon( 'spin.svg' ), 'Customers spin a wheel to uncover their prize.', $page . '#spin-wheel' ],
		'slots'       => [ 'Slot Machine', '#b700ff', $icon( 'slots.svg' ), 'A slot machine that lands on the prize.', $page . '#slot-machine' ],
		'scratchcard' => [ 'Scratch Card', '#ff8800', $icon( 'scratchcard.svg' ), 'A virtual scratch card rubbed away to reveal the prize.', $page . '#scratch-card' ],
		'football'    => [ 'Football Penalty', '#331cc6', $icon( 'football.svg' ), 'A penalty shootout that decides the prize.', $page . '#football' ],
		'racecar'     => [ 'Race Car', '#ff3d00', $icon( 'racecar.svg' ), 'A race against opponents - win or lose reveals the prize.', $page . '#race-car' ],
		'grabclaw'    => [ 'Grab Claw', '#c000c4', $icon( 'grabclaw.svg' ), 'A claw machine the customer steers to grab their prize.', $page . '#claw' ],
		'balloon_pop' => [ 'Balloon Pop', '#6c5ce7', $icon( 'balloon-pop.svg' ), 'Pop balloons, bubbles or gifts to reveal the prize.', $page . '#balloon-pop' ],
		'darts'       => [ 'Darts', '#e17055', $icon( 'darts.svg' ), 'A dart thrown at a board decides the prize.', $page . '#darts' ],
		'boxing'      => [ 'Boxing', '#e11d48', $icon( 'boxing.svg' ), 'A typing fight - every key is a punch, the ticket picks the winner.', $page . '#boxing', '2026-10-02' ],
	];
}

/**
 * Ready-made looks for each premium game, shown in turn on its card so people
 * can see how far a game can be restyled. Every picture is bundled with Lite
 * (assets/games/<key>-<look>.webp); nothing is loaded from a server.
 */
function compkit_lite_looks(): array {
	return [
		'spin'        => [ 'compkit' => 'CompKit', 'win-or-void' => 'Win or Void', 'sunset-surprise' => 'Sunset Surprise' ],
		'slots'       => [ 'compkit' => 'CompKit', 'pharaohs-fortune' => "Pharaoh's Fortune" ],
		'scratchcard' => [ 'compkit' => 'CompKit', 'black-gold' => 'Black & Gold' ],
		'football'    => [ 'compkit' => 'CompKit', 'indoor-shootout' => 'Indoor Shootout', 'ocean-cup' => 'Ocean Cup' ],
		'racecar'     => [ 'compkit' => 'CompKit', 'rival-rush' => 'Rival Rush' ],
		'grabclaw'    => [ 'compkit' => 'CompKit', 'galaxy-grab' => 'Galaxy Grab', 'candy-catcher' => 'Candy Catcher' ],
		'balloon_pop' => [ 'compkit' => 'CompKit', 'pop-busters' => 'Pop Busters' ],
		'darts'       => [ 'compkit' => 'CompKit', 'treasure-target' => 'Treasure Target' ],
		'boxing'      => [ 'compkit' => 'CompKit', 'stock' => 'Standard' ],
	];
}

/** A screenshot bundled with Lite: a game's look, or its first look when none is named. */
function compkit_lite_game_shot( string $key, string $look = '' ): string {
	$looks = compkit_lite_looks();
	if ( '' === $look && isset( $looks[ $key ] ) ) {
		$look = (string) array_key_first( $looks[ $key ] );
	}
	$file = '' === $look ? $key : $key . '-' . $look;
	return plugins_url( 'assets/games/' . $file . '.webp', COMPKIT_ENGINE_PATH . 'giveaways-add-ons.php' );
}

/** Last two releases from this plugin's own readme changelog, three lines each. */
function compkit_lite_news(): array {
	$file = COMPKIT_ENGINE_PATH . 'readme.txt';
	if ( ! is_readable( $file ) ) {
		return [];
	}
	$text = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local readme
	$at   = strpos( $text, '== Changelog ==' );
	if ( false === $at ) {
		return [];
	}
	$out = [];
	if ( preg_match_all( '/^= *([0-9][0-9.]*) *=\s*$(.*?)(?=^= *[0-9]|\z)/ms', substr( $text, $at ), $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $rel ) {
			if ( ! preg_match_all( '/^\* +(.+)$/m', $rel[2], $b ) ) {
				continue;
			}
			$items = [];
			foreach ( array_slice( $b[1], 0, 3 ) as $line ) {
				$line = trim( wp_strip_all_tags( $line ) );
				$rest = preg_split( '/(?<=[.!?])\s/', $line )[0];
				if ( mb_strlen( $rest ) > 110 ) {
					$rest = mb_substr( $rest, 0, 108 );
					$sp   = mb_strrpos( $rest, ' ' );
					$rest = rtrim( $sp ? mb_substr( $rest, 0, $sp ) : $rest, ' ,;-' ) . '…';
				}
				$items[] = $rest;
			}
			$out[] = [ 'version' => $rel[1], 'items' => $items ];
			if ( count( $out ) >= 2 ) {
				break;
			}
		}
	}
	return $out;
}

/* ===============================
   PAGE
================================ */
function compkit_lite_dashboard() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$games   = compkit_lite_catalogue();
	$news    = compkit_lite_news();
	$utm     = '?utm_source=compkit-lite&utm_medium=plugin&utm_campaign=dashboard';
	// Tracking goes before any #anchor, or the browser treats it as part of the anchor.
	$tag     = static function ( $url ) use ( $utm ) {
		$at = strpos( $url, '#' );
		return false === $at ? $url . $utm : substr( $url, 0, $at ) . $utm . substr( $url, $at );
	};
	$has_woo = class_exists( 'WooCommerce' );
	$driver  = function_exists( 'compkit_lottery_driver' ) ? compkit_lottery_driver() : ( function_exists( 'lty_get_lottery_ticket' ) ? 'flintop' : 'none' );
	$has_lty = in_array( $driver, array( 'flintop', 'wpgenie' ), true );

	// The spotlight, like the full engine's: the newest game while it is new
	// (60 days), otherwise a different game each day, shown with its screenshot.
	$spot = '';
	foreach ( $games as $key => $g ) {
		if ( ! empty( $g[5] ) && strtotime( $g[5] ) > time() - 60 * DAY_IN_SECONDS ) {
			$spot = $key;
		}
	}
	$spot_new = '' !== $spot;
	if ( ! $spot_new ) {
		$keys = array_keys( $games );
		$spot = $keys[ (int) gmdate( 'z' ) % count( $keys ) ];
	}
	$lottery = function_exists( 'compkit_lottery_label' ) ? compkit_lottery_label() : null;
	// The feature banner shows CompKit Ticket Machine Lite (free, from WordPress.org),
	// unless the site already runs on Ticket Machine; it also points to the full,
	// paid Ticket Machine for shops that sell tickets.
	$tm_install = admin_url( 'plugin-install.php?s=compkit-ticket-machine-lite&tab=search&type=term' );
	$feature_tm = ! $lottery || false === stripos( (string) $lottery['name'], 'Ticket Machine' );
	?>
	<div class="wrap ckl">
		<?php if ( ! $has_woo || ! $has_lty ) : ?>
		<div class="ckl-req">
			<strong><?php esc_html_e( 'One more step before your first reveal', 'compkit-game-engine-lite' ); ?></strong>
			<?php if ( ! $has_woo ) : ?>
				<p><?php esc_html_e( 'CompKit Game Engine Lite runs on WooCommerce.', 'compkit-game-engine-lite' ); ?> <a href="<?php echo esc_url( admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' ) ); ?>"><?php esc_html_e( 'Install WooCommerce', 'compkit-game-engine-lite' ); ?></a></p>
			<?php endif; ?>
			<?php if ( 'wpgenie-no-pn' === $driver ) : ?>
				<p><?php esc_html_e( 'WooCommerce Lottery is active, but its Pick Number add-on is not. Activate WooCommerce Lottery Pick Number to use the reveals.', 'compkit-game-engine-lite' ); ?></p>
			<?php elseif ( ! $has_lty ) : ?>
				<p><?php esc_html_e( 'The reveals show instant-win ticket results, so they need a competition plugin. Any one of these works:', 'compkit-game-engine-lite' ); ?></p>
				<ul>
					<li><a href="<?php echo esc_url( $tm_install ); ?>">CompKit Ticket Machine Lite</a> <?php esc_html_e( '(free, for giveaways: installs from WordPress.org)', 'compkit-game-engine-lite' ); ?></li>
					<li><a href="<?php echo esc_url( 'https://woocommerce.com/products/giveaway-for-woocommerce/' ); ?>" target="_blank" rel="noopener">Giveaway for WooCommerce</a> <?php esc_html_e( 'by Flintop (not the similarly named plugin by WebCartisan)', 'compkit-game-engine-lite' ); ?></li>
					<li><a href="<?php echo esc_url( 'https://compkit.kriscreates.co.uk/ticket-machine.html' . $utm ); ?>" target="_blank" rel="noopener">CompKit Ticket Machine</a> <?php esc_html_e( '(sells tickets)', 'compkit-game-engine-lite' ); ?></li>
					<li><?php esc_html_e( 'WooCommerce Lottery with Pick Number by WPGenie', 'compkit-game-engine-lite' ); ?></li>
				</ul>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<div class="ckl-head">
			<img src="<?php echo esc_url( COMPKIT_ENGINE_URL . 'assets/img/compkit-logo-300.png' ); ?>" alt="">
			<div>
				<h1><?php esc_html_e( 'CompKit Game Engine Lite', 'compkit-game-engine-lite' ); ?></h1>
				<span><?php esc_html_e( 'Animated prize reveals for your competitions', 'compkit-game-engine-lite' ); ?></span>
			</div>
			<div class="ckl-head-right">
				<?php if ( $lottery ) : ?>
				<span class="ckl-head-pill<?php echo $lottery['ok'] ? '' : ' is-bad'; ?>"><span class="ckl-head-dot"></span><?php echo esc_html( $lottery['ok'] ? sprintf( /* translators: %s: competition plugin name */ __( 'Running on %s', 'compkit-game-engine-lite' ), $lottery['name'] ) : $lottery['name'] ); ?><?php if ( '' !== $lottery['detail'] ) : ?> <small><?php echo esc_html( $lottery['detail'] ); ?></small><?php endif; ?></span>
				<?php endif; ?>
				<span class="ckl-version">v<?php echo esc_html( COMPKIT_ENGINE_VERSION ); ?></span>
				<a class="ckl-head-link" href="<?php echo esc_url( COMPKIT_LITE_SITE . $utm ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'CompKit', 'compkit-game-engine-lite' ); ?> &#8599;</a>
			</div>
		</div>

		<div class="ckl-hero">
			<?php if ( $feature_tm ) : ?>
			<div class="ckl-spot" style="--c:#0091ff;--spot-img:url('<?php echo esc_url( compkit_lite_game_shot( 'ticket-machine' ) ); ?>')">
				<div class="ckl-spot-tags"><span class="ckl-chip"><?php esc_html_e( 'Free plugin', 'compkit-game-engine-lite' ); ?></span></div>
				<div class="ckl-spot-body">
					<div class="ckl-spot-name"><?php esc_html_e( 'CompKit Ticket Machine Lite', 'compkit-game-engine-lite' ); ?></div>
					<p><?php esc_html_e( 'Run free giveaways on WooCommerce: numbered entries, instant wins, draws and winners, ready for these reveals. Selling tickets? CompKit Ticket Machine adds paid entries, a number picker and lucky dips.', 'compkit-game-engine-lite' ); ?></p>
					<div class="ckl-spot-btns">
						<a class="ckl-spot-btn primary" href="<?php echo esc_url( $tm_install ); ?>"><?php esc_html_e( 'Install free', 'compkit-game-engine-lite' ); ?> &rarr;</a>
						<a class="ckl-spot-btn" href="<?php echo esc_url( COMPKIT_LITE_SITE . 'ticket-machine.html' . $utm ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Ticket Machine', 'compkit-game-engine-lite' ); ?> &#8599;</a>
					</div>
				</div>
			</div>
			<?php else : $g = $games[ $spot ]; ?>
			<div class="ckl-spot" style="--c:<?php echo esc_attr( $g[1] ); ?>;--spot-img:url('<?php echo esc_url( compkit_lite_game_shot( $spot ) ); ?>')">
				<div class="ckl-spot-tags"><span class="ckl-chip"><?php echo $spot_new ? esc_html__( 'New game', 'compkit-game-engine-lite' ) : esc_html__( 'Premium game', 'compkit-game-engine-lite' ); ?></span></div>
				<div class="ckl-spot-body">
					<div class="ckl-spot-name"><span class="ckl-spot-icon" style="-webkit-mask-image:url('<?php echo esc_url( $g[2] ); ?>');mask-image:url('<?php echo esc_url( $g[2] ); ?>')"></span><?php echo esc_html( $g[0] ); ?></div>
					<p><?php echo esc_html( $g[3] ); ?></p>
					<div class="ckl-spot-btns">
						<a class="ckl-spot-btn primary" href="<?php echo esc_url( $tag( $g[4] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Learn more', 'compkit-game-engine-lite' ); ?> &rarr;</a>
						<a class="ckl-spot-btn" href="<?php echo esc_url( COMPKIT_LITE_SITE . 'pricing.html' . $utm ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get CompKit Premium', 'compkit-game-engine-lite' ); ?> &#8599;</a>
					</div>
				</div>
			</div>
			<?php endif; ?>
			<div class="ckl-card ckl-news">
				<h2><?php esc_html_e( "What's new", 'compkit-game-engine-lite' ); ?></h2>
				<?php foreach ( $news as $rel ) : ?>
				<div class="ckl-rel">
					<b>v<?php echo esc_html( $rel['version'] ); ?></b>
					<ul><?php foreach ( $rel['items'] as $it ) : ?><li><span class="ckl-news-mod<?php echo preg_match( '/email/i', $it ) ? ' is-email' : ''; ?>"><i></i></span><span><?php echo esc_html( $it ); ?></span></li><?php endforeach; ?></ul>
				</div>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="ckl-sechead"><h2 class="ckl-sec"><?php esc_html_e( 'Included free', 'compkit-game-engine-lite' ); ?></h2><span class="ckl-line"></span></div>
		<div class="ckl-grid">
			<div class="ckl-card ckl-game" style="--c:#38d4c0">
				<span class="ckl-tile"><i style="-webkit-mask-image:url('<?php echo esc_url( plugins_url( 'icons/instant-reveal.svg', COMPKIT_ENGINE_PATH . 'giveaways-add-ons.php' ) ); ?>');mask-image:url('<?php echo esc_url( plugins_url( 'icons/instant-reveal.svg', COMPKIT_ENGINE_PATH . 'giveaways-add-ons.php' ) ); ?>')"></i></span>
				<div><b><?php esc_html_e( 'Instant Reveal', 'compkit-game-engine-lite' ); ?></b><span><?php esc_html_e( 'An animated prize reveal on the order page - Gift Box, Envelope or Flip Card.', 'compkit-game-engine-lite' ); ?></span></div>
				<a class="ckl-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=instant-reveal' ) ); ?>"><?php esc_html_e( 'Settings', 'compkit-game-engine-lite' ); ?></a>
			</div>
			<div class="ckl-card ckl-game" style="--c:#475569">
				<span class="ckl-tile ckl-mail"><i></i></span>
				<div><b><?php esc_html_e( 'Reveal-friendly order emails', 'compkit-game-engine-lite' ); ?></b><span><?php esc_html_e( 'Holds the order emails until the customer has revealed their prizes, so nothing is spoiled.', 'compkit-game-engine-lite' ); ?></span></div>
				<a class="ckl-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=playkit-reveal-email' ) ); ?>"><?php esc_html_e( 'Settings', 'compkit-game-engine-lite' ); ?></a>
			</div>
		</div>

		<div class="ckl-sechead">
			<h2 class="ckl-sec"><?php esc_html_e( 'Premium games', 'compkit-game-engine-lite' ); ?></h2>
			<span class="ckl-line"></span>
			<a class="ckl-btn blue" href="<?php echo esc_url( COMPKIT_LITE_SITE . 'pricing.html' . $utm ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get CompKit Premium', 'compkit-game-engine-lite' ); ?> &#8599;</a>
		</div>
		<p class="ckl-note"><?php esc_html_e( 'Nine interactive games that turn a ticket into a moment, each with ready-made looks you can restyle to match your brand. Each is available from the CompKit website; once CompKit Premium is installed it upgrades this plugin to the full engine in one click, keeping all your settings.', 'compkit-game-engine-lite' ); ?></p>
		<div class="ckl-card ckl-build">
			<div>
				<b><?php esc_html_e( 'Design your game, free', 'compkit-game-engine-lite' ); ?></b>
				<span><?php esc_html_e( 'Pick any premium game, add your logo, words and colours, then play it exactly as your customers will. No sign-up. Download your design and import it once you have the game.', 'compkit-game-engine-lite' ); ?></span>
			</div>
			<a class="ckl-btn blue" href="<?php echo esc_url( COMPKIT_LITE_BUILDER . $utm ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Design your game', 'compkit-game-engine-lite' ); ?> &#8599;</a>
		</div>
		<div class="ckl-grid">
			<?php
			$all_looks = compkit_lite_looks();
			$card      = 0;
			foreach ( $games as $key => $g ) :
				$looks = $all_looks[ $key ] ?? [ '' => '' ];
				$n     = min( 3, count( $looks ) );
				$looks = array_slice( $looks, 0, $n, true );
				$i     = 0;
				?>
			<div class="ckl-card ckl-prem" style="--c:<?php echo esc_attr( $g[1] ); ?>">
				<a class="ckl-shot ckl-looks-<?php echo (int) $n; ?>" style="--o:<?php echo esc_attr( '-' . number_format( ( $card++ * 1.3 ), 1, '.', '' ) . 's' ); ?>" href="<?php echo esc_url( $tag( $g[4] ) ); ?>" target="_blank" rel="noopener">
					<?php foreach ( $looks as $look => $label ) : ?>
					<span class="ckl-look" style="--i:<?php echo (int) $i; ?>"><img src="<?php echo esc_url( compkit_lite_game_shot( $key, (string) $look ) ); ?>" alt="<?php echo esc_attr( '' === $label ? $g[0] : sprintf( /* translators: 1: game name, 2: look name */ __( '%1$s in the %2$s look', 'compkit-game-engine-lite' ), $g[0], $label ) ); ?>"<?php echo $i++ ? ' loading="lazy"' : ''; ?>><?php if ( '' !== $label && $n > 1 ) : ?><em><?php echo esc_html( $label ); ?></em><?php endif; ?></span>
					<?php endforeach; ?>
				</a>
				<div class="ckl-prem-body">
					<b><?php echo esc_html( $g[0] ); ?><?php if ( $spot_new && $key === $spot ) : ?> <em><?php esc_html_e( 'New', 'compkit-game-engine-lite' ); ?></em><?php endif; ?></b>
					<span><?php echo esc_html( $g[3] ); ?></span>
					<div class="ckl-prem-btns">
						<a class="ckl-btn ckl-learn" href="<?php echo esc_url( $tag( $g[4] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Learn more', 'compkit-game-engine-lite' ); ?> &rarr;</a>
						<a class="ckl-btn" href="<?php echo esc_url( COMPKIT_LITE_BUILDER . $utm . '&game=' . $key ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Try it with your logo', 'compkit-game-engine-lite' ); ?> &#8599;</a>
					</div>
				</div>
			</div>
			<?php endforeach; ?>
		</div>

		<div class="ckl-sechead"><h2 class="ckl-sec"><?php esc_html_e( 'Help', 'compkit-game-engine-lite' ); ?></h2><span class="ckl-line"></span></div>
		<div class="ckl-help">
			<a class="ckl-card" href="<?php echo esc_url( COMPKIT_LITE_SITE . 'documentation.html' . $utm ); ?>" target="_blank" rel="noopener"><b><?php esc_html_e( 'Documentation', 'compkit-game-engine-lite' ); ?></b><span><?php esc_html_e( 'Set up your first reveal', 'compkit-game-engine-lite' ); ?></span></a>
			<a class="ckl-card" href="<?php echo esc_url( COMPKIT_LITE_SITE . 'faq.html' . $utm ); ?>" target="_blank" rel="noopener"><b><?php esc_html_e( 'FAQ', 'compkit-game-engine-lite' ); ?></b><span><?php esc_html_e( 'Common questions answered', 'compkit-game-engine-lite' ); ?></span></a>
			<a class="ckl-card" href="https://wordpress.org/support/plugin/compkit-game-engine-lite/" target="_blank" rel="noopener"><b><?php esc_html_e( 'Support forum', 'compkit-game-engine-lite' ); ?></b><span><?php esc_html_e( 'Ask a question on WordPress.org', 'compkit-game-engine-lite' ); ?></span></a>
		</div>
	</div>
	<?php
}

/* ===============================
   STYLE - only on this screen
================================ */
add_action( 'admin_enqueue_scripts', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'toplevel_page_giveaways-addons' !== $screen->id ) {
		return;
	}
	?>
	<?php compkit_enqueue_asset( 'style', 'compkit-lite-dashboard', 'assets/css/lite-dashboard.css', [] ); ?>
	<?php
} );
