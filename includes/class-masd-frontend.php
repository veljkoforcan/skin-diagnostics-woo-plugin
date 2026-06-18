<?php
/**
 * Frontend questionnaire.
 *
 * @package MultiactivSkinDiagnostics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MASD_Frontend {
	private $repository;

	public function __construct( MASD_Questionnaire_Repository $repository ) {
		$this->repository = $repository;
	}

	public function register() {
		add_shortcode( 'skin_diagnostics', array( $this, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	public function register_assets() {
		wp_register_style( 'masd-frontend', MASD_PLUGIN_URL . 'assets/css/frontend.css', array(), MASD_VERSION );
		wp_register_script( 'masd-frontend', MASD_PLUGIN_URL . 'assets/js/frontend.js', array(), MASD_VERSION, true );
	}

	public function render_shortcode() {
		wp_enqueue_style( 'masd-frontend' );
		wp_enqueue_script( 'masd-frontend' );

		wp_localize_script(
			'masd-frontend',
			'MASD',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'masd_submit_answers' ),
				'i18n'    => array(
					'chooseAnswer' => __( 'Izaberite odgovor prije nastavka.', 'multiactiv-skin-diagnostics' ),
					'error'        => __( 'Doslo je do greske. Pokusajte ponovo.', 'multiactiv-skin-diagnostics' ),
				),
			)
		);

		$questionnaire = $this->repository->get_questionnaire();

		ob_start();
		include MASD_PLUGIN_DIR . 'templates/frontend/questionnaire.php';
		return ob_get_clean();
	}
}
