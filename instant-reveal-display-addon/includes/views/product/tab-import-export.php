<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<h4>Import / Export</h4>
<p class="ir-prod-desc">Export this product's saved overrides, or import from a previously exported file. Only overridden values are included — blank fields inherit from global.</p>

<div style="display:flex;flex-direction:column;gap:10px;margin-top:10px;">

	<div>
		<strong style="display:block;font-size:12px;margin-bottom:6px;">Export</strong>
		<button type="button" class="button ir-ie-export-btn"
			data-payload="<?php echo esc_attr( wp_json_encode( $ie_export_payload ?? [] ) ); ?>"
			data-filename="<?php echo esc_attr( $ie_filename ?? 'ir-product-settings.json' ); ?>">&#11015; Download Overrides</button>
	</div>

	<div>
		<strong style="display:block;font-size:12px;margin-bottom:6px;">Import</strong>
		<input type="file" class="ir-ie-file-input" accept="application/json,.json" style="margin-bottom:6px;display:block;">
		<textarea class="ir-ie-textarea" rows="5" style="width:100%;font-family:monospace;font-size:11px;border:1.5px solid #e5e7eb;border-radius:6px;padding:6px;" placeholder="Paste exported JSON here"></textarea>
		<div style="display:flex;align-items:center;gap:8px;margin-top:6px;">
			<button type="button" class="button ir-ie-import-btn"
				data-action="compkit_ir_import_product_settings"
				data-nonce="<?php echo esc_attr( wp_create_nonce( 'compkit_ir_import_product_settings' ) ); ?>"
				data-product-id="<?php echo esc_attr( $product_id ?? 0 ); ?>">&#11014; Import</button>
			<span class="ir-ie-status" style="font-size:11px;color:#6b7280;"></span>
		</div>
	</div>

</div>

<?php compkit_enqueue_asset( 'script', 'compkit-ir-product-import-export', 'assets/js/admin/instant-reveal-product-import-export.js', [] ); ?>
