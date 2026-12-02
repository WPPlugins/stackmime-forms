<?php
/**
 * Shared admin UI helpers: header, tabs, cards, toggles and the sidebar.
 *
 * @package StackMimeForms
 */

defined( 'ABSPATH' ) || exit;

/**
 * A stackmime.com address for this plugin, tagged so StackMIME can see which screen a visit came from.
 * Links only: nothing is sent anywhere unless the user clicks.
 *
 * @param string $path    Path under the plugin's page, e.g. 'docs/'. Empty for the plugin's page.
 * @param string $content Where the link sits (utm_content).
 */
function stackmime_forms_store_url( $path = '', $content = 'settings' ) {
	$base = 'https://stackmime.com/plugins/' . ( 'hub' === $path ? '' : 'stackmime-forms/' . ltrim( $path, '/' ) );
	return add_query_arg(
		array(
			'utm_source'   => 'wordpress',
			'utm_medium'   => 'plugin',
			'utm_campaign' => 'stackmime-forms',
			'utm_content'  => sanitize_key( $content ),
		),
		$base
	);
}

/**
 * A page on stackmime.com (services), tagged the same way as the store links.
 *
 * @param string $path    Path, e.g. '/website-redesign/' or '/#check'.
 * @param string $content Where the link sits (utm_content).
 */
function stackmime_forms_site_url( $path, $content = 'guide' ) {
	$parts = explode( '#', $path, 2 );
	$url   = add_query_arg(
		array(
			'utm_source'   => 'wordpress',
			'utm_medium'   => 'plugin',
			'utm_campaign' => 'stackmime-forms',
			'utm_content'  => sanitize_key( $content ),
		),
		'https://stackmime.com' . $parts[0]
	);
	return isset( $parts[1] ) ? $url . '#' . $parts[1] : $url;
}

/**
 * Header with the plugin name, links and tabs.
 *
 * @param array $args {
 *     @type string $title   Screen title.
 *     @type string $sub     One-line description.
 *     @type array  $tabs    key => array( label, url, count ).
 *     @type string $current Current tab key.
 * }
 */
function stackmime_forms_ui_header( $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'title'   => 'StackMime Forms',
			'sub'     => '',
			'tabs'    => array(),
			'current' => '',
		)
	);
	?>
	<div class="smui-head">
		<div class="smui-brand">
			<span class="smui-logo" aria-hidden="true"><?php echo stackmime_forms_ui_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
			<div>
				<h1 class="smui-title"><?php echo esc_html( $args['title'] ); ?><span class="smui-ver">v<?php echo esc_html( STACKMIME_FORMS_VERSION ); ?></span></h1>
				<?php if ( $args['sub'] ) : ?>
					<p class="smui-sub"><?php echo esc_html( $args['sub'] ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<nav class="smui-head-links" aria-label="<?php esc_attr_e( 'Help and resources', 'stackmime-forms' ); ?>">
			<a href="<?php echo esc_url( stackmime_forms_store_url( 'docs/', 'header' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Docs', 'stackmime-forms' ); ?></a>
			<a href="<?php echo esc_url( 'https://wordpress.org/support/plugin/stackmime-forms/' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Support', 'stackmime-forms' ); ?></a>
			<?php if ( apply_filters( 'stackmime_forms_show_pro_card', true ) ) : ?>
				<a class="smui-pro-link" href="<?php echo esc_url( stackmime_forms_store_url( '', 'header' ) . '#pro' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'stackmime-forms' ); ?></a>
			<?php endif; ?>
		</nav>
	</div>
	<?php if ( $args['tabs'] ) : ?>
		<nav class="smui-tabs" aria-label="<?php esc_attr_e( 'Sections', 'stackmime-forms' ); ?>">
			<?php foreach ( $args['tabs'] as $key => $tab ) : ?>
				<a href="<?php echo esc_url( $tab[1] ); ?>"<?php echo $key === $args['current'] ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( $tab[0] ); ?>
					<?php if ( isset( $tab[2] ) && '' !== (string) $tab[2] ) : ?>
						<span class="smui-count"><?php echo esc_html( number_format_i18n( (int) $tab[2] ) ); ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</nav>
	<?php else : ?>
		<div class="smui-tabs" style="min-height:0;padding:0;border:0;margin-bottom:24px"></div>
	<?php endif; ?>
	<?php
	// Core and other plugins print notices after the first h1/h2 in .wrap; this keeps them under the header.
	echo '<hr class="wp-header-end" style="display:none">';
}

/**
 * Open the body grid.
 *
 * @param bool $sidebar Show the sidebar.
 */
function stackmime_forms_ui_open( $sidebar = true ) {
	echo '<div class="smui-body' . ( $sidebar ? '' : ' smui-body--full' ) . '"><div class="smui-main">';
}

/**
 * Close the body grid (with the sidebar if asked) and print the footer line.
 *
 * @param bool $sidebar Show the sidebar.
 */
function stackmime_forms_ui_close( $sidebar = true ) {
	echo '</div>';
	if ( $sidebar ) {
		stackmime_forms_ui_sidebar();
	}
	echo '</div>';
	?>
	<p class="smui-foot">
		<?php
		printf(
			/* translators: %s: StackMIME link. */
			esc_html__( 'StackMime Forms is free software by %s.', 'stackmime-forms' ),
			'<a href="' . esc_url( stackmime_forms_store_url( 'hub', 'footer' ) ) . '" target="_blank" rel="noopener">StackMIME</a>'
		);
		?>
	</p>
	<?php
}

/**
 * Sidebar: Pro, custom work, review request and the other StackMIME plugins.
 */
function stackmime_forms_ui_sidebar() {
	$features = stackmime_forms_pro_features();
	?>
	<aside class="smui-side" aria-label="<?php esc_attr_e( 'More from StackMIME', 'stackmime-forms' ); ?>">
		<?php
		/**
		 * Show the Pro add-on card. A Pro add-on turns it off once it is installed.
		 *
		 * @param bool $show Show the card.
		 */
		if ( apply_filters( 'stackmime_forms_show_pro_card', true ) ) :
			?>
		<div class="smui-side-card smui-side-card--pro">
			<span class="smui-badge"><?php esc_html_e( 'Pro add-on', 'stackmime-forms' ); ?></span>
			<h3><?php echo esc_html( stackmime_forms_pro_title() ); ?></h3>
			<p><?php esc_html_e( 'Everything here stays free. Pro is a separate add-on for sites that need more.', 'stackmime-forms' ); ?></p>
			<ul>
				<?php foreach ( $features as $feature ) : ?>
					<li><?php echo esc_html( $feature ); ?></li>
				<?php endforeach; ?>
			</ul>
			<a class="smui-btn smui-btn--accent" href="<?php echo esc_url( stackmime_forms_store_url( '', 'sidebar' ) . '#pro' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See Pro features', 'stackmime-forms' ); ?></a>
		</div>
		<?php endif; ?>
		<div class="smui-side-card">
			<h3><?php esc_html_e( 'Need something custom?', 'stackmime-forms' ); ?></h3>
			<p><?php esc_html_e( 'StackMIME builds custom features, integrations and complete websites on top of this plugin.', 'stackmime-forms' ); ?></p>
			<a class="smui-btn smui-btn--ghost" href="<?php echo esc_url( stackmime_forms_store_url( 'hub', 'custom' ) . '#custom' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ask for a quote', 'stackmime-forms' ); ?></a>
		</div>
		<div class="smui-side-card">
			<h3><?php esc_html_e( 'Find it useful?', 'stackmime-forms' ); ?></h3>
			<p><?php esc_html_e( 'A short review on WordPress.org helps other site owners find it.', 'stackmime-forms' ); ?></p>
			<a class="smui-btn smui-btn--ghost" href="<?php echo esc_url( 'https://wordpress.org/support/plugin/stackmime-forms/reviews/#new-post' ); ?>" target="_blank" rel="noopener"><span class="smui-stars" aria-hidden="true">★★★★★</span> <?php esc_html_e( 'Leave a review', 'stackmime-forms' ); ?></a>
		</div>
		<?php stackmime_forms_ui_family(); ?>
	</aside>
	<?php
}

/**
 * The other free StackMIME plugins, with an install link for those not on this site.
 */
function stackmime_forms_ui_family() {
	$all = array(
		'stackmime-forms'       => array( 'StackMime Forms', __( 'Contact and quote forms with saved entries.', 'stackmime-forms' ) ),
		'stackmime-mail'        => array( 'StackMime Mail', __( 'SMTP and Gmail sending with an email log.', 'stackmime-forms' ) ),
		'stackmime-seo'         => array( 'StackMime SEO', __( 'Titles, schema, redirects and a 404 log.', 'stackmime-forms' ) ),
		'stackmime-maintenance' => array( 'StackMime Maintenance', __( 'Maintenance and coming soon pages.', 'stackmime-forms' ) ),
	);
	unset( $all['stackmime-forms'] );
	$items = array();
	foreach ( $all as $slug => $info ) {
		if ( is_dir( WP_PLUGIN_DIR . '/' . $slug ) ) {
			continue;
		}
		$items[ $slug ] = $info;
	}
	if ( ! $items || ! current_user_can( 'install_plugins' ) ) {
		return;
	}
	?>
	<div class="smui-side-card">
		<h3><?php esc_html_e( 'More free StackMIME plugins', 'stackmime-forms' ); ?></h3>
		<ul class="smui-family">
			<?php foreach ( $items as $slug => $info ) : ?>
				<li>
					<a href="<?php echo esc_url( admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . $slug . '&TB_iframe=true&width=772&height=700' ) ); ?>" class="thickbox open-plugin-details-modal">
						<b><?php echo esc_html( $info[0] ); ?></b>
						<small><?php echo esc_html( $info[1] ); ?></small>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
}

/**
 * Toggle switch (a real checkbox underneath).
 *
 * @param string $name    Field name.
 * @param bool   $checked Checked.
 * @param string $label   Label.
 * @param string $help    Optional line under the label.
 * @param string $id      Optional ID.
 */
function stackmime_forms_ui_toggle( $name, $checked, $label, $help = '', $id = '' ) {
	$id = $id ? $id : 'smui-' . sanitize_html_class( str_replace( array( '[', ']' ), '-', $name ) );
	?>
	<label class="smui-toggle" for="<?php echo esc_attr( $id ); ?>">
		<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( (bool) $checked ); ?>>
		<span class="smui-switch" aria-hidden="true"></span>
		<span class="smui-toggle-text"><?php echo esc_html( $label ); ?>
			<?php if ( $help ) : ?>
				<small><?php echo esc_html( $help ); ?></small>
			<?php endif; ?>
		</span>
	</label>
	<?php
}

/**
 * A message box.
 *
 * @param string $type ok|bad|warn|info.
 * @param string $text Text (plain, escaped here).
 */
function stackmime_forms_ui_alert( $type, $text ) {
	$class = 'info' === $type ? '' : ' smui-alert--' . $type;
	echo '<div class="smui-alert' . esc_attr( $class ) . '" role="' . ( 'bad' === $type ? 'alert' : 'status' ) . '"><p>' . esc_html( $text ) . '</p></div>';
}

/**
 * Load the admin styles on this plugin's screens only.
 *
 * @param string $url Plugin base URL.
 */
function stackmime_forms_ui_enqueue( $url ) {
	wp_enqueue_style( 'stackmime-forms-admin', $url . 'assets/admin/smui.css', array(), STACKMIME_FORMS_VERSION );
	add_thickbox();
}

/**
 * Body class for our screens (lets the grey page background match the cards).
 */
add_filter(
	'admin_body_class',
	function ( $classes ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && false !== strpos( (string) $screen->id, 'stackmime-forms' ) ) {
			$classes .= ' smui-screen';
		}
		return $classes;
	}
);

/**
 * The "Getting started" screen body.
 *
 * @param array $g {
 *     @type string $title Hero heading.
 *     @type string $intro Hero text.
 *     @type array  $hero  Button: array( label, url ).
 *     @type array  $steps List of array( title, text, url, button label ). url may be empty.
 *     @type array  $tips  List of array( title, text ).
 *     @type array  $faq   List of array( question, answer ).
 *     @type array  $service StackMIME service card: array( title, text, button label, path on stackmime.com ).
 * }
 */
function stackmime_forms_ui_guide( $g ) {
	?>
	<div class="smui-guide-hero">
		<div>
			<h2><?php echo esc_html( $g['title'] ); ?></h2>
			<p><?php echo esc_html( $g['intro'] ); ?></p>
		</div>
		<?php if ( ! empty( $g['hero'] ) ) : ?>
			<a class="smui-btn smui-btn--accent" href="<?php echo esc_url( $g['hero'][1] ); ?>"><?php echo esc_html( $g['hero'][0] ); ?></a>
		<?php endif; ?>
	</div>
	<div class="smui-card">
		<div class="smui-card-head"><div><h2><?php esc_html_e( 'Set up in a few minutes', 'stackmime-forms' ); ?></h2></div></div>
		<div class="smui-card-body">
			<ol class="smui-steps">
				<?php foreach ( $g['steps'] as $step ) : ?>
					<li>
						<div><b><?php echo esc_html( $step[0] ); ?></b><p>
						<?php
						echo wp_kses(
							$step[1],
							array(
								'code'   => array(),
								'strong' => array(),
							)
						);
						?>
								</p></div>
						<?php if ( ! empty( $step[2] ) ) : ?>
							<a class="smui-btn smui-btn--ghost smui-btn--sm" href="<?php echo esc_url( $step[2] ); ?>"><?php echo esc_html( $step[3] ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</div>
	<?php if ( ! empty( $g['tips'] ) ) : ?>
		<div class="smui-card">
			<div class="smui-card-head"><div><h2><?php esc_html_e( 'Good to know', 'stackmime-forms' ); ?></h2></div></div>
			<div class="smui-card-body">
				<ul class="smui-tips">
					<?php foreach ( $g['tips'] as $tip ) : ?>
						<li><b><?php echo esc_html( $tip[0] ); ?></b><span><?php echo wp_kses( $tip[1], array( 'code' => array() ) ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	<?php endif; ?>
	<?php if ( ! empty( $g['faq'] ) ) : ?>
		<div class="smui-card">
			<div class="smui-card-head"><div><h2><?php esc_html_e( 'Questions', 'stackmime-forms' ); ?></h2></div></div>
			<div class="smui-card-body smui-faq">
				<?php foreach ( $g['faq'] as $qa ) : ?>
					<details><summary><?php echo esc_html( $qa[0] ); ?></summary><p><?php echo wp_kses( $qa[1], array( 'code' => array() ) ); ?></p></details>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
	<div class="smui-promo">
		<div>
			<h3><?php esc_html_e( 'Documentation', 'stackmime-forms' ); ?></h3>
			<p><?php esc_html_e( 'Step-by-step guides, examples and answers for every setting.', 'stackmime-forms' ); ?></p>
			<a class="smui-btn smui-btn--ghost" href="<?php echo esc_url( stackmime_forms_store_url( 'docs/', 'guide' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Read the docs', 'stackmime-forms' ); ?></a>
		</div>
		<div>
			<h3><?php esc_html_e( 'Free support', 'stackmime-forms' ); ?></h3>
			<p><?php esc_html_e( 'Stuck? Ask in the WordPress.org support forum and StackMIME will reply.', 'stackmime-forms' ); ?></p>
			<a class="smui-btn smui-btn--ghost" href="<?php echo esc_url( 'https://wordpress.org/support/plugin/stackmime-forms/' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get help', 'stackmime-forms' ); ?></a>
		</div>
		<?php if ( ! empty( $g['service'] ) ) : ?>
			<div class="smui-promo-service">
				<span class="smui-badge"><?php esc_html_e( 'From StackMIME', 'stackmime-forms' ); ?></span>
				<h3><?php echo esc_html( $g['service'][0] ); ?></h3>
				<p><?php echo esc_html( $g['service'][1] ); ?></p>
				<a class="smui-btn smui-btn--accent" href="<?php echo esc_url( stackmime_forms_site_url( $g['service'][3], 'guide-service' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $g['service'][2] ); ?></a>
			</div>
		<?php else : ?>
			<div>
				<h3><?php esc_html_e( 'Websites by StackMIME', 'stackmime-forms' ); ?></h3>
				<p><?php esc_html_e( 'StackMIME designs and builds custom WordPress websites that rank and bring leads, with reasonable prices and a clear quote.', 'stackmime-forms' ); ?></p>
				<a class="smui-btn smui-btn--ghost" href="<?php echo esc_url( stackmime_forms_store_url( 'hub', 'guide' ) . '#custom' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Talk to StackMIME', 'stackmime-forms' ); ?></a>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * One-time welcome notice after activation: no redirect, shown only on the Plugins and Dashboard screens,
 * gone once its "Getting started" button or "Dismiss" is clicked (both are nonce-protected actions).
 *
 * @param string $guide_url Getting started address.
 */
function stackmime_forms_ui_welcome( $guide_url ) {
	add_action(
		'admin_notices',
		function () use ( $guide_url ) {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! get_option( 'stackmime_forms_welcome' ) || ! current_user_can( 'manage_options' ) || ! $screen || ! in_array( $screen->id, array( 'plugins', 'dashboard' ), true ) ) {
				return;
			}
			$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=stackmime_forms_welcome_dismiss' ), 'stackmime_forms_welcome_dismiss' );
			$start   = wp_nonce_url( admin_url( 'admin-post.php?action=stackmime_forms_welcome_dismiss&go=guide' ), 'stackmime_forms_welcome_dismiss' );
			printf(
				'<div class="notice notice-info"><p><strong>%1$s</strong> %2$s</p><p><a class="button button-primary" href="%3$s">%4$s</a> <a class="button-link" style="margin-left:8px" href="%5$s">%6$s</a></p></div>',
				esc_html__( 'Thanks for installing StackMime Forms.', 'stackmime-forms' ),
				esc_html__( 'A short guide shows how to set it up.', 'stackmime-forms' ),
				esc_url( $start ),
				esc_html__( 'Getting started', 'stackmime-forms' ),
				esc_url( $dismiss ),
				esc_html__( 'Dismiss', 'stackmime-forms' )
			);
		}
	);
	add_action(
		'admin_post_stackmime_forms_welcome_dismiss',
		function () use ( $guide_url ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'stackmime-forms' ), 403 );
			}
			check_admin_referer( 'stackmime_forms_welcome_dismiss' );
			update_option( 'stackmime_forms_welcome', 0, false );
			if ( isset( $_GET['go'] ) && 'guide' === $_GET['go'] ) {
				wp_safe_redirect( $guide_url );
				exit;
			}
			wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'plugins.php' ) );
			exit;
		}
	);
}
