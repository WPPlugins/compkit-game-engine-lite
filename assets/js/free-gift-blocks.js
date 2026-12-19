/**
 * CompKit Game Engine: free gift rows in the WooCommerce block cart and checkout.
 *
 * A prize won as a free gift is added to the cart with the item data
 * "_free_gift" = "1". In the block-based cart and checkout this script:
 *  - adds the class "free-gift-row" to that cart row, so it can be styled,
 *  - hides the quantity picker for it (a won prize has a fixed quantity),
 *  - stops it being counted by "is this item in the cart" checks.
 *
 * Plain JavaScript, no build step: this file is the source.
 */
( function () {
	'use strict';

	function isFreeGift( args ) {
		var cartItem = args && args.cartItem;
		if ( ! cartItem || ! cartItem.item_data ) {
			return false;
		}
		return cartItem.item_data.some( function ( itemData ) {
			return itemData.key === '_free_gift' && itemData.value === '1';
		} );
	}

	function initFreeGiftFilters() {
		if ( ! window.wc || ! window.wc.blocksCheckout ) {
			return;
		}

		var registerCheckoutFilters =
			window.wc.blocksCheckout.registerCheckoutFilters ||
			window.wc.blocksCheckout.__experimentalRegisterCheckoutFilters;

		if ( typeof registerCheckoutFilters !== 'function' ) {
			return;
		}

		registerCheckoutFilters( 'compkit-free-gift', {
			cartItemClass: function ( classList, extensions, args ) {
				return isFreeGift( args ) ? classList + ' free-gift-row' : classList;
			},
			cartItemQuantity: function ( qtyUI, extensions, args ) {
				return isFreeGift( args ) ? null : qtyUI;
			},
			itemIsInCart: function ( defaultValue, extensions, args ) {
				return isFreeGift( args ) ? false : defaultValue;
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initFreeGiftFilters );
	} else {
		initFreeGiftFilters();
	}
} )();
