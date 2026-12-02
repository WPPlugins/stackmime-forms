<?php
/**
 * Entries list table.
 *
 * @package StackMime\Forms
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Entries list table.
 */
class StackMime_Forms_List_Table extends WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'entry',
				'plural'   => 'entries',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Columns.
	 */
	public function get_columns() {
		return array(
			'cb'      => '<input type="checkbox">',
			'contact' => __( 'From', 'stackmime-forms' ),
			'summary' => __( 'Details', 'stackmime-forms' ),
			'form'    => __( 'Form', 'stackmime-forms' ),
			'email'   => __( 'Email alert', 'stackmime-forms' ),
			'date'    => __( 'Received', 'stackmime-forms' ),
		);
	}

	/**
	 * Status tabs.
	 */
	protected function get_views() {
		$counts  = stackmime_forms_status_counts();
		$current = $this->current_status();
		$base    = admin_url( 'admin.php?page=stackmime-forms' );
		$views   = array(
			'all'   => array( __( 'Inbox', 'stackmime-forms' ), $counts['new'] + $counts['read'] ),
			'new'   => array( __( 'Unread', 'stackmime-forms' ), $counts['new'] ),
			'spam'  => array( __( 'Spam', 'stackmime-forms' ), $counts['spam'] ),
			'trash' => array( __( 'Trash', 'stackmime-forms' ), $counts['trash'] ),
		);
		$out     = array();
		foreach ( $views as $key => $view ) {
			$out[ $key ] = sprintf(
				'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
				esc_url( add_query_arg( 'status', $key, $base ) ),
				$current === $key ? ' class="current" aria-current="page"' : '',
				esc_html( $view[0] ),
				(int) $view[1]
			);
		}
		return $out;
	}

	/**
	 * Current status filter.
	 */
	public function current_status() {
		$s = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return in_array( $s, array( 'all', 'new', 'spam', 'trash' ), true ) ? $s : 'all';
	}

	/**
	 * Bulk actions.
	 */
	protected function get_bulk_actions() {
		if ( 'trash' === $this->current_status() ) {
			return array(
				'restore' => __( 'Restore', 'stackmime-forms' ),
				'delete'  => __( 'Delete permanently', 'stackmime-forms' ),
			);
		}
		if ( 'spam' === $this->current_status() ) {
			return array(
				'notspam' => __( 'Not spam', 'stackmime-forms' ),
				'delete'  => __( 'Delete permanently', 'stackmime-forms' ),
			);
		}
		return array(
			'read'  => __( 'Mark as read', 'stackmime-forms' ),
			'new'   => __( 'Mark as unread', 'stackmime-forms' ),
			'spam'  => __( 'Mark as spam', 'stackmime-forms' ),
			'trash' => __( 'Move to trash', 'stackmime-forms' ),
		);
	}

	/**
	 * Form filter dropdown.
	 *
	 * @param string $which Position.
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		$current = isset( $_GET['form'] ) ? sanitize_key( $_GET['form'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="alignleft actions"><label class="screen-reader-text" for="smf-form-filter">' . esc_html__( 'Form', 'stackmime-forms' ) . '</label><select name="form" id="smf-form-filter"><option value="">' . esc_html__( 'All forms', 'stackmime-forms' ) . '</option>';
		foreach ( stackmime_forms_all() as $id => $form ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $id ), selected( $current, $id, false ), esc_html( $form['title'] ) );
		}
		echo '</select>';
		submit_button( __( 'Filter', 'stackmime-forms' ), '', 'filter_action', false );
		$export = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'stackmime_forms_export',
					'form'   => $current,
					'status' => $this->current_status(),
				),
				admin_url( 'admin-post.php' )
			),
			'stackmime_forms_export'
		);
		printf( ' <a href="%s" class="button">%s</a>', esc_url( $export ), esc_html__( 'Export CSV', 'stackmime-forms' ) );
		echo '</div>';
	}

	/**
	 * Load rows.
	 */
	public function prepare_items() {
		$per_page = 25;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$result = stackmime_forms_query(
			array(
				'form'     => isset( $_GET['form'] ) ? sanitize_key( $_GET['form'] ) : '',
				'status'   => $this->current_status(),
				'search'   => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
				'per_page' => $per_page,
				'page'     => $this->get_pagenum(),
			)
		);
		// phpcs:enable
		$this->items           = $result['rows'];
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$this->set_pagination_args(
			array(
				'total_items' => $result['total'],
				'per_page'    => $per_page,
			)
		);
	}

	/**
	 * Checkbox column.
	 *
	 * @param object $item Row.
	 */
	protected function column_cb( $item ) {
		return '<input type="checkbox" name="ids[]" value="' . (int) $item->id . '">';
	}

	/**
	 * Name, phone, email.
	 *
	 * @param object $item Row.
	 */
	protected function column_contact( $item ) {
		$f    = stackmime_forms_entry_contact( stackmime_forms_get( $item->form_id ), $item->fields );
		$name = '' !== $f['name'] ? $f['name'] : ( '' !== $f['email'] ? $f['email'] : sprintf( /* translators: %d: entry number. */ __( 'Entry #%d', 'stackmime-forms' ), (int) $item->id ) );
		$view = stackmime_forms_entry_url( $item->id );
		$out  = '<a href="' . esc_url( $view ) . '" style="' . ( 'new' === $item->status ? 'font-weight:700' : '' ) . '">' . esc_html( $name ) . '</a>';
		if ( 'new' === $item->status ) {
			$out .= ' <span class="smf-new">' . esc_html__( 'New', 'stackmime-forms' ) . '</span>';
		}
		$lines = array();
		if ( ! empty( $f['phone'] ) ) {
			$lines[] = '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $f['phone'] ) ) . '">' . esc_html( $f['phone'] ) . '</a>';
		}
		if ( ! empty( $f['email'] ) && $f['email'] !== $name ) {
			$lines[] = '<a href="mailto:' . esc_attr( $f['email'] ) . '">' . esc_html( $f['email'] ) . '</a>';
		}
		if ( $lines ) {
			$out .= '<br>' . implode( ' · ', $lines );
		}
		if ( 'spam' === $item->status && $item->spam_reason ) {
			/* translators: %s: reason code. */
			$out .= '<br><em>' . esc_html( sprintf( __( 'Spam check: %s', 'stackmime-forms' ), $item->spam_reason ) ) . '</em>';
		}
		return $out . $this->row_actions( $this->actions_for( $item ) );
	}

	/**
	 * Row action links.
	 *
	 * @param object $item Row.
	 */
	private function actions_for( $item ) {
		$link    = function ( $op ) use ( $item ) {
			return esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=stackmime_forms_entry_action&do=' . $op . '&id=' . (int) $item->id ), 'stackmime_forms_entry_' . (int) $item->id ) );
		};
		$actions = array( 'view' => '<a href="' . esc_url( stackmime_forms_entry_url( $item->id ) ) . '">' . esc_html__( 'View', 'stackmime-forms' ) . '</a>' );
		if ( 'trash' === $item->status ) {
			$actions['restore'] = '<a href="' . $link( 'restore' ) . '">' . esc_html__( 'Restore', 'stackmime-forms' ) . '</a>';
			$actions['delete']  = '<a href="' . $link( 'delete' ) . '" class="submitdelete" data-confirm="' . esc_attr__( 'Delete this entry permanently?', 'stackmime-forms' ) . '">' . esc_html__( 'Delete permanently', 'stackmime-forms' ) . '</a>';
		} elseif ( 'spam' === $item->status ) {
			$actions['notspam'] = '<a href="' . $link( 'notspam' ) . '">' . esc_html__( 'Not spam', 'stackmime-forms' ) . '</a>';
			$actions['delete']  = '<a href="' . $link( 'delete' ) . '" class="submitdelete">' . esc_html__( 'Delete permanently', 'stackmime-forms' ) . '</a>';
		} else {
			$actions['spam']  = '<a href="' . $link( 'spam' ) . '">' . esc_html__( 'Spam', 'stackmime-forms' ) . '</a>';
			$actions['trash'] = '<a href="' . $link( 'trash' ) . '" class="submitdelete">' . esc_html__( 'Trash', 'stackmime-forms' ) . '</a>';
		}
		return $actions;
	}

	/**
	 * Short summary of the main fields.
	 *
	 * @param object $item Row.
	 */
	protected function column_summary( $item ) {
		$form = stackmime_forms_get( $item->form_id );
		if ( ! $form ) {
			return '';
		}
		$bits = array();
		$keys = $form['summary'];
		if ( ! $keys ) {
			foreach ( $form['fields'] as $key => $field ) {
				if ( in_array( $field['type'], array( 'textarea', 'select', 'radio' ), true ) ) {
					$keys[] = $key;
					if ( count( $keys ) >= 2 ) {
						break;
					}
				}
			}
		}
		foreach ( $keys as $key ) {
			if ( ! empty( $item->fields[ $key ] ) && isset( $form['fields'][ $key ] ) ) {
				$bits[] = esc_html( wp_html_excerpt( stackmime_forms_display_value( $form['fields'][ $key ], $item->fields[ $key ] ), 80, '…' ) );
			}
		}
		return implode( '<br>', $bits );
	}

	/**
	 * Form title.
	 *
	 * @param object $item Row.
	 */
	protected function column_form( $item ) {
		$form = stackmime_forms_get( $item->form_id );
		return esc_html( $form ? $form['title'] : $item->form_id );
	}

	/**
	 * Email delivery status.
	 *
	 * @param object $item Row.
	 */
	protected function column_email( $item ) {
		if ( 'sent' === $item->email_status ) {
			return '<span class="smui-pill smui-pill--ok">' . esc_html__( 'Sent', 'stackmime-forms' ) . '</span>';
		}
		if ( 'failed' === $item->email_status ) {
			return '<span class="smui-pill smui-pill--bad" title="' . esc_attr( (string) $item->email_error ) . '">' . esc_html__( 'Failed', 'stackmime-forms' ) . '</span>';
		}
		return '—';
	}

	/**
	 * Date received.
	 *
	 * @param object $item Row.
	 */
	protected function column_date( $item ) {
		$ts = strtotime( $item->created_at . ' UTC' );
		return esc_html( wp_date( get_option( 'date_format' ), $ts ) ) . '<br><span style="color:#646970">' . esc_html( wp_date( get_option( 'time_format' ), $ts ) ) . '</span>';
	}

	/**
	 * Empty state.
	 */
	public function no_items() {
		esc_html_e( 'No entries yet. They will appear here as soon as someone fills in a form.', 'stackmime-forms' );
	}
}
