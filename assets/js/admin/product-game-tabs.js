/* Product editor: shows each game tab only while its game category is ticked.
 *
 * Only the game a competition is SAVED in loads its tab and settings (engine
 * 3.5.2, compkit_editor_product_in_category): a new competition loads none, and
 * ticking another game loads nothing until the competition is saved. The notes
 * under Categories say which step is next. */
(function ($) {
    var tabMap         = window.compkitProductTabs.tabMap;
    var gameCatIds     = window.compkitProductTabs.gameCatIds;
    var gate           = window.compkitProductTabs.gate;
    var isNew          = !!window.compkitProductTabs.isNew;
    var hasPrizeGroups = !!gate.ready_on_load;
    var gateReady      = false;

    function esc(t) {
        return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    /* The button that saves this competition, in the page's own words: "Save
       Draft" (or a hosted site's own name for it) until it is published, then
       "Update". */
    function saveLabel() {
        return esc($.trim($('#save-post:visible').val() || '') || $.trim($('#publish').val() || '') || 'Save');
    }

    function gameName(termId) {
        return $.trim(getCb(termId).closest('label').text()) || 'this game';
    }

    // Find a game-category checkbox by term ID regardless of which metabox
    // markup WooCommerce/WP uses — search the whole page by value attribute.
    function getCb(termId) {
        return $('input[type="checkbox"][value="' + termId + '"]');
    }

    function getTabLi(tabKey) {
        return $('ul.product_data_tabs li.' + tabKey + '_tab');
    }

    /* --- Prize-group gate -------------------------------------------------
     *
     * Game categories only make sense once the product actually has instant
     * win prizes, so they stay hidden until it does.
     *
     * hasPrizeGroups is what the SERVER knew when the page rendered, i.e.
     * what was last saved. Gating on that alone meant the categories could
     * not appear until after a save: tick Instant Win Prizes, add a prize
     * group, and nothing happened — you had to save, reload, and only then
     * could you pick the game. Two round trips to configure one product.
     *
     * So the gate is re-evaluated live against LFW's own fields:
     *   #lty_instant_winners                        the enable checkbox
     *   lty_instant_winner_rules[<id>][group_id]    the per-rule group select
     *
     * Those rule rows are added and removed dynamically, so the listener is
     * delegated on document rather than bound to the selects themselves.
     */
    var $catList = $('#product_catdiv, #product_catchecklist, .product_cat-checklist').first();
    if ($catList.length && !$('.gaa-cat-locked').length) {
        $catList.after(
            '<p class="gaa-cat-locked" style="margin:8px 0 0; color:#888; font-size:12px;">' +
            gate.message +
            '</p>'
        );
    }

    /* WPGenie (WooCommerce Lottery + Pick Number): a game needs ticket
       numbers, instant win, at least one instant prize, and letter numbers
       OFF — the same four rules the save gate enforces. Prizes are added
       in Pick Number's own table, which saves over AJAX, so its rows are
       counted live as well as trusting what the server saw at load. */
    function wpgenieReady() {
        if (!$('#_lottery_use_pick_numbers').is(':checked')) return false;
        if (!$('#_lottery_instant_win').is(':checked')) return false;
        if ($('#_lottery_pick_number_alphabet').is(':checked')) return false;
        if (gate.has_prizes) return true;
        return $('#Lottery-pn-instant-prizes tbody tr').filter(function () {
            return !$(this).find('.dataTables_empty').length;
        }).length > 0;
    }

    function prizeGroupsReady() {

        if (gate.driver === 'wpgenie') return wpgenieReady();

        /* Instant wins off means there is nothing for a game to reveal, so
           this comes first and overrides everything below. */
        if (!$('#lty_instant_winners').is(':checked')) return false;

        /* Unlock on exactly what the save checks (compkit_flintop_product_problems):
           at least one Prize Group on this competition. This used to unlock as
           soon as "Grouped by prize" was picked, before any group existed, so a
           game could be ticked that the save then took off again without a word
           (engine 3.5.3).

           A group is created over AJAX the moment it is added, and the Prize
           groups table is redrawn after every add and remove, so the rows on
           the page are the live answer. Each row has a remove button carrying
           the group's ID. Where the table is not on the page, fall back to what
           the server knew at load. */
        var $groups = $('.lty-instant-winner-prize-groups-wrapper');
        if ($groups.length) {
            return $groups.find('.lty-remove-instant-winner-prize-group[data-prize_group_id]').length > 0;
        }
        return hasPrizeGroups;
    }

    function syncCatGate() {
        var ready = prizeGroupsReady();
        gateReady = ready;

        gameCatIds.forEach(function (id) {
            var $li = getCb(id).closest('li');
            if (ready) { $li.show(); } else { $li.hide(); }
        });

        $('.gaa-cat-locked').toggle(!ready);
        syncNotes();

        /* Tab visibility is deliberately NOT touched here. It is owned by the
           load-time sync and the checkbox handler below, both of which key off
           which category is actually ticked. Hiding a category row does not
           untick it, so a product saved in a game category keeps its settings
           tab — which is correct, and two places writing the same class would
           only race. */
    }

    /* The note under Categories, once games can be picked:
     *   no game ticked             -> pick one, then save;
     *   a game ticked, not loaded  -> save to load that game's settings.
     * Nothing when the ticked game's tab is already on the page. */
    function syncNotes() {
        $('.gaa-cat-pick, .gaa-cat-needs-save').remove();
        if (!gateReady || !$catList.length) return;

        var ticked = gameCatIds.filter(function (id) { return getCb(id).is(':checked'); });
        var label  = '<strong>' + saveLabel() + '</strong>';
        var style  = 'margin:8px 0 0; font-size:12px;';

        if (!ticked.length) {
            $catList.after(
                '<p class="gaa-cat-pick" style="' + style + ' color:#555;">' +
                'Tick the game for this competition, then press ' + label + '. ' +
                (isNew ? 'The game it is saved with is the one it uses, and its settings tab appears then.'
                       : 'Its settings tab appears once it is saved.') +
                '</p>'
            );
            return;
        }
        var tabKey = tabMap[ticked[0]];
        if (tabKey && !getTabLi(tabKey).length) {
            $catList.after(
                '<p class="gaa-cat-needs-save" style="' + style + ' color:#b26200;">' +
                'Press ' + label + ' to load the <strong>' + esc(gameName(ticked[0])) + '</strong> settings.' +
                '</p>'
            );
        }
    }

    syncCatGate();

    $(document).on(
        'change',
        '#lty_instant_winners, #lty_instant_winner_display_mode, ' +
        'select[name^="lty_instant_winner_rules"][name$="[group_id]"], ' +
        '#_lottery_use_pick_numbers, #_lottery_instant_win, #_lottery_pick_number_alphabet',
        syncCatGate
    );
    // Pick Number's prize table redraws after every add, edit and delete.
    $(document).on('draw.dt', '#Lottery-pn-instant-prizes table', syncCatGate);
    // Ticket Machine's Prize groups table is redrawn over AJAX after every add and remove.
    $(document).ajaxComplete(function (e, xhr, settings) {
        if (/action=lty_[a-z_]*prize_group/.test(String(settings && settings.data || ''))) {
            setTimeout(syncCatGate, 0);
        }
    });

    // --- Scroll to WC save errors so they are never missed ---
    var $wcError = $('.woocommerce-message.error, #woocommerce-product-updated.error, .notice-error');
    if ($wcError.length) {
        $('html, body').animate({ scrollTop: $wcError.first().offset().top - 40 }, 300);
    }

    // --- On load: enforce single selection and sync tab visibility ---
    // The PHP-side `woocommerce_product_data_tabs` filter only hides a
    // tab if the product is NOT in that game category, but it can't
    // correct products that already have more than one game category
    // saved (e.g. from before this gate existed). Do both here so the
    // page always loads with exactly one game tab visible.
    (function () {
        var checkedIds = gameCatIds.filter(function (id) {
            return getCb(id).is(':checked');
        });

        // If more than one game category is checked, keep only the first
        // and uncheck the rest.
        if (checkedIds.length > 1) {
            checkedIds.slice(1).forEach(function (id) {
                getCb(id).prop('checked', false);
            });
            checkedIds = checkedIds.slice(0, 1);
        }

        // Show only the tab for the selected game category; hide the rest.
        gameCatIds.forEach(function (id) {
            var tabKey = tabMap[id];
            if (!tabKey) return;
            var $li = getTabLi(tabKey);
            if (checkedIds.indexOf(id) !== -1) {
                $li.removeClass('gaa-tab-hidden');
            } else {
                $li.addClass('gaa-tab-hidden');
            }
        });
    })();

    // --- Tab visibility: enforce single game category selection ---
    // Listen broadly on document for any checkbox — we filter by gameCatIds
    // immediately, so every non-game checkbox is a no-op.
    $(document).on('change', 'input[type="checkbox"]', function () {
        var termId = parseInt($(this).val(), 10);
        if (isNaN(termId) || gameCatIds.indexOf(termId) === -1) return;

        // tabKey may be absent for categories with no per-product tab (instant-reveal)
        var tabKey = tabMap[termId];
        var $li    = tabKey ? getTabLi(tabKey) : $();

        if ($(this).is(':checked')) {
            // Uncheck every other game category and hide its tab.
            gameCatIds.forEach(function (otherId) {
                if (otherId === termId) return;
                var $otherCb = getCb(otherId);
                if ($otherCb.is(':checked')) {
                    $otherCb.prop('checked', false);
                    var otherKey = tabMap[otherId];
                    if (otherKey) {
                        var $otherLi = getTabLi(otherKey);
                        if ($otherLi.hasClass('active')) {
                            $('ul.product_data_tabs li:not(.gaa-tab-hidden):first a').trigger('click');
                        }
                        $otherLi.addClass('gaa-tab-hidden');
                    }
                }
            });
            if ($li.length) $li.removeClass('gaa-tab-hidden');
            /* Only the game the competition was SAVED in is loaded, so a newly
               ticked game has no tab to reveal until it is saved. syncNotes()
               says so, rather than appear to do nothing. */
            syncNotes();
        } else {
            syncNotes();
            if ($li.length) {
                if ($li.hasClass('active')) {
                    $('ul.product_data_tabs li:not(.gaa-tab-hidden):first a').trigger('click');
                }
                $li.addClass('gaa-tab-hidden');
            }
        }
    });
})(jQuery);
