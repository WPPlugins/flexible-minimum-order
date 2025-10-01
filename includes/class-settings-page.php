<?php
if ( ! defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly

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

        // Добавяме подменю "Order Progress"
        // Order Progress подменю премахнато - използваме само основните настройки
        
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
        
        // Визуални настройки
        update_option( 'flexmior_text_color', '#333333' );
        update_option( 'flexmior_background_color', '#f8f9fa' );
        update_option( 'flexmior_border_color', '#e5e7eb' );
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
                if ( isset( $_POST['flexmior_min_order_enabled'] ) ) {
                    // Това е Basic Settings форма
                $enabled = isset( $_POST['flexmior_min_order_enabled'] ) ? 1 : 0;
                $amount = isset( $_POST['flexmior_min_order_amount'] ) && $_POST['flexmior_min_order_amount'] !== '' ? (float) sanitize_text_field( wp_unslash( $_POST['flexmior_min_order_amount'] ) ) : get_option( 'flexmior_min_order_amount', 0 );
                $display_locations = isset( $_POST['flexmior_display_locations'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_display_locations'] ) ) : 'all';
                $custom_message_enabled = isset( $_POST['flexmior_custom_message_enabled'] ) ? 1 : 0;
                $message = isset( $_POST['flexmior_min_order_message_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['flexmior_min_order_message_text'] ) ) : '';
                $categories_enabled = isset( $_POST['flexmior_min_order_categories_enabled'] ) ? 1 : 0;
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
                if ( isset( $_POST['flexmior_min_order_enabled'] ) ) {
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
                    
                            
                            <div class="fmo-actions">
                                <button type="submit" name="flexmior_save_settings" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
                                <button type="submit" name="flexmior_reset_settings" class="fmo-btn fmo-btn-danger" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to reset all settings to default values? This action cannot be undone.', 'flexible-minimum-order' ) ); ?>')"><?php esc_html_e( 'Reset to Default', 'flexible-minimum-order' ); ?></button>
                            </div>
                        </form>
                        </div>
                    </div>
                    
                    <div class="fmo-settings-column fmo-visual-settings">
                        <div class="fmo-card">
                            <h2 class="fmo-card-title"><?php esc_html_e( 'Visual Settings', 'flexible-minimum-order' ); ?></h2>
                            <p class="fmo-section-subtitle"><?php esc_html_e( 'Customize the appearance of minimum order messages', 'flexible-minimum-order' ); ?></p>
                
                <form method="post" action="" class="fmo-form">
                    <?php wp_nonce_field( 'flexmior_save_settings', 'flexmior_settings_nonce' ); ?>
                    
                    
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
                    
                            <div class="fmo-actions">
                                <button type="submit" name="flexmior_save_settings" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Visual Settings', 'flexible-minimum-order' ); ?></button>
                            </div>
                        </form>
                        </div>
                    </div>
                </div>
                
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
}

// Инициализираме класа
new FLEXMIOR_Settings_Page();
