<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; } // Exit if accessed directly

/**
 * Gutenberg блокове интеграция
 */
class Flexmior_Blocks_Integration {

	private $plugin;

	public function __construct( $plugin ) {
		$this->plugin = $plugin;
		$this->init_hooks();
	}

	private function init_hooks() {
		// Gutenberg блокове специфични hook-ове.
		// Изключваме add_checkout_warning_footer за WooCommerce Blocks, защото използваме JavaScript версията.
		// add_action( 'wp_footer', array( $this, 'add_checkout_warning_footer' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_blocks_script' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );

		// Debug скриптът е деактивиран за production.
		// add_action( 'wp_head', array( $this, 'inject_debug_and_css_check' ), 5 );
	}

	/**
	 * Зарежда Blocks специфични стилове
	 */
	public function enqueue_styles() {
		if ( ( is_checkout() || is_cart() ) && $this->is_blocks_checkout() ) {
			wp_enqueue_style(
				'flexmior-blocks-styles',
				FLEXMIOR_PLUGIN_URL . 'integrations/blocks/blocks-styles.css',
				array(),
				FLEXMIOR_VERSION
			);
		}
	}

	/**
	 * Добавя предупреждение в footer за Gutenberg блокове
	 * Функцията е деактивирана - използваме само JavaScript версията
	 */
	public function add_checkout_warning_footer() {
		// Деактивирано - използваме само JavaScript версията.
			return;
	}

	/**
	 * Зарежда JavaScript за Gutenberg блокове
	 */
	public function enqueue_blocks_script() {
		// Проверяваме дали трябва да показваме на checkout или cart.
		$should_display = false;
		if ( is_checkout() && $this->plugin->should_display_in_checkout() ) {
			$should_display = true;
		} elseif ( is_cart() && $this->plugin->should_display_in_cart() ) {
			$should_display = true;
		}

		if ( ! $should_display || ! $this->is_blocks_checkout() || ! $this->plugin->is_enabled() || ! $this->plugin->is_cart_valid() || Flexmior_Integration_Manager::has_warning_displayed() ) {
			return;
		}

		$minimum    = $this->plugin->get_minimum_amount();
		$cart_total = $this->plugin->get_cart_total();

		if ( $minimum <= 0 || $cart_total >= $minimum ) {
			return;
		}

		$remaining = $minimum - $cart_total;

		$message = $this->plugin->process_message_shortcodes(
			$this->plugin->get_custom_message_text(),
			$minimum,
			$cart_total,
			$remaining
		);
		// Специално за Gutenberg – прилагаме inline цветове,
		// защото CSS от блоковете често override-ва нашите класове.
		$message = $this->apply_inline_colors_to_message( $message );

		$styles = $this->plugin->get_custom_styles();

		// Разрешаваме inline стилове за цветовете на плейсхолдърите и всички тагове от wc_price()
		$allowed_html = wp_kses_allowed_html( 'post' );
		if ( ! isset( $allowed_html['span'] ) ) {
			$allowed_html['span'] = array();
		}
		$allowed_html['span']['style'] = array();
		$allowed_html['span']['class'] = array();
		$allowed_html['bdi']           = array();
		$message_safe                  = wp_kses( $message, $allowed_html );

		// Ескапираме съобщението за JavaScript, но запазваме HTML структурата.
		// Заменяме " с \" за да работи в JavaScript стринг.
		$message_js = str_replace( array( "\r\n", "\r", "\n", "'", '"' ), array( '', '', '', "\\'", '\\"' ), $message_safe );
		$styles_js  = str_replace( array( "\r\n", "\r", "\n", "'", '"' ), array( '', '', '', "\\'", '\\"' ), $styles );

		// Първо се уверим че jQuery е зареден.
		wp_enqueue_script( 'jquery' );

		// Вземаме цветовете за да ги приложим директно чрез JavaScript.
		$minimum_amount_color   = get_option( 'flexmior_minimum_amount_color', '' );
		$current_amount_color   = get_option( 'flexmior_current_amount_color', '' );
		$remaining_amount_color = get_option( 'flexmior_remaining_amount_color', '' );

		$script = '
        (function() {
            // Функция за прилагане на цветовете директно към елементите.
            function applyColorsToWarning(warningElement) {
                if (!warningElement) return;
                
                var minColor = "' . esc_js( $minimum_amount_color ) . '";
                var currColor = "' . esc_js( $current_amount_color ) . '";
                var remColor = "' . esc_js( $remaining_amount_color ) . '";
                
                // Прилагаме цветовете към всички span тагове вътре в класовете.
                if (minColor) {
                    var minSpans = warningElement.querySelectorAll(".flexmior-minimum-amount, .flexmior-minimum-amount *");
                    minSpans.forEach(function(span) {
                        span.style.setProperty("color", minColor, "important");
                        // Прилагаме и на всички вложени елементи.
                        var nested = span.querySelectorAll("*");
                        nested.forEach(function(el) {
                            el.style.setProperty("color", minColor, "important");
                        });
                    });
                }
                
                if (currColor) {
                    var currSpans = warningElement.querySelectorAll(".flexmior-current-amount, .flexmior-current-amount *");
                    currSpans.forEach(function(span) {
                        span.style.setProperty("color", currColor, "important");
                        var nested = span.querySelectorAll("*");
                        nested.forEach(function(el) {
                            el.style.setProperty("color", currColor, "important");
                        });
                    });
                }
                
                if (remColor) {
                    var remSpans = warningElement.querySelectorAll(".flexmior-remaining-amount, .flexmior-remaining-amount *");
                    remSpans.forEach(function(span) {
                        span.style.setProperty("color", remColor, "important");
                        var nested = span.querySelectorAll("*");
                        nested.forEach(function(el) {
                            el.style.setProperty("color", remColor, "important");
                        });
                    });
                }
            }
            
            // Функция за премахване на дублиращи се съобщения.
            function removeDuplicateWarnings() {
                // Първо премахваме всички PHP съобщения ако има Blocks версия.
                var blocksWarning = document.querySelector(".flexmior-blocks-warning");
                if (blocksWarning) {
                    var phpNotices = document.querySelectorAll(".flexmior-php-notice, .flexible-minimum-order-cart-notice:not(.flexmior-blocks-warning)");
                    phpNotices.forEach(function(notice) {
                        notice.remove();
                    });
                }
                
                var allWarnings = document.querySelectorAll(".flexible-minimum-order-checkout-warning, .flexible-minimum-order-cart-notice, .flexmior-blocks-warning, .flexmior-default-warning");
                if (allWarnings.length > 1) {
                    var blocksWarningFound = null;
                    var otherWarnings = [];
                    
                    allWarnings.forEach(function(warning) {
                        if (warning.classList.contains("flexmior-blocks-warning")) {
                            blocksWarningFound = warning;
                        } else {
                            otherWarnings.push(warning);
                        }
                    });
                    
                    // Премахваме всички други съобщения, оставяме само Blocks версията.
                    if (blocksWarningFound) {
                        otherWarnings.forEach(function(warning) {
                            warning.remove();
                        });
                    } else if (otherWarnings.length > 0) {
                        // Ако няма Blocks версия, оставяме само първото.
                        for (var i = 1; i < otherWarnings.length; i++) {
                            otherWarnings[i].remove();
                        }
                    }
                }
            }
            
            function insertWarning() {
                if (typeof flexmiorBlocksWarningDisplayed === "undefined") {
                    flexmiorBlocksWarningDisplayed = false;
                }
                
                // Проверяваме за съществуващи съобщения - включително и тези от други интеграции.
                var existingWarnings = document.querySelectorAll(".flexible-minimum-order-checkout-warning, .flexible-minimum-order-cart-notice, .flexmior-blocks-warning, .flexmior-default-warning");
                
                // Ако има повече от 1 съобщение, премахваме дублиращите (оставяме само Blocks версията)
                if (existingWarnings.length > 1) {
                    var blocksWarning = null;
                    var otherWarnings = [];
                    
                    existingWarnings.forEach(function(warning) {
                        if (warning.classList.contains("flexmior-blocks-warning")) {
                            blocksWarning = warning;
                        } else {
                            otherWarnings.push(warning);
                }
                    });
                    
                    // Премахваме всички други съобщения, оставяме само Blocks версията.
                    if (blocksWarning) {
                        otherWarnings.forEach(function(warning) {
                            warning.remove();
                        });
                        applyColorsToWarning(blocksWarning);
                        flexmiorBlocksWarningDisplayed = true;
                        return;
                    } else if (otherWarnings.length > 0) {
                        // Ако няма Blocks версия, оставяме само първото и премахваме останалите.
                        for (var i = 1; i < otherWarnings.length; i++) {
                            otherWarnings[i].remove();
                        }
                        applyColorsToWarning(otherWarnings[0]);
                        flexmiorBlocksWarningDisplayed = true;
                        return;
                    }
                }
                
                // Ако вече има точно 1 съобщение, само прилагаме цветовете.
                if (existingWarnings.length === 1) {
                    applyColorsToWarning(existingWarnings[0]);
                    flexmiorBlocksWarningDisplayed = true;
                    return;
                }
                
                // Ако вече е маркирано като показано, не правим нищо.
                if (flexmiorBlocksWarningDisplayed) {
                    return;
                }
                
                if (!flexmiorBlocksWarningDisplayed && existingWarnings.length === 0) {
                    ';
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already escaped with wp_kses() and str_replace() for JavaScript
					$script .= 'var warningHtml = "<div class=\\"woocommerce-error flexible-minimum-order-checkout-warning flexmior-blocks-warning\\" style=\\"' . esc_js( $styles_js ) . ' display: block !important; position: relative !important; z-index: 9999 !important; margin: 20px 0 !important;\\">' . $message_js . '</div>";';
					$script .= '
                    
                    // Опитваме да добавим ПРЕДИ целия WooCommerce Blocks контейнер (за да е на самостоятелен ред)
                    var target = null;
                    var targetSelector = null;
                    var insertBefore = false; // флаг за да вмъкнем преди елемента, а не вътре
                    
                    // Първо проверяваме за cart блок - вмъкваме ПРЕДИ него за да е на цял ред.
                    var cartBlock = document.querySelector(".wp-block-woocommerce-cart, .wc-block-cart");
                    if (cartBlock) {
                        target = cartBlock;
                        targetSelector = "before cart block";
                        insertBefore = true;
                    }
                    
                    // Ако не сме намерили cart, проверяваме за checkout.
                    if (!target) {
                        var checkoutBlock = document.querySelector(".wp-block-woocommerce-checkout, .wc-block-checkout");
                    if (checkoutBlock) {
                        target = checkoutBlock;
                            targetSelector = "before checkout block";
                            insertBefore = true;
                        }
                    }
                    
                    // Ако все още нямаме target, опитваме се с общи селектори.
                    if (!target) {
                        var wcBlockCheckout = document.querySelector(".wc-block-checkout");
                        var woocommerceCheckout = document.querySelector(".woocommerce-checkout");
                        var mainContent = document.querySelector("main, .entry-content, .wp-block-group");
                        
                        if (wcBlockCheckout) {
                        target = wcBlockCheckout;
                            targetSelector = ".wc-block-checkout";
                            insertBefore = true;
                    } else if (woocommerceCheckout) {
                        target = woocommerceCheckout;
                            targetSelector = ".woocommerce-checkout";
                            insertBefore = true;
                        } else if (mainContent) {
                            target = mainContent;
                            targetSelector = "main content";
                            insertBefore = false;
                    } else {
                        target = document.body;
                            targetSelector = "body";
                            insertBefore = false;
                        }
                    }
                    
                    if (target) {
                        // Вмъкваме ПРЕДИ блока (за да е на самостоятелен ред) или в началото.
                        if (insertBefore) {
                            target.insertAdjacentHTML("beforebegin", warningHtml);
                        } else {
                        target.insertAdjacentHTML("afterbegin", warningHtml);
                        }
                        
                        // Прилагаме цветовете веднага след вмъкването.
                        // Ако е вмъкнато преди елемента, търсим в parent-а или в документа.
                        var insertedWarning;
                        if (insertBefore && target.previousElementSibling) {
                            insertedWarning = target.previousElementSibling;
                            if (!insertedWarning.classList.contains("flexible-minimum-order-checkout-warning")) {
                                insertedWarning = document.querySelector(".flexible-minimum-order-checkout-warning.flexmior-blocks-warning");
                            }
                        } else {
                            insertedWarning = target.querySelector(".flexible-minimum-order-checkout-warning");
                        }
                        
                        if (insertedWarning) {
                            applyColorsToWarning(insertedWarning);
                        }
                        
                        flexmiorBlocksWarningDisplayed = true;
                        
                        // Маркираме че съобщението е показано.
                        // Използваме data attribute за да маркираме в DOM-а.
                        if (insertedWarning) {
                            insertedWarning.setAttribute("data-flexmior-displayed", "true");
                        }
                        
                        // Използваме MutationObserver за да следя промени в DOM-а (за React re-renders)
                        if (typeof MutationObserver !== "undefined") {
                            var observer = new MutationObserver(function(mutations) {
                                mutations.forEach(function(mutation) {
                                    if (mutation.addedNodes.length > 0) {
                                        var warnings = document.querySelectorAll(".flexible-minimum-order-checkout-warning, .flexible-minimum-order-cart-notice");
                                        warnings.forEach(function(warning) {
                                            // Проверяваме дали цветовете са приложени.
                                            var minSpans = warning.querySelectorAll(".flexmior-minimum-amount");
                                            if (minSpans.length > 0) {
                                                var firstSpan = minSpans[0];
                                                var computedColor = window.getComputedStyle(firstSpan).color;
                                                if (!computedColor || computedColor === "rgb(0, 0, 0)" || computedColor === "rgb(51, 51, 51)") {
                                                    applyColorsToWarning(warning);
                                                }
                                            }
                                        });
                                    }
                                });
                            });
                            
                            observer.observe(target, {
                                childList: true,
                                subtree: true
                            });
                        }
                    }
                } else {
                    // Прилагаме цветовете и на съществуващите съобщения.
                    existingWarnings.forEach(function(warning) {
                        applyColorsToWarning(warning);
                    });
                }
            }
            
            // Опитваме с jQuery ако е наличен.
            if (typeof jQuery !== "undefined") {
                jQuery(document).ready(function($) {
                    // Първо премахваме дублиращите се съобщения.
                    removeDuplicateWarnings();
                    
                    insertWarning();
                    
                    // Опитваме след малко за да хванем React рендиране (само веднъж)
                    setTimeout(function() {
                        removeDuplicateWarnings();
                        insertWarning();
                    }, 1000);
                });
            } else {
                // Използваме vanilla JavaScript.
                if (document.readyState === "loading") {
                    document.addEventListener("DOMContentLoaded", function() {
                        // Първо премахваме дублиращите се съобщения.
                        removeDuplicateWarnings();
                        
                        insertWarning();
                        
                        // Опитваме след малко за да хванем React рендиране (само веднъж)
                        setTimeout(function() {
                            removeDuplicateWarnings();
                            insertWarning();
                        }, 1000);
                    });
                } else {
                    // Първо премахваме дублиращите се съобщения.
                    removeDuplicateWarnings();
                    
                    insertWarning();
                    
                    // Опитваме след малко за да хванем React рендиране (само веднъж)
                    setTimeout(function() {
                        removeDuplicateWarnings();
                        insertWarning();
                    }, 1000);
                }
            }
            
            // Също така слушаме за window load (премахваме дублиращите се и прилагаме цветовете)
            window.addEventListener("load", function() {
                removeDuplicateWarnings();
                var existingWarnings = document.querySelectorAll(".flexible-minimum-order-checkout-warning, .flexible-minimum-order-cart-notice, .flexmior-blocks-warning");
                if (existingWarnings.length > 0) {
                    existingWarnings.forEach(function(warning) {
                        applyColorsToWarning(warning);
                    });
                }
            });
        })();
        ';

		// The warning above is rendered once, from the cart total at page-render time.
		// A Blocks cart/checkout changes quantities over the Store API without reloading,
		// so without this the notice stayed on screen after the customer had added
		// enough (or stayed hidden after they removed items).
		$script .= '
        (function() {
            var minimum = ' . (float) $minimum . ';

            function liveTotal() {
                try {
                    var store = window.wp && window.wp.data && window.wp.data.select( "wc/store/cart" );
                    if ( ! store ) { return null; }
                    var totals = store.getCartTotals();
                    if ( ! totals || typeof totals.total_price === "undefined" ) { return null; }
                    var minor = parseInt( totals.total_price, 10 );
                    var places = typeof totals.currency_minor_unit === "number" ? totals.currency_minor_unit : 2;
                    if ( isNaN( minor ) ) { return null; }
                    return minor / Math.pow( 10, places );
                } catch ( e ) { return null; }
            }

            function sync() {
                var total = liveTotal();
                if ( total === null ) { return; }
                var el = document.querySelector( ".flexible-minimum-order-checkout-warning" );
                if ( ! el ) { return; }
                el.style.display = ( total < minimum ) ? "block" : "none";
            }

            if ( window.wp && window.wp.data && window.wp.data.subscribe ) {
                var last = null;
                window.wp.data.subscribe( function () {
                    var t = liveTotal();
                    if ( t !== last ) { last = t; sync(); }
                } );
            }
        })();
        ';

		wp_add_inline_script( 'jquery', $script );
	}

	/**
	 * Проверява дали е Gutenberg блокове checkout
	 */
	private function is_blocks_checkout() {
		// Проверяваме дали има Gutenberg блокове.
		$has_checkout_block    = has_block( 'woocommerce/checkout' );
		$has_cart_block        = has_block( 'woocommerce/cart' );
		$is_wc_blocks_checkout = function_exists( 'is_wc_blocks_checkout' ) && is_wc_blocks_checkout();
		$is_wc_blocks_cart     = function_exists( 'is_wc_blocks_cart' ) && is_wc_blocks_cart();

		return $has_checkout_block || $has_cart_block || $is_wc_blocks_checkout || $is_wc_blocks_cart;
	}

	/**
	 * Прилага inline цветове към плейсхолдърите САМО за Gutenberg.
	 * Това заобикаля агресивния CSS на WooCommerce Blocks.
	 * Използваме по-агресивен подход - прилагаме цветовете директно към всички span тагове вътре.
	 */
	private function apply_inline_colors_to_message( $message ) {
		$minimum_amount_color   = get_option( 'flexmior_minimum_amount_color', '' );
		$current_amount_color   = get_option( 'flexmior_current_amount_color', '' );
		$remaining_amount_color = get_option( 'flexmior_remaining_amount_color', '' );

		// Ако няма зададени цветове, връщаме както е.
		if ( empty( $minimum_amount_color ) && empty( $current_amount_color ) && empty( $remaining_amount_color ) ) {
			return $message;
		}

		// Използваме regex за да намерим всички span тагове с класовете и да добавим inline стилове.
		// Това работи дори когато има вложени span тагове от wc_price()
		if ( ! empty( $minimum_amount_color ) ) {
			// Търсим отварящия span таг с класа flexmior-minimum-amount и добавяме style атрибут.
			$message = preg_replace(
				'/(<span[^>]*class=["\'][^"\']*flexmior-minimum-amount[^"\']*["\'][^>]*)(>)/i',
				'$1 style="color: ' . esc_attr( $minimum_amount_color ) . ' !important;"$2',
				$message
			);
			// Ако няма style атрибут, добавяме го.
			$message = preg_replace(
				'/(<span[^>]*class=["\'][^"\']*flexmior-minimum-amount[^"\']*["\'][^>]*)(>)/i',
				'$1 style="color: ' . esc_attr( $minimum_amount_color ) . ' !important;"$2',
				$message
			);
		}

		if ( ! empty( $current_amount_color ) ) {
			$message = preg_replace(
				'/(<span[^>]*class=["\'][^"\']*flexmior-current-amount[^"\']*["\'][^>]*)(>)/i',
				'$1 style="color: ' . esc_attr( $current_amount_color ) . ' !important;"$2',
				$message
			);
		}

		if ( ! empty( $remaining_amount_color ) ) {
			$message = preg_replace(
				'/(<span[^>]*class=["\'][^"\']*flexmior-remaining-amount[^"\']*["\'][^>]*)(>)/i',
				'$1 style="color: ' . esc_attr( $remaining_amount_color ) . ' !important;"$2',
				$message
			);
		}

		return $message;
	}

	/**
	 * Инжектира debug скрипт и проверка за CSS променливи в head
	 * Функцията е деактивирана за production
	 */
	public function inject_debug_and_css_check() {
		// Деактивирано за production.
			return;
	}
}
