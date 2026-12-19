/* Products list, Quick Edit: only one game category can be ticked at a time. */
(function () {
    var gameIds = window.compkitQuickEdit.gameIds;

    /**
     * Attach mutual-exclusion listeners to all game-category checkboxes
     * inside a given quick-edit row element.
     */
    function bindQuickEditRow( row ) {
        var checkboxes = row.querySelectorAll(
            'ul.product_cat-checklist input[type="checkbox"]'
        );

        checkboxes.forEach( function ( cb ) {
            if ( gameIds.indexOf( parseInt( cb.value, 10 ) ) === -1 ) return;

            cb.addEventListener( 'change', function () {
                if ( ! this.checked ) return;

                // Uncheck every other game category in this same row
                checkboxes.forEach( function ( other ) {
                    if (
                        other !== cb &&
                        gameIds.indexOf( parseInt( other.value, 10 ) ) !== -1
                    ) {
                        other.checked = false;
                    }
                } );
            } );
        } );
    }

    // WooCommerce re-renders the quick-edit row each time it opens.
    // Watch for the inline-edit row appearing in the products table.
    var observer = new MutationObserver( function ( mutations ) {
        mutations.forEach( function ( mutation ) {
            mutation.addedNodes.forEach( function ( node ) {
                if ( node.nodeType !== 1 ) return;

                // The quick-edit row is a <tr> with class "inline-edit-row"
                if ( node.classList && node.classList.contains( 'inline-edit-row' ) ) {
                    bindQuickEditRow( node );
                }

                // Also catch if it appears nested inside an added node
                var rows = node.querySelectorAll
                    ? node.querySelectorAll( 'tr.inline-edit-row' )
                    : [];
                rows.forEach( bindQuickEditRow );
            } );
        } );
    } );

    var table = document.getElementById( 'the-list' );
    if ( table ) {
        observer.observe( table, { childList: true, subtree: true } );
    }
})();
