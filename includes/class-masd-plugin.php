<?php
/**
 * Main plugin bootstrap.
 *
 * @package MultiactivSkinDiagnostics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates plugin services.
 */
class MASD_Plugin {
	/**
	 * Boot the plugin.
	 */
	public static function init() {
		self::load_textdomain();
		self::load_files();
		self::register_services();
	}

	/**
	 * Load translations.
	 */
	private static function load_textdomain() {
		load_plugin_textdomain(
			'multiactiv-skin-diagnostics',
			false,
			dirname( plugin_basename( MASD_PLUGIN_FILE ) ) . '/languages'
		);
	}

	/**
	 * Include class files.
	 */
	private static function load_files() {
		$files = array(
			'includes/class-masd-questionnaire-repository.php',
			'includes/class-masd-questionnaire-sanitizer.php',
			'includes/class-masd-taxonomy-provider.php',
			'includes/class-masd-admin.php',
			'includes/class-masd-frontend.php',
			'includes/class-masd-ajax.php',
			'includes/class-masd-criteria-builder.php',
			'includes/class-masd-candidate-query.php',
			'includes/class-masd-product-scorer.php',
			'includes/class-masd-recommendation-cache.php',
			'includes/class-masd-recommendation-engine.php',
			'includes/class-masd-result-token-store.php',
			'includes/class-masd-result-page.php',
			'includes/class-masd-woocommerce-loop-renderer.php',
		);

		foreach ( $files as $file ) {
			require_once MASD_PLUGIN_DIR . $file;
		}
	}

	/**
	 * Register hooks and service instances.
	 */
	private static function register_services() {
		$repository        = new MASD_Questionnaire_Repository();
		$sanitizer         = new MASD_Questionnaire_Sanitizer();
		$taxonomy_provider = new MASD_Taxonomy_Provider();

		if ( is_admin() ) {
			$admin = new MASD_Admin( $repository, $sanitizer, $taxonomy_provider );
			$admin->register();
		}

		$token_store = new MASD_Result_Token_Store();
		$engine      = new MASD_Recommendation_Engine( $repository );

		$frontend = new MASD_Frontend( $repository );
		$frontend->register();

		$ajax = new MASD_Ajax( $repository, $engine, $token_store );
		$ajax->register();

		$result_page = new MASD_Result_Page( $token_store );
		$result_page->register();

		add_action( 'admin_notices', array( __CLASS__, 'maybe_show_woocommerce_notice' ) );
	}

	/**
	 * Whether WooCommerce is available.
	 *
	 * @return bool
	 */
	public static function is_woocommerce_available() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_products' );
	}

	/**
	 * Show a soft dependency warning in admin.
	 */
	public static function maybe_show_woocommerce_notice() {
		if ( self::is_woocommerce_available() ) {
			return;
		}

		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'Multiactiv Skin Diagnostics requires WooCommerce to generate product recommendations.', 'multiactiv-skin-diagnostics' );
		echo '</p></div>';
	}
}
