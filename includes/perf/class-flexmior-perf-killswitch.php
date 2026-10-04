<?php
/**
 * Health & Load Guard — recovery kill-switch installer.
 *
 * Writes a small, self-contained must-use plugin to wp-content/mu-plugins/. That
 * file loads before ordinary plugins and removes any plugin on the quarantine
 * list from the active set before it can run. This is the only way to keep a
 * plugin that crashes the site from loading on the very next request — by the
 * time a normal plugin runs, the crashing one has already run.
 *
 * The mu-plugin depends on nothing from ShopBoost: it reads one option and
 * filters the active-plugins list. It keeps working even if ShopBoost itself is
 * removed, and it does nothing at all while the quarantine list is empty.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kill-switch installer.
 */
class Flexmior_Perf_Killswitch {

	/**
	 * Basename of the mu-plugin file.
	 */
	const FILE = 'flexmior-load-guard.php';

	/**
	 * The mu-plugins directory path.
	 *
	 * @return string
	 */
	public static function dir() {
		if ( defined( 'WPMU_PLUGIN_DIR' ) ) {
			return WPMU_PLUGIN_DIR;
		}
		return WP_CONTENT_DIR . '/mu-plugins';
	}

	/**
	 * Full path of the mu-plugin file.
	 *
	 * @return string
	 */
	public static function path() {
		return self::dir() . '/' . self::FILE;
	}

	/**
	 * Whether the recovery guard is installed.
	 *
	 * @return bool
	 */
	public static function is_installed() {
		return file_exists( self::path() );
	}

	/**
	 * Install (or refresh) the mu-plugin.
	 *
	 * @return true|WP_Error
	 */
	public static function install() {
		$dir = self::dir();
		if ( ! is_dir( $dir ) ) {
			if ( ! wp_mkdir_p( $dir ) ) {
				return new WP_Error( 'mkdir', __( 'Could not create the mu-plugins folder. Create wp-content/mu-plugins and try again, or ask your host.', 'flexible-minimum-order' ) );
			}
		}
		if ( ! wp_is_writable( $dir ) ) {
			return new WP_Error( 'writable', __( 'The mu-plugins folder is not writable. Adjust its permissions or ask your host, then try again.', 'flexible-minimum-order' ) );
		}

		$written = file_put_contents( self::path(), self::template() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		if ( false === $written ) {
			return new WP_Error( 'write', __( 'Could not write the recovery guard file.', 'flexible-minimum-order' ) );
		}
		return true;
	}

	/**
	 * Remove the mu-plugin.
	 *
	 * @return bool
	 */
	public static function remove() {
		if ( ! self::is_installed() ) {
			return true;
		}
		wp_delete_file( self::path() );
		return ! file_exists( self::path() );
	}

	/**
	 * The contents of the mu-plugin. Deliberately dependency-free.
	 *
	 * @return string
	 */
	private static function template() {
		return <<<'PHP'
<?php
/**
 * Plugin Name: ShopBoost Load Guard (recovery)
 * Description: Keeps plugins that ShopBoost has quarantined from loading, so a site under strain recovers on the next request. Managed from ShopBoost → Health & Load. Safe to delete to turn it off.
 * Version: 1.0
 * Author: ShopBoost
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Strip quarantined plugins from the active list before they load.
 *
 * @param mixed $active Active plugins.
 * @return mixed
 */
function flexmior_load_guard_filter( $active ) {
	if ( ! is_array( $active ) ) {
		return $active;
	}
	$quarantine = get_option( 'flexmior_perf_quarantine', array() );
	if ( empty( $quarantine ) || ! is_array( $quarantine ) ) {
		return $active;
	}
	return array_values( array_diff( $active, $quarantine ) );
}
add_filter( 'option_active_plugins', 'flexmior_load_guard_filter' );

/**
 * Same, for network-activated plugins (key => timestamp map).
 *
 * @param mixed $active Sitewide plugins.
 * @return mixed
 */
function flexmior_load_guard_filter_network( $active ) {
	if ( ! is_array( $active ) ) {
		return $active;
	}
	$quarantine = get_option( 'flexmior_perf_quarantine', array() );
	if ( empty( $quarantine ) || ! is_array( $quarantine ) ) {
		return $active;
	}
	foreach ( $quarantine as $file ) {
		unset( $active[ $file ] );
	}
	return $active;
}
add_filter( 'site_option_active_sitewide_plugins', 'flexmior_load_guard_filter_network' );

/**
 * Tell the admin which plugins are being held down and where to manage it.
 */
function flexmior_load_guard_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$quarantine = get_option( 'flexmior_perf_quarantine', array() );
	if ( empty( $quarantine ) || ! is_array( $quarantine ) ) {
		return;
	}
	$names = array();
	foreach ( $quarantine as $file ) {
		$names[] = esc_html( strtok( (string) $file, '/' ) );
	}
	$url = admin_url( 'admin.php?page=flexible-minimum-order-health' );
	echo '<div class="notice notice-error"><p><strong>ShopBoost Load Guard:</strong> '
		. 'these plugins are held offline to keep the site up — '
		. implode( ', ', $names )
		. '. <a href="' . esc_url( $url ) . '">Manage</a></p></div>';
}
add_action( 'admin_notices', 'flexmior_load_guard_notice' );
add_action( 'network_admin_notices', 'flexmior_load_guard_notice' );
PHP;
	}
}
