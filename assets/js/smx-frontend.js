/**
 * Size Matrix Frontend JavaScript
 *
 * @package SMatrix_Ordering
 * @since 1.0.0
 */

(function($) {
    'use strict';

    /**
     * Size Matrix Controller
     */
    var SizeMatrixController = {
        
        // State tracking
        initialized: false,
        $sizeAddonBlock: null,
        $form: null,
        $qtyJsonInput: null,
        $wooQtyInput: null,
        $totalDisplay: null,
        reinitTimer: null,
        observerActive: false,
        
        /**
         * Initialize the controller
         */
        init: function() {
            var self = this;
            
            if (typeof smxVars === 'undefined') {
                self.log('smxVars not defined, aborting initialization');
                return;
            }
            
            self.log('Initializing Size Matrix Controller');
            
            // Wait for DOM to be ready
            $(document).ready(function() {
                self.findAndSetupSizeMatrix();
                self.startReinitMonitor();
                self.setupMutationObserver();
            });
        },
        
        /**
         * Find and setup the size matrix add-on block
         */
        findAndSetupSizeMatrix: function() {
            var self = this;
            
            // Find the form first
            self.$form = $(smxVars.selectors.variationForm);
            
            if (!self.$form.length) {
                self.$form = $('form.cart');
            }
            
            if (!self.$form.length) {
                self.log('No product form found, will retry');
                return false;
            }
            
            // Find the YITH add-on block matching our title
            self.$sizeAddonBlock = null;
            
            $(smxVars.selectors.yithAddonBlock).each(function() {
                var $block = $(this);
                var $titleElement = $block.find(smxVars.selectors.yithAddonTitle);
                var title = $titleElement.text().trim();
                
                // Check if this block matches our configured title
                if (title === smxVars.sizeAddonTitle) {
                    // Verify it has checkbox inputs
                    var $checkboxes = $block.find('input[type="checkbox"]');
                    
                    if ($checkboxes.length > 0) {
                        self.$sizeAddonBlock = $block;
                        self.log('Found size add-on block with ' + $checkboxes.length + ' checkboxes');
                        return false; // Break the loop
                    }
                }
            });
            
            if (!self.$sizeAddonBlock) {
                self.log('Size add-on block not found, will retry');
                return false;
            }
            
            // Setup the matrix
            self.setupMatrix();
            self.initialized = true;
            
            return true;
        },
        
        /**
         * Setup the matrix interface
         */
        setupMatrix: function() {
            var self = this;
            
            self.log('Setting up matrix interface');
            
            // Remove any previous setup to avoid duplicates
            self.cleanup();
            
            // Create hidden JSON input for size quantities
            self.createQtyJsonInput();
            
            // Setup each checkbox option
            self.$sizeAddonBlock.find('input[type="checkbox"]').each(function() {
                self.setupCheckboxOption($(this));
            });
            
            // Create and insert total display
            self.createTotalDisplay();
            
            // Ensure WooCommerce quantity input exists
            self.ensureWooQtyInput();
            
            // Bind events
            self.bindEvents();
            
            // Initial calculation
            self.recalculate();
            
            self.log('Matrix setup complete');
        },
        
        /**
         * Create the hidden JSON input for size quantities
         */
        createQtyJsonInput: function() {
            var self = this;
            
            // Remove existing if present
            self.$form.find('input[name="smatrix_qty_json"]').remove();
            
            // Create new hidden input
            self.$qtyJsonInput = $('<input>', {
                type: 'hidden',
                name: 'smatrix_qty_json',
                value: '{}'
            });
            
            self.$form.append(self.$qtyJsonInput);
            self.log('Created smatrix_qty_json hidden input');
        },
        
        /**
         * Setup individual checkbox option with quantity input
         */
        setupCheckboxOption: function($checkbox) {
            var self = this;
            var $option = $checkbox.closest(smxVars.selectors.yithAddonOptions);
            
            if (!$option.length) {
                $option = $checkbox.closest('.yith-wapo-option, .ywapo-option');
            }
            
            if (!$option.length) {
                $option = $checkbox.parent();
            }
            
            // Mark as processed
            $option.addClass('smx-processed');
            
            // Get size label
            var sizeLabel = self.extractSizeLabel($option, $checkbox);
            $option.attr('data-smx-size', sizeLabel);
            
            // Check if quantity input already exists
            if ($option.find('.smx-qty-input').length > 0) {
                return;
            }
            
            // Create quantity input wrapper
            var $qtyWrapper = $('<div>', {
                'class': 'smx-qty-wrapper',
                'style': 'display: none; margin-left: 25px; margin-top: 8px;'
            });
            
            // Create quantity input
            var $qtyInput = $('<input>', {
                'type': 'number',
                'class': 'smx-qty-input',
                'min': 1,
                'value': 0,
                'step': 1,
                'style': 'width: 70px; padding: 4px 8px;',
                'placeholder': 'Qty'
            });
            
            // Create label
            var $qtyLabel = $('<label>', {
                'class': 'smx-qty-label',
                'style': 'margin-right: 8px; font-size: 13px;',
                'text': 'Quantity:'
            });
            
            $qtyWrapper.append($qtyLabel).append($qtyInput);
            $option.append($qtyWrapper);
            
            // Show/hide based on checkbox state
            if ($checkbox.prop('checked')) {
                $qtyWrapper.show();
                if ($qtyInput.val() == 0) {
                    $qtyInput.val(1);
                }
            }
            
            self.log('Setup checkbox option for size: ' + sizeLabel);
        },
        
        /**
         * Extract size label from option
         */
        extractSizeLabel: function($option, $checkbox) {
            var label = '';
            
            // Try to find label element
            var $label = $option.find('label[for="' + $checkbox.attr('id') + '"]');
            if ($label.length) {
                label = $label.text().trim();
            }
            
            // Try adjacent text
            if (!label) {
                label = $option.clone().children().remove().end().text().trim();
            }
            
            // Try checkbox value
            if (!label) {
                label = $checkbox.val();
            }
            
            // Clean up label (remove prices, extra spaces, etc.)
            label = label.replace(/\$[\d,.]+/g, '').trim();
            label = label.replace(/\s+/g, ' ');
            
            // Fallback to checkbox ID
            if (!label) {
                label = $checkbox.attr('id') || 'Unknown';
            }
            
            return label;
        },
        
        /**
         * Create total display element
         */
        createTotalDisplay: function() {
            var self = this;
            
            // Remove existing
            self.$sizeAddonBlock.find('.smx-total-display').remove();
            
            // Create new total display
            self.$totalDisplay = $('<div>', {
                'class': 'smx-total-display',
                'style': 'margin-top: 15px; padding: 10px; background: #f9f9f9; border-left: 3px solid #2c3e50; font-size: 14px; font-weight: 600;'
            });
            
            // Insert after the addon container
            var $container = self.$sizeAddonBlock.find(smxVars.selectors.yithAddonContainer);
            if ($container.length) {
                $container.after(self.$totalDisplay);
            } else {
                self.$sizeAddonBlock.append(self.$totalDisplay);
            }
            
            self.updateTotalDisplay(0);
            self.log('Created total display element');
        },
        
        /**
         * Update total display text
         */
        updateTotalDisplay: function(total) {
            var self = this;
            var minTotal = smxVars.minTotal;
            var statusClass = total >= minTotal ? 'smx-total-valid' : 'smx-total-invalid';
            var statusColor = total >= minTotal ? '#27ae60' : '#e74c3c';
            
            var html = '<span style="color: ' + statusColor + ';">';
            html += 'Total pieces selected: <strong>' + total + '</strong>';
            html += ' (minimum: ' + minTotal + ')';
            html += '</span>';
            
            if (total > 0 && total < minTotal) {
                var remaining = minTotal - total;
                html += '<br><small style="color: #e67e22;">Add ' + remaining + ' more to meet minimum</small>';
            } else if (total >= minTotal) {
                html += '<br><small style="color: #27ae60;">✓ Minimum met</small>';
            }
            
            self.$totalDisplay.html(html).attr('data-total', total).attr('class', 'smx-total-display ' + statusClass);
        },
        
        /**
         * Ensure WooCommerce quantity input exists
         */
        ensureWooQtyInput: function() {
            var self = this;
            
            // Look for existing WooCommerce quantity input
            self.$wooQtyInput = self.$form.find('input[name="quantity"]');
            
            if (!self.$wooQtyInput.length) {
                // Create hidden quantity input if theme removed it
                self.$wooQtyInput = $('<input>', {
                    type: 'hidden',
                    name: 'quantity',
                    value: 1,
                    'class': 'qty smx-qty-hidden'
                });
                
                // Insert before submit button
                var $submitBtn = self.$form.find(smxVars.selectors.addToCartButton);
                if ($submitBtn.length) {
                    $submitBtn.before(self.$wooQtyInput);
                } else {
                    self.$form.append(self.$wooQtyInput);
                }
                
                self.log('Created hidden WooCommerce quantity input');
            } else {
                self.log('Found existing WooCommerce quantity input');
            }
        },
        
        /**
         * Bind all events
         */
        bindEvents: function() {
            var self = this;
            
            // Unbind first to avoid duplicate handlers
            self.$sizeAddonBlock.off('.smx');
            
            // Checkbox change event
            self.$sizeAddonBlock.on('change.smx', 'input[type="checkbox"]', function() {
                self.handleCheckboxChange($(this));
            });
            
            // Quantity input change event
            self.$sizeAddonBlock.on('input.smx change.smx', '.smx-qty-input', function() {
                self.handleQtyChange($(this));
            });
            
            // Quantity input blur (validation)
            self.$sizeAddonBlock.on('blur.smx', '.smx-qty-input', function() {
                self.validateQtyInput($(this));
            });
            
            // Form submit validation
            self.$form.off('submit.smx').on('submit.smx', function(e) {
                return self.validateFormSubmit(e);
            });
            
            self.log('Events bound');
        },
        
        /**
         * Handle checkbox change
         */
        handleCheckboxChange: function($checkbox) {
            var self = this;
            var $option = $checkbox.closest('.smx-processed');
            var $qtyWrapper = $option.find('.smx-qty-wrapper');
            var $qtyInput = $option.find('.smx-qty-input');
            var isChecked = $checkbox.prop('checked');
            
            if (isChecked) {
                // Show quantity input
                $qtyWrapper.show();
                
                // Set default quantity if empty or zero
                var currentQty = parseInt($qtyInput.val()) || 0;
                if (currentQty <= 0) {
                    $qtyInput.val(1);
                }
            } else {
                // Hide quantity input
                $qtyWrapper.hide();
                
                // Set quantity to zero
                $qtyInput.val(0);
            }
            
            self.log('Checkbox changed for: ' + $option.attr('data-smx-size'));
            self.recalculate();
        },
        
        /**
         * Handle quantity input change
         */
        handleQtyChange: function($qtyInput) {
            var self = this;
            var $option = $qtyInput.closest('.smx-processed');
            var $checkbox = $option.find('input[type="checkbox"]');
            var qty = parseInt($qtyInput.val()) || 0;
            
            // Auto-check checkbox if quantity > 0
            if (qty > 0 && !$checkbox.prop('checked')) {
                $checkbox.prop('checked', true).trigger('change');
                return; // recalculate will be called by checkbox change
            }
            
            // Auto-uncheck if quantity is 0
            if (qty <= 0 && $checkbox.prop('checked')) {
                $checkbox.prop('checked', false).trigger('change');
                return; // recalculate will be called by checkbox change
            }
            
            self.log('Quantity changed for: ' + $option.attr('data-smx-size') + ' = ' + qty);
            self.recalculate();
        },
        
        /**
         * Validate quantity input
         */
        validateQtyInput: function($qtyInput) {
            var qty = parseInt($qtyInput.val()) || 0;
            
            // Ensure minimum of 1 if visible/checked
            var $option = $qtyInput.closest('.smx-processed');
            var $checkbox = $option.find('input[type="checkbox"]');
            
            if ($checkbox.prop('checked') && qty < 1) {
                $qtyInput.val(1);
                this.recalculate();
            }
        },
        
        /**
         * Recalculate totals and update all displays
         */
        recalculate: function() {
            var self = this;
            var sizeQtyMap = {};
            var totalQty = 0;
            
            // Collect all size quantities
            self.$sizeAddonBlock.find('.smx-processed').each(function() {
                var $option = $(this);
                var $checkbox = $option.find('input[type="checkbox"]');
                var $qtyInput = $option.find('.smx-qty-input');
                var size = $option.attr('data-smx-size');
                var qty = 0;
                
                if ($checkbox.prop('checked')) {
                    qty = parseInt($qtyInput.val()) || 0;
                }
                
                if (qty > 0) {
                    sizeQtyMap[size] = qty;
                    totalQty += qty;
                }
            });
            
            // Update hidden JSON input
            self.$qtyJsonInput.val(JSON.stringify(sizeQtyMap));
            
            // Update WooCommerce quantity
            if (totalQty > 0) {
                self.$wooQtyInput.val(totalQty);
            } else {
                self.$wooQtyInput.val(1);
            }
            
            // Update total display
            self.updateTotalDisplay(totalQty);
            
            // Update add to cart button state
            self.updateAddToCartButton(totalQty);
            
            self.log('Recalculated - Total: ' + totalQty + ', Sizes: ' + JSON.stringify(sizeQtyMap));
        },
        
        /**
         * Update add to cart button state
         */
        updateAddToCartButton: function(totalQty) {
            var self = this;
            var $button = self.$form.find(smxVars.selectors.addToCartButton);
            var minTotal = smxVars.minTotal;
            
            if (totalQty > 0 && totalQty < minTotal) {
                $button.prop('disabled', true);
                $button.addClass('smx-disabled');
            } else {
                $button.prop('disabled', false);
                $button.removeClass('smx-disabled');
            }
        },
        
        /**
         * Validate form submission
         */
        validateFormSubmit: function(e) {
            var self = this;
            
            if (!self.initialized) {
                return true; // Allow submission if matrix not initialized
            }
            
            var totalQty = parseInt(self.$totalDisplay.attr('data-total')) || 0;
            var minTotal = smxVars.minTotal;
            
            // Check minimum quantity
            if (totalQty < minTotal) {
                e.preventDefault();
                self.showNotice(smxVars.messages.minTotalRequired, 'error');
                self.scrollToMatrix();
                return false;
            }
            
            // Validate that we have size selections
            var qtyJson = self.$qtyJsonInput.val();
            var sizeQtyMap = {};
            
            try {
                sizeQtyMap = JSON.parse(qtyJson);
            } catch (ex) {
                e.preventDefault();
                self.showNotice(smxVars.messages.errorOccurred, 'error');
                return false;
            }
            
            if (Object.keys(sizeQtyMap).length === 0) {
                e.preventDefault();
                self.showNotice(smxVars.messages.selectSize, 'error');
                self.scrollToMatrix();
                return false;
            }
            
            self.log('Form validation passed');
            return true;
        },
        
        /**
         * Show notice message
         */
        showNotice: function(message, type) {
            var typeClass = type === 'error' ? 'woocommerce-error' : 'woocommerce-message';
            var icon = type === 'error' ? '✕' : '✓';
            
            var $notice = $('<div>', {
                'class': 'woocommerce-notices-wrapper'
            }).html(
                '<div class="' + typeClass + '" role="alert">' + icon + ' ' + message + '</div>'
            );
            
            // Remove existing notices
            $('.woocommerce-notices-wrapper').remove();
            
            // Insert notice
            if (this.$form.length) {
                this.$form.before($notice);
            } else {
                $('.product').prepend($notice);
            }
            
            // Auto-remove after 5 seconds
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
        },
        
        /**
         * Scroll to matrix block
         */
        scrollToMatrix: function() {
            if (this.$sizeAddonBlock && this.$sizeAddonBlock.length) {
                $('html, body').animate({
                    scrollTop: this.$sizeAddonBlock.offset().top - 100
                }, 300);
            }
        },
        
        /**
         * Cleanup previous initialization
         */
        cleanup: function() {
            var self = this;
            
            // Remove processed class
            self.$sizeAddonBlock.find('.smx-processed').each(function() {
                $(this).find('.smx-qty-wrapper').remove();
                $(this).removeClass('smx-processed');
            });
            
            // Remove total display
            self.$sizeAddonBlock.find('.smx-total-display').remove();
            
            // Unbind events
            self.$sizeAddonBlock.off('.smx');
            if (self.$form) {
                self.$form.off('submit.smx');
            }
            
            self.log('Cleaned up previous initialization');
        },
        
        /**
         * Start reinitialization monitor
         */
        startReinitMonitor: function() {
            var self = this;
            
            // Clear existing timer
            if (self.reinitTimer) {
                clearInterval(self.reinitTimer);
            }
            
            // Check every 2 seconds if matrix needs reinitialization
            self.reinitTimer = setInterval(function() {
                self.checkAndReinit();
            }, 2000);
            
            self.log('Reinit monitor started');
        },
        
        /**
         * Check if reinitialization is needed
         */
        checkAndReinit: function() {
            var self = this;
            
            // If not initialized, try to initialize
            if (!self.initialized) {
                self.findAndSetupSizeMatrix();
                return;
            }
            
            // Check if the block still exists in DOM
            if (!self.$sizeAddonBlock || !self.$sizeAddonBlock.is(':visible') || !$.contains(document, self.$sizeAddonBlock[0])) {
                self.log('Block no longer in DOM, reinitializing');
                self.initialized = false;
                self.$sizeAddonBlock = null;
                self.findAndSetupSizeMatrix();
                return;
            }
            
            // Check if YITH has added new checkboxes
            var $unprocessedCheckboxes = self.$sizeAddonBlock.find('input[type="checkbox"]').not(function() {
                return $(this).closest('.smx-processed').length > 0;
            });
            
            if ($unprocessedCheckboxes.length > 0) {
                self.log('Found ' + $unprocessedCheckboxes.length + ' unprocessed checkboxes, reinitializing');
                self.setupMatrix();
            }
        },
        
        /**
         * Setup mutation observer to detect DOM changes
         */
        setupMutationObserver: function() {
            var self = this;
            
            if (self.observerActive || typeof MutationObserver === 'undefined') {
                return;
            }
            
            var observer = new MutationObserver(function(mutations) {
                var shouldReinit = false;
                
                mutations.forEach(function(mutation) {
                    if (mutation.addedNodes.length > 0 || mutation.removedNodes.length > 0) {
                        // Check if YITH addon block was modified
                        $(mutation.addedNodes).each(function() {
                            if ($(this).is(smxVars.selectors.yithAddonBlock) || $(this).find(smxVars.selectors.yithAddonBlock).length > 0) {
                                shouldReinit = true;
                            }
                        });
                    }
                });
                
                if (shouldReinit) {
                    self.log('DOM mutation detected, triggering reinit check');
                    setTimeout(function() {
                        self.checkAndReinit();
                    }, 500);
                }
            });
            
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
            
            self.observerActive = true;
            self.log('Mutation observer active');
        },
        
        /**
         * Log helper (only logs if console logging is enabled)
         */
        log: function(message) {
            if (typeof smxVars !== 'undefined' && smxVars.logToConsole === true) {
                console.log('[Size Matrix] ' + message);
            }
        }
    };

    /**
     * Initialize on DOM ready and ensure multiple attempts
     */
    $(document).ready(function() {
        SizeMatrixController.init();
        
        // Additional initialization attempts for late-loading content
        setTimeout(function() {
            if (!SizeMatrixController.initialized) {
                SizeMatrixController.findAndSetupSizeMatrix();
            }
        }, 1000);
        
        setTimeout(function() {
            if (!SizeMatrixController.initialized) {
                SizeMatrixController.findAndSetupSizeMatrix();
            }
        }, 3000);
    });
    
    // Expose to global scope for debugging
    window.SizeMatrixController = SizeMatrixController;

})(jQuery);