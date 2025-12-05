<?php
if ( ! defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly

/**
 * Divi тема интеграция
 */
class Flexmior_Divi_Integration {
    
    private $plugin;
    
    public function __construct( $plugin ) {
        $this->plugin = $plugin;
        $this->init_hooks();
    }
    
    private function init_hooks() {
        // Divi специфични hook-ове
        add_action( 'woocommerce_before_checkout_form', array( $this, 'add_checkout_warning' ) );
        add_action( 'et_pb_after_page_builder', array( $this, 'add_checkout_warning_footer' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
    }
    
    /**
     * Зарежда Divi специфични стилове
     */
    public function enqueue_styles() {
        if ( is_checkout() && $this->is_divi_theme() ) {
            wp_enqueue_style( 
                'flexmior-divi-styles', 
                FLEXMIOR_PLUGIN_URL . 'integrations/divi/divi-styles.css', 
                array(), 
                FLEXMIOR_VERSION 
            );
        }
    }
    
    /**
     * Добавя предупреждение в Divi checkout
     */
    public function add_checkout_warning() {
        if ( ! $this->is_divi_theme() || ! $this->plugin->is_enabled() || ! $this->plugin->is_cart_valid() || ! $this->plugin->should_display_in_checkout() || Flexmior_Integration_Manager::has_warning_displayed() ) {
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
            
            // Разрешаваме inline стилове за цветовете на плейсхолдърите и всички тагове от wc_price()
            // Използваме wp_kses_post() като база и добавяме допълнителни разрешения
            $allowed_html = wp_kses_allowed_html( 'post' );
            // Добавяме разрешение за style атрибута в span таговете
            if ( ! isset( $allowed_html['span'] ) ) {
                $allowed_html['span'] = array();
            }
            $allowed_html['span']['style'] = array();
            $allowed_html['span']['class'] = array();
            $allowed_html['bdi'] = array();
            $message_safe = wp_kses( $message, $allowed_html );
            echo '<div class="woocommerce-error flexible-minimum-order-checkout-warning flexmior-divi-warning" style="' . esc_attr( $inline_styles ) . '">';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already escaped with wp_kses()
            echo $message_safe;
            echo '</div>';
            
            Flexmior_Integration_Manager::mark_warning_displayed();
        }
    }
    
    /**
     * Добавя предупреждение в Divi footer
     */
    public function add_checkout_warning_footer() {
        if ( ! is_checkout() || ! $this->is_divi_theme() || ! $this->plugin->is_enabled() || ! $this->plugin->is_cart_valid() || ! $this->plugin->should_display_in_checkout() || Flexmior_Integration_Manager::has_warning_displayed() ) {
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
            
            // Разрешаваме inline стилове за цветовете на плейсхолдърите и всички тагове от wc_price()
            // Използваме wp_kses_post() като база и добавяме допълнителни разрешения
            $allowed_html = wp_kses_allowed_html( 'post' );
            // Добавяме разрешение за style атрибута в span таговете
            if ( ! isset( $allowed_html['span'] ) ) {
                $allowed_html['span'] = array();
            }
            $allowed_html['span']['style'] = array();
            $allowed_html['span']['class'] = array();
            $allowed_html['bdi'] = array();
            $message_safe = wp_kses( $message, $allowed_html );
            echo '<div class="woocommerce-error flexible-minimum-order-checkout-warning flexmior-divi-warning" style="' . esc_attr( $inline_styles ) . '">';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already escaped with wp_kses()
            echo $message_safe;
            echo '</div>';
            
            Flexmior_Integration_Manager::mark_warning_displayed();
        }
    }
    
    /**
     * Проверява дали е Divi тема
     */
    private function is_divi_theme() {
        return function_exists( 'et_divi_fonts_url' ) || 
               ( defined( 'ET_DIVI_VERSION' ) && ET_DIVI_VERSION ) ||
               get_template() === 'Divi';
    }
}
