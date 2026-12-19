<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * CSS and JS that this plugin builds in PHP (colours, icon URLs, settings for a
 * screen) go out through WordPress's own queue, attached to an empty handle with
 * wp_add_inline_style(), never as style tags printed by hand (scripts are real
 * files: compkit_enqueue_asset()). Called while a screen renders; WordPress prints what
 * was queued late in the footer.
 */
/** The version to put on this engine's assets, in every edition (white-label has no COMPKIT_ENGINE_VERSION). */
function compkit_engine_asset_version(): string {
    foreach ( [ 'GIVEAWAYS_WL_VERSION', 'COMPKIT_ENGINE_VERSION' ] as $compkit_const ) {
        if ( defined( $compkit_const ) ) {
            return (string) constant( $compkit_const );
        }
    }
    return '1';
}

function compkit_inline_style( string $css ): void {
    // CSS added to a handle WordPress has already printed is never output, so a
    // call after the head (admin_footer, a meta box) gets a fresh handle, which
    // WordPress prints with the footer's late styles.
    static $n = 0;
    $handle = 'compkit-inline';
    while ( wp_style_is( $handle, 'done' ) ) {
        $handle = 'compkit-inline-' . ( ++$n );
    }
    if ( ! wp_style_is( $handle, 'registered' ) ) {
        wp_register_style( $handle, false, [], compkit_engine_asset_version() );
    }
    wp_enqueue_style( $handle );
    wp_add_inline_style( $handle, $css );
}


/**
 * Enqueue one of the engine's own CSS or JS files ($rel is relative to this
 * plugin's folder). Scripts load in the footer.
 */
/**
 * Is the admin screen being shown one of our own pages (by its menu slug)?
 *
 * Asks WordPress for the current screen instead of reading $_GET['page'], so
 * nothing from the request is used to decide which scripts and styles load.
 *
 * @param string $slug The page's menu slug, e.g. 'instant-reveal'.
 */
function compkit_is_admin_page( string $slug ): bool {
    if ( ! function_exists( 'get_current_screen' ) ) {
        return false;
    }
    $screen = get_current_screen();
    if ( ! $screen || ! is_string( $screen->id ) ) {
        return false;
    }
    $suffix = '_page_' . $slug;
    return substr( $screen->id, -strlen( $suffix ) ) === $suffix;
}

function compkit_enqueue_asset( string $type, string $handle, string $rel, array $deps = [] ): string {
    $url = plugins_url( $rel, __FILE__ );
    if ( 'style' === $type ) {
        wp_enqueue_style( $handle, $url, $deps, compkit_engine_asset_version() );
    } else {
        wp_enqueue_script( $handle, $url, $deps, compkit_engine_asset_version(), true );
    }
    return $handle;
}

/** Hand PHP values to one of those scripts as window.<name>, printed just before it. */
function compkit_asset_data( string $handle, string $name, array $data ): void {
    wp_add_inline_script( $handle, 'window.' . $name . ' = ' . wp_json_encode( $data ) . ';', 'before' );
}

// The customer's order pages (games in the order table, hidden prize rows).
require_once __DIR__ . '/includes/order-pages.php';

// The lottery layer: every read of tickets, wins and prizes goes through it,
// whichever competition plugin the site runs. See includes/lottery/lottery.php.
require_once __DIR__ . '/includes/lottery/lottery.php';

// Hardens the competition plugin's public requests. See includes/lottery/guard.php.
require_once __DIR__ . '/includes/lottery/guard.php';

add_action('admin_notices', function () {
    $driver = compkit_lottery_driver();
    if ( 'flintop' === $driver || 'wpgenie' === $driver ) {
        return;
    }
    $name = defined( 'GIVEAWAYS_WL_PLUGIN_NAME' ) ? GIVEAWAYS_WL_PLUGIN_NAME : ( defined( 'COMPKIT_LITE' ) ? 'CompKit Game Engine Lite' : 'CompKit Game Engine' );

    // Lite (WordPress.org): no nag on every admin screen. Show it on the Plugins
    // screen and our own settings screens only; the Lite dashboard has its own box.
    if ( defined( 'COMPKIT_LITE' ) ) {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        $id     = $screen ? (string) $screen->id : '';
        if ( 'toplevel_page_giveaways-addons' === $id ) {
            return;
        }
        if ( 'plugins' !== $id && false === strpos( $id, 'instant-reveal' ) && false === strpos( $id, 'instant-email' ) && false === strpos( $id, 'giveaways' ) ) {
            return;
        }
    }

    if ( 'wpgenie-no-pn' === $driver ) {
        echo '<div class="notice notice-error"><p><strong>' . esc_html( $name ) . '</strong> found <em>WooCommerce Lottery</em> by WPGenie, but its <strong>Pick Number</strong> add-on is not active. The games reveal instant-win ticket numbers, which only Pick Number provides &mdash; activate <em>WooCommerce Lottery Pick Number</em> to use them.</p></div>';
        return;
    }

    echo '<div class="notice notice-error"><p><strong>' . esc_html( $name ) . '</strong> needs a competition plugin to run on. It works with any one of: <em>Giveaway for WooCommerce</em> by <strong>Flintop</strong> (<a href="' . esc_url( 'https://woocommerce.com/products/giveaway-for-woocommerce/' ) . '" target="_blank" rel="noopener">woocommerce.com</a> &mdash; not the similarly-named plugin by WebCartisan), <em>CompKit Ticket Machine</em>, or <em>WooCommerce Lottery</em> with <em>Pick Number</em> by <strong>WPGenie</strong>.</p></div>';
});

/**
 * Gate: prevent game categories from being assigned to a product unless both
 * "Instant Win Prizes" is enabled on the product AND at least one Instant Win
 * Prize Group is already configured for it.
 *
 * Taxonomy term saving happens in edit_post() AFTER wp_update_post() returns,
 * so modifying $_POST['tax_input']['product_cat'] here (inside save_post via
 * woocommerce_process_product_meta) reliably prevents the terms from being written.
 */
add_action('woocommerce_process_product_meta', function ( $post_id ) {

    // WooCommerce checks its product-form nonce before firing this hook. Check it
    // again here so this handler is safe on its own, then the capability.
    $nonce = isset( $_POST['woocommerce_meta_nonce'] ) ? sanitize_key( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'woocommerce_save_data' ) ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    // Resolve slugs to term IDs (skip any that don't exist yet)
    $game_term_ids = [];
    foreach ( array_keys( compkit_game_tab_config() ) as $slug ) {
        $term = get_term_by( 'slug', $slug, 'product_cat' );
        if ( $term ) {
            $game_term_ids[ $slug ] = (int) $term->term_id;
        }
    }

    if ( empty( $game_term_ids ) ) {
        return;
    }

    // Which term IDs is this product being saved with?
    $submitted = isset( $_POST['tax_input']['product_cat'] )
        ? array_map( 'intval', (array) $_POST['tax_input']['product_cat'] )
        : [];

    // Find which game categories are in the submission
    $bad_term_ids  = [];
    $bad_slugs     = [];
    foreach ( $game_term_ids as $slug => $tid ) {
        if ( in_array( $tid, $submitted, true ) ) {
            $bad_term_ids[] = $tid;
            $bad_slugs[]    = $slug;
        }
    }

    if ( empty( $bad_term_ids ) ) {
        return; // No game category being assigned — nothing to gate
    }

    // ---------------------------------------------------------------
    // Only one game category may be assigned at a time
    // ---------------------------------------------------------------
    if ( count( $bad_term_ids ) > 1 ) {
        if ( class_exists( 'WC_Admin_Meta_Boxes' ) ) {
            WC_Admin_Meta_Boxes::add_error(
                __( 'Only one game category can be assigned to a product at a time. Please choose a single game category.', 'compkit-game-engine-lite' )
            );
        }
        compkit_strip_game_cats_from_post( $bad_term_ids, $post_id );
        return;
    }

    // ---------------------------------------------------------------
    // Prerequisites — asked of whichever competition plugin is running.
    // Flintop: Instant Win Prizes on + at least one prize group.
    // WPGenie: ticket numbers on, instant win on, at least one instant
    // prize, letter numbers off. Judged against the form being saved, so
    // switching instant wins off later also takes the game away.
    // See compkit_lottery_product_problems() in includes/lottery/.
    // ---------------------------------------------------------------
    $problems = compkit_lottery_product_problems( $post_id, wp_unslash( $_POST ) );

    if ( empty( $problems ) ) {
        return; // All prerequisites met — allow the save
    }

    if ( class_exists( 'WC_Admin_Meta_Boxes' ) ) {
        WC_Admin_Meta_Boxes::add_error(
            sprintf(
                /* translators: %s = semicolon-separated list of problems */
                __( 'The game category (<code>%1$s</code>) could not be saved: %2$s.', 'compkit-game-engine-lite' ),
                esc_html( implode( ', ', $bad_slugs ) ),
                implode( '; ', $problems )
            )
        );
    }

    // Strip the invalid game categories from the POST data so WordPress
    // never writes them to the database (taxonomy save runs after this hook)
    compkit_strip_game_cats_from_post( $bad_term_ids, $post_id );

}, 5 ); // Priority 5 — before WooCommerce's own meta save (priority 10)


/**
 * Take refused game categories off the product.
 *
 * Editing $_POST alone used to be enough: older WordPress wrote taxonomy terms
 * in edit_post() AFTER wp_update_post() returned. Current WordPress writes
 * tax_input inside wp_insert_post(), BEFORE save_post — so by the time this
 * gate runs (woocommerce_process_product_meta, inside save_post) the category
 * is already stored, and the refusal only ever showed an error while the game
 * stayed attached. Found on cms, 21 Oct 2026, testing the WPGenie gate.
 *
 * So: still strip the form data (in case a flow saves terms later), remove the
 * terms that were already written, and remove them once more at the very end
 * of the save in case anything re-applies them.
 *
 * @param int[] $term_ids Term IDs to remove.
 * @param int   $post_id  The product being saved.
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
function compkit_strip_game_cats_from_post( array $term_ids, $post_id = 0 ) {

    // Only ever called from the product save above; check its nonce again so
    // this function is safe on its own.
    $nonce = isset( $_POST['woocommerce_meta_nonce'] ) ? sanitize_key( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'woocommerce_save_data' ) ) {
        return;
    }

    $post_id = (int) $post_id;
    if ( $post_id && $term_ids ) {
        wp_remove_object_terms( $post_id, $term_ids, 'product_cat' );
        add_action( 'save_post_product', function ( $saved_id ) use ( $post_id, $term_ids ) {
            if ( (int) $saved_id === $post_id ) {
                wp_remove_object_terms( $post_id, $term_ids, 'product_cat' );
            }
        }, 9999 );
    }

    if ( ! isset( $_POST['tax_input']['product_cat'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        return;
    }

    // Category IDs only: every value becomes a positive integer, then the game
    // categories are taken out. The nonce was checked at the top.
    // (WordPress's own hidden "0" entry is kept, as before.)
    $cat_ids = array_unique( array_map( 'absint', (array) wp_unslash( $_POST['tax_input']['product_cat'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
    $_POST['tax_input']['product_cat'] = array_values( array_diff( $cat_ids, array_map( 'absint', $term_ids ) ) );
}

/**
 * A single game's version, read from its module entry file's docblock header.
 *
 * Each game carries its own version, independent of the plugin version, and it is
 * maintained by scripts/module-version.ps1 — the file is the source of truth, there
 * is no manifest to drift.
 *
 * Deliberately lives here rather than in the premium plugin: the Game Addons
 * white-label ships its own premium shell, which does NOT define
 * compkit_premium_module_version(), so a badge relying on that would silently
 * vanish on the white-label edition. Both editions populate the module 'file' key
 * via the compkit_register_modules filter, so reading it here works for both.
 *
 * Touches disk once per module, so the result is cached for the request. Only call
 * it where a version is actually displayed.
 *
 * @param string $key Module key, e.g. 'grabclaw' or 'balloon_pop'.
 * @return string Version, or '' when the module isn't installed or has no header.
 */
function compkit_module_version( $key ) {
    static $cache = [];

    if ( isset( $cache[ $key ] ) ) {
        return $cache[ $key ];
    }

    $cache[ $key ] = '';

    if ( ! function_exists( 'compkit_modules' ) ) {
        return '';
    }

    $modules = compkit_modules();
    $file    = $modules[ $key ]['file'] ?? '';

    if ( $file && file_exists( $file ) ) {
        $cache[ $key ] = get_file_data( $file, [ 'v' => 'Version' ] )['v'] ?: '';
    }

    return $cache[ $key ];
}

/**
 * Central config — every game category slug this plugin registers,
 * mapped to the tab key the bolt-on adds via lty_product_lottery_tab
 * (null = no per-product tab for that game).
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
function compkit_game_tab_config() {
    return [
        // slug            tab_key registered by bolt-on (null = no per-product tab)
        'instant-reveal' => 'instant_reveal', // per-product tab added
        'spin'           => 'spin_wheel',
        'scratchcard'    => 'scratchcard',
        'football'       => 'football',  // per-product tab added
        'racecar'        => 'racecar',
        'claw-machine'   => 'grabclaw',
        'slots'          => 'slots',
        'balloon-pop'    => 'balloon_pop',
        'darts'          => 'darts',
        'boxing'         => 'boxing',
    ];
}

/**
 * On the product editor, is the competition being edited in this game's
 * category? Every game asks this before it adds its settings tab, loads its
 * admin scripts and styles, or renders its settings panel, so only the game
 * the competition is in loads.
 *
 * @param string $slug The game's product_cat slug (scratchcard, claw-machine, ...).
 * @return bool|null true: in this game. false: not in it, including a new
 *                   competition, which has no game until it is saved with one.
 *                   null: not the product editor, so callers keep their default.
 *
 * A new competition (Add new) used to return null, which loaded all nine games
 * at once (3.4 MB of hidden settings, about 17 s on a hosted site) so the right
 * tab could appear the instant its category was ticked. Now nothing loads until
 * it is saved with a game, and product-game-tabs.js says so under Categories.
 */
function compkit_editor_product_in_category( $slug ) {
    global $pagenow;
    if ( ! function_exists( 'has_term' ) || ! function_exists( 'get_post_type' ) ) {
        return null;
    }
    // Which screen this is: read-only, nothing is changed. filter_input() returns
    // only a validated post type name or post id; this can run before WordPress
    // has set up the current screen, so get_current_screen() isn't available yet.
    if ( 'post-new.php' === $pagenow ) {
        $type = filter_input( INPUT_GET, 'post_type', FILTER_VALIDATE_REGEXP, array( 'options' => array( 'regexp' => '/^[a-z0-9_-]{1,20}$/' ) ) );
        return 'product' === $type ? false : null;
    }
    $post_id = (int) filter_input( INPUT_GET, 'post', FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
    if ( ! $post_id || get_post_type( $post_id ) !== 'product' ) {
        return null;
    }
    return has_term( $slug, 'product_cat', $post_id );
}

/**
 * Was this game's settings panel on the form being saved?
 *
 * A game whose panel was not loaded still has its save handler run when the
 * competition is saved, with none of its fields posted. Several saves read a
 * missing field as its default and store it, which would pin defaults onto the
 * competition as its own settings. So each game's save starts with this.
 *
 * The product form carries ck_game_panels, plus ck_game_panel[<slug>] for each
 * game whose panel it holds (printed below, inside the form). A form without
 * ck_game_panels is from before this check (a page left open across an update):
 * true, so it saves as it always did.
 */
function compkit_game_panel_posted( $slug ) {
    // 1. The product form's own nonce (WooCommerce prints it on every product
    //    edit screen). Without a valid one, no game saves anything.
    $nonce = isset( $_POST['woocommerce_meta_nonce'] ) ? sanitize_key( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'woocommerce_save_data' ) ) {
        return false;
    }

    // 2. Permission, checked separately: only someone who may edit products.
    if ( ! current_user_can( 'edit_products' ) ) {
        return false;
    }

    // 3. Which game panels were on the form.
    if ( ! isset( $_POST['ck_game_panels'] ) ) {
        return true;
    }
    $posted = array();
    if ( isset( $_POST['ck_game_panel'] ) && is_array( $_POST['ck_game_panel'] ) ) {
        $panels = map_deep( wp_unslash( $_POST['ck_game_panel'] ), 'sanitize_text_field' );
        $posted = array_map( 'sanitize_key', array_keys( $panels ) );
    }
    return in_array( sanitize_key( $slug ), $posted, true );
}

// The markers compkit_game_panel_posted() reads. Priority 1: before any panel.
add_action( 'woocommerce_product_data_panels', function () {
    echo '<input type="hidden" name="ck_game_panels" value="1">';
    foreach ( array_keys( compkit_game_tab_config() ) as $slug ) {
        if ( false !== compkit_editor_product_in_category( $slug ) ) {
            echo '<input type="hidden" name="' . esc_attr( 'ck_game_panel[' . $slug . ']' ) . '" value="1">';
        }
    }
}, 1 );


/**
 * Hide each game's per-product settings tab unless the product
 * belongs to the corresponding game category.
 *
 * Runs at priority 99 — after LFW (priority 10) has already merged
 * all bolt-on tabs via the lty_product_lottery_tab filter.
 */
add_filter( 'woocommerce_product_data_tabs', function ( $tabs ) {

    global $post;
    if ( ! $post || get_post_type( $post ) !== 'product' ) {
        return $tabs;
    }

    foreach ( compkit_game_tab_config() as $cat_slug => $tab_key ) {

        if ( $tab_key === null ) {
            continue; // no tab registered for this game
        }

        if ( ! isset( $tabs[ $tab_key ] ) ) {
            continue; // bolt-on not loaded / tab not registered
        }

        if ( ! has_term( $cat_slug, 'product_cat', $post->ID ) ) {
            // Keep the tab in the DOM (so JS can reveal it instantly when the
            // category checkbox is ticked) but hide it via a CSS class.
            $tabs[ $tab_key ]['class'] = array_merge(
                (array) ( $tabs[ $tab_key ]['class'] ?? [] ),
                [ 'gaa-tab-hidden' ]
            );
        }
    }

    return $tabs;

}, 99 );


/**
 * On product edit screens:
 *   • Hide game category checkboxes until at least one Prize Group exists.
 *   • Output CSS/JS that reveals/re-hides the per-product game tab the
 *     moment a game category checkbox is ticked (no extra save required).
 */
add_action( 'admin_footer', function () {

    $screen = get_current_screen();
    if ( ! $screen || $screen->id !== 'product' ) {
        return;
    }

    global $post;
    if ( ! $post ) {
        return;
    }

    // Build term_id => tab_key map so JS knows which checkbox controls which tab.
    // Also collect all game category term IDs for the prize-group gate.
    $tab_map      = []; // term_id => tab_key
    $game_term_ids = []; // all game category term IDs

    foreach ( compkit_game_tab_config() as $slug => $tab_key ) {
        $term = get_term_by( 'slug', $slug, 'product_cat' );
        if ( ! $term ) {
            continue;
        }
        $tid            = (int) $term->term_id;
        $game_term_ids[] = $tid;
        if ( $tab_key !== null ) {
            $tab_map[ $tid ] = $tab_key;
        }
    }

    if ( empty( $game_term_ids ) ) {
        return;
    }

    // What the category lock re-checks live, per competition plugin.
    $gate = compkit_lottery_editor_gate( $post->ID );
    // Tab key => SVG URL for the product-tab icon override.
    // Single source of truth: the core plugin's /icons folder (premium game folders
    // live in a separate plugin, so we never reference them from here).
    $icons_base = plugin_dir_url( __FILE__ ) . 'icons/';
    $tab_icons = [
        'spin_wheel'     => $icons_base . 'spin.svg',
        'slots'          => $icons_base . 'slots.svg',
        'scratchcard'    => $icons_base . 'scratchcard.svg',
        'football'       => $icons_base . 'football.svg',
        'racecar'        => $icons_base . 'racecar.svg',
        'grabclaw'       => $icons_base . 'grabclaw.svg',
        'balloon_pop'    => $icons_base . 'balloon-pop.svg',
        'darts'          => $icons_base . 'darts.svg',
        'boxing'         => $icons_base . 'boxing.svg',
        'instant_reveal' => $icons_base . 'instant-reveal.svg',
    ];

    /*
     * Replace the default WooCommerce spanner icon with each game's SVG.
     *
     * Strategy: hide WooCommerce's ::before (which carries the spanner font glyph)
     * entirely, then use ::after (which WooCommerce does not touch for tab icons)
     * to render our SVG via mask-image. This sidesteps any specificity/!important
     * battle over the ::before content property. The <a> becomes a flex row so
     * order:-1 puts the icon before the label.
     */
    $css = "ul.product_data_tabs li.gaa-tab-hidden { display: none !important; }\n";
    foreach ( $tab_icons as $tab_key => $svg_url ) {
        $tab  = '#woocommerce-product-data ul.product_data_tabs li.' . esc_attr( $tab_key ) . '_tab > a';
        $mask = "url('" . esc_url( $svg_url ) . "')";
        $css .= $tab . "::before { display: none !important; }\n"
            . $tab . " { display: flex !important; align-items: center !important; gap: 6px; }\n"
            . $tab . "::after { content: '' !important; order: -1; display: block !important; flex-shrink: 0; width: 17px; height: 17px; background-color: currentColor;"
            . ' -webkit-mask-image: ' . $mask . '; mask-image: ' . $mask . ';'
            . ' -webkit-mask-repeat: no-repeat; mask-repeat: no-repeat; -webkit-mask-size: contain; mask-size: contain; -webkit-mask-position: center; mask-position: center; }' . "\n";
    }
    compkit_inline_style( $css );
    ?>
    <?php compkit_enqueue_asset( 'script', 'compkit-product-game-tabs', 'assets/js/admin/product-game-tabs.js', [ 'jquery' ] ); ?>
    <?php compkit_asset_data( 'compkit-product-game-tabs', 'compkitProductTabs', array( 'tabMap' => $tab_map, 'gameCatIds' => $game_term_ids, 'gate' => $gate, 'isNew' => 'auto-draft' === get_post_status( $post ) ) ); ?>
    <?php
} );


function compkit_modules() {

    // Free modules — bundled in this plugin, always present.
    $modules = [
        'instant_display' => [
            'name' => 'Instant Reveal Display',
            'file' => COMPKIT_ENGINE_PATH . 'instant-reveal-display-addon/instant-reveal-display.php'
        ],
        'instant_email' => [
            'name' => 'Instant Reveal Email',
            'file' => COMPKIT_ENGINE_PATH . 'instant-email/email-handler.php'
        ],
    ];

    // Premium catalogue — metadata only (drives the Buy / Download UI and pricing).
    // The actual module CODE ships in the separate "CompKit Game Engine Premium" plugin,
    // which injects the real 'file' path via the compkit_register_modules filter
    // once installed. Entries without a 'file' are shown as available to
    // download/buy and are never loaded.
    $premium = [
        'spin'        => ['name' => 'Spin'],
        'slots'       => ['name' => 'Slots'],
        'scratchcard' => ['name' => 'Scratch Card'],
        'football'    => ['name' => 'Football Add-on'],
        'racecar'     => ['name' => 'Racecar'],
        'grabclaw'    => ['name' => 'Prize Grab-claw'],
        'balloon_pop' => ['name' => 'Balloon Pop'],
        'darts'       => ['name' => 'Darts'],
        'boxing'      => ['name' => 'Boxing'],
    ];

    $modules = array_merge( $modules, $premium );

    /**
     * The CompKit Game Engine Premium plugin supplies the real file paths for whichever
     * modules the customer is entitled to and has installed.
     */
    return apply_filters( 'compkit_register_modules', $modules );
}

add_action('plugins_loaded', function() {
    $enabled = get_option('compkit_enabled_modules', []);
    $enabled_changed = false;

    // Ask the gate per module rather than reading the status option directly:
    // giveaways_is_module_licensed() verifies the server's signature over the
    // entitlement, so an option edited by hand does not load a premium game.
    $is_module_licensed = function ( $key ) {
        return function_exists( 'giveaways_is_module_licensed' )
            && giveaways_is_module_licensed( $key );
    };

    foreach (compkit_modules() as $key => $module) {

        // instant_email is always free; instant_display is free on standard, licence-gated on whitelabel
        $is_whitelabel = defined('GIVEAWAYS_WL_PLUGIN_NAME');

        // Premium modules only have a 'file' once the CompKit Game Engine Premium plugin
        // supplies it; skip cleanly when it's absent (not installed yet).
        $has_file = ! empty( $module['file'] ) && file_exists( $module['file'] );

        if ($key === 'instant_email' || ($key === 'instant_display' && !$is_whitelabel)) {
            if ($has_file) {
                require_once $module['file'];
            }
            continue;
        }

        $is_licensed = $is_module_licensed($key);

        // Auto-enable a licensed, installed premium game the first time it appears
        // (i.e. right after the CompKit Game Engine Premium plugin is activated), so the
        // customer doesn't have to toggle each one on. A game the user has explicitly
        // turned off is stored as 0 and is respected — only never-seen games turn on.
        if ($is_licensed && $has_file && ! array_key_exists($key, $enabled)) {
            $enabled[$key]   = 1;
            $enabled_changed = true;
        }

        $is_enabled = !empty($enabled[$key]);

        if ($is_enabled && $is_licensed && $has_file) {
            require_once $module['file'];
        }
    }

    if ($enabled_changed) {
        update_option('compkit_enabled_modules', $enabled);
    }
});
