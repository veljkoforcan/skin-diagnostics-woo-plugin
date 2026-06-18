<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MASD_Result_Page {
	private $token_store;
	private $result_data = null;
	private $result_token = null;

	public function __construct( MASD_Result_Token_Store $token_store ) {
		$this->token_store = $token_store;
	}

	public function register() {
		add_shortcode( 'skin_diagnostics_results', array( $this, 'render_shortcode' ) );
		add_filter( 'template_include', array( $this, 'maybe_use_result_template' ), 50 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_result_assets' ), 20 );
		add_filter( 'fibofilters/request/late_init', array( $this, 'enable_fibofilters_late_init' ) );
		add_filter( 'fibofilters/request/late_init/base_products', array( $this, 'provide_fibofilters_base_products' ) );
		add_filter( 'fibofilters/config/products_loop_selectors', array( $this, 'provide_fibofilters_loop_selectors' ), PHP_INT_MAX );
		add_filter( 'fibofilters/config/single_products_fetch_url', array( $this, 'provide_fibofilters_fetch_url' ) );
		add_filter( 'fibofilters/request/get_single_product_ids', array( $this, 'restrict_fibofilters_product_ids' ), PHP_INT_MAX );
	}

	public function render_shortcode() {
		$token = isset( $_GET['sd_result'] ) ? sanitize_text_field( wp_unslash( $_GET['sd_result'] ) ) : '';
		$data  = $this->token_store->get( $token );

		if ( ! $data ) {
			return '<div class="masd-results masd-results--expired">' . esc_html__( 'Rezultat nije pronađen ili je istekao. Molimo popunite upitnik ponovo.', 'multiactiv-skin-diagnostics' ) . '</div>';
		}

		$renderer = new MASD_WooCommerce_Loop_Renderer();

		return $renderer->render( isset( $data['product_ids'] ) ? $data['product_ids'] : array(), isset( $data['settings'] ) ? $data['settings'] : array() );
	}

	/**
	 * Use a full shop-like template for tokenized result URLs.
	 *
	 * @param string $template Current template path.
	 * @return string
	 */
	public function maybe_use_result_template( $template ) {
		if ( ! $this->is_result_request() ) {
			return $template;
		}

		$GLOBALS['masd_result_template_data'] = $this->get_result_data();

		return MASD_PLUGIN_DIR . 'templates/frontend/results-page.php';
	}

	/**
	 * Enqueue assets needed when result page is rendered outside shortcode content.
	 */
	public function enqueue_result_assets() {
		if ( ! $this->is_result_request() ) {
			return;
		}

		wp_enqueue_style( 'masd-frontend' );

		$child_grid_script = trailingslashit( get_stylesheet_directory() ) . 'assets/js/woo-shop-fibofilters.js';

		if ( file_exists( $child_grid_script ) ) {
			wp_enqueue_script(
				'multiact-woo-shop-fibofilters',
				trailingslashit( get_stylesheet_directory_uri() ) . 'assets/js/woo-shop-fibofilters.js',
				array(),
				filemtime( $child_grid_script ),
				true
			);
		}
	}

	/**
	 * Enable FiboFilters custom-page mode only for valid diagnostics result requests.
	 *
	 * @param bool $enabled Current late-init flag.
	 * @return bool
	 */
	public function enable_fibofilters_late_init( $enabled ) {
		if ( ! $this->has_valid_result_data() ) {
			return $enabled;
		}

		return true;
	}

	/**
	 * Provide the recommended product subset to FiboFilters.
	 *
	 * @param array $products Current late-init product list.
	 * @return array
	 */
	public function provide_fibofilters_base_products( $products ) {
		$product_ids = $this->get_result_product_ids();

		return ! empty( $product_ids ) ? $product_ids : $products;
	}

	/**
	 * Point FiboFilters at the Luchiana/WooCommerce product list on result pages.
	 *
	 * @param array $selectors Current loop selectors.
	 * @return array
	 */
	public function provide_fibofilters_loop_selectors( $selectors ) {
		if ( ! $this->has_valid_result_data() ) {
			return $selectors;
		}

		return array( '.c-product-grid__list' );
	}

	/**
	 * Keep FiboFilters product fetches on the current tokenized result URL.
	 *
	 * @param string $url Current fetch URL.
	 * @return string
	 */
	public function provide_fibofilters_fetch_url( $url ) {
		if ( ! $this->has_valid_result_data() ) {
			return $url;
		}

		return $this->get_current_result_url();
	}

	/**
	 * Ensure FiboFilters can never fetch products outside the recommendation token.
	 *
	 * @param array $ids Product IDs requested by FiboFilters.
	 * @return array
	 */
	public function restrict_fibofilters_product_ids( $ids ) {
		$product_ids = $this->get_result_product_ids();

		if ( empty( $product_ids ) ) {
			return $ids;
		}

		$allowed = array_fill_keys( $product_ids, true );
		$ids     = array_values( array_filter( array_map( 'absint', (array) $ids ) ) );

		return array_values(
			array_filter(
				$ids,
				function ( $id ) use ( $allowed ) {
					return isset( $allowed[ $id ] );
				}
			)
		);
	}

	/**
	 * Whether current request is a tokenized diagnostics result page.
	 *
	 * @return bool
	 */
	private function is_result_request() {
		return ! is_admin() && isset( $_GET['sd_result'] );
	}

	/**
	 * Read and validate current result token payload.
	 *
	 * @return array|null
	 */
	private function get_result_data() {
		if ( null !== $this->result_data ) {
			return $this->result_data;
		}

		$token = $this->get_result_token();

		$this->result_data = $this->token_store->get( $token );

		return $this->result_data;
	}

	/**
	 * Read current result token.
	 *
	 * @return string
	 */
	private function get_result_token() {
		if ( null !== $this->result_token ) {
			return $this->result_token;
		}

		$this->result_token = isset( $_GET['sd_result'] ) ? sanitize_text_field( wp_unslash( $_GET['sd_result'] ) ) : '';

		return $this->result_token;
	}

	/**
	 * Check whether current request has a valid diagnostics result payload.
	 *
	 * @return bool
	 */
	private function has_valid_result_data() {
		return $this->is_result_request() && is_array( $this->get_result_data() );
	}

	/**
	 * Get sanitized recommended product IDs from the current result token.
	 *
	 * @return array
	 */
	private function get_result_product_ids() {
		$data = $this->get_result_data();

		if ( empty( $data['product_ids'] ) || ! is_array( $data['product_ids'] ) ) {
			return array();
		}

		return array_values( array_filter( array_map( 'absint', $data['product_ids'] ) ) );
	}

	/**
	 * Build the current tokenized result URL for FiboFilters product requests.
	 *
	 * @return string
	 */
	private function get_current_result_url() {
		$token = $this->get_result_token();
		$url   = home_url( '/diagnostika-koze/rezultati/' );

		if ( ! empty( $_SERVER['REQUEST_URI'] ) ) {
			$url = home_url( strtok( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '?' ) );
		}

		return add_query_arg( 'sd_result', $token, $url );
	}
}
