/* Instant Reveal Email settings screen: email preview. */
( function () {
	var WC = window.compkitEmailAdmin.WC;

	jQuery( function ( $ ) {
		$( '.ck-color-picker' ).each( function () {
			$( this ).wpColorPicker( { change: render, clear: render } );
		} );
	} );

	// The WooCommerce email header (image set in WooCommerce → Emails, else store name).
	function wcHeader() {
		var inner = WC.img
			? '<img src="' + WC.img + '" alt="" style="max-width:100%;max-height:64px;display:inline-block;">'
			: '<span style="color:#fff;font-size:18px;font-weight:700;letter-spacing:.3px;">' + esc( WC.store || 'Your Store' ) + '</span>';
		return '<div style="background:' + ( WC.base || '#7f54b3' ) + ';padding:24px 20px;text-align:center;">' + inner + '</div>';
	}

	function val( id ) { var el = document.getElementById( id ); return el ? el.value : ''; }
	function esc( s ) { return ( s || '' ).replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ); }

	// HTML is allowed in the message/disclaimer fields, so render it as-is.
	function fillTags( html ) {
		return ( html || '' )
			.replace( /\{site_name\}/g, 'Your Store' )
			.replace( /\{user_name\}/g, 'Alex' )
			.replace( /\{ticket_number\}/g, 'A-1042' )
			.replace( /\{prize_name\}/g, 'Weekend Getaway' )
			.replace( /\{prize_desc\}/g, 'A two-night stay for two.' )
			.replace( /\{prize_image\}/g, prizeImg( 140 ) );
	}

	// Self-contained neutral prize thumbnail (no external request, no emoji).
	function prizeImg( size ) {
		size = size || 50;
		var h = size === 140 ? Math.round( size * 0.62 ) : size;
		return '<span style="display:inline-block;width:' + size + 'px;height:' + h +
			'px;border-radius:6px;background:#e9ecf2;border:1px solid #d8deea;vertical-align:middle;margin-right:6px;"></span>';
	}

	function bRad() { return val( 'ck-em-badge_radius' ) || '8'; }
	function bSize() { return val( 'ck-em-badge_size' ) || '11'; }

	// Ticket badge (matches the real email markup).
	function badge( num, bg, tx ) {
		return '<span style="display:inline-block;background:' + bg + ';color:' + tx +
			';padding:4px 9px;border-radius:' + bRad() + 'px;font-size:' + bSize() + 'px;font-weight:900;white-space:nowrap;margin:0 6px 6px 0;">' + esc( num ) + '</span>';
	}
	function tcell( num, wBg, wTx ) {
		return '<td style="vertical-align:middle;padding:6px 0;"><span style="display:inline-block;background:' + wBg + ';color:' + wTx +
			';padding:4px 8px;border-radius:' + bRad() + 'px;font-size:' + bSize() + 'px;font-weight:900;white-space:nowrap;">' + esc( num ) + '</span></td>';
	}
	function spacer() { return '<tr><td colspan="2" style="height:12px;line-height:12px;font-size:12px;">&nbsp;</td></tr>'; }

	// The "Ticket # / Prize" table, one row per prize type, exactly like the email.
	function prizeTable( wBg, wTx ) {
		var cBg  = val( 'ck-em-coupon_btn_bg' )  || '#2aa8f8';
		var cTx  = val( 'ck-em-coupon_btn_text' )|| '#ffffff';
		var clBg = val( 'ck-em-claim_btn_bg' )   || '#000000';
		var clTx = val( 'ck-em-claim_btn_text' ) || '#2aa8f8';
		var nCredit   = val( 'ck-em-note_credit' )   || '*Applied to account';
		var nPhysical = val( 'ck-em-note_physical' ) || 'Contact Us';
		var cR   = val( 'ck-em-coupon_btn_radius' ) || '4';
		var cFs  = val( 'ck-em-coupon_btn_size' )   || '13';
		var clR  = val( 'ck-em-claim_btn_radius' )  || '12';
		var clFs = val( 'ck-em-claim_btn_size' )    || '14';
		var rows = '';

		// Coupon
		rows += '<tr>' + tcell( 'A-1042', wBg, wTx ) +
			'<td style="vertical-align:middle;padding:6px 0;">' + prizeImg() +
			'<strong style="vertical-align:middle;">Discount Code</strong><br>' +
			'<small>Click to Apply Coupon: <a href="#" style="background:' + cBg + ';color:' + cTx +
			';padding:8px 12px;border-radius:' + cR + 'px;font-size:' + cFs + 'px;text-decoration:none;display:inline-block;font-weight:bold;">SAVE20</a></small>' +
			'</td></tr>' + spacer();

		// Product (claim button)
		rows += '<tr>' + tcell( 'A-1044', wBg, wTx ) +
			'<td style="vertical-align:middle;padding:6px 0;"><table cellpadding="0" cellspacing="0" border="0"><tr>' +
			'<td style="vertical-align:middle;padding-right:8px;">' + prizeImg() + '</td>' +
			'<td style="vertical-align:middle;"><a href="#" style="background:' + clBg + ';color:' + clTx + ';border:2px solid ' + clTx +
			';padding:10px 14px;border-radius:' + clR + 'px;text-decoration:none;font-weight:800;display:inline-block;text-align:center;line-height:1.2;">' +
			'<span style="display:block;font-size:' + clFs + 'px;">Free Mug</span><span style="display:block;font-size:10px;font-weight:600;">CLICK ME</span></a></td>' +
			'</tr></table></td></tr>' + spacer();

		// Cash / account credit
		rows += '<tr>' + tcell( 'A-1045', wBg, wTx ) +
			'<td style="vertical-align:middle;padding:6px 0;"><table cellpadding="0" cellspacing="0" border="0"><tr>' +
			'<td style="vertical-align:middle;padding-right:8px;">' + prizeImg() + '</td>' +
			'<td style="vertical-align:middle;"><strong>&pound;50 Account Credit</strong><br><span style="font-size:11px;color:#666;">' + esc( nCredit ) + '</span></td>' +
			'</tr></table></td></tr>' + spacer();

		// Physical
		rows += '<tr>' + tcell( 'A-1046', wBg, wTx ) +
			'<td style="vertical-align:middle;padding:6px 0;"><table cellpadding="0" cellspacing="0" border="0"><tr>' +
			'<td style="vertical-align:middle;padding-right:8px;">' + prizeImg() + '</td>' +
			'<td style="vertical-align:middle;"><strong>Signed Football Shirt</strong><br><span style="font-size:11px;color:#666;">' + esc( nPhysical ) + '</span></td>' +
			'</tr></table></td></tr>';

		return '<div style="margin-top:10px;"><table width="100%" cellpadding="0" cellspacing="0" border="0">' +
			'<thead><tr><th style="padding:8px 12px 8px 0;text-align:left;font-size:12px;">Ticket #</th>' +
			'<th style="padding:8px 0 8px 12px;text-align:left;font-size:12px;">Prize</th></tr></thead>' +
			'<tbody>' + rows + '</tbody></table></div>';
	}

	function render() {
		var enabled = document.getElementById( 'ck-em-enabled' );
		var subject = val( 'ck-em-subject' ).replace( /\*PRODUCT|\{product_name\}/g, 'Summer Giveaway' );
		var message = fillTags( val( 'ck-em-message' ) );
		var disc    = val( 'ck-em-disc-instant' );
		var tBg  = val( 'ck-em-ticket_bg' )  || '#2aa8f8';
		var tTx  = val( 'ck-em-ticket_text' )|| '#000000';
		var wBg  = val( 'ck-em-win_ticket_bg' )  || '#d4af37';
		var wTx  = val( 'ck-em-win_ticket_text' )|| '#000000';

		var off = ( enabled && ! enabled.checked )
			? '<div style="background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;font-size:11px;padding:6px 10px;border-radius:6px;margin-bottom:10px;text-align:center;">Emails are currently disabled — this is how they would look.</div>'
			: '';

		var heading = esc( val( 'ck-em-prize_heading' ) || 'Your Instant Wins' );
		var store   = esc( WC.store || 'Your Store' );

		// Six tickets in the order: two non-winners (normal badge) + four winners (winning badge).
		var allTickets =
			badge( 'A-1041', tBg, tTx ) + badge( 'A-1043', tBg, tTx ) +
			badge( 'A-1042', wBg, wTx ) + badge( 'A-1044', wBg, wTx ) +
			badge( 'A-1045', wBg, wTx ) + badge( 'A-1046', wBg, wTx );

		var orderEmail =
			wcHeader() +
			'<div class="em-body">' + off +
				( disc ? '<div class="em-disc">' + disc + '</div>' : '' ) +
				'<p style="font-size:13px;font-weight:700;margin:0 0 8px;">Your Tickets</p>' +
				'<div style="margin-bottom:6px;">' + allTickets + '</div>' +
				'<p style="font-size:14px;font-weight:800;margin:18px 0 4px;color:' + ( WC.text || '#222' ) + ';">' + heading + '</p>' +
				prizeTable( wBg, wTx ) +
			'</div>' +
			'<div class="em-foot">' + store + ' &bull; order confirmation</div>';

		var revealEmail =
			wcHeader() +
			'<h1 style="font-size:18px;font-weight:700;color:' + ( WC.text || '#222' ) + ';margin:20px 20px 0;">' + esc( subject ) + '</h1>' +
			'<div class="em-body">' + message + '</div>' +
			'<div class="em-foot">' + store + ' &bull; instant reveal email</div>';

		var box = document.getElementById( 'ck-email-preview' );
		if ( box ) {
			box.innerHTML =
				'<div class="em-label">Order &amp; tickets email</div>' +
				'<div class="ck-email-mock">' + orderEmail + '</div>' +
				'<div class="em-label" id="ck-preview-reveal" style="margin-top:18px;">Instant reveal email &mdash; sent per winning prize</div>' +
				'<div class="ck-email-mock">' + revealEmail + '</div>';
		}
	}

	document.addEventListener( 'input', function ( e ) {
		if ( ! e.target.closest || ! e.target.closest( '.ck-email-admin' ) ) { return; }
		// Update the slider's "Npx" readout.
		if ( e.target.classList && e.target.classList.contains( 'ck-slider' ) ) {
			var out = document.getElementById( 'ck-out-' + e.target.name );
			if ( out ) { out.textContent = e.target.value + 'px'; }
		}
		render();
	} );
	document.addEventListener( 'change', function ( e ) {
		if ( e.target.id === 'ck-em-enabled' ) { render(); }
	} );

	// Tab switching
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '.fbp-tab-btn' );
		if ( ! btn ) { return; }
		var tab = btn.getAttribute( 'data-tab' );
		document.querySelectorAll( '.fbp-tab-btn' ).forEach( function ( b ) { b.classList.remove( 'active' ); } );
		document.querySelectorAll( '.fbp-tab-section' ).forEach( function ( s ) { s.classList.remove( 'active' ); } );
		btn.classList.add( 'active' );
		var sec = document.querySelector( '.fbp-tab-section[data-tab="' + tab + '"]' );
		if ( sec ) { sec.classList.add( 'active' ); }

		// Scroll the preview to the matching email: reveal tab → reveal email, else top.
		var body = document.querySelector( '.ck-preview-panel-body' );
		if ( body ) {
			if ( tab === 'reveal' ) {
				var target = document.getElementById( 'ck-preview-reveal' );
				if ( target ) {
					var top = target.getBoundingClientRect().top - body.getBoundingClientRect().top + body.scrollTop - 10;
					body.scrollTo( { top: top, behavior: 'smooth' } );
				}
			} else {
				body.scrollTo( { top: 0, behavior: 'smooth' } );
			}
		}
	} );

	document.addEventListener( 'DOMContentLoaded', render );
	render();
} )();
