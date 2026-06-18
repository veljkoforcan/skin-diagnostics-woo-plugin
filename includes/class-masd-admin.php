<?php
/**
 * Admin UI.
 *
 * @package MultiactivSkinDiagnostics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MASD_Admin {
	private $repository;
	private $sanitizer;
	private $taxonomy_provider;

	public function __construct( MASD_Questionnaire_Repository $repository, MASD_Questionnaire_Sanitizer $sanitizer, MASD_Taxonomy_Provider $taxonomy_provider ) {
		$this->repository        = $repository;
		$this->sanitizer         = $sanitizer;
		$this->taxonomy_provider = $taxonomy_provider;
	}

	public function register() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_masd_save_questionnaire', array( $this, 'save_questionnaire' ) );
	}

	public function register_menu() {
		add_menu_page(
			__( 'Dijagnostika kože', 'multiactiv-skin-diagnostics' ),
			__( 'Dijagnostika kože', 'multiactiv-skin-diagnostics' ),
			'manage_woocommerce',
			'masd-questionnaire',
			array( $this, 'render_page' ),
			'dashicons-clipboard',
			56
		);
	}

	public function enqueue_assets( $hook ) {
		if ( 'toplevel_page_masd-questionnaire' !== $hook ) {
			return;
		}

		$this->enqueue_selectwoo_assets();
		wp_enqueue_style( 'masd-admin', MASD_PLUGIN_URL . 'assets/css/admin.css', array(), MASD_VERSION );
		wp_enqueue_script( 'masd-admin', MASD_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery' ), MASD_VERSION, true );
	}

	private function enqueue_selectwoo_assets() {
		$woocommerce_version = defined( 'WC_VERSION' ) ? WC_VERSION : MASD_VERSION;

		if ( ! wp_script_is( 'selectWoo', 'registered' ) && function_exists( 'WC' ) ) {
			wp_register_script(
				'selectWoo',
				WC()->plugin_url() . '/assets/js/selectWoo/selectWoo.full.min.js',
				array( 'jquery' ),
				$woocommerce_version,
				true
			);
		}

		if ( wp_script_is( 'selectWoo', 'registered' ) ) {
			wp_enqueue_script( 'selectWoo' );
		}

		if ( ! wp_style_is( 'woocommerce_admin_styles', 'registered' ) && function_exists( 'WC' ) ) {
			wp_register_style(
				'woocommerce_admin_styles',
				WC()->plugin_url() . '/assets/css/admin.css',
				array(),
				$woocommerce_version
			);
		}

		if ( wp_style_is( 'woocommerce_admin_styles', 'registered' ) ) {
			wp_enqueue_style( 'woocommerce_admin_styles' );
		}
	}

	public function render_page() {
		$questionnaire = $this->repository->get_questionnaire();
		$categories    = $this->taxonomy_provider->get_product_categories();
		$attributes    = $this->taxonomy_provider->get_attribute_taxonomies();

		include MASD_PLUGIN_DIR . 'templates/admin/settings-page.php';
	}

	public function save_questionnaire() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Nemate dozvolu za uređivanje dijagnostike.', 'multiactiv-skin-diagnostics' ) );
		}

		check_admin_referer( 'masd_save_questionnaire' );

		$raw_json = isset( $_POST['masd_questionnaire_json'] ) ? wp_unslash( $_POST['masd_questionnaire_json'] ) : '';
		$decoded  = json_decode( $raw_json, true );

		if ( ! is_array( $decoded ) ) {
			wp_safe_redirect( add_query_arg( 'masd_error', 'invalid_json', wp_get_referer() ) );
			exit;
		}

		$sanitized = $this->sanitizer->sanitize( $decoded );
		$this->repository->save_questionnaire( $sanitized );

		wp_safe_redirect( add_query_arg( 'masd_saved', '1', wp_get_referer() ) );
		exit;
	}
}
