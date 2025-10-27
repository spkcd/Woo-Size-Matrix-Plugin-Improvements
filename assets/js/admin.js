/**
 * Size Matrix Admin JavaScript
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        // Initialize tiers manager
        initTiersManager();
    });

    /**
     * Initialize tiers manager
     */
    function initTiersManager() {
        const $container = $('.smx-tiers-container');
        const $hiddenInput = $('input[id*="tiers_json"]');
        
        if (!$container.length || !$hiddenInput.length) {
            return;
        }

        // Add SKU button
        $('.smx-add-sku').on('click', function() {
            const template = $('#smx-sku-template').html();
            $container.append(template);
            syncTiersToInput();
        });

        // Remove SKU button (delegated)
        $container.on('click', '.smx-remove-sku', function() {
            if (confirm(smxAdmin.confirmRemoveSKU)) {
                $(this).closest('.smx-sku-group').fadeOut(300, function() {
                    $(this).remove();
                    syncTiersToInput();
                });
            }
        });

        // Add Tier button (delegated)
        $container.on('click', '.smx-add-tier', function() {
            const template = $('#smx-tier-template').html();
            $(this).prev('.smx-tiers-list').append(template);
            syncTiersToInput();
        });

        // Remove Tier button (delegated)
        $container.on('click', '.smx-remove-tier', function() {
            const $tiersList = $(this).closest('.smx-tiers-list');
            const tiersCount = $tiersList.find('.smx-tier-row').length;
            
            // Keep at least one tier
            if (tiersCount <= 1) {
                alert('Each SKU must have at least one tier.');
                return;
            }
            
            $(this).closest('.smx-tier-row').fadeOut(200, function() {
                $(this).remove();
                syncTiersToInput();
            });
        });

        // Duplicate Tier button (delegated)
        $container.on('click', '.smx-duplicate-tier', function() {
            const $currentRow = $(this).closest('.smx-tier-row');
            const $clone = $currentRow.clone();
            
            // Insert the cloned row after the current row
            $currentRow.after($clone);
            
            // Sync data to hidden input
            syncTiersToInput();
        });

        // Sync on input/change (delegated) - 'change' for select, 'input' for text/number
        $container.on('input change', '.smx-sku-name, .smx-tier-min, .smx-tier-max, .smx-tier-price', function() {
            syncTiersToInput();
        });

        // Sync on form submit - catch the WooCommerce settings form
        $('form').on('submit', function(e) {
            console.log('SMX: Form submit detected, syncing tiers...');
            syncTiersToInput();
        });
        
        // Also sync before the save button is clicked (belt and suspenders)
        $('.woocommerce-save-button, .woocommerce button[type="submit"], button[name="save"]').on('click', function() {
            console.log('SMX: Save button clicked, syncing tiers...');
            syncTiersToInput();
        });
    }

    /**
     * Sync tiers data to hidden input
     */
    function syncTiersToInput() {
        const $hiddenInput = $('input[id*="tiers_json"]');
        
        if (!$hiddenInput.length) {
            console.warn('SMX: Hidden tiers_json input not found');
            return;
        }
        
        const tiers = {};

        $('.smx-sku-group').each(function() {
            const $skuGroup = $(this);
            const sku = $skuGroup.find('.smx-sku-name').val();
            
            if (!sku || !sku.trim()) {
                return; // Skip empty SKUs
            }

            const skuTrimmed = sku.trim();
            tiers[skuTrimmed] = [];

            $skuGroup.find('.smx-tier-row').each(function() {
                const $row = $(this);
                const min = parseFloat($row.find('.smx-tier-min').val()) || 0;
                const max = parseFloat($row.find('.smx-tier-max').val()) || 0;
                const price = parseFloat($row.find('.smx-tier-price').val()) || 0;

                if (min > 0 && max > 0 && price > 0) {
                    tiers[skuTrimmed].push({
                        min: min,
                        max: max,
                        price: price
                    });
                }
            });

            // Remove SKU if no valid tiers
            if (tiers[skuTrimmed].length === 0) {
                delete tiers[skuTrimmed];
            }
        });

        // Update hidden input with formatted JSON
        const tiersJSON = JSON.stringify(tiers, null, 2);
        $hiddenInput.val(tiersJSON);
        
        console.log('SMX: Synced tiers to hidden input', {
            hiddenInputName: $hiddenInput.attr('name'),
            hiddenInputId: $hiddenInput.attr('id'),
            tiersData: tiers,
            tiersJSON: tiersJSON
        });
    }

})(jQuery);