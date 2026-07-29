<?php
/**
 * The plugin bootstrap file
 *
 * @link              zypento.com
 * @since             1.0.0
 * @package           zypento
 *
 * @wordpress-plugin
 * Plugin Name:       Zypento Quick View for WooCommerce
 * Plugin URI:        http://zypento.com
 * Description:       Integration for Agilecrm and Contact Form 7, Ninja Forms.
 * Version:           1.0.3
 * Author:            Zypento
 * Author URI:        https://zypento.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       zypento-quick-view-for-woocommerce
 * Domain Path:       /languages
 * Requires Plugins: woocommerce
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Autoloader
 */
require_once 'vendor/autoload.php';

/**
 * Currently plugin version.
 * Start at version 1.0.0 and use SemVer - https://semver.org
 * Rename this for your plugin and update it as you release new versions.
 */
define( 'ZYPENTO_QUICK_VIEW_WOO_NAME', 'zypento-quick-view-for-woocommerce' );
define( 'ZYPENTO_QUICK_VIEW_WOO_VERSION', '1.0.0' );
define( 'ZYPENTO_QUICK_VIEW_WOO_NAMESPACE', 'zypento-quick-view-for-woocommerce/v1' );
define( 'ZYPENTO_QUICK_VIEW_WOO_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'ZYPENTO_QUICK_VIEW_WOO_PLUGIN_URL', plugins_url( '', __FILE__ ) );
define( 'ZYPENTO_QUICK_VIEW_WOO_PLUGIN_FILE', __FILE__ );

$zypento_quick_view_woo_objects = array();

register_activation_hook(
	__FILE__,
	function() {
		\Zypento_Quick_View_Woo\Plugin::activate();
	}
);
register_deactivation_hook(
	__FILE__,
	function() {
		\Zypento_Quick_View_Woo\Plugin::deactivate();
	}
);

/**
 * Begins execution of the plugin.
 */
new \Zypento_Quick_View_Woo\Plugin();

