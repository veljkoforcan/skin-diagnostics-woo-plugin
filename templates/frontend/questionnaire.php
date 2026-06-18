<?php
/**
 * Frontend questionnaire template.
 *
 * @package MultiactivSkinDiagnostics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$questions = isset( $questionnaire['questions'] ) && is_array( $questionnaire['questions'] ) ? $questionnaire['questions'] : array();
$questions = array_values(
	array_filter(
		$questions,
		function ( $question ) {
			if ( empty( $question['enabled'] ) || empty( $question['answers'] ) ) {
				return false;
			}

			foreach ( $question['answers'] as $answer ) {
				if ( ! empty( $answer['enabled'] ) ) {
					return true;
				}
			}

			return false;
		}
	)
);

$settings          = isset( $questionnaire['settings'] ) && is_array( $questionnaire['settings'] ) ? $questionnaire['settings'] : array();
$intro_title       = ! empty( $settings['intro_title'] ) ? $settings['intro_title'] : __( 'ONLINE TEST', 'multiactiv-skin-diagnostics' );
$intro_description = ! empty( $settings['intro_description'] ) ? $settings['intro_description'] : __( 'Odgovorite na nekoliko kratkih pitanja i dobijte personalizovane preporuke proizvoda za vašu kožu.', 'multiactiv-skin-diagnostics' );
$intro_button_text = ! empty( $settings['intro_button_text'] ) ? $settings['intro_button_text'] : __( 'Start', 'multiactiv-skin-diagnostics' );
?>

<div class="masd-questionnaire" data-masd-questionnaire>
	<?php if ( empty( $questions ) ) : ?>
		<p class="masd-questionnaire__empty"><?php esc_html_e( 'Upitnik trenutno nema aktivnih pitanja.', 'multiactiv-skin-diagnostics' ); ?></p>
	<?php else : ?>
		<section class="masd-questionnaire__intro is-active" data-masd-intro>
			<h2 class="masd-questionnaire__intro-title"><?php echo esc_html( $intro_title ); ?></h2>
			<p class="masd-questionnaire__intro-text"><?php echo esc_html( $intro_description ); ?></p>
			<button type="button" class="button masd-button masd-button--start" data-masd-start><?php echo esc_html( $intro_button_text ); ?></button>
		</section>

		<div class="masd-questionnaire__flow" data-masd-flow hidden>
			<div class="masd-questionnaire__progress" data-masd-progress hidden>
				<div class="masd-questionnaire__progress-text">
					<?php esc_html_e( 'Korak', 'multiactiv-skin-diagnostics' ); ?>
					<span data-masd-progress-current>1</span>
					<?php esc_html_e( 'od', 'multiactiv-skin-diagnostics' ); ?>
					<span><?php echo esc_html( count( $questions ) ); ?></span>
				</div>
				<div class="masd-questionnaire__progress-track" aria-hidden="true">
					<span class="masd-questionnaire__progress-bar" data-masd-progress-bar style="width: 0%;"></span>
				</div>
			</div>

			<div class="masd-questionnaire__steps">
				<?php foreach ( $questions as $question ) : ?>
					<?php $question_description = isset( $question['description'] ) ? trim( $question['description'] ) : ''; ?>
					<section
						class="masd-questionnaire__step"
						data-masd-step
						data-question-id="<?php echo esc_attr( $question['id'] ); ?>"
						data-question-type="<?php echo esc_attr( isset( $question['type'] ) ? $question['type'] : 'single' ); ?>"
					>
						<h3 class="masd-questionnaire__question"><?php echo esc_html( $question['text'] ); ?></h3>
						<?php if ( '' !== $question_description ) : ?>
							<p class="masd-questionnaire__question-description"><?php echo esc_html( $question_description ); ?></p>
						<?php endif; ?>

						<div class="masd-questionnaire__answers">
							<?php foreach ( $question['answers'] as $answer ) : ?>
								<?php if ( empty( $answer['enabled'] ) ) : ?>
									<?php continue; ?>
								<?php endif; ?>
								<button
									type="button"
									class="masd-answer-card"
									data-masd-answer
									data-answer-id="<?php echo esc_attr( $answer['id'] ); ?>"
									aria-pressed="false"
								>
									<?php echo esc_html( $answer['text'] ); ?>
								</button>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endforeach; ?>
			</div>

			<div class="masd-questionnaire__message" data-masd-message aria-live="polite"></div>

			<div class="masd-questionnaire__actions">
				<button type="button" class="button masd-button masd-button--back" data-masd-back hidden><?php esc_html_e( 'Nazad', 'multiactiv-skin-diagnostics' ); ?></button>
				<button type="button" class="button masd-button masd-button--next" data-masd-next hidden disabled><?php esc_html_e( 'Dalje', 'multiactiv-skin-diagnostics' ); ?></button>
				<button type="button" class="button masd-button masd-button--submit" data-masd-submit hidden disabled><?php esc_html_e( 'Prikazi rezultate', 'multiactiv-skin-diagnostics' ); ?></button>
			</div>
		</div>
	<?php endif; ?>
</div>
