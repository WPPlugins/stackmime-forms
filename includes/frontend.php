<?php
/**
 * Front end: script loading (only on pages that use a form), the [stackmime_form] shortcode and form markup.
 *
 * @package StackMime\Forms
 */

defined( 'ABSPATH' ) || exit;

$GLOBALS['stackmime_forms_on_page'] = array();

/**
 * Load the form script for one or more forms on the current page.
 * Themes call this for forms they render themselves, e.g. stackmime_forms_enqueue( 'quote' ).
 *
 * @param string ...$ids Form IDs.
 */
function stackmime_forms_enqueue( ...$ids ) {
	foreach ( $ids as $id ) {
		$id = sanitize_key( $id );
		if ( stackmime_forms_get( $id ) ) {
			$GLOBALS['stackmime_forms_on_page'][ $id ] = true;
		}
	}
	if ( ! wp_script_is( 'stackmime-forms', 'registered' ) ) {
		wp_register_script( 'stackmime-forms', STACKMIME_FORMS_URL . 'assets/js/forms.js', array(), STACKMIME_FORMS_VERSION, array( 'in_footer' => true ) );
	}
	wp_enqueue_script( 'stackmime-forms' );
}

/**
 * Load the form styles, unless the site owner chose to style forms in the theme.
 */
function stackmime_forms_enqueue_style() {
	$s = stackmime_forms_settings();
	if ( 'none' === $s['style'] ) {
		return;
	}
	wp_enqueue_style( 'stackmime-forms', STACKMIME_FORMS_URL . 'assets/css/forms.css', array(), STACKMIME_FORMS_VERSION );
	$accent = sanitize_hex_color( (string) $s['accent'] );
	if ( $accent ) {
		wp_add_inline_style( 'stackmime-forms', '.sm-form{--smf-accent:' . $accent . '}' );
	}
}

add_action(
	'wp_footer',
	function () {
		if ( ! wp_script_is( 'stackmime-forms', 'enqueued' ) ) {
			return;
		}
		$config = array(
			'rest'       => esc_url_raw( rest_url( 'stackmime-forms/v1/' ) ),
			'forms'      => array_keys( $GLOBALS['stackmime_forms_on_page'] ),
			'minSeconds' => (int) stackmime_forms_settings()['min_seconds'],
			'failText'   => stackmime_forms_fail_message(),
			'i18n'       => array(
				'required' => __( 'This is required.', 'stackmime-forms' ),
				'missing'  => __( 'Please fill in the highlighted fields.', 'stackmime-forms' ),
				'sending'  => __( 'Sending…', 'stackmime-forms' ),
				'email'    => __( 'Please enter a valid email address.', 'stackmime-forms' ),
			),
		);
		wp_add_inline_script( 'stackmime-forms', 'window.StackMimeFormsConfig = ' . wp_json_encode( $config ) . ';', 'before' );
	},
	1
);

add_shortcode(
	'stackmime_form',
	function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => 'contact',
				'class' => '',
			),
			$atts,
			'stackmime_form'
		);
		return stackmime_forms_render( $atts['id'], array( 'class' => $atts['class'] ) );
	}
);

/**
 * Markup for one form.
 *
 * @param string $id   Form ID.
 * @param array  $args class: extra CSS classes.
 * @return string HTML.
 */
function stackmime_forms_render( $id, $args = array() ) {
	$id   = sanitize_key( $id );
	$form = stackmime_forms_get( $id );
	if ( ! $form ) {
		/* translators: %s: form ID. */
		return current_user_can( 'edit_posts' ) ? '<p class="sm-form-missing"><strong>StackMime Forms:</strong> ' . esc_html( sprintf( __( 'there is no form with the ID "%s".', 'stackmime-forms' ), $id ) ) . '</p>' : '';
	}
	stackmime_forms_enqueue( $id );
	stackmime_forms_enqueue_style();

	static $n = 0;
	++$n;
	$uid     = 'smf-' . $id . '-' . $n;
	$classes = array( 'sm-form', 'sm-form--' . $id );
	foreach ( preg_split( '/\s+/', (string) ( $args['class'] ?? '' ) ) as $c ) {
		if ( '' !== $c ) {
			$classes[] = sanitize_html_class( $c );
		}
	}
	/**
	 * Extra data-* attributes on the form element, e.g. for an add-on's script.
	 *
	 * @param array  $attrs data-name => value.
	 * @param string $id    Form ID.
	 * @param array  $form  Form definition.
	 */
	$form_attrs = stackmime_forms_data_attributes( apply_filters( 'stackmime_forms_form_attributes', array(), $id, $form ) );
	ob_start();
	?>
	<form class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-sm-form="<?php echo esc_attr( $id ); ?>"<?php echo $form_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by stackmime_forms_data_attributes(), every name and value escaped. ?> novalidate>
		<?php foreach ( $form['fields'] as $key => $field ) : ?>
			<?php
			$fid  = $uid . '-' . $key;
			$req  = $field['required'] ? ' required aria-required="true"' : '';
			$desc = array( $fid . '-err' );
			if ( '' !== (string) $field['help'] ) {
				array_unshift( $desc, $fid . '-help' );
			}
			$described = ' aria-describedby="' . esc_attr( implode( ' ', $desc ) ) . '"';
			$wrap      = 'sm-field sm-field--' . $field['type'] . ( 'half' === $field['width'] ? ' sm-field--half' : '' );
			/**
			 * Extra data-* attributes on a field's wrapper, e.g. for an add-on's display rules.
			 *
			 * @param array  $attrs data-name => value.
			 * @param string $key   Field key.
			 * @param array  $field Field definition.
			 * @param array  $form  Form definition.
			 */
			$attrs = stackmime_forms_data_attributes( apply_filters( 'stackmime_forms_field_attributes', array( 'data-sm-key' => $key ), $key, $field, $form ) );
			?>
			<?php if ( 'section' !== $field['type'] && stackmime_forms_is_display_type( $field['type'] ) ) : ?>
				<div class="sm-display sm-display--<?php echo esc_attr( $field['type'] ); ?>" data-sm-type="<?php echo esc_attr( $field['type'] ); ?>"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by stackmime_forms_data_attributes(). ?>>
					<?php if ( '' !== (string) $field['label'] ) : ?>
						<p class="sm-display-title"><?php echo esc_html( $field['label'] ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== (string) $field['help'] ) : ?>
						<p class="sm-display-text"><?php echo nl2br( esc_html( $field['help'] ) ); ?></p>
					<?php endif; ?>
				</div>
				<?php continue; ?>
			<?php endif; ?>
			<?php if ( 'section' === $field['type'] ) : ?>
				<div class="sm-section"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by stackmime_forms_data_attributes(). ?>>
					<?php if ( '' !== (string) $field['label'] ) : ?>
						<p class="sm-section-title"><?php echo esc_html( $field['label'] ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== (string) $field['help'] ) : ?>
						<p class="sm-section-text"><?php echo nl2br( esc_html( $field['help'] ) ); ?></p>
					<?php endif; ?>
				</div>
				<?php continue; ?>
			<?php endif; ?>
			<div class="<?php echo esc_attr( $wrap ); ?>"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by stackmime_forms_data_attributes(). ?>>
				<?php if ( 'consent' === $field['type'] ) : ?>
					<label class="sm-check" for="<?php echo esc_attr( $fid ); ?>">
						<input type="checkbox" id="<?php echo esc_attr( $fid ); ?>" name="<?php echo esc_attr( $key ); ?>" value="1"<?php echo $req . $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string and escaped attribute. ?>>
						<span><?php echo esc_html( $field['label'] ); ?><?php echo $field['required'] ? ' <span class="sm-req" aria-hidden="true">*</span>' : ''; ?></span>
					</label>
				<?php elseif ( in_array( $field['type'], array( 'radio', 'choices' ), true ) ) : ?>
					<fieldset class="sm-group" id="<?php echo esc_attr( $fid ); ?>"<?php echo $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?><?php echo $field['required'] ? ' data-required="1"' : ''; ?>>
						<legend class="sm-label"><?php echo esc_html( $field['label'] ); ?><?php echo $field['required'] ? ' <span class="sm-req" aria-hidden="true">*</span>' : ''; ?></legend>
						<span class="sm-choices">
							<?php foreach ( $field['options'] as $value => $label ) : ?>
								<label class="sm-check">
									<?php if ( 'radio' === $field['type'] ) : ?>
										<input type="radio" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>">
									<?php else : ?>
										<input type="checkbox" name="<?php echo esc_attr( $key ); ?>[]" value="<?php echo esc_attr( $value ); ?>">
									<?php endif; ?>
									<span><?php echo esc_html( $label ); ?></span>
								</label>
							<?php endforeach; ?>
						</span>
					</fieldset>
				<?php else : ?>
					<label class="sm-label" id="<?php echo esc_attr( $fid ); ?>-lbl" for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $field['label'] ); ?><?php echo $field['required'] ? ' <span class="sm-req" aria-hidden="true">*</span>' : ''; ?></label>
					<?php if ( 'textarea' === $field['type'] ) : ?>
						<textarea id="<?php echo esc_attr( $fid ); ?>" name="<?php echo esc_attr( $key ); ?>" rows="5" maxlength="<?php echo (int) $field['max']; ?>" placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"<?php echo $req . $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string and escaped attribute. ?>></textarea>
					<?php elseif ( 'select' === $field['type'] ) : ?>
						<select id="<?php echo esc_attr( $fid ); ?>" name="<?php echo esc_attr( $key ); ?>"<?php echo $req . $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed string and escaped attribute. ?>>
							<option value=""><?php echo esc_html( '' !== (string) $field['placeholder'] ? $field['placeholder'] : __( 'Choose…', 'stackmime-forms' ) ); ?></option>
							<?php foreach ( $field['options'] as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<?php
						$type  = in_array( $field['type'], array( 'email', 'tel', 'date', 'number', 'url' ), true ) ? $field['type'] : 'text';
						$auto  = array(
							'name'    => 'name',
							'email'   => 'email',
							'phone'   => 'tel',
							'company' => 'organization',
						);
						$extra = isset( $auto[ $key ] ) ? ' autocomplete="' . esc_attr( $auto[ $key ] ) . '"' : '';
						if ( 'email' === $type && ! isset( $auto[ $key ] ) ) {
							$extra = ' autocomplete="email"';
						} elseif ( 'tel' === $type && ! isset( $auto[ $key ] ) ) {
							$extra = ' autocomplete="tel"';
						} elseif ( 'url' === $type ) {
							$extra = ' autocomplete="url" inputmode="url"';
						}
						?>
						<input id="<?php echo esc_attr( $fid ); ?>" type="<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( $key ); ?>"<?php echo 'number' === $type || 'date' === $type ? '' : ' maxlength="' . (int) $field['max'] . '"'; ?> placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"<?php echo $extra . $req . $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
					<?php endif; ?>
				<?php endif; ?>
				<?php if ( '' !== (string) $field['help'] ) : ?>
					<p class="sm-help" id="<?php echo esc_attr( $fid ); ?>-help"><?php echo esc_html( $field['help'] ); ?></p>
				<?php endif; ?>
				<p class="sm-error" id="<?php echo esc_attr( $fid ); ?>-err" hidden></p>
			</div>
		<?php endforeach; ?>
		<div class="sm-hp" aria-hidden="true"><label><?php esc_html_e( 'Leave this empty', 'stackmime-forms' ); ?> <input type="text" name="_sm_hp" tabindex="-1" autocomplete="off"></label></div>
		<div class="sm-actions">
			<button type="submit" class="sm-submit wp-element-button"><?php echo esc_html( $form['submit_label'] ); ?></button>
			<p class="sm-status" role="status" aria-live="polite"></p>
		</div>
		<noscript><p class="sm-error"><?php esc_html_e( 'Please turn on JavaScript to send this form.', 'stackmime-forms' ); ?></p></noscript>
	</form>
	<?php
	/**
	 * After a form is rendered, e.g. to load an add-on's script.
	 *
	 * @param string $id   Form ID.
	 * @param array  $form Form definition.
	 */
	do_action( 'stackmime_forms_rendered', $id, $form );
	return (string) ob_get_clean();
}

/**
 * Build escaped data-* attributes. Names that aren't data-* are dropped.
 *
 * @param array $attrs data-name => value (scalars; arrays are JSON-encoded).
 * @return string Attributes with a leading space each.
 */
function stackmime_forms_data_attributes( $attrs ) {
	$out = '';
	foreach ( (array) $attrs as $name => $value ) {
		if ( ! is_string( $name ) || ! preg_match( '/^data-[a-z0-9-]{1,40}$/', $name ) ) {
			continue;
		}
		$value = is_array( $value ) ? wp_json_encode( $value ) : (string) $value;
		$out  .= ' ' . $name . '="' . esc_attr( $value ) . '"';
	}
	return $out;
}
