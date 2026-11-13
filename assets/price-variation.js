/**
 * Price Variation — front-end behaviour.
 *
 * Selecting a row/card/pill mirrors the choice into WooCommerce's own variation form.
 * The two configurable checkbox colours arrive via wp_localize_script; everything else
 * is static, so this file can be cached by the browser (it used to be a PHP string).
 */
( function ( $ ) {
	'use strict';

	var cfg = window.flexmiorPriceVariation || { checkboxBg: '#ffffff', checkboxSelectedBg: '#2271b1' };

$(document).ready(function() {
                // Обработваме кликване за всички темплейти.
                function handleVariationClick(element) {
                    var variationId = $(element).data('variation-id');
                    
                    if (!variationId) return;
                    
                    // Премахваме предишния избор.
                    $('.flexmior-variation-row, .flexmior-variation-card, .flexmior-variation-compact-item, .flexmior-variation-grid-item, .flexmior-variation-checkbox-item').removeClass('selected');
                    // Маркираме текущия елемент.
                    $(element).addClass('selected');
                    
                    // Обновяваме скритото поле за variation_id.
                    $('#flexmior-selected-variation-id').val(variationId);
                    
                    // Опитваме се да изберем вариацията в формата.
                    if ($('.variations_form').length) {
                        // The attributes live on the clicked element; this used to read an
                        // undeclared global, so every click threw and the native selects
                        // were never set.
                        var variationAttributes = $(element).attr('data-variation-attributes');

                        if (typeof variationAttributes === 'string' && variationAttributes !== '') {
                            try {
                                variationAttributes = JSON.parse(variationAttributes);
                            } catch(e) {
                                return;
                            }
                        }

                        if (!variationAttributes || typeof variationAttributes !== 'object') {
                            return;
                        }

                        // Използваме данните от data-variation-attributes.
                        $.each(variationAttributes, function(attrName, attrValue) {
                            if (attrValue) {
                                // Търсим select за този атрибут - използваме по-безопасен начин.
                                var selectElements = $('.variations_form select');
                                var foundSelect = null;
                                selectElements.each(function() {
                                    if ($(this).attr('name') === attrName) {
                                        foundSelect = $(this);
                                        return false;
                                    }
                                });
                                
                                if (foundSelect && foundSelect.length) {
                                    // Търсим опцията която съответства на стойността.
                                    foundSelect.find('option').each(function() {
                                        var optionValue = $(this).val();
                                        if (optionValue === attrValue) {
                                            foundSelect.val(optionValue).trigger('change');
                                            return false;
                                        }
                                    });
                                }
                            }
                        });
                    }
                }
                
                // Функция за обновяване на визуалния вид на checkbox.
                function updateCheckboxVisual(element) {
                    var checkboxBg = '' + cfg.checkboxBg + '';
                    var checkboxSelectedBg = '' + cfg.checkboxSelectedBg + '';
                    
                    // Премахваме визуалния избор от всички checkbox-ове.
                    $('.flexmior-variation-checkbox-item').each(function() {
                        $(this).find('.flexmior-checkbox-check').hide();
                        $(this).find('.flexmior-checkbox-wrapper').css('background', checkboxBg);
                    });
                    
                    // Показваме визуалния избор на избрания.
                    if ($(element).hasClass('selected')) {
                        $(element).find('.flexmior-checkbox-check').show();
                        $(element).find('.flexmior-checkbox-wrapper').css('background', checkboxSelectedBg);
                    }
                }
                
                // Функция за обновяване на Add to Cart бутона.
                function updateAddToCartButton() {
                    var selectedVariationId = $('.flexmior-variation-row.selected, .flexmior-variation-card.selected, .flexmior-variation-compact-item.selected, .flexmior-variation-grid-item.selected, .flexmior-variation-checkbox-item.selected').attr('data-variation-id');
                    if (selectedVariationId) {
                        $('#flexmior-selected-variation-id').val(selectedVariationId);
                        $('.flexmior-custom-add-to-cart button.single_add_to_cart_button').prop('disabled', false).removeClass('disabled');
                    } else {
                        $('#flexmior-selected-variation-id').val('');
                        $('.flexmior-custom-add-to-cart button.single_add_to_cart_button').prop('disabled', true).addClass('disabled');
                    }
                }
                
                // Table template.
                $(document).on('click', '.flexmior-variation-row.in-stock', function() {
                    handleVariationClick(this);
                    updateAddToCartButton();
                });
                
                // Cards template.
                $(document).on('click', '.flexmior-variation-card.in-stock', function() {
                    handleVariationClick(this);
                    updateAddToCartButton();
                });
                
                // Compact template.
                $(document).on('click', '.flexmior-variation-compact-item.in-stock', function() {
                    handleVariationClick(this);
                    updateAddToCartButton();
                });
                
                // Grid template.
                $(document).on('click', '.flexmior-variation-grid-item.in-stock', function() {
                    handleVariationClick(this);
                    updateAddToCartButton();
                });
                
                // Checkbox template.
                $(document).on('click', '.flexmior-variation-checkbox-item.in-stock', function(e) {
                    e.preventDefault();
                    handleVariationClick(this);
                    updateAddToCartButton();
                    updateCheckboxVisual(this);
                });
                
                // Инициализираме бутона при зареждане.
                updateAddToCartButton();
                
                // Обновяваме визуалния вид на checkbox-овете.
                $('.flexmior-variation-checkbox-item.selected').each(function() {
                    updateCheckboxVisual(this);
                });
            });
}( jQuery ) );
