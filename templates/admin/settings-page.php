<?php
/**
 * Questionnaire admin screen.
 *
 * @package MultiactivSkinDiagnostics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$admin_data = array(
	'questionnaire' => $questionnaire,
	'categories'    => array_map(
		function ( $term ) {
			return array(
				'id'   => absint( $term->term_id ),
				'name' => $term->name,
			);
		},
		$categories
	),
	'attributes'    => array_map(
		function ( $attribute ) {
			return array(
				'taxonomy' => $attribute['taxonomy'],
				'label'    => $attribute['label'],
				'terms'    => array_map(
					function ( $term ) {
						return array(
							'id'   => absint( $term->term_id ),
							'name' => $term->name,
						);
					},
					$attribute['terms']
				),
			);
		},
		$attributes
	),
	'i18n'          => array(
		'question'       => __( 'Pitanje', 'multiactiv-skin-diagnostics' ),
		'answer'         => __( 'Odgovor', 'multiactiv-skin-diagnostics' ),
		'addQuestion'    => __( 'Dodaj pitanje', 'multiactiv-skin-diagnostics' ),
		'addAnswer'      => __( 'Dodaj odgovor', 'multiactiv-skin-diagnostics' ),
		'deleteQuestion' => __( 'Obriši pitanje', 'multiactiv-skin-diagnostics' ),
		'deleteAnswer'   => __( 'Obriši odgovor', 'multiactiv-skin-diagnostics' ),
	),
);
?>

<div class="wrap masd-admin">
	<h1><?php esc_html_e( 'Dijagnostika kože', 'multiactiv-skin-diagnostics' ); ?></h1>

	<?php if ( isset( $_GET['masd_saved'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Upitnik je sačuvan.', 'multiactiv-skin-diagnostics' ); ?></p></div>
	<?php endif; ?>

	<?php if ( isset( $_GET['masd_error'] ) ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Upitnik nije sačuvan. Proverite podatke i pokušajte ponovo.', 'multiactiv-skin-diagnostics' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="masd-admin-form">
		<?php wp_nonce_field( 'masd_save_questionnaire' ); ?>
		<input type="hidden" name="action" value="masd_save_questionnaire">
		<input type="hidden" name="masd_questionnaire_json" id="masd-questionnaire-json" value="">

		<div class="masd-admin__layout">
			<div class="masd-admin__main">
				<div class="masd-card">
					<div class="masd-card__header">
						<h2><?php esc_html_e( 'Upitnik', 'multiactiv-skin-diagnostics' ); ?></h2>
						<button type="button" class="button button-primary" data-masd-add-question><?php esc_html_e( 'Dodaj pitanje', 'multiactiv-skin-diagnostics' ); ?></button>
					</div>
					<p class="description"><?php esc_html_e( 'Uredite pitanja, odgovore i pravila za preporuke. Redosled menjate dugmadima gore/dole.', 'multiactiv-skin-diagnostics' ); ?></p>
					<div id="masd-questions"></div>
				</div>
			</div>

			<div class="masd-admin__side">
				<div class="masd-card">
					<h2><?php esc_html_e( 'Podešavanja rezultata', 'multiactiv-skin-diagnostics' ); ?></h2>
					<div id="masd-settings"></div>
				</div>

				<div class="masd-card">
					<h2><?php esc_html_e( 'Kratki kodovi', 'multiactiv-skin-diagnostics' ); ?></h2>
					<p><code>[skin_diagnostics]</code></p>
					<p><code>[skin_diagnostics_results]</code></p>
				</div>

				<?php submit_button( __( 'Sačuvaj upitnik', 'multiactiv-skin-diagnostics' ), 'primary large', 'submit', false ); ?>
			</div>
		</div>
	</form>
</div>

<script>
	window.MASDAdminData = <?php echo wp_json_encode( $admin_data ); ?>;
</script>
