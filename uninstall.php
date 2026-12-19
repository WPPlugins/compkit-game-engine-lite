<?php
/**
 * CompKit Game Engine Lite: what deleting the plugin removes.
 *
 * Only Lite's own settings. When the full CompKit Game Engine is installed
 * (the usual reason to delete Lite is having moved up to it), the settings are
 * shared with it, so nothing is removed.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

foreach ( array( 'compkit-game-engine/giveaways-add-ons.php', 'giveaways-addons/giveaways-add-ons.php' ) as $compkit_lite_full ) {
	if ( file_exists( WP_PLUGIN_DIR . '/' . $compkit_lite_full ) ) {
		return;
	}
}

foreach ( array(
	'compkit_enabled_modules',
	'compkit_ir_global_theme',
	'compkit_ir_legacy_migrated',
	'eiwr_appearance_settings',
	'playkit_reveal_email_enabled',
	'playkit_reveal_email_subject',
	'playkit_reveal_email_message',
	'playkit_email_disclaimer',
	'playkit_email_disclaimer_instant',
	'playkit_email_disclaimer_non_instant',
	'playkit_ticket_bg_color',
	'playkit_ticket_text_color',
	'playkit_win_ticket_bg_color',
	'playkit_win_ticket_text_color',
	'playkit_coupon_btn_bg',
	'playkit_coupon_btn_text',
	'playkit_coupon_btn_radius',
	'playkit_coupon_btn_size',
	'playkit_claim_btn_bg',
	'playkit_claim_btn_text',
	'playkit_claim_btn_radius',
	'playkit_claim_btn_size',
	'playkit_prize_heading',
	'playkit_prize_note_credit',
	'playkit_prize_note_physical',
	'playkit_badge_radius',
	'playkit_badge_size',
	'ckwpg_group_registry',
	'ckwpg_group_next',
) as $compkit_lite_option ) {
	delete_option( $compkit_lite_option );
}

// One pending email release per held order, so clear the hook rather than an event.
wp_unschedule_hook( 'compkit_release_order_emails' );
