=== CompKit Game Engine Lite ===
Contributors: kriscreates
Tags: woocommerce, giveaway, instant win, competition, prize reveal
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.6.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Animated instant-win prize reveals for WooCommerce competitions and giveaways, with order emails held until the customer has seen their prize.

== Description ==

CompKit Game Engine Lite turns the moment a customer finds out what they have won into something worth watching.

When a customer enters a competition with instant-win prizes, the order confirmation page shows each ticket as an animated reveal: a gift box that opens, an envelope that unfolds, or a card that flips. Winning tickets reveal the prize; the rest say so kindly.

= Included free =

* **Instant Reveal** - Gift Box, Envelope or Flip Card animation on the order confirmation page.
* **Your brand** - reveal accent colour, ticket table header and accent colours.
* **Your words** - ticket title, the click-to-reveal instruction, and the win and lose messages.
* **Per-product overrides** - a different style, colours and wording on any individual competition.
* **Live preview** - see every change on the settings screen as you make it.
* **Reveal-friendly order emails** - WooCommerce order emails are held back until the customer has revealed their prizes, so an email never spoils the surprise. Order emails you have switched off in WooCommerce stay off.

Nothing is locked, there are no limits, and Lite never asks for a key.

= Works with =

CompKit Game Engine Lite shows the instant-win results of a competition plugin. Any one of these works:

* **CompKit Ticket Machine Lite** - free, for giveaways. Install it from Plugins > Add New.
* **CompKit Ticket Machine** - for shops that sell tickets.
* **Giveaway for WooCommerce** by Flintop (formerly Lottery for WooCommerce).
* **WooCommerce Lottery** with the Pick Number add-on, by WPGenie.

= Premium games =

CompKit also makes nine interactive reveal games: Spin the Wheel, Slot Machine, Scratch Card, Football Penalty, Race Car, Grab Claw, Balloon Pop, Darts and Boxing. Each comes with ready-made looks and can be restyled to match your brand. They are sold separately on the CompKit website and are not included in this plugin. CompKit Game Engine Lite works fully on its own and does not need them.

You can try any of them first with the free online game builder at https://demos.kriscreates.co.uk/compkit/design-your-game/ - pick a game and a look, add your own logo, words and colours, and play it exactly as your customers would. No sign-up.

== Source code ==

Every JavaScript and CSS file in this plugin is the original, human-readable source. Nothing is minified, compiled or bundled, and there is no build step: the files in `assets/js`, `assets/css` and `instant-reveal-display-addon` are exactly what the developer edits. The plugin includes no third-party libraries; it uses the copies of jQuery and the colour picker that ship with WordPress.

== Installation ==

1. Install and activate WooCommerce and a competition plugin from the list above (CompKit Ticket Machine Lite is free).
2. Install CompKit Game Engine Lite from Plugins > Add New, or upload the zip, and activate it.
3. Open **CompKit Lite > Instant Reveal Settings** to choose a style and colours.
4. Add your competition products to the **Instant Reveal** category. The reveal appears on the order confirmation page for those products.

== Frequently Asked Questions ==

= Does CompKit Game Engine Lite contact any external server? =

No. Everything runs on your site. The dashboard links to the CompKit website for documentation, the game builder and the premium games, but nothing is sent to it or loaded from it.

= Which competition plugin do I need? =

Any one from the Works with list. If you do not have one yet, CompKit Ticket Machine Lite is free and runs giveaways with numbered entries and instant wins.

= Do I need the premium games? =

No. Instant Reveal and the reveal-friendly order emails are complete on their own.

= Can I try a premium game before buying it? =

Yes. The online game builder runs the real games on a demo order. Your design can be downloaded and imported once you have the game.

= Will my settings be kept if I upgrade to the premium games later? =

Yes. CompKit Game Engine Lite and the full CompKit engine use the same settings.

== Screenshots ==

1. On the order confirmation page, the customer clicks to reveal and sees what each ticket won.
2. Three reveal styles: Gift Box, Envelope and Flip Card.
3. Instant Reveal settings with a live preview.
4. Reveal-friendly order email settings.
5. The CompKit Lite dashboard.
6. The premium games and their ready-made looks.

== Changelog ==

= 3.6.1 =

* Security hardening: the instant-winner list on WPGenie competitions is worked out once and cached until a ticket is played, product category input is cleaned on save, imported Instant Reveal settings are cleaned straight after decoding, and the last inline scripts are now real files.
* Code tidy-up: every script and stylesheet is shipped as plain, readable source, admin pages decide what to load from the current screen instead of the address bar, and the product editor's per-competition settings now check the form's nonce and the user's permission before saving.

= 3.5.3 =

* Security: every prize claim link in the winner emails must now carry its signature. Links sent before 3.0.97 had none and are refused; those winners can ask the shop to add their prize by hand.
* Security: coupon prize links in the emails are signed too, and only put the coupon in the basket when the signature matches. Older coupon links do nothing, and the code can still be typed at the basket.
* Admin screens: their CSS and JavaScript now load as real files instead of output-buffered inline blocks, and every settings save checks its nonce and the user's permission separately.

= 3.4.10 =

* Works with Ticket Machine Lite, which names its functions and hooks cktm_ for WordPress.org. Flintop and the full Ticket Machine work as before.

= 3.4.9 =

* Fixed: the order-received page no longer sends unpaid or on-hold orders back to checkout; unpaid competition orders go to their own pay page
* Updated: settings, functions and hooks use the compkit_ prefix (older names still work)
* Updated: inline CSS and JS go through the WordPress script queue; Instant Reveal and coupon requests check a nonce

= 3.4.8 =

* Fixed: after an Instant Reveal opened, an empty space and the "Click to reveal your prize" line stayed on the order page on some themes. Both now go once the prize shows.
* CompKit screens are now kept clear of other plugins' notices and warnings. They still show everywhere else in your admin.

= 3.1.0 =

* Instant Reveal: the live preview no longer hides your ticket numbers behind the gift box.

= 3.0.98 =

* Prize claim links in order emails now only work for the winning ticket and the prize it won, and each prize can be claimed once.
* Your competition's public ticket lists and searches are now protected against tampered requests, and the customer and coupon searches are for shop staff only.

= 3.0.81 =

* Order emails held until the reveal: once released, a completed order gets just the Completed Order email instead of Processing and Completed together, and an order email you have switched off in WooCommerce > Settings > Emails stays off. It used to be sent anyway.

= 3.0.40 =

* Instant reveal emails now carry the prize group image.
* The final customer order email is sent once the last ticket in the order is revealed - revealing a whole item at once no longer loses the release.

= 3.0.39 =

* Held emails are sent anyway 6 hours after the order, so a customer who never plays still gets their confirmation and ticket numbers.

= 3.0.26 =

* Asset URLs now carry the plugin version, so a shipped CSS fix is not defeated by browser cache

= 3.0.25 =

* Unscoped .hidden rule in instant-reveal.css hid the whole Product data type dropdown

