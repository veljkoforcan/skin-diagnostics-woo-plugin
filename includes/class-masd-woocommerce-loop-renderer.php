<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MASD_WooCommerce_Loop_Renderer {
	public function render( array $product_ids, array $settings ) {
		if ( ! MASD_Plugin::is_woocommerce_available() ) {
			return '<div class="masd-results">' . esc_html__( 'WooCommerce nije aktivan.', 'multiactiv-skin-diagnostics' ) . '</div>';
		}

		$product_ids = array_values( array_filter( array_map( 'absint', $product_ids ) ) );
		$empty       = isset( $settings['empty_result_message'] ) ? $settings['empty_result_message'] : '';

		ob_start();

		echo '<div class="masd-results">';

		if ( empty( $product_ids ) ) {
			echo '<p class="masd-results__empty">' . esc_html( $empty ? $empty : __( 'Nema preporučenih proizvoda.', 'multiactiv-skin-diagnostics' ) ) . '</p>';
			echo '</div>';
			return ob_get_clean();
		}

		$query = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'post__in'       => $product_ids,
				'orderby'        => 'post__in',
				'posts_per_page' => count( $product_ids ),
			)
		);

		if ( $query->have_posts() ) {
			$layout_context = $this->get_layout_context();

			$this->apply_display_hooks( $settings );
			$this->prepare_theme_loop_layout( $layout_context );

			if ( function_exists( 'wc_set_loop_prop' ) ) {
				wc_set_loop_prop( 'name', 'masd_results' );
				wc_set_loop_prop( 'is_shortcode', true );
				wc_set_loop_prop( 'total', $query->post_count );
				wc_set_loop_prop( 'total_pages', 1 );
				wc_set_loop_prop( 'per_page', $query->post_count );
				wc_set_loop_prop( 'current_page', 1 );
				wc_set_loop_prop( 'columns', $this->get_loop_columns() );
			}

			$this->render_shop_section_start( $layout_context );
			$this->render_shop_controls( $layout_context );
			echo '<div class="c-product-grid masd-results__grid">';
			woocommerce_product_loop_start();

			while ( $query->have_posts() ) {
				$query->the_post();
				do_action( 'woocommerce_shop_loop' );
				wc_get_template_part( 'content', 'product' );
			}

			woocommerce_product_loop_end();
			echo '</div>';
			$this->render_shop_section_end();

			wp_reset_postdata();

			if ( function_exists( 'wc_reset_loop' ) ) {
				wc_reset_loop();
			}

			$this->restore_display_hooks( $settings );
		} else {
			echo '<p class="masd-results__empty">' . esc_html( $empty ? $empty : __( 'Nema preporučenih proizvoda.', 'multiactiv-skin-diagnostics' ) ) . '</p>';
		}

		echo '</div>';

		return ob_get_clean();
	}

	/**
	 * Get shop-like layout context with WooCommerce-safe fallbacks.
	 *
	 * @return array
	 */
	private function get_layout_context() {
		$has_luchiana       = $this->is_luchiana_available();
		$with_sidebar       = false;
		$with_filter        = false;
		$with_filter_desktop = false;

		if ( $has_luchiana ) {
			$with_sidebar        = (bool) ideapark_mod( 'shop_sidebar' ) && is_active_sidebar( 'shop-sidebar' );
			$with_filter_desktop = ! ideapark_mod( 'shop_sidebar' ) && is_active_sidebar( 'shop-sidebar' );
			$with_filter         = is_active_sidebar( 'filter-sidebar' ) || ( ideapark_mod( 'single_sidebar' ) && is_active_sidebar( 'shop-sidebar' ) );
		}

		return array(
			'has_luchiana'        => $has_luchiana,
			'with_sidebar'        => $with_sidebar,
			'with_filter'         => $with_filter,
			'with_filter_desktop' => $with_filter_desktop,
		);
	}

	/**
	 * Check whether the active theme exposes Luchiana layout helpers.
	 *
	 * @return bool
	 */
	private function is_luchiana_available() {
		return function_exists( 'ideapark_mod' ) && function_exists( 'ideapark_mod_set_temp' );
	}

	/**
	 * Prepare the active theme shop-loop layout when Luchiana is available.
	 *
	 * @param array $context Layout context.
	 */
	private function prepare_theme_loop_layout( array $context ) {
		if ( empty( $context['has_luchiana'] ) ) {
			return;
		}

		ideapark_mod_set_temp( '_with_sidebar', ! empty( $context['with_sidebar'] ) );
		ideapark_mod_set_temp( '_with_filter_desktop', ! empty( $context['with_filter_desktop'] ) );
		ideapark_mod_set_temp( '_with_filter', ! empty( $context['with_filter'] ) );

		$layout = ideapark_mod( 'product_grid_layout' );

		if ( '3-per-row' === $layout && ideapark_mod( '_with_sidebar' ) ) {
			$layout = '4-per-row';
		}

		if ( ! $layout ) {
			return;
		}

		$layout_class = 'c-product-grid__item--' . $layout;

		if ( ! empty( $context['with_sidebar'] ) ) {
			$layout_class = 'c-product-grid__item--sidebar ' . $layout_class;
		}

		if ( 'compact' !== $layout ) {
			$mobile_class  = function_exists( 'ideapark_grid_class_mobile' ) ? ideapark_grid_class_mobile( $layout ) : '';
			$button_visibility = ideapark_mod( 'atc_button_visibility' );
			$layout_class     .= ' c-product-grid__item--normal c-product-grid__item--' . $button_visibility . $mobile_class;
		}

		ideapark_mod_set_temp( '_product_layout', $layout );
		ideapark_mod_set_temp( '_product_layout_class', $layout_class );
	}

	/**
	 * Render a shop-like wrapper. Luchiana classes are harmless when another theme is active.
	 *
	 * @param array $context Layout context.
	 */
	private function render_shop_section_start( array $context ) {
		$section_class = 'c-shop-archive-section l-section l-section--container l-section--top-margin l-section--bottom-margin masd-results__shop-section';
		if ( ! empty( $context['with_sidebar'] ) ) {
			$section_class .= ' l-section--with-sidebar';
		}

		echo '<div class="' . esc_attr( $section_class ) . '">';

		if ( ! empty( $context['has_luchiana'] ) && ( ! empty( $context['with_sidebar'] ) || ! empty( $context['with_filter'] ) || ! empty( $context['with_filter_desktop'] ) ) ) {
			echo '<div class="l-section__sidebar">';
			do_action( 'woocommerce_sidebar' );
			echo '</div>';
		}

		$content_class = 'l-section__content';
		if ( ! empty( $context['with_sidebar'] ) ) {
			$content_class .= ' l-section__content--with-sidebar';
		}

		$inner_class = '';

		if (
			! empty( $context['has_luchiana'] )
			&& ! empty( $context['with_sidebar'] )
			&& function_exists( 'ideapark_mod' )
			&& ideapark_mod( 'sticky_sidebar' )
		) {
			$inner_class = 'js-sticky-sidebar-nearby';
		}

		echo '<div class="' . esc_attr( $content_class ) . '">';
		echo $inner_class ? '<div class="' . esc_attr( $inner_class ) . '">' : '<div>';
	}

	/**
	 * Render the same non-card shop controls that Luchiana/FiboFilters use above archives.
	 *
	 * @param array $context Layout context.
	 */
	private function render_shop_controls( array $context ) {
		if ( ! empty( $context['has_luchiana'] ) ) {
			wc_get_template( 'global/ordering.php' );
		} else {
			woocommerce_result_count();
			woocommerce_catalog_ordering();
		}

		do_action( 'fibofilters/front/display_horizontal_filters_placeholder' );
		do_action( 'fibofilters/front/display_mobile_filters_placeholder' );
		do_action( 'fibofilters/front/display_applied_filters_placeholder' );
	}

	/**
	 * Render closing wrappers for the shop-like section.
	 */
	private function render_shop_section_end() {
		echo '</div>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Get WooCommerce loop columns without hardcoding a product-card layout.
	 *
	 * @return int
	 */
	private function get_loop_columns() {
		$columns = function_exists( 'wc_get_default_products_per_row' ) ? wc_get_default_products_per_row() : 4;

		return max( 1, absint( apply_filters( 'loop_shop_columns', $columns ) ) );
	}

	/**
	 * Apply optional WooCommerce display settings through hooks.
	 *
	 * @param array $settings Result display settings.
	 */
	private function apply_display_hooks( array $settings ) {
		if ( isset( $settings['show_price'] ) && ! $settings['show_price'] ) {
			remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
		}

		if ( empty( $settings['show_add_to_cart'] ) ) {
			remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
		}
	}

	/**
	 * Restore WooCommerce display hooks after rendering.
	 *
	 * @param array $settings Result display settings.
	 */
	private function restore_display_hooks( array $settings ) {
		if ( isset( $settings['show_price'] ) && ! $settings['show_price'] ) {
			add_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
		}

		if ( empty( $settings['show_add_to_cart'] ) ) {
			add_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
		}
	}
}
