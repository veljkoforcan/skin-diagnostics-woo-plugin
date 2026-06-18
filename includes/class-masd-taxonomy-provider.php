<?php
/**
 * WooCommerce taxonomy helpers.
 *
 * @package MultiactivSkinDiagnostics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides product categories and attribute terms.
 */
class MASD_Taxonomy_Provider {
	/**
	 * Get product categories.
	 *
	 * @return array
	 */
	public function get_product_categories() {
		if ( ! taxonomy_exists( 'product_cat' ) ) {
			return array();
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);

		return is_wp_error( $terms ) ? array() : $terms;
	}

	/**
	 * Get WooCommerce product attribute taxonomies with terms.
	 *
	 * @return array
	 */
	public function get_attribute_taxonomies() {
		if ( ! function_exists( 'wc_get_attribute_taxonomies' ) || ! function_exists( 'wc_attribute_taxonomy_name' ) ) {
			return array();
		}

		$attributes = array();

		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );

			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}

			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
				)
			);

			$attributes[] = array(
				'taxonomy' => $taxonomy,
				'label'    => $attribute->attribute_label ? $attribute->attribute_label : $attribute->attribute_name,
				'terms'    => is_wp_error( $terms ) ? array() : $terms,
			);
		}

		return $attributes;
	}
}
