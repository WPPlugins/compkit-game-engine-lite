<?php
/**
 * Instant Reveal & Orders Email — settings screen.
 *
 * Matches the game settings pages: branded header, tabbed settings on the left,
 * a sticky live email preview on the right that updates as you type.
 *
 * @package CompKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CompKit_Email_Admin_Page {

	const PAGE_SLUG = 'playkit-reveal-email';

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'menu' ], 99 );
		add_action( 'admin_enqueue_scripts', [ $this, 'assets' ] );
	}

	public function menu(): void {
		add_submenu_page(
			'giveaways-addons',
			'Instant Reveal & Orders Email',
			'Instant Reveal & Orders Email',
			'manage_woocommerce',
			self::PAGE_SLUG,
			[ $this, 'render' ]
		);
	}

	public function assets( $hook ): void {
		if ( ! compkit_is_admin_page( self::PAGE_SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
	}

	private function core_url(): string {
		return defined( 'COMPKIT_ENGINE_URL' ) ? COMPKIT_ENGINE_URL : plugin_dir_url( dirname( __DIR__, 1 ) );
	}

	private function logo_url(): string {
		return $this->core_url() . 'assets/img/compkit-logo-300.png';
	}

	private function icon_url(): string {
		// Single source of truth: the core plugin's /icons folder (same as the games).
		return $this->core_url() . 'icons/instant-reveal.svg';
	}

	public function render(): void {

		$saved     = false;
		$test_to   = '';
		if ( isset( $_POST['playkit_reveal_email_submit'] ) || isset( $_POST['compkit_send_test'] ) ) {
			// Nonce first (check_admin_referer() dies on a bad one), then the capability.
			check_admin_referer( 'playkit_save_email' );
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'You are not allowed to change these settings.', 'compkit-game-engine-lite' ) );
			}
		}
		if ( isset( $_POST['playkit_reveal_email_submit'] ) ) {
			CompKit_Email_Settings::save_from_post();
			$saved = true;
		}
		if ( isset( $_POST['compkit_send_test'] ) ) {
			CompKit_Email_Settings::save_from_post(); // persist current edits, then send a test
			$saved   = true;
			$test_to = $this->send_test_email();
		}

		$s = CompKit_Email_Settings::get();
		?>
		<div class="wrap ck-email-admin">

			<div class="ck-game-page-header">
				<img src="<?php echo esc_url( $this->logo_url() ); ?>" alt="CompKit" class="ck-game-header-logo">
				<?php /* Parked beside the back link, exactly like each game's version pill. */ ?>
				<?php if ( defined( 'COMPKIT_EMAIL_VERSION' ) ) : ?>
					<span class="ck-game-version" title="This module's version, independent of the plugin version">v<?php echo esc_html( COMPKIT_EMAIL_VERSION ); ?></span>
				<?php endif; ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=giveaways-addons' ) ); ?>" class="ck-back-link">&larr; All Games</a>
			</div>

			<div class="ck-email-title">
				<div class="ck-email-title-icon"></div>
				<div class="ck-email-title-body">
					<h1>Instant Reveal &amp; Orders Email</h1>
					<p>Holds WooCommerce order &amp; ticket emails until every instant-win game is played, then sends a styled reveal email per prize. The preview on the right updates as you edit.</p>
					<p class="description">If a customer never plays, the held emails are sent anyway <?php echo esc_html( human_time_diff( 0, (int) apply_filters( 'compkit_email_hold_timeout', COMPKIT_EMAIL_HOLD_TIMEOUT ) ) ); ?> after the order — nobody is left without their ticket numbers.</p>
				</div>
			</div>

			<?php if ( $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>
			<?php endif; ?>
			<?php if ( $test_to ) : ?>
				<div class="notice notice-success is-dismissible"><p>Test reveal email sent to <strong><?php echo esc_html( $test_to ); ?></strong>. Check your inbox (and spam).</p></div>
			<?php elseif ( isset( $_POST['compkit_send_test'] ) ) : ?>
				<div class="notice notice-error is-dismissible"><p>Test email could not be sent — check your site's email/SMTP setup.</p></div>
			<?php endif; ?>

			<form method="post" class="ck-page-body">
				<?php wp_nonce_field( 'playkit_save_email' ); ?>

				<!-- ── Settings column ── -->
				<div class="ck-settings-col">

					<nav class="fbp-tab-nav" data-tabgroup="email">
						<button type="button" class="fbp-tab-btn active" data-tab="messages">Order Confirmation Email</button>
						<button type="button" class="fbp-tab-btn" data-tab="colours">Ticket Colours</button>
						<button type="button" class="fbp-tab-btn" data-tab="prizes">Prize Table</button>
						<button type="button" class="fbp-tab-btn" data-tab="reveal">Reveal Email</button>
					</nav>

					<!-- Reveal email -->
					<section class="fbp-tab-section" data-tabgroup="email" data-tab="reveal">
						<label class="ck-toggle-row">
							<input type="checkbox" name="enabled" id="ck-em-enabled" <?php checked( $s['enabled'], 'yes' ); ?>>
							<span>Enable instant reveal emails &amp; the smart email delay</span>
						</label>

						<div class="ck-field">
							<label for="ck-em-subject">Email subject</label>
							<input type="text" class="regular-text" id="ck-em-subject" name="subject" value="<?php echo esc_attr( $s['subject'] ); ?>">
							<p class="ck-field-hint"><code>*PRODUCT</code> / <code>{product_name}</code> becomes the giveaway name.</p>
						</div>

						<div class="ck-field">
							<label for="ck-em-message">Reveal message</label>
							<textarea id="ck-em-message" name="message" rows="11" class="large-text ck-mono"><?php echo esc_textarea( $s['message'] ); ?></textarea>
							<p class="ck-field-hint">HTML allowed. Tags: <code>{site_name}</code> <code>{user_name}</code> <code>{ticket_number}</code> <code>{prize_name}</code> <code>{prize_desc}</code> <code>{prize_image}</code></p>
						</div>
					</section>

					<!-- Email message -->
					<section class="fbp-tab-section active" data-tabgroup="email" data-tab="messages">
						<div class="ck-field">
							<label for="ck-em-disc-instant">Order email message</label>
							<textarea id="ck-em-disc-instant" name="disclaimer_instant" rows="6" class="large-text"><?php echo esc_textarea( $s['disclaimer_instant'] ); ?></textarea>
							<p class="ck-field-hint">Shown in the customer order email for any order containing a game (a product in a game category). HTML allowed.</p>
						</div>
					</section>

					<!-- Ticket colours -->
					<section class="fbp-tab-section" data-tabgroup="email" data-tab="colours">
						<p class="ck-group-title">Normal ticket badge</p>
						<div class="ck-color-row">
							<?php $this->color_field( 'ticket_bg', 'Background', $s['ticket_bg'] ); ?>
							<?php $this->color_field( 'ticket_text', 'Text', $s['ticket_text'] ); ?>
						</div>
						<p class="ck-group-title">Winning ticket badge</p>
						<div class="ck-color-row">
							<?php $this->color_field( 'win_ticket_bg', 'Background', $s['win_ticket_bg'] ); ?>
							<?php $this->color_field( 'win_ticket_text', 'Text', $s['win_ticket_text'] ); ?>
						</div>
						<p class="ck-group-title">Badge shape &amp; size</p>
						<div class="ck-color-row">
							<?php $this->number_field( 'badge_radius', 'Corner radius', $s['badge_radius'], 0, 40 ); ?>
							<?php $this->number_field( 'badge_size', 'Text size', $s['badge_size'], 8, 28 ); ?>
						</div>
					</section>

					<!-- Prize table -->
					<section class="fbp-tab-section" data-tabgroup="email" data-tab="prizes">
						<div class="ck-field">
							<label for="ck-em-prize_heading">Prize table heading</label>
							<input type="text" class="regular-text" id="ck-em-prize_heading" name="prize_heading" value="<?php echo esc_attr( $s['prize_heading'] ); ?>">
							<p class="ck-field-hint">Shown above the Ticket&nbsp;# / Prize table.</p>
						</div>

						<p class="ck-group-title">Coupon “apply” button</p>
						<div class="ck-color-row">
							<?php $this->color_field( 'coupon_btn_bg', 'Background', $s['coupon_btn_bg'] ); ?>
							<?php $this->color_field( 'coupon_btn_text', 'Text', $s['coupon_btn_text'] ); ?>
						</div>
						<div class="ck-color-row">
							<?php $this->number_field( 'coupon_btn_radius', 'Corner radius', $s['coupon_btn_radius'], 0, 40 ); ?>
							<?php $this->number_field( 'coupon_btn_size', 'Text size', $s['coupon_btn_size'], 8, 28 ); ?>
						</div>

						<p class="ck-group-title">Product “claim” button</p>
						<div class="ck-color-row">
							<?php $this->color_field( 'claim_btn_bg', 'Background', $s['claim_btn_bg'] ); ?>
							<?php $this->color_field( 'claim_btn_text', 'Text', $s['claim_btn_text'] ); ?>
						</div>
						<div class="ck-color-row">
							<?php $this->number_field( 'claim_btn_radius', 'Corner radius', $s['claim_btn_radius'], 0, 40 ); ?>
							<?php $this->number_field( 'claim_btn_size', 'Text size', $s['claim_btn_size'], 8, 32 ); ?>
						</div>

						<div class="ck-field">
							<label for="ck-em-note_credit">Cash / credit note</label>
							<input type="text" class="regular-text" id="ck-em-note_credit" name="note_credit" value="<?php echo esc_attr( $s['note_credit'] ); ?>">
							<p class="ck-field-hint">Small note under cash, credit or wallet prizes.</p>
						</div>
						<div class="ck-field">
							<label for="ck-em-note_physical">Physical prize note</label>
							<input type="text" class="regular-text" id="ck-em-note_physical" name="note_physical" value="<?php echo esc_attr( $s['note_physical'] ); ?>">
							<p class="ck-field-hint">Small note under physical / other prizes (e.g. how to claim).</p>
						</div>
					</section>

					<div class="ck-save-bar">
						<button type="submit" name="playkit_reveal_email_submit" value="1" class="ck-btn-save">Save Settings</button>
						<button type="submit" name="compkit_send_test" value="1" class="ck-btn-test" title="Saves, then emails a sample reveal email to you">✉ Send me a test email</button>
					</div>
				</div>

				<!-- ── Live preview column ── -->
				<div class="ck-preview-col">
					<div class="ck-preview-panel">
						<div class="ck-preview-panel-hd">
							<span class="ck-preview-panel-title">&#128065; Live Preview</span>
						</div>
						<div class="ck-preview-panel-body">
							<div id="ck-email-preview"></div>
						</div>
						<div class="ck-preview-panel-ft">Live preview &bull; sample data</div>
					</div>
				</div>
			</form>
		</div>

		<?php $this->styles(); ?>
		<?php $this->preview_script(); ?>
		<?php
	}

	/**
	 * Send a sample reveal email to the current user so they can check it without
	 * setting up a competition. Returns the recipient on success, '' on failure.
	 */
	private function send_test_email(): string {
		$s    = CompKit_Email_Settings::get();
		$user = wp_get_current_user();
		$to   = ( $user && $user->user_email ) ? $user->user_email : get_option( 'admin_email' );
		if ( ! $to ) {
			return '';
		}

		$subject = str_replace( [ '*PRODUCT', '{product_name}' ], 'Summer Giveaway', $s['subject'] );
		$body    = strtr( $s['message'], [
			'{site_name}'     => get_bloginfo( 'name' ),
			'{user_name}'     => $user ? $user->display_name : 'there',
			'{ticket_number}' => 'A-1042',
			'{prize_name}'    => 'Weekend Getaway',
			'{prize_desc}'    => 'A two-night stay for two.',
			'{prize_image}'   => '',
		] );

		// Wrap in the WooCommerce email template (header/footer) just like the real email.
		$html = ( function_exists( 'WC' ) && WC()->mailer() )
			? WC()->mailer()->wrap_message( $subject, $body )
			: $body;

		$sent = wp_mail(
			$to,
			'[Test] ' . $subject,
			$html,
			[ 'Content-Type: text/html; charset=UTF-8' ]
		);

		return $sent ? $to : '';
	}

	private function number_field( string $name, string $label, string $value, int $min, int $max ): void {
		?>
		<div class="ck-field ck-num-field">
			<label for="ck-em-<?php echo esc_attr( $name ); ?>">
				<?php echo esc_html( $label ); ?>
				<span class="ck-num-out" id="ck-out-<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $value ); ?>px</span>
			</label>
			<input type="range" class="ck-slider" id="ck-em-<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>"
			       value="<?php echo esc_attr( $value ); ?>" min="<?php echo (int) $min; ?>" max="<?php echo (int) $max; ?>" step="1">
		</div>
		<?php
	}

	private function color_field( string $name, string $label, string $value ): void {
		?>
		<div class="ck-field ck-color-field">
			<label><?php echo esc_html( $label ); ?></label>
			<input type="text" class="ck-color-picker" name="<?php echo esc_attr( $name ); ?>"
			       id="ck-em-<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>"
			       data-default-color="<?php echo esc_attr( $value ); ?>">
		</div>
		<?php
	}

	private function styles(): void {
		?>
		<?php compkit_enqueue_asset( 'style', 'compkit-instant-email-admin', 'assets/css/admin/instant-email.css', [] ); ?>
		<?php wp_add_inline_style( 'compkit-instant-email-admin', '.ck-email-title-icon { width:44px; height:44px; flex-shrink:0; background-color:#38d4c0; -webkit-mask-repeat:no-repeat; mask-repeat:no-repeat; -webkit-mask-position:center; mask-position:center; -webkit-mask-size:contain; mask-size:contain; -webkit-mask-image:url(\'' . esc_url( $this->icon_url() ) . '\'); mask-image:url(\'' . esc_url( $this->icon_url() ) . '\'); }' ); ?>
		<?php
	}

	private function preview_script(): void {
		$wc = [
			'img'   => (string) get_option( 'woocommerce_email_header_image', '' ),
			'base'  => (string) get_option( 'woocommerce_email_base_color', '#7f54b3' ),
			'text'  => (string) get_option( 'woocommerce_email_text_color', '#3c3c3c' ),
			'store' => (string) get_bloginfo( 'name' ),
		];
		?>
		<?php compkit_enqueue_asset( 'script', 'compkit-instant-email-admin-js', 'assets/js/admin/instant-email.js', [ 'jquery' ] ); ?>
		<?php compkit_asset_data( 'compkit-instant-email-admin-js', 'compkitEmailAdmin', array( 'WC' => $wc ) ); ?>
		<?php
	}
}
