/* Prize images (CompKit) box - media picker, remove, refresh. Saves over AJAX. */
jQuery(function ($) {
	var $box = $('#ckwpg-prize-images');
	if (!$box.length || typeof compkitPrizeImages === 'undefined') { return; }

	function send(data) {
		$box.addClass('ckwpg-busy');
		return $.post(window.ajaxurl, $.extend({
			action: 'ckwpg_prize_image',
			nonce: compkitPrizeImages.nonce,
			post_id: compkitPrizeImages.post_id
		}, data)).done(function (res) {
			if (res && res.success) { $box.find('.ckwpg-rows').html(res.data.html); }
		}).always(function () {
			$box.removeClass('ckwpg-busy');
		});
	}

	// attr(), not data(): a prize called "100" must stay a string.
	function keyOf(el) { return $(el).closest('.ckwpg-row').attr('data-key'); }

	$box.on('click', '.ckwpg-choose', function (e) {
		e.preventDefault();
		var key = keyOf(this);
		var frame = wp.media({
			title: compkitPrizeImages.title,
			button: { text: compkitPrizeImages.button },
			library: { type: 'image' },
			multiple: false
		});
		frame.on('select', function () {
			var picked = frame.state().get('selection').first().toJSON();
			send({ key: key, attachment_id: picked.id });
		});
		frame.open();
	});

	$box.on('click', '.ckwpg-remove', function (e) {
		e.preventDefault();
		send({ key: keyOf(this), attachment_id: 0 });
	});

	$box.on('click', '.ckwpg-refresh', function (e) {
		e.preventDefault();
		send({});
	});
});
