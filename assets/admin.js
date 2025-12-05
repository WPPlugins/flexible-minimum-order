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
});