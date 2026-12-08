<?php
/**
 * [wpdesigner_lead_form] shortcode.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager\Front;

use WPDesigner\LeadManager\Form_Fields;
use WPDesigner\LeadManager\Form_Style;
use WPDesigner\LeadManager\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the enquiry form. Works anywhere shortcodes run, including the
 * Elementor "Shortcode" widget.
 */
class Shortcode {

	public const TAG = 'wpdesigner_lead_form';

	/**
	 * Instance counter for unique element IDs.
	 *
	 * @var int
	 */
	private static int $instance = 0;

	/**
	 * Hooks.
	 */
	public function init(): void {
		add_shortcode( self::TAG, array( $this, 'render' ) );
	}

	/**
	 * Render the form.
	 *
	 * @param array<string,string>|string $atts Attributes.
	 */
	public function render( $atts = array() ): string {
		$s    = Settings::all();
		$atts = shortcode_atts(
			array(
				'title'       => $s['form_title'],
				'button_text' => $s['button_label'],
				'show_title'  => 'yes',
				'show_intro'  => 'yes',
				'preset'      => '',
				'class'       => '',
			),
			is_array( $atts ) ? $atts : array(),
			self::TAG
		);

		// Per-instance color preset, e.g. [wpdesigner_lead_form preset="midnight"].
		$presets = Form_Style::presets();
		$preset  = sanitize_key( (string) $atts['preset'] );
		if ( '' !== $preset && isset( $presets[ $preset ] ) ) {
			$s = array_merge( $s, $presets[ $preset ]['colors'] );
		}

		++self::$instance;
		$uid    = 'wdlm-form-' . self::$instance;
		$fields = Form_Fields::enabled();

		wp_enqueue_style( 'wdlm-form' );
		wp_enqueue_script( 'wdlm-form' );
		static $localized = false;
		if ( ! $localized ) {
			wp_localize_script(
				'wdlm-form',
				'wdlmForm',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'i18n'    => array(
						'required' => __( 'This field is required.', 'wpdesigner-lead-manager' ),
						'email'    => __( 'Please enter a valid email address.', 'wpdesigner-lead-manager' ),
						'phone'    => __( 'Please enter a valid phone number.', 'wpdesigner-lead-manager' ),
						'number'   => __( 'Please enter a number.', 'wpdesigner-lead-manager' ),
						'url'      => __( 'Please enter a valid web address.', 'wpdesigner-lead-manager' ),
						'consent'  => __( 'Please accept the privacy consent to continue.', 'wpdesigner-lead-manager' ),
						'checkbox' => __( 'Please tick this box to continue.', 'wpdesigner-lead-manager' ),
						'sending'  => __( 'Sending…', 'wpdesigner-lead-manager' ),
						'network'  => __( 'We could not send your enquiry. Please check your connection and try again.', 'wpdesigner-lead-manager' ),
						'fix'      => __( 'Please correct the highlighted fields.', 'wpdesigner-lead-manager' ),
					),
				)
			);
			$localized = true;
		}

		$classes = array_merge( array( 'wdlm-form-wrap' ), Form_Style::classes( $s ) );
		foreach ( preg_split( '/\s+/', (string) $atts['class'] ) ?: array() as $extra_class ) {
			$extra_class = sanitize_html_class( $extra_class );
			if ( '' !== $extra_class ) {
				$classes[] = $extra_class;
			}
		}

		$after    = in_array( $s['after_submit'], array( 'message', 'hide', 'redirect' ), true ) ? $s['after_submit'] : 'message';
		$redirect = 'redirect' === $after ? esc_url( (string) $s['redirect_url'] ) : '';
		if ( 'redirect' === $after && '' === $redirect ) {
			$after = 'message';
		}

		ob_start();
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" style="<?php echo esc_attr( Form_Style::css_vars( $s ) ); ?>">
			<form class="wdlm-form" id="<?php echo esc_attr( $uid ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-after="<?php echo esc_attr( $after ); ?>"<?php echo $redirect ? ' data-redirect="' . esc_attr( $redirect ) . '"' : ''; ?> novalidate>
				<?php if ( 'yes' === $atts['show_title'] && '' !== trim( (string) $atts['title'] ) ) : ?>
					<h3 class="wdlm-form-title"><?php echo esc_html( $atts['title'] ); ?></h3>
				<?php endif; ?>
				<?php if ( 'yes' === $atts['show_intro'] && '' !== trim( (string) $s['form_intro'] ) ) : ?>
					<p class="wdlm-form-intro"><?php echo esc_html( $s['form_intro'] ); ?></p>
				<?php endif; ?>

				<div class="wdlm-notice" role="status" aria-live="polite" hidden></div>

				<input type="hidden" name="action" value="wdlm_submit_lead">
				<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'wdlm_submit_lead' ) ); ?>">
				<input type="hidden" name="ts" value="<?php echo esc_attr( Form_Handler::time_token() ); ?>">
				<input type="hidden" name="page_url" value="">
				<input type="hidden" name="referrer" value="">

				<div class="wdlm-hp" aria-hidden="true">
					<label for="<?php echo esc_attr( $uid ); ?>-website"><?php esc_html_e( 'Leave this field empty', 'wpdesigner-lead-manager' ); ?></label>
					<input type="text" id="<?php echo esc_attr( $uid ); ?>-website" name="website" value="" tabindex="-1" autocomplete="off">
				</div>

				<div class="wdlm-grid">
					<?php
					foreach ( $fields as $field ) {
						$this->field( $field, $uid, $s );
					}
					?>
				</div>

				<div class="wdlm-actions">
					<button type="submit" class="wdlm-submit"><span class="wdlm-submit-label"><?php echo esc_html( $atts['button_text'] ); ?></span></button>
				</div>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Print one field.
	 *
	 * @param array<string,mixed> $f   Field config.
	 * @param string              $uid Form element ID.
	 * @param array<string,mixed> $s   Settings.
	 */
	private function field( array $f, string $uid, array $s ): void {
		$key       = (string) $f['key'];
		$id        = $uid . '-' . $key;
		$required  = (bool) $f['required'];
		$type      = (string) $f['type'];
		$req_attr  = $required ? ' required aria-required="true"' : '';
		$help_id   = '' !== $f['help'] ? $id . '-help' : '';
		$described = $help_id ? ' aria-describedby="' . esc_attr( $help_id ) . '"' : '';
		$ph        = '' !== $f['placeholder'] ? ' placeholder="' . esc_attr( $f['placeholder'] ) . '"' : '';
		$classes   = 'wdlm-field wdlm-field-' . sanitize_html_class( $key ) . ' wdlm-type-' . sanitize_html_class( $type ) . ( 'full' === $f['width'] ? ' wdlm-field-full' : '' );
		$show_opt  = 'no' !== ( $s['show_optional'] ?? 'yes' );
		$marker    = $required
			? ' <span class="wdlm-req" aria-hidden="true">*</span>'
			: ( $show_opt ? ' <span class="wdlm-optional">' . esc_html__( '(optional)', 'wpdesigner-lead-manager' ) . '</span>' : '' );
		$auto      = array(
			'name'     => 'name',
			'email'    => 'email',
			'phone'    => 'tel',
			'business' => 'organization',
		);
		$autoc     = isset( $auto[ $key ] ) ? ' autocomplete="' . esc_attr( $auto[ $key ] ) . '"' : '';
		$max       = isset( Form_Fields::core()[ $key ] ) ? (int) Form_Fields::core()[ $key ]['max'] : ( 'textarea' === $type ? 5000 : 500 );

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- every dynamic attribute above is escaped when built.
		if ( 'consent' === $type || 'checkbox' === $type ) {
			?>
			<div class="<?php echo esc_attr( $classes . ( 'consent' === $type ? ' wdlm-consent' : '' ) ); ?>">
				<label class="wdlm-check" for="<?php echo esc_attr( $id ); ?>">
					<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" value="1" data-kind="<?php echo esc_attr( $type ); ?>"<?php echo $req_attr . $described; ?>>
					<span>
						<?php
						if ( 'consent' === $type ) {
							echo esc_html( $s['consent_text'] );
							if ( ! empty( $s['privacy_url'] ) ) {
								echo ' <a href="' . esc_url( $s['privacy_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Privacy policy', 'wpdesigner-lead-manager' ) . '</a>';
							}
						} else {
							echo esc_html( $f['label'] );
						}
						if ( $required ) {
							echo ' <span class="wdlm-req" aria-hidden="true">*</span>';
						}
						?>
					</span>
				</label>
				<?php $this->help( $f, $help_id ); ?>
				<span class="wdlm-error" aria-live="polite"></span>
			</div>
			<?php
			return;
		}

		if ( 'radio' === $type ) {
			?>
			<fieldset class="<?php echo esc_attr( $classes ); ?>" id="<?php echo esc_attr( $id ); ?>"<?php echo $required ? ' data-required="1"' : ''; ?>>
				<legend><?php echo esc_html( $f['label'] ) . $marker; ?></legend>
				<div class="wdlm-radios">
					<?php foreach ( $f['options'] as $i => $opt ) : ?>
						<label class="wdlm-check" for="<?php echo esc_attr( $id . '-' . $i ); ?>"><input type="radio" id="<?php echo esc_attr( $id . '-' . $i ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $opt ); ?>"<?php echo ( $required && 0 === $i ? $req_attr : '' ) . $described; ?>> <span><?php echo esc_html( $opt ); ?></span></label>
					<?php endforeach; ?>
				</div>
				<?php $this->help( $f, $help_id ); ?>
				<span class="wdlm-error" aria-live="polite"></span>
			</fieldset>
			<?php
			return;
		}
		?>
		<div class="<?php echo esc_attr( $classes ); ?>">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $f['label'] ) . $marker; ?></label>
			<?php if ( 'select' === $type ) : ?>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>"<?php echo $req_attr . $described; ?>>
					<option value=""><?php echo esc_html( '' !== $f['placeholder'] ? $f['placeholder'] : $this->select_prompt( $key ) ); ?></option>
					<?php foreach ( $f['options'] as $opt ) : ?>
						<option value="<?php echo esc_attr( $opt ); ?>"><?php echo esc_html( $opt ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php elseif ( 'textarea' === $type ) : ?>
				<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" rows="5" maxlength="<?php echo esc_attr( (string) $max ); ?>"<?php echo $req_attr . $described . $ph; ?>></textarea>
			<?php else : ?>
				<?php
				$input_type = in_array( $type, array( 'email', 'tel', 'number', 'url', 'date' ), true ) ? $type : 'text';
				$inputmode  = array(
					'email' => 'email',
					'tel'   => 'tel',
					'url'   => 'url',
				);
				$extra      = isset( $inputmode[ $input_type ] ) ? ' inputmode="' . esc_attr( $inputmode[ $input_type ] ) . '"' : '';
				$extra     .= 'number' === $input_type ? ' step="any"' : ' maxlength="' . esc_attr( (string) $max ) . '"';
				if ( 'url' === $input_type ) {
					// Accept "example.com" without a scheme; the server normalizes it.
					$input_type = 'text';
					$extra     .= ' data-kind="url"';
				}
				?>
				<input type="<?php echo esc_attr( $input_type ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>"<?php echo $autoc . $extra . $req_attr . $described . $ph; ?>>
			<?php endif; ?>
			<?php $this->help( $f, $help_id ); ?>
			<span class="wdlm-error" aria-live="polite"></span>
		</div>
		<?php
		// phpcs:enable
	}

	/**
	 * Default first option of a dropdown.
	 *
	 * @param string $key Field key.
	 */
	private function select_prompt( string $key ): string {
		return match ( $key ) {
			'service' => __( 'Select a service', 'wpdesigner-lead-manager' ),
			'budget'  => __( 'Select a budget', 'wpdesigner-lead-manager' ),
			default   => __( 'Select an option', 'wpdesigner-lead-manager' ),
		};
	}

	/**
	 * Print a field's help text.
	 *
	 * @param array<string,mixed> $f  Field.
	 * @param string              $id Help element ID.
	 */
	private function help( array $f, string $id ): void {
		if ( '' !== $id ) {
			echo '<span class="wdlm-help" id="' . esc_attr( $id ) . '">' . esc_html( $f['help'] ) . '</span>';
		}
	}
}
