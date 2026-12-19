/* Instant Reveal product tab: colour fields, drawer tabs and the live preview. */
jQuery(function($){

	/* ── Colour field sync (.ck-color-input / .ck-color-hex / .ck-color-value) ── */
	$(document).on('input change', '#instant_reveal_tab .ck-color-input', function(){
		var f = $(this).closest('.ck-color-field');
		f.find('.ck-color-value').val(this.value).trigger('input');
		f.find('.ck-color-hex').val(this.value);
	});
	$(document).on('input change', '#instant_reveal_tab .ck-color-hex', function(){
		var hex = this.value.trim();
		if (!/^#[0-9a-fA-F]{6}$/.test(hex)) return;
		var f = $(this).closest('.ck-color-field');
		f.find('.ck-color-input').val(hex);
		f.find('.ck-color-value').val(hex).trigger('input');
	});

	/* ── "Use Global" buttons (.ir-use-global) ── */
	$(document).on('click', '.ir-use-global', function(){
		var id   = $(this).data('target');
		var val  = $(this).data('global');
		var type = $(this).data('type');
		var el   = document.getElementById(id);
		if (!el) return;
		if (type === 'color') {
			var field = $(el).closest('.ck-color-field');
			field.find('.ck-color-input,.ck-color-hex').val(val);
			$(el).val('').trigger('input').trigger('change');
		} else {
			$(el).val('').trigger('input').trigger('change');
		}
	});

	/* ── Live preview drawer toggle ── */
	function irSyncDrawerTab(){
		var open = $('#ir-prod-drawer').hasClass('open');
		$('.ir-drawer-tab-icon').toggle(!open);
		$('.ir-drawer-tab-close').toggle(open);
	}
	irSyncDrawerTab();
	$(document).on('click', '#ir-prod-drawer-tab', function(e){
		e.preventDefault();
		$('#ir-prod-drawer').toggleClass('open');
		irSyncDrawerTab();
	});

	/* ── Auto-open the preview drawer when the Instant Reveal tab is opened ── */
	$(document).on('click', '.product_data_tabs a[href="#instant_reveal_tab"]', function(){
		setTimeout(function(){
			$('#ir-prod-drawer').addClass('open');
			irSyncDrawerTab();
		}, 50);
	});
	if (location.hash === '#instant_reveal_tab' || $('.product_data_tabs li.instant_reveal_options_tab').hasClass('active')) {
		$('#ir-prod-drawer').addClass('open');
		irSyncDrawerTab();
	}

	/* ── Live preview field sync ── */
	var container = document.getElementById('ir-prod-prev-container');
	if (container) {
		var saved = window.compkitIrPreviewSaved || {};
		var currentProdStyle = (saved.style || 'giftbox');

		/* Init game interaction (compkitIrpvInitGame is defined in instant-reveal-admin-preview.js) */
		if (typeof compkitIrpvInitGame === 'function') compkitIrpvInitGame(container);

		function lightenHex(hex, amount){
			if (!hex || hex.length < 7) return hex;
			var r = parseInt(hex.slice(1,3),16), g = parseInt(hex.slice(3,5),16), b = parseInt(hex.slice(5,7),16);
			r = Math.min(255, Math.round(r + (255-r)*amount));
			g = Math.min(255, Math.round(g + (255-g)*amount));
			b = Math.min(255, Math.round(b + (255-b)*amount));
			return '#' + r.toString(16).padStart(2,'0') + g.toString(16).padStart(2,'0') + b.toString(16).padStart(2,'0');
		}

		function pv(key, fallback){
			var el = document.getElementById('ir_' + key);
			var v  = el ? String(el.value).trim() : '';
			return v !== '' ? v : (fallback || '');
		}

		function updatePreview(){
			var primary = pv('primary',         saved.primary);
			var dark    = pv('dark',            saved.dark);
			var thead   = pv('table_header_bg', saved.tableHeader);
			var taccent = pv('table_accent',    saved.tableAccent);
			var body    = lightenHex(primary, 0.22);

			/* CSS vars — both namespaces */
			[
				['--instant-reveal-primary', primary], ['--instant-reveal-body', body],
				['--instant-reveal-dark', dark], ['--instant-reveal-table-header', thead],
				['--instant-reveal-table-accent', taccent],
				['--eiwr-primary', primary], ['--eiwr-body', body],
				['--eiwr-dark', dark], ['--eiwr-table-header', thead],
				['--eiwr-table-accent', taccent]
			].forEach(function(p){ container.style.setProperty(p[0], p[1]); });

			/* Update mini style-card icons */
			document.querySelectorAll('#instant_reveal_tab .ir-style-cards').forEach(function(el){
				el.style.setProperty('--eiwr-primary', primary);
				el.style.setProperty('--eiwr-body',    body);
				el.style.setProperty('--eiwr-dark',    dark);
			});

			/* Text elements */
			var el;
			el = container.querySelector('#irpv-ticket-title');
			if (el) el.textContent = pv('ticket_title', saved.ticketTitle);

			container.querySelectorAll('.eiwr-instruction').forEach(function(e){
				e.textContent = pv('instruction_text', saved.instruction);
			});

			el = container.querySelector('#irpv-win-heading strong');
			if (el) el.textContent = pv('win_heading', saved.winHeading);

			/* Style switching */
			var styleSel = document.getElementById('ir_style');
			var style = (styleSel && styleSel.value) ? styleSel.value : saved.style;
			if (style !== currentProdStyle) {
				currentProdStyle = style;
				if (typeof compkitIrpvSwitchStyle === 'function') compkitIrpvSwitchStyle(container, style);
			}
		}

		document.addEventListener('input',  function(e){ if (!e.target.closest('#ir-prod-prev-container')) updatePreview(); });
		document.addEventListener('change', function(e){ if (!e.target.closest('#ir-prod-prev-container')) updatePreview(); });
		updatePreview();
	}

});
