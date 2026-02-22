/**
 * Professional Business-Oriented JavaScript
 * Flexible Minimum Order Plugin
 * Clean, accessible functionality
 */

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
            console.warn('Visual preview update failed:', error);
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
            console.warn('No shortcode text to copy');
            return;
        }
        
        // Use modern Clipboard API if available
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(shortcode).then(function() {
                showCopySuccess($this);
            }).catch(function(err) {
                console.warn('Clipboard API failed:', err);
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
            console.warn('Fallback copy failed:', err);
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
            console.warn('Flexmior: No valid product ID found', $this);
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
            console.warn('Flexmior: No link to copy for product ID:', productId);
            alert('Error: No link found to copy.');
            return false;
        }
        
        // Use modern Clipboard API if available
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(link).then(function() {
                showLinkCopySuccess($this);
            }).catch(function(err) {
                console.warn('Flexmior: Clipboard API failed:', err);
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
            console.warn('Flexmior: Modal not found');
            alert('Error: Variation selection modal not available. Please refresh the page.');
            return;
        }
        
        var select = $('#flexmior-modal-variation-select');
        var productName = $('.flexmior-modal-product-name');
        var copyBtn = $('.flexmior-modal-btn-copy');
        
        // Проверяваме дали flexmiorAdmin е зареден
        if (typeof flexmiorAdmin === 'undefined') {
            console.warn('Flexmior: flexmiorAdmin not loaded');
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
                console.warn('Flexmior: Clipboard API failed:', err);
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
            console.warn('Fallback copy failed:', err);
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
    (function initSizeChartAdmin() {
        var $builder = $('#flexmior-size-chart-builder');
        if ($builder.length === 0) {
            return;
        }

        // Optional visible indicator (helps when console is silent)
        try {
            if ($('#flexmior-size-chart-js-indicator').length === 0) {
                $('.fmo-card-title').first().after(
                    '<div id="flexmior-size-chart-js-indicator" style="margin: 8px 0 12px 0; font-size: 12px; color: #2271b1;">Size Chart JS: loaded</div>'
                );
            }
        } catch (e) {
            // no-op
        }

        var selectedRow = null;
        var selectedColumn = null;

        function escapeHtml(str) {
            return $('<div>').text(str || '').html();
        }

        function setHiddenContent(html) {
            var $hidden = $('#flexmior_size_chart_content');
            if ($hidden.length) {
                $hidden.val(html);
                $hidden.attr('value', html);
                if ($hidden[0]) {
                    $hidden[0].value = html;
                }
            }
        }

        function updateTableHTML() {
            var $table = $('#flexmior-size-chart-table');
            var $headerRow = $('#flexmior-header-row');
            var $tbody = $('#flexmior-table-body');

            if ($table.length === 0 || $headerRow.length === 0 || $tbody.length === 0) {
                setHiddenContent('');
                return '';
            }

            var html = '<table style="width: 100%; border-collapse: collapse; border: 1px solid #ddd;">';

            // Header
            html += '<thead><tr>';
            $headerRow.find('th').each(function() {
                var val = $(this).find('input').val();
                val = escapeHtml(val);
                html += '<th style="padding: 12px; border: 1px solid #e5e7eb; background: #f9fafb; font-weight: 600; text-align: left;">' + (val || '&nbsp;') + '</th>';
            });
            html += '</tr></thead>';

            // Body
            html += '<tbody>';
            $tbody.find('tr').each(function() {
                html += '<tr>';
                $(this).find('td').each(function() {
                    var val = $(this).find('input').val();
                    val = escapeHtml(val);
                    html += '<td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">' + (val || '&nbsp;') + '</td>';
                });
                html += '</tr>';
            });
            html += '</tbody></table>';

            setHiddenContent(html);
            return html;
        }

        function ensureTableIds() {
            var $table = $('#flexmior-size-chart-table');
            if ($table.length === 0) {
                console.log('FLEXMIOR: Table not found in ensureTableIds');
                return;
            }
            $table.attr('id', 'flexmior-size-chart-table');

            // Try to find header row in thead first
            var $theadTr = $table.find('thead tr').first();
            if ($theadTr.length > 0) {
                $theadTr.attr('id', 'flexmior-header-row');
                console.log('FLEXMIOR: Header row found in thead');
            } else {
                // If no thead, check if header row exists directly in table
                var $existingHeader = $('#flexmior-header-row');
                if ($existingHeader.length > 0) {
                    console.log('FLEXMIOR: Header row already has ID');
                } else {
                    // Try to find first row and make it header if it looks like header
                    var $firstRow = $table.find('tr').first();
                    if ($firstRow.length > 0 && $firstRow.find('th').length > 0) {
                        // Wrap in thead if not already
                        if ($firstRow.closest('thead').length === 0) {
                            $firstRow.wrapAll('<thead></thead>');
                        }
                        $firstRow.attr('id', 'flexmior-header-row');
                        console.log('FLEXMIOR: Created header row from first row');
                    }
                }
            }

            // Try to find tbody first
            var $tbody = $table.find('tbody').first();
            if ($tbody.length > 0) {
                $tbody.attr('id', 'flexmior-table-body');
                console.log('FLEXMIOR: Table body found in tbody');
            } else {
                // If no tbody, check if table body exists
                var $existingBody = $('#flexmior-table-body');
                if ($existingBody.length > 0) {
                    console.log('FLEXMIOR: Table body already has ID');
                } else {
                    // Find all rows except header and wrap in tbody
                    var $allRows = $table.find('tr');
                    var $dataRows = $allRows.not('#flexmior-header-row');
                    if ($dataRows.length > 0) {
                        // Wrap data rows in tbody if not already
                        if ($dataRows.first().closest('tbody').length === 0) {
                            $dataRows.wrapAll('<tbody></tbody>');
                        }
                        $table.find('tbody').first().attr('id', 'flexmior-table-body');
                        console.log('FLEXMIOR: Created table body from data rows');
                    }
                }
            }
        }

        function convertCellsToInputs() {
            console.log('FLEXMIOR: convertCellsToInputs() called');
            
            // Convert header cells
            var $headerRow = $('#flexmior-header-row');
            if ($headerRow.length === 0) {
                console.log('FLEXMIOR: Header row not found');
            } else {
                console.log('FLEXMIOR: Found header row, converting cells');
                $headerRow.find('th').each(function(index) {
                    var $th = $(this);
                    var $input = $th.find('input.flexmior-cell-input');
                    
                    // Always replace content with input to ensure editability
                    var text = $th.text().trim();
                    // Also check for innerHTML in case text is wrapped
                    if (!text || text === '&nbsp;' || text === '') {
                        var innerText = $th.find('input').val() || '';
                        if (innerText) {
                            text = innerText;
                        } else {
                            text = '';
                        }
                    }
                    
                    var escaped = escapeHtml(text).replace(/"/g, '&quot;').replace(/'/g, '&#39;');
                    $th.html('<input type="text" class="flexmior-cell-input" value="' + escaped + '" style="width: 100%; border: none; background: transparent; padding: 4px;">');
                    console.log('FLEXMIOR: Header cell ' + index + ' converted, value: ' + text);
                });
            }

            // Convert body cells
            var $tbody = $('#flexmior-table-body');
            if ($tbody.length === 0) {
                console.log('FLEXMIOR: Table body not found');
            } else {
                console.log('FLEXMIOR: Found table body, converting cells');
                $tbody.find('tr').each(function(rowIndex) {
                    $(this).find('td').each(function(cellIndex) {
                        var $td = $(this);
                        var $input = $td.find('input.flexmior-cell-input');
                        
                        // Always replace content with input to ensure editability
                        var text = $td.text().trim();
                        // Also check for innerHTML in case text is wrapped
                        if (!text || text === '&nbsp;' || text === '') {
                            var innerText = $td.find('input').val() || '';
                            if (innerText) {
                                text = innerText;
                            } else {
                                text = '';
                            }
                        }
                        
                        var escaped = escapeHtml(text).replace(/"/g, '&quot;').replace(/'/g, '&#39;');
                        $td.html('<input type="text" class="flexmior-cell-input" value="' + escaped + '" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">');
                        console.log('FLEXMIOR: Body cell [' + rowIndex + ',' + cellIndex + '] converted, value: ' + text);
                    });
                });
            }
            
            console.log('FLEXMIOR: convertCellsToInputs() completed');
        }

        function loadExistingTableIfAny() {
            var $tpl = $('#flexmior-existing-chart-content');
            if ($tpl.length === 0) {
                console.log('FLEXMIOR: No existing chart content template found');
                return false;
            }

            var existingHTML = $tpl.html() || '';
            console.log('FLEXMIOR: Existing HTML length:', existingHTML.length);
            console.log('FLEXMIOR: Existing HTML preview:', existingHTML.substring(0, 200));
            
            if (existingHTML.indexOf('<table') === -1) {
                console.log('FLEXMIOR: No table found in existing HTML');
                return false;
            }

            try {
                // Create a temporary container to parse the HTML
                var $temp = $('<div>').html(existingHTML);
                var $existingTable = $temp.find('table').first();
                if ($existingTable.length === 0) {
                    console.log('FLEXMIOR: Could not find table element in HTML');
                    return false;
                }

                console.log('FLEXMIOR: Found existing table, replacing current table');
                
                // Get the table container and current table
                var $tableContainer = $('#flexmior-size-chart-table-container');
                var $currentTable = $('#flexmior-size-chart-table');
                
                if ($currentTable.length === 0) {
                    console.error('FLEXMIOR: Current table not found in DOM');
                    return false;
                }

                if ($tableContainer.length === 0) {
                    console.error('FLEXMIOR: Table container not found in DOM');
                    return false;
                }

                // Clone the existing table to preserve it
                var $newTable = $existingTable.clone(true, true); // Deep clone with data and events
                
                // Remove any existing IDs from the cloned table to avoid conflicts
                $newTable.removeAttr('id');
                $newTable.find('[id]').removeAttr('id');
                
                // Ensure proper structure: thead and tbody BEFORE replacing
                var $newHeaderRow = $newTable.find('thead tr').first();
                if ($newHeaderRow.length === 0) {
                    // No thead, check if first row has th elements
                    var $firstRow = $newTable.find('tr').first();
                    if ($firstRow.length > 0 && $firstRow.find('th').length > 0) {
                        // Wrap first row in thead
                        $firstRow.wrapAll('<thead></thead>');
                        console.log('FLEXMIOR: Wrapped first row in thead');
                    }
                }
                
                var $newTbody = $newTable.find('tbody');
                if ($newTbody.length === 0) {
                    // No tbody, wrap all rows except header in tbody
                    var $allRows = $newTable.find('tr');
                    var $headerRow = $newTable.find('thead tr').first();
                    var $dataRows = $allRows.not($headerRow);
                    if ($dataRows.length > 0) {
                        $dataRows.wrapAll('<tbody></tbody>');
                        console.log('FLEXMIOR: Wrapped data rows in tbody');
                    }
                }
                
                // Set ID before replacing
                $newTable.attr('id', 'flexmior-size-chart-table');
                
                // Replace current table with saved one
                $currentTable.replaceWith($newTable);
                
                console.log('FLEXMIOR: Table replaced, waiting for DOM update...');
                
                // Wait for DOM to update, then ensure structure
                // Use requestAnimationFrame for better timing
                requestAnimationFrame(function() {
                    setTimeout(function() {
                        // Verify table exists
                        var $replacedTable = $('#flexmior-size-chart-table');
                        if ($replacedTable.length === 0) {
                            console.error('FLEXMIOR: Table not found after replacement!');
                            return;
                        }
                        
                        console.log('FLEXMIOR: Table found in DOM, ensuring IDs');
                        
                        // Re-ensure IDs after replacement
                        var idsOk = ensureTableIds();
                        
                        if (!idsOk) {
                            console.error('FLEXMIOR: IDs not set correctly, retrying...');
                            setTimeout(function() {
                                ensureTableIds();
                            }, 50);
                        }
                        
                        // Verify IDs are set
                        var $headerRow = $('#flexmior-header-row');
                        var $tbody = $('#flexmior-table-body');
                        
                        console.log('FLEXMIOR: Header row found:', $headerRow.length > 0);
                        console.log('FLEXMIOR: Table body found:', $tbody.length > 0);
                        
                        if ($headerRow.length === 0 || $tbody.length === 0) {
                            console.error('FLEXMIOR: Structure not correct, trying to fix...');
                            ensureTableIds();
                            
                            // Final check
                            var $finalHeader = $('#flexmior-header-row');
                            var $finalBody = $('#flexmior-table-body');
                            if ($finalHeader.length === 0 || $finalBody.length === 0) {
                                console.error('FLEXMIOR: Failed to set up table structure!');
                                return;
                            }
                        }
                        
                        console.log('FLEXMIOR: Converting cells to inputs');
                        
                        // Convert all cells to inputs
                        convertCellsToInputs();
                        
                        // Update hidden field
                        updateTableHTML();
                        
                        console.log('FLEXMIOR: Existing table loaded and converted successfully');
                    }, 150);
                });
                
                return true;
            } catch (e) {
                console.error('FLEXMIOR: Error loading existing table:', e);
                console.error('FLEXMIOR: Error stack:', e.stack);
                return false;
            }
        }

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

        // Builder buttons
        $(document).on('click', '#flexmior-add-row', function(e) {
            e.preventDefault();
            e.stopPropagation();

            var $table = $('#flexmior-size-chart-table');
            var $tbody = $('#flexmior-table-body');
            var $headerRow = $('#flexmior-header-row');
            
            // Ensure IDs are set
            ensureTableIds();
            
            // Get column count from header row
            var colCount = $headerRow.length > 0 ? $headerRow.find('th').length : $table.find('thead th').length;

            if (colCount <= 0) {
                alert('Please add at least one column first.');
                return false;
            }

            if ($tbody.length === 0) {
                console.error('FLEXMIOR: Table body not found');
                return false;
            }

            var $newRow = $('<tr></tr>');
            for (var i = 0; i < colCount; i++) {
                $newRow.append(
                    '<td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">' +
                    '<input type="text" class="flexmior-cell-input" value="" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">' +
                    '</td>'
                );
            }
            $tbody.append($newRow);
            updateTableHTML();
            return false;
        });

        $(document).on('click', '#flexmior-add-column', function(e) {
            e.preventDefault();
            e.stopPropagation();

            // Ensure IDs are set
            ensureTableIds();
            
            var $headerRow = $('#flexmior-header-row');
            var $tbody = $('#flexmior-table-body');
            
            if ($headerRow.length === 0) {
                console.error('FLEXMIOR: Header row not found');
                alert('Table structure is not ready. Please refresh the page.');
                return false;
            }

            $headerRow.append(
                '<th style="padding: 12px; border: 1px solid #e5e7eb; background: #f9fafb; font-weight: 600; text-align: left; min-width: 120px;">' +
                '<input type="text" class="flexmior-cell-input" value="" style="width: 100%; border: none; background: transparent; padding: 4px;">' +
                '</th>'
            );

            if ($tbody.length > 0) {
                $tbody.find('tr').each(function() {
                    $(this).append(
                        '<td style="padding: 12px; border: 1px solid #e5e7eb; background: #fff;">' +
                        '<input type="text" class="flexmior-cell-input" value="" style="width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">' +
                        '</td>'
                    );
                });
            }

            updateTableHTML();
            return false;
        });

        $(document).on('click', '#flexmior-remove-row', function(e) {
            e.preventDefault();
            e.stopPropagation();

            // Ensure IDs are set
            ensureTableIds();
            
            var $tbody = $('#flexmior-table-body');
            
            if ($tbody.length === 0) {
                console.error('FLEXMIOR: Table body not found');
                alert('Table structure is not ready. Please refresh the page.');
                return false;
            }

            var $rows = $tbody.find('tr');
            
            if (selectedRow && selectedRow.length > 0 && $.contains(document.body, selectedRow[0])) {
                // Remove selected row
                if ($rows.length > 1) {
                    selectedRow.remove();
                    selectedRow = null;
                } else {
                    alert('You must have at least one row.');
                    return false;
                }
            } else {
                // Remove last row
                if ($rows.length > 1) {
                    $rows.last().remove();
                } else {
                    alert('You must have at least one row.');
                    return false;
                }
            }
            
            updateTableHTML();
            return false;
        });

        $(document).on('click', '#flexmior-remove-column', function(e) {
            e.preventDefault();
            e.stopPropagation();

            // Ensure IDs are set
            ensureTableIds();
            
            var $headerRow = $('#flexmior-header-row');
            var $tbody = $('#flexmior-table-body');
            
            if ($headerRow.length === 0) {
                console.error('FLEXMIOR: Header row not found');
                alert('Table structure is not ready. Please refresh the page.');
                return false;
            }

            var colCount = $headerRow.find('th').length;
            if (colCount <= 1) {
                alert('You must have at least one column.');
                return false;
            }

            if (selectedColumn !== null && selectedColumn >= 0 && selectedColumn < colCount) {
                // Remove selected column
                $headerRow.find('th').eq(selectedColumn).remove();
                if ($tbody.length > 0) {
                    $tbody.find('tr').each(function() {
                        $(this).find('td').eq(selectedColumn).remove();
                    });
                }
                selectedColumn = null;
            } else {
                // Remove last column
                $headerRow.find('th').last().remove();
                if ($tbody.length > 0) {
                    $tbody.find('tr').each(function() {
                        $(this).find('td').last().remove();
                    });
                }
            }

            updateTableHTML();
            return false;
        });

        // Row/column selection
        $(document).on('click', '#flexmior-table-body tr', function() {
            $('#flexmior-table-body tr').removeClass('selected');
            $(this).addClass('selected');
            selectedRow = $(this);
        });

        $(document).on('click', '#flexmior-header-row th', function() {
            $('#flexmior-header-row th').removeClass('selected');
            $(this).addClass('selected');
            selectedColumn = $(this).index();
        });

        // Update on input
        $(document).on('input', '#flexmior-size-chart-builder .flexmior-cell-input', function() {
            updateTableHTML();
        });

        // Ensure hidden field is set right before submit
        $(document).on('submit', '#flexmior-size-chart-form', function() {
            updateTableHTML();
        });

        // Init: Wait for DOM to be fully ready, then load existing table
        setTimeout(function() {
            console.log('FLEXMIOR: Starting initialization');
            var loadedExisting = loadExistingTableIfAny();
            
            if (!loadedExisting) {
                // No existing table, just ensure structure
                console.log('FLEXMIOR: No existing table, ensuring structure');
                ensureTableIds();
                convertCellsToInputs();
                updateTableHTML();
            }
            // If loadedExisting is true, loadExistingTableIfAny() will handle the conversion
        }, 300);
    })();
});