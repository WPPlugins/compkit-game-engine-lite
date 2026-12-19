<?php
if ( ! defined( 'ABSPATH' ) ) exit;

?>
<h2>Reveal Style</h2>
<p class="ck-setting-desc" style="margin:0 0 16px;font-size:12px;color:#6b7280;">
	Choose the animation shown to customers before they click to reveal their result.
</p>

<div class="ir-style-cards">
<?php
$compkit_current = $theme['style'] ?? 'giftbox';
$compkit_styles  = [
	'giftbox'  => [ 'label' => 'Gift Box',  'desc' => 'Lid lifts open on click' ],
	'envelope' => [ 'label' => 'Envelope',  'desc' => 'Flap opens to reveal'    ],
	'flipcard' => [ 'label' => 'Flip Card', 'desc' => '3D card flip reveal'      ],
];
foreach ( $compkit_styles as $compkit_val => $compkit_info ) :
	$compkit_active = ( $compkit_current === $compkit_val ) ? ' ir-style-card--active' : '';
	?>
	<label class="ir-style-card ir-style-card-<?php echo esc_attr( $compkit_val ); ?><?php echo esc_attr( $compkit_active ); ?>">
		<input type="radio" name="ir_style" value="<?php echo esc_attr( $compkit_val ); ?>"
		       <?php checked( $compkit_current, $compkit_val ); ?> style="position:absolute;opacity:0;pointer-events:none;">
		<span class="ir-mini-icon ir-mini-<?php echo esc_attr( $compkit_val ); ?>">
			<?php if ( $compkit_val === 'giftbox' ) : ?>
				<span class="ir-mini-bow"></span>
				<span class="ir-mini-lid"></span>
				<span class="ir-mini-body"></span>
			<?php elseif ( $compkit_val === 'envelope' ) : ?>
				<span class="ir-mini-env-body">
					<span class="ir-mini-env-flap"></span>
					<span class="ir-mini-env-letter"></span>
				</span>
			<?php else : ?>
				<span class="ir-mini-card">
					<span class="ir-mini-card-pat"></span>
					<span class="ir-mini-card-q">?</span>
				</span>
			<?php endif; ?>
		</span>
		<span class="ir-style-card-label"><?php echo esc_html( $compkit_info['label'] ); ?></span>
		<span class="ir-style-card-desc"><?php echo esc_html( $compkit_info['desc'] ); ?></span>
	</label>
<?php endforeach; ?>
</div>

<?php compkit_enqueue_asset( 'style', 'compkit-ir-style-tab', 'assets/css/admin/instant-reveal-style-tab.css', [] ); ?>
