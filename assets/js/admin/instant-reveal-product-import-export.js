/* Instant Reveal product tab: Import / Export. */
(function(){
	if ( window.compkitIrProdIEBound ) return;
	window.compkitIrProdIEBound = true;

	document.addEventListener('click', function(e){
		var exp = e.target.closest('.ir-ie-export-btn');
		if (exp) {
			var data = exp.getAttribute('data-payload');
			var filename = exp.getAttribute('data-filename') || 'ir-product-settings.json';
			var blob = new Blob([data], {type:'application/json'});
			var url  = URL.createObjectURL(blob);
			var a = document.createElement('a');
			a.href = url; a.download = filename;
			document.body.appendChild(a); a.click(); document.body.removeChild(a);
			URL.revokeObjectURL(url);
			return;
		}

		var imp = e.target.closest('.ir-ie-import-btn');
		if (imp) {
			var section   = imp.closest('.fbp-tab-section') || document;
			var fileInput = section.querySelector('.ir-ie-file-input');
			var textarea  = section.querySelector('.ir-ie-textarea');
			var status    = section.querySelector('.ir-ie-status');

			var send = function(jsonStr){
				if (!jsonStr) { status.textContent='Provide a file or paste JSON.'; status.style.color='#dc2626'; return; }
				if (!window.confirm('Import and overwrite this product\'s overrides?')) return;
				status.textContent='Importing…'; status.style.color='#6b7280';
				var body = new URLSearchParams();
				body.set('action',     imp.getAttribute('data-action'));
				body.set('nonce',      imp.getAttribute('data-nonce'));
				body.set('data',       jsonStr);
				body.set('product_id', imp.getAttribute('data-product-id') || '0');
				fetch(ajaxurl, {method:'POST', credentials:'same-origin', body:body})
					.then(function(r){ return r.json(); })
					.then(function(res){
						if (res && res.success) {
							status.textContent='Imported! Reloading…'; status.style.color='#16a34a';
							setTimeout(function(){ location.reload(); }, 600);
						} else {
							status.textContent=(res && res.data && res.data.message)||'Import failed.'; status.style.color='#dc2626';
						}
					})
					.catch(function(){ status.textContent='Network error.'; status.style.color='#dc2626'; });
			};

			var file = fileInput && fileInput.files && fileInput.files[0];
			if (file) {
				var reader = new FileReader();
				reader.onload = function(){ send(reader.result); };
				reader.readAsText(file);
			} else {
				send(textarea ? textarea.value.trim() : '');
			}
		}
	});
})();
