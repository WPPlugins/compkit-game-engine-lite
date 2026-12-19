<?php
/**
 * The customer's order pages: where the games sit in the order table, which
 * prize rows stay hidden until a game reveals them, who may see an order, and
 * the product list's quick edit for game categories.
 *
 * Shared by every edition (CompKit, Lite, white-label). It was in each
 * edition's main file until 3.4.9.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Order pages only: the stylesheet places the play buttons in the order table
// and hides the prize rows a game is still to reveal. Nothing else needs it.
add_action('wp_enqueue_scripts', function () {

    if (is_admin() || ! function_exists('is_wc_endpoint_url')) {
        return;
    }

    if (! is_wc_endpoint_url('order-received') && ! is_wc_endpoint_url('view-order')) {
        return;
    }

    wp_enqueue_style(
        'compkit-order-games',
        COMPKIT_ENGINE_URL . 'assets/css/style.css',
        [],
        compkit_engine_asset_version()
    );

});

/*
 * Hide the prize rows a game is still to reveal, before the page is sent, so
 * the prize never flashes up ahead of the game.
 *
 * Through WordPress's own template output buffer (6.9+), which opens and closes
 * the buffer itself, rather than a buffer of our own left open for the rest of
 * the request. On older WordPress the full engine keeps its previous buffer
 * (includes/legacy-names.php); Lite shows the rows as the competition plugin
 * prints them.
 */
add_filter('wp_template_enhancement_output_buffer', function ($html) {

    if (
        !function_exists('is_wc_endpoint_url') ||
        (!is_wc_endpoint_url('order-received') && !is_wc_endpoint_url('view-order'))
    ) {
        return $html;
    }

    return compkit_filter_prize_rows((string) $html);
});


/**
 * The ticket NUMBER a prize row prints, from whatever a game's data-tickets
 * holds for one ticket. The prize message's first <b> is the ticket number
 * ({ticket_number} in the giveaway plugin's template), but most games put the
 * ticket's post ID on the page - racecar a bare ID, darts and balloon pop
 * {ticket_id, order_id}, boxing {ticket_id, number}. Matching IDs against
 * numbers never hit, so those games' prize rows were never hidden.
 */
function compkit_ticket_number_of( $t ): string {
    if ( is_array( $t ) ) {
        if ( isset( $t['number'] ) && $t['number'] !== '' ) return trim( (string) $t['number'] );
        $t = $t['ticket_id'] ?? '';
    }
    $id = (int) $t;
    if ( $id > 0 && compkit_lottery_active() ) {
        $ticket = compkit_lottery_ticket( $id );
        if ( $ticket && method_exists( $ticket, 'get_lottery_ticket_number' ) ) {
            $n = trim( (string) $ticket->get_lottery_ticket_number() );
            if ( $n !== '' ) return $n;
        }
    }
    return trim( (string) $t );
}

/**
 * Filter unwanted prize rows BEFORE output (no flicker)
 */
function compkit_filter_prize_rows($html) {

    if (strpos($html, 'prize-thankyou-container') === false) {
        return $html;
    }

    libxml_use_internal_errors(true);

    $dom = new DOMDocument();
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);

    $xpath = new DOMXPath($dom);

    $ticketMap = [];

    /**
     * ======================
     * SCRATCHCARD
     * ======================
     */
    foreach ($xpath->query("//*[contains(@class, 'scratch-reveal-thankyou-container')]") as $node) {
        $data = $node->getAttribute('data-tickets');
        $tickets = json_decode($data, true);

        if (is_array($tickets)) {
            foreach ($tickets as $t) {
                if (($t['prize_type'] ?? '') === 'product') {
                    $ticketMap[trim((string)$t['ticket'])] = 'scratchcard';
                }
            }
        }
    }

    /**
     * ======================
     * SPIN
     * ======================
     */
    foreach ($xpath->query("//*[contains(@class, 'spinbolt-wheel-data')]") as $node) {
        $data = $node->getAttribute('data-wheel');
        $wheel = json_decode($data, true);

        if (!empty($wheel['spins'])) {
            foreach ($wheel['spins'] as $t) {
                if (!empty($t['is_win'])) {
                    $ticketMap[trim((string)$t['ticket'])] = 'spin';
                }
            }
        }
    }

    /**
     * ======================
     * SLOTS
     * ======================
     */
    foreach ($xpath->query("//*[contains(@class, 'slots-thankyou-container')]//table//tr") as $tr) {
        $td = $xpath->query(".//td[1]", $tr)->item(0);
        if ($td) {
            $ticket = trim($td->nodeValue);
            if (!isset($ticketMap[$ticket])) {
                $ticketMap[$ticket] = 'slots';
            }
        }
    }

    /**
     * ======================
     * FOOTBALL
     * ======================
     */
    foreach ($xpath->query("//*[contains(@class, 'football-thankyou-container')]//table//tr") as $tr) {
        $td = $xpath->query(".//td[1]", $tr)->item(0);
        if ($td) {
            $ticket = trim($td->nodeValue);
            if (!isset($ticketMap[$ticket])) {
                $ticketMap[$ticket] = 'football';
            }
        }
    }

    /**
     * ======================
     * RACECAR
     * ======================
     */
    foreach ($xpath->query("//*[contains(@class, 'racecar-game-data')]") as $node) {
        $tickets = json_decode($node->getAttribute('data-tickets'), true);
        if (is_array($tickets)) {
            foreach ($tickets as $t) {
                $ticket = compkit_ticket_number_of($t);
                if ($ticket !== '' && !isset($ticketMap[$ticket])) {
                    $ticketMap[$ticket] = 'racecar';
                }
            }
        }
    }
    /**
     * ======================
     * DARTS
     * ======================
     */
    foreach ($xpath->query("//*[contains(@class, 'darts-game-data')]") as $node) {
        $tickets = json_decode($node->getAttribute('data-tickets'), true);
        if (is_array($tickets)) {
            foreach ($tickets as $t) {
                $ticket = compkit_ticket_number_of($t);
                if ($ticket !== '' && !isset($ticketMap[$ticket])) {
                    $ticketMap[$ticket] = 'darts';
                }
            }
        }
    }

    /**
     * ======================
     * BALLOON POP
     * ======================
     */
    foreach ($xpath->query("//*[contains(@class, 'balloon-pop-game-data')]") as $node) {
        $tickets = json_decode($node->getAttribute('data-tickets'), true);
        if (is_array($tickets)) {
            foreach ($tickets as $t) {
                $ticket = compkit_ticket_number_of($t);
                if ($ticket !== '' && !isset($ticketMap[$ticket])) {
                    $ticketMap[$ticket] = 'balloon-pop';
                }
            }
        }
    }

    /**
     * ======================
     * BOXING
     * ======================
     */
    foreach ($xpath->query("//*[contains(@class, 'boxing-game-data')]") as $node) {
        $tickets = json_decode($node->getAttribute('data-tickets'), true);
        if (is_array($tickets)) {
            foreach ($tickets as $t) {
                $ticket = compkit_ticket_number_of($t);
                if ($ticket !== '' && !isset($ticketMap[$ticket])) {
                    $ticketMap[$ticket] = 'boxing';
                }
            }
        }
    }
    /**
     * ======================
     * GRABCLAW
     * ======================
     */
    foreach ($xpath->query("//*[contains(@class, 'grabclaw-thankyou-container')]//table//tr") as $tr) {
        $td = $xpath->query(".//td[1]", $tr)->item(0);
        if ($td) {
            $ticket = trim($td->nodeValue);
            if (!isset($ticketMap[$ticket])) {
                $ticketMap[$ticket] = 'grabclaw';
            }
        }
    }
    /**
     * ======================
     * INSTANT REVEAL (fallback)
     * ======================
     */
    foreach ($xpath->query("//tr[contains(@class, 'instant-reveal-thankyou-container')]//table//tr") as $tr) {
        $td = $xpath->query(".//td[1]", $tr)->item(0);
        if ($td) {
            $ticket = trim($td->nodeValue);
            if (!isset($ticketMap[$ticket])) {
                $ticketMap[$ticket] = 'instant-reveal';
            }
        }
    }

    /**
     * ======================
     * APPLY CLASSES ONLY (NO REMOVAL)
     * ======================
     */
    foreach ($xpath->query("//tr[contains(@class, 'prize-thankyou-container')]") as $row) {

        $ticketNode = $xpath->query(".//*[contains(@class, 'lty-instant-win-gift-product-message')]//b", $row)->item(0);

        if (!$ticketNode) {
            continue;
        }

        $ticket = trim($ticketNode->nodeValue);

        if (isset($ticketMap[$ticket])) {

            $source = $ticketMap[$ticket];

            $existingClass = $row->getAttribute('class');
            $row->setAttribute(
                'class',
                trim($existingClass . ' prize-from-' . $source)
            );
        }
    }

    return $dom->saveHTML();
}
/**
 * On order pages, remove the "Ticket Number(s)" meta for items that belong
 * to a game category — those items show a play button instead.
 * This is PHP-side so it works regardless of CSS caching.
 */
add_filter( 'woocommerce_order_item_get_formatted_meta_data', function ( $formatted_meta, $item ) {

    // Only run on frontend order pages
    if ( is_admin() ) return $formatted_meta;
    if ( ! is_wc_endpoint_url( 'view-order' ) && ! is_order_received_page() ) return $formatted_meta;

    $product = $item->get_product();
    if ( ! $product ) return $formatted_meta;

    // All game category slugs — items in these categories show a play button
    $game_cats = apply_filters( 'compkit_game_category_slugs', [
        'instant-reveal',
        'scratchcard',
        'spin',
        'slots',
        'racecar',
        'football',
        'claw-machine',
        'balloon-pop',
        'darts',
        'boxing',
    ] );

    $is_game = false;
    foreach ( $game_cats as $cat ) {
        if ( has_term( $cat, 'product_cat', $product->get_id() ) ) {
            $is_game = true;
            break;
        }
    }

    if ( ! $is_game ) return $formatted_meta;

    // A game category alone isn't enough: when the competition fails the game
    // gate (WPGenie), no game renders, so the ticket numbers must stay visible.
    if ( function_exists( 'compkit_lottery_product_can_play' ) && ! compkit_lottery_product_can_play( $product->get_id() ) ) return $formatted_meta;

    // Strip any meta whose label contains "ticket" (case-insensitive)
    foreach ( $formatted_meta as $meta_id => $meta ) {
        $label = strtolower( wp_strip_all_tags( $meta->display_key ?? '' ) );
        if ( strpos( $label, 'ticket' ) !== false ) {
            unset( $formatted_meta[ $meta_id ] );
        }
    }

    return $formatted_meta;

}, 10, 2 );

function compkit_is_order_paid( int $order_id ): bool {

    if ( ! $order_id ) return false;

    $order = wc_get_order( $order_id );

    if ( ! $order ) return false;

    return $order->is_paid();
}

function compkit_current_user_owns_order( int $order_id ): bool {

    $order = wc_get_order( $order_id );

    if ( ! $order ) return false;

    // Guests: WooCommerce sets the order key in the URL — verified by WC itself.
    if ( ! is_user_logged_in() ) return true;

    return (int) $order->get_customer_id() === get_current_user_id();
}

/*
 * A competition order that still needs paying goes to the page that takes
 * payment for THAT order, so nobody plays a game on tickets nobody paid for.
 *
 * Only competition orders, and only "needs payment" (pending / failed). This
 * used to send every unpaid order, for any product, to the empty checkout: an
 * on-hold bank-transfer or cheque order never saw its thank-you page or the
 * payment instructions on it. On-hold orders are now left alone.
 */
add_action( 'template_redirect', function () {

    if ( ! is_wc_endpoint_url( 'order-received' ) ) return;

    $order_id = absint( get_query_var( 'order-received' ) );

    if ( ! $order_id ) return;

    $order = wc_get_order( $order_id );

    if ( ! $order || ! compkit_lottery_order_ticket_ids( $order ) ) return;

    if ( $order->needs_payment() ) {
        wp_safe_redirect( $order->get_checkout_payment_url() );
        exit;
    }

    if ( ! compkit_current_user_owns_order( $order_id ) ) {
        wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
        exit;
    }

} );

/**
 * Quick Edit: enforce single-selection for game categories.
 * When the user checks a game category checkbox, any other game
 * category checkbox in the same quick-edit panel is unchecked.
 */
add_action( 'admin_footer', function () {

    $screen = get_current_screen();
    if ( ! $screen || $screen->id !== 'edit-product' ) return;

    // The game category slugs — keep in sync with the compkit_game_category_slugs filter
    $game_cats = apply_filters( 'compkit_game_category_slugs', [
        'instant-reveal',
        'scratchcard',
        'spin',
        'slots',
        'racecar',
        'football',
        'claw-machine',
        'balloon-pop',
        'darts',
        'boxing',
    ] );

    // Resolve each slug to its term ID so we can match checkboxes by value
    $game_term_ids = [];
    foreach ( $game_cats as $slug ) {
        $term = get_term_by( 'slug', $slug, 'product_cat' );
        if ( $term ) {
            $game_term_ids[] = (int) $term->term_id;
        }
    }

    if ( empty( $game_term_ids ) ) return;

    ?>
    <?php compkit_enqueue_asset( 'script', 'compkit-quick-edit-game-cats', 'assets/js/admin/quick-edit-game-cats.js', [] ); ?>
    <?php compkit_asset_data( 'compkit-quick-edit-game-cats', 'compkitQuickEdit', array( 'gameIds' => $game_term_ids ) ); ?>
    <?php
} );
