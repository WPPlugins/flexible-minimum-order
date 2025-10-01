/**
 * Order Progress Live Preview
 * Flexible Minimum Order Plugin
 */

jQuery(document).ready(function($) {
    'use strict';
    
    // Demo data
    const demoData = {
        minimum: 25.00,
        cartTotal: 15.00,
        currency: 'BGN'
    };
    
    // Display options mapping
    const displayOptions = {
        'cart_top': 'Cart - Top',
        'cart_bottom': 'Cart - Bottom', 
        'checkout_top': 'Checkout - Top',
        'checkout_notice': 'Checkout - Notice',
        'floating_right': 'Floating - Right Side',
        'popup_add_to_cart': 'Popup - Add to Cart'
    };
    
    // Style options mapping
    const styleOptions = {
        'bar_message': 'Bar + Message',
        'message_only': 'Message Only',
        'pill_compact': 'Compact Pill'
    };
    
    // Format currency
    function formatCurrency(amount, currency = 'BGN') {
        return new Intl.NumberFormat('bg-BG', {
            style: 'currency',
            currency: currency,
            minimumFractionDigits: 2
        }).format(amount);
    }
    
    // Calculate progress percentage
    function calculateProgress(cartTotal, minimum) {
        if (minimum <= 0) return 0;
        return Math.min((cartTotal / minimum) * 100, 100);
    }
    
    // Generate preview content
    function generatePreview() {
        const enabled = $('#flexmior_op_enabled').is(':checked');
        const amount = parseFloat($('#flexmior_op_min_order_amount').val()) || demoData.minimum;
        const display = $('#flexmior_op_display').val();
        const message = $('#flexmior_op_message').val() || 'Остават {remaining} до минималната поръчка от {minimum}.';
        const style = $('#flexmior_op_style').val();
        
        if (!enabled) {
            $('#fmo-preview-content').html('<p class="fmo-preview-disabled">Order Progress is disabled</p>');
            return;
        }
        
        const remaining = Math.max(amount - demoData.cartTotal, 0);
        const progress = calculateProgress(demoData.cartTotal, amount);
        
        // Replace placeholders in message
        let processedMessage = message
            .replace(/{remaining}/g, formatCurrency(remaining))
            .replace(/{minimum}/g, formatCurrency(amount))
            .replace(/{currency}/g, demoData.currency);
        
        let previewHtml = '';
        
        switch (style) {
            case 'bar_message':
                previewHtml = `
                    <div class="fmo-progress-container">
                        <div class="fmo-progress-bar">
                            <div class="fmo-progress-fill" style="width: ${progress}%"></div>
                        </div>
                        <div class="fmo-progress-message">${processedMessage}</div>
                    </div>
                `;
                break;
                
            case 'message_only':
                previewHtml = `
                    <div class="fmo-message-only">
                        <div class="fmo-progress-message">${processedMessage}</div>
                    </div>
                `;
                break;
                
            case 'pill_compact':
                previewHtml = `
                    <div class="fmo-pill-container">
                        <div class="fmo-pill-progress">
                            <span class="fmo-pill-text">${Math.round(progress)}%</span>
                        </div>
                        <div class="fmo-pill-message">${processedMessage}</div>
                    </div>
                `;
                break;
        }
        
        $('#fmo-preview-content').html(previewHtml);
        
        // Update pill indicators
        $('#fmo-preview-position').text(`Position: ${displayOptions[display]}`);
        $('#fmo-preview-style').text(`Style: ${styleOptions[style]}`);
        $('#fmo-preview-currency').text(`Currency: ${demoData.currency}`);
    }
    
    // Event listeners (only for enabled fields)
    $('#flexmior_op_min_order_amount, #flexmior_op_display, #flexmior_op_message, #flexmior_op_style').on('change input', function() {
        if (!$(this).prop('disabled')) {
            generatePreview();
        }
    });
    
    // Initial preview generation
    generatePreview();
    
    // Show disabled state message
    $('#fmo-preview-content').html(`
        <div class="fmo-preview-disabled">
            <div style="text-align: center; padding: 20px;">
                <div style="font-size: 24px; margin-bottom: 12px;">🚧</div>
                <div style="font-weight: 600; color: #92400e; margin-bottom: 8px;">Coming Soon</div>
                <div style="font-size: 14px; color: #6b7280;">This feature is under development</div>
            </div>
        </div>
    `);
    
    // Add some demo controls for testing
    $('#fmo-preview').append(`
        <div class="fmo-demo-controls" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e5e7eb;">
            <h4 style="margin: 0 0 10px 0; font-size: 14px; color: #6b7280;">Demo Controls</h4>
            <div style="display: flex; gap: 10px; align-items: center;">
                <label style="font-size: 12px; color: #6b7280;">Cart Total:</label>
                <input type="range" id="fmo-demo-cart-total" min="0" max="50" step="1" value="15" style="flex: 1; max-width: 200px;">
                <span id="fmo-demo-cart-total-value" style="font-size: 12px; color: #111827; min-width: 60px;">15.00 BGN</span>
            </div>
        </div>
    `);
    
    // Demo controls functionality
    $('#fmo-demo-cart-total').on('input', function() {
        const value = parseFloat($(this).val());
        demoData.cartTotal = value;
        $('#fmo-demo-cart-total-value').text(formatCurrency(value));
        generatePreview();
    });
});
