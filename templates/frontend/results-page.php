<?php
/**
 * Full page diagnostics result template.
 *
 * @package MultiactivSkinDiagnostics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$data = isset( $GLOBALS['masd_result_template_data'] ) && is_array( $GLOBALS['masd_result_template_data'] ) ? $GLOBALS['masd_result_template_data'] : null;

$render_result_title = static function ( $title ) {
	$title = trim( (string) $title );

	if ( '' === $title ) {
		return;
	}

	if ( function_exists( 'ideapark_get_template_part' ) ) {
		ideapark_get_template_part(
			'templates/page-header',
			array(
				'title'            => $title,
				'hide_breadcrumbs' => true,
			)
		);

		return;
	}
	?>
	<header class="l-section c-page-header c-page-header--default masd-results__page-header">
		<div class="c-page-header__wrap">
			<h1 class="c-page-header__title"><?php echo esc_html( $title ); ?></h1>
		</div>
	</header>
	<?php
};

get_header( 'shop' );

if ( $data ) {
	$renderer = new MASD_WooCommerce_Loop_Renderer();
	$settings = isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : array();

	$render_result_title( isset( $settings['result_title'] ) ? $settings['result_title'] : __( 'Vaši preporučeni proizvodi', 'multiactiv-skin-diagnostics' ) );
	do_action( 'woocommerce_before_main_content' );

	echo $renderer->render( isset( $data['product_ids'] ) ? $data['product_ids'] : array(), $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
} else {
	$render_result_title( __( 'Rezultat nije pronađen', 'multiactiv-skin-diagnostics' ) );
	do_action( 'woocommerce_before_main_content' );
	?>
	<div class="masd-results masd-results--expired l-section l-section--container l-section--top-margin l-section--bottom-margin">
		<p><?php esc_html_e( 'Rezultat nije pronađen ili je istekao. Molimo popunite upitnik ponovo.', 'multiactiv-skin-diagnostics' ); ?></p>
		<p>
			<a class="button" href="<?php echo esc_url( home_url( '/diagnostika-koze/' ) ); ?>">
				<?php esc_html_e( 'Nazad na dijagnostiku', 'multiactiv-skin-diagnostics' ); ?>
			</a>
		</p>
	</div>
	<?php
}

do_action( 'woocommerce_after_main_content' );
get_footer( 'shop' );
