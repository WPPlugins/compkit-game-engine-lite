<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<?php compkit_enqueue_asset( 'style', 'compkit-ir-import-export', 'assets/css/admin/instant-reveal-import-export.css', [] ); ?>

<h2>Import / Export</h2>
<p style="font-size:12px;color:#6b7280;margin:0 0 12px;">
<?php if ( ! empty( $ie_is_product ) ) : ?>
	Export this product's saved overrides to JSON, or import a previously exported file to restore them. Settings inherited from the global defaults are not included.
<?php else : ?>
	Export all global Instant Reveal settings to a JSON file, or import a previously exported file to restore them.
<?php endif; ?>
</p>

<div class="ck-settings-grid" style="padding:16px;margin-bottom:16px;">
	<h3 style="margin:0 0 6px;font-size:13px;font-weight:600;color:#374151;">Export</h3>
	<p style="font-size:11px;color:#9ca3af;margin:0 0 10px;">Downloads a JSON file you can keep as a backup or re-import later.</p>
	<button type="button" class="ir-ie-btn ir-ie-export-btn"
		data-payload="<?php echo esc_attr( wp_json_encode( $ie_export_payload ?? [] ) ); ?>"
		data-filename="<?php echo esc_attr( $ie_filename ?? 'instant-reveal-settings.json' ); ?>">&#11015; Download Export (.json)</button>
</div>

<div class="ck-settings-grid" style="padding:16px;">
	<h3 style="margin:0 0 6px;font-size:13px;font-weight:600;color:#374151;">Import</h3>
	<p style="font-size:11px;color:#9ca3af;margin:0 0 10px;">
		Choose a previously exported <code>.json</code> file or paste its contents below, then click Import.
		<strong>This will overwrite <?php echo ! empty( $ie_is_product ) ? "this product's saved overrides" : 'your global settings'; ?> and cannot be undone.</strong>
	</p>
	<div style="display:flex;flex-direction:column;gap:10px;">
		<input type="file" class="ir-ie-file-input" accept="application/json,.json">
		<textarea class="ck-text-input ir-ie-textarea" rows="8"
			style="max-width:none;width:100%;font-family:'SFMono-Regular',Consolas,monospace;font-size:11px;"
			placeholder="Paste exported JSON here"></textarea>
		<div style="display:flex;align-items:center;gap:10px;">
			<button type="button" class="ir-ie-btn ir-ie-import-btn"
				data-action="<?php echo esc_attr( ! empty( $ie_is_product ) ? 'compkit_ir_import_product_settings' : 'compkit_ir_import_global_settings' ); ?>"
				data-nonce="<?php echo esc_attr( wp_create_nonce( ! empty( $ie_is_product ) ? 'compkit_ir_import_product_settings' : 'compkit_ir_import_global_settings' ) ); ?>"
				<?php if ( ! empty( $ie_is_product ) ) : ?>data-product-id="<?php echo esc_attr( $ie_product_id ?? 0 ); ?>"<?php endif; ?>
			>&#11014; Import Settings</button>
			<span class="ir-ie-status" style="font-size:12px;color:#6b7280;"></span>
		</div>
	</div>
</div>

<?php compkit_enqueue_asset( 'script', 'compkit-ir-import-export-js', 'assets/js/admin/instant-reveal-import-export.js', [] ); ?>
