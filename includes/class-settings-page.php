<?php
if ( ! defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly

// phpcs:disable WordPress.WP.I18n.TextDomainMismatch
// Text domain 'flexible-minimum-order' is correct. Linter expects 'trunk' (directory name) which is incorrect.

/**
 * Клас за страницата с настройки
 */

/**
 * Клас за управление на настройките
 */
class FLEXMIOR_Settings_Page {

    /**
     * Статична променлива за предотвратяване на дублиране
     */
    private static $instance = null;

    /**
     * Конструктор
     */
    public function __construct() {
        // Проверяваме дали вече е инстанциран
        if ( self::$instance !== null ) {
            return;
        }
        
        self::$instance = $this;
        
        add_action( 'admin_menu', array( $this, 'add_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_notices', array( $this, 'admin_notices' ) );
        // Order Progress admin-post action премахнато
        
        // AJAX за сканиране на линковете
        add_action( 'wp_ajax_flexmior_scan_urls', array( $this, 'ajax_scan_urls' ) );
        add_action( 'wp_ajax_flexmior_run_scan_now', array( $this, 'ajax_run_scan_now' ) );
        
        // Scheduled event за автоматично сканиране
        add_action( 'flexmior_auto_scan_urls', array( $this, 'auto_scan_and_transliterate' ) );
        
        // Инициализираме scheduled event при зареждане
        add_action( 'init', array( $this, 'init_auto_scan_schedule' ) );
        
        // AJAX за управление на редиректи
        add_action( 'wp_ajax_flexmior_get_redirects', array( $this, 'ajax_get_redirects' ) );
        add_action( 'wp_ajax_flexmior_save_redirect', array( $this, 'ajax_save_redirect' ) );
        add_action( 'wp_ajax_flexmior_delete_redirect', array( $this, 'ajax_delete_redirect' ) );
        add_action( 'wp_ajax_flexmior_toggle_redirect', array( $this, 'ajax_toggle_redirect' ) );
        
        // AJAX за управление на checkout полета
        add_action( 'wp_ajax_flexmior_get_checkout_fields', array( $this, 'ajax_get_checkout_fields' ) );
        add_action( 'wp_ajax_flexmior_save_checkout_field', array( $this, 'ajax_save_checkout_field' ) );
        add_action( 'wp_ajax_flexmior_delete_checkout_field', array( $this, 'ajax_delete_checkout_field' ) );
        add_action( 'wp_ajax_flexmior_toggle_checkout_field', array( $this, 'ajax_toggle_checkout_field' ) );
        add_action( 'wp_ajax_flexmior_reorder_checkout_fields', array( $this, 'ajax_reorder_checkout_fields' ) );
        add_action( 'wp_ajax_flexmior_toggle_default_field', array( $this, 'ajax_toggle_default_field' ) );
        add_action( 'wp_ajax_flexmior_toggle_default_field_required', array( $this, 'ajax_toggle_default_field_required' ) );
        add_action( 'wp_ajax_flexmior_reorder_default_fields', array( $this, 'ajax_reorder_default_fields' ) );
    }

    /**
     * Добавяне на меню в админ панела
     */
    public function add_menu() {
        
        // Определяме пътя към иконата за dashboard менюто
        $icon_url = '';
        if ( defined( 'FLEXMIOR_PLUGIN_URL' ) ) {
            $assets_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/';
            // Първо проверяваме за Shopboostar.png (основна икона)
            if ( file_exists( $assets_path . 'Shopboostar.png' ) ) {
                $icon_url = FLEXMIOR_PLUGIN_URL . 'assets/Shopboostar.png';
            } elseif ( file_exists( $assets_path . 'shopboostar.png' ) ) {
                $icon_url = FLEXMIOR_PLUGIN_URL . 'assets/shopboostar.png';
            } elseif ( file_exists( $assets_path . 'Icondash.png' ) ) {
                $icon_url = FLEXMIOR_PLUGIN_URL . 'assets/Icondash.png';
            } elseif ( file_exists( $assets_path . 'icondash.png' ) ) {
                $icon_url = FLEXMIOR_PLUGIN_URL . 'assets/icondash.png';
            } elseif ( file_exists( $assets_path . 'Icondash.ico' ) ) {
                $icon_url = FLEXMIOR_PLUGIN_URL . 'assets/Icondash.ico';
            } elseif ( file_exists( $assets_path . 'icondash.ico' ) ) {
                $icon_url = FLEXMIOR_PLUGIN_URL . 'assets/icondash.ico';
            }
        }
        
        add_menu_page(
            esc_html__( 'ShopBoost', 'flexible-minimum-order' ),
            esc_html__( 'ShopBoost', 'flexible-minimum-order' ),
            'manage_options',
            'flexible-minimum-order-settings',
            array( $this, 'general_functions_page_html' ),
            $icon_url ? $icon_url : 'dashicons-cart',
            56
        );

        // Добавяме подменю "General Functions" (първо подменю)
        add_submenu_page(
            'flexible-minimum-order-settings',
            esc_html__( 'General Functions', 'flexible-minimum-order' ),
            esc_html__( 'General Functions', 'flexible-minimum-order' ),
            'manage_options',
            'flexible-minimum-order-settings',
            array( $this, 'general_functions_page_html' )
        );

        // Добавяме подменю "Minimum Order" - само ако е активирано
        if ( $this->is_feature_enabled( 'minimum_order' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'Minimum Order', 'flexible-minimum-order' ),
                esc_html__( 'Minimum Order', 'flexible-minimum-order' ),
                'manage_options',
                'flexmior-minimum-order-settings',
                array( $this, 'main_settings_page_html' )
            );
        }

        // Добавяме подменю "Product Links" - само ако е активирано
        if ( $this->is_feature_enabled( 'product_links' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                'Product Links',
                'Product Links',
                'manage_options',
                'flexmior-product-links',
                array( $this, 'product_links_page_html' )
            );
        }

        // Добавяме подменю "Auto Add Product" - само ако е активирано
        if ( $this->is_feature_enabled( 'auto_add_product' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'Auto Add Product', 'flexible-minimum-order' ),
                esc_html__( 'Auto Add Product', 'flexible-minimum-order' ),
                'manage_options',
                'flexmior-auto-add-product',
                array( $this, 'auto_add_product_page_html' )
            );
        }

        // Добавяме подменю "URL Transliteration" - само ако е активирано
        if ( $this->is_feature_enabled( 'url_transliteration' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'URL Transliteration', 'flexible-minimum-order' ),
                esc_html__( 'URL Transliteration', 'flexible-minimum-order' ),
                'manage_options',
                'flexmior-url-transliteration',
                array( $this, 'url_transliteration_page_html' )
            );
        }

        // Добавяме подменю "Redirect" - само ако е активирано
        if ( $this->is_feature_enabled( 'redirect' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'Redirect', 'flexible-minimum-order' ),
                esc_html__( 'Redirect', 'flexible-minimum-order' ),
                'manage_options',
                'flexmior-redirect',
                array( $this, 'redirect_page_html' )
            );
        }

        // Добавяме подменю "Checkout Field Editor" - само ако е активирано
        if ( $this->is_feature_enabled( 'checkout_field_editor' ) ) {
            add_submenu_page(
                'flexible-minimum-order-settings',
                esc_html__( 'Checkout Field Editor', 'flexible-minimum-order' ),
                esc_html__( 'Checkout Field Editor', 'flexible-minimum-order' ),
                'manage_options',
                'flexmior-checkout-field-editor',
                array( $this, 'checkout_field_editor_page_html' )
            );
        }
        
        // Добавяме подменю "About" (винаги видимо)
        add_submenu_page(
            'flexible-minimum-order-settings',
            esc_html__( 'About', 'flexible-minimum-order' ),
            esc_html__( 'About', 'flexible-minimum-order' ),
            'manage_options',
            'flexible-minimum-order-about',
            array( $this, 'about_page_html' )
        );
        
    }
    
    /**
     * Проверява дали дадена функция е активирана
     */
    private function is_feature_enabled( $feature ) {
        switch ( $feature ) {
            case 'minimum_order':
                return (bool) get_option( 'flexmior_feature_minimum_order_enabled', 1 ); // По подразбиране активирано
            case 'product_links':
                return (bool) get_option( 'flexmior_feature_product_links_enabled', 0 );
            case 'auto_add_product':
                return (bool) get_option( 'flexmior_feature_auto_add_product_enabled', 0 );
            case 'url_transliteration':
                return (bool) get_option( 'flexmior_feature_url_transliteration_enabled', 0 );
            case 'redirect':
                return (bool) get_option( 'flexmior_feature_redirect_enabled', 0 );
            case 'checkout_field_editor':
                return (bool) get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 );
            default:
                return false;
        }
    }

    /**
     * Регистриране на настройките
     */
    public function register_settings() {
        // Order Progress настройки премахнати - използваме само основните настройки
    }


    /**
     * Почистване на стойността за минималната сума
     */
    public function sanitize_minimum_amount( $value ) {
        // Почистваме и валидираме входната стойност
        $value = sanitize_text_field( $value );
        $value = floatval( $value );
        
        // Проверяваме дали стойността е в валиден диапазон
        if ( $value < 0 ) {
            $value = 0;
        } elseif ( $value > 999999 ) {
            $value = 999999; // Максимална стойност
        }
        
        return $value;
    }

    /**
     * Почистване на опцията за активиране
     */
    public function sanitize_enabled_option( $value ) {
        
        // Ако стойността е null или празна (checkbox не е избран), връщаме 0
        if ( $value === null || $value === '' || $value === false ) {
            return 0;
        }
        
        // Почистваме и валидираме входната стойност
        $value = sanitize_text_field( $value );
        
        // Проверяваме дали стойността е валидна
        if ( $value === '1' || $value === 1 || $value === true ) {
            return 1;
        }
        
        return 0;
    }


    /**
     * Почистване на текста на съобщението
     */
    public function sanitize_message_text( $value ) {
        // Позволяваме HTML тагове за форматиране, но почистваме опасните
        $allowed_tags = array(
            'strong' => array(),
            'em' => array(),
            'b' => array(),
            'i' => array(),
            'span' => array( 'class' => array() ),
            'div' => array( 'class' => array() ),
            'p' => array(),
            'br' => array()
        );
        
        return wp_kses( $value, $allowed_tags );
    }



    // Order Progress функция премахната - използваме само основните настройки

    /**
     * Показване на админ съобщения
     */
    public function admin_notices() {
        // Показваме съобщение ако WooCommerce не е активен
        if ( ! class_exists( 'WooCommerce' ) ) {
            echo '<div class="notice notice-error"><p>';
            esc_html_e( 'ShopBoost requires WooCommerce to be active!', 'flexible-minimum-order' );
            echo '</p></div>';
        }
    }

    /**
     * HTML за страницата Order Progress
     */
    // Order Progress HTML функция премахната - използваме само основните настройки

    /**
     * Нулира всички настройки на плъгина
     */
    private function reset_all_settings() {
        // Функции (General Functions)
        update_option( 'flexmior_feature_minimum_order_enabled', 1 ); // По подразбиране активирано
        update_option( 'flexmior_feature_product_links_enabled', 0 );
        update_option( 'flexmior_feature_auto_add_product_enabled', 0 );
        update_option( 'flexmior_feature_url_transliteration_enabled', 0 );
        update_option( 'flexmior_feature_redirect_enabled', 0 );
        update_option( 'flexmior_feature_checkout_field_editor_enabled', 0 );
        update_option( 'flexmior_auto_scan_enabled', 0 );
        update_option( 'flexmior_auto_scan_interval', '1hour' );
        
        // Основни настройки
        update_option( 'flexmior_min_order_enabled', 0 );
        update_option( 'flexmior_min_order_amount', 0 );
        update_option( 'flexmior_display_locations', 'all' );
        update_option( 'flexmior_custom_message_enabled', 0 );
        update_option( 'flexmior_min_order_message_text', '' );
        update_option( 'flexmior_min_order_categories_enabled', 0 );
        update_option( 'flexmior_min_order_categories_settings', array() );
        update_option( 'flexmior_product_links_enabled', 1 );
        update_option( 'flexmior_auto_add_enabled', 0 );
        update_option( 'flexmior_auto_add_hide_product', 0 );
        update_option( 'flexmior_auto_add_remove_below', 0 );
        update_option( 'flexmior_auto_add_products', array() );
        
        // Визуални настройки
        update_option( 'flexmior_text_color', '#333333' );
        update_option( 'flexmior_background_color', '#f8f9fa' );
        update_option( 'flexmior_border_color', '#e5e7eb' );
        update_option( 'flexmior_minimum_amount_color', '' );
        update_option( 'flexmior_current_amount_color', '' );
        update_option( 'flexmior_remaining_amount_color', '' );
        update_option( 'flexmior_font_family', 'inherit' );
        update_option( 'flexmior_font_size', 14 );
        update_option( 'flexmior_font_weight', 'normal' );
    }

    /**
     * HTML за страницата "General Functions"
     */
    public function general_functions_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        // Обработваме запазването на настройките за функциите
        if ( isset( $_POST['flexmior_save_general_functions'] ) ) {
            if ( isset( $_POST['flexmior_general_functions_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_general_functions_nonce'] ) ), 'flexmior_save_general_functions' ) ) {
                $minimum_order_enabled = isset( $_POST['flexmior_feature_minimum_order_enabled'] ) && $_POST['flexmior_feature_minimum_order_enabled'] === '1' ? 1 : 0;
                $product_links_enabled = isset( $_POST['flexmior_feature_product_links_enabled'] ) && $_POST['flexmior_feature_product_links_enabled'] === '1' ? 1 : 0;
                $auto_add_product_enabled = isset( $_POST['flexmior_feature_auto_add_product_enabled'] ) && $_POST['flexmior_feature_auto_add_product_enabled'] === '1' ? 1 : 0;
                $url_transliteration_enabled = isset( $_POST['flexmior_feature_url_transliteration_enabled'] ) && $_POST['flexmior_feature_url_transliteration_enabled'] === '1' ? 1 : 0;
                $redirect_enabled = isset( $_POST['flexmior_feature_redirect_enabled'] ) && $_POST['flexmior_feature_redirect_enabled'] === '1' ? 1 : 0;
                $checkout_field_editor_enabled = isset( $_POST['flexmior_feature_checkout_field_editor_enabled'] ) && $_POST['flexmior_feature_checkout_field_editor_enabled'] === '1' ? 1 : 0;
                
                update_option( 'flexmior_feature_minimum_order_enabled', $minimum_order_enabled );
                update_option( 'flexmior_feature_product_links_enabled', $product_links_enabled );
                update_option( 'flexmior_feature_auto_add_product_enabled', $auto_add_product_enabled );
                update_option( 'flexmior_feature_url_transliteration_enabled', $url_transliteration_enabled );
                update_option( 'flexmior_feature_redirect_enabled', $redirect_enabled );
                update_option( 'flexmior_feature_checkout_field_editor_enabled', $checkout_field_editor_enabled );
                
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully! Please refresh the page to see the updated menu.', 'flexible-minimum-order' ) . '</p></div>';
                
                // Презареждаме страницата за да се обновят менютата
                echo '<script>setTimeout(function(){ window.location.reload(); }, 1000);</script>';
            }
        }
        
        // Вземаме текущите настройки
        $minimum_order_enabled = get_option( 'flexmior_feature_minimum_order_enabled', 1 ); // По подразбиране активирано
        $product_links_enabled = get_option( 'flexmior_feature_product_links_enabled', 0 );
        $auto_add_product_enabled = get_option( 'flexmior_feature_auto_add_product_enabled', 0 );
        $url_transliteration_enabled = get_option( 'flexmior_feature_url_transliteration_enabled', 0 );
        $redirect_enabled = get_option( 'flexmior_feature_redirect_enabled', 0 );
        $checkout_field_editor_enabled = get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 );
        ?>
        <style>
        .fmo-feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin: 20px 0;
            width: 100%;
            max-width: 100%;
            padding: 0 20px;
            box-sizing: border-box;
        }
        @media (min-width: 1200px) {
            .fmo-feature-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }
        @media (min-width: 900px) and (max-width: 1199px) {
            .fmo-feature-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        @media (min-width: 600px) and (max-width: 899px) {
            .fmo-feature-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 599px) {
            .fmo-feature-grid {
                grid-template-columns: 1fr;
            }
        }
        .fmo-feature-card-square {
            background: #fff;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 25px;
            transition: all 0.3s ease;
            position: relative;
            width: 100%;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            min-height: 180px;
        }
        .fmo-feature-card-square:hover {
            border-color: #2271b1;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .fmo-feature-card-square.active {
            border-color: #46b450;
            background: #f0f9f4;
        }
        .fmo-feature-header {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        .fmo-feature-content {
            flex: 1;
            margin-bottom: 15px;
        }
        .fmo-feature-title {
            font-size: 18px;
            font-weight: 600;
            margin: 0 0 10px 0;
            color: #1d2327;
        }
        .fmo-feature-description {
            font-size: 13px;
            color: #646970;
            margin: 0;
            line-height: 1.6;
        }
        .fmo-feature-status {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
            margin-top: auto;
        }
        .fmo-toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
            flex-shrink: 0;
        }
        .fmo-toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .fmo-toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        .fmo-toggle-slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        .fmo-toggle-switch input:checked + .fmo-toggle-slider {
            background-color: #46b450;
        }
        .fmo-toggle-switch input:checked + .fmo-toggle-slider:before {
            transform: translateX(26px);
        }
        .fmo-toggle-switch input:focus + .fmo-toggle-slider {
            box-shadow: 0 0 1px #46b450;
        }
        .fmo-status-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .fmo-status-badge.enabled {
            background: #d4edda;
            color: #155724;
        }
        .fmo-status-badge.disabled {
            background: #f8d7da;
            color: #721c24;
        }
        .fmo-feature-card-square.coming-soon {
            opacity: 0.7;
            border-color: #d1d5db;
            background: #f9fafb;
            cursor: not-allowed;
        }
        .fmo-feature-card-square.coming-soon:hover {
            border-color: #d1d5db;
            box-shadow: none;
        }
        .fmo-status-badge.coming-soon {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffc107;
        }
        .fmo-coming-soon-icon {
            font-size: 24px;
            margin-bottom: 8px;
        }
        .fmo-admin {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 20px !important;
        }
        .fmo-settings-container {
            width: 100% !important;
            max-width: 100% !important;
            padding: 0 20px 0 0 !important;
            box-sizing: border-box;
        }
        .fmo-card {
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box;
            padding: 0 !important;
        }
        .fmo-card .fmo-card-title,
        .fmo-card .fmo-section-subtitle {
            padding: 0 20px;
        }
        .fmo-actions {
            margin-left: 20px;
            margin-right: 20px;
        }
        </style>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'General Functions', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Enable or disable features. Only enabled features will appear in the menu.', 'flexible-minimum-order' ); ?></p>
            </div>
            
            <div class="fmo-settings-container">
                <form method="post" action="" class="fmo-form">
                    <?php wp_nonce_field( 'flexmior_save_general_functions', 'flexmior_general_functions_nonce' ); ?>
                    
                    <div class="fmo-card">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Available Functions', 'flexible-minimum-order' ); ?></h2>
                        <p class="fmo-section-subtitle"><?php esc_html_e( 'Toggle features on or off. Disabled features will be hidden from the menu.', 'flexible-minimum-order' ); ?></p>
                        
                        <div class="fmo-feature-grid">
                            <!-- Minimum Order Function -->
                            <div class="fmo-feature-card-square <?php echo $minimum_order_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Minimum Order', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Set custom minimum order amounts for your WooCommerce store. Increase average order value by preventing orders below a specified threshold.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_minimum_order_enabled" value="1" <?php checked( $minimum_order_enabled, 1 ); ?> />
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                        <span class="fmo-status-badge <?php echo $minimum_order_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $minimum_order_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Product Links Function -->
                            <div class="fmo-feature-card-square <?php echo $product_links_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Product Links', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Generate direct checkout links for products. Share links that automatically add products to cart and redirect to checkout.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_product_links_enabled" value="1" <?php checked( $product_links_enabled, 1 ); ?> />
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                        <span class="fmo-status-badge <?php echo $product_links_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $product_links_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Auto Add Product Function -->
                            <div class="fmo-feature-card-square <?php echo $auto_add_product_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Auto Add Product', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Automatically add products to cart when customers reach a certain amount. Configure discounts and thresholds for multiple products.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_auto_add_product_enabled" value="1" <?php checked( $auto_add_product_enabled, 1 ); ?> />
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                        <span class="fmo-status-badge <?php echo $auto_add_product_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $auto_add_product_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- URL Transliteration Function -->
                            <div class="fmo-feature-card-square <?php echo $url_transliteration_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'URL Transliteration', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Automatically convert Bulgarian Cyrillic characters in URLs to Latin characters. Scan and transliterate all links or selected links only. Customize character mapping.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_url_transliteration_enabled" value="1" <?php checked( $url_transliteration_enabled, 1 ); ?> />
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                        <span class="fmo-status-badge <?php echo $url_transliteration_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $url_transliteration_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Redirect Function -->
                            <div class="fmo-feature-card-square <?php echo $redirect_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Redirect', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Easily redirect pages and products to new URLs. Manage 301, 302, and 410 redirects, handle broken links, and improve SEO by maintaining link equity when moving content.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_redirect_enabled" value="1" <?php checked( $redirect_enabled, 1 ); ?> />
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                        <span class="fmo-status-badge <?php echo $redirect_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $redirect_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Checkout Field Editor Function -->
                            <div class="fmo-feature-card-square <?php echo $checkout_field_editor_enabled ? 'active' : ''; ?>">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Checkout Field Editor', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Customize checkout fields easily. Add, remove, reorder, and modify checkout form fields without coding. Create custom fields for specific business needs.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <label class="fmo-toggle-switch">
                                            <input type="checkbox" name="flexmior_feature_checkout_field_editor_enabled" value="1" <?php checked( $checkout_field_editor_enabled, 1 ); ?> />
                                            <span class="fmo-toggle-slider"></span>
                                        </label>
                                        <span class="fmo-status-badge <?php echo $checkout_field_editor_enabled ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $checkout_field_editor_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Advent Calendar - Coming Soon -->
                            <div class="fmo-feature-card-square coming-soon">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Advent Calendar', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Display a beautiful calendar widget for date selection and scheduling. Perfect for booking systems and appointment-based stores.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <div class="fmo-coming-soon-icon">🚧</div>
                                        <span class="fmo-status-badge coming-soon">
                                            <?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Free Shipping Bar - Coming Soon -->
                            <div class="fmo-feature-card-square coming-soon">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Free Shipping Bar', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Show a progress bar that encourages customers to add more items to qualify for free shipping. Increase average order value with visual incentives.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <div class="fmo-coming-soon-icon">🚧</div>
                                        <span class="fmo-status-badge coming-soon">
                                            <?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Price Tracking - Coming Soon -->
                            <div class="fmo-feature-card-square coming-soon">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Price Tracking', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Track product price changes over time. Show price history graphs and notify customers about price drops. Help customers make informed purchasing decisions.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <div class="fmo-coming-soon-icon">🚧</div>
                                        <span class="fmo-status-badge coming-soon">
                                            <?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Abandoned Cart - Coming Soon -->
                            <div class="fmo-feature-card-square coming-soon">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Abandoned Cart', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Recover abandoned carts with automated email reminders. Track cart abandonment rates and send personalized recovery emails to increase conversions.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <div class="fmo-coming-soon-icon">🚧</div>
                                        <span class="fmo-status-badge coming-soon">
                                            <?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Price Variation - Coming Soon -->
                            <div class="fmo-feature-card-square coming-soon">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Price Variation', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Display price variations for variable products in a clean, organized way. Show all available options with their prices in a single view to help customers choose.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <div class="fmo-coming-soon-icon">🚧</div>
                                        <span class="fmo-status-badge coming-soon">
                                            <?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Order Cloud Sync - Coming Soon -->
                            <div class="fmo-feature-card-square coming-soon">
                                <div class="fmo-feature-header">
                                    <div class="fmo-feature-content">
                                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Order Cloud Sync', 'flexible-minimum-order' ); ?></h3>
                                        <p class="fmo-feature-description"><?php esc_html_e( 'Sync your WooCommerce orders to cloud storage services. Automatically backup and sync order data to ensure data safety and enable multi-store management.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    <div class="fmo-feature-status">
                                        <div class="fmo-coming-soon-icon">🚧</div>
                                        <span class="fmo-status-badge coming-soon">
                                            <?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="fmo-actions" style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                            <button type="submit" name="flexmior_save_general_functions" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Changes', 'flexible-minimum-order' ); ?></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <script>
        jQuery(document).ready(function($) {
            // Обновяване на визуалното състояние на картичките при промяна на toggle
            $('.fmo-toggle-switch input[type="checkbox"]').on('change', function() {
                var $card = $(this).closest('.fmo-feature-card-square');
                var $badge = $card.find('.fmo-status-badge');
                var isChecked = $(this).is(':checked');
                
                if (isChecked) {
                    $card.addClass('active');
                    $badge.removeClass('disabled').addClass('enabled').text('<?php echo esc_js( __( 'Enabled', 'flexible-minimum-order' ) ); ?>');
                } else {
                    $card.removeClass('active');
                    $badge.removeClass('enabled').addClass('disabled').text('<?php echo esc_js( __( 'Disabled', 'flexible-minimum-order' ) ); ?>');
                }
            });
        });
        </script>
        <?php
    }

    /**
     * HTML за главната страница с настройки
     */
    public function main_settings_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        // Обработваме reset на настройките
        if ( isset( $_POST['flexmior_reset_settings'] ) ) {
            if ( isset( $_POST['flexmior_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_settings_nonce'] ) ), 'flexmior_save_settings' ) ) {
                $this->reset_all_settings();
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'All settings have been reset to default values!', 'flexible-minimum-order' ) . '</p></div>';
            }
        }
        
        // Обработваме запазването на настройките
        if ( isset( $_POST['flexmior_save_settings'] ) ) {
            if ( isset( $_POST['flexmior_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_settings_nonce'] ) ), 'flexmior_save_settings' ) ) {
                // Проверяваме дали имаме основни настройки в POST данните
                // Използваме flexmior_display_locations като индикатор за Basic Settings форма
                // защото checkbox-ът може да не се изпраща ако не е избран
                if ( isset( $_POST['flexmior_display_locations'] ) ) {
                    // Това е Basic Settings форма
                    // Checkbox-ът може да не се изпраща ако не е избран, затова проверяваме дали е избран
                    $enabled = isset( $_POST['flexmior_min_order_enabled'] ) && $_POST['flexmior_min_order_enabled'] === '1' ? 1 : 0;
                    $amount = isset( $_POST['flexmior_min_order_amount'] ) && $_POST['flexmior_min_order_amount'] !== '' ? (float) sanitize_text_field( wp_unslash( $_POST['flexmior_min_order_amount'] ) ) : get_option( 'flexmior_min_order_amount', 0 );
                    $display_locations = isset( $_POST['flexmior_display_locations'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_display_locations'] ) ) : 'all';
                    $custom_message_enabled = isset( $_POST['flexmior_custom_message_enabled'] ) && $_POST['flexmior_custom_message_enabled'] === '1' ? 1 : 0;
                    $message = isset( $_POST['flexmior_min_order_message_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['flexmior_min_order_message_text'] ) ) : '';
                    $categories_enabled = isset( $_POST['flexmior_min_order_categories_enabled'] ) && $_POST['flexmior_min_order_categories_enabled'] === '1' ? 1 : 0;
                } else {
                    // Това е Visual Settings форма - запазваме само визуалните настройки
                    $enabled = get_option( 'flexmior_min_order_enabled', 0 );
                    $amount = get_option( 'flexmior_min_order_amount', 0 );
                    $display_locations = get_option( 'flexmior_display_locations', 'all' );
                    $custom_message_enabled = get_option( 'flexmior_custom_message_enabled', 0 );
                    $message = get_option( 'flexmior_min_order_message_text', '' );
                    $categories_enabled = get_option( 'flexmior_min_order_categories_enabled', 0 );
                }
                
                // Visual settings
                $text_color = isset( $_POST['flexmior_text_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_text_color'] ) ) : '#333333';
                $background_color = isset( $_POST['flexmior_background_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_background_color'] ) ) : '#f8f9fa';
                $border_color = isset( $_POST['flexmior_border_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_border_color'] ) ) : '#e5e7eb';
                $minimum_amount_color = '';
                if ( isset( $_POST['flexmior_minimum_amount_color'] ) && ! empty( $_POST['flexmior_minimum_amount_color'] ) ) {
                    $minimum_amount_color = sanitize_hex_color( wp_unslash( $_POST['flexmior_minimum_amount_color'] ) );
                }
                $current_amount_color = '';
                if ( isset( $_POST['flexmior_current_amount_color'] ) && ! empty( $_POST['flexmior_current_amount_color'] ) ) {
                    $current_amount_color = sanitize_hex_color( wp_unslash( $_POST['flexmior_current_amount_color'] ) );
                }
                $remaining_amount_color = '';
                if ( isset( $_POST['flexmior_remaining_amount_color'] ) && ! empty( $_POST['flexmior_remaining_amount_color'] ) ) {
                    $remaining_amount_color = sanitize_hex_color( wp_unslash( $_POST['flexmior_remaining_amount_color'] ) );
                }
                $font_family = isset( $_POST['flexmior_font_family'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_font_family'] ) ) : 'inherit';
                $font_size = isset( $_POST['flexmior_font_size'] ) ? intval( $_POST['flexmior_font_size'] ) : 14;
                $font_weight = isset( $_POST['flexmior_font_weight'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_font_weight'] ) ) : 'normal';
                
                // Обработваме категорийните настройки
                $categories_settings = array();
                $categories_enabled_checkboxes = isset( $_POST['flexmior_categories_enabled'] ) ? array_map( 'intval', wp_unslash( $_POST['flexmior_categories_enabled'] ) ) : array();
                $categories_amounts = isset( $_POST['flexmior_categories'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['flexmior_categories'] ) ) : array();
                
                foreach ( $categories_enabled_checkboxes as $category_id => $enabled ) {
                    $category_id = intval( $category_id );
                    $enabled = intval( $enabled );
                    $amount = isset( $categories_amounts[ $category_id ] ) ? floatval( sanitize_text_field( $categories_amounts[ $category_id ] ) ) : 0;
                    
                    if ( $enabled && $amount > 0 ) {
                        $categories_settings[ $category_id ] = array(
                            'enabled' => 1,
                            'amount' => $amount
                        );
                    }
                }
                
                // Ако категорийните правила не са активирани, изчистваме настройките
                if ( ! $categories_enabled ) {
                    $categories_settings = array();
                }
                
                // Запазваме само ако е Basic Settings форма
                // Използваме flexmior_display_locations като индикатор за Basic Settings форма
                if ( isset( $_POST['flexmior_display_locations'] ) ) {
                    update_option( 'flexmior_min_order_enabled', $enabled );
                    update_option( 'flexmior_min_order_amount', $amount );
                    update_option( 'flexmior_display_locations', $display_locations );
                    update_option( 'flexmior_custom_message_enabled', $custom_message_enabled );
                    update_option( 'flexmior_min_order_message_text', $message );
                    update_option( 'flexmior_min_order_categories_enabled', $categories_enabled );
                    update_option( 'flexmior_min_order_categories_settings', $categories_settings );
                }
                
                // Save visual settings
                update_option( 'flexmior_text_color', $text_color );
                update_option( 'flexmior_background_color', $background_color );
                update_option( 'flexmior_border_color', $border_color );
                update_option( 'flexmior_minimum_amount_color', $minimum_amount_color );
                update_option( 'flexmior_current_amount_color', $current_amount_color );
                update_option( 'flexmior_remaining_amount_color', $remaining_amount_color );
                update_option( 'flexmior_font_family', $font_family );
                update_option( 'flexmior_font_size', $font_size );
                update_option( 'flexmior_font_weight', $font_weight );
                
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'flexible-minimum-order' ) . '</p></div>';
            }
        }
        
        // Вземаме текущите настройки
        $enabled = get_option( 'flexmior_min_order_enabled', 0 );
        $amount = get_option( 'flexmior_min_order_amount', 0 );
        $display_locations = get_option( 'flexmior_display_locations', 'all' );
        $custom_message_enabled = get_option( 'flexmior_custom_message_enabled', 0 );
        $message = get_option( 'flexmior_min_order_message_text', '' );
        $categories_enabled = get_option( 'flexmior_min_order_categories_enabled', 0 );
        
        // Visual settings
        $text_color = get_option( 'flexmior_text_color', '#333333' );
        $background_color = get_option( 'flexmior_background_color', '#f8f9fa' );
        $border_color = get_option( 'flexmior_border_color', '#e5e7eb' );
        $minimum_amount_color = get_option( 'flexmior_minimum_amount_color', '' );
        $current_amount_color = get_option( 'flexmior_current_amount_color', '' );
        $remaining_amount_color = get_option( 'flexmior_remaining_amount_color', '' );
        $font_family = get_option( 'flexmior_font_family', 'inherit' );
        $font_size = get_option( 'flexmior_font_size', 14 );
        $font_weight = get_option( 'flexmior_font_weight', 'normal' );
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'ShopBoost Settings', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Configure minimum order amounts and WooCommerce toolkit features', 'flexible-minimum-order' ); ?></p>
            </div>
            
            <div class="fmo-settings-container">
                <div class="fmo-settings-row">
                    <div class="fmo-settings-column fmo-basic-settings">
            <div class="fmo-card">
                            <h2 class="fmo-card-title"><?php esc_html_e( 'Basic Settings', 'flexible-minimum-order' ); ?></h2>
                            <p class="fmo-section-subtitle"><?php esc_html_e( 'Configure the core functionality of the minimum order feature', 'flexible-minimum-order' ); ?></p>
                
                <form method="post" action="" class="fmo-form">
                    <?php wp_nonce_field( 'flexmior_save_settings', 'flexmior_settings_nonce' ); ?>
                            
                            <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_min_order_enabled"><?php esc_html_e( 'Enable Minimum Order', 'flexible-minimum-order' ); ?></label>
                                </div>
                        <div class="fmo-field-input">
                                    <label class="fmo-checkbox-label">
                                <input type="checkbox" id="flexmior_min_order_enabled" name="flexmior_min_order_enabled" value="1" <?php checked( $enabled, 1 ); ?> />
                                        <span class="fmo-checkbox-text"><?php esc_html_e( 'Enabled', 'flexible-minimum-order' ); ?></span>
                                    </label>
                            <p class="fmo-field-description"><?php esc_html_e( 'Enable or disable the minimum order functionality.', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </div>
                            
                            <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_min_order_amount"><?php esc_html_e( 'Minimum Order Amount', 'flexible-minimum-order' ); ?></label>
                                </div>
                        <div class="fmo-field-input">
                            <input type="number" id="flexmior_min_order_amount" name="flexmior_min_order_amount" value="<?php echo esc_attr( $amount ); ?>" min="0" step="0.01" class="fmo-input" />
                            <p class="fmo-field-description"><?php esc_html_e( 'Set the minimum order amount (e.g., 25.00).', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </div>
                            
                            <div class="fmo-field">
                <div class="fmo-field-label">
                    <label for="flexmior_display_locations"><?php esc_html_e( 'Display Locations', 'flexible-minimum-order' ); ?></label>
                                </div>
                <div class="fmo-field-input">
                    <select id="flexmior_display_locations" name="flexmior_display_locations" class="fmo-select">
                        <option value="all" <?php selected( $display_locations, 'all' ); ?>><?php esc_html_e( 'All locations (Checkout + Cart + Shortcode)', 'flexible-minimum-order' ); ?></option>
                        <option value="checkout_cart" <?php selected( $display_locations, 'checkout_cart' ); ?>><?php esc_html_e( 'Checkout + Cart only', 'flexible-minimum-order' ); ?></option>
                        <option value="shortcode_only" <?php selected( $display_locations, 'shortcode_only' ); ?>><?php esc_html_e( 'Shortcode only', 'flexible-minimum-order' ); ?></option>
                        <option value="checkout_only" <?php selected( $display_locations, 'checkout_only' ); ?>><?php esc_html_e( 'Checkout only', 'flexible-minimum-order' ); ?></option>
                        <option value="cart_only" <?php selected( $display_locations, 'cart_only' ); ?>><?php esc_html_e( 'Cart only', 'flexible-minimum-order' ); ?></option>
                                    </select>
                    <p class="fmo-field-description"><?php esc_html_e( 'Choose where to display the minimum order message.', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </div>
                            
                            <div class="fmo-field">
                <div class="fmo-field-label">
                    <label for="flexmior_custom_message_enabled"><?php esc_html_e( 'Custom Message', 'flexible-minimum-order' ); ?></label>
                                </div>
                <div class="fmo-field-input">
                    <label class="fmo-checkbox-label">
                        <input type="checkbox" id="flexmior_custom_message_enabled" name="flexmior_custom_message_enabled" value="1" <?php checked( $custom_message_enabled, 1 ); ?> class="fmo-checkbox" />
                        <span class="fmo-checkbox-text"><?php esc_html_e( 'Enable custom message', 'flexible-minimum-order' ); ?></span>
                    </label>
                    <p class="fmo-field-description"><?php esc_html_e( 'Enable custom message instead of the default one.', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </div>
                            
                                <div class="fmo-field" id="fmo-custom-message-field" style="<?php echo $custom_message_enabled ? '' : 'display: none;'; ?>">
                                    <div class="fmo-field-label">
                                        <label for="flexmior_min_order_message_text"><?php esc_html_e( 'Message Text', 'flexible-minimum-order' ); ?></label>
                                    </div>
                                    <div class="fmo-field-input">
                                        <textarea id="flexmior_min_order_message_text" name="flexmior_min_order_message_text" rows="3" class="fmo-textarea"><?php echo esc_textarea( $message ); ?></textarea>
                                        <p class="fmo-field-description">
                                            <?php esc_html_e( 'Customize the message shown to customers. Use placeholders:', 'flexible-minimum-order' ); ?><br>
                                            <code>{minimum_amount}</code>, <code>{current_amount}</code>, <code>{remaining_amount}</code>
                                        </p>
                                    </div>
                                </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label><?php esc_html_e( 'Category-based Rules', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <div class="fmo-coming-soon">
                                <div class="fmo-coming-soon-icon">🚧</div>
                                <div class="fmo-coming-soon-text">
                                    <strong><?php esc_html_e( 'Coming Soon!', 'flexible-minimum-order' ); ?></strong><br>
                                    <?php esc_html_e( 'This feature is currently under development.', 'flexible-minimum-order' ); ?>
                                </div>
                            </div>
                            <p class="fmo-field-description"><?php esc_html_e( 'Allow different minimum amounts for different product categories.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>

                        </div>
                    </div>
                    
                    <div class="fmo-settings-column fmo-visual-settings">
                        <div class="fmo-card">
                            <h2 class="fmo-card-title"><?php esc_html_e( 'Visual Settings', 'flexible-minimum-order' ); ?></h2>
                            <p class="fmo-section-subtitle"><?php esc_html_e( 'Customize the appearance of minimum order messages', 'flexible-minimum-order' ); ?></p>
                    
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_text_color"><?php esc_html_e( 'Text Color', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <input type="color" id="flexmior_text_color" name="flexmior_text_color" value="<?php echo esc_attr( $text_color ); ?>" class="fmo-color-input" />
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the text color for minimum order messages.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_background_color"><?php esc_html_e( 'Background Color', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <input type="color" id="flexmior_background_color" name="flexmior_background_color" value="<?php echo esc_attr( $background_color ); ?>" class="fmo-color-input" />
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the background color for minimum order messages.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_border_color"><?php esc_html_e( 'Border Color', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <input type="color" id="flexmior_border_color" name="flexmior_border_color" value="<?php echo esc_attr( $border_color ); ?>" class="fmo-color-input" />
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the border color for minimum order messages.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_minimum_amount_color"><?php esc_html_e( '{minimum_amount} Color', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <input type="color" id="flexmior_minimum_amount_color" name="flexmior_minimum_amount_color" value="<?php echo esc_attr( $minimum_amount_color ); ?>" class="fmo-color-input" />
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the color for the {minimum_amount} placeholder in messages. Leave empty to use default text color.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_current_amount_color"><?php esc_html_e( '{current_amount} Color', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <input type="color" id="flexmior_current_amount_color" name="flexmior_current_amount_color" value="<?php echo esc_attr( $current_amount_color ); ?>" class="fmo-color-input" />
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the color for the {current_amount} placeholder in messages. Leave empty to use default text color.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_remaining_amount_color"><?php esc_html_e( '{remaining_amount} Color', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <input type="color" id="flexmior_remaining_amount_color" name="flexmior_remaining_amount_color" value="<?php echo esc_attr( $remaining_amount_color ); ?>" class="fmo-color-input" />
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the color for the {remaining_amount} placeholder in messages. Leave empty to use default text color.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_font_family"><?php esc_html_e( 'Font Family', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <select id="flexmior_font_family" name="flexmior_font_family" class="fmo-select">
                                <option value="inherit" <?php selected( $font_family, 'inherit' ); ?>><?php esc_html_e( 'Inherit from theme', 'flexible-minimum-order' ); ?></option>
                                <option value="Arial, sans-serif" <?php selected( $font_family, 'Arial, sans-serif' ); ?>>Arial</option>
                                <option value="Helvetica, sans-serif" <?php selected( $font_family, 'Helvetica, sans-serif' ); ?>>Helvetica</option>
                                <option value="Georgia, serif" <?php selected( $font_family, 'Georgia, serif' ); ?>>Georgia</option>
                                <option value="Times New Roman, serif" <?php selected( $font_family, 'Times New Roman, serif' ); ?>>Times New Roman</option>
                                <option value="Verdana, sans-serif" <?php selected( $font_family, 'Verdana, sans-serif' ); ?>>Verdana</option>
                                <option value="Tahoma, sans-serif" <?php selected( $font_family, 'Tahoma, sans-serif' ); ?>>Tahoma</option>
                                <option value="Trebuchet MS, sans-serif" <?php selected( $font_family, 'Trebuchet MS, sans-serif' ); ?>>Trebuchet MS</option>
                                <option value="Courier New, monospace" <?php selected( $font_family, 'Courier New, monospace' ); ?>>Courier New</option>
                            </select>
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the font family for minimum order messages.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_font_size"><?php esc_html_e( 'Font Size', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <input type="number" id="flexmior_font_size" name="flexmior_font_size" value="<?php echo esc_attr( $font_size ); ?>" min="10" max="24" class="fmo-input" />
                            <span class="fmo-unit">px</span>
                            <p class="fmo-field-description"><?php esc_html_e( 'Set the font size for minimum order messages (10-24px).', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-field">
                        <div class="fmo-field-label">
                            <label for="flexmior_font_weight"><?php esc_html_e( 'Font Weight', 'flexible-minimum-order' ); ?></label>
                        </div>
                        <div class="fmo-field-input">
                            <select id="flexmior_font_weight" name="flexmior_font_weight" class="fmo-select">
                                <option value="normal" <?php selected( $font_weight, 'normal' ); ?>><?php esc_html_e( 'Normal', 'flexible-minimum-order' ); ?></option>
                                <option value="bold" <?php selected( $font_weight, 'bold' ); ?>><?php esc_html_e( 'Bold', 'flexible-minimum-order' ); ?></option>
                                <option value="lighter" <?php selected( $font_weight, 'lighter' ); ?>><?php esc_html_e( 'Light', 'flexible-minimum-order' ); ?></option>
                                <option value="bolder" <?php selected( $font_weight, 'bolder' ); ?>><?php esc_html_e( 'Bolder', 'flexible-minimum-order' ); ?></option>
                            </select>
                            <p class="fmo-field-description"><?php esc_html_e( 'Choose the font weight for minimum order messages.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                </div>
                        </div>
                    </div>
                </div>
                            
                            <div class="fmo-actions" style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                                <button type="submit" name="flexmior_save_settings" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save All Settings', 'flexible-minimum-order' ); ?></button>
                                <button type="submit" name="flexmior_reset_settings" class="fmo-btn fmo-btn-danger" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to reset all settings to default values? This action cannot be undone.', 'flexible-minimum-order' ) ); ?>')"><?php esc_html_e( 'Reset to Default', 'flexible-minimum-order' ); ?></button>
                            </div>
                        </form>
                
                <div class="fmo-shortcode-section">
                    <div class="fmo-card">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Shortcode Usage', 'flexible-minimum-order' ); ?></h2>
                        <p><?php esc_html_e( 'Use this shortcode to display the minimum order notice anywhere on your site:', 'flexible-minimum-order' ); ?></p>
                        <code>[flexmior_minimum_order_notice]</code>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * HTML за страницата "За нас"
     */
    public function about_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap fmo-admin-about">
            <div class="fmo-about-hero">
                <h1 class="fmo-about-title"><?php esc_html_e( '100% Free WordPress Plugin', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-about-subtitle">
                    <?php esc_html_e( 'ShopBoost – WooCommerce Toolkit is a completely free plugin that provides essential tools to boost your WooCommerce store performance. No hidden costs, no premium versions, no subscriptions - just a powerful, free toolkit for your business.', 'flexible-minimum-order' ); ?>
                </p>
            </div>

            <div class="fmo-about-features">
                <h2 class="fmo-section-title"><?php esc_html_e( 'Plugin Features', 'flexible-minimum-order' ); ?></h2>
                <p class="fmo-section-subtitle"><?php esc_html_e( 'Everything you need to manage minimum order amounts effectively', 'flexible-minimum-order' ); ?></p>
                
                <div class="fmo-features-grid">
                    <div class="fmo-feature-card">
                        <div class="fmo-feature-icon">🎯</div>
                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Minimum Order Amount', 'flexible-minimum-order' ); ?></h3>
                        <p class="fmo-feature-description"><?php esc_html_e( 'Set a minimum order amount to increase your average order value and reduce small orders.', 'flexible-minimum-order' ); ?></p>
                    </div>
                    
                    <div class="fmo-feature-card">
                        <div class="fmo-feature-icon">📦</div>
                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Category-based Minimum Amount', 'flexible-minimum-order' ); ?></h3>
                        <p class="fmo-feature-description"><?php esc_html_e( 'Set different minimum amounts for different product categories to maximize profits for specific product types.', 'flexible-minimum-order' ); ?></p>
                    </div>
                    
                    <div class="fmo-feature-card">
                        <div class="fmo-feature-icon">🌍</div>
                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Multi-language Support', 'flexible-minimum-order' ); ?></h3>
                        <p class="fmo-feature-description"><?php esc_html_e( 'Fully translated to English with Bulgarian translation included. Easy to translate to other languages.', 'flexible-minimum-order' ); ?></p>
                    </div>
                    
                    <div class="fmo-feature-card">
                        <div class="fmo-feature-icon">🔒</div>
                        <h3 class="fmo-feature-title"><?php esc_html_e( 'Secure & Safe', 'flexible-minimum-order' ); ?></h3>
                        <p class="fmo-feature-description"><?php esc_html_e( 'Built with security in mind. All inputs are validated and outputs are escaped to protect your site.', 'flexible-minimum-order' ); ?></p>
                    </div>
                    
                    <div class="fmo-feature-card">
                        <div class="fmo-feature-icon">⚡</div>
                        <h3 class="fmo-feature-title"><?php esc_html_e( 'High Performance', 'flexible-minimum-order' ); ?></h3>
                        <p class="fmo-feature-description"><?php esc_html_e( 'Optimized for speed and performance. Compatible with WooCommerce HPOS and all caching plugins.', 'flexible-minimum-order' ); ?></p>
                    </div>
                    
                    <div class="fmo-feature-card">
                        <div class="fmo-feature-icon">🎨</div>
                        <h3 class="fmo-feature-title"><?php esc_html_e( 'User Friendly', 'flexible-minimum-order' ); ?></h3>
                        <p class="fmo-feature-description"><?php esc_html_e( 'Simple and intuitive admin interface. Enable/disable functionality with one click.', 'flexible-minimum-order' ); ?></p>
                    </div>
                </div>
            </div>

            <div class="fmo-about-developer">
                <h2 class="fmo-section-title"><?php esc_html_e( 'About the Developer', 'flexible-minimum-order' ); ?></h2>
                <p class="fmo-section-subtitle"><?php esc_html_e( 'wpsupporting', 'flexible-minimum-order' ); ?></p>
                <p class="fmo-developer-description">
                    <?php esc_html_e( 'I create high-quality, free WordPress plugins to help businesses grow. This plugin was created to solve a real problem that many WooCommerce store owners face.', 'flexible-minimum-order' ); ?>
                </p>
                <div class="fmo-developer-actions">
                    <a href="https://wpsupporting.com" target="_blank" class="fmo-btn fmo-btn-primary">
                        <?php esc_html_e( 'Visit Website', 'flexible-minimum-order' ); ?>
                    </a>
                    <a href="https://wpsupporting.com/contact-us/" target="_blank" class="fmo-btn fmo-btn-secondary">
                        <?php esc_html_e( 'Contact Me', 'flexible-minimum-order' ); ?>
                    </a>
                </div>
            </div>

        </div>

        <?php
    }

    /**
     * HTML за страницата "Product Links"
     */
    public function product_links_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Проверяваме дали WooCommerce е активен
        if ( ! class_exists( 'WooCommerce' ) ) {
            echo '<div class="notice notice-error"><p>';
            esc_html_e( 'WooCommerce must be active to use this feature!', 'flexible-minimum-order' );
            echo '</p></div>';
            return;
        }

        // Обработваме запазването на настройките
        if ( isset( $_POST['flexmior_save_product_links'] ) ) {
            if ( isset( $_POST['flexmior_product_links_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_product_links_nonce'] ) ), 'flexmior_save_product_links' ) ) {
                $product_links_enabled = isset( $_POST['flexmior_product_links_enabled'] ) && $_POST['flexmior_product_links_enabled'] === '1' ? 1 : 0;
                update_option( 'flexmior_product_links_enabled', $product_links_enabled );
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'flexible-minimum-order' ) . '</p></div>';
            }
        }

        // Вземаме текущата настройка
        $product_links_enabled = get_option( 'flexmior_product_links_enabled', 1 );

        // Вземаме всички продукти
        $products = wc_get_products( array(
            'limit'  => -1,
            'status' => 'publish',
        ) );

        // Генерираме линк ако е избран продукт
        $generated_link = '';
        $selected_product_id = 0;
        $selected_variation_id = 0;
        $selected_product = null;
        $variations = array();
        
        // GET parameters are used for displaying data only, not for form processing
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only GET parameters, no form submission
        if ( isset( $_GET['product_id'] ) && ! empty( $_GET['product_id'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only GET parameters, no form submission
            $selected_product_id = intval( wp_unslash( $_GET['product_id'] ) );
            $selected_product = wc_get_product( $selected_product_id );
            
            if ( $selected_product ) {
                // Проверяваме дали е variable продукт
                if ( $selected_product->is_type( 'variable' ) ) {
                    // Вземаме всички вариации
                    $variation_ids = $selected_product->get_children();
                    foreach ( $variation_ids as $variation_id ) {
                        $variation = wc_get_product( $variation_id );
                        if ( $variation && $variation->is_purchasable() ) {
                            $variations[ $variation_id ] = $variation;
                        }
                    }
                    
                    // Ако е избрана вариация, генерираме линк
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only GET parameters, no form submission
                    if ( isset( $_GET['variation_id'] ) && ! empty( $_GET['variation_id'] ) ) {
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only GET parameters, no form submission
                        $selected_variation_id = intval( wp_unslash( $_GET['variation_id'] ) );
                        if ( function_exists( 'flexmior' ) ) {
                            $generated_link = flexmior()->generate_direct_checkout_link( $selected_product_id, $selected_variation_id );
                        }
                    }
                } else {
                    // Обикновен продукт
                    if ( function_exists( 'flexmior' ) ) {
                        $generated_link = flexmior()->generate_direct_checkout_link( $selected_product_id );
                    }
                }
            }
        }
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title">Product Links</h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Generate direct checkout links for your products', 'flexible-minimum-order' ); ?></p>
            </div>

            <div class="fmo-settings-container">
                <div class="fmo-card">
                    <h2 class="fmo-card-title"><?php esc_html_e( 'Settings', 'flexible-minimum-order' ); ?></h2>
                    <p class="fmo-section-subtitle"><?php esc_html_e( 'Enable or disable direct checkout links feature', 'flexible-minimum-order' ); ?></p>

                    <form method="post" action="" class="fmo-form">
                        <?php wp_nonce_field( 'flexmior_save_product_links', 'flexmior_product_links_nonce' ); ?>
                        
                        <div class="fmo-field">
                            <div class="fmo-field-label">
                                <label for="flexmior_product_links_enabled"><?php esc_html_e( 'Direct Checkout Links', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <label class="fmo-checkbox-label">
                                    <input type="checkbox" id="flexmior_product_links_enabled" name="flexmior_product_links_enabled" value="1" <?php checked( $product_links_enabled, 1 ); ?> />
                                    <span class="fmo-checkbox-text"><?php esc_html_e( 'Enable direct checkout links', 'flexible-minimum-order' ); ?></span>
                                </label>
                                <p class="fmo-field-description"><?php esc_html_e( 'Enable the ability to generate direct checkout links for products.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>

                        <div class="fmo-actions">
                            <button type="submit" name="flexmior_save_product_links" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
                        </div>
                    </form>
                </div>

                <div class="fmo-card">
                    <h2 class="fmo-card-title"><?php esc_html_e( 'Generate Direct Checkout Link', 'flexible-minimum-order' ); ?></h2>
                    <p class="fmo-section-subtitle"><?php esc_html_e( 'Select a product to generate a link that adds it to cart and redirects directly to checkout', 'flexible-minimum-order' ); ?></p>

                    <?php if ( ! $product_links_enabled ) : ?>
                        <div class="notice notice-warning inline" style="margin: 15px 0;">
                            <p><?php esc_html_e( 'Direct checkout links feature is disabled. Please enable it above to generate links.', 'flexible-minimum-order' ); ?></p>
                        </div>
                    <?php endif; ?>

                    <form method="get" action="" class="fmo-form" <?php echo $product_links_enabled ? '' : 'style="opacity: 0.5; pointer-events: none;"'; ?>>
                        <input type="hidden" name="page" value="flexmior-product-links" />
                        
                        <div class="fmo-field">
                            <div class="fmo-field-label">
                                <label for="product_id"><?php esc_html_e( 'Select Product', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <select id="product_id" name="product_id" class="fmo-select">
                                    <option value=""><?php esc_html_e( '-- Select a product --', 'flexible-minimum-order' ); ?></option>
                                    <?php foreach ( $products as $product ) : ?>
                                        <?php
                                        $product_price = $product->get_price();
                                        $formatted_price = $product_price > 0 ? wc_price( $product_price, array( 'decimals' => 2 ) ) : esc_html__( 'Free', 'flexible-minimum-order' );
                                        // Премахваме HTML таговете от цената за dropdown
                                        $clean_price = strip_tags( $formatted_price );
                                        ?>
                                        <option value="<?php echo esc_attr( $product->get_id() ); ?>" <?php selected( $selected_product_id, $product->get_id() ); ?>>
                                            <?php echo esc_html( $product->get_name() ); ?> - <?php echo esc_html( $clean_price ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="fmo-field-description"><?php esc_html_e( 'Choose a product to generate a direct checkout link.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>

                        <?php if ( $selected_product && $selected_product->is_type( 'variable' ) && ! empty( $variations ) ) : ?>
                            <div class="fmo-field" id="fmo-variation-field">
                                <div class="fmo-field-label">
                                    <label for="variation_id"><?php esc_html_e( 'Select Variation', 'flexible-minimum-order' ); ?></label>
                                </div>
                                <div class="fmo-field-input">
                                    <select id="variation_id" name="variation_id" class="fmo-select">
                                        <option value=""><?php esc_html_e( '-- Select a variation --', 'flexible-minimum-order' ); ?></option>
                                        <?php foreach ( $variations as $variation_id => $variation ) : ?>
                                            <?php
                                            $variation_name = $variation->get_name();
                                            $variation_price = $variation->get_price();
                                            $variation_attributes = wc_get_formatted_variation( $variation, true );
                                            $formatted_variation_price = $variation_price > 0 ? wc_price( $variation_price, array( 'decimals' => 2 ) ) : esc_html__( 'Free', 'flexible-minimum-order' );
                                            $clean_variation_price = strip_tags( $formatted_variation_price );
                                            ?>
                                            <option value="<?php echo esc_attr( $variation_id ); ?>" <?php selected( $selected_variation_id, $variation_id ); ?>>
                                                <?php echo esc_html( $variation_name ); ?> - <?php echo esc_html( $clean_variation_price ); ?>
                                                <?php if ( $variation_attributes ) : ?>
                                                    (<?php echo esc_html( $variation_attributes ); ?>)
                                                <?php endif; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="fmo-field-description"><?php esc_html_e( 'Choose a variation for variable products.', 'flexible-minimum-order' ); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="fmo-actions">
                            <button type="submit" class="fmo-btn fmo-btn-primary" id="fmo-generate-btn"><?php esc_html_e( 'Generate Link', 'flexible-minimum-order' ); ?></button>
                        </div>
                    </form>

                    <?php if ( ! empty( $generated_link ) ) : ?>
                        <div class="fmo-field">
                            <div class="fmo-field-label">
                                <label for="generated_link"><?php esc_html_e( 'Generated Link', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <div class="fmo-link-input-group">
                                    <input type="text" id="generated_link" value="<?php echo esc_url( $generated_link ); ?>" readonly class="fmo-input fmo-link-input" />
                                    <button type="button" class="fmo-btn fmo-btn-secondary fmo-copy-btn" onclick="flexmiorCopyToClipboard()"><?php esc_html_e( 'Copy', 'flexible-minimum-order' ); ?></button>
                                </div>
                                <p class="fmo-field-description"><?php esc_html_e( 'This link will add the product to cart and redirect to checkout page.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="fmo-card">
                    <h2 class="fmo-card-title"><?php esc_html_e( 'How It Works', 'flexible-minimum-order' ); ?></h2>
                    <p class="fmo-section-subtitle"><?php esc_html_e( 'Learn how to use direct checkout links effectively', 'flexible-minimum-order' ); ?></p>
                    <ul class="fmo-instructions-list">
                        <li><?php esc_html_e( 'Select a product from the dropdown above', 'flexible-minimum-order' ); ?></li>
                        <li><?php esc_html_e( 'Click "Generate Link" to create a direct checkout link', 'flexible-minimum-order' ); ?></li>
                        <li><?php esc_html_e( 'Copy the generated link and use it anywhere (emails, social media, etc.)', 'flexible-minimum-order' ); ?></li>
                        <li><?php esc_html_e( 'When customers click the link, the product will be added to cart and they will be redirected to checkout', 'flexible-minimum-order' ); ?></li>
                        <li><?php esc_html_e( 'If the cart already has items, they will be preserved', 'flexible-minimum-order' ); ?></li>
                    </ul>
                </div>
            </div>
        </div>

        <script>
        jQuery(document).ready(function($) {
            // Проверяваме дали има variable продукт избран
            var selectedProductId = $('#product_id').val();
            var variationField = $('#fmo-variation-field');
            var generateBtn = $('#fmo-generate-btn');
            
            // Функция за проверка дали продуктът е variable
            function checkIfVariableProduct() {
                var productId = $('#product_id').val();
                if (!productId) {
                    variationField.hide();
                    return;
                }
                
                // Проверяваме дали вече има вариации за този продукт
                var hasVariations = variationField.length > 0 && variationField.find('select option').length > 1;
                
                if (hasVariations) {
                    variationField.show();
                    // Изискваме избор на вариация
                    generateBtn.prop('disabled', !$('#variation_id').val());
                } else {
                    variationField.hide();
                    generateBtn.prop('disabled', false);
                }
            }
            
            // При промяна на продукта, презареждаме страницата за да заредим вариациите
            $('#product_id').on('change', function() {
                var productId = $(this).val();
                if (productId) {
                    // Презареждаме страницата с избрания продукт
                    var url = new URL(window.location.href);
                    url.searchParams.set('product_id', productId);
                    url.searchParams.delete('variation_id');
                    window.location.href = url.toString();
                } else {
                    // Премахваме параметрите
                    var url = new URL(window.location.href);
                    url.searchParams.delete('product_id');
                    url.searchParams.delete('variation_id');
                    window.location.href = url.toString();
                }
            });
            
            // При промяна на вариацията, активираме бутона
            $('#variation_id').on('change', function() {
                if ($(this).val()) {
                    generateBtn.prop('disabled', false);
                } else {
                    generateBtn.prop('disabled', true);
                }
            });
            
            // Инициализация
            checkIfVariableProduct();
            
            // Copy to clipboard функция
            window.flexmiorCopyToClipboard = function() {
                var copyText = document.getElementById('generated_link');
                if ( ! copyText ) {
                    return;
                }
                copyText.select();
                copyText.setSelectionRange(0, 99999);
                try {
                    document.execCommand('copy');
                    var btn = document.querySelector('.fmo-copy-btn');
                    if ( btn ) {
                        var originalText = btn.textContent;
                        btn.textContent = '<?php echo esc_js( __( 'Copied!', 'flexible-minimum-order' ) ); ?>';
                        setTimeout(function() {
                            btn.textContent = originalText;
                        }, 2000);
                    }
                } catch (err) {
                    alert('<?php echo esc_js( __( 'Failed to copy link. Please copy manually.', 'flexible-minimum-order' ) ); ?>');
                }
            };
        });
        </script>
        <?php
    }

    /**
     * HTML за страницата Auto Add Product
     */
    public function auto_add_product_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Проверяваме дали WooCommerce е активен
        if ( ! class_exists( 'WooCommerce' ) ) {
            echo '<div class="notice notice-error"><p>';
            esc_html_e( 'WooCommerce must be active to use this feature!', 'flexible-minimum-order' );
            echo '</p></div>';
            return;
        }

        // Обработваме запазването на настройките
        if ( isset( $_POST['flexmior_save_auto_add'] ) ) {
            if ( isset( $_POST['flexmior_auto_add_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_auto_add_nonce'] ) ), 'flexmior_save_auto_add' ) ) {
                $auto_add_enabled = isset( $_POST['flexmior_auto_add_enabled'] ) && $_POST['flexmior_auto_add_enabled'] === '1' ? 1 : 0;
                $auto_add_remove_below = isset( $_POST['flexmior_auto_add_remove_below'] ) && $_POST['flexmior_auto_add_remove_below'] === '1' ? 1 : 0;
                $auto_add_hide_product = isset( $_POST['flexmior_auto_add_hide_product'] ) && $_POST['flexmior_auto_add_hide_product'] === '1' ? 1 : 0;

                // Обработваме множество продукти
                $auto_add_products = array();
                if ( isset( $_POST['flexmior_auto_add_products'] ) && is_array( $_POST['flexmior_auto_add_products'] ) ) {
                    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- We sanitize each element in the loop
                    $unslashed_products = wp_unslash( $_POST['flexmior_auto_add_products'] );
                    foreach ( $unslashed_products as $product_data ) {
                        $product_id = isset( $product_data['product_id'] ) ? intval( $product_data['product_id'] ) : 0;
                        if ( $product_id <= 0 ) {
                            continue;
                        }

                        $threshold = isset( $product_data['threshold'] ) && $product_data['threshold'] !== '' ? (float) sanitize_text_field( $product_data['threshold'] ) : 0;
                        $discount_type = isset( $product_data['discount_type'] ) ? sanitize_text_field( $product_data['discount_type'] ) : 'percent';
                        $discount_value = isset( $product_data['discount_value'] ) && $product_data['discount_value'] !== '' ? (float) sanitize_text_field( $product_data['discount_value'] ) : 0;

                        // Валидираме discount_type
                        if ( ! in_array( $discount_type, array( 'percent', 'fixed', 'price' ), true ) ) {
                            $discount_type = 'percent';
                        }

                        $auto_add_products[] = array(
                            'product_id'    => $product_id,
                            'threshold'     => $threshold,
                            'discount_type' => $discount_type,
                            'discount_value' => $discount_value,
                        );
                    }
                }

                update_option( 'flexmior_auto_add_enabled', $auto_add_enabled );
                update_option( 'flexmior_auto_add_remove_below', $auto_add_remove_below );
                update_option( 'flexmior_auto_add_hide_product', $auto_add_hide_product );
                update_option( 'flexmior_auto_add_products', $auto_add_products );

                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'flexible-minimum-order' ) . '</p></div>';
            }
        }

        // Вземаме текущите настройки
        $auto_add_enabled = get_option( 'flexmior_auto_add_enabled', 0 );
        $auto_add_remove_below = get_option( 'flexmior_auto_add_remove_below', 0 );
        $auto_add_hide_product = get_option( 'flexmior_auto_add_hide_product', 0 );
        $auto_add_products = get_option( 'flexmior_auto_add_products', array() );
        
        // Миграция от стари настройки (за обратна съвместимост)
        if ( empty( $auto_add_products ) ) {
            $old_product_id = get_option( 'flexmior_auto_add_product_id', 0 );
            $old_threshold = get_option( 'flexmior_auto_add_threshold', 0 );
            $old_discount_type = get_option( 'flexmior_auto_add_discount_type', 'percent' );
            $old_discount_value = get_option( 'flexmior_auto_add_discount_value', 0 );
            
            if ( $old_product_id > 0 && $old_threshold > 0 ) {
                $auto_add_products = array(
                    array(
                        'product_id'    => $old_product_id,
                        'threshold'     => $old_threshold,
                        'discount_type' => $old_discount_type,
                        'discount_value' => $old_discount_value,
                    ),
                );
                update_option( 'flexmior_auto_add_products', $auto_add_products );
            }
        }

        // Вземаме всички продукти
        $products = wc_get_products( array(
            'limit'  => -1,
            'status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
        ) );
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'Auto Add Product to Cart', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Automatically add a product to cart when customers reach a certain amount', 'flexible-minimum-order' ); ?></p>
            </div>

            <div class="fmo-settings-container">
                <div class="fmo-card">
                    <h2 class="fmo-card-title"><?php esc_html_e( 'Settings', 'flexible-minimum-order' ); ?></h2>
                    <p class="fmo-section-subtitle"><?php esc_html_e( 'Configure automatic product addition to cart', 'flexible-minimum-order' ); ?></p>

                    <form method="post" action="" class="fmo-form">
                        <?php wp_nonce_field( 'flexmior_save_auto_add', 'flexmior_auto_add_nonce' ); ?>

                        <div class="fmo-field">
                            <div class="fmo-field-label">
                                <label for="flexmior_auto_add_enabled"><?php esc_html_e( 'Enable Auto Add Product', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <label class="fmo-checkbox-label">
                                    <input type="checkbox" id="flexmior_auto_add_enabled" name="flexmior_auto_add_enabled" value="1" <?php checked( $auto_add_enabled, 1 ); ?> class="fmo-checkbox" />
                                    <span class="fmo-checkbox-text"><?php esc_html_e( 'Enable automatic product addition', 'flexible-minimum-order' ); ?></span>
                                </label>
                                <p class="fmo-field-description"><?php esc_html_e( 'Automatically add a product to cart when a certain amount is reached.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>

                        <div class="fmo-field" id="fmo-auto-add-hide-field" style="<?php echo $auto_add_enabled ? '' : 'display: none;'; ?>">
                            <div class="fmo-field-label">
                                <label for="flexmior_auto_add_hide_product"><?php esc_html_e( 'Hide Products from Shop', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <label class="fmo-checkbox-label">
                                    <input type="checkbox" id="flexmior_auto_add_hide_product" name="flexmior_auto_add_hide_product" value="1" <?php checked( $auto_add_hide_product, 1 ); ?> />
                                    <span class="fmo-checkbox-text"><?php esc_html_e( 'Hide products from shop pages', 'flexible-minimum-order' ); ?></span>
                                </label>
                                <p class="fmo-field-description"><?php esc_html_e( 'Hide selected products from shop, category, and search pages. They will only be visible in cart when automatically added.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>

                        <div class="fmo-field" id="fmo-auto-add-remove-field" style="<?php echo $auto_add_enabled ? '' : 'display: none;'; ?>">
                            <div class="fmo-field-label">
                                <label for="flexmior_auto_add_remove_below"><?php esc_html_e( 'Remove Products When Below Threshold', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <label class="fmo-checkbox-label">
                                    <input type="checkbox" id="flexmior_auto_add_remove_below" name="flexmior_auto_add_remove_below" value="1" <?php checked( $auto_add_remove_below, 1 ); ?> />
                                    <span class="fmo-checkbox-text"><?php esc_html_e( 'Remove products from cart if amount falls below threshold', 'flexible-minimum-order' ); ?></span>
                                </label>
                                <p class="fmo-field-description"><?php esc_html_e( 'If enabled, products will be automatically removed from cart when the cart total falls below their threshold amount.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>

                        <div class="fmo-field" id="fmo-auto-add-products-field" style="<?php echo $auto_add_enabled ? '' : 'display: none;'; ?>">
                            <div class="fmo-field-label">
                                <label><?php esc_html_e( 'Products Configuration', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <table id="fmo-auto-add-products-table" class="wp-list-table widefat fixed striped">
                                    <thead>
                                        <tr>
                                            <th class="fmo-col-product"><?php esc_html_e( 'Product', 'flexible-minimum-order' ); ?></th>
                                            <th class="fmo-col-threshold"><?php esc_html_e( 'Add at Amount', 'flexible-minimum-order' ); ?></th>
                                            <th class="fmo-col-discount-type"><?php esc_html_e( 'Discount Type', 'flexible-minimum-order' ); ?></th>
                                            <th class="fmo-col-discount-value"><?php esc_html_e( 'Discount Value', 'flexible-minimum-order' ); ?></th>
                                            <th class="fmo-col-actions"><?php esc_html_e( 'Actions', 'flexible-minimum-order' ); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody id="fmo-auto-add-products-tbody">
                                        <?php if ( ! empty( $auto_add_products ) ) : ?>
                                            <?php foreach ( $auto_add_products as $index => $product_data ) : ?>
                                                <tr class="fmo-product-row" data-index="<?php echo esc_attr( $index ); ?>">
                                                    <td>
                                                        <select name="flexmior_auto_add_products[<?php echo esc_attr( $index ); ?>][product_id]" class="fmo-select fmo-product-select" required>
                                                            <option value="0"><?php esc_html_e( '-- Select Product --', 'flexible-minimum-order' ); ?></option>
                                                            <?php
                                                            foreach ( $products as $product ) {
                                                                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() already returns escaped HTML
                                                                $selected = selected( $product_data['product_id'], $product->get_id(), false );
                                                                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $selected already escaped by selected() function
                                                                echo '<option value="' . esc_attr( $product->get_id() ) . '" ' . $selected . '>' . esc_html( $product->get_name() ) . ' (ID: ' . esc_html( $product->get_id() ) . ')</option>';
                                                            }
                                                            ?>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <input type="number" name="flexmior_auto_add_products[<?php echo esc_attr( $index ); ?>][threshold]" value="<?php echo esc_attr( $product_data['threshold'] ); ?>" min="0" step="0.01" class="fmo-input fmo-threshold-input" placeholder="50.00" required />
                                                    </td>
                                                    <td>
                                                        <select name="flexmior_auto_add_products[<?php echo esc_attr( $index ); ?>][discount_type]" class="fmo-select fmo-discount-type-select">
                                                            <option value="percent" <?php selected( $product_data['discount_type'], 'percent' ); ?>><?php esc_html_e( 'Percentage (%)', 'flexible-minimum-order' ); ?></option>
                                                            <option value="fixed" <?php selected( $product_data['discount_type'], 'fixed' ); ?>><?php esc_html_e( 'Fixed Amount', 'flexible-minimum-order' ); ?></option>
                                                            <option value="price" <?php selected( $product_data['discount_type'], 'price' ); ?>><?php esc_html_e( 'Set Price', 'flexible-minimum-order' ); ?></option>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <input type="number" name="flexmior_auto_add_products[<?php echo esc_attr( $index ); ?>][discount_value]" value="<?php echo esc_attr( $product_data['discount_value'] ); ?>" min="0" step="0.01" class="fmo-input fmo-discount-value-input" placeholder="0.00" />
                                                    </td>
                                                    <td>
                                                        <button type="button" class="button fmo-remove-product-row"><?php esc_html_e( 'Remove', 'flexible-minimum-order' ); ?></button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else : ?>
                                            <tr class="fmo-product-row" data-index="0">
                                                <td>
                                                    <select name="flexmior_auto_add_products[0][product_id]" class="fmo-select fmo-product-select" required>
                                                        <option value="0"><?php esc_html_e( '-- Select Product --', 'flexible-minimum-order' ); ?></option>
                                                        <?php
                                                        foreach ( $products as $product ) {
                                                            echo '<option value="' . esc_attr( $product->get_id() ) . '">' . esc_html( $product->get_name() ) . ' (ID: ' . esc_html( $product->get_id() ) . ')</option>';
                                                        }
                                                        ?>
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="number" name="flexmior_auto_add_products[0][threshold]" value="" min="0" step="0.01" class="fmo-input fmo-threshold-input" placeholder="50.00" required />
                                                </td>
                                                <td>
                                                    <select name="flexmior_auto_add_products[0][discount_type]" class="fmo-select fmo-discount-type-select">
                                                        <option value="percent"><?php esc_html_e( 'Percentage (%)', 'flexible-minimum-order' ); ?></option>
                                                        <option value="fixed"><?php esc_html_e( 'Fixed Amount', 'flexible-minimum-order' ); ?></option>
                                                        <option value="price"><?php esc_html_e( 'Set Price', 'flexible-minimum-order' ); ?></option>
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="number" name="flexmior_auto_add_products[0][discount_value]" value="" min="0" step="0.01" class="fmo-input fmo-discount-value-input" placeholder="0.00" />
                                                </td>
                                                <td>
                                                    <button type="button" class="button fmo-remove-product-row"><?php esc_html_e( 'Remove', 'flexible-minimum-order' ); ?></button>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                                <button type="button" id="fmo-add-product-row" class="button button-secondary" style="margin-top: 10px;"><?php esc_html_e( '+ Add Product', 'flexible-minimum-order' ); ?></button>
                                <p class="fmo-field-description" style="margin-top: 10px;">
                                    <?php esc_html_e( 'Configure multiple products to be automatically added at different cart amounts. Each product can have its own threshold and discount settings.', 'flexible-minimum-order' ); ?><br>
                                    <strong><?php esc_html_e( 'Discount Types:', 'flexible-minimum-order' ); ?></strong><br>
                                    • <?php esc_html_e( 'Percentage: Apply a percentage discount (e.g., 10 for 10%)', 'flexible-minimum-order' ); ?><br>
                                    • <?php esc_html_e( 'Fixed Amount: Apply a fixed discount amount (e.g., 5.00)', 'flexible-minimum-order' ); ?><br>
                                    • <?php esc_html_e( 'Set Price: Set a specific price for the product (e.g., 20.00)', 'flexible-minimum-order' ); ?>
                                </p>
                            </div>
                        </div>

                        <div class="fmo-actions">
                            <button type="submit" name="flexmior_save_auto_add" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
                        </div>
                    </form>
                </div>

                <div class="fmo-card">
                    <h2 class="fmo-card-title"><?php esc_html_e( 'How It Works', 'flexible-minimum-order' ); ?></h2>
                    <div class="fmo-instructions-list">
                        <ol>
                            <li><?php esc_html_e( 'Enable the feature by checking the "Enable Auto Add Product" checkbox.', 'flexible-minimum-order' ); ?></li>
                            <li><?php esc_html_e( 'Add products to the table using the "+ Add Product" button.', 'flexible-minimum-order' ); ?></li>
                            <li><?php esc_html_e( 'For each product, set the cart amount threshold when it should be added (e.g., 50.00).', 'flexible-minimum-order' ); ?></li>
                            <li><?php esc_html_e( 'Configure discount type and value for each product (Percentage, Fixed Amount, or Set Price).', 'flexible-minimum-order' ); ?></li>
                            <li><?php esc_html_e( 'Optionally, hide products from shop pages so they only appear in cart when automatically added.', 'flexible-minimum-order' ); ?></li>
                            <li><?php esc_html_e( 'When a customer\'s cart total reaches or exceeds a product\'s threshold, that product will be automatically added with the configured discount.', 'flexible-minimum-order' ); ?></li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * HTML за страницата "URL Transliteration"
     */
    public function url_transliteration_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Обработваме ръчната транслитерация
        if ( isset( $_POST['flexmior_apply_transliteration'] ) ) {
            if ( isset( $_POST['flexmior_transliteration_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_transliteration_nonce'] ) ), 'flexmior_apply_transliteration' ) ) {
                $selected_urls_to_transliterate = isset( $_POST['flexmior_urls_to_transliterate'] ) ? array_map( 'esc_url_raw', wp_unslash( $_POST['flexmior_urls_to_transliterate'] ) ) : array();
                
                if ( ! empty( $selected_urls_to_transliterate ) ) {
                    $transliterated_count = $this->apply_manual_transliteration( $selected_urls_to_transliterate );
                    echo '<div class="notice notice-success is-dismissible"><p>' . sprintf( esc_html__( 'Successfully transliterated %d URLs!', 'flexible-minimum-order' ), $transliterated_count ) . '</p></div>';
                } else {
                    echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'Please select at least one URL to transliterate.', 'flexible-minimum-order' ) . '</p></div>';
                }
            }
        }

        // Обработваме запазването на настройките
        if ( isset( $_POST['flexmior_save_url_transliteration'] ) ) {
            if ( isset( $_POST['flexmior_url_transliteration_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_url_transliteration_nonce'] ) ), 'flexmior_save_url_transliteration' ) ) {
                $url_transliteration_enabled = isset( $_POST['flexmior_url_transliteration_enabled'] ) && $_POST['flexmior_url_transliteration_enabled'] === '1' ? 1 : 0;
                
                // Запазваме персонализираните мапвания на буквите
                $custom_mappings = array();
                if ( isset( $_POST['flexmior_custom_mappings'] ) && is_array( $_POST['flexmior_custom_mappings'] ) ) {
                    foreach ( $_POST['flexmior_custom_mappings'] as $bg_char => $lat_char ) {
                        $bg_char = sanitize_text_field( $bg_char );
                        $lat_char = sanitize_text_field( $lat_char );
                        if ( ! empty( $bg_char ) && ! empty( $lat_char ) ) {
                            $custom_mappings[ $bg_char ] = $lat_char;
                        }
                    }
                }
                
                $auto_scan_enabled = isset( $_POST['flexmior_auto_scan_enabled'] ) && $_POST['flexmior_auto_scan_enabled'] === '1' ? 1 : 0;
                $auto_scan_interval = isset( $_POST['flexmior_auto_scan_interval'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_auto_scan_interval'] ) ) : '1hour';
                
                update_option( 'flexmior_url_transliteration_enabled', $url_transliteration_enabled );
                update_option( 'flexmior_auto_scan_enabled', $auto_scan_enabled );
                update_option( 'flexmior_auto_scan_interval', $auto_scan_interval );
                update_option( 'flexmior_custom_mappings', $custom_mappings );
                
                // Управление на scheduled event
                $this->manage_auto_scan_schedule( $auto_scan_enabled, $auto_scan_interval );
                
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'flexible-minimum-order' ) . '</p></div>';
            }
        }

        // Вземаме текущите настройки
        $url_transliteration_enabled = get_option( 'flexmior_url_transliteration_enabled', 0 );
        $auto_scan_enabled = get_option( 'flexmior_auto_scan_enabled', 0 );
        $auto_scan_interval = get_option( 'flexmior_auto_scan_interval', '1hour' );
        $custom_mappings = get_option( 'flexmior_custom_mappings', array() );
        
        // Стандартни мапвания на български букви
        $default_mappings = array(
            'А' => 'A', 'а' => 'a',
            'Б' => 'B', 'б' => 'b',
            'В' => 'V', 'в' => 'v',
            'Г' => 'G', 'г' => 'g',
            'Д' => 'D', 'д' => 'd',
            'Е' => 'E', 'е' => 'e',
            'Ж' => 'Zh', 'ж' => 'zh',
            'З' => 'Z', 'з' => 'z',
            'И' => 'I', 'и' => 'i',
            'Й' => 'Y', 'й' => 'y',
            'К' => 'K', 'к' => 'k',
            'Л' => 'L', 'л' => 'l',
            'М' => 'M', 'м' => 'm',
            'Н' => 'N', 'н' => 'n',
            'О' => 'O', 'о' => 'o',
            'П' => 'P', 'п' => 'p',
            'Р' => 'R', 'р' => 'r',
            'С' => 'S', 'с' => 's',
            'Т' => 'T', 'т' => 't',
            'У' => 'U', 'у' => 'u',
            'Ф' => 'F', 'ф' => 'f',
            'Х' => 'H', 'х' => 'h',
            'Ц' => 'Ts', 'ц' => 'ts',
            'Ч' => 'Ch', 'ч' => 'ch',
            'Ш' => 'Sh', 'ш' => 'sh',
            'Щ' => 'Sht', 'щ' => 'sht',
            'Ъ' => 'A', 'ъ' => 'a',
            'Ь' => 'Y', 'ь' => 'y',
            'Ю' => 'Yu', 'ю' => 'yu',
            'Я' => 'Ya', 'я' => 'ya',
        );
        
        // Обединяваме стандартните с персонализираните
        $all_mappings = array_merge( $default_mappings, $custom_mappings );
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'URL Transliteration', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Convert Bulgarian Cyrillic characters in URLs to Latin characters. Scan and transliterate all links or selected links only.', 'flexible-minimum-order' ); ?></p>
            </div>
            
            <div class="fmo-settings-container">
                <form method="post" action="" class="fmo-form">
                    <?php wp_nonce_field( 'flexmior_save_url_transliteration', 'flexmior_url_transliteration_nonce' ); ?>
                    
                    <div class="fmo-card">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Basic Settings', 'flexible-minimum-order' ); ?></h2>
                        <p class="fmo-section-subtitle"><?php esc_html_e( 'Configure URL transliteration functionality', 'flexible-minimum-order' ); ?></p>
                        
                        <div class="fmo-field">
                            <div class="fmo-field-label">
                                <label for="flexmior_url_transliteration_enabled"><?php esc_html_e( 'Enable URL Transliteration', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <label class="fmo-toggle-switch">
                                    <input type="checkbox" id="flexmior_url_transliteration_enabled" name="flexmior_url_transliteration_enabled" value="1" <?php checked( $url_transliteration_enabled, 1 ); ?> />
                                    <span class="fmo-toggle-slider"></span>
                                </label>
                                <p class="fmo-field-description"><?php esc_html_e( 'Enable or disable URL transliteration functionality.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>
                        
                        <div class="fmo-field">
                            <div class="fmo-field-label">
                                <label for="flexmior_auto_scan_enabled"><?php esc_html_e( 'Automatic Scanning', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <label class="fmo-toggle-switch">
                                    <input type="checkbox" id="flexmior_auto_scan_enabled" name="flexmior_auto_scan_enabled" value="1" <?php checked( $auto_scan_enabled, 1 ); ?> />
                                    <span class="fmo-toggle-slider"></span>
                                </label>
                                <p class="fmo-field-description"><?php esc_html_e( 'If enabled, the site will automatically scan and transliterate URLs with Bulgarian characters at specified intervals.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>
                        
                        <div class="fmo-field" id="auto-scan-settings" style="<?php echo $auto_scan_enabled ? '' : 'display: none;'; ?>">
                            <div class="fmo-field-label">
                                <label for="flexmior_auto_scan_interval"><?php esc_html_e( 'Scan Interval', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input">
                                <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                                    <select id="flexmior_auto_scan_interval" name="flexmior_auto_scan_interval" class="fmo-select" style="width: 200px;">
                                        <option value="1hour" <?php selected( $auto_scan_interval, '1hour' ); ?>><?php esc_html_e( 'Every 1 Hour', 'flexible-minimum-order' ); ?></option>
                                        <option value="1day" <?php selected( $auto_scan_interval, '1day' ); ?>><?php esc_html_e( 'Every 1 Day', 'flexible-minimum-order' ); ?></option>
                                        <option value="7days" <?php selected( $auto_scan_interval, '7days' ); ?>><?php esc_html_e( 'Every 7 Days', 'flexible-minimum-order' ); ?></option>
                                        <option value="15days" <?php selected( $auto_scan_interval, '15days' ); ?>><?php esc_html_e( 'Every 15 Days', 'flexible-minimum-order' ); ?></option>
                                    </select>
                                    <button type="button" id="flexmior-run-scan-now" class="fmo-btn fmo-btn-secondary" style="margin: 0;"><?php esc_html_e( 'Run Scan Now', 'flexible-minimum-order' ); ?></button>
                                </div>
                                <p class="fmo-field-description" style="margin-top: 10px;"><?php esc_html_e( 'How often to automatically scan and transliterate URLs with Bulgarian characters.', 'flexible-minimum-order' ); ?></p>
                                <p class="fmo-field-description" style="margin-top: 5px;"><?php esc_html_e( 'Click "Run Scan Now" to manually trigger a scan and transliteration of all URLs with Bulgarian characters.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Manual Transliteration Section -->
                    <div class="fmo-card" style="margin-top: 30px;">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Manual Transliteration', 'flexible-minimum-order' ); ?></h2>
                        <p class="fmo-section-subtitle"><?php esc_html_e( 'Scan your site for URLs with Bulgarian characters and manually select which ones to transliterate', 'flexible-minimum-order' ); ?></p>
                        
                        <div class="fmo-field" style="margin-bottom: 20px;">
                            <button type="button" id="flexmior-scan-urls" class="fmo-btn fmo-btn-secondary"><?php esc_html_e( 'Scan Site for URLs', 'flexible-minimum-order' ); ?></button>
                            <p class="fmo-field-description"><?php esc_html_e( 'Click to scan your site for all URLs containing Bulgarian Cyrillic characters.', 'flexible-minimum-order' ); ?></p>
                        </div>
                        
                        <div id="flexmior-urls-list" style="display: none;">
                            <form method="post" action="" id="flexmior-transliteration-form">
                                <?php wp_nonce_field( 'flexmior_apply_transliteration', 'flexmior_transliteration_nonce' ); ?>
                                
                                <div style="margin-bottom: 15px;">
                                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                                        <input type="checkbox" id="flexmior-select-all-urls" />
                                        <strong><?php esc_html_e( 'Select All', 'flexible-minimum-order' ); ?></strong>
                                    </label>
                                </div>
                                
                                <div id="flexmior-urls-table-container" style="max-height: 500px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 10px;">
                                    <table class="wp-list-table widefat fixed striped" id="flexmior-urls-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 40px;">
                                                    <input type="checkbox" id="flexmior-select-all-checkbox" />
                                                </th>
                                                <th><?php esc_html_e( 'Original URL', 'flexible-minimum-order' ); ?></th>
                                                <th><?php esc_html_e( 'Transliterated URL', 'flexible-minimum-order' ); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody id="flexmior-urls-table-body">
                                            <!-- URLs will be loaded here via JavaScript -->
                                        </tbody>
                                    </table>
                                </div>
                                
                                <div class="fmo-actions" style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                                    <button type="submit" name="flexmior_apply_transliteration" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Apply Transliteration to Selected URLs', 'flexible-minimum-order' ); ?></button>
                                </div>
                            </form>
                        </div>
                        
                        <div id="flexmior-scan-loading" style="display: none; text-align: center; padding: 20px;">
                            <span class="spinner is-active" style="float: none; margin: 0 auto;"></span>
                            <p><?php esc_html_e( 'Scanning site for URLs...', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                    
                    <div class="fmo-card" style="width: 100%; max-width: 100%; box-sizing: border-box; margin-top: 30px;">
                        <h2 class="fmo-card-title"><?php esc_html_e( 'Character Mapping', 'flexible-minimum-order' ); ?></h2>
                        <p class="fmo-section-subtitle"><?php esc_html_e( 'Customize how Bulgarian Cyrillic characters are transliterated to Latin characters', 'flexible-minimum-order' ); ?></p>
                        
                        <div class="fmo-field" style="width: 100%; max-width: 100%; box-sizing: border-box;">
                            <div class="fmo-field-label">
                                <label><?php esc_html_e( 'Default Character Mappings', 'flexible-minimum-order' ); ?></label>
                            </div>
                            <div class="fmo-field-input" style="width: 100%; max-width: 100%; box-sizing: border-box;">
                                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 20px; width: 100%; max-width: 100%; box-sizing: border-box;">
                                    <?php
                                    foreach ( $default_mappings as $bg_char => $lat_char ) {
                                        $custom_value = isset( $custom_mappings[ $bg_char ] ) ? $custom_mappings[ $bg_char ] : '';
                                        ?>
                                        <div style="display: flex; align-items: center; gap: 8px; padding: 8px; background: #f8f9fa; border-radius: 4px; width: 100%;">
                                            <span style="font-weight: bold; min-width: 25px; text-align: center; font-size: 14px; flex-shrink: 0;"><?php echo esc_html( $bg_char ); ?></span>
                                            <span style="color: #666; flex-shrink: 0;">→</span>
                                            <input type="text" 
                                                   name="flexmior_custom_mappings[<?php echo esc_attr( $bg_char ); ?>]" 
                                                   value="<?php echo esc_attr( $custom_value ? $custom_value : $lat_char ); ?>" 
                                                   maxlength="10" 
                                                   style="flex: 1; min-width: 0; padding: 4px; border: 1px solid #ddd; border-radius: 3px; font-size: 13px;"
                                                   placeholder="<?php echo esc_attr( $lat_char ); ?>" />
                                        </div>
                                        <?php
                                    }
                                    ?>
                                </div>
                                <p class="fmo-field-description"><?php esc_html_e( 'Modify the transliteration mapping for any Bulgarian character. Leave empty to use the default mapping. Changes will apply to all future transliterations.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="fmo-actions" style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                        <button type="submit" name="flexmior_save_url_transliteration" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
                    </div>
                </form>
            </div>
        </div>
        <script>
        jQuery(document).ready(function($) {
            // Показване/скриване на настройките за автоматично сканиране
            $('#flexmior_auto_scan_enabled').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#auto-scan-settings').slideDown();
                } else {
                    $('#auto-scan-settings').slideUp();
                }
            });
            
            // Run Scan Now бутон
            $('#flexmior-run-scan-now').on('click', function() {
                var $button = $(this);
                var originalText = $button.text();
                
                if (!confirm('<?php echo esc_js( __( 'This will scan all URLs and automatically transliterate them. Continue?', 'flexible-minimum-order' ) ); ?>')) {
                    return;
                }
                
                $button.prop('disabled', true).text('<?php echo esc_js( __( 'Running...', 'flexible-minimum-order' ) ); ?>');
                
                $.ajax({
                    url: '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>',
                    type: 'POST',
                    data: {
                        action: 'flexmior_run_scan_now',
                        nonce: '<?php echo wp_create_nonce( 'flexmior_run_scan_now' ); ?>'
                    },
                    success: function(response) {
                        $button.prop('disabled', false).text(originalText);
                        if (response.success && response.data) {
                            var message = response.data.message || '<?php echo esc_js( __( 'Scan completed successfully!', 'flexible-minimum-order' ) ); ?>';
                            alert(message + '\n\n' + 
                                '<?php echo esc_js( __( 'Scanned:', 'flexible-minimum-order' ) ); ?> ' + (response.data.scanned || 0) + '\n' +
                                '<?php echo esc_js( __( 'Transliterated:', 'flexible-minimum-order' ) ); ?> ' + (response.data.transliterated || 0));
                        } else {
                            alert('<?php echo esc_js( __( 'Error running scan. Please try again.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        $button.prop('disabled', false).text(originalText);
                        alert('<?php echo esc_js( __( 'Error running scan. Please try again.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Сканиране на линковете
            $('#flexmior-scan-urls').on('click', function() {
                var $button = $(this);
                var $loading = $('#flexmior-scan-loading');
                var $urlsList = $('#flexmior-urls-list');
                var $tableBody = $('#flexmior-urls-table-body');
                
                $button.prop('disabled', true);
                $loading.show();
                $urlsList.hide();
                $tableBody.empty();
                
                $.ajax({
                    url: '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>',
                    type: 'POST',
                    data: {
                        action: 'flexmior_scan_urls',
                        nonce: '<?php echo wp_create_nonce( 'flexmior_scan_urls' ); ?>'
                    },
                    success: function(response) {
                        $loading.hide();
                        $button.prop('disabled', false);
                        
                        console.log('Scan response:', response); // Debug
                        
                        if (response.success) {
                            if (response.data && Array.isArray(response.data) && response.data.length > 0) {
                                var urls = response.data;
                                urls.forEach(function(urlData) {
                                    var statusBadge = '';
                                    if (urlData.status && urlData.status !== 'publish') {
                                        var statusLabel = urlData.status.charAt(0).toUpperCase() + urlData.status.slice(1);
                                        statusBadge = '<span style="background: #f0f0f1; color: #50575e; padding: 2px 8px; border-radius: 3px; font-size: 11px; margin-left: 8px;">' + statusLabel + '</span>';
                                    }
                                    var row = '<tr>' +
                                        '<td><input type="checkbox" name="flexmior_urls_to_transliterate[]" value="' + 
                                        $('<div>').text(urlData.original).html() + '" class="flexmior-url-checkbox" /></td>' +
                                        '<td><code style="word-break: break-all;">' + $('<div>').text(urlData.original).html() + '</code>' + statusBadge + '</td>' +
                                        '<td><code style="word-break: break-all; color: #2271b1;">' + $('<div>').text(urlData.transliterated).html() + '</code></td>' +
                                        '</tr>';
                                    $tableBody.append(row);
                                });
                                $urlsList.show();
                            } else {
                                alert('<?php echo esc_js( __( 'No URLs with Bulgarian characters found.', 'flexible-minimum-order' ) ); ?>');
                            }
                        } else {
                            var errorMsg = response.data && response.data.message ? response.data.message : '<?php echo esc_js( __( 'Error scanning URLs.', 'flexible-minimum-order' ) ); ?>';
                            alert(errorMsg);
                        }
                    },
                    error: function() {
                        $loading.hide();
                        $button.prop('disabled', false);
                        alert('<?php echo esc_js( __( 'Error scanning URLs. Please try again.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Select All функционалност
            $('#flexmior-select-all-urls, #flexmior-select-all-checkbox').on('change', function() {
                var isChecked = $(this).is(':checked');
                $('.flexmior-url-checkbox').prop('checked', isChecked);
                $('#flexmior-select-all-urls, #flexmior-select-all-checkbox').prop('checked', isChecked);
            });
            
            // Обновяване на Select All при промяна на отделни checkbox-ове
            $(document).on('change', '.flexmior-url-checkbox', function() {
                var total = $('.flexmior-url-checkbox').length;
                var checked = $('.flexmior-url-checkbox:checked').length;
                $('#flexmior-select-all-urls, #flexmior-select-all-checkbox').prop('checked', total === checked);
            });
        });
        </script>
        <?php
    }

    /**
     * AJAX функция за сканиране на линковете
     */
    public function ajax_scan_urls() {
        check_ajax_referer( 'flexmior_scan_urls', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }
        
        $urls = $this->scan_site_urls();
        
        wp_send_json_success( $urls );
    }

    /**
     * Сканира сайта за линкове с български букви
     */
    private function scan_site_urls() {
        $found_urls = array();
        
        // Сканираме всички постове, страници, продукти и други custom post types
        // Включваме всички статуси: publish, draft, pending, private, future, trash
        global $wpdb;
        
        // Използваме директна заявка защото няма user input
        // $wpdb->posts е безопасно защото е константа от WordPress core
        // Всички стойности в WHERE са статични стрингове, не user input
        $posts = $wpdb->get_results( "
            SELECT ID, post_name, post_title, post_type, post_status 
            FROM {$wpdb->posts} 
            WHERE (post_type IN ('post', 'page', 'product') 
            OR post_type NOT IN ('revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_block', 'attachment'))
            AND post_status != 'auto-draft'
            AND post_name != ''
        " );
        
        foreach ( $posts as $post ) {
            // За draft постове използваме preview link
            if ( in_array( $post->post_status, array( 'draft', 'pending', 'future' ), true ) ) {
                $permalink = get_preview_post_link( $post->ID );
            } else {
                $permalink = get_permalink( $post->ID );
            }
            
            if ( ! $permalink ) {
                continue;
            }
            
            // Проверяваме post_name (slug) директно - и в оригиналния, и в декодирания вариант
            $post_slug = $post->post_name;
            $decoded_slug = urldecode( $post_slug );
            
            // Проверяваме дали има български букви в slug-а (оригинален или декодиран)
            $has_bulgarian_in_slug = false;
            if ( $post_slug && preg_match( '/[А-Яа-я]/u', $post_slug ) ) {
                $has_bulgarian_in_slug = true;
            } elseif ( $decoded_slug && preg_match( '/[А-Яа-я]/u', $decoded_slug ) ) {
                $has_bulgarian_in_slug = true;
            }
            
            // Проверяваме и в заглавието дали има български букви (ако slug-ът е създаден от заглавие)
            $has_bulgarian_in_title = false;
            if ( isset( $post->post_title ) && $post->post_title && preg_match( '/[А-Яа-я]/u', $post->post_title ) ) {
                $has_bulgarian_in_title = true;
            }
            
            // Проверяваме и в URL-а дали има български букви
            // Първо декодираме URL-а
            $decoded_permalink = urldecode( $permalink );
            // Проверяваме и в path-а на URL-а
            $parsed_url = wp_parse_url( $permalink );
            $url_path = isset( $parsed_url['path'] ) ? $parsed_url['path'] : '';
            $decoded_path = urldecode( $url_path );
            
            $has_bulgarian_in_url = false;
            if ( preg_match( '/[А-Яа-я]/u', $permalink ) ) {
                $has_bulgarian_in_url = true;
            } elseif ( preg_match( '/[А-Яа-я]/u', $decoded_permalink ) ) {
                $has_bulgarian_in_url = true;
            } elseif ( preg_match( '/[А-Яа-я]/u', $url_path ) ) {
                $has_bulgarian_in_url = true;
            } elseif ( preg_match( '/[А-Яа-я]/u', $decoded_path ) ) {
                $has_bulgarian_in_url = true;
            }
            
            // Ако има български букви в slug-а, заглавието или в URL-а, добавяме го
            if ( $has_bulgarian_in_slug || $has_bulgarian_in_title || $has_bulgarian_in_url ) {
                $transliterated = $this->transliterate_url( $permalink );
                if ( $transliterated !== $permalink ) {
                    $found_urls[] = array(
                        'original'      => $permalink,
                        'transliterated' => $transliterated,
                        'status'        => $post->post_status,
                        'type'          => $post->post_type,
                    );
                }
            }
        }
        
        // Сканираме категории и таксономии
        $taxonomies = get_taxonomies( array( 'public' => true ), 'names' );
        foreach ( $taxonomies as $taxonomy ) {
            $terms = get_terms( array(
                'taxonomy'   => $taxonomy,
                'hide_empty' => false,
            ) );
            
            if ( is_wp_error( $terms ) ) {
                continue;
            }
            
            foreach ( $terms as $term ) {
                $term_link = get_term_link( $term );
                if ( is_wp_error( $term_link ) ) {
                    continue;
                }
                
                // Проверяваме slug-а директно - и в оригиналния, и в декодирания вариант
                $term_slug = $term->slug;
                $decoded_term_slug = urldecode( $term_slug );
                
                // Проверяваме дали има български букви в slug-а (оригинален или декодиран)
                $has_bulgarian_in_slug = false;
                if ( $term_slug && preg_match( '/[А-Яа-я]/u', $term_slug ) ) {
                    $has_bulgarian_in_slug = true;
                } elseif ( $decoded_term_slug && preg_match( '/[А-Яа-я]/u', $decoded_term_slug ) ) {
                    $has_bulgarian_in_slug = true;
                }
                
                // Проверяваме и в името на термина дали има български букви
                $has_bulgarian_in_name = false;
                if ( isset( $term->name ) && $term->name && preg_match( '/[А-Яа-я]/u', $term->name ) ) {
                    $has_bulgarian_in_name = true;
                }
                
                // Проверяваме и в URL-а дали има български букви
                // Първо декодираме URL-а
                $decoded_term_link = urldecode( $term_link );
                // Проверяваме и в path-а на URL-а
                $parsed_term_url = wp_parse_url( $term_link );
                $term_url_path = isset( $parsed_term_url['path'] ) ? $parsed_term_url['path'] : '';
                $decoded_term_path = urldecode( $term_url_path );
                
                $has_bulgarian_in_url = false;
                if ( preg_match( '/[А-Яа-я]/u', $term_link ) ) {
                    $has_bulgarian_in_url = true;
                } elseif ( preg_match( '/[А-Яа-я]/u', $decoded_term_link ) ) {
                    $has_bulgarian_in_url = true;
                } elseif ( preg_match( '/[А-Яа-я]/u', $term_url_path ) ) {
                    $has_bulgarian_in_url = true;
                } elseif ( preg_match( '/[А-Яа-я]/u', $decoded_term_path ) ) {
                    $has_bulgarian_in_url = true;
                }
                
                // Ако има български букви в slug-а, името или в URL-а, добавяме го
                if ( $has_bulgarian_in_slug || $has_bulgarian_in_name || $has_bulgarian_in_url ) {
                    $transliterated = $this->transliterate_url( $term_link );
                    if ( $transliterated !== $term_link ) {
                        $found_urls[] = array(
                            'original'      => $term_link,
                            'transliterated' => $transliterated,
                        );
                    }
                }
            }
        }
        
        // Премахваме дубликати
        $unique_urls = array();
        $seen = array();
        foreach ( $found_urls as $url_data ) {
            if ( ! in_array( $url_data['original'], $seen, true ) ) {
                $unique_urls[] = $url_data;
                $seen[] = $url_data['original'];
            }
        }
        
        return $unique_urls;
    }

    /**
     * Транслитерира URL
     */
    private function transliterate_url( $url ) {
        if ( empty( $url ) ) {
            return $url;
        }
        
        // Парсираме URL-а
        $parsed = wp_parse_url( $url );
        if ( ! $parsed || ! isset( $parsed['path'] ) ) {
            return $url;
        }
        
        // Декодираме path-а за да видим българските букви
        $decoded_path = urldecode( $parsed['path'] );
        
        // Проверяваме дали има български букви
        if ( ! preg_match( '/[А-Яа-я]/u', $decoded_path ) ) {
            return $url;
        }
        
        // Разделяме path-а на сегменти
        $path_segments = explode( '/', trim( $decoded_path, '/' ) );
        $transliterated_segments = array();
        
        foreach ( $path_segments as $segment ) {
            if ( empty( $segment ) ) {
                continue;
            }
            
            // Транслитерираме сегмента
            $transliterated_segment = $this->transliterate_text( $segment );
            
            // Премахваме специални символи и ги заменяме с тирета
            $transliterated_segment = preg_replace( '/[^a-zA-Z0-9\-]/', '-', $transliterated_segment );
            $transliterated_segment = preg_replace( '/-+/', '-', $transliterated_segment );
            $transliterated_segment = trim( $transliterated_segment, '-' );
            $transliterated_segment = strtolower( $transliterated_segment );
            
            if ( ! empty( $transliterated_segment ) ) {
                $transliterated_segments[] = $transliterated_segment;
            }
        }
        
        // Построяваме новия path
        $new_path = '/' . implode( '/', $transliterated_segments ) . '/';
        
        // Построяваме новия URL
        $scheme = isset( $parsed['scheme'] ) ? $parsed['scheme'] . '://' : '';
        $host = isset( $parsed['host'] ) ? $parsed['host'] : '';
        $port = isset( $parsed['port'] ) ? ':' . $parsed['port'] : '';
        $query = isset( $parsed['query'] ) ? '?' . $parsed['query'] : '';
        $fragment = isset( $parsed['fragment'] ) ? '#' . $parsed['fragment'] : '';
        
        $new_url = $scheme . $host . $port . $new_path . $query . $fragment;
        
        return $new_url;
    }

    /**
     * Транслитерира текст (използва се от transliterate_url)
     */
    private function transliterate_text( $text ) {
        if ( empty( $text ) ) {
            return $text;
        }
        
        // Вземаме персонализираните мапвания
        $custom_mappings = get_option( 'flexmior_custom_mappings', array() );
        
        // Стандартни мапвания
        $default_mappings = array(
            'А' => 'A', 'а' => 'a',
            'Б' => 'B', 'б' => 'b',
            'В' => 'V', 'в' => 'v',
            'Г' => 'G', 'г' => 'g',
            'Д' => 'D', 'д' => 'd',
            'Е' => 'E', 'е' => 'e',
            'Ж' => 'Zh', 'ж' => 'zh',
            'З' => 'Z', 'з' => 'z',
            'И' => 'I', 'и' => 'i',
            'Й' => 'Y', 'й' => 'y',
            'К' => 'K', 'к' => 'k',
            'Л' => 'L', 'л' => 'l',
            'М' => 'M', 'м' => 'm',
            'Н' => 'N', 'н' => 'n',
            'О' => 'O', 'о' => 'o',
            'П' => 'P', 'п' => 'p',
            'Р' => 'R', 'р' => 'r',
            'С' => 'S', 'с' => 's',
            'Т' => 'T', 'т' => 't',
            'У' => 'U', 'у' => 'u',
            'Ф' => 'F', 'ф' => 'f',
            'Х' => 'H', 'х' => 'h',
            'Ц' => 'Ts', 'ц' => 'ts',
            'Ч' => 'Ch', 'ч' => 'ch',
            'Ш' => 'Sh', 'ш' => 'sh',
            'Щ' => 'Sht', 'щ' => 'sht',
            'Ъ' => 'A', 'ъ' => 'a',
            'Ь' => 'Y', 'ь' => 'y',
            'Ю' => 'Yu', 'ю' => 'yu',
            'Я' => 'Ya', 'я' => 'ya',
        );
        
        // Обединяваме мапванията (персонализираните имат приоритет)
        $mappings = array_merge( $default_mappings, $custom_mappings );
        
        // Транслитерираме
        return strtr( $text, $mappings );
    }

    /**
     * Прилага ръчна транслитерация на избраните URL-и
     */
    private function apply_manual_transliteration( $urls ) {
        $count = 0;
        
        foreach ( $urls as $url ) {
            $parsed = wp_parse_url( $url );
            if ( ! $parsed || ! isset( $parsed['path'] ) ) {
                continue;
            }
            
            // Намираме поста/страницата по URL
            $post_id = url_to_postid( $url );
            
            if ( $post_id ) {
                // Обновяваме permalink-а на поста
                $transliterated = $this->transliterate_url( $url );
                $transliterated_path = wp_parse_url( $transliterated, PHP_URL_PATH );
                
                if ( $transliterated_path ) {
                    // Извличаме slug от пътя
                    $slug = trim( $transliterated_path, '/' );
                    $slug = basename( $slug );
                    
                    // Обновяваме поста с новия slug
                    wp_update_post( array(
                        'ID'        => $post_id,
                        'post_name' => $slug,
                    ) );
                    $count++;
                }
            } else {
                // Проверяваме дали е термин
                $term = get_term_by( 'slug', basename( $parsed['path'] ), '', ARRAY_A );
                if ( $term ) {
                    $transliterated = $this->transliterate_url( $url );
                    $transliterated_path = wp_parse_url( $transliterated, PHP_URL_PATH );
                    
                    if ( $transliterated_path ) {
                        $slug = trim( $transliterated_path, '/' );
                        $slug = basename( $slug );
                        
                        wp_update_term( $term['term_id'], $term['taxonomy'], array(
                            'slug' => $slug,
                        ) );
                        $count++;
                    }
                }
            }
        }
        
        return $count;
    }

    /**
     * Управлява scheduled event за автоматично сканиране
     */
    private function manage_auto_scan_schedule( $enabled, $interval ) {
        $hook = 'flexmior_auto_scan_urls';
        
        // Премахваме всички съществуващи schedule-и
        $timestamp = wp_next_scheduled( $hook );
        while ( $timestamp ) {
            wp_unschedule_event( $timestamp, $hook );
            $timestamp = wp_next_scheduled( $hook );
        }
        
        // Ако е активирано, създаваме нов schedule
        if ( $enabled ) {
            $interval_seconds = $this->get_interval_seconds( $interval );
            if ( $interval_seconds > 0 ) {
                wp_schedule_single_event( time() + $interval_seconds, $hook );
            }
        }
    }

    /**
     * Връща интервала в секунди
     */
    private function get_interval_seconds( $interval ) {
        switch ( $interval ) {
            case '1hour':
                return 3600; // 1 час
            case '1day':
                return 86400; // 1 ден
            case '7days':
                return 604800; // 7 дни
            case '15days':
                return 1296000; // 15 дни
            default:
                return 3600; // По подразбиране 1 час
        }
    }

    /**
     * Инициализира custom cron интервали
     */
    public function init_auto_scan_schedule() {
        // Проверяваме дали трябва да активираме schedule
        $auto_scan_enabled = get_option( 'flexmior_auto_scan_enabled', 0 );
        $auto_scan_interval = get_option( 'flexmior_auto_scan_interval', '1hour' );
        
        if ( $auto_scan_enabled ) {
            $hook = 'flexmior_auto_scan_urls';
            if ( ! wp_next_scheduled( $hook ) ) {
                $interval_seconds = $this->get_interval_seconds( $auto_scan_interval );
                if ( $interval_seconds > 0 ) {
                    wp_schedule_single_event( time() + $interval_seconds, $hook );
                }
            }
        }
    }


    /**
     * AJAX функция за ръчно стартиране на сканиране
     */
    public function ajax_run_scan_now() {
        check_ajax_referer( 'flexmior_run_scan_now', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }
        
        $result = $this->auto_scan_and_transliterate();
        
        wp_send_json_success( $result );
    }

    /**
     * Автоматично сканиране и транслитерация
     */
    public function auto_scan_and_transliterate() {
        // Проверяваме дали автоматичното сканиране е активирано
        if ( ! get_option( 'flexmior_auto_scan_enabled', 0 ) ) {
            return array(
                'scanned' => 0,
                'transliterated' => 0,
                'message' => __( 'Automatic scanning is disabled.', 'flexible-minimum-order' ),
            );
        }
        
        // Сканираме всички URL-и с български букви
        $urls = $this->scan_site_urls();
        
        if ( empty( $urls ) ) {
            // Планираме следващото сканиране
            $this->schedule_next_scan();
            return array(
                'scanned' => 0,
                'transliterated' => 0,
                'message' => __( 'No URLs with Bulgarian characters found.', 'flexible-minimum-order' ),
            );
        }
        
        // Транслитерираме всички намерени URL-и
        $urls_to_transliterate = array();
        foreach ( $urls as $url_data ) {
            $urls_to_transliterate[] = $url_data['original'];
        }
        
        $transliterated_count = $this->apply_manual_transliteration( $urls_to_transliterate );
        
        // Планираме следващото сканиране
        $this->schedule_next_scan();
        
        return array(
            'scanned' => count( $urls ),
            'transliterated' => $transliterated_count,
            'message' => sprintf( __( 'Scanned %d URLs and transliterated %d successfully.', 'flexible-minimum-order' ), count( $urls ), $transliterated_count ),
        );
    }

    /**
     * Планира следващото автоматично сканиране
     */
    private function schedule_next_scan() {
        $auto_scan_enabled = get_option( 'flexmior_auto_scan_enabled', 0 );
        $auto_scan_interval = get_option( 'flexmior_auto_scan_interval', '1hour' );
        
        if ( $auto_scan_enabled ) {
            $hook = 'flexmior_auto_scan_urls';
            // Премахваме съществуващия schedule
            $timestamp = wp_next_scheduled( $hook );
            if ( $timestamp ) {
                wp_unschedule_event( $timestamp, $hook );
            }
            // Планираме следващото сканиране
            $interval_seconds = $this->get_interval_seconds( $auto_scan_interval );
            if ( $interval_seconds > 0 ) {
                wp_schedule_single_event( time() + $interval_seconds, $hook );
            }
        }
    }

    /**
     * AJAX: Взема всички редиректи
     */
    public function ajax_get_redirects() {
        check_ajax_referer( 'flexmior_redirects_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_redirects';
        
        // Проверяваме дали таблицата съществува
        // Проверяваме дали таблицата съществува
        if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) !== $table_name ) {
            flexmior_create_redirects_table();
        }
        
        // Използваме esc_sql за table name (безопасно защото е от $wpdb->prefix)
        // За SELECT заявки без user input, това е безопасно
        $table_name_escaped = esc_sql( $table_name );
        $redirects = $wpdb->get_results( "SELECT * FROM `{$table_name_escaped}` ORDER BY created_at DESC", ARRAY_A );
        
        wp_send_json_success( array( 'redirects' => $redirects ) );
    }

    /**
     * AJAX: Запазва редирект
     */
    public function ajax_save_redirect() {
        check_ajax_referer( 'flexmior_redirects_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
        $source_url = isset( $_POST['source_url'] ) ? sanitize_text_field( wp_unslash( $_POST['source_url'] ) ) : '';
        $target_url = isset( $_POST['target_url'] ) ? sanitize_text_field( wp_unslash( $_POST['target_url'] ) ) : '';
        $redirect_type = isset( $_POST['redirect_type'] ) ? sanitize_text_field( wp_unslash( $_POST['redirect_type'] ) ) : '301';
        $enabled = isset( $_POST['enabled'] ) ? absint( $_POST['enabled'] ) : 1;

        // Валидация
        if ( empty( $source_url ) || empty( $target_url ) ) {
            wp_send_json_error( array( 'message' => __( 'Source and target URLs are required.', 'flexible-minimum-order' ) ) );
        }

        if ( ! in_array( $redirect_type, array( '301', '302', '410' ), true ) ) {
            $redirect_type = '301';
        }

        // Нормализираме source URL
        $source_url = trim( $source_url, '/' );
        if ( ! empty( $source_url ) && $source_url[0] !== '/' ) {
            $source_url = '/' . $source_url;
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_redirects';
        
        // Проверяваме дали таблицата съществува
        if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) !== $table_name ) {
            flexmior_create_redirects_table();
        }

        // Проверяваме за дублиране
        // Използваме esc_sql за table name и prepared statement за данните
        $table_name_escaped = esc_sql( $table_name );
        $existing = $wpdb->get_row( $wpdb->prepare(
            "SELECT id FROM `{$table_name_escaped}` WHERE source_url = %s AND id != %d",
            $source_url,
            $id
        ) );

        if ( $existing ) {
            wp_send_json_error( array( 'message' => __( 'A redirect with this source URL already exists.', 'flexible-minimum-order' ) ) );
        }

        $data = array(
            'source_url' => $source_url,
            'target_url' => $target_url,
            'redirect_type' => $redirect_type,
            'enabled' => $enabled,
        );

        if ( $id > 0 ) {
            // Обновяване
            $result = $wpdb->update(
                $table_name,
                $data,
                array( 'id' => $id ),
                array( '%s', '%s', '%s', '%d' ),
                array( '%d' )
            );
            
            if ( false === $result ) {
                wp_send_json_error( array( 'message' => __( 'Failed to update redirect.', 'flexible-minimum-order' ) ) );
            }
            
            wp_send_json_success( array( 'message' => __( 'Redirect updated successfully.', 'flexible-minimum-order' ) ) );
        } else {
            // Създаване
            $result = $wpdb->insert( $table_name, $data, array( '%s', '%s', '%s', '%d' ) );
            
            if ( false === $result ) {
                wp_send_json_error( array( 'message' => __( 'Failed to create redirect.', 'flexible-minimum-order' ) ) );
            }
            
            wp_send_json_success( array( 
                'message' => __( 'Redirect created successfully.', 'flexible-minimum-order' ),
                'id' => $wpdb->insert_id
            ) );
        }
    }

    /**
     * AJAX: Изтрива редирект
     */
    public function ajax_delete_redirect() {
        check_ajax_referer( 'flexmior_redirects_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

        if ( $id <= 0 ) {
            wp_send_json_error( array( 'message' => __( 'Invalid redirect ID.', 'flexible-minimum-order' ) ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_redirects';
        
        $result = $wpdb->delete( $table_name, array( 'id' => $id ), array( '%d' ) );

        if ( false === $result ) {
            wp_send_json_error( array( 'message' => __( 'Failed to delete redirect.', 'flexible-minimum-order' ) ) );
        }

        wp_send_json_success( array( 'message' => __( 'Redirect deleted successfully.', 'flexible-minimum-order' ) ) );
    }

    /**
     * AJAX: Превключва състоянието на редирект
     */
    public function ajax_toggle_redirect() {
        check_ajax_referer( 'flexmior_redirects_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

        if ( $id <= 0 ) {
            wp_send_json_error( array( 'message' => __( 'Invalid redirect ID.', 'flexible-minimum-order' ) ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_redirects';
        
        // Вземаме текущото състояние
        // Използваме esc_sql за table name и prepared statement за данните
        $table_name_escaped = esc_sql( $table_name );
        $redirect = $wpdb->get_row( $wpdb->prepare( "SELECT enabled FROM `{$table_name_escaped}` WHERE id = %d", $id ) );
        
        if ( ! $redirect ) {
            wp_send_json_error( array( 'message' => __( 'Redirect not found.', 'flexible-minimum-order' ) ) );
        }

        $new_enabled = $redirect->enabled ? 0 : 1;
        
        $result = $wpdb->update(
            $table_name,
            array( 'enabled' => $new_enabled ),
            array( 'id' => $id ),
            array( '%d' ),
            array( '%d' )
        );

        if ( false === $result ) {
            wp_send_json_error( array( 'message' => __( 'Failed to toggle redirect.', 'flexible-minimum-order' ) ) );
        }

        wp_send_json_success( array( 
            'message' => __( 'Redirect toggled successfully.', 'flexible-minimum-order' ),
            'enabled' => $new_enabled
        )         );
    }

    /**
     * AJAX: Взема всички checkout полета
     */
    public function ajax_get_checkout_fields() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_checkout_fields';
        
        // Използваме esc_sql за table name за безопасност
        // Проверяваме дали таблицата съществува
        if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) !== $table_name ) {
            flexmior_create_checkout_fields_table();
        }
        
        // Вземаме custom полета
        // Използваме esc_sql за table name (безопасно защото е от $wpdb->prefix)
        // За SELECT заявки без user input, това е безопасно
        $table_name_escaped = esc_sql( $table_name );
        $custom_fields = $wpdb->get_results( "SELECT * FROM `{$table_name_escaped}` ORDER BY field_priority ASC, id ASC", ARRAY_A );
        
        // Вземаме стандартните WooCommerce полета
        $default_fields = $this->get_default_checkout_fields();
        
        // Вземаме настройките за скриване/показване на стандартните полета
        $hidden_default_fields = get_option( 'flexmior_hidden_checkout_fields', array() );
        if ( ! is_array( $hidden_default_fields ) ) {
            $hidden_default_fields = array();
        }
        
        // Вземаме настройките за required статуса на стандартните полета
        $default_fields_required = get_option( 'flexmior_default_fields_required', array() );
        if ( ! is_array( $default_fields_required ) ) {
            $default_fields_required = array();
        }
        
        // Вземаме настройките за priority на стандартните полета
        $default_fields_priority = get_option( 'flexmior_default_fields_priority', array() );
        if ( ! is_array( $default_fields_priority ) ) {
            $default_fields_priority = array();
        }
        
        wp_send_json_success( array( 
            'fields' => $custom_fields,
            'default_fields' => $default_fields,
            'hidden_default_fields' => array_values( $hidden_default_fields ), // Уверяваме се, че е индексиран масив
            'default_fields_required' => $default_fields_required,
            'default_fields_priority' => $default_fields_priority
        ) );
    }

    /**
     * Взема стандартните WooCommerce checkout полета
     * ВАЖНО: Трябва да вземем оригиналните полета ПРЕДИ да са филтрирани от нашия hook
     */
    private function get_default_checkout_fields() {
        if ( ! function_exists( 'WC' ) || ! WC()->checkout() ) {
            return array();
        }

        // Временно премахваме нашия hook за да вземем оригиналните полета
        // Използваме глобална функция за достъп до инстанцията
        $plugin_instance = null;
        if ( function_exists( 'flexmior' ) ) {
            $plugin_instance = flexmior();
        } elseif ( class_exists( 'FLEXMIOR_Plugin' ) && method_exists( 'FLEXMIOR_Plugin', 'get_instance' ) ) {
            $plugin_instance = FLEXMIOR_Plugin::get_instance();
        }
        
        // Премахваме hook-а ако сме намерили инстанцията
        if ( $plugin_instance && is_object( $plugin_instance ) ) {
            remove_filter( 'woocommerce_checkout_fields', array( $plugin_instance, 'add_custom_checkout_fields' ), 999 );
        }
        
        $checkout = WC()->checkout();
        $fields = $checkout->get_checkout_fields();
        
        // Възстановяваме hook-а ако сме го премахнали
        if ( $plugin_instance && is_object( $plugin_instance ) ) {
            add_filter( 'woocommerce_checkout_fields', array( $plugin_instance, 'add_custom_checkout_fields' ), 999 );
        }
        
        $default_fields = array();
        
        foreach ( $fields as $position => $position_fields ) {
            foreach ( $position_fields as $key => $field ) {
                $default_fields[] = array(
                    'field_key' => $key,
                    'field_type' => isset( $field['type'] ) ? $field['type'] : 'text',
                    'field_label' => isset( $field['label'] ) ? $field['label'] : $key,
                    'field_position' => $position,
                    'field_priority' => isset( $field['priority'] ) ? $field['priority'] : 100,
                    'field_required' => isset( $field['required'] ) && $field['required'] ? 1 : 0,
                    'is_default' => true,
                );
            }
        }
        
        return $default_fields;
    }

    /**
     * AJAX: Превключва видимостта на стандартно поле
     */
    public function ajax_toggle_default_field() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $field_key = isset( $_POST['field_key'] ) ? sanitize_text_field( wp_unslash( $_POST['field_key'] ) ) : '';
        
        if ( empty( $field_key ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid field key.', 'flexible-minimum-order' ) ) );
        }

        $hidden_fields = get_option( 'flexmior_hidden_checkout_fields', array() );
        
        // Уверяваме се, че е масив
        if ( ! is_array( $hidden_fields ) ) {
            $hidden_fields = array();
        }
        
        // Проверяваме дали полето е в списъка
        $key_index = array_search( $field_key, $hidden_fields, true );
        
        if ( false !== $key_index ) {
            // Показваме полето - премахваме го от списъка
            unset( $hidden_fields[ $key_index ] );
            $hidden_fields = array_values( $hidden_fields ); // Преиндексираме
        } else {
            // Скриваме полето - добавяме го в списъка
            $hidden_fields[] = $field_key;
        }
        
        // Запазваме обновения списък
        $result = update_option( 'flexmior_hidden_checkout_fields', $hidden_fields );
        
        // Проверяваме текущия статус след запазване
        $current_hidden = get_option( 'flexmior_hidden_checkout_fields', array() );
        $is_hidden = in_array( $field_key, $current_hidden, true );
        
        wp_send_json_success( array( 
            'message' => $is_hidden ? __( 'Field hidden successfully.', 'flexible-minimum-order' ) : __( 'Field shown successfully.', 'flexible-minimum-order' ),
            'hidden' => $is_hidden,
            'field_key' => $field_key
        ) );
    }

    /**
     * AJAX: Превключва required статуса на стандартно поле
     */
    public function ajax_toggle_default_field_required() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $field_key = isset( $_POST['field_key'] ) ? sanitize_text_field( wp_unslash( $_POST['field_key'] ) ) : '';
        
        if ( empty( $field_key ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid field key.', 'flexible-minimum-order' ) ) );
        }

        $required_fields = get_option( 'flexmior_default_fields_required', array() );
        
        // Проверяваме текущия required статус
        $current_required = isset( $required_fields[ $field_key ] ) ? (bool) $required_fields[ $field_key ] : null;
        
        // Ако не е зададен, проверяваме оригиналния
        if ( $current_required === null ) {
            $checkout = WC()->checkout();
            $fields = $checkout->get_checkout_fields();
            foreach ( $fields as $position => $position_fields ) {
                if ( isset( $position_fields[ $field_key ] ) ) {
                    $current_required = isset( $position_fields[ $field_key ]['required'] ) && $position_fields[ $field_key ]['required'];
                    break;
                }
            }
        }
        
        // Превключваме
        $required_fields[ $field_key ] = $current_required ? 0 : 1;
        
        update_option( 'flexmior_default_fields_required', $required_fields );
        
        wp_send_json_success( array( 
            'message' => __( 'Field required status updated.', 'flexible-minimum-order' ),
            'required' => (bool) $required_fields[ $field_key ]
        ) );
    }

    /**
     * AJAX: Пренарежда стандартните полета
     */
    public function ajax_reorder_default_fields() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $fields = isset( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : array();

        if ( empty( $fields ) || ! is_array( $fields ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid fields data.', 'flexible-minimum-order' ) ) );
        }

        $priorities = array();
        foreach ( $fields as $index => $field_key ) {
            $field_key = sanitize_text_field( $field_key );
            $priorities[ $field_key ] = ( $index + 1 ) * 10; // 10, 20, 30, etc.
        }
        
        update_option( 'flexmior_default_fields_priority', $priorities );
        
        wp_send_json_success( array( 'message' => __( 'Fields reordered successfully.', 'flexible-minimum-order' ) ) );
    }

    /**
     * AJAX: Запазва checkout поле
     */
    public function ajax_save_checkout_field() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
        $field_key = isset( $_POST['field_key'] ) ? sanitize_key( $_POST['field_key'] ) : '';
        $field_type = isset( $_POST['field_type'] ) ? sanitize_text_field( wp_unslash( $_POST['field_type'] ) ) : 'text';
        $field_label = isset( $_POST['field_label'] ) ? sanitize_text_field( wp_unslash( $_POST['field_label'] ) ) : '';
        $field_placeholder = isset( $_POST['field_placeholder'] ) ? sanitize_text_field( wp_unslash( $_POST['field_placeholder'] ) ) : '';
        $field_default_value = isset( $_POST['field_default_value'] ) ? sanitize_text_field( wp_unslash( $_POST['field_default_value'] ) ) : '';
        $field_options = isset( $_POST['field_options'] ) ? sanitize_textarea_field( wp_unslash( $_POST['field_options'] ) ) : '';
        $field_required = isset( $_POST['field_required'] ) ? absint( $_POST['field_required'] ) : 0;
        $field_enabled = isset( $_POST['field_enabled'] ) ? absint( $_POST['field_enabled'] ) : 1;
        $field_position = isset( $_POST['field_position'] ) ? sanitize_text_field( wp_unslash( $_POST['field_position'] ) ) : 'billing';
        $field_priority = isset( $_POST['field_priority'] ) ? absint( $_POST['field_priority'] ) : 100;
        $field_validation = isset( $_POST['field_validation'] ) ? sanitize_text_field( wp_unslash( $_POST['field_validation'] ) ) : '';
        $field_conditional_logic = isset( $_POST['field_conditional_logic'] ) ? sanitize_textarea_field( wp_unslash( $_POST['field_conditional_logic'] ) ) : '';
        $field_show_in_email = isset( $_POST['field_show_in_email'] ) ? absint( $_POST['field_show_in_email'] ) : 1;
        $field_show_in_order = isset( $_POST['field_show_in_order'] ) ? absint( $_POST['field_show_in_order'] ) : 1;
        $field_css_class = isset( $_POST['field_css_class'] ) ? sanitize_text_field( wp_unslash( $_POST['field_css_class'] ) ) : '';
        $field_wrapper_class = isset( $_POST['field_wrapper_class'] ) ? sanitize_text_field( wp_unslash( $_POST['field_wrapper_class'] ) ) : '';
        $field_description = isset( $_POST['field_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['field_description'] ) ) : '';

        // Валидация
        if ( empty( $field_key ) || empty( $field_label ) ) {
            wp_send_json_error( array( 'message' => __( 'Field key and label are required.', 'flexible-minimum-order' ) ) );
        }

        // Генерираме field_key ако не е предоставен
        if ( empty( $field_key ) ) {
            $field_key = 'custom_' . sanitize_key( $field_label );
        }

        // Добавяме префикс ако не започва с custom_
        if ( strpos( $field_key, 'custom_' ) !== 0 && strpos( $field_key, 'billing_' ) !== 0 && strpos( $field_key, 'shipping_' ) !== 0 && strpos( $field_key, 'order_' ) !== 0 ) {
            $field_key = 'custom_' . $field_key;
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_checkout_fields';
        
        // Използваме esc_sql за table name за безопасност
        // Проверяваме дали таблицата съществува
        if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) !== $table_name ) {
            flexmior_create_checkout_fields_table();
        }

        // Проверяваме за дублиране
        // Използваме esc_sql за table name и prepared statement за данните
        $table_name_escaped = esc_sql( $table_name );
        $existing = $wpdb->get_row( $wpdb->prepare(
            "SELECT id FROM `{$table_name_escaped}` WHERE field_key = %s AND id != %d",
            $field_key,
            $id
        ) );

        if ( $existing ) {
            wp_send_json_error( array( 'message' => __( 'A field with this key already exists.', 'flexible-minimum-order' ) ) );
        }

        // Валидираме conditional logic JSON
        if ( ! empty( $field_conditional_logic ) ) {
            $decoded = json_decode( $field_conditional_logic, true );
            if ( json_last_error() !== JSON_ERROR_NONE ) {
                wp_send_json_error( array( 'message' => __( 'Invalid conditional logic JSON.', 'flexible-minimum-order' ) ) );
            }
            $field_conditional_logic = wp_json_encode( $decoded );
        }

        $data = array(
            'field_key' => $field_key,
            'field_type' => $field_type,
            'field_label' => $field_label,
            'field_placeholder' => $field_placeholder,
            'field_default_value' => $field_default_value,
            'field_options' => $field_options,
            'field_required' => $field_required,
            'field_enabled' => $field_enabled,
            'field_position' => $field_position,
            'field_priority' => $field_priority,
            'field_validation' => $field_validation,
            'field_conditional_logic' => $field_conditional_logic,
            'field_show_in_email' => $field_show_in_email,
            'field_show_in_order' => $field_show_in_order,
            'field_css_class' => $field_css_class,
            'field_wrapper_class' => $field_wrapper_class,
            'field_description' => $field_description,
        );

        if ( $id > 0 ) {
            // Обновяване
            $result = $wpdb->update(
                $table_name,
                $data,
                array( 'id' => $id ),
                array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%d', '%s', '%s', '%d', '%d', '%s', '%s', '%s' ),
                array( '%d' )
            );
            
            if ( false === $result ) {
                wp_send_json_error( array( 'message' => __( 'Failed to update field.', 'flexible-minimum-order' ) ) );
            }
            
            wp_send_json_success( array( 'message' => __( 'Field updated successfully.', 'flexible-minimum-order' ) ) );
        } else {
            // Създаване
            $result = $wpdb->insert( $table_name, $data, array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%d', '%s', '%s', '%d', '%d', '%s', '%s', '%s' ) );
            
            if ( false === $result ) {
                wp_send_json_error( array( 'message' => __( 'Failed to create field.', 'flexible-minimum-order' ) ) );
            }
            
            wp_send_json_success( array( 
                'message' => __( 'Field created successfully.', 'flexible-minimum-order' ),
                'id' => $wpdb->insert_id
            ) );
        }
    }

    /**
     * AJAX: Изтрива checkout поле
     */
    public function ajax_delete_checkout_field() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

        if ( $id <= 0 ) {
            wp_send_json_error( array( 'message' => __( 'Invalid field ID.', 'flexible-minimum-order' ) ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_checkout_fields';
        
        $result = $wpdb->delete( $table_name, array( 'id' => $id ), array( '%d' ) );

        if ( false === $result ) {
            wp_send_json_error( array( 'message' => __( 'Failed to delete field.', 'flexible-minimum-order' ) ) );
        }

        wp_send_json_success( array( 'message' => __( 'Field deleted successfully.', 'flexible-minimum-order' ) ) );
    }

    /**
     * AJAX: Превключва състоянието на checkout поле
     */
    public function ajax_toggle_checkout_field() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

        if ( $id <= 0 ) {
            wp_send_json_error( array( 'message' => __( 'Invalid field ID.', 'flexible-minimum-order' ) ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_checkout_fields';
        
        // Използваме esc_sql за table name и prepared statement за данните
        $table_name_escaped = esc_sql( $table_name );
        $field = $wpdb->get_row( $wpdb->prepare( "SELECT field_enabled FROM `{$table_name_escaped}` WHERE id = %d", $id ) );
        
        if ( ! $field ) {
            wp_send_json_error( array( 'message' => __( 'Field not found.', 'flexible-minimum-order' ) ) );
        }

        $new_enabled = $field->field_enabled ? 0 : 1;
        
        $result = $wpdb->update(
            $table_name,
            array( 'field_enabled' => $new_enabled ),
            array( 'id' => $id ),
            array( '%d' ),
            array( '%d' )
        );

        if ( false === $result ) {
            wp_send_json_error( array( 'message' => __( 'Failed to toggle field.', 'flexible-minimum-order' ) ) );
        }

        wp_send_json_success( array( 
            'message' => __( 'Field toggled successfully.', 'flexible-minimum-order' ),
            'enabled' => $new_enabled
        ) );
    }

    /**
     * AJAX: Пренарежда checkout полета
     */
    public function ajax_reorder_checkout_fields() {
        check_ajax_referer( 'flexmior_checkout_fields_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ) );
        }

        $fields = isset( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : array();

        if ( empty( $fields ) || ! is_array( $fields ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid fields data.', 'flexible-minimum-order' ) ) );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'flexmior_checkout_fields';
        
        foreach ( $fields as $index => $field_id ) {
            $field_id = absint( $field_id );
            $priority = ( $index + 1 ) * 10; // 10, 20, 30, etc.
            
            $wpdb->update(
                $table_name,
                array( 'field_priority' => $priority ),
                array( 'id' => $field_id ),
                array( '%d' ),
                array( '%d' )
            );
        }

        wp_send_json_success( array( 'message' => __( 'Fields reordered successfully.', 'flexible-minimum-order' ) ) );
    }

    /**
     * HTML за страницата с редиректи
     */
    public function redirect_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'Redirect', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Manage redirects for pages and products. Redirect old URLs to new ones and maintain SEO value.', 'flexible-minimum-order' ); ?></p>
            </div>
            
            <div class="fmo-settings-container">
                <!-- Redirect Management Interface -->
                <div class="fmo-card" style="margin-bottom: 30px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                        <h2 class="fmo-card-title" style="margin: 0;"><?php esc_html_e( 'Manage Redirects', 'flexible-minimum-order' ); ?></h2>
                        <button type="button" id="flexmior-add-redirect" class="fmo-btn fmo-btn-primary"><?php esc_html_e( '+ Add Redirect', 'flexible-minimum-order' ); ?></button>
                    </div>
                    
                    <div id="flexmior-redirects-list" style="margin-top: 20px;">
                        <div style="text-align: center; padding: 40px; color: #999;">
                            <p><?php esc_html_e( 'Loading redirects...', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Redirect Form Modal -->
                <div id="flexmior-redirect-modal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center; overflow-y: auto; padding: 20px;">
                    <div style="background: #fff; padding: 30px; border-radius: 8px; max-width: 600px; width: 100%; max-height: 90vh; margin: 0 auto; box-shadow: 0 4px 20px rgba(0,0,0,0.15); position: relative; overflow-y: auto;">
                        <button type="button" id="flexmior-close-redirect-modal" style="position: absolute; top: 15px; right: 15px; background: none; border: none; font-size: 28px; color: #666; cursor: pointer; padding: 0; width: 30px; height: 30px; line-height: 28px; text-align: center; border-radius: 50%; transition: all 0.2s;">&times;</button>
                        <h2 id="redirect-modal-title" style="margin: 0 0 25px 0; font-size: 22px; color: #333; font-weight: 600;"><?php esc_html_e( 'Add New Redirect', 'flexible-minimum-order' ); ?></h2>
                        
                        <form id="flexmior-redirect-form" style="margin: 0;">
                            <input type="hidden" id="redirect-id" name="id" value="0">
                            
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 6px; margin-bottom: 20px;">
                                <div style="margin-bottom: 15px;">
                                    <label for="redirect-source-url" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                        <?php esc_html_e( 'Source URL (Old URL)', 'flexible-minimum-order' ); ?> <span style="color: #dc3545;">*</span>
                                    </label>
                                    <input type="text" id="redirect-source-url" name="source_url" placeholder="<?php esc_attr_e( 'e.g., /old-product/ or /old-page/', 'flexible-minimum-order' ); ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'The URL that visitors will access', 'flexible-minimum-order' ); ?></p>
                                </div>
                                
                                <div style="margin-bottom: 15px;">
                                    <label for="redirect-target-url" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                        <?php esc_html_e( 'Target URL (New URL)', 'flexible-minimum-order' ); ?> <span style="color: #dc3545;">*</span>
                                    </label>
                                    <input type="text" id="redirect-target-url" name="target_url" placeholder="<?php esc_attr_e( 'e.g., /new-product/ or https://example.com/page', 'flexible-minimum-order' ); ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'Where visitors should be redirected (relative or absolute URL)', 'flexible-minimum-order' ); ?></p>
                                </div>
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                    <div>
                                        <label for="redirect-type" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                            <?php esc_html_e( 'Redirect Type', 'flexible-minimum-order' ); ?>
                                        </label>
                                        <select id="redirect-type" name="redirect_type" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #fff;">
                                            <option value="301"><?php esc_html_e( '301 - Permanent', 'flexible-minimum-order' ); ?></option>
                                            <option value="302"><?php esc_html_e( '302 - Temporary', 'flexible-minimum-order' ); ?></option>
                                            <option value="410"><?php esc_html_e( '410 - Gone', 'flexible-minimum-order' ); ?></option>
                                        </select>
                                    </div>
                                    
                                    <div style="display: flex; align-items: flex-end;">
                                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd; width: 100%; height: 42px;">
                                            <input type="checkbox" id="redirect-enabled" name="enabled" value="1" checked style="margin: 0;">
                                            <span style="font-weight: 500;"><?php esc_html_e( 'Enabled', 'flexible-minimum-order' ); ?></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div style="display: flex; gap: 10px; justify-content: flex-end; padding-top: 15px; border-top: 1px solid #e0e0e0;">
                                <button type="button" id="flexmior-cancel-redirect" style="padding: 10px 20px; background: #f0f0f0; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; font-weight: 500; color: #555;"><?php esc_html_e( 'Cancel', 'flexible-minimum-order' ); ?></button>
                                <button type="submit" style="padding: 10px 25px; background: #2271b1; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; font-size: 14px;"><?php esc_html_e( 'Save Redirect', 'flexible-minimum-order' ); ?></button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <style>
                #flexmior-close-redirect-modal:hover {
                    background: #f0f0f0 !important;
                    color: #333 !important;
                }
                #flexmior-redirect-modal input[type="text"],
                #flexmior-redirect-modal select {
                    transition: border-color 0.2s;
                }
                #flexmior-redirect-modal input[type="text"]:focus,
                #flexmior-redirect-modal select:focus {
                    outline: none;
                    border-color: #2271b1;
                    box-shadow: 0 0 0 2px rgba(34, 113, 177, 0.1);
                }
                #flexmior-redirect-modal button[type="submit"]:hover {
                    background: #135e96 !important;
                }
                #flexmior-redirect-modal button[type="button"]:hover {
                    background: #e0e0e0 !important;
                }
                </style>

                <!-- Information Section - Compact -->
                <div class="fmo-card" style="margin-top: 20px;">
                    <div style="background: #fff; padding: 25px; border-radius: 8px;">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-bottom: 25px;">
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; border-left: 3px solid #0073aa;">
                                <h4 style="font-size: 15px; color: #0073aa; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '🔍 SEO Benefits', 'flexible-minimum-order' ); ?></h4>
                                <p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Preserve rankings and link equity when moving content.', 'flexible-minimum-order' ); ?></p>
                            </div>
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; border-left: 3px solid #28a745;">
                                <h4 style="font-size: 15px; color: #28a745; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '🔗 Fix Broken Links', 'flexible-minimum-order' ); ?></h4>
                                <p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Prevent 404 errors and improve user experience.', 'flexible-minimum-order' ); ?></p>
                            </div>
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; border-left: 3px solid #ffc107;">
                                <h4 style="font-size: 15px; color: #d39e00; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '📦 Product Management', 'flexible-minimum-order' ); ?></h4>
                                <p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Redirect old product URLs when updating slugs.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px;">
                            <div style="background: #fff3cd; padding: 15px; border-radius: 6px; border: 1px solid #ffc107;">
                                <h4 style="font-size: 15px; color: #856404; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '301 - Permanent', 'flexible-minimum-order' ); ?></h4>
                                <p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Content permanently moved. SEO value transferred.', 'flexible-minimum-order' ); ?></p>
                            </div>
                            <div style="background: #d1ecf1; padding: 15px; border-radius: 6px; border: 1px solid #17a2b8;">
                                <h4 style="font-size: 15px; color: #0c5460; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '302 - Temporary', 'flexible-minimum-order' ); ?></h4>
                                <p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Temporary move. Original URL stays indexed.', 'flexible-minimum-order' ); ?></p>
                            </div>
                            <div style="background: #f8d7da; padding: 15px; border-radius: 6px; border: 1px solid #dc3545;">
                                <h4 style="font-size: 15px; color: #721c24; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '410 - Gone', 'flexible-minimum-order' ); ?></h4>
                                <p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Content permanently deleted. Remove from index.', 'flexible-minimum-order' ); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            var redirectNonce = '<?php echo wp_create_nonce( 'flexmior_redirects_nonce' ); ?>';
            
            // Зареждане на редиректи
            function loadRedirects() {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_get_redirects',
                        nonce: redirectNonce
                    },
                    success: function(response) {
                        if (response.success && response.data.redirects) {
                            displayRedirects(response.data.redirects);
                        } else {
                            $('#flexmior-redirects-list').html('<div style="text-align: center; padding: 40px; color: #999;"><p><?php echo esc_js( __( 'No redirects found.', 'flexible-minimum-order' ) ); ?></p></div>');
                        }
                    },
                    error: function() {
                        $('#flexmior-redirects-list').html('<div style="text-align: center; padding: 40px; color: #dc3545;"><p><?php echo esc_js( __( 'Error loading redirects.', 'flexible-minimum-order' ) ); ?></p></div>');
                    }
                });
            }
            
            // Показване на редиректи
            function displayRedirects(redirects) {
                if (redirects.length === 0) {
                    $('#flexmior-redirects-list').html('<div style="text-align: center; padding: 40px; color: #999;"><p><?php echo esc_js( __( 'No redirects found. Click "Add Redirect" to create one.', 'flexible-minimum-order' ) ); ?></p></div>');
                    return;
                }
                
                var html = '<table class="wp-list-table widefat fixed striped" style="margin-top: 0;"><thead><tr>';
                html += '<th style="width: 25%;"><?php echo esc_js( __( 'Source URL', 'flexible-minimum-order' ) ); ?></th>';
                html += '<th style="width: 25%;"><?php echo esc_js( __( 'Target URL', 'flexible-minimum-order' ) ); ?></th>';
                html += '<th style="width: 8%;"><?php echo esc_js( __( 'Type', 'flexible-minimum-order' ) ); ?></th>';
                html += '<th style="width: 8%;"><?php echo esc_js( __( 'Hits', 'flexible-minimum-order' ) ); ?></th>';
                html += '<th style="width: 8%;"><?php echo esc_js( __( 'Status', 'flexible-minimum-order' ) ); ?></th>';
                html += '<th style="width: 26%;"><?php echo esc_js( __( 'Actions', 'flexible-minimum-order' ) ); ?></th>';
                html += '</tr></thead><tbody>';
                
                redirects.forEach(function(redirect) {
                    var statusClass = redirect.enabled == 1 ? 'enabled' : 'disabled';
                    var statusText = redirect.enabled == 1 ? '<?php echo esc_js( __( 'Enabled', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Disabled', 'flexible-minimum-order' ) ); ?>';
                    var typeLabel = redirect.redirect_type == '301' ? '301' : (redirect.redirect_type == '302' ? '302' : '410');
                    
                    html += '<tr>';
                    html += '<td><code style="font-size: 12px; word-break: break-all;">' + escapeHtml(redirect.source_url) + '</code></td>';
                    html += '<td><code style="font-size: 12px; word-break: break-all;">' + escapeHtml(redirect.target_url) + '</code></td>';
                    var typeColor = redirect.redirect_type == '301' ? '#ffc107' : (redirect.redirect_type == '302' ? '#17a2b8' : '#dc3545');
                    html += '<td><span class="fmo-status-badge" style="background: ' + typeColor + '; color: #fff; padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: 600;">' + typeLabel + '</span></td>';
                    html += '<td style="text-align: center;"><strong>' + redirect.hit_count + '</strong></td>';
                    html += '<td><span class="fmo-status-badge ' + statusClass + '">' + statusText + '</span></td>';
                    html += '<td style="white-space: nowrap;">';
                    html += '<button type="button" class="button button-small edit-redirect" data-id="' + redirect.id + '" style="margin-right: 5px; margin-bottom: 5px;"><?php echo esc_js( __( 'Edit', 'flexible-minimum-order' ) ); ?></button>';
                    html += '<button type="button" class="button button-small toggle-redirect" data-id="' + redirect.id + '" data-enabled="' + redirect.enabled + '" style="margin-right: 5px; margin-bottom: 5px;">' + (redirect.enabled == 1 ? '<?php echo esc_js( __( 'Disable', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Enable', 'flexible-minimum-order' ) ); ?>') + '</button>';
                    html += '<button type="button" class="button button-small delete-redirect" data-id="' + redirect.id + '" style="color: #dc3545; margin-bottom: 5px;"><?php echo esc_js( __( 'Delete', 'flexible-minimum-order' ) ); ?></button>';
                    html += '</td>';
                    html += '</tr>';
                });
                
                html += '</tbody></table>';
                $('#flexmior-redirects-list').html(html);
            }
            
            // Escape HTML
            function escapeHtml(text) {
                var map = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };
                return text.replace(/[&<>"']/g, function(m) { return map[m]; });
            }
            
            // Отваряне на модал за добавяне
            $('#flexmior-add-redirect').on('click', function() {
                $('#redirect-id').val('0');
                $('#redirect-source-url').val('');
                $('#redirect-target-url').val('');
                $('#redirect-type').val('301');
                $('#redirect-enabled').prop('checked', true);
                $('#redirect-modal-title').text('<?php echo esc_js( __( 'Add New Redirect', 'flexible-minimum-order' ) ); ?>');
                $('#flexmior-redirect-modal').css('display', 'flex');
            });
            
            // Затваряне на модал
            $('#flexmior-cancel-redirect, #flexmior-close-redirect-modal, #flexmior-redirect-modal').on('click', function(e) {
                if (e.target === this || $(e.target).is('#flexmior-close-redirect-modal, #flexmior-cancel-redirect')) {
                    $('#flexmior-redirect-modal').css('display', 'none');
                }
            });
            
            // Запазване на редирект
            $('#flexmior-redirect-form').on('submit', function(e) {
                e.preventDefault();
                
                var data = {
                    action: 'flexmior_save_redirect',
                    nonce: redirectNonce,
                    id: $('#redirect-id').val(),
                    source_url: $('#redirect-source-url').val(),
                    target_url: $('#redirect-target-url').val(),
                    redirect_type: $('#redirect-type').val(),
                    enabled: $('#redirect-enabled').is(':checked') ? 1 : 0
                };
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: data,
                    success: function(response) {
                        if (response.success) {
                            $('#flexmior-redirect-modal').css('display', 'none');
                            loadRedirects();
                            alert(response.data.message || '<?php echo esc_js( __( 'Redirect saved successfully.', 'flexible-minimum-order' ) ); ?>');
                        } else {
                            alert(response.data.message || '<?php echo esc_js( __( 'Error saving redirect.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        alert('<?php echo esc_js( __( 'Error saving redirect.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Редактиране на редирект
            $(document).on('click', '.edit-redirect', function() {
                var id = $(this).data('id');
                var row = $(this).closest('tr');
                var sourceUrl = row.find('td:eq(0) code').text();
                var targetUrl = row.find('td:eq(1) code').text();
                var type = row.find('td:eq(2) .fmo-status-badge').text().trim();
                
                $('#redirect-modal-title').text('<?php echo esc_js( __( 'Edit Redirect', 'flexible-minimum-order' ) ); ?>');
                $('#redirect-id').val(id);
                $('#redirect-source-url').val(sourceUrl);
                $('#redirect-target-url').val(targetUrl);
                $('#redirect-type').val(type);
                $('#redirect-enabled').prop('checked', row.find('.toggle-redirect').data('enabled') == 1);
                $('#flexmior-redirect-modal').css('display', 'flex');
            });
            
            // Превключване на редирект
            $(document).on('click', '.toggle-redirect', function() {
                var id = $(this).data('id');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_toggle_redirect',
                        nonce: redirectNonce,
                        id: id
                    },
                    success: function(response) {
                        if (response.success) {
                            loadRedirects();
                        } else {
                            alert(response.data.message || '<?php echo esc_js( __( 'Error toggling redirect.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        alert('<?php echo esc_js( __( 'Error toggling redirect.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Изтриване на редирект
            $(document).on('click', '.delete-redirect', function() {
                if (!confirm('<?php echo esc_js( __( 'Are you sure you want to delete this redirect?', 'flexible-minimum-order' ) ); ?>')) {
                    return;
                }
                
                var id = $(this).data('id');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_delete_redirect',
                        nonce: redirectNonce,
                        id: id
                    },
                    success: function(response) {
                        if (response.success) {
                            loadRedirects();
                            alert(response.data.message || '<?php echo esc_js( __( 'Redirect deleted successfully.', 'flexible-minimum-order' ) ); ?>');
                        } else {
                            alert(response.data.message || '<?php echo esc_js( __( 'Error deleting redirect.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        alert('<?php echo esc_js( __( 'Error deleting redirect.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Зареждане на редиректи при зареждане на страницата
            loadRedirects();
        });
        </script>
        <?php
    }

    /**
     * HTML за страницата с Checkout Field Editor
     */
    public function checkout_field_editor_page_html() {
        // Проверяваме дали потребителят има права
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap fmo-admin">
            <div class="fmo-header">
                <h1 class="fmo-title"><?php esc_html_e( 'Checkout Field Editor', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Customize checkout fields. Add, remove, reorder, and modify checkout form fields without coding.', 'flexible-minimum-order' ); ?></p>
            </div>
            
            <div class="fmo-settings-container">
                <!-- Field Management Interface -->
                <div class="fmo-card" style="margin-bottom: 30px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                        <h2 class="fmo-card-title" style="margin: 0;"><?php esc_html_e( 'Manage Checkout Fields', 'flexible-minimum-order' ); ?></h2>
                        <button type="button" id="flexmior-add-checkout-field" class="fmo-btn fmo-btn-primary"><?php esc_html_e( '+ Add Field', 'flexible-minimum-order' ); ?></button>
                    </div>
                    
                    <div id="flexmior-fields-list" style="margin-top: 20px;">
                        <div style="text-align: center; padding: 40px; color: #999;">
                            <p><?php esc_html_e( 'Loading fields...', 'flexible-minimum-order' ); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Field Form Modal -->
                <div id="flexmior-field-modal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center; overflow-y: auto; padding: 20px;">
                    <div style="background: #fff; padding: 30px; border-radius: 8px; max-width: 700px; width: 100%; max-height: 90vh; margin: 0 auto; box-shadow: 0 4px 20px rgba(0,0,0,0.15); position: relative; overflow-y: auto;">
                        <button type="button" id="flexmior-close-field-modal" style="position: absolute; top: 15px; right: 15px; background: none; border: none; font-size: 28px; color: #666; cursor: pointer; padding: 0; width: 30px; height: 30px; line-height: 28px; text-align: center; border-radius: 50%; transition: all 0.2s;">&times;</button>
                        <h2 style="margin: 0 0 25px 0; font-size: 22px; color: #333; font-weight: 600;"><?php esc_html_e( 'Add New Field', 'flexible-minimum-order' ); ?></h2>
                        
                        <form id="flexmior-field-form" style="margin: 0;">
                            <input type="hidden" id="field-id" name="id" value="0">
                            
                            <!-- Основни настройки -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 6px; margin-bottom: 20px;">
                                <h3 style="margin: 0 0 15px 0; font-size: 16px; color: #333; font-weight: 600;"><?php esc_html_e( 'Basic Settings', 'flexible-minimum-order' ); ?></h3>
                                
                                <div style="margin-bottom: 15px;">
                                    <label for="field-label" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                        <?php esc_html_e( 'Field Label', 'flexible-minimum-order' ); ?> <span style="color: #dc3545;">*</span>
                                    </label>
                                    <input type="text" id="field-label" name="field_label" placeholder="<?php esc_attr_e( 'e.g., Company Name', 'flexible-minimum-order' ); ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                </div>
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                    <div>
                                        <label for="field-type" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                            <?php esc_html_e( 'Field Type', 'flexible-minimum-order' ); ?> <span style="color: #dc3545;">*</span>
                                        </label>
                                        <select id="field-type" name="field_type" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #fff;">
                                            <option value="text"><?php esc_html_e( 'Text', 'flexible-minimum-order' ); ?></option>
                                            <option value="textarea"><?php esc_html_e( 'Textarea', 'flexible-minimum-order' ); ?></option>
                                            <option value="email"><?php esc_html_e( 'Email', 'flexible-minimum-order' ); ?></option>
                                            <option value="tel"><?php esc_html_e( 'Phone', 'flexible-minimum-order' ); ?></option>
                                            <option value="number"><?php esc_html_e( 'Number', 'flexible-minimum-order' ); ?></option>
                                            <option value="select"><?php esc_html_e( 'Select Dropdown', 'flexible-minimum-order' ); ?></option>
                                            <option value="radio"><?php esc_html_e( 'Radio Buttons', 'flexible-minimum-order' ); ?></option>
                                            <option value="checkbox"><?php esc_html_e( 'Checkbox', 'flexible-minimum-order' ); ?></option>
                                            <option value="date"><?php esc_html_e( 'Date', 'flexible-minimum-order' ); ?></option>
                                        </select>
                                    </div>
                                    
                                    <div>
                                        <label for="field-position" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                            <?php esc_html_e( 'Position', 'flexible-minimum-order' ); ?>
                                        </label>
                                        <select id="field-position" name="field_position" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #fff;">
                                            <option value="billing"><?php esc_html_e( 'Billing', 'flexible-minimum-order' ); ?></option>
                                            <option value="shipping"><?php esc_html_e( 'Shipping', 'flexible-minimum-order' ); ?></option>
                                            <option value="order"><?php esc_html_e( 'Order Notes', 'flexible-minimum-order' ); ?></option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div id="field-options-container" style="margin-bottom: 15px; display: none;">
                                    <label for="field-options" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                        <?php esc_html_e( 'Options', 'flexible-minimum-order' ); ?>
                                    </label>
                                    <textarea id="field-options" name="field_options" rows="4" placeholder="<?php esc_attr_e( 'One option per line&#10;Example:&#10;Option 1&#10;Option 2', 'flexible-minimum-order' ); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; resize: vertical;"></textarea>
                                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'One option per line. For key:value format, use: key:Value', 'flexible-minimum-order' ); ?></p>
                                </div>
                                
                                <div>
                                    <label for="field-placeholder" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                        <?php esc_html_e( 'Placeholder Text', 'flexible-minimum-order' ); ?>
                                    </label>
                                    <input type="text" id="field-placeholder" name="field_placeholder" placeholder="<?php esc_attr_e( 'e.g., Enter your company name', 'flexible-minimum-order' ); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                </div>
                            </div>
                            
                            <!-- Опции -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 6px; margin-bottom: 20px;">
                                <h3 style="margin: 0 0 15px 0; font-size: 16px; color: #333; font-weight: 600;"><?php esc_html_e( 'Options', 'flexible-minimum-order' ); ?></h3>
                                
                                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd;">
                                        <input type="checkbox" id="field-required" name="field_required" value="1" style="margin: 0;">
                                        <span style="font-weight: 500;"><?php esc_html_e( 'Required Field', 'flexible-minimum-order' ); ?></span>
                                    </label>
                                    
                                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd;">
                                        <input type="checkbox" id="field-enabled" name="field_enabled" value="1" checked style="margin: 0;">
                                        <span style="font-weight: 500;"><?php esc_html_e( 'Enabled', 'flexible-minimum-order' ); ?></span>
                                    </label>
                                    
                                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd;">
                                        <input type="checkbox" id="field-show-in-email" name="field_show_in_email" value="1" checked style="margin: 0;">
                                        <span style="font-weight: 500;"><?php esc_html_e( 'Show in Email', 'flexible-minimum-order' ); ?></span>
                                    </label>
                                    
                                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd;">
                                        <input type="checkbox" id="field-show-in-order" name="field_show_in_order" value="1" checked style="margin: 0;">
                                        <span style="font-weight: 500;"><?php esc_html_e( 'Show in Order', 'flexible-minimum-order' ); ?></span>
                                    </label>
                                </div>
                            </div>
                            
                            <!-- Разширени настройки (скрити по подразбиране) -->
                            <div style="margin-bottom: 20px;">
                                <button type="button" id="toggle-advanced-settings" style="width: 100%; padding: 12px; background: #f0f0f0; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; font-weight: 500; color: #555; text-align: left; display: flex; justify-content: space-between; align-items: center;">
                                    <span><?php esc_html_e( 'Advanced Settings', 'flexible-minimum-order' ); ?></span>
                                    <span id="advanced-toggle-icon" style="font-size: 18px;">▼</span>
                                </button>
                                
                                <div id="advanced-settings" style="display: none; background: #f8f9fa; padding: 20px; border-radius: 6px; margin-top: 10px; border: 1px solid #e0e0e0;">
                                    <div style="margin-bottom: 15px;">
                                        <label for="field-key" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                            <?php esc_html_e( 'Field Key', 'flexible-minimum-order' ); ?>
                                        </label>
                                        <input type="text" id="field-key" name="field_key" placeholder="<?php esc_attr_e( 'Auto-generated if empty', 'flexible-minimum-order' ); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                        <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'Unique identifier. Leave empty to auto-generate from label.', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    
                                    <div style="margin-bottom: 15px;">
                                        <label for="field-description" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                            <?php esc_html_e( 'Help Text', 'flexible-minimum-order' ); ?>
                                        </label>
                                        <textarea id="field-description" name="field_description" rows="2" placeholder="<?php esc_attr_e( 'Help text shown below the field', 'flexible-minimum-order' ); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; resize: vertical;"></textarea>
                                    </div>
                                    
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                        <div>
                                            <label for="field-default-value" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                                <?php esc_html_e( 'Default Value', 'flexible-minimum-order' ); ?>
                                            </label>
                                            <input type="text" id="field-default-value" name="field_default_value" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                        </div>
                                        
                                        <div>
                                            <label for="field-priority" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                                <?php esc_html_e( 'Priority', 'flexible-minimum-order' ); ?>
                                            </label>
                                            <input type="number" id="field-priority" name="field_priority" value="100" min="1" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                            <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'Use drag & drop to reorder', 'flexible-minimum-order' ); ?></p>
                                        </div>
                                    </div>
                                    
                                    <div style="margin-top: 15px;">
                                        <label for="field-validation" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                            <?php esc_html_e( 'Validation', 'flexible-minimum-order' ); ?>
                                        </label>
                                        <select id="field-validation" name="field_validation" multiple style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; min-height: 80px;">
                                            <option value="email"><?php esc_html_e( 'Email', 'flexible-minimum-order' ); ?></option>
                                            <option value="phone"><?php esc_html_e( 'Phone', 'flexible-minimum-order' ); ?></option>
                                            <option value="numeric"><?php esc_html_e( 'Numeric', 'flexible-minimum-order' ); ?></option>
                                        </select>
                                        <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'Hold Ctrl/Cmd to select multiple', 'flexible-minimum-order' ); ?></p>
                                    </div>
                                    
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">
                                        <div>
                                            <label for="field-css-class" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                                <?php esc_html_e( 'CSS Class', 'flexible-minimum-order' ); ?>
                                            </label>
                                            <input type="text" id="field-css-class" name="field_css_class" placeholder="form-row-wide" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                        </div>
                                        
                                        <div>
                                            <label for="field-wrapper-class" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
                                                <?php esc_html_e( 'Wrapper CSS Class', 'flexible-minimum-order' ); ?>
                                            </label>
                                            <input type="text" id="field-wrapper-class" name="field_wrapper_class" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Бутони -->
                            <div style="display: flex; gap: 10px; justify-content: flex-end; padding-top: 15px; border-top: 1px solid #e0e0e0;">
                                <button type="button" id="flexmior-cancel-field" style="padding: 10px 20px; background: #f0f0f0; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; font-weight: 500; color: #555;"><?php esc_html_e( 'Cancel', 'flexible-minimum-order' ); ?></button>
                                <button type="submit" style="padding: 10px 25px; background: #2271b1; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; font-size: 14px;"><?php esc_html_e( 'Save Field', 'flexible-minimum-order' ); ?></button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <style>
                #flexmior-close-field-modal:hover {
                    background: #f0f0f0 !important;
                    color: #333 !important;
                }
                #flexmior-field-modal input[type="text"],
                #flexmior-field-modal input[type="number"],
                #flexmior-field-modal textarea,
                #flexmior-field-modal select {
                    transition: border-color 0.2s;
                }
                #flexmior-field-modal input[type="text"]:focus,
                #flexmior-field-modal input[type="number"]:focus,
                #flexmior-field-modal textarea:focus,
                #flexmior-field-modal select:focus {
                    outline: none;
                    border-color: #2271b1;
                    box-shadow: 0 0 0 2px rgba(34, 113, 177, 0.1);
                }
                #flexmior-field-modal button[type="submit"]:hover {
                    background: #135e96 !important;
                }
                #flexmior-field-modal button[type="button"]:hover {
                    background: #e0e0e0 !important;
                }
                </style>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            var fieldsNonce = '<?php echo wp_create_nonce( 'flexmior_checkout_fields_nonce' ); ?>';
            
            // Показване/скриване на опциите според типа на полето
            $('#field-type').on('change', function() {
                var type = $(this).val();
                if (['select', 'radio', 'checkbox'].indexOf(type) !== -1) {
                    $('#field-options-container').slideDown();
                } else {
                    $('#field-options-container').slideUp();
                }
            });
            
            // Toggle за разширени настройки
            $('#toggle-advanced-settings').on('click', function() {
                var $advanced = $('#advanced-settings');
                var $icon = $('#advanced-toggle-icon');
                if ($advanced.is(':visible')) {
                    $advanced.slideUp();
                    $icon.text('▼');
                } else {
                    $advanced.slideDown();
                    $icon.text('▲');
                }
            });
            
            // Автоматично генериране на field key от label
            $('#field-label').on('blur', function() {
                var $keyField = $('#field-key');
                if (!$keyField.val() || $keyField.data('auto-generated')) {
                    var label = $(this).val();
                    if (label) {
                        var key = label.toLowerCase()
                            .replace(/[^a-z0-9]+/g, '_')
                            .replace(/^_+|_+$/g, '');
                        if (key) {
                            $keyField.val('custom_' + key);
                            $keyField.data('auto-generated', true);
                        }
                    }
                }
            });
            
            // Премахваме auto-generated флага когато потребителят редактира key ръчно
            $('#field-key').on('input', function() {
                $(this).data('auto-generated', false);
            });
            
            // Зареждане на полета
            function loadFields() {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_get_checkout_fields',
                        nonce: fieldsNonce
                    },
                    success: function(response) {
                        if (response.success) {
                            displayFields(
                                response.data.fields || [],
                                response.data.default_fields || [],
                                response.data.hidden_default_fields || [],
                                response.data.default_fields_required || {},
                                response.data.default_fields_priority || {}
                            );
                        } else {
                            $('#flexmior-fields-list').html('<div style="text-align: center; padding: 40px; color: #999;"><p><?php echo esc_js( __( 'No fields found.', 'flexible-minimum-order' ) ); ?></p></div>');
                        }
                    },
                    error: function() {
                        $('#flexmior-fields-list').html('<div style="text-align: center; padding: 40px; color: #dc3545;"><p><?php echo esc_js( __( 'Error loading fields.', 'flexible-minimum-order' ) ); ?></p></div>');
                    }
                });
            }
            
            // Показване на полета
            function displayFields(customFields, defaultFields, hiddenDefaultFields, defaultFieldsRequired, defaultFieldsPriority) {
                var html = '';
                
                // Показваме стандартните полета
                if (defaultFields && defaultFields.length > 0) {
                    // Сортираме полетата според priority настройките
                    defaultFields.sort(function(a, b) {
                        var priorityA = defaultFieldsPriority[a.field_key] !== undefined ? defaultFieldsPriority[a.field_key] : a.field_priority;
                        var priorityB = defaultFieldsPriority[b.field_key] !== undefined ? defaultFieldsPriority[b.field_key] : b.field_priority;
                        return priorityA - priorityB;
                    });
                    
                    html += '<div style="margin-bottom: 30px;">';
                    html += '<h3 style="font-size: 18px; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e5e7eb;"><?php echo esc_js( __( 'Default WooCommerce Fields', 'flexible-minimum-order' ) ); ?></h3>';
                    html += '<table class="wp-list-table widefat fixed striped" id="default-fields-sortable" style="margin-top: 0;"><thead><tr>';
                    html += '<th style="width: 30px;"><?php echo esc_js( __( 'Order', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 20%;"><?php echo esc_js( __( 'Label', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 15%;"><?php echo esc_js( __( 'Key', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 8%;"><?php echo esc_js( __( 'Type', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 8%;"><?php echo esc_js( __( 'Position', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 8%;"><?php echo esc_js( __( 'Required', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 8%;"><?php echo esc_js( __( 'Status', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 23%;"><?php echo esc_js( __( 'Actions', 'flexible-minimum-order' ) ); ?></th>';
                    html += '</tr></thead><tbody>';
                    
                    defaultFields.forEach(function(field) {
                        var isHidden = hiddenDefaultFields.indexOf(field.field_key) !== -1;
                        var statusClass = isHidden ? 'disabled' : 'enabled';
                        var statusText = isHidden ? '<?php echo esc_js( __( 'Hidden', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Visible', 'flexible-minimum-order' ) ); ?>';
                        
                        // Проверяваме required статуса (ако е променен, използваме новата стойност)
                        var isRequired = defaultFieldsRequired[field.field_key] !== undefined ? defaultFieldsRequired[field.field_key] == 1 : field.field_required == 1;
                        var requiredText = isRequired ? '<?php echo esc_js( __( 'Yes', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'No', 'flexible-minimum-order' ) ); ?>';
                        var requiredBadge = isRequired ? '<span style="color: #dc3545; margin-left: 5px;">*</span>' : '';
                        
                        html += '<tr data-field-key="' + escapeHtml(field.field_key) + '" style="' + (isHidden ? 'opacity: 0.6;' : '') + '">';
                        html += '<td style="cursor: move; user-select: none;"><span class="dashicons dashicons-move"></span></td>';
                        html += '<td><strong>' + escapeHtml(field.field_label) + requiredBadge + '</strong></td>';
                        html += '<td><code>' + escapeHtml(field.field_key) + '</code></td>';
                        html += '<td>' + escapeHtml(field.field_type) + '</td>';
                        html += '<td>' + escapeHtml(field.field_position) + '</td>';
                        html += '<td>' + requiredText + '</td>';
                        html += '<td><span class="fmo-status-badge ' + statusClass + '">' + statusText + '</span></td>';
                        html += '<td style="white-space: nowrap;">';
                        html += '<button type="button" class="button button-small toggle-default-field" data-field-key="' + escapeHtml(field.field_key) + '" data-hidden="' + (isHidden ? '1' : '0') + '" style="margin-right: 5px; margin-bottom: 5px;">' + (isHidden ? '<?php echo esc_js( __( 'Show', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Hide', 'flexible-minimum-order' ) ); ?>') + '</button>';
                        html += '<button type="button" class="button button-small toggle-default-required" data-field-key="' + escapeHtml(field.field_key) + '" data-required="' + (isRequired ? '1' : '0') + '" style="margin-right: 5px; margin-bottom: 5px;">' + (isRequired ? '<?php echo esc_js( __( 'Not Required', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Required', 'flexible-minimum-order' ) ); ?>') + '</button>';
                        html += '</td>';
                        html += '</tr>';
                    });
                    
                    html += '</tbody></table>';
                    html += '</div>';
                }
                
                // Показваме custom полетата
                html += '<div>';
                html += '<h3 style="font-size: 18px; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e5e7eb;"><?php echo esc_js( __( 'Custom Fields', 'flexible-minimum-order' ) ); ?></h3>';
                
                if (customFields.length === 0) {
                    html += '<div style="text-align: center; padding: 40px; color: #999;"><p><?php echo esc_js( __( 'No custom fields found. Click "Add Field" to create one.', 'flexible-minimum-order' ) ); ?></p></div>';
                } else {
                    html += '<table class="wp-list-table widefat fixed striped" id="fields-sortable" style="margin-top: 0;"><thead><tr>';
                    html += '<th style="width: 30px;"><?php echo esc_js( __( 'Order', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 20%;"><?php echo esc_js( __( 'Label', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 15%;"><?php echo esc_js( __( 'Key', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 10%;"><?php echo esc_js( __( 'Type', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 10%;"><?php echo esc_js( __( 'Position', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 10%;"><?php echo esc_js( __( 'Priority', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 10%;"><?php echo esc_js( __( 'Status', 'flexible-minimum-order' ) ); ?></th>';
                    html += '<th style="width: 15%;"><?php echo esc_js( __( 'Actions', 'flexible-minimum-order' ) ); ?></th>';
                    html += '</tr></thead><tbody>';
                    
                    customFields.forEach(function(field) {
                        var statusClass = field.field_enabled == 1 ? 'enabled' : 'disabled';
                        var statusText = field.field_enabled == 1 ? '<?php echo esc_js( __( 'Enabled', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Disabled', 'flexible-minimum-order' ) ); ?>';
                        var requiredBadge = field.field_required == 1 ? '<span style="color: #dc3545; margin-left: 5px;">*</span>' : '';
                        
                        html += '<tr data-id="' + field.id + '">';
                        html += '<td style="cursor: move; user-select: none;"><span class="dashicons dashicons-move"></span></td>';
                        html += '<td><strong>' + escapeHtml(field.field_label) + requiredBadge + '</strong></td>';
                        html += '<td><code>' + escapeHtml(field.field_key) + '</code></td>';
                        html += '<td>' + escapeHtml(field.field_type) + '</td>';
                        html += '<td>' + escapeHtml(field.field_position) + '</td>';
                        html += '<td>' + field.field_priority + '</td>';
                        html += '<td><span class="fmo-status-badge ' + statusClass + '">' + statusText + '</span></td>';
                        html += '<td>';
                        html += '<button type="button" class="button button-small edit-field" data-id="' + field.id + '" style="margin-right: 5px;"><?php echo esc_js( __( 'Edit', 'flexible-minimum-order' ) ); ?></button>';
                        html += '<button type="button" class="button button-small toggle-field" data-id="' + field.id + '" data-enabled="' + field.field_enabled + '" style="margin-right: 5px;">' + (field.field_enabled == 1 ? '<?php echo esc_js( __( 'Disable', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Enable', 'flexible-minimum-order' ) ); ?>') + '</button>';
                        html += '<button type="button" class="button button-small delete-field" data-id="' + field.id + '" style="color: #dc3545;"><?php echo esc_js( __( 'Delete', 'flexible-minimum-order' ) ); ?></button>';
                        html += '</td>';
                        html += '</tr>';
                    });
                    
                    html += '</tbody></table>';
                }
                
                html += '</div>';
                $('#flexmior-fields-list').html(html);
                
                // Изчакваме малко за да се рендерира DOM-ът
                setTimeout(function() {
                    // Проверяваме дали jQuery UI sortable е зареден
                    if (typeof $.fn.sortable === 'undefined') {
                        console.error('jQuery UI sortable не е зареден!');
                        // Опитваме се да го заредим ръчно
                        if (typeof $.ui === 'undefined') {
                            console.error('jQuery UI не е зареден!');
                            return;
                        }
                    }
                    
                    // Инициализиране на sortable за стандартните полета (СЛЕД като HTML-ът е вмъкнат)
                    var $defaultTable = $('#default-fields-sortable');
                    if ($defaultTable.length && $.fn.sortable) {
                        var $defaultTbody = $defaultTable.find('tbody');
                        
                        // Премахваме старата инициализация ако съществува
                        if ($defaultTbody.hasClass('ui-sortable')) {
                            $defaultTbody.sortable('destroy');
                        }
                        
                        $defaultTbody.sortable({
                            handle: 'td:first-child',
                            axis: 'y',
                            cursor: 'move',
                            opacity: 0.6,
                            tolerance: 'pointer',
                            helper: 'clone',
                            update: function(event, ui) {
                                var fieldKeys = [];
                                $defaultTbody.find('tr').each(function() {
                                    var fieldKey = $(this).data('field-key');
                                    if (fieldKey) {
                                        fieldKeys.push(fieldKey);
                                    }
                                });
                                
                                if (fieldKeys.length > 0) {
                                    $.ajax({
                                        url: ajaxurl,
                                        type: 'POST',
                                        data: {
                                            action: 'flexmior_reorder_default_fields',
                                            nonce: fieldsNonce,
                                            fields: fieldKeys
                                        },
                                        success: function(response) {
                                            if (response.success) {
                                                loadFields();
                                            }
                                        },
                                        error: function() {
                                            alert('<?php echo esc_js( __( 'Error reordering fields.', 'flexible-minimum-order' ) ); ?>');
                                            loadFields(); // Презареждаме при грешка
                                        }
                                    });
                                }
                            }
                        });
                        
                        console.log('Sortable инициализиран за стандартни полета');
                    } else {
                        console.log('Не може да се инициализира sortable за стандартни полета:', {
                            tableExists: $defaultTable.length > 0,
                            sortableAvailable: typeof $.fn.sortable !== 'undefined'
                        });
                    }
                    
                    // Инициализиране на sortable за custom полета
                    var $customTable = $('#fields-sortable');
                    if ($customTable.length && $.fn.sortable) {
                        var $customTbody = $customTable.find('tbody');
                        
                        // Премахваме старата инициализация ако съществува
                        if ($customTbody.hasClass('ui-sortable')) {
                            $customTbody.sortable('destroy');
                        }
                        
                        $customTbody.sortable({
                            handle: 'td:first-child',
                            axis: 'y',
                            cursor: 'move',
                            opacity: 0.6,
                            tolerance: 'pointer',
                            helper: 'clone',
                            update: function(event, ui) {
                                var fieldIds = [];
                                $customTbody.find('tr').each(function() {
                                    var id = $(this).data('id');
                                    if (id) {
                                        fieldIds.push(id);
                                    }
                                });
                                
                                if (fieldIds.length > 0) {
                                    $.ajax({
                                        url: ajaxurl,
                                        type: 'POST',
                                        data: {
                                            action: 'flexmior_reorder_checkout_fields',
                                            nonce: fieldsNonce,
                                            fields: fieldIds
                                        },
                                        success: function(response) {
                                            if (response.success) {
                                                loadFields();
                                            }
                                        },
                                        error: function() {
                                            alert('<?php echo esc_js( __( 'Error reordering fields.', 'flexible-minimum-order' ) ); ?>');
                                            loadFields(); // Презареждаме при грешка
                                        }
                                    });
                                }
                            }
                        });
                        
                        console.log('Sortable инициализиран за custom полета');
                    } else {
                        console.log('Не може да се инициализира sortable за custom полета:', {
                            tableExists: $customTable.length > 0,
                            sortableAvailable: typeof $.fn.sortable !== 'undefined'
                        });
                    }
                }, 100);
                
                // Превключване на стандартни полета (Show/Hide)
                $(document).off('click', '.toggle-default-field').on('click', '.toggle-default-field', function(e) {
                    e.preventDefault();
                    var fieldKey = $(this).data('field-key');
                    var button = $(this);
                    
                    if (!fieldKey) {
                        alert('<?php echo esc_js( __( 'Invalid field key.', 'flexible-minimum-order' ) ); ?>');
                        return;
                    }
                    
                    // Показваме loading индикатор
                    button.prop('disabled', true).text('<?php echo esc_js( __( 'Loading...', 'flexible-minimum-order' ) ); ?>');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'flexmior_toggle_default_field',
                            nonce: fieldsNonce,
                            field_key: fieldKey
                        },
                        success: function(response) {
                            if (response.success) {
                                // Презареждаме полетата
                                loadFields();
                            } else {
                                button.prop('disabled', false);
                                alert(response.data.message || '<?php echo esc_js( __( 'Error toggling field.', 'flexible-minimum-order' ) ); ?>');
                            }
                        },
                        error: function(xhr, status, error) {
                            button.prop('disabled', false);
                            console.error('AJAX Error:', error);
                            alert('<?php echo esc_js( __( 'Error toggling field. Please try again.', 'flexible-minimum-order' ) ); ?>');
                        }
                    });
                });
                
                // Превключване на required статуса на стандартни полета
                $(document).off('click', '.toggle-default-required').on('click', '.toggle-default-required', function() {
                    var fieldKey = $(this).data('field-key');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'flexmior_toggle_default_field_required',
                            nonce: fieldsNonce,
                            field_key: fieldKey
                        },
                        success: function(response) {
                            if (response.success) {
                                loadFields();
                            } else {
                                alert(response.data.message || '<?php echo esc_js( __( 'Error toggling required status.', 'flexible-minimum-order' ) ); ?>');
                            }
                        },
                        error: function() {
                            alert('<?php echo esc_js( __( 'Error toggling required status.', 'flexible-minimum-order' ) ); ?>');
                        }
                    });
                });
            }
            
            function escapeHtml(text) {
                var map = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };
                return text.replace(/[&<>"']/g, function(m) { return map[m]; });
            }
            
            // Отваряне на модал за добавяне
            $('#flexmior-add-checkout-field').on('click', function() {
                resetFieldForm();
                $('#flexmior-field-modal').css('display', 'flex');
            });
            
            // Затваряне на модал
            $('#flexmior-cancel-field, #flexmior-close-field-modal, #flexmior-field-modal').on('click', function(e) {
                if (e.target === this || $(e.target).is('#flexmior-close-field-modal, #flexmior-cancel-field')) {
                    $('#flexmior-field-modal').css('display', 'none');
                }
            });
            
            // Ресет на формата
            function resetFieldForm() {
                $('#field-id').val('0');
                $('#field-key').val('');
                $('#field-type').val('text');
                $('#field-label').val('');
                $('#field-placeholder').val('');
                $('#field-default-value').val('');
                $('#field-options').val('');
                $('#field-position').val('billing');
                $('#field-priority').val('100');
                $('#field-validation').val([]);
                $('#field-description').val('');
                $('#field-css-class').val('');
                $('#field-wrapper-class').val('');
                $('#field-required').prop('checked', false);
                $('#field-enabled').prop('checked', true);
                $('#field-show-in-email').prop('checked', true);
                $('#field-show-in-order').prop('checked', true);
                $('#field-options-container').hide();
            }
            
            // Запазване на поле
            $('#flexmior-field-form').on('submit', function(e) {
                e.preventDefault();
                
                var validation = [];
                $('#field-validation option:selected').each(function() {
                    validation.push($(this).val());
                });
                
                var data = {
                    action: 'flexmior_save_checkout_field',
                    nonce: fieldsNonce,
                    id: $('#field-id').val(),
                    field_key: $('#field-key').val(),
                    field_type: $('#field-type').val(),
                    field_label: $('#field-label').val(),
                    field_placeholder: $('#field-placeholder').val(),
                    field_default_value: $('#field-default-value').val(),
                    field_options: $('#field-options').val(),
                    field_required: $('#field-required').is(':checked') ? 1 : 0,
                    field_enabled: $('#field-enabled').is(':checked') ? 1 : 0,
                    field_position: $('#field-position').val(),
                    field_priority: $('#field-priority').val(),
                    field_validation: validation.join(','),
                    field_conditional_logic: '',
                    field_show_in_email: $('#field-show-in-email').is(':checked') ? 1 : 0,
                    field_show_in_order: $('#field-show-in-order').is(':checked') ? 1 : 0,
                    field_css_class: $('#field-css-class').val(),
                    field_wrapper_class: $('#field-wrapper-class').val(),
                    field_description: $('#field-description').val()
                };
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: data,
                    success: function(response) {
                        if (response.success) {
                            $('#flexmior-field-modal').css('display', 'none');
                            loadFields();
                            alert(response.data.message || '<?php echo esc_js( __( 'Field saved successfully.', 'flexible-minimum-order' ) ); ?>');
                        } else {
                            alert(response.data.message || '<?php echo esc_js( __( 'Error saving field.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        alert('<?php echo esc_js( __( 'Error saving field.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Редактиране на поле
            $(document).on('click', '.edit-field', function() {
                var id = $(this).data('id');
                var row = $(this).closest('tr');
                
                // Вземаме данните от AJAX
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_get_checkout_fields',
                        nonce: fieldsNonce
                    },
                    success: function(response) {
                        if (response.success && response.data.fields) {
                            var field = response.data.fields.find(function(f) {
                                return f.id == id;
                            });
                            
                            if (field) {
                                $('#field-id').val(field.id);
                                $('#field-key').val(field.field_key);
                                $('#field-type').val(field.field_type);
                                $('#field-label').val(field.field_label);
                                $('#field-placeholder').val(field.field_placeholder || '');
                                $('#field-default-value').val(field.field_default_value || '');
                                $('#field-options').val(field.field_options || '');
                                $('#field-position').val(field.field_position);
                                $('#field-priority').val(field.field_priority);
                                $('#field-description').val(field.field_description || '');
                                $('#field-css-class').val(field.field_css_class || '');
                                $('#field-wrapper-class').val(field.field_wrapper_class || '');
                                
                                // Валидация
                                if (field.field_validation) {
                                    var validations = field.field_validation.split(',');
                                    $('#field-validation').val(validations);
                                } else {
                                    $('#field-validation').val([]);
                                }
                                
                                // Checkboxes
                                $('#field-required').prop('checked', field.field_required == 1);
                                $('#field-enabled').prop('checked', field.field_enabled == 1);
                                $('#field-show-in-email').prop('checked', field.field_show_in_email == 1);
                                $('#field-show-in-order').prop('checked', field.field_show_in_order == 1);
                                
                                // Показване на опциите ако е необходимо
                                if (['select', 'radio', 'checkbox'].indexOf(field.field_type) !== -1) {
                                    $('#field-options-container').show();
                                } else {
                                    $('#field-options-container').hide();
                                }
                                
                                $('#flexmior-field-modal').css('display', 'flex');
                            }
                        }
                    }
                });
            });
            
            // Превключване на поле
            $(document).on('click', '.toggle-field', function() {
                var id = $(this).data('id');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_toggle_checkout_field',
                        nonce: fieldsNonce,
                        id: id
                    },
                    success: function(response) {
                        if (response.success) {
                            loadFields();
                        } else {
                            alert(response.data.message || '<?php echo esc_js( __( 'Error toggling field.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        alert('<?php echo esc_js( __( 'Error toggling field.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Изтриване на поле
            $(document).on('click', '.delete-field', function() {
                if (!confirm('<?php echo esc_js( __( 'Are you sure you want to delete this field?', 'flexible-minimum-order' ) ); ?>')) {
                    return;
                }
                
                var id = $(this).data('id');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'flexmior_delete_checkout_field',
                        nonce: fieldsNonce,
                        id: id
                    },
                    success: function(response) {
                        if (response.success) {
                            loadFields();
                            alert(response.data.message || '<?php echo esc_js( __( 'Field deleted successfully.', 'flexible-minimum-order' ) ); ?>');
                        } else {
                            alert(response.data.message || '<?php echo esc_js( __( 'Error deleting field.', 'flexible-minimum-order' ) ); ?>');
                        }
                    },
                    error: function() {
                        alert('<?php echo esc_js( __( 'Error deleting field.', 'flexible-minimum-order' ) ); ?>');
                    }
                });
            });
            
            // Зареждане на полета при зареждане на страницата
            loadFields();
        });
        </script>
        <?php
    }
}

// Инициализираме класа
new FLEXMIOR_Settings_Page();
