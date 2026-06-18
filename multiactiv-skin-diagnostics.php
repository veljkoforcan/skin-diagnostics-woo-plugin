<?php
/**
 * Plugin Name: Multiactiv Skin Diagnostics
 * Description: Skin diagnostics questionnaire with WooCommerce product recommendations.
 * Version: 0.1.0
 * Author: Alta Solutions
 * Text Domain: multiactiv-skin-diagnostics
 * Requires Plugins: woocommerce
 *
 * @package MultiactivSkinDiagnostics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MASD_VERSION', '0.1.0' );
define( 'MASD_PLUGIN_FILE', __FILE__ );
define( 'MASD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MASD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MASD_OPTION_KEY', 'masd_questionnaire' );

require_once MASD_PLUGIN_DIR . 'includes/class-masd-plugin.php';

add_action( 'plugins_loaded', array( 'MASD_Plugin', 'init' ) );
