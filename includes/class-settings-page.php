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
    }

    /**
     * Добавяне на меню в админ панела
     */
    public function add_menu() {
        
        add_menu_page(
            esc_html__( 'Flexible Minimum Order', 'flexible-minimum-order' ),
            esc_html__( 'Flexible Minimum Order', 'flexible-minimum-order' ),
            'manage_options',
            'flexible-minimum-order-settings',
            array( $this, 'main_settings_page_html' ),
            'dashicons-cart',
            56
        );

        add_submenu_page(
            'flexible-minimum-order-settings',
            esc_html__( 'Minimum Order', 'flexible-minimum-order' ),
            esc_html__( 'Minimum Order', 'flexible-minimum-order' ),
            'manage_options',
            'flexible-minimum-order-settings',
            array( $this, 'main_settings_page_html' )
        );

        // Добавяме подменю "Product Links"
        add_submenu_page(
            'flexible-minimum-order-settings',
            'Product Links',
            'Product Links',
            'manage_options',
            'flexmior-product-links',
            array( $this, 'product_links_page_html' )
        );

        // Добавяме подменю "Auto Add Product"
        add_submenu_page(
            'flexible-minimum-order-settings',
            esc_html__( 'Auto Add Product', 'flexible-minimum-order' ),
            esc_html__( 'Auto Add Product', 'flexible-minimum-order' ),
            'manage_options',
            'flexmior-auto-add-product',
            array( $this, 'auto_add_product_page_html' )
        );
        
        // Добавяме подменю "About"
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
            esc_html_e( 'Flexible Minimum Order requires WooCommerce to be active!', 'flexible-minimum-order' );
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
                <h1 class="fmo-title"><?php esc_html_e( 'Flexible Minimum Order Settings', 'flexible-minimum-order' ); ?></h1>
                <p class="fmo-subtitle"><?php esc_html_e( 'Configure minimum order amounts for your WooCommerce store', 'flexible-minimum-order' ); ?></p>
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
                    <?php esc_html_e( 'Flexible Minimum Order is a completely free plugin that helps you set minimum order amounts for your WooCommerce store. No hidden costs, no premium versions, no subscriptions - just a powerful, free tool for your business.', 'flexible-minimum-order' ); ?>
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
                                        <option value="<?php echo esc_attr( $product->get_id() ); ?>" <?php selected( $selected_product_id, $product->get_id() ); ?>>
                                            <?php echo esc_html( $product->get_name() ); ?> (<?php echo esc_html( wc_price( $product->get_price() ) ); ?>)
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
                                            ?>
                                            <option value="<?php echo esc_attr( $variation_id ); ?>" <?php selected( $selected_variation_id, $variation_id ); ?>>
                                                <?php echo esc_html( $variation_name ); ?> - <?php echo esc_html( wc_price( $variation_price ) ); ?>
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
}

// Инициализираме класа
new FLEXMIOR_Settings_Page();
