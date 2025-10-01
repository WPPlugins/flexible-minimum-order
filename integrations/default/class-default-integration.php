<?php
if ( ! defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly

/**
 * Default теми интеграция
 */
class Flexmior_Default_Integration {
    
    private $plugin;
    
    public function __construct( $plugin ) {
        $this->plugin = $plugin;
        $this->init_hooks();
    }
    
    private function init_hooks() {
        // Default теми специфични hook-ове
        add_action( 'woocommerce_before_checkout_form', array( $this, 'add_checkout_warning' ) );
        add_action( 'woocommerce_checkout_before_customer_details', array( $this, 'add_checkout_warning' ) );
        add_action( 'woocommerce_checkout_before_order_review', array( $this, 'add_checkout_warning' ) );
        add_action( 'wp_footer', array( $this, 'add_checkout_warning_footer' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
    }
    
    /**
     * Зарежда Default специфични стилове
     */
    public function enqueue_styles() {
        if ( is_checkout() && $this->is_default_theme() ) {
            wp_enqueue_style( 
                'flexmior-default-styles', 
                FLEXMIOR_PLUGIN_URL . 'integrations/default/default-styles.css', 
                array(), 
                FLEXMIOR_VERSION 
            );
        }
    }
    
    /**
     * Добавя предупреждение в default checkout
     */
    public function add_checkout_warning() {
        if ( ! $this->is_default_theme() || ! $this->plugin->is_enabled() || ! $this->plugin->is_cart_valid() || ! $this->plugin->should_display_in_checkout() || Flexmior_Integration_Manager::has_warning_displayed() ) {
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
            $inline_styles = $styles ? esc_attr( $styles ) . ' display: block !important; position: relative !important; z-index: 9999 !important;' : 'display: block !important; position: relative !important; z-index: 9999 !important;';
            
            echo '<div class="woocommerce-error flexible-minimum-order-checkout-warning flexmior-default-warning" style="' . esc_attr( $inline_styles ) . '">';
            echo wp_kses_post( $message );
            echo '</div>';
            
            Flexmior_Integration_Manager::mark_warning_displayed();
        }
    }
    
    /**
     * Добавя предупреждение в footer за default теми
     */
    public function add_checkout_warning_footer() {
        if ( ! is_checkout() || ! $this->is_default_theme() || ! $this->plugin->is_enabled() || ! $this->plugin->is_cart_valid() || ! $this->plugin->should_display_in_checkout() || Flexmior_Integration_Manager::has_warning_displayed() ) {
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
            
            echo '<div class="woocommerce-error flexible-minimum-order-checkout-warning flexmior-default-warning" style="' . esc_attr( $inline_styles ) . '">';
            echo wp_kses_post( $message );
            echo '</div>';
            
            Flexmior_Integration_Manager::mark_warning_displayed();
        }
    }
    
    /**
     * Проверява дали е default тема
     */
    private function is_default_theme() {
        $current_theme = get_template();
        $default_themes = array( 'twentytwentyfour', 'twentytwentythree', 'twentytwentytwo', 'twentytwentyone', 'twentytwenty', 'twentynineteen', 'twentysixteen', 'twentyfifteen', 'twentyfourteen', 'twentythirteen', 'twentytwelve', 'twentyeleven', 'twentytwentyfour', 'storefront' );
        
        return in_array( $current_theme, $default_themes ) || 
               strpos( $current_theme, 'twenty' ) === 0 ||
               $current_theme === 'storefront';
    }
}
