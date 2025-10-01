<?php
if ( ! defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly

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
        // Gutenberg блокове специфични hook-ове
        add_action( 'wp_footer', array( $this, 'add_checkout_warning_footer' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_blocks_script' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
    }
    
    /**
     * Зарежда Blocks специфични стилове
     */
    public function enqueue_styles() {
        if ( is_checkout() && $this->is_blocks_checkout() ) {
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
     */
    public function add_checkout_warning_footer() {
        if ( ! is_checkout() || ! $this->is_blocks_checkout() || ! $this->plugin->is_enabled() || ! $this->plugin->is_cart_valid() || ! $this->plugin->should_display_in_checkout() || Flexmior_Integration_Manager::has_warning_displayed() ) {
            return;
        }

        $minimum = $this->plugin->get_minimum_amount();
        $cart_total = $this->plugin->get_cart_total();
        
        if ( $minimum > 0 && $cart_total < $minimum ) {
            $remaining = $minimum - $cart_total;
            $message = $this->plugin->process_message_shortcodes( 
                $this->plugin->get_custom_message_text(), 
                $minimum, 
                $cart_total, 
                $remaining 
            );
            
            $styles = $this->plugin->get_custom_styles();
            $inline_styles = $styles ? esc_attr( $styles ) . ' display: block !important; position: fixed !important; top: 20px !important; left: 50% !important; transform: translateX(-50%) !important; z-index: 99999 !important; max-width: 90% !important; box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;' : 'display: block !important; position: fixed !important; top: 20px !important; left: 50% !important; transform: translateX(-50%) !important; z-index: 99999 !important; max-width: 90% !important; box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;';
            
            echo '<div class="woocommerce-error flexible-minimum-order-checkout-warning flexmior-blocks-warning" style="' . esc_attr( $inline_styles ) . '">';
            echo wp_kses_post( $message );
            echo '</div>';
            
            Flexmior_Integration_Manager::mark_warning_displayed();
        }
    }
    
    /**
     * Зарежда JavaScript за Gutenberg блокове
     */
    public function enqueue_blocks_script() {
        if ( ! is_checkout() || ! $this->is_blocks_checkout() || ! $this->plugin->is_enabled() || ! $this->plugin->is_cart_valid() || ! $this->plugin->should_display_in_checkout() || Flexmior_Integration_Manager::has_warning_displayed() ) {
            return;
        }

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
        
        $script = "
        jQuery(document).ready(function($) {
            if (typeof flexmiorBlocksWarningDisplayed === 'undefined') {
                flexmiorBlocksWarningDisplayed = false;
            }
            
            if (!flexmiorBlocksWarningDisplayed && $('.flexible-minimum-order-checkout-warning').length === 0) {
                var warningHtml = '<div class=\"woocommerce-error flexible-minimum-order-checkout-warning flexmior-blocks-warning\" style=\"" . esc_js( $styles ) . " display: block !important; position: relative !important; z-index: 9999 !important; margin: 20px 0 !important;\">" . esc_js( $message ) . "</div>';
                
                // Опитваме да добавим в Gutenberg блокове
                if ($('.wp-block-woocommerce-checkout').length) {
                    $('.wp-block-woocommerce-checkout').prepend(warningHtml);
                } else if ($('.wc-block-checkout').length) {
                    $('.wc-block-checkout').prepend(warningHtml);
                } else if ($('.woocommerce-checkout').length) {
                    $('.woocommerce-checkout').prepend(warningHtml);
                } else {
                    $('body').prepend(warningHtml);
                }
                
                flexmiorBlocksWarningDisplayed = true;
            }
        });
        ";
        
        // Маркираме че съобщението е показано
        Flexmior_Integration_Manager::mark_warning_displayed();
        
        wp_add_inline_script( 'jquery', $script );
    }
    
    /**
     * Проверява дали е Gutenberg блокове checkout
     */
    private function is_blocks_checkout() {
        // Проверяваме дали има Gutenberg блокове
        return has_block( 'woocommerce/checkout' ) || 
               has_block( 'woocommerce/cart' ) ||
               ( function_exists( 'is_wc_blocks_checkout' ) && is_wc_blocks_checkout() ) ||
               ( function_exists( 'is_wc_blocks_cart' ) && is_wc_blocks_cart() );
    }
}
