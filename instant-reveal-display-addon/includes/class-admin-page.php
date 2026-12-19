<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * EIWR_Admin_Page
 *
 * Global settings page for Instant Reveal. Tab nav + live preview.
 * Tab content lives in includes/views/global/tab-*.php, included via include_tab().
 */
class EIWR_Admin_Page {

	private static array $theme = [];

	/* ── Registration ─────────────────────────────────────── */

	public static function register(): void {
		add_action( 'admin_menu',            [ __CLASS__, 'add_menu'    ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue'     ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'output_css'  ] );
		add_action( 'wp_ajax_compkit_ir_import_global_settings', [ __CLASS__, 'ajax_import_global_settings' ] );
	}

	/* ── Menu ─────────────────────────────────────────────── */

	public static function add_menu(): void {
		add_submenu_page(
			'giveaways-addons',
			'Instant Reveal Settings',
			'Instant Reveal Settings',
			'manage_woocommerce',
			'instant-reveal',
			[ __CLASS__, 'render' ]
		);
	}

	/* ── AJAX: Import global settings ─────────────────────── */

	public static function ajax_import_global_settings(): void {
		check_ajax_referer( 'compkit_ir_import_global_settings', 'nonce' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( [ 'message' => 'Permission denied.' ] );
		}

		$raw  = isset( $_POST['data'] ) ? sanitize_textarea_field( wp_unslash( $_POST['data'] ) ) : '';
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			wp_send_json_error( [ 'message' => 'Invalid JSON data.' ] );
		}
		// Every value in an imported theme is a plain setting (style name, colour,
		// text), so clean the whole decoded array first; each field is then
		// validated again below as it is saved.
		$data = map_deep( $data, 'sanitize_text_field' );
		if ( isset( $data['theme'] ) && is_array( $data['theme'] ) ) {
			$data = $data['theme'];
		}

		$clean = [];
		$valid_styles = [ 'giftbox', 'envelope', 'flipcard' ];
		if ( isset( $data['style'] ) && in_array( $data['style'], $valid_styles, true ) ) {
			$clean['style'] = $data['style'];
		}
		foreach ( [ 'primary', 'dark', 'table_header_bg', 'table_accent' ] as $k ) {
			if ( isset( $data[ $k ] ) && $data[ $k ] !== '' ) {
				$hex = sanitize_hex_color( $data[ $k ] );
				if ( $hex ) $clean[ $k ] = $hex;
			}
		}
		foreach ( [ 'ticket_title', 'instruction_text', 'win_heading', 'lose_text' ] as $k ) {
			if ( isset( $data[ $k ] ) ) {
				$clean[ $k ] = sanitize_text_field( $data[ $k ] );
			}
		}

		$merged = wp_parse_args( $clean, EIWR_Settings::get_theme() );
		EIWR_Settings::save( $merged );

		wp_send_json_success( [ 'message' => 'Settings imported successfully.' ] );
	}

	/* ── Enqueue assets ───────────────────────────────────── */

	public static function enqueue( string $hook ): void {
		if ( ! compkit_is_admin_page( 'instant-reveal' ) ) return;

		wp_enqueue_script( 'jquery' );

		$js_file = EIWR_DIR . 'instant-reveal-admin-preview.js';
		wp_register_script( 'compkit-ir-admin-preview', file_exists( $js_file ) ? plugins_url( 'instant-reveal-admin-preview.js', $js_file ) : false, [ 'jquery' ], file_exists( $js_file ) ? (string) filemtime( $js_file ) : '1.0', true );
		wp_enqueue_script( 'compkit-ir-admin-preview' );
		wp_enqueue_style( 'eiwr-frontend-css', EIWR_URL . 'instant-reveal.css', [], eiwr_asset_version() );

		$t = EIWR_Settings::get_theme();
		wp_localize_script( 'compkit-ir-admin-preview', 'compkitIrPreviewSaved', [
			'primary'     => $t['primary']          ?: '#A3EA41',
			'dark'        => $t['dark']             ?: '#6aa52b',
			'tableHeader' => $t['table_header_bg']  ?: '#2aa8f8',
			'tableAccent' => $t['table_accent']     ?: '#0d5fa9',
			'style'       => $t['style']            ?: 'giftbox',
			'ticketTitle' => $t['ticket_title']     ?: 'Your Tickets',
			'instruction' => $t['instruction_text'] ?: 'Click to reveal your prize',
			'winHeading'  => $t['win_heading']      ?: 'Congratulations, you have won:',
			'loseText'    => $t['lose_text']        ?: 'Sorry, better luck next time',
		] );
	}

	/* ── Render the settings page ─────────────────────────── */

	public static function render(): void {
		self::$theme = EIWR_Settings::get_theme();
		$message     = '';

		if ( isset( $_POST['ir_settings_nonce'] ) ) {
			// Nonce first (check_admin_referer() dies on a bad one), then the capability.
			check_admin_referer( 'ir_save_settings', 'ir_settings_nonce' );
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'You are not allowed to change these settings.', 'compkit-game-engine-lite' ) );
			}
			if ( isset( $_POST['ir_settings_reset'] ) ) {
				delete_option( EIWR_Settings::OPTION_KEY );
				self::$theme = EIWR_Settings::get_theme();
				$message     = 'Settings reset to defaults.';
			} elseif ( isset( $_POST['ir_settings_submit'] ) ) {
				self::handle_save();
				self::$theme = EIWR_Settings::get_theme();
				$message     = 'Settings saved.';
			}
		}

		$theme    = self::$theme;
		$ctx      = self::build_ctx( $theme );
		$css_vars = EIWR_Settings::build_css_vars_from( $theme );

		$tabs = [
			'style'         => [ 'label' => 'Reveal Style',   'view' => 'tab-style' ],
			'colours'       => [ 'label' => 'Colours',        'view' => 'tab-colours' ],
			'text'          => [ 'label' => 'Text Content',   'view' => 'tab-text' ],
			'import-export' => [ 'label' => 'Import / Export','view' => 'tab-import-export' ],
		];

		$ie_ctx = [
			'ie_export_payload' => [
				'type'    => 'instant_reveal_global_settings',
				'version' => 1,
				'theme'   => $theme,
			],
			'ie_filename'   => 'instant-reveal-global-' . gmdate( 'Y-m-d' ) . '.json',
			'ie_is_product' => false,
			'ie_product_id' => 0,
		];
		?>
		<div class="wrap ck-game-admin ir-game-admin" style="--game-accent:#38d4c0;">
		<div class="ck-page-container">

			<div class="ck-game-page-header">
				<?php if ( defined( 'COMPKIT_ENGINE_URL' ) ) : ?>
					<img src="<?php echo esc_url( COMPKIT_ENGINE_URL . 'assets/img/' . ( defined( 'GIVEAWAYS_WL_LOGO_FILE' ) ? GIVEAWAYS_WL_LOGO_FILE : 'compkit-logo-300.png' ) ); ?>"
					     alt="<?php echo esc_attr( defined( 'GIVEAWAYS_WL_PLUGIN_NAME' ) ? GIVEAWAYS_WL_PLUGIN_NAME : 'CompKit Game Engine' ); ?>"
					     class="ck-game-header-logo">
				<?php endif; ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=giveaways-addons' ) ); ?>" class="ck-back-link">&larr; All Games</a>
			</div>

			<div class="ir-page-title">
				<div class="ir-page-title-icon"></div>
				<div class="ir-page-title-body">
					<h1>Instant Reveal Settings</h1>
					<p>Global settings apply to all products unless overridden per product. Add products to the <strong>Instant Reveal</strong> category or use the shortcode <code>[compkit_instant_reveal]</code>.</p>
				</div>
			</div>

			<?php if ( $message ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $message ); ?></p></div>
			<?php endif; ?>

			<div class="ck-page-body">

				<div class="ck-settings-col">
					<form method="post" class="ir-settings-form">
						<?php wp_nonce_field( 'ir_save_settings', 'ir_settings_nonce' ); ?>

						<div class="ir-tab-row-wrap">
							<div class="ir-tab-navs">
								<nav class="fbp-tab-nav" data-tabgroup="ir-global">
									<?php $first = true; foreach ( $tabs as $slug => $info ) :
										$active = $first ? ' active' : ''; $first = false; ?>
										<button type="button" class="fbp-tab-btn<?php echo esc_attr( $active ); ?>"
										        data-tab="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $info['label'] ); ?></button>
									<?php endforeach; ?>
								</nav>
							</div>
						</div>

						<div id="ir-tabgroup-global">
							<?php $first = true; foreach ( $tabs as $slug => $info ) :
								$active = $first ? ' active' : ''; $first = false; ?>
								<div class="fbp-tab-section<?php echo esc_attr( $active ); ?>"
								     data-tab="<?php echo esc_attr( $slug ); ?>"
								     data-tabgroup="ir-global">
									<?php self::include_tab( $info['view'], $ctx, $slug === 'import-export' ? $ie_ctx : [] ); ?>
								</div>
							<?php endforeach; ?>
						</div>

						<div class="ck-save-bar">
							<button type="submit" name="ir_settings_reset" value="1" class="ck-btn-reset"
							        onclick="return confirm('Reset all Instant Reveal settings to defaults? This cannot be undone.');">Reset to Defaults</button>
							<button type="submit" name="ir_settings_submit" value="1" class="ck-btn-save">Save Settings</button>
						</div>
					</form>
				</div><!-- /.ck-settings-col -->

				<div class="ck-preview-col">
					<div class="ck-preview-panel" id="ir-preview-panel">
						<div class="ck-preview-panel-hd">
							<span class="ck-preview-panel-title">&#128065; Live Preview</span>
							<button type="button" class="ck-preview-desktop-btn" id="ir-preview-desktop-btn">View Desktop</button>
						</div>
						<div class="ck-preview-panel-body">
							<div class="ir-fo-site-bar">
								<span class="ir-fo-site-name">&#127942; Competition Shop</span>
								<span class="ir-fo-site-nav">Home &bull; Shop &bull; Account</span>
							</div>
							<div class="ir-fo-page-content">
								<div class="ir-fo-page-hd"><h1 class="ir-fo-h1">Order received</h1></div>
								<div class="ir-fo-order-info">
									<p class="ir-fo-notice">Thank you. Your order has been received.</p>
									<ul class="ir-fo-overview">
										<li><small>Order number</small><strong>12847</strong></li>
										<li><small>Date</small><strong>22 June 2025</strong></li>
										<li><small>Email</small><strong>customer@email.com</strong></li>
										<li><small>Total</small><strong>&pound;29.99</strong></li>
										<li><small>Payment</small><strong>Credit Card</strong></li>
									</ul>
									<section class="ir-fo-details">
										<h2 class="ir-fo-h2">Order details</h2>
										<table class="ir-fo-table">
											<thead><tr><th>Product</th><th>Total</th></tr></thead>
											<tbody>
												<tr>
													<td>Summer Prize Draw &times; <strong>3</strong></td>
													<td>&pound;29.99</td>
												</tr>
											</tbody>
											<tfoot>
												<tr><th>Subtotal:</th><td>&pound;29.99</td></tr>
												<tr><th>Total:</th><td><strong>&pound;29.99</strong></td></tr>
											</tfoot>
										</table>
									</section>
									<h2 class="ir-fo-h2 ir-fo-game-heading">Your Instant Win Result</h2>
								</div>
								<div id="ir-prev-container" style="<?php echo esc_attr( $css_vars ); ?>">
									<?php self::render_preview_scene( $theme ); ?>
								</div>
							</div>
						</div>
						<div class="ck-preview-panel-ft">Live preview &bull; sample data</div>
					</div>
				</div><!-- /.ck-preview-col -->

			</div><!-- /.ck-page-body -->

		</div><!-- /.ck-page-container -->
		</div>
		<?php
	}

	/* ── Preview scene ────────────────────────────────────── */

	public static function render_preview_scene( array $t ): void {
		$style = $t['style'] ?? 'giftbox';
		$title = $t['ticket_title']     ?: 'Your Tickets';
		$instr = $t['instruction_text'] ?: 'Click to reveal your prize';
		$win_h = $t['win_heading']      ?: 'Congratulations, you have won:';
		$lose  = $t['lose_text']        ?: 'Sorry, better luck next time';
		?>
		<div class="enhanced-instant-win-reveal eiwr-admin-preview" data-lose-text="<?php echo esc_attr( $lose ); ?>">

			<div class="ticket-wrap">
				<div class="ticket-title" id="irpv-ticket-title"><?php echo esc_html( $title ); ?></div>
				<div class="ticket-list">
					<span class="ticket-badge">4746</span>
					<span class="ticket-badge">9486</span>
					<span class="ticket-badge">7236</span>
				</div>
			</div>

			<div class="gift-reveal-container">
				<div class="eiwr-giftbox" data-reveal="giftbox"<?php echo $style !== 'giftbox' ? ' style="display:none"' : ''; ?>>
					<div class="eiwr-gift-lid"></div>
					<div class="eiwr-gift-body"></div>
					<div class="eiwr-gift-bow"></div>
				</div>
				<div class="eiwr-envelope" data-reveal="envelope"<?php echo $style !== 'envelope' ? ' style="display:none"' : ''; ?>>
					<div class="eiwr-env-body">
						<div class="eiwr-env-flap"></div>
						<div class="eiwr-env-letter">&#x2709;</div>
					</div>
				</div>
				<div class="eiwr-flipcard" data-reveal="flipcard"<?php echo $style !== 'flipcard' ? ' style="display:none"' : ''; ?>>
					<div class="eiwr-flipcard-inner">
						<div class="eiwr-flipcard-back">
							<div class="eiwr-card-pattern"></div>
							<div class="eiwr-card-qmark">?</div>
						</div>
						<div class="eiwr-flipcard-front">
							<div class="eiwr-card-icon">&#127873;</div>
						</div>
					</div>
				</div>
			</div>

			<p class="eiwr-instruction"><?php echo esc_html( $instr ); ?></p>

			<div class="instant-win-message hidden">
				<p class="instant-win-title" id="irpv-win-heading"><strong><?php echo esc_html( $win_h ); ?></strong></p>
				<table class="instant-win-table">
					<thead><tr><th>Ticket #</th><th>Prize</th></tr></thead>
					<tbody>
						<tr><td>4746</td><td>Weekend Getaway</td></tr>
					</tbody>
				</table>
			</div>

		</div>
		<?php
	}

	/* ── Save handler ─────────────────────────────────────── */

	private static function handle_save(): void {
		// render() has checked the nonce and capability already; check both
		// again so this function is safe on its own.
		$nonce = isset( $_POST['ir_settings_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ir_settings_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ir_save_settings' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		// Every field is sanitized where it is read below (sanitize_hex_color / sanitize_text_field).
		$posted = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field in $hex / $txt.

		$hex = function( string $key, string $fallback ) use ( $posted ) {
			$v = sanitize_hex_color( (string) ( $posted[ 'ir_' . $key ] ?? '' ) );
			return $v ?: $fallback;
		};
		$txt = function( string $key, string $fallback = '' ) use ( $posted ) {
			return sanitize_text_field( (string) ( $posted[ 'ir_' . $key ] ?? $fallback ) );
		};

		$defaults     = EIWR_Settings::defaults();
		$valid_styles = [ 'giftbox', 'envelope', 'flipcard' ];
		$raw_style    = $txt( 'style', 'giftbox' );

		EIWR_Settings::save( [
			'style'            => in_array( $raw_style, $valid_styles, true ) ? $raw_style : 'giftbox',
			'primary'          => $hex( 'primary',         $defaults['primary'] ),
			'dark'             => $hex( 'dark',            $defaults['dark'] ),
			'table_header_bg'  => $hex( 'table_header_bg', $defaults['table_header_bg'] ),
			'table_accent'     => $hex( 'table_accent',    $defaults['table_accent'] ),
			'ticket_title'     => $txt( 'ticket_title',     $defaults['ticket_title'] ),
			'instruction_text' => $txt( 'instruction_text', $defaults['instruction_text'] ),
			'win_heading'      => $txt( 'win_heading',      $defaults['win_heading'] ),
			'lose_text'        => $txt( 'lose_text',        $defaults['lose_text'] ),
		] );
	}

	/* ── Build view-helper context ────────────────────────── */

	public static function build_ctx( array $theme ): array {

		$cr = function( string $key, string $label, string $desc = '' ) use ( $theme ): void {
			$fld    = 'ir_' . $key;
			$saved  = $theme[ $key ] ?? '';
			$is_t   = ( $saved === 'transparent' || $saved === '' );
			$swatch = $is_t ? '#000000' : $saved;
			echo '<div class="ck-setting-row">';
			echo '<div class="ck-setting-label"><span class="ck-setting-name">' . esc_html( $label ) . '</span>';
			if ( $desc ) echo '<span class="ck-setting-desc">' . esc_html( $desc ) . '</span>';
			echo '</div><div class="ck-setting-control"><div class="ck-color-field">';
			echo '<input type="hidden" name="' . esc_attr( $fld ) . '" class="ck-color-value" value="' . esc_attr( $saved ) . '">';
			echo '<input type="color" id="' . esc_attr( $fld ) . '" value="' . esc_attr( $swatch ) . '" class="ck-color-input">';
			echo '<code class="ck-color-hex">' . esc_html( $saved ) . '</code>';
			echo '</div></div></div>';
		};

		$tr = function( string $key, string $label, string $placeholder = '', string $desc = '' ) use ( $theme ): void {
			$fld = 'ir_' . $key;
			$val = $theme[ $key ] ?? '';
			echo '<div class="ck-setting-row">';
			echo '<div class="ck-setting-label"><span class="ck-setting-name">' . esc_html( $label ) . '</span>';
			if ( $desc ) echo '<span class="ck-setting-desc">' . esc_html( $desc ) . '</span>';
			echo '</div><div class="ck-setting-control">';
			echo '<input type="text" id="' . esc_attr( $fld ) . '" name="' . esc_attr( $fld ) . '" value="' . esc_attr( $val )
			   . '" placeholder="' . esc_attr( $placeholder ) . '" class="ck-text-input" style="max-width:340px;">';
			echo '</div></div>';
		};

		return compact( 'theme', 'cr', 'tr' );
	}

	/* ── Include a tab view ───────────────────────────────── */

	public static function include_tab( string $view, array $ctx, array $extra = [] ): void {
		extract( array_merge( $ctx, $extra ), EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
		include EIWR_DIR . 'includes/views/global/' . $view . '.php';
	}

	/* ── Output admin CSS ─────────────────────────────────── */

	public static function output_css(): void {
		if ( ! compkit_is_admin_page( 'instant-reveal' ) ) return;
		// Single source of truth: the core plugin's /icons folder (same as the games).
		$icon_url = ( defined( 'COMPKIT_ENGINE_URL' ) ? COMPKIT_ENGINE_URL : EIWR_URL ) . 'icons/instant-reveal.svg';
		?>
		<?php compkit_enqueue_asset( 'style', 'compkit-instant-reveal-admin', 'assets/css/admin/instant-reveal.css', [] ); ?>
		<?php wp_add_inline_style( 'compkit-instant-reveal-admin', '.ir-page-title-icon{width:56px;height:56px;flex-shrink:0;-webkit-mask-repeat:no-repeat;mask-repeat:no-repeat;-webkit-mask-position:center;mask-position:center;-webkit-mask-size:contain;mask-size:contain;background-color:#38d4c0;-webkit-mask-image:url(\'' . esc_url( $icon_url ) . '\');mask-image:url(\'' . esc_url( $icon_url ) . '\');}' ); ?>
		<?php
	}
}
