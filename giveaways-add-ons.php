<?php
/*
Plugin Name: CompKit Game Engine Lite
Plugin URI: https://compkit.kriscreates.co.uk/
Description: Animated instant-win prize reveals for WooCommerce competitions and giveaways, with order emails held until the customer has seen their prize.
Version: 3.6.1
Author: KrisCreates
Author URI: https://kriscreates.co.uk
Requires at least: 6.0
Requires PHP: 7.4
Requires Plugins: woocommerce
Text Domain: compkit-game-engine-lite
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

if ( ! defined( 'ABSPATH' ) ) exit;

// The full CompKit engine (or its white-label edition) does everything this
// does, plus the games, and shares every function name. If either is active,
// stand down. Checked on the active list, because the white-label folder
// loads AFTER this one and so has not defined anything yet.
$compkit_lite_active = (array) get_option( 'active_plugins', array() );
if ( defined( 'COMPKIT_ENGINE_PATH' )
    || in_array( 'compkit-game-engine/giveaways-add-ons.php', $compkit_lite_active, true )
    || in_array( 'giveaways-addons/giveaways-add-ons.php', $compkit_lite_active, true ) ) {
    return;
}
unset( $compkit_lite_active );
define( 'COMPKIT_LITE', true );

define('COMPKIT_ENGINE_PATH', plugin_dir_path(__FILE__));
define('COMPKIT_ENGINE_URL', plugin_dir_url(__FILE__));
define('COMPKIT_ENGINE_VERSION', get_file_data(__FILE__, ['v' => 'Version'])['v'] ?: '0');

require_once COMPKIT_ENGINE_PATH . 'giveaways-admin.php';
require_once COMPKIT_ENGINE_PATH . 'giveaways-loader.php';


/**
 * Activation
 */
register_activation_hook(__FILE__, function () {

    $enabled = get_option('compkit_enabled_modules', []);
    $enabled['instant_email'] = 1;
    update_option('compkit_enabled_modules', $enabled);

    if (!taxonomy_exists('product_cat')) {
        return;
    }

    if (!get_term_by('slug', 'prize', 'product_cat')) {
        wp_insert_term('Prizes', 'product_cat', ['slug' => 'prize']);
    }

    if (!get_term_by('slug', 'non-instant', 'product_cat')) {
        wp_insert_term('No Instant Wins', 'product_cat', ['slug' => 'non-instant']);
    }

});
