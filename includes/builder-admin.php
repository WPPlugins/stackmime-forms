<?php
/**
 * Admin: the forms list and the form builder.
 *
 * @package StackMime\Forms
 */

defined( 'ABSPATH' ) || exit;

/**
 * Address of the forms screen.
 *
 * @param array $args Query args.
 */
function stackmime_forms_builder_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'stackmime-forms-builder' ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Number of saved entries per form.
 */
function stackmime_forms_entry_counts() {
	global $wpdb;
	$table = stackmime_forms_table();
	$rows  = $wpdb->get_results( "SELECT form_id, COUNT(*) AS n FROM {$table} WHERE status IN ('new','read') GROUP BY form_id" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$out   = array();
	foreach ( (array) $rows as $row ) {
		$out[ $row->form_id ] = (int) $row->n;
	}
	return $out;
}

/**
 * Create a form from a template.
 */
add_action(
	'admin_post_stackmime_forms_builder_new',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'stackmime-forms' ), 403 );
		}
		check_admin_referer( 'stackmime_forms_builder_new' );
		$template = isset( $_POST['template'] ) ? sanitize_key( wp_unslash( $_POST['template'] ) ) : 'blank';
		$id       = stackmime_forms_create_from_template( $template );
		wp_safe_redirect( $id ? stackmime_forms_builder_url( array( 'form' => $id ) ) : stackmime_forms_builder_url() );
		exit;
	}
);

/**
 * Save a form from the builder.
 */
add_action(
	'admin_post_stackmime_forms_builder_save',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'stackmime-forms' ), 403 );
		}
		$id = isset( $_POST['form_id'] ) ? sanitize_key( wp_unslash( $_POST['form_id'] ) ) : '';
		check_admin_referer( 'stackmime_forms_builder_save_' . $id );
		$all = stackmime_forms_builder_all();
		if ( ! isset( $all[ $id ] ) ) {
			wp_die( esc_html__( 'That form no longer exists.', 'stackmime-forms' ), 404 );
		}
		$raw = isset( $_POST['form_json'] ) ? json_decode( (string) wp_unslash( $_POST['form_json'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- decoded JSON, every value is cleaned by stackmime_forms_builder_sanitize().
		if ( ! is_array( $raw ) ) {
			wp_safe_redirect(
				stackmime_forms_builder_url(
					array(
						'form'  => $id,
						'error' => 1,
					)
				)
			);
			exit;
		}
		$all[ $id ] = stackmime_forms_builder_sanitize( $raw );
		stackmime_forms_builder_put( $all );
		wp_safe_redirect(
			stackmime_forms_builder_url(
				array(
					'form'  => $id,
					'saved' => 1,
				)
			)
		);
		exit;
	}
);

/**
 * Duplicate or delete a form.
 */
add_action(
	'admin_post_stackmime_forms_builder_action',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'stackmime-forms' ), 403 );
		}
		$id = isset( $_GET['form'] ) ? sanitize_key( wp_unslash( $_GET['form'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked next, tied to this ID.
		check_admin_referer( 'stackmime_forms_builder_action_' . $id );
		$do  = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$all = stackmime_forms_builder_all();
		$msg = '';
		if ( isset( $all[ $id ] ) && 'delete' === $do ) {
			unset( $all[ $id ] );
			stackmime_forms_builder_put( $all );
			$msg = 'deleted';
		} elseif ( isset( $all[ $id ] ) && 'duplicate' === $do ) {
			$copy = $all[ $id ];
			/* translators: %s: form title. */
			$copy['title'] = sprintf( __( '%s (copy)', 'stackmime-forms' ), $copy['title'] );
			$new           = stackmime_forms_new_id( $copy['title'] );
			$all[ $new ]   = $copy;
			stackmime_forms_builder_put( $all );
			$msg = 'duplicated';
		}
		wp_safe_redirect( stackmime_forms_builder_url( $msg ? array( 'done' => $msg ) : array() ) );
		exit;
	}
);

/**
 * Forms screen: the list, or the builder for one form.
 */
function stackmime_forms_render_builder() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$id = isset( $_GET['form'] ) ? sanitize_key( wp_unslash( $_GET['form'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	echo '<div class="wrap smui">';
	stackmime_forms_admin_header( 'forms' );
	if ( $id && stackmime_forms_builder_get( $id ) ) {
		stackmime_forms_ui_open( false );
		stackmime_forms_render_editor( $id );
		stackmime_forms_ui_close( false );
	} else {
		stackmime_forms_ui_open( true );
		stackmime_forms_render_forms_list();
		stackmime_forms_ui_close( true );
	}
	echo '</div>';
}

/**
 * The list of forms and the "new form" templates.
 */
function stackmime_forms_render_forms_list() {
	$builder = stackmime_forms_builder_all();
	$counts  = stackmime_forms_entry_counts();
	$code    = array_diff_key( stackmime_forms_all(), $builder );
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
	if ( isset( $_GET['done'] ) && 'deleted' === $_GET['done'] ) {
		stackmime_forms_ui_alert( 'ok', __( 'Form deleted. Its entries are kept.', 'stackmime-forms' ) );
	} elseif ( isset( $_GET['done'] ) && 'duplicated' === $_GET['done'] ) {
		stackmime_forms_ui_alert( 'ok', __( 'Form duplicated.', 'stackmime-forms' ) );
	}
	// phpcs:enable
	?>
	<div class="smui-card smui-card--flush">
		<div class="smui-card-head">
			<div><h2><?php esc_html_e( 'Your forms', 'stackmime-forms' ); ?></h2><p><?php esc_html_e( 'Add a form to any page with the StackMime Form block or its shortcode.', 'stackmime-forms' ); ?></p></div>
			<a class="smui-btn" href="#smf-new"><?php esc_html_e( 'New form', 'stackmime-forms' ); ?></a>
		</div>
		<div class="smui-card-body smui-table-wrap">
			<table class="smui-table smui-table--stack">
				<thead><tr><th><?php esc_html_e( 'Form', 'stackmime-forms' ); ?></th><th><?php esc_html_e( 'Shortcode', 'stackmime-forms' ); ?></th><th class="smui-num"><?php esc_html_e( 'Entries', 'stackmime-forms' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php if ( ! $builder && ! $code ) : ?>
					<tr><td colspan="4"><div class="smui-empty"><b><?php esc_html_e( 'No forms yet', 'stackmime-forms' ); ?></b><?php esc_html_e( 'Pick a template below to create your first form.', 'stackmime-forms' ); ?></div></td></tr>
				<?php endif; ?>
				<?php foreach ( $builder as $fid => $def ) : ?>
					<?php
					$nonce = function ( $op ) use ( $fid ) {
						return wp_nonce_url(
							add_query_arg(
								array(
									'action' => 'stackmime_forms_builder_action',
									'form'   => $fid,
									'do'     => $op,
								),
								admin_url( 'admin-post.php' )
							),
							'stackmime_forms_builder_action_' . $fid
						);
					};
					$n     = count(
						array_filter(
							$def['fields'],
							function ( $f ) {
								return ! stackmime_forms_is_display_type( $f['type'] );
							}
						)
					);
					?>
					<tr>
						<td>
							<a href="<?php echo esc_url( stackmime_forms_builder_url( array( 'form' => $fid ) ) ); ?>"><b><?php echo esc_html( $def['title'] ); ?></b></a><br>
							<?php /* translators: %d: number of fields. */ ?>
							<small class="smui-muted"><?php echo esc_html( sprintf( _n( '%d field', '%d fields', $n, 'stackmime-forms' ), $n ) ); ?></small>
						</td>
						<td data-label="<?php esc_attr_e( 'Shortcode', 'stackmime-forms' ); ?>"><code>[stackmime_form id="<?php echo esc_html( $fid ); ?>"]</code></td>
						<td class="smui-num" data-label="<?php esc_attr_e( 'Entries', 'stackmime-forms' ); ?>"><a href="<?php echo esc_url( admin_url( 'admin.php?page=stackmime-forms&form=' . $fid ) ); ?>"><?php echo esc_html( number_format_i18n( $counts[ $fid ] ?? 0 ) ); ?></a></td>
						<td class="smui-num">
							<a class="smui-btn smui-btn--ghost smui-btn--sm" href="<?php echo esc_url( stackmime_forms_builder_url( array( 'form' => $fid ) ) ); ?>"><?php esc_html_e( 'Edit', 'stackmime-forms' ); ?></a>
							<a class="smui-btn smui-btn--ghost smui-btn--sm" href="<?php echo esc_url( $nonce( 'duplicate' ) ); ?>"><?php esc_html_e( 'Duplicate', 'stackmime-forms' ); ?></a>
							<a class="smui-btn smui-btn--danger smui-btn--sm" href="<?php echo esc_url( $nonce( 'delete' ) ); ?>" data-confirm="<?php esc_attr_e( 'Delete this form? Its saved entries are kept.', 'stackmime-forms' ); ?>"><?php esc_html_e( 'Delete', 'stackmime-forms' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php foreach ( $code as $fid => $form ) : ?>
					<tr>
						<td><b><?php echo esc_html( $form['title'] ); ?></b><br><small class="smui-muted"><?php esc_html_e( 'Added by your theme or a plugin (edit it in code)', 'stackmime-forms' ); ?></small></td>
						<td data-label="<?php esc_attr_e( 'Shortcode', 'stackmime-forms' ); ?>"><code>[stackmime_form id="<?php echo esc_html( $fid ); ?>"]</code></td>
						<td class="smui-num" data-label="<?php esc_attr_e( 'Entries', 'stackmime-forms' ); ?>"><a href="<?php echo esc_url( admin_url( 'admin.php?page=stackmime-forms&form=' . $fid ) ); ?>"><?php echo esc_html( number_format_i18n( $counts[ $fid ] ?? 0 ) ); ?></a></td>
						<td class="smui-num"><span class="smui-pill smui-pill--plain"><?php esc_html_e( 'Code', 'stackmime-forms' ); ?></span></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>

	<div class="smui-card" id="smf-new">
		<div class="smui-card-head"><div><h2><?php esc_html_e( 'Create a form', 'stackmime-forms' ); ?></h2><p><?php esc_html_e( 'Start from a template, then change anything.', 'stackmime-forms' ); ?></p></div></div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<div class="smui-card-body">
				<input type="hidden" name="action" value="stackmime_forms_builder_new">
				<?php wp_nonce_field( 'stackmime_forms_builder_new' ); ?>
				<fieldset class="smui-choices" style="grid-template-columns:repeat(auto-fill,minmax(190px,1fr))">
					<legend class="smui-sr"><?php esc_html_e( 'Template', 'stackmime-forms' ); ?></legend>
					<?php $first = true; ?>
					<?php foreach ( stackmime_forms_templates() as $key => $tpl ) : ?>
						<label class="smui-choice"><input type="radio" name="template" value="<?php echo esc_attr( $key ); ?>" <?php checked( $first ); ?>><span><b><?php echo esc_html( $tpl['name'] ); ?></b><small><?php echo esc_html( $tpl['description'] ); ?></small></span></label>
						<?php $first = false; ?>
					<?php endforeach; ?>
				</fieldset>
			</div>
			<div class="smui-card-foot"><button type="submit" class="smui-btn"><?php esc_html_e( 'Create form', 'stackmime-forms' ); ?></button></div>
		</form>
	</div>
	<?php
}

/**
 * The builder for one form.
 *
 * @param string $id Form ID.
 */
function stackmime_forms_render_editor( $id ) {
	$def      = stackmime_forms_builder_get( $id );
	$settings = stackmime_forms_settings();
	wp_enqueue_script( 'stackmime-forms-builder', STACKMIME_FORMS_URL . 'assets/admin/builder.js', array(), STACKMIME_FORMS_VERSION, array( 'in_footer' => true ) );
	wp_add_inline_script(
		'stackmime-forms-builder',
		'window.StackMimeFormsBuilder = ' . wp_json_encode(
			array(
				'form'         => $def,
				'types'        => stackmime_forms_field_types(),
				'optionTypes'  => stackmime_forms_option_types(),
				'displayTypes' => stackmime_forms_display_types(),
				'i18n'         => array(
					'label'       => __( 'Label', 'stackmime-forms' ),
					'key'         => __( 'Field key', 'stackmime-forms' ),
					'keyHelp'     => __( 'Used in emails as {key} and in the CSV. Letters, numbers and underscores.', 'stackmime-forms' ),
					'placeholder' => __( 'Placeholder', 'stackmime-forms' ),
					'help'        => __( 'Help text', 'stackmime-forms' ),
					'text'        => __( 'Text', 'stackmime-forms' ),
					'options'     => __( 'Options (one per line)', 'stackmime-forms' ),
					'required'    => __( 'Required', 'stackmime-forms' ),
					'width'       => __( 'Width', 'stackmime-forms' ),
					'full'        => __( 'Full width', 'stackmime-forms' ),
					'half'        => __( 'Half width', 'stackmime-forms' ),
					'maxChoices'  => __( 'Most choices allowed (0 = no limit)', 'stackmime-forms' ),
					'moveUp'      => __( 'Move up', 'stackmime-forms' ),
					'moveDown'    => __( 'Move down', 'stackmime-forms' ),
					'duplicate'   => __( 'Duplicate', 'stackmime-forms' ),
					'remove'      => __( 'Remove', 'stackmime-forms' ),
					'edit'        => __( 'Edit', 'stackmime-forms' ),
					'done'        => __( 'Done', 'stackmime-forms' ),
					'drag'        => __( 'Drag to reorder', 'stackmime-forms' ),
					'empty'       => __( 'No fields yet. Add one below.', 'stackmime-forms' ),
					'choose'      => __( 'Choose…', 'stackmime-forms' ),
					'unsaved'     => __( 'You have unsaved changes.', 'stackmime-forms' ),
					'removeAsk'   => __( 'Remove this field?', 'stackmime-forms' ),
					'send'        => __( 'Send', 'stackmime-forms' ),
					'inactive'    => __( 'This field comes from an add-on that is not active, so it is not shown on your site. It is kept here so nothing is lost.', 'stackmime-forms' ),
				),
			)
		) . ';',
		'before'
	);
	wp_enqueue_style( 'stackmime-forms-preview', STACKMIME_FORMS_URL . 'assets/css/forms.css', array(), STACKMIME_FORMS_VERSION );
	$s = $def['settings'];
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
	if ( isset( $_GET['saved'] ) ) {
		stackmime_forms_ui_alert( 'ok', __( 'Form saved.', 'stackmime-forms' ) );
	}
	if ( isset( $_GET['error'] ) ) {
		stackmime_forms_ui_alert( 'bad', __( 'The form could not be read. Nothing was changed; please try again.', 'stackmime-forms' ) );
	}
	// phpcs:enable
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="smf-builder" class="smui-main">
		<input type="hidden" name="action" value="stackmime_forms_builder_save">
		<input type="hidden" name="form_id" value="<?php echo esc_attr( $id ); ?>">
		<input type="hidden" name="form_json" id="smf-json" value="">
		<?php wp_nonce_field( 'stackmime_forms_builder_save_' . $id ); ?>

		<div class="smui-card">
			<div class="smui-card-body smui-inline" style="justify-content:space-between">
				<div class="smui-inline" style="flex:1 1 320px">
					<a class="smui-btn smui-btn--ghost smui-btn--sm" href="<?php echo esc_url( stackmime_forms_builder_url() ); ?>">&larr; <?php esc_html_e( 'All forms', 'stackmime-forms' ); ?></a>
					<label class="smui-sr" for="smf-title"><?php esc_html_e( 'Form name', 'stackmime-forms' ); ?></label>
					<input type="text" id="smf-title" class="smui-w-full" style="font-weight:600;font-size:16px" value="<?php echo esc_attr( $def['title'] ); ?>">
				</div>
				<div class="smui-inline">
					<code title="<?php esc_attr_e( 'Shortcode', 'stackmime-forms' ); ?>">[stackmime_form id="<?php echo esc_html( $id ); ?>"]</code>
					<span id="smf-dirty" class="smui-pill smui-pill--warn" hidden><?php esc_html_e( 'Unsaved', 'stackmime-forms' ); ?></span>
					<button type="submit" class="smui-btn"><?php esc_html_e( 'Save form', 'stackmime-forms' ); ?></button>
				</div>
			</div>
		</div>

		<div class="smf-builder-grid">
			<div class="smui-card">
				<div class="smui-card-head"><div><h2><?php esc_html_e( 'Fields', 'stackmime-forms' ); ?></h2><p><?php esc_html_e( 'Click a field to edit it. Drag to reorder.', 'stackmime-forms' ); ?></p></div></div>
				<div class="smui-card-body">
					<ol id="smf-fields" class="smf-fields"></ol>
					<div class="smf-add">
						<p class="smui-label" style="margin:0 0 8px"><?php esc_html_e( 'Add a field', 'stackmime-forms' ); ?></p>
						<div class="smf-add-grid" id="smf-add"></div>
					</div>
				</div>
			</div>
			<div class="smui-card smf-preview-card">
				<div class="smui-card-head"><div><h2><?php esc_html_e( 'Preview', 'stackmime-forms' ); ?></h2><p><?php esc_html_e( 'On your site the form uses your theme\'s fonts.', 'stackmime-forms' ); ?></p></div></div>
				<div class="smui-card-body"><div id="smf-preview" aria-hidden="true"></div></div>
			</div>
		</div>

		<div class="smui-card">
			<div class="smui-card-head"><div><h2><?php esc_html_e( 'After someone submits', 'stackmime-forms' ); ?></h2><p><?php esc_html_e( 'Leave a field empty to use the default from Settings.', 'stackmime-forms' ); ?></p></div></div>
			<div class="smui-card-body" id="smf-settings">
				<div class="smui-row">
					<label class="smui-label" for="smf-submit_label"><?php esc_html_e( 'Button text', 'stackmime-forms' ); ?></label>
					<div><input type="text" id="smf-submit_label" data-setting="submit_label" class="smui-w-full" value="<?php echo esc_attr( $s['submit_label'] ); ?>" placeholder="<?php esc_attr_e( 'Send', 'stackmime-forms' ); ?>"></div>
				</div>
				<div class="smui-row">
					<label class="smui-label" for="smf-success"><?php esc_html_e( 'Thank-you message', 'stackmime-forms' ); ?></label>
					<div><textarea id="smf-success" data-setting="success" class="smui-w-full" rows="2" placeholder="<?php esc_attr_e( 'Thanks! We\'ve received your message and will be in touch shortly.', 'stackmime-forms' ); ?>"><?php echo esc_textarea( $s['success'] ); ?></textarea></div>
				</div>
				<div class="smui-row">
					<label class="smui-label" for="smf-notify_to"><?php esc_html_e( 'Email new entries to', 'stackmime-forms' ); ?></label>
					<div>
						<input type="text" id="smf-notify_to" data-setting="notify_to" class="smui-w-full" value="<?php echo esc_attr( $s['notify_to'] ); ?>" placeholder="<?php echo esc_attr( $settings['notify_to'] ); ?>">
						<p class="smui-help"><?php esc_html_e( 'One or more addresses, separated by commas.', 'stackmime-forms' ); ?></p>
					</div>
				</div>
				<div class="smui-row">
					<label class="smui-label" for="smf-subject"><?php esc_html_e( 'Email subject', 'stackmime-forms' ); ?></label>
					<div>
						<input type="text" id="smf-subject" data-setting="subject" class="smui-w-full" value="<?php echo esc_attr( $s['subject'] ); ?>" placeholder="<?php esc_attr_e( 'New {form} from {name} (#{entry})', 'stackmime-forms' ); ?>">
						<p class="smui-help"><?php esc_html_e( 'Placeholders: {form}, {entry}, {site} and any field key, such as {name}.', 'stackmime-forms' ); ?></p>
					</div>
				</div>
				<div class="smui-row">
					<label class="smui-label" for="smf-autoreply"><?php esc_html_e( 'Auto-reply to the sender', 'stackmime-forms' ); ?></label>
					<div>
						<select id="smf-autoreply" data-setting="autoreply">
							<option value="default" <?php selected( $s['autoreply'], 'default' ); ?>><?php echo esc_html( $settings['autoreply'] ? __( 'Use the default (on)', 'stackmime-forms' ) : __( 'Use the default (off)', 'stackmime-forms' ) ); ?></option>
							<option value="on" <?php selected( $s['autoreply'], 'on' ); ?>><?php esc_html_e( 'On for this form', 'stackmime-forms' ); ?></option>
							<option value="off" <?php selected( $s['autoreply'], 'off' ); ?>><?php esc_html_e( 'Off for this form', 'stackmime-forms' ); ?></option>
						</select>
						<p class="smui-help"><?php esc_html_e( 'Sent only when the form has an email field and the sender fills it in.', 'stackmime-forms' ); ?></p>
					</div>
				</div>
				<div class="smui-row">
					<label class="smui-label" for="smf-autoreply_subject"><?php esc_html_e( 'Auto-reply subject', 'stackmime-forms' ); ?></label>
					<div><input type="text" id="smf-autoreply_subject" data-setting="autoreply_subject" class="smui-w-full" value="<?php echo esc_attr( $s['autoreply_subject'] ); ?>" placeholder="<?php echo esc_attr( $settings['autoreply_subject'] ); ?>"></div>
				</div>
				<div class="smui-row">
					<label class="smui-label" for="smf-autoreply_body"><?php esc_html_e( 'Auto-reply message', 'stackmime-forms' ); ?></label>
					<div><textarea id="smf-autoreply_body" data-setting="autoreply_body" class="smui-w-full" rows="5" placeholder="<?php echo esc_attr( $settings['autoreply_body'] ); ?>"><?php echo esc_textarea( $s['autoreply_body'] ); ?></textarea></div>
				</div>
			</div>
			<div class="smui-card-foot"><button type="submit" class="smui-btn"><?php esc_html_e( 'Save form', 'stackmime-forms' ); ?></button></div>
		</div>
		<?php
		/**
		 * More settings cards in the form editor. Inputs with data-setting="x_name" are saved with the form.
		 *
		 * @param string $id  Form ID.
		 * @param array  $def Stored form.
		 */
		do_action( 'stackmime_forms_builder_after_settings', $id, $def );
		?>
	</form>
	<?php
}
