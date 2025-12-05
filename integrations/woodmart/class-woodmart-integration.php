<?php
if ( ! defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly

/**
 * Woodmart тема интеграция
 * 
 * Woodmart е популярна WooCommerce тема с AJAX cart и специфични hooks.
 * Тази интеграция осигурява правилното показване на съобщенията за минимална поръчка.
 */
class Flexmior_Woodmart_Integration {
    
    private $plugin;
    
    public function __construct( $plugin ) {
        $this->plugin = $plugin;
        $this->init_hooks();
    }
    
    private function init_hooks() {
        // Woodmart специфични hook-ове
        add_action( 'woocommerce_before_checkout_form', array( $this, 'add_checkout_warning' ), 5 );
        add_action( 'woocommerce_before_cart', array( $this, 'add_cart_warning' ), 5 );
        
        // Woodmart AJAX cart update - добавяме съобщение след AJAX обновяване
        add_action( 'woocommerce_before_cart_table', array( $this, 'add_cart_warning' ), 5 );
        
        // Woodmart header cart widget
        add_action( 'woodmart_before_mini_cart', array( $this, 'add_mini_cart_warning' ) );
        
        // Footer fallback за Woodmart
        add_action( 'wp_footer', array( $this, 'add_checkout_warning_footer' ) );
        
        // Зареждаме стилове
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
        
        // JavaScript за AJAX cart update в Woodmart
        add_action( 'wp_footer', array( $this, 'add_ajax_cart_script' ) );
    }
    
    /**
     * Зарежда Woodmart специфични стилове
     */
    public function enqueue_styles() {
        if ( ( is_checkout() || is_cart() ) && $this->is_woodmart_theme() ) {
            wp_enqueue_style( 
                'flexmior-woodmart-styles', 
                FLEXMIOR_PLUGIN_URL . 'integrations/woodmart/woodmart-styles.css', 
                array(), 
                FLEXMIOR_VERSION 
            );
        }
    }
    
    /**
     * Добавя предупреждение в Woodmart checkout
     */
    public function add_checkout_warning() {
        // Проверяваме дали е WooCommerce Blocks - ако е, не показваме тук
        if ( $this->is_blocks_checkout() ) {
            return;
        }
        
        if ( ! $this->is_woodmart_theme() || ! $this->plugin->is_enabled() || ! $this->plugin->is_cart_valid() || ! $this->plugin->should_display_in_checkout() || Flexmior_Integration_Manager::has_warning_displayed() ) {
            return;
        }

        $this->render_warning_message( 'flexmior-woodmart-checkout-warning' );
    }
    
    /**
     * Добавя предупреждение в Woodmart cart
     */
    public function add_cart_warning() {
        // Проверяваме дали е WooCommerce Blocks - ако е, не показваме тук
        if ( $this->is_blocks_checkout() ) {
            return;
        }
        
        if ( ! $this->is_woodmart_theme() || ! $this->plugin->is_enabled() || ! $this->plugin->is_cart_valid() || ! $this->plugin->should_display_in_cart() || Flexmior_Integration_Manager::has_warning_displayed() ) {
            return;
        }

        $this->render_warning_message( 'flexmior-woodmart-cart-warning' );
    }
    
    /**
     * Добавя предупреждение в Woodmart mini cart
     */
    public function add_mini_cart_warning() {
        if ( ! $this->is_woodmart_theme() || ! $this->plugin->is_enabled() || ! $this->plugin->is_cart_valid() ) {
            return;
        }

        $minimum = $this->plugin->get_minimum_amount();
        $cart_total = $this->plugin->get_cart_total();
        
        if ( $minimum > 0 && $cart_total < $minimum ) {
            $remaining = $minimum - $cart_total;
            
            // Опростено съобщение за mini cart
            /* translators: %s: remaining amount to reach minimum */
            $message = sprintf(
                // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
                __( 'Add %s more to checkout', 'flexible-minimum-order' ),
                wc_price( $remaining )
            );
            
            echo '<div class="flexmior-woodmart-mini-cart-warning">';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wc_price() returns safe HTML
            echo $message;
            echo '</div>';
        }
    }
    
    /**
     * Добавя предупреждение в footer за Woodmart
     */
    public function add_checkout_warning_footer() {
        // Проверяваме дали е WooCommerce Blocks - ако е, не показваме тук
        if ( $this->is_blocks_checkout() ) {
            return;
        }
        
        if ( ! is_checkout() || ! $this->is_woodmart_theme() || ! $this->plugin->is_enabled() || ! $this->plugin->is_cart_valid() || ! $this->plugin->should_display_in_checkout() || Flexmior_Integration_Manager::has_warning_displayed() ) {
            return;
        }

        $this->render_warning_message( 'flexmior-woodmart-footer-warning', true );
    }
    
    /**
     * Рендира съобщението за предупреждение
     */
    private function render_warning_message( $extra_class = '', $fixed_position = false ) {
        $minimum = $this->plugin->get_minimum_amount();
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
        
        $styles = $this->plugin->get_custom_styles();
        
        if ( $fixed_position ) {
            $inline_styles = $styles ? esc_attr( $styles ) . ' display: block !important; position: fixed !important; top: 20px !important; left: 50% !important; transform: translateX(-50%) !important; z-index: 99999 !important; max-width: 90% !important; box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;' : 'display: block !important; position: fixed !important; top: 20px !important; left: 50% !important; transform: translateX(-50%) !important; z-index: 99999 !important; max-width: 90% !important; box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;';
        } else {
            $inline_styles = $styles ? esc_attr( $styles ) . ' display: block !important; position: relative !important; z-index: 9999 !important;' : 'display: block !important; position: relative !important; z-index: 9999 !important;';
        }
        
        // Разрешаваме inline стилове за цветовете на плейсхолдърите и всички тагове от wc_price()
        $allowed_html = wp_kses_allowed_html( 'post' );
        if ( ! isset( $allowed_html['span'] ) ) {
            $allowed_html['span'] = array();
        }
        $allowed_html['span']['style'] = array();
        $allowed_html['span']['class'] = array();
        $allowed_html['bdi'] = array();
        $message_safe = wp_kses( $message, $allowed_html );
        
        echo '<div class="woocommerce-error flexible-minimum-order-checkout-warning flexmior-woodmart-warning ' . esc_attr( $extra_class ) . '" style="' . esc_attr( $inline_styles ) . '">';
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already escaped with wp_kses()
        echo $message_safe;
        echo '</div>';
        
        Flexmior_Integration_Manager::mark_warning_displayed();
    }
    
    /**
     * Добавя JavaScript за AJAX cart update в Woodmart
     */
    public function add_ajax_cart_script() {
        if ( ! $this->is_woodmart_theme() || ! $this->plugin->is_enabled() ) {
            return;
        }
        
        if ( ! is_cart() && ! is_checkout() ) {
            return;
        }
        
        $minimum = $this->plugin->get_minimum_amount();
        if ( $minimum <= 0 ) {
            return;
        }
        
        ?>
        <script type="text/javascript">
        (function($) {
            // Woodmart използва AJAX за обновяване на количката
            // Слушаме за събитията на Woodmart и WooCommerce
            $(document.body).on('updated_cart_totals updated_checkout wc_fragments_refreshed', function() {
                // Премахваме дублиращи се съобщения
                var warnings = $('.flexmior-woodmart-warning');
                if (warnings.length > 1) {
                    warnings.slice(1).remove();
                }
            });
            
            // Woodmart специфично събитие за AJAX cart
            $(document).on('woodmart-cart-fragments-loaded', function() {
                // Проверяваме за дублиращи се съобщения
                var warnings = $('.flexmior-woodmart-warning');
                if (warnings.length > 1) {
                    warnings.slice(1).remove();
                }
            });
        })(jQuery);
        </script>
        <?php
    }
    
    /**
     * Проверява дали е Woodmart тема
     */
    private function is_woodmart_theme() {
        // Woodmart дефинира тези константи
        if ( defined( 'WOODMART_THEME_DIR' ) ) {
            return true;
        }
        
        // Проверка за Woodmart функции
        if ( function_exists( 'woodmart_get_opt' ) ) {
            return true;
        }
        
        // Проверка на името на темата
        $theme = wp_get_theme();
        $theme_name = strtolower( $theme->get( 'Name' ) );
        $template = strtolower( get_template() );
        
        return strpos( $theme_name, 'woodmart' ) !== false || 
               strpos( $template, 'woodmart' ) !== false;
    }
    
    /**
     * Проверява дали е WooCommerce Blocks checkout
     */
    private function is_blocks_checkout() {
        return has_block( 'woocommerce/checkout' ) || 
               has_block( 'woocommerce/cart' ) ||
               ( function_exists( 'is_wc_blocks_checkout' ) && is_wc_blocks_checkout() ) ||
               ( function_exists( 'is_wc_blocks_cart' ) && is_wc_blocks_cart() );
    }
}

