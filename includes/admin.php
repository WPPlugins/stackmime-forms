<?php
/**
 * Admin: entries list, entry view, actions, CSV export, settings.
 *
 * @package StackMime\Forms
 */

defined( 'ABSPATH' ) || exit;

require_once STACKMIME_FORMS_DIR . 'includes/class-stackmime-forms-list-table.php';

add_action(
	'admin_menu',
	function () {
		$unread  = stackmime_forms_unread_count();
		$bubble  = $unread ? ' <span class="awaiting-mod count-' . (int) $unread . '"><span class="pending-count">' . (int) $unread . '</span></span>' : '';
		$hooks   = array();
		$hooks[] = add_menu_page( __( 'StackMime Forms', 'stackmime-forms' ), __( 'Forms', 'stackmime-forms' ) . $bubble, stackmime_forms_cap(), 'stackmime-forms', 'stackmime_forms_render_entries', 'dashicons-feedback', 26 );
		$hooks[] = add_submenu_page( 'stackmime-forms', __( 'Entries', 'stackmime-forms' ), __( 'Entries', 'stackmime-forms' ), stackmime_forms_cap(), 'stackmime-forms', 'stackmime_forms_render_entries' );
		$hooks[] = add_submenu_page( 'stackmime-forms', __( 'Forms', 'stackmime-forms' ), __( 'All forms', 'stackmime-forms' ), 'manage_options', 'stackmime-forms-builder', 'stackmime_forms_render_builder' );
		$hooks[] = add_submenu_page( 'stackmime-forms', __( 'StackMime Forms settings', 'stackmime-forms' ), __( 'Settings', 'stackmime-forms' ), 'manage_options', 'stackmime-forms-settings', 'stackmime_forms_render_settings' );
		$hooks[] = add_submenu_page( 'stackmime-forms', __( 'Getting started', 'stackmime-forms' ), __( 'Getting started', 'stackmime-forms' ), 'manage_options', 'stackmime-forms-guide', 'stackmime_forms_render_guide' );
		foreach ( $hooks as $hook ) {
			add_action(
				'admin_print_styles-' . $hook,
				function () {
					stackmime_forms_ui_enqueue( STACKMIME_FORMS_URL );
					wp_enqueue_style( 'stackmime-forms-screens', STACKMIME_FORMS_URL . 'assets/admin/forms-admin.css', array( 'stackmime-forms-admin' ), STACKMIME_FORMS_VERSION );
					wp_enqueue_script( 'stackmime-forms-screens', STACKMIME_FORMS_URL . 'assets/admin/admin.js', array(), STACKMIME_FORMS_VERSION, array( 'in_footer' => true ) );
				}
			);
		}
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( STACKMIME_FORMS_FILE ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=stackmime-forms-builder' ) ) . '">' . esc_html__( 'Forms', 'stackmime-forms' ) . '</a>', '<a href="' . esc_url( admin_url( 'admin.php?page=stackmime-forms-guide' ) ) . '">' . esc_html__( 'Getting started', 'stackmime-forms' ) . '</a>' );
		return $links;
	}
);

add_filter(
	'plugin_row_meta',
	function ( $links, $file ) {
		if ( plugin_basename( STACKMIME_FORMS_FILE ) === $file ) {
			$links[] = '<a href="' . esc_url( stackmime_forms_store_url( 'docs/', 'plugins-list' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Docs', 'stackmime-forms' ) . '</a>';
			$links[] = '<a href="' . esc_url( stackmime_forms_store_url( '', 'plugins-list' ) . '#pro' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Pro add-on', 'stackmime-forms' ) . '</a>';
		}
		return $links;
	},
	10,
	2
);

/**
 * Header icon.
 */
function stackmime_forms_ui_icon() {
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8"/><path class="acc" d="M8 16h4"/></svg>';
}

/**
 * Header and tabs shared by the plugin's screens.
 *
 * @param string $current Current tab.
 */
function stackmime_forms_admin_header( $current ) {
	$tabs = array(
		'entries' => array( __( 'Entries', 'stackmime-forms' ), admin_url( 'admin.php?page=stackmime-forms' ), stackmime_forms_unread_count() ? stackmime_forms_unread_count() : '' ),
	);
	if ( current_user_can( 'manage_options' ) ) {
		$tabs['forms']    = array( __( 'Forms', 'stackmime-forms' ), admin_url( 'admin.php?page=stackmime-forms-builder' ) );
		$tabs['settings'] = array( __( 'Settings', 'stackmime-forms' ), admin_url( 'admin.php?page=stackmime-forms-settings' ) );
		$tabs['guide']    = array( __( 'Getting started', 'stackmime-forms' ), admin_url( 'admin.php?page=stackmime-forms-guide' ) );
	}
	/**
	 * Tabs in the plugin's header: key => array( label, URL[, count] ).
	 *
	 * @param array  $tabs    Tabs.
	 * @param string $current Current tab.
	 */
	$tabs = (array) apply_filters( 'stackmime_forms_admin_tabs', $tabs, $current );
	stackmime_forms_ui_header(
		array(
			'title'   => __( 'StackMime Forms', 'stackmime-forms' ),
			'sub'     => __( 'Lightweight forms that never lose a lead', 'stackmime-forms' ),
			'current' => $current,
			'tabs'    => $tabs,
		)
	);
}

/**
 * Entries screen (list or single entry).
 */
function stackmime_forms_render_entries() {
	if ( ! current_user_can( stackmime_forms_cap() ) ) {
		return;
	}
	echo '<div class="wrap smui">';
	stackmime_forms_admin_header( 'entries' );
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
	if ( isset( $_GET['entry'] ) ) {
		stackmime_forms_ui_open( false );
		stackmime_forms_render_entry( absint( $_GET['entry'] ) );
		stackmime_forms_ui_close( false );
		echo '</div>';
		return;
	}
	$table = new StackMime_Forms_List_Table();
	$table->prepare_items();
	stackmime_forms_ui_open( false );
	if ( isset( $_GET['done'] ) ) {
		stackmime_forms_ui_alert( 'ok', sanitize_text_field( wp_unslash( $_GET['done'] ) ) );
	}
	if ( ! defined( 'STACKMIME_MAIL_VERSION' ) && ! get_option( 'stackmime_forms_mail_hint_off' ) && current_user_can( 'manage_options' ) ) {
		stackmime_forms_ui_alert( 'info', __( 'Tip: entries are always saved here, but email alerts sent with your server\'s default mail often land in spam. An SMTP plugin such as StackMime Mail fixes that.', 'stackmime-forms' ) );
	}
	?>
	<div class="smui-card smf-entries">
		<?php $table->views(); ?>
		<form method="get">
			<input type="hidden" name="page" value="stackmime-forms">
			<input type="hidden" name="status" value="<?php echo esc_attr( $table->current_status() ); ?>">
			<?php $table->search_box( __( 'Search entries', 'stackmime-forms' ), 'smf-search' ); ?>
		</form>
		<form method="post">
			<?php $table->display(); ?>
		</form>
	</div>
	<?php
	// phpcs:enable
	stackmime_forms_ui_close( false );
	echo '</div>';
}

/**
 * Address of one entry. The link carries a nonce tied to the entry, so opening it from the entries list
 * marks it as read; without a valid nonce (for example a link in an email alert) the entry opens read-only.
 *
 * @param int $id Entry ID.
 */
function stackmime_forms_entry_url( $id ) {
	return wp_nonce_url( admin_url( 'admin.php?page=stackmime-forms&entry=' . (int) $id ), 'stackmime_forms_read_' . (int) $id, '_smfnonce' );
}

/**
 * Single entry screen. Opening an entry from the entries list (a nonce-protected link) marks it as read.
 *
 * @param int $id Entry ID.
 */
function stackmime_forms_render_entry( $id ) {
	$entry = stackmime_forms_entry( $id );
	if ( ! $entry ) {
		echo '<div class="smui-card"><div class="smui-empty"><b>' . esc_html__( 'Entry not found', 'stackmime-forms' ) . '</b><a href="' . esc_url( admin_url( 'admin.php?page=stackmime-forms' ) ) . '">' . esc_html__( 'Back to entries', 'stackmime-forms' ) . '</a></div></div>';
		return;
	}
	$nonce = isset( $_GET['_smfnonce'] ) ? sanitize_key( wp_unslash( $_GET['_smfnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- this is the nonce, verified next.
	if ( 'new' === $entry->status && '' !== $nonce && wp_verify_nonce( $nonce, 'stackmime_forms_read_' . (int) $id ) ) {
		stackmime_forms_update( $id, array( 'status' => 'read' ) );
		$entry->status = 'read';
	}
	$form   = stackmime_forms_get( $entry->form_id );
	$link   = function ( $op ) use ( $id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=stackmime_forms_entry_action&do=' . $op . '&id=' . (int) $id ), 'stackmime_forms_entry_' . (int) $id );
	};
	$fields = $form ? $form['fields'] : array();
	foreach ( $entry->fields as $key => $value ) {
		if ( ! isset( $fields[ $key ] ) ) {
			$fields[ $key ] = array(
				'label'   => $key,
				'type'    => 'text',
				'options' => array(),
			);
		}
	}
	$statuses = array(
		'new'   => __( 'Unread', 'stackmime-forms' ),
		'read'  => __( 'Read', 'stackmime-forms' ),
		'spam'  => __( 'Spam', 'stackmime-forms' ),
		'trash' => __( 'Trash', 'stackmime-forms' ),
	);
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
	if ( isset( $_GET['done'] ) ) {
		stackmime_forms_ui_alert( 'ok', sanitize_text_field( wp_unslash( $_GET['done'] ) ) );
	}
	// phpcs:enable
	?>
	<p><a class="smui-btn smui-btn--ghost smui-btn--sm" href="<?php echo esc_url( admin_url( 'admin.php?page=stackmime-forms' ) ); ?>">&larr; <?php esc_html_e( 'All entries', 'stackmime-forms' ); ?></a></p>
	<div class="smf-entry-grid">
		<div class="smui-card smui-card--flush">
			<div class="smui-card-head"><h2><?php echo esc_html( ( $form ? $form['title'] : $entry->form_id ) . ' #' . $id ); ?></h2></div>
			<div class="smui-card-body">
				<table class="smui-table smf-entry-table smui-table--stack">
					<tbody>
					<?php foreach ( $fields as $key => $field ) : ?>
						<?php
						if ( stackmime_forms_is_display_type( $field['type'] ?? '' ) ) {
							continue;
						}
						$value = stackmime_forms_display_value( $field, $entry->fields[ $key ] ?? '' );
						if ( '' === $value ) {
							continue;
						}
						?>
						<tr>
							<th scope="row"><?php echo esc_html( $field['label'] ); ?></th>
							<td>
								<?php
								if ( 'email' === $field['type'] ) {
									echo '<a href="mailto:' . esc_attr( $value ) . '">' . esc_html( $value ) . '</a>';
								} elseif ( 'tel' === $field['type'] ) {
									echo '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $value ) ) . '">' . esc_html( $value ) . '</a>';
								} elseif ( 'url' === $field['type'] ) {
									echo '<a href="' . esc_url( $value ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $value ) . '</a>';
								} else {
									echo nl2br( esc_html( $value ) );
								}
								?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<div class="smui-card">
			<div class="smui-card-body">
				<dl class="smf-meta">
					<div><dt><?php esc_html_e( 'Received', 'stackmime-forms' ); ?></dt><dd><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $entry->created_at . ' UTC' ) ) ); ?></dd></div>
					<?php if ( $entry->page_url ) : ?>
						<div><dt><?php esc_html_e( 'Page', 'stackmime-forms' ); ?></dt><dd><a href="<?php echo esc_url( $entry->page_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( (string) wp_parse_url( $entry->page_url, PHP_URL_PATH ) . ( wp_parse_url( $entry->page_url, PHP_URL_QUERY ) ? '?' . wp_parse_url( $entry->page_url, PHP_URL_QUERY ) : '' ) ); ?></a></dd></div>
					<?php endif; ?>
					<div><dt><?php esc_html_e( 'Status', 'stackmime-forms' ); ?></dt><dd><?php echo esc_html( $statuses[ $entry->status ] ?? $entry->status ); ?><?php echo $entry->spam_reason ? ' (' . esc_html( $entry->spam_reason ) . ')' : ''; ?></dd></div>
					<div><dt><?php esc_html_e( 'Email alert', 'stackmime-forms' ); ?></dt><dd>
						<?php
						if ( 'sent' === $entry->email_status ) {
							echo '<span class="smui-pill smui-pill--ok">' . esc_html__( 'Sent', 'stackmime-forms' ) . '</span>';
						} elseif ( 'failed' === $entry->email_status ) {
							echo '<span class="smui-pill smui-pill--bad">' . esc_html__( 'Failed', 'stackmime-forms' ) . '</span><br><small>' . esc_html( (string) $entry->email_error ) . '</small>';
						} else {
							echo '<span class="smui-pill">' . esc_html__( 'Not sent', 'stackmime-forms' ) . '</span>';
						}
						?>
					</dd></div>
				</dl>
			</div>
			<div class="smui-card-foot smf-actions">
				<a class="smui-btn smui-btn--sm" href="<?php echo esc_url( $link( 'resend' ) ); ?>"><?php esc_html_e( 'Resend email alert', 'stackmime-forms' ); ?></a>
				<?php if ( 'spam' === $entry->status ) : ?>
					<a class="smui-btn smui-btn--ghost smui-btn--sm" href="<?php echo esc_url( $link( 'notspam' ) ); ?>"><?php esc_html_e( 'Not spam', 'stackmime-forms' ); ?></a>
				<?php elseif ( 'trash' !== $entry->status ) : ?>
					<?php if ( 'new' === $entry->status ) : ?>
						<a class="smui-btn smui-btn--ghost smui-btn--sm" href="<?php echo esc_url( $link( 'read' ) ); ?>"><?php esc_html_e( 'Mark as read', 'stackmime-forms' ); ?></a>
					<?php else : ?>
						<a class="smui-btn smui-btn--ghost smui-btn--sm" href="<?php echo esc_url( $link( 'new' ) ); ?>"><?php esc_html_e( 'Mark unread', 'stackmime-forms' ); ?></a>
					<?php endif; ?>
					<a class="smui-btn smui-btn--ghost smui-btn--sm" href="<?php echo esc_url( $link( 'spam' ) ); ?>"><?php esc_html_e( 'Spam', 'stackmime-forms' ); ?></a>
				<?php endif; ?>
				<?php if ( 'trash' === $entry->status ) : ?>
					<a class="smui-btn smui-btn--ghost smui-btn--sm" href="<?php echo esc_url( $link( 'restore' ) ); ?>"><?php esc_html_e( 'Restore', 'stackmime-forms' ); ?></a>
					<a class="smui-btn smui-btn--danger smui-btn--sm" href="<?php echo esc_url( $link( 'delete' ) ); ?>" data-confirm="<?php esc_attr_e( 'Delete this entry permanently?', 'stackmime-forms' ); ?>"><?php esc_html_e( 'Delete permanently', 'stackmime-forms' ); ?></a>
				<?php else : ?>
					<a class="smui-btn smui-btn--danger smui-btn--sm" href="<?php echo esc_url( $link( 'trash' ) ); ?>"><?php esc_html_e( 'Trash', 'stackmime-forms' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Apply one action to one entry.
 *
 * @param int    $id Entry ID.
 * @param string $op Action.
 * @return string Message.
 */
function stackmime_forms_apply_action( $id, $op ) {
	switch ( $op ) {
		case 'read':
		case 'new':
		case 'spam':
		case 'trash':
			stackmime_forms_update( $id, array( 'status' => $op ) );
			return __( 'Updated.', 'stackmime-forms' );
		case 'restore':
		case 'notspam':
			stackmime_forms_update( $id, array( 'status' => 'read' ) );
			return __( 'Restored.', 'stackmime-forms' );
		case 'delete':
			stackmime_forms_delete( $id );
			return __( 'Deleted.', 'stackmime-forms' );
		case 'resend':
			return stackmime_forms_send_notification( $id ) ? __( 'Email alert sent again.', 'stackmime-forms' ) : __( 'The email alert failed again. Check your site\'s email settings.', 'stackmime-forms' );
	}
	return '';
}

add_action(
	'admin_post_stackmime_forms_entry_action',
	function () {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the nonce is checked next, and is tied to this ID.
		if ( ! current_user_can( stackmime_forms_cap() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'stackmime-forms' ), 403 );
		}
		check_admin_referer( 'stackmime_forms_entry_' . $id );
		$op  = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
		$msg = stackmime_forms_apply_action( $id, $op );
		$url = in_array( $op, array( 'resend', 'notspam', 'read' ), true )
			? admin_url( 'admin.php?page=stackmime-forms&entry=' . $id )
			: admin_url( 'admin.php?page=stackmime-forms' );
		wp_safe_redirect( add_query_arg( 'done', rawurlencode( $msg ), $url ) );
		exit;
	}
);

/**
 * Bulk actions are posted back to the entries screen and handled before any output.
 */
add_action(
	'load-toplevel_page_stackmime-forms',
	function () {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) || empty( $_POST['ids'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is checked below before anything changes.
			return;
		}
		if ( ! current_user_can( stackmime_forms_cap() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'stackmime-forms' ), 403 );
		}
		check_admin_referer( 'bulk-entries' );
		$op = sanitize_key( wp_unslash( $_POST['action'] ?? '-1' ) );
		if ( '' === $op || '-1' === $op ) {
			$op = sanitize_key( wp_unslash( $_POST['action2'] ?? '' ) );
		}
		$ids = array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) );
		$n   = 0;
		foreach ( $ids as $id ) {
			if ( $id && in_array( $op, array( 'read', 'new', 'spam', 'trash', 'restore', 'notspam', 'delete' ), true ) ) {
				stackmime_forms_apply_action( $id, $op );
				++$n;
			}
		}
		wp_safe_redirect( add_query_arg( 'done', rawurlencode( sprintf( /* translators: %d: number of entries. */ _n( '%d entry updated.', '%d entries updated.', $n, 'stackmime-forms' ), $n ) ), wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=stackmime-forms' ) ) );
		exit;
	}
);

/**
 * CSV export (opens cleanly in Excel; cells can't run formulas).
 */
add_action(
	'admin_post_stackmime_forms_export',
	function () {
		if ( ! current_user_can( stackmime_forms_cap() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'stackmime-forms' ), 403 );
		}
		check_admin_referer( 'stackmime_forms_export' );
		$form_id = isset( $_GET['form'] ) ? sanitize_key( $_GET['form'] ) : '';
		$status  = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : 'all';
		$result  = stackmime_forms_query(
			array(
				'form'     => $form_id,
				'status'   => $status,
				'per_page' => 100000,
				'page'     => 1,
			)
		);
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=entries-' . ( $form_id ? $form_id . '-' : '' ) . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		stackmime_forms_write_csv( $out, $result['rows'] );
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
);

/**
 * Save settings.
 */
add_action(
	'admin_post_stackmime_forms_save',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'stackmime-forms' ), 403 );
		}
		check_admin_referer( 'stackmime_forms_save' );
		$in = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field.
		$to = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) ( $in['notify_to'] ?? '' ) ) ) ), 'is_email' );
		update_option(
			'stackmime_forms_settings',
			array(
				'notify_to'           => implode( ', ', $to ),
				'autoreply'           => empty( $in['autoreply'] ) ? 0 : 1,
				'autoreply_subject'   => sanitize_text_field( $in['autoreply_subject'] ?? '' ),
				'autoreply_body'      => sanitize_textarea_field( $in['autoreply_body'] ?? '' ),
				'help_phone'          => sanitize_text_field( $in['help_phone'] ?? '' ),
				'style'               => in_array( $in['style'] ?? '', array( 'clean', 'none' ), true ) ? $in['style'] : 'clean',
				'accent'              => (string) sanitize_hex_color( (string) ( $in['accent'] ?? '' ) ),
				'min_seconds'         => min( 20, max( 1, absint( $in['min_seconds'] ?? 3 ) ) ),
				'rate_limit'          => min( 50, max( 1, absint( $in['rate_limit'] ?? 5 ) ) ),
				'max_links'           => min( 20, absint( $in['max_links'] ?? 2 ) ),
				'retention_days'      => min( 3650, absint( $in['retention_days'] ?? 0 ) ),
				'delete_on_uninstall' => empty( $in['delete_on_uninstall'] ) ? 0 : 1,
			),
			false
		);
		wp_safe_redirect( admin_url( 'admin.php?page=stackmime-forms-settings&saved=1' ) );
		exit;
	}
);

/**
 * Settings screen.
 */
function stackmime_forms_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = stackmime_forms_settings();
	echo '<div class="wrap smui">';
	stackmime_forms_admin_header( 'settings' );
	stackmime_forms_ui_open( true );
	if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		stackmime_forms_ui_alert( 'ok', __( 'Settings saved.', 'stackmime-forms' ) );
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="smui-main">
		<input type="hidden" name="action" value="stackmime_forms_save">
		<?php wp_nonce_field( 'stackmime_forms_save' ); ?>
		<div class="smui-card">
			<div class="smui-card-head"><div><h2><?php esc_html_e( 'Email alerts', 'stackmime-forms' ); ?></h2><p><?php esc_html_e( 'Defaults for every form. Each form can override them in the builder.', 'stackmime-forms' ); ?></p></div></div>
			<div class="smui-card-body">
				<div class="smui-row">
					<label class="smui-label" for="notify_to"><?php esc_html_e( 'Send new entries to', 'stackmime-forms' ); ?></label>
					<div><input type="text" class="smui-w-full" id="notify_to" name="notify_to" value="<?php echo esc_attr( $s['notify_to'] ); ?>"><p class="smui-help"><?php esc_html_e( 'One or more emails, separated by commas.', 'stackmime-forms' ); ?></p></div>
				</div>
				<div class="smui-row">
					<label class="smui-label" for="help_phone"><?php esc_html_e( 'Phone shown if sending fails', 'stackmime-forms' ); ?> <small><?php esc_html_e( 'Optional', 'stackmime-forms' ); ?></small></label>
					<div><input type="text" class="smui-w-full" id="help_phone" name="help_phone" value="<?php echo esc_attr( $s['help_phone'] ); ?>"><p class="smui-help"><?php esc_html_e( 'If a visitor\'s message can\'t be sent, they are asked to call this number.', 'stackmime-forms' ); ?></p></div>
				</div>
			</div>
		</div>
		<div class="smui-card">
			<div class="smui-card-head"><div><h2><?php esc_html_e( 'Auto-reply', 'stackmime-forms' ); ?></h2><p><?php esc_html_e( 'A confirmation email to the person who filled in the form.', 'stackmime-forms' ); ?></p></div></div>
			<div class="smui-card-body">
				<div class="smui-row">
					<span class="smui-label"><?php esc_html_e( 'Auto-reply', 'stackmime-forms' ); ?></span>
					<div><?php stackmime_forms_ui_toggle( 'autoreply', $s['autoreply'], __( 'Send a confirmation when the sender gives an email address', 'stackmime-forms' ) ); ?></div>
				</div>
				<div class="smui-row">
					<label class="smui-label" for="autoreply_subject"><?php esc_html_e( 'Subject', 'stackmime-forms' ); ?></label>
					<div><input type="text" class="smui-w-full" id="autoreply_subject" name="autoreply_subject" value="<?php echo esc_attr( $s['autoreply_subject'] ); ?>"></div>
				</div>
				<div class="smui-row">
					<label class="smui-label" for="autoreply_body"><?php esc_html_e( 'Message', 'stackmime-forms' ); ?></label>
					<div><textarea class="smui-w-full" rows="7" id="autoreply_body" name="autoreply_body"><?php echo esc_textarea( $s['autoreply_body'] ); ?></textarea><p class="smui-help"><?php esc_html_e( 'Use {name} for the sender\'s first name, {site} for your site name, {entry} for the entry number, or any field key such as {company}.', 'stackmime-forms' ); ?></p></div>
				</div>
			</div>
		</div>
		<div class="smui-card">
			<div class="smui-card-head"><div><h2><?php esc_html_e( 'Look', 'stackmime-forms' ); ?></h2></div></div>
			<div class="smui-card-body">
				<div class="smui-row">
					<span class="smui-label"><?php esc_html_e( 'Form style', 'stackmime-forms' ); ?></span>
					<fieldset class="smui-choices">
						<legend class="smui-sr"><?php esc_html_e( 'Form style', 'stackmime-forms' ); ?></legend>
						<label class="smui-choice"><input type="radio" name="style" value="clean" <?php checked( $s['style'], 'clean' ); ?>><span><b><?php esc_html_e( 'Clean', 'stackmime-forms' ); ?></b><small><?php esc_html_e( 'Modern fields that use your theme\'s fonts.', 'stackmime-forms' ); ?></small></span></label>
						<label class="smui-choice"><input type="radio" name="style" value="none" <?php checked( $s['style'], 'none' ); ?>><span><b><?php esc_html_e( 'No styles', 'stackmime-forms' ); ?></b><small><?php esc_html_e( 'Your theme styles the forms.', 'stackmime-forms' ); ?></small></span></label>
					</fieldset>
				</div>
				<div class="smui-row">
					<label class="smui-label" for="accent"><?php esc_html_e( 'Accent colour', 'stackmime-forms' ); ?> <small><?php esc_html_e( 'Button and focus colour', 'stackmime-forms' ); ?></small></label>
					<div class="smui-inline">
						<input type="text" id="accent" name="accent" value="<?php echo esc_attr( $s['accent'] ); ?>" placeholder="#1f2937" class="smui-w-sm" pattern="#[0-9a-fA-F]{3,6}">
						<span class="smui-help" style="margin:0"><?php esc_html_e( 'Leave empty to use your theme\'s primary colour.', 'stackmime-forms' ); ?></span>
					</div>
				</div>
			</div>
		</div>
		<div class="smui-card">
			<div class="smui-card-head"><div><h2><?php esc_html_e( 'Spam protection', 'stackmime-forms' ); ?></h2><p><?php esc_html_e( 'Invisible checks: no puzzles, no third-party services, no cookies.', 'stackmime-forms' ); ?></p></div></div>
			<div class="smui-card-body">
				<div class="smui-row">
					<label class="smui-label" for="min_seconds"><?php esc_html_e( 'Minimum time on page', 'stackmime-forms' ); ?></label>
					<div><span class="smui-inline"><input type="number" min="1" max="20" id="min_seconds" name="min_seconds" value="<?php echo (int) $s['min_seconds']; ?>" class="smui-w-sm"> <?php esc_html_e( 'seconds', 'stackmime-forms' ); ?></span><p class="smui-help"><?php esc_html_e( 'Bots submit instantly. Real people never notice this.', 'stackmime-forms' ); ?></p></div>
				</div>
				<div class="smui-row">
					<label class="smui-label" for="rate_limit"><?php esc_html_e( 'Messages per visitor', 'stackmime-forms' ); ?></label>
					<div class="smui-inline"><input type="number" min="1" max="50" id="rate_limit" name="rate_limit" value="<?php echo (int) $s['rate_limit']; ?>" class="smui-w-sm"> <?php esc_html_e( 'per 10 minutes', 'stackmime-forms' ); ?></div>
				</div>
				<div class="smui-row">
					<label class="smui-label" for="max_links"><?php esc_html_e( 'Links allowed in a message', 'stackmime-forms' ); ?></label>
					<div><input type="number" min="0" max="20" id="max_links" name="max_links" value="<?php echo (int) $s['max_links']; ?>" class="smui-w-sm"></div>
				</div>
			</div>
		</div>
		<div class="smui-card">
			<div class="smui-card-head"><div><h2><?php esc_html_e( 'Data and privacy', 'stackmime-forms' ); ?></h2></div></div>
			<div class="smui-card-body">
				<div class="smui-row">
					<label class="smui-label" for="retention_days"><?php esc_html_e( 'Delete entries after', 'stackmime-forms' ); ?></label>
					<div><span class="smui-inline"><input type="number" min="0" max="3650" id="retention_days" name="retention_days" value="<?php echo (int) $s['retention_days']; ?>" class="smui-w-sm"> <?php esc_html_e( 'days', 'stackmime-forms' ); ?></span><p class="smui-help"><?php esc_html_e( '0 keeps them until you delete them. Spam and trash are always removed after 30 days. Visitor IP addresses are never stored, only a one-way hash for rate limiting.', 'stackmime-forms' ); ?></p></div>
				</div>
				<div class="smui-row">
					<span class="smui-label"><?php esc_html_e( 'Uninstall', 'stackmime-forms' ); ?></span>
					<div><?php stackmime_forms_ui_toggle( 'delete_on_uninstall', $s['delete_on_uninstall'], __( 'Delete all forms, entries and settings when the plugin is deleted', 'stackmime-forms' ) ); ?></div>
				</div>
			</div>
			<div class="smui-card-foot"><button type="submit" class="smui-btn"><?php esc_html_e( 'Save settings', 'stackmime-forms' ); ?></button></div>
		</div>
	</form>
	<?php
	stackmime_forms_ui_close( true );
	echo '</div>';
}
