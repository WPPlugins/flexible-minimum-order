/**
 * Professional Business-Oriented JavaScript
 * Flexible Minimum Order Plugin
 * Clean, accessible functionality
 */

/* global flexmiorAdmin */
( function () {
    'use strict';
    // Debug wrapper: real errors always log; log/warn/info/debug only with flag or WP_DEBUG.
    var FLEXMIOR_DEBUG = ( typeof window.flexmiorAdmin !== 'undefined' && window.flexmiorAdmin.debug )
        || ( typeof window.FLEXMIOR_DEBUG !== 'undefined' && window.FLEXMIOR_DEBUG );
    var noop = function () {};
    window.flexmiorLog = {
        log:   FLEXMIOR_DEBUG && window.console ? console.log.bind( console )   : noop,
        warn:  FLEXMIOR_DEBUG && window.console ? console.warn.bind( console )  : noop,
        info:  FLEXMIOR_DEBUG && window.console ? console.info.bind( console )  : noop,
        debug: FLEXMIOR_DEBUG && window.console ? console.debug.bind( console ) : noop,
        error: window.console ? console.error.bind( console ) : noop
    };
}() );

jQuery(document).ready(function($) {
    'use strict';
    
    // Toggle amount field based on enable checkbox
    function toggleAmountField() {
        var enabledCheckbox = $('#flexmior_min_order_enabled');
        var amountField = $('#flexmior_min_order_amount');
        
        if (enabledCheckbox.is(':checked')) {
            amountField.prop('disabled', false);
        } else {
            amountField.prop('disabled', true);
        }
    }
    
    // Initialize on page load
    toggleAmountField();
    
    // Listen for checkbox changes
    $('#flexmior_min_order_enabled').on('change', function() {
        toggleAmountField();
    });
    
    // Toggle categories settings based on categories checkbox
    function toggleCategoriesSettings() {
        var categoriesCheckbox = $('#flexmior_min_order_categories_enabled');
        var categoriesSettings = $('#fmo-categories-settings');
        
        if (categoriesCheckbox.is(':checked')) {
            categoriesSettings.show().slideDown(300);
        } else {
            categoriesSettings.slideUp(300, function() {
                $(this).hide();
            });
        }
    }
    
    // Toggle custom message field visibility
    function toggleCustomMessageField() {
        var customMessageCheckbox = $('#flexmior_custom_message_enabled');
        var customMessageField = $('#fmo-custom-message-field');
        
        if (customMessageCheckbox.is(':checked')) {
            customMessageField.slideDown(300);
        } else {
            customMessageField.slideUp(300);
        }
    }
    
    // Initialize categories settings visibility
    toggleCategoriesSettings();
    
    // Initialize custom message field visibility
    toggleCustomMessageField();
    
    // Listen for categories checkbox changes
    $('#flexmior_min_order_categories_enabled').on('change', function() {
        toggleCategoriesSettings();
    });
    
    // Listen for custom message checkbox changes
    $('#flexmior_custom_message_enabled').on('change', function() {
        toggleCustomMessageField();
    });
    
    // Toggle auto add fields visibility
    function toggleAutoAddFields() {
        var autoAddCheckbox = $('#flexmior_auto_add_enabled');
        var autoAddFields = $('#fmo-auto-add-hide-field, #fmo-auto-add-remove-field, #fmo-auto-add-products-field');
        
        if (autoAddCheckbox.is(':checked')) {
            autoAddFields.slideDown(300);
        } else {
            autoAddFields.slideUp(300);
        }
    }
    
    // Add new product row to table
    function addProductRow() {
        var tbody = $('#fmo-auto-add-products-tbody');
        if (tbody.length === 0) {
            alert('Error: Table not found. Please refresh the page.');
            return;
        }
        
        var rowCount = tbody.find('tr').length;
        var newIndex = rowCount;
        
        // Build products select options
        var discountOnlyText = (typeof flexmiorAdmin !== 'undefined' && flexmiorAdmin.strings && flexmiorAdmin.strings.discountOnly) 
            ? flexmiorAdmin.strings.discountOnly 
            : '-- Discount Only (No Product) --';
        var productsSelect = '<option value="0">' + discountOnlyText + '</option>';
        
        // Try to get products from localized data first
        if (typeof flexmiorAdmin !== 'undefined' && flexmiorAdmin.allProducts && Array.isArray(flexmiorAdmin.allProducts) && flexmiorAdmin.allProducts.length > 0) {
            for (var i = 0; i < flexmiorAdmin.allProducts.length; i++) {
                var product = flexmiorAdmin.allProducts[i];
                if (product && product.id && product.name) {
                    productsSelect += '<option value="' + product.id + '">' + product.name + ' (ID: ' + product.id + ')</option>';
                }
            }
        } else {
            // Fallback: Get products HTML from first row if it exists
            var firstRow = tbody.find('tr').first();
            if (firstRow.length > 0) {
                var existingSelect = firstRow.find('.fmo-product-select');
                if (existingSelect.length > 0) {
                    productsSelect = existingSelect.html();
                } else {
                    // If no existing select, use default with discount only option
                    productsSelect = '<option value="0">' + discountOnlyText + '</option>';
                }
            } else {
                // If no rows exist, use default with discount only option
                productsSelect = '<option value="0">' + discountOnlyText + '</option>';
            }
        }
        
        // Build discount type select options
        var discountTypeSelect = '';
        if (typeof flexmiorAdmin !== 'undefined' && flexmiorAdmin.strings) {
            discountTypeSelect = '<option value="percent">' + (flexmiorAdmin.strings.discountTypePercent || 'Percentage (%)') + '</option>' +
                '<option value="fixed">' + (flexmiorAdmin.strings.discountTypeFixed || 'Fixed Amount') + '</option>' +
                '<option value="price">' + (flexmiorAdmin.strings.discountTypePrice || 'Set Price') + '</option>';
        } else {
            // Fallback: Get from first row if it exists
            var firstRow = tbody.find('tr').first();
            if (firstRow.length > 0) {
                var existingDiscountSelect = firstRow.find('.fmo-discount-type-select');
                if (existingDiscountSelect.length > 0) {
                    discountTypeSelect = existingDiscountSelect.html();
                } else {
                    discountTypeSelect = '<option value="percent">Percentage (%)</option>' +
                        '<option value="fixed">Fixed Amount</option>' +
                        '<option value="price">Set Price</option>';
                }
            } else {
                discountTypeSelect = '<option value="percent">Percentage (%)</option>' +
                    '<option value="fixed">Fixed Amount</option>' +
                    '<option value="price">Set Price</option>';
            }
        }
        
        var removeText = (typeof flexmiorAdmin !== 'undefined' && flexmiorAdmin.strings && flexmiorAdmin.strings.remove ? flexmiorAdmin.strings.remove : 'Remove');
        
        var newRow = '<tr class="fmo-product-row" data-index="' + newIndex + '">' +
            '<td>' +
                '<select name="flexmior_auto_add_products[' + newIndex + '][product_id]" class="fmo-select fmo-product-select" required>' +
                    productsSelect +
                '</select>' +
            '</td>' +
            '<td>' +
                '<input type="number" name="flexmior_auto_add_products[' + newIndex + '][threshold]" value="" min="0" step="0.01" class="fmo-input fmo-threshold-input" placeholder="50.00" required />' +
            '</td>' +
            '<td>' +
                '<select name="flexmior_auto_add_products[' + newIndex + '][discount_type]" class="fmo-select fmo-discount-type-select">' +
                    discountTypeSelect +
                '</select>' +
            '</td>' +
            '<td>' +
                '<input type="number" name="flexmior_auto_add_products[' + newIndex + '][discount_value]" value="" min="0" step="0.01" class="fmo-input fmo-discount-value-input" placeholder="0.00" />' +
            '</td>' +
            '<td>' +
                '<button type="button" class="button fmo-remove-product-row">' + removeText + '</button>' +
            '</td>' +
        '</tr>';
        
        tbody.append(newRow);
        
        // Trigger change event on discount type select to update placeholder
        var newRowElement = tbody.find('tr[data-index="' + newIndex + '"]');
        if (newRowElement.length > 0) {
            newRowElement.find('.fmo-discount-type-select').trigger('change');
        }
    }
    
    // Remove product row from table
    function removeProductRow(button) {
        var row = $(button).closest('tr');
        row.fadeOut(300, function() {
            $(this).remove();
            // Update indices
            $('#fmo-auto-add-products-tbody tr').each(function(index) {
                $(this).attr('data-index', index);
                $(this).find('input, select').each(function() {
                    var name = $(this).attr('name');
                    if (name) {
                        name = name.replace(/\[\d+\]/, '[' + index + ']');
                        $(this).attr('name', name);
                    }
                });
            });
        });
    }
    
    // Handle add product row button
    $(document).on('click', '#fmo-add-product-row', function(e) {
        e.preventDefault();
        e.stopPropagation();
        try {
            addProductRow();
        } catch (error) {
            console.error('Error adding product row:', error);
            alert('Error adding product row. Please refresh the page and try again.');
        }
    });
    
    // Handle remove product row button
    $(document).on('click', '.fmo-remove-product-row', function(e) {
        e.preventDefault();
        var tbody = $('#fmo-auto-add-products-tbody');
        // Allow removing all rows - user can disable auto-add by removing all rows
        removeProductRow(this);
    });
    
    // Handle discount type change in table rows
    $(document).on('change', '.fmo-discount-type-select', function() {
        var discountType = $(this).val();
        var discountValueInput = $(this).closest('tr').find('.fmo-discount-value-input');
        var placeholder = '0.00';
        
        if (typeof flexmiorAdmin !== 'undefined' && flexmiorAdmin.strings) {
            if (discountType === 'percent') {
                placeholder = '10';
            } else if (discountType === 'fixed') {
                placeholder = '5.00';
            } else if (discountType === 'price') {
                placeholder = '20.00';
            }
        } else {
            if (discountType === 'percent') {
                placeholder = '10';
            } else if (discountType === 'fixed') {
                placeholder = '5.00';
            } else if (discountType === 'price') {
                placeholder = '20.00';
            }
        }
        
        discountValueInput.attr('placeholder', placeholder);
    });
    
    // Toggle discount fields visibility
    function toggleDiscountFields() {
        var discountCheckbox = $('#flexmior_auto_add_discount_enabled');
        var discountFields = $('#fmo-auto-add-discount-type-field, #fmo-auto-add-discount-value-field');
        var discountType = $('#flexmior_auto_add_discount_type').val();
        var description = $('#fmo-discount-description');
        
        if (discountCheckbox.is(':checked')) {
            discountFields.slideDown(300);
        } else {
            discountFields.slideUp(300);
        }
        
        // Update description based on discount type
        if (typeof flexmiorAdmin !== 'undefined' && flexmiorAdmin.strings) {
            if (discountType === 'percent') {
                description.text(flexmiorAdmin.strings.discountPercent || 'Enter the discount percentage (e.g., 10 for 10% discount).');
            } else {
                description.text(flexmiorAdmin.strings.discountFixed || 'Enter the fixed discount amount (e.g., 5.00).');
            }
        } else {
            if (discountType === 'percent') {
                description.text('Enter the discount percentage (e.g., 10 for 10% discount).');
            } else {
                description.text('Enter the fixed discount amount (e.g., 5.00).');
            }
        }
    }
    
    // Initialize auto add fields visibility
    toggleAutoAddFields();
    toggleDiscountFields();
    
    // Listen for auto add checkbox changes
    $('#flexmior_auto_add_enabled').on('change', function() {
        toggleAutoAddFields();
        toggleDiscountFields();
    });
    
    // Listen for discount checkbox changes
    $('#flexmior_auto_add_discount_enabled').on('change', function() {
        toggleDiscountFields();
    });
    
    // Listen for discount type changes
    $('#flexmior_auto_add_discount_type').on('change', function() {
        var discountType = $(this).val();
        var description = $('#fmo-discount-description');
        
        if (typeof flexmiorAdmin !== 'undefined' && flexmiorAdmin.strings) {
            if (discountType === 'percent') {
                description.text(flexmiorAdmin.strings.discountPercent || 'Enter the discount percentage (e.g., 10 for 10% discount).');
            } else {
                description.text(flexmiorAdmin.strings.discountFixed || 'Enter the fixed discount amount (e.g., 5.00).');
            }
        } else {
            if (discountType === 'percent') {
                description.text('Enter the discount percentage (e.g., 10 for 10% discount).');
            } else {
                description.text('Enter the fixed discount amount (e.g., 5.00).');
            }
        }
    });
    
    // Toggle category amount input based on enable checkbox
    function toggleCategoryAmountInput() {
        $('.fmo-category-enable-checkbox').each(function() {
            var checkbox = $(this);
            var categoryId = checkbox.data('category-id');
            var amountInput = $('.fmo-category-amount-input[data-category-id="' + categoryId + '"]');
            
            if (checkbox.is(':checked')) {
                amountInput.prop('disabled', false).addClass('fmo-input-enabled');
            } else {
                amountInput.prop('disabled', true).val('').removeClass('fmo-input-enabled');
            }
        });
    }
    
    // Initialize category amount inputs
    toggleCategoryAmountInput();
    
    // Listen for category enable checkbox changes
    $(document).on('change', '.fmo-category-enable-checkbox', function() {
        toggleCategoryAmountInput();
    });
    
    // Show notification function
    function showNotification(message, type) {
        var notificationClass = type === 'success' ? 'notice-success' : 'notice-error';
        var notification = $('<div class="notice ' + notificationClass + ' is-dismissible"><p></p></div>');
        
        // Use text() for security
        notification.find('p').text(message);
        
        // Add notification after header
        $('.fmo-header').after(notification);
        
        // Auto-hide after 4 seconds
        setTimeout(function() {
            notification.fadeOut(300, function() {
                $(this).remove();
            });
        }, 4000);
    }
    
    // Validate amount field
    $('#flexmior_min_order_amount').on('input', function() {
        var value = parseFloat($(this).val());
        var field = $(this);
        
        // Remove previous error messages
        field.closest('.fmo-field-input').find('.fmo-error-message').remove();
        
        if (isNaN(value) || value < 0) {
            field.addClass('fmo-input-error');
            field.closest('.fmo-field-input').find('.fmo-field-description').after(
                '<p class="fmo-error-message" style="color: #dc2626; font-size: 12px; margin-top: 4px; font-weight: 500;">Please enter a valid amount (0 or greater).</p>'
            );
        } else {
            field.removeClass('fmo-input-error');
        }
    });
    
    // Add error styles - use safer method
    if (!$('#fmo-error-styles').length) {
        $('<style id="fmo-error-styles" type="text/css">')
            .html(`
                .fmo-input-error {
                    border-color: #dc2626 !important;
                    box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1) !important;
                }
                
                .fmo-error-message {
                    color: #dc2626 !important;
                    font-size: 12px !important;
                    margin-top: 4px !important;
                    font-weight: 500 !important;
                }
            `)
            .appendTo('head');
    }
    
    // Form validation
    $('.fmo-form').on('submit', function(e) {
        var amountField = $('#flexmior_min_order_amount');
        var value = parseFloat(amountField.val());
        
        if (amountField.prop('disabled') === false && (isNaN(value) || value < 0)) {
            e.preventDefault();
            showNotification('Please enter a valid minimum amount.', 'error');
            amountField.focus();
            return false;
        }
    });
    
    // Save category minimums function
    window.saveCategoryMinimums = function() {
        var categoryData = {};
        var hasData = false;
        
        $('.fmo-category-input input').each(function() {
            var input = $(this);
            var categoryId = input.attr('name').match(/\[(\d+)\]/)[1];
            var value = parseFloat(input.val());
            
            if (!isNaN(value) && value > 0) {
                categoryData[categoryId] = value;
                hasData = true;
            }
        });
        
        if (!hasData) {
            showNotification('No category minimums to save.', 'error');
            return;
        }
        
        // Show loading state
        var saveBtn = $('.fmo-category-settings .fmo-btn-primary');
        var originalText = saveBtn.text();
        saveBtn.prop('disabled', true).text('Saving...');
        
        // Simulate save (in real implementation, this would be an AJAX call)
        setTimeout(function() {
            saveBtn.prop('disabled', false).text(originalText);
            showNotification('Category minimums saved successfully.', 'success');
        }, 1000);
    };
    
    // Enhanced accessibility
    $('.fmo-checkbox-label').on('keydown', function(e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            $(this).find('input[type="checkbox"]').click();
        }
    });
    
    // Focus management
    $('.fmo-input, .fmo-textarea').on('focus', function() {
        $(this).closest('.fmo-field').addClass('fmo-field-focused');
    }).on('blur', function() {
        $(this).closest('.fmo-field').removeClass('fmo-field-focused');
    });
    
    // Add focus styles - use safer method
    if (!$('#fmo-focus-styles').length) {
        $('<style id="fmo-focus-styles" type="text/css">')
            .html(`
                .fmo-field-focused {
                    background: rgba(37, 99, 235, 0.02);
                    border-radius: 8px;
                    margin: 0 -8px;
                    padding: 16px 8px;
                }
            `)
            .appendTo('head');
    }
    
    // Keyboard navigation for buttons
    $('.fmo-btn').on('keydown', function(e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            $(this).click();
        }
    });
    
    // Auto-save functionality removed - settings only save via Save button
    
    // Initialize tooltips for better UX
    $('.fmo-field-description').each(function() {
        var description = $(this);
        var field = description.closest('.fmo-field-input').find('.fmo-input, .fmo-textarea, .fmo-checkbox-label');
        
        if (field.length) {
            field.attr('title', description.text());
        }
    });
    
    // Live preview for visual settings
    function updateVisualPreview() {
        var textColor = $('#flexmior_text_color').val();
        var backgroundColor = $('#flexmior_background_color').val();
        var borderColor = $('#flexmior_border_color').val();
        var fontFamily = $('#flexmior_font_family').val();
        var fontSize = $('#flexmior_font_size').val();
        var fontWeight = $('#flexmior_font_weight').val();
        
        var styles = [];
        if (textColor && textColor !== '#333333') styles.push('color: ' + textColor);
        if (backgroundColor && backgroundColor !== '#f8f9fa') styles.push('background-color: ' + backgroundColor);
        if (borderColor && borderColor !== '#e5e7eb') styles.push('border-color: ' + borderColor);
        if (fontFamily && fontFamily !== 'inherit') styles.push('font-family: ' + fontFamily);
        if (fontSize && fontSize !== '14') styles.push('font-size: ' + fontSize + 'px');
        if (fontWeight && fontWeight !== 'normal') styles.push('font-weight: ' + fontWeight);
        
        var styleString = styles.join('; ');
        var previewStyle = $('#fmo-preview-styles');
        
        if (styleString) {
            if (previewStyle.length) {
                previewStyle.html('.fmo-preview-notice { ' + styleString + ' }');
            } else {
                $('<style id="fmo-preview-styles" type="text/css">.fmo-preview-notice { ' + styleString + ' }</style>').appendTo('head');
            }
        } else {
            previewStyle.remove();
        }
    }
    
    // Listen for visual settings changes - use safer event binding
    $('#flexmior_text_color, #flexmior_background_color, #flexmior_border_color, #flexmior_font_family, #flexmior_font_size, #flexmior_font_weight').on('change input', function(e) {
        e.preventDefault();
        e.stopPropagation();
        try {
            updateVisualPreview();
        } catch (error) {
            flexmiorLog.warn('Visual preview update failed:', error);
        }
    });
    
    // Initialize preview
    updateVisualPreview();
    
    // Shortcode copy functionality - safer implementation
    $('.fmo-shortcode-section code').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        var $this = $(this);
        var shortcode = $this.text();
        
        if (!shortcode) {
            flexmiorLog.warn('No shortcode text to copy');
            return;
        }
        
        // Use modern Clipboard API if available
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(shortcode).then(function() {
                showCopySuccess($this);
            }).catch(function(err) {
                flexmiorLog.warn('Clipboard API failed:', err);
                fallbackCopy($this, shortcode);
            });
        } else {
            // Fallback for older browsers
            fallbackCopy($this, shortcode);
        }
    });
    
    function showCopySuccess($element) {
        var originalText = $element.text();
        $element.text('Copied!').css('color', '#00ff00');
        
        setTimeout(function() {
            $element.text(originalText).css('color', '#ffffff');
        }, 2000);
    }
    
    function fallbackCopy($element, text) {
        try {
            var tempTextarea = $('<textarea>');
            tempTextarea.val(text);
            tempTextarea.css({
                position: 'absolute',
                left: '-9999px',
                top: '-9999px',
                opacity: '0'
            });
            $('body').append(tempTextarea);
            
            tempTextarea[0].select();
            tempTextarea[0].setSelectionRange(0, 99999);
            
            var successful = document.execCommand('copy');
            tempTextarea.remove();
            
            if (successful) {
                showCopySuccess($element);
            } else {
                $element.select();
            }
        } catch (err) {
            flexmiorLog.warn('Fallback copy failed:', err);
            $element.select();
        }
    }
    
    // Copy checkout link functionality for product list
    $(document).on('click', '.flexmior-copy-checkout-link', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        var $this = $(this);
        var isVariable = $this.hasClass('flexmior-variable-product') || $this.attr('data-is-variable') === '1';
        
        // Извличаме product ID - опитваме се по различни начини
        var productId = $this.attr('data-product-id');
        if (!productId) {
            productId = $this.data('product-id');
        }
        if (!productId) {
            // Опитваме се да извлечем от href или други атрибути
            var href = $this.attr('href');
            if (href && href.indexOf('product_id=') !== -1) {
                var match = href.match(/product_id=(\d+)/);
                if (match && match[1]) {
                    productId = match[1];
                }
            }
        }
        
        // Конвертираме в число
        productId = parseInt(productId, 10);
        
        if (!productId || isNaN(productId) || productId <= 0) {
            flexmiorLog.warn('Flexmior: No valid product ID found', $this);
            alert('Error: Product ID not found.');
            return false;
        }
        
        // Ако е variable продукт, показваме popup
        if (isVariable) {
            showVariationModal(productId, $this);
            return false;
        }
        
        // За обикновени продукти, копираме директно
        var link = $this.attr('data-link') || $this.data('link');
        
        if (!link) {
            flexmiorLog.warn('Flexmior: No link to copy for product ID:', productId);
            alert('Error: No link found to copy.');
            return false;
        }
        
        // Use modern Clipboard API if available
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(link).then(function() {
                showLinkCopySuccess($this);
            }).catch(function(err) {
                flexmiorLog.warn('Flexmior: Clipboard API failed:', err);
                fallbackLinkCopy($this, link);
            });
        } else {
            // Fallback for older browsers
            fallbackLinkCopy($this, link);
        }
        
        return false;
    });
    
    // Функция за показване на модално прозорец за вариации
    function showVariationModal(productId, $trigger) {
        var modal = $('#flexmior-variation-modal');
        
        // Проверяваме дали модалното прозорец съществува
        if (modal.length === 0) {
            flexmiorLog.warn('Flexmior: Modal not found');
            alert('Error: Variation selection modal not available. Please refresh the page.');
            return;
        }
        
        var select = $('#flexmior-modal-variation-select');
        var productName = $('.flexmior-modal-product-name');
        var copyBtn = $('.flexmior-modal-btn-copy');
        
        // Проверяваме дали flexmiorAdmin е зареден
        if (typeof flexmiorAdmin === 'undefined') {
            flexmiorLog.warn('Flexmior: flexmiorAdmin not loaded');
            alert('Error: Plugin scripts not loaded properly. Please refresh the page.');
            return;
        }
        
        // Показваме модалното прозорец
        modal.addClass('show').css('display', 'flex');
        select.html('<option value="">' + (flexmiorAdmin.strings && flexmiorAdmin.strings.loading ? flexmiorAdmin.strings.loading : 'Loading...') + '</option>');
        copyBtn.prop('disabled', true);
        productName.text('');
        
        // Зареждаме вариациите чрез AJAX
        $.ajax({
            url: flexmiorAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'flexmior_get_variations',
                product_id: productId,
                nonce: flexmiorAdmin.nonce
            },
            success: function(response) {
                if (response.success && response.data) {
                    productName.text(response.data.product_name);
                    select.html('<option value="">-- Select a variation --</option>');
                    
                    if (response.data.variations && response.data.variations.length > 0) {
                        $.each(response.data.variations, function(index, variation) {
                            var optionText = variation.name + ' - ' + variation.price_html;
                            if (variation.attributes) {
                                optionText += ' (' + variation.attributes + ')';
                            }
                            select.append('<option value="' + variation.id + '">' + optionText + '</option>');
                        });
                    } else {
                        select.html('<option value="">No variations available</option>');
                    }
                } else {
                    var errorMsg = (flexmiorAdmin.strings && flexmiorAdmin.strings.error) ? flexmiorAdmin.strings.error : 'Error loading variations';
                    alert(errorMsg);
                    closeVariationModal();
                }
            },
            error: function(xhr, status, error) {
                console.error('Flexmior: AJAX error', status, error);
                var errorMsg = (flexmiorAdmin.strings && flexmiorAdmin.strings.error) ? flexmiorAdmin.strings.error : 'Error loading variations';
                alert(errorMsg);
                closeVariationModal();
            }
        });
        
        // Запазваме trigger за след копиране
        modal.data('trigger', $trigger);
        modal.data('product-id', productId);
    }
    
    // Функция за затваряне на модалното прозорец
    function closeVariationModal() {
        var modal = $('#flexmior-variation-modal');
        modal.removeClass('show').css('display', 'none');
        $('#flexmior-modal-variation-select').html('<option value="">-- Select a variation --</option>');
        $('.flexmior-modal-product-name').text('');
        $('.flexmior-modal-btn-copy').prop('disabled', true);
    }
    
    // Затваряне на модалното прозорец
    $(document).on('click', '.flexmior-modal-close, .flexmior-modal-overlay, .flexmior-modal-btn-cancel', function() {
        closeVariationModal();
    });
    
    // При промяна на вариацията, активираме бутона за копиране
    $(document).on('change', '#flexmior-modal-variation-select', function() {
        var variationId = $(this).val();
        $('.flexmior-modal-btn-copy').prop('disabled', !variationId);
    });
    
    // Копиране на линка след избор на вариация
    $(document).on('click', '.flexmior-modal-btn-copy', function() {
        var modal = $('#flexmior-variation-modal');
        var variationId = $('#flexmior-modal-variation-select').val();
        var productId = modal.data('product-id');
        var $trigger = modal.data('trigger');
        
        if (!variationId || !productId) {
            return;
        }
        
        // Генерираме линка
        var baseUrl = window.location.origin + '/';
        var link = baseUrl + '?flexmior_add_to_cart=' + productId + '&flexmior_redirect=checkout&variation_id=' + variationId;
        
        // Копираме линка
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(link).then(function() {
                showLinkCopySuccess($trigger);
                closeVariationModal();
            }).catch(function(err) {
                flexmiorLog.warn('Flexmior: Clipboard API failed:', err);
                fallbackLinkCopy($trigger, link);
                closeVariationModal();
            });
        } else {
            fallbackLinkCopy($trigger, link);
            closeVariationModal();
        }
    });
    
    function showLinkCopySuccess($element) {
        var originalHtml = $element.html();
        var copiedText = (typeof flexmiorAdmin !== 'undefined' && flexmiorAdmin.strings && flexmiorAdmin.strings.copied) ? flexmiorAdmin.strings.copied : 'Copied!';
        $element.html('<span class="dashicons dashicons-yes" style="font-size: 16px; vertical-align: middle; margin-right: 2px; color: #00a32a;"></span> ' + copiedText);
        $element.css('color', '#00a32a');
        
        setTimeout(function() {
            $element.html(originalHtml).css('color', '');
        }, 2000);
    }
    
    function fallbackLinkCopy($element, text) {
        try {
            var tempTextarea = $('<textarea>');
            tempTextarea.val(text);
            tempTextarea.css({
                position: 'absolute',
                left: '-9999px',
                top: '-9999px',
                opacity: '0'
            });
            $('body').append(tempTextarea);
            
            tempTextarea[0].select();
            tempTextarea[0].setSelectionRange(0, 99999);
            
            var successful = document.execCommand('copy');
            tempTextarea.remove();
            
            if (successful) {
                showLinkCopySuccess($element);
            } else {
                var errorMsg = (typeof flexmiorAdmin !== 'undefined' && flexmiorAdmin.strings && flexmiorAdmin.strings.copyFailed) ? flexmiorAdmin.strings.copyFailed : 'Failed to copy link. Please copy manually.';
                alert(errorMsg);
            }
        } catch (err) {
            flexmiorLog.warn('Fallback copy failed:', err);
            var errorMsg = (typeof flexmiorAdmin !== 'undefined' && flexmiorAdmin.strings && flexmiorAdmin.strings.copyFailed) ? flexmiorAdmin.strings.copyFailed : 'Failed to copy link. Please copy manually.';
            alert(errorMsg);
        }
    }

    /**
     * Size Chart Admin (builder)
     * - Works only on Size Chart admin page (detects DOM)
     * - Serializes table into hidden input before submit
     * - Loads existing table content on edit
     */
    /**
     * Size Chart admin editor (v2).
     *
     * Data-driven: keeps { headers: [...], rows: [[...]] } as the single source of truth.
     * All mutations go through the model and re-render the DOM. No DOM parsing, no retries.
     */
    (function initSizeChartAdmin() {
        var $builder = $('#flexmior-size-chart-builder');
        if ($builder.length === 0) {
            return;
        }

        // Initial data comes from the server-side parser (see view-size-chart.php).
        var initial = window.flexmiorSizeChartInitial || {};
        var state = {
            headers:      Array.isArray(initial.headers) && initial.headers.length ? initial.headers.slice() : ['Size', 'EU', 'US', 'UK'],
            rows:         Array.isArray(initial.rows)    && initial.rows.length    ? initial.rows.map(function (r) { return r.slice(); }) : [['','','',''], ['','','',''], ['','','','']],
            selectedRow:    null, // index or null
            selectedColumn: null  // index or null
        };

        // Normalise row widths to match the header count.
        function normaliseRows() {
            var cols = state.headers.length;
            state.rows = state.rows.map(function (row) {
                if (row.length === cols) {
                    return row;
                }
                if (row.length < cols) {
                    while (row.length < cols) { row.push(''); }
                    return row;
                }
                return row.slice(0, cols);
            });
        }
        normaliseRows();

        function escapeHtml(str) {
            return $('<div>').text(str == null ? '' : String(str)).html();
        }

        // Serialise the model into the exact HTML shape persisted to the database.
        function serialiseTableHTML() {
            var html = '<table style="width: 100%; border-collapse: collapse; border: 1px solid #ddd;">';
            html += '<thead><tr>';
            state.headers.forEach(function (h) {
                var text = escapeHtml(h);
                html += '<th style="padding: 12px; border: 1px solid #e5e7eb; background: #f9fafb; font-weight: 600; text-align: left;">' + (text || '&nbsp;') + '</th>';
            });
            html += '</tr></thead><tbody>';
            state.rows.forEach(function (row) {
                html += '<tr>';
                row.forEach(function (cell) {
                    var text = escapeHtml(cell);
                    html += '<td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">' + (text || '&nbsp;') + '</td>';
                });
                html += '</tr>';
            });
            html += '</tbody></table>';
            return html;
        }

        // Sync the hidden form field.
        function syncHidden() {
            var $hidden = $('#flexmior_size_chart_content');
            if ($hidden.length) {
                $hidden.val(serialiseTableHTML());
            }
        }

        // Render the editor table from state.
        function render() {
            var html = '<table id="flexmior-size-chart-table" style="width: 100%; border-collapse: collapse; min-width: 500px;">';

            html += '<thead><tr id="flexmior-header-row">';
            state.headers.forEach(function (header, colIdx) {
                var isSel = state.selectedColumn === colIdx;
                html += '<th class="fmo-sc-th' + (isSel ? ' selected' : '') + '" data-col="' + colIdx + '" style="padding: 12px; border: 1px solid #e5e7eb; background: #f9fafb; font-weight: 600; text-align: left; min-width: 120px;' + (isSel ? ' outline: 2px solid #2271b1;' : '') + '">';
                html += '<input type="text" class="flexmior-cell-input fmo-sc-header-input" data-col="' + colIdx + '" value="' + escapeHtml(header).replace(/"/g, '&quot;') + '" style="width: 100%; border: none; background: transparent; padding: 4px;" />';
                html += '</th>';
            });
            html += '</tr></thead>';

            html += '<tbody id="flexmior-table-body">';
            state.rows.forEach(function (row, rowIdx) {
                var isRowSel = state.selectedRow === rowIdx;
                html += '<tr class="fmo-sc-tr' + (isRowSel ? ' selected' : '') + '" data-row="' + rowIdx + '">';
                row.forEach(function (cell, colIdx) {
                    html += '<td class="fmo-sc-td" data-row="' + rowIdx + '" data-col="' + colIdx + '" style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">';
                    html += '<input type="text" class="flexmior-cell-input fmo-sc-body-input" data-row="' + rowIdx + '" data-col="' + colIdx + '" value="' + escapeHtml(cell).replace(/"/g, '&quot;') + '" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;" />';
                    html += '</td>';
                });
                html += '</tr>';
            });
            html += '</tbody></table>';

            $('#flexmior-size-chart-table-container').html(html);
            syncHidden();
        }

        // ─── Mutations ───────────────────────────────────────────────────────────
        function addRow() {
            state.rows.push(state.headers.map(function () { return ''; }));
            render();
        }
        function addColumn() {
            state.headers.push('');
            state.rows.forEach(function (row) { row.push(''); });
            render();
        }
        function removeRow() {
            if (state.rows.length <= 1) {
                alert('You must have at least one row.');
                return;
            }
            var idx = state.selectedRow;
            if (idx == null || idx < 0 || idx >= state.rows.length) {
                idx = state.rows.length - 1;
            }
            state.rows.splice(idx, 1);
            state.selectedRow = null;
            render();
        }
        function removeColumn() {
            if (state.headers.length <= 1) {
                alert('You must have at least one column.');
                return;
            }
            var idx = state.selectedColumn;
            if (idx == null || idx < 0 || idx >= state.headers.length) {
                idx = state.headers.length - 1;
            }
            state.headers.splice(idx, 1);
            state.rows.forEach(function (row) { row.splice(idx, 1); });
            state.selectedColumn = null;
            render();
        }

        // ─── Event bindings (delegated to container, survive re-renders) ─────────
        var $container = $('#flexmior-size-chart-table-container');

        // Cell edits (no re-render — just update state + hidden field).
        $container.on('input', '.fmo-sc-header-input', function () {
            var col = parseInt($(this).attr('data-col'), 10);
            if (!isNaN(col)) {
                state.headers[col] = $(this).val();
                syncHidden();
            }
        });
        $container.on('input', '.fmo-sc-body-input', function () {
            var row = parseInt($(this).attr('data-row'), 10);
            var col = parseInt($(this).attr('data-col'), 10);
            if (!isNaN(row) && !isNaN(col) && state.rows[row]) {
                state.rows[row][col] = $(this).val();
                syncHidden();
            }
        });

        // Row selection — click anywhere on a tr BUT not the input (so typing works).
        $container.on('click', '.fmo-sc-tr', function (e) {
            if ($(e.target).is('input')) {
                return;
            }
            state.selectedRow = parseInt($(this).attr('data-row'), 10);
            render();
        });
        // Column selection — click on a th BUT not the input.
        $container.on('click', '.fmo-sc-th', function (e) {
            if ($(e.target).is('input')) {
                return;
            }
            state.selectedColumn = parseInt($(this).attr('data-col'), 10);
            render();
        });

        // Toolbar buttons.
        $(document).on('click', '#flexmior-add-row', function (e) { e.preventDefault(); addRow(); return false; });
        $(document).on('click', '#flexmior-add-column', function (e) { e.preventDefault(); addColumn(); return false; });
        $(document).on('click', '#flexmior-remove-row', function (e) { e.preventDefault(); removeRow(); return false; });
        $(document).on('click', '#flexmior-remove-column', function (e) { e.preventDefault(); removeColumn(); return false; });

        // Ensure hidden field is populated right before form submit (belt & braces).
        $(document).on('submit', '#flexmior-size-chart-form', function () {
            syncHidden();
        });

        // Media uploader
        $(document).on('click', '#flexmior_upload_size_chart_image', function(e) {
            e.preventDefault();
            e.stopPropagation();

            if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
                alert('WordPress Media Library is not available. Please refresh the page.');
                return false;
            }

            var frame = wp.media({
                title: 'Select Size Chart Image',
                button: { text: 'Use this image' },
                multiple: false,
                library: { type: 'image' }
            });

            frame.on('select', function() {
                var attachment = frame.state().get('selection').first().toJSON();
                $('#flexmior_size_chart_image').val(attachment.id);
                $('#flexmior_size_chart_image_preview').html(
                    '<div style="position: relative; display: inline-block;">' +
                    '<img src="' + attachment.url + '" style="max-width: 300px; height: auto; border-radius: 6px;">' +
                    '<button type="button" class="button" id="flexmior_remove_size_chart_image" style="position: absolute; top: -10px; right: -10px; background: #dc3232; color: #fff; border: none; border-radius: 50%; width: 30px; height: 30px; cursor: pointer; font-size: 18px; line-height: 1;">×</button>' +
                    '</div>'
                );
                $('#flexmior_upload_size_chart_image').hide();
            });

            frame.open();
            return false;
        });

        $(document).on('click', '#flexmior_remove_size_chart_image', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $('#flexmior_size_chart_image').val('');
            $('#flexmior_size_chart_image_preview').html(
                '<div style="color: #646970;">' +
                '<p style="margin: 0; font-size: 14px; color: #646970;">Click to upload size chart image<br>' +
                '<span style="font-size: 12px;">or drag and drop</span></p>' +
                '</div>'
            );
            $('#flexmior_upload_size_chart_image').show();
            return false;
        });

        // ─── Assignment-type segmented toggle ────────────────────────────────────
        // Syncs the visual button highlight and shows/hides the correct panel.
        function updateAssignmentPanels() {
            var type = $('input[name="flexmior_size_chart_assignment_type"]:checked').val() || 'all';
            var labels = {
                all:      $('#fmo-sc-type-label-all'),
                category: $('#fmo-sc-type-label-category'),
                product:  $('#fmo-sc-type-label-product')
            };
            // Reset all, then highlight active.
            $.each(labels, function (key, $lbl) {
                var active = (key === type);
                $lbl.css({ background: active ? '#2271b1' : '#fff', color: active ? '#fff' : '#374151' });
            });
            // Show / hide panels.
            if (type === 'category') {
                $('#fmo-sc-category-section').slideDown(180);
                $('#fmo-sc-product-section').slideUp(180);
            } else if (type === 'product') {
                $('#fmo-sc-category-section').slideUp(180);
                $('#fmo-sc-product-section').slideDown(180);
            } else {
                $('#fmo-sc-category-section').slideUp(180);
                $('#fmo-sc-product-section').slideUp(180);
            }
        }
        // Bind to both 'change' (keyboard) and 'click' (mouse) for best coverage.
        $(document).on('change click', 'input[name="flexmior_size_chart_assignment_type"]', updateAssignmentPanels);

        // Initial paint — builds the editable table from state.headers / state.rows.
        render();
    })();
});