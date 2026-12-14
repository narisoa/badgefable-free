<?php

/**
 * BadgeFable admin dashboard (Settings / Automatic Rules / About / Go Pro).
 *
 * Layout inspired by the PixVisualize dashboard: dark upsell banner, icon tabs,
 * card panes, feature matrix and Pro feature grid.
 *
 * @package BadgeFable
 */
defined( 'ABSPATH' ) || exit;
$is_pro = function_exists( 'badgefable_is_pro' ) && badgefable_is_pro();
$can_use_pro = function_exists( 'badgefable_can_use_pro' ) && badgefable_can_use_pro();
$needs_install = function_exists( 'badgefable_needs_premium_install' ) && badgefable_needs_premium_install();
$upgrade_url = ( function_exists( 'badgefable_fs' ) ? esc_url( badgefable_fs()->get_upgrade_url() ) : '#' );
$demo_url = ( function_exists( 'badgefable_get_demo_url' ) ? esc_url( badgefable_get_demo_url() ) : 'https://i-naridigit.com/demo/badgefable/' );
$upload_url = esc_url( admin_url( 'plugin-install.php?tab=upload' ) );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab selection.
$active_tab = ( isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'manage' );
if ( 'rules' === $active_tab && !$can_use_pro ) {
    $active_tab = 'manage';
}
$matrix = array(
    array(__( 'Sale badge', 'badgefable' ), 'yes', 'yes'),
    array(__( 'New badge', 'badgefable' ), 'manual', 'auto'),
    array(__( 'Featured badge', 'badgefable' ), 'manual', 'rules'),
    array(__( 'Best Seller badge', 'badgefable' ), 'manual', 'rules'),
    array(__( 'Custom badge', 'badgefable' ), 'yes', 'yes'),
    array(__( 'Display on product cards', 'badgefable' ), 'yes', 'yes'),
    array(__( 'Display on product page', 'badgefable' ), 'yes', 'yes'),
    array(__( 'Preset styling', 'badgefable' ), 'yes', 'yes'),
    array(__( 'Global colors (background, text, border)', 'badgefable' ), 'yes', 'yes'),
    array(__( 'Global typography', 'badgefable' ), 'yes', 'yes'),
    array(__( 'Global spacing', 'badgefable' ), 'yes', 'yes'),
    array(__( 'Borders and corner radius', 'badgefable' ), 'yes', 'yes'),
    array(__( 'Global position (4 corners, offsets, mobile)', 'badgefable' ), 'yes', 'yes'),
    array(__( 'Built-in icons', 'badgefable' ), 'yes', 'yes'),
    array(__( 'Global custom icon (upload)', 'badgefable' ), 'yes', 'yes'),
    array(__( 'Manual assignment per product', 'badgefable' ), 'yes', 'yes'),
    array(__( 'Display conflict handling', 'badgefable' ), 'basic', 'advanced'),
    array(__( 'Style per badge type', 'badgefable' ), 'no', 'yes'),
    array(__( 'Style per custom text', 'badgefable' ), 'no', 'yes'),
    array(__( 'Badge image — preset template', 'badgefable' ), 'no', 'yes'),
    array(__( 'Badge image — custom visual', 'badgefable' ), 'no', 'yes'),
    array(__( 'Advanced positioning (multi-badges)', 'badgefable' ), 'no', 'yes'),
    array(__( 'Multiple simultaneous badges', 'badgefable' ), 'limited', 'yes'),
    array(__( 'Badge order', 'badgefable' ), 'basic', 'advanced'),
    array(__( 'Automatic rules', 'badgefable' ), 'no', 'yes'),
    array(__( 'Automatic New badge duration', 'badgefable' ), 'no', 'yes'),
    array(__( 'Stock threshold (LOW STOCK)', 'badgefable' ), 'no', 'yes'),
    array(__( 'Price and discount conditions', 'badgefable' ), 'no', 'yes'),
    array(__( 'Category targeting and exclusions', 'badgefable' ), 'no', 'yes'),
    array(__( 'Scheduling', 'badgefable' ), 'no', 'yes'),
    array(__( 'AND / OR combination', 'badgefable' ), 'no', 'yes'),
    array(__( 'Exclusion rules', 'badgefable' ), 'no', 'yes'),
    array(__( 'Advanced variable products', 'badgefable' ), 'no', 'yes'),
    array(__( 'Priority updates and support', 'badgefable' ), 'no', 'yes')
);
$render_pill = static function ( $value ) {
    $map = array(
        'yes'      => array('badgefable-pill--yes', '&#10003;', __( 'Yes', 'badgefable' )),
        'no'       => array('badgefable-pill--no', '&mdash;', __( 'No', 'badgefable' )),
        'limited'  => array('badgefable-pill--limited', '', __( 'Limited', 'badgefable' )),
        'basic'    => array('badgefable-pill--limited', '', __( 'Basic', 'badgefable' )),
        'advanced' => array('badgefable-pill--advanced', '', __( 'Advanced', 'badgefable' )),
        'manual'   => array('badgefable-pill--limited', '', __( 'Manual', 'badgefable' )),
        'auto'     => array('badgefable-pill--advanced', '', __( 'Automatic', 'badgefable' )),
        'rules'    => array('badgefable-pill--advanced', '', __( 'Manual + rules', 'badgefable' )),
    );
    $item = ( isset( $map[$value] ) ? $map[$value] : $map['no'] );
    return '<span class="badgefable-pill ' . esc_attr( $item[0] ) . '">' . (( '' !== $item[1] ? '<span class="badgefable-pill__icon">' . $item[1] . '</span> ' : '' )) . esc_html( $item[2] ) . '</span>';
};
$pro_features = array(
    array('dashicons-filter', __( 'Automatic rules', 'badgefable' ), __( 'Date, stock, price and category conditions with AND/OR logic.', 'badgefable' )),
    array('dashicons-warning', __( 'Low stock & sales', 'badgefable' ), __( 'Badge low stock, discounts and featured products automatically.', 'badgefable' )),
    array('dashicons-screenoptions', __( 'Multiple badges', 'badgefable' ), __( 'Display several badges with visual order and deduplication.', 'badgefable' )),
    array('dashicons-calendar-alt', __( 'Scheduling', 'badgefable' ), __( 'Start and end dates in the site timezone.', 'badgefable' )),
    array('dashicons-admin-customizer', __( 'Advanced styling', 'badgefable' ), __( 'Per-type and per-text overrides for colors, typography, borders, icons and badge images.', 'badgefable' )),
    array('dashicons-products', __( 'Variable products', 'badgefable' ), __( 'Live badge per variation on the single product page.', 'badgefable' ))
);
?>
<div class="wrap badgefable-admin">
	<h1><img src="<?php 
echo esc_url( $this->plugin_url . 'assets/images/badgefable-logo.webp' );
?>" alt="" width="28" height="28" style="vertical-align:-6px;margin-right:8px;" /><?php 
esc_html_e( 'BadgeFable', 'badgefable' );
?></h1>
	<?php 
settings_errors();
?>

	<?php 
if ( $needs_install ) {
    ?>
		<div class="notice notice-warning badgefable-install-pro">
			<p><strong><?php 
    esc_html_e( 'Pro license active — install the Pro version to unlock everything.', 'badgefable' );
    ?></strong></p>
			<p><?php 
    esc_html_e( 'Your license is active on the Free code: upload badgefable-pro.zip (purchase email or Account) via Extensions → Add → Upload, then activate it.', 'badgefable' );
    ?></p>
			<p><a class="button button-primary" href="<?php 
    echo esc_url( $upload_url );
    ?>"><?php 
    esc_html_e( 'Upload the Pro version', 'badgefable' );
    ?></a></p>
		</div>
	<?php 
}
?>

	<?php 
if ( !$is_pro ) {
    ?>
		<div class="badgefable-banner">
			<div class="badgefable-banner__text">
				<strong><?php 
    esc_html_e( 'BadgeFable Pro', 'badgefable' );
    ?></strong> —
				<?php 
    esc_html_e( 'Unlock automatic rules, scheduling and advanced styling.', 'badgefable' );
    ?>
			</div>
			<a class="button button-primary" href="<?php 
    echo esc_url( $upgrade_url );
    ?>"><?php 
    esc_html_e( 'Go Pro', 'badgefable' );
    ?></a>
			<a class="button button-secondary" href="<?php 
    echo esc_url( $demo_url );
    ?>" target="_blank" rel="noopener"><?php 
    esc_html_e( 'View Pro demo', 'badgefable' );
    ?></a>
		</div>
	<?php 
}
?>

	<ul class="badgefable-tabs">
		<li class="<?php 
echo ( 'manage' === $active_tab ? 'active' : '' );
?>">
			<a href="?page=badgefable&tab=manage"><span class="dashicons dashicons-admin-settings" aria-hidden="true"></span><?php 
esc_html_e( 'Settings', 'badgefable' );
?></a>
		</li>
		<?php 
?>
		<li class="<?php 
echo ( 'about' === $active_tab ? 'active' : '' );
?>">
			<a href="?page=badgefable&tab=about"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><?php 
esc_html_e( 'About', 'badgefable' );
?></a>
		</li>
		<?php 
if ( !$is_pro ) {
    ?>
		<li class="<?php 
    echo ( 'gopro' === $active_tab ? 'active' : '' );
    ?>">
			<a href="?page=badgefable&tab=gopro"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span><?php 
    esc_html_e( 'Go Pro', 'badgefable' );
    ?></a>
		</li>
		<?php 
}
?>
	</ul>

	<div class="badgefable-tab-content">
		<?php 
if ( 'rules' === $active_tab ) {
    ?>
			<div class="badgefable-tab-pane active">
				<div class="badgefable-pane">
					<?php 
    ?>
				</div>
			</div>
		<?php 
} elseif ( 'about' === $active_tab ) {
    ?>
			<div class="badgefable-tab-pane active">
				<div class="badgefable-pane">
					<h2><?php 
    esc_html_e( 'About', 'badgefable' );
    ?></h2>
					<p><strong><?php 
    esc_html_e( 'BadgeFable', 'badgefable' );
    ?></strong> <?php 
    esc_html_e( 'highlights WooCommerce products with smart visual badges.', 'badgefable' );
    ?></p>
					<?php 
    if ( $is_pro ) {
        ?>
						<p><?php 
        esc_html_e( 'Pro: automatic rules, scheduling, multiple badges and advanced styling are unlocked.', 'badgefable' );
        ?></p>
						<h3><?php 
        esc_html_e( 'Pro Features', 'badgefable' );
        ?></h3>
						<div class="badgefable-pro-features">
							<?php 
        foreach ( $pro_features as $feature ) {
            ?>
								<div class="badgefable-pro-feature">
									<span class="badgefable-pro-feature__icon dashicons <?php 
            echo esc_attr( $feature[0] );
            ?>" aria-hidden="true"></span>
									<strong><?php 
            echo esc_html( $feature[1] );
            ?></strong>
									<p><?php 
            echo esc_html( $feature[2] );
            ?></p>
								</div>
							<?php 
        }
        ?>
						</div>
					<?php 
    } else {
        ?>
						<p><?php 
        esc_html_e( 'Free: manual Sale, New, Featured, Best Seller and custom badges on shop loops and single product pages.', 'badgefable' );
        ?></p>
						<p><?php 
        esc_html_e( 'Upgrade to Pro to automate badges, display several at once, style each type or custom text and add badge images.', 'badgefable' );
        ?></p>
					<?php 
    }
    ?>
				</div>
			</div>
		<?php 
} elseif ( 'gopro' === $active_tab && !$is_pro ) {
    ?>
			<div class="badgefable-tab-pane active">
				<div class="badgefable-pane">
					<h2><?php 
    esc_html_e( 'Go Pro', 'badgefable' );
    ?></h2>
					<p class="badgefable-pane__intro"><?php 
    esc_html_e( 'BadgeFable Pro adds automatic rules, scheduling, multiple badges, variable-product badges and advanced styling — while your Free badges and settings stay exactly as they are.', 'badgefable' );
    ?></p>

					<table class="badgefable-table">
						<thead>
							<tr>
								<th><?php 
    esc_html_e( 'Feature', 'badgefable' );
    ?></th>
								<th class="badgefable-table__free-col"><?php 
    esc_html_e( 'Free', 'badgefable' );
    ?></th>
								<th class="badgefable-table__pro-col"><?php 
    esc_html_e( 'Pro', 'badgefable' );
    ?></th>
							</tr>
						</thead>
						<tbody>
							<?php 
    foreach ( $matrix as $row ) {
        ?>
								<tr>
									<td class="badgefable-feature"><strong><?php 
        echo esc_html( $row[0] );
        ?></strong></td>
									<td><?php 
        echo wp_kses_post( $render_pill( $row[1] ) );
        ?></td>
									<td><?php 
        echo wp_kses_post( $render_pill( $row[2] ) );
        ?></td>
								</tr>
							<?php 
    }
    ?>
						</tbody>
					</table>

					<h3 class="badgefable-pane__section-title"><?php 
    esc_html_e( 'Why upgrade?', 'badgefable' );
    ?></h3>
					<div class="badgefable-pro-features">
						<div class="badgefable-pro-feature">
							<span class="badgefable-pro-feature__icon dashicons dashicons-clock" aria-hidden="true"></span>
							<strong><?php 
    esc_html_e( 'Save time', 'badgefable' );
    ?></strong>
							<p><?php 
    esc_html_e( 'Set rules once and let BadgeFable badge your catalog automatically — no product-by-product editing.', 'badgefable' );
    ?></p>
						</div>
						<div class="badgefable-pro-feature">
							<span class="badgefable-pro-feature__icon dashicons dashicons-awards" aria-hidden="true"></span>
							<strong><?php 
    esc_html_e( 'Stand out', 'badgefable' );
    ?></strong>
							<p><?php 
    esc_html_e( 'Highlight promotions, low stock, new arrivals and premium picks at exactly the right time.', 'badgefable' );
    ?></p>
						</div>
						<div class="badgefable-pro-feature">
							<span class="badgefable-pro-feature__icon dashicons dashicons-admin-customizer" aria-hidden="true"></span>
							<strong><?php 
    esc_html_e( 'Full control', 'badgefable' );
    ?></strong>
							<p><?php 
    esc_html_e( 'Multiple ordered badges, per-type and per-text styling, badge images and live per-variation badges.', 'badgefable' );
    ?></p>
						</div>
					</div>

					<div class="badgefable-callouts">
						<div class="badgefable-callout badgefable-callout--migration">
							<strong><?php 
    esc_html_e( 'Zero-effort upgrade', 'badgefable' );
    ?></strong>
							<p><?php 
    esc_html_e( 'Same settings and badges after switching to Pro, no re-editing.', 'badgefable' );
    ?></p>
						</div>
						<div class="badgefable-callout badgefable-callout--guarantee">
							<strong><?php 
    esc_html_e( 'Priority support included', 'badgefable' );
    ?></strong>
							<p><?php 
    esc_html_e( 'Get fast help to configure rules and design without technical roadblocks.', 'badgefable' );
    ?></p>
						</div>
					</div>

					<div class="badgefable-pane__cta">
						<a class="button button-primary button-hero" href="<?php 
    echo esc_url( $upgrade_url );
    ?>"><?php 
    esc_html_e( 'Go Pro now', 'badgefable' );
    ?></a>
						<a class="button button-secondary button-hero" href="<?php 
    echo esc_url( $demo_url );
    ?>" target="_blank" rel="noopener"><?php 
    esc_html_e( 'View Pro demo', 'badgefable' );
    ?></a>
					</div>
				</div>
			</div>
		<?php 
} else {
    ?>
			<div class="badgefable-tab-pane active">
				<div class="badgefable-pane">
					<h2><?php 
    esc_html_e( 'General Settings', 'badgefable' );
    ?></h2>
					<p class="badgefable-pane__intro"><?php 
    esc_html_e( 'Enable or disable BadgeFable features globally. Badge choices made per product are saved on the product and are never affected by this page.', 'badgefable' );
    ?></p>
					<form method="post" action="options.php" class="badgefable-settings-form">
						<?php 
    settings_fields( 'badgefable_settings' );
    /*
     * Group the registered sections into horizontal sub-tabs so
     * the settings screen is navigable without a long scroll.
     * Each section is rendered exactly like do_settings_sections()
     * would (title + callback + fields table), just split across
     * panes. The Pro sections simply do not exist in the Free
     * build, so their groups are dropped automatically.
     */
    global $wp_settings_sections, $wp_settings_fields;
    $bf_sections = ( isset( $wp_settings_sections['badgefable'] ) ? (array) $wp_settings_sections['badgefable'] : array() );
    $bf_map = array(
        'general'  => array(
            'label'    => __( 'General', 'badgefable' ),
            'sections' => array(
                'badgefable_index',
                'badgefable_badge_texts',
                'badgefable_design_typography',
                'badgefable_design_spacing',
                'badgefable_design_colors',
                'badgefable_design_appearance',
                'badgefable_design_shadow',
                'badgefable_design_icon',
                'badgefable_design_position',
                'badgefable_design_mobile',
                'badgefable_design_image'
            ),
        ),
        'per_type' => array(
            'label'    => __( 'Per-type styles', 'badgefable' ),
            'sections' => array('badgefable_design_types'),
        ),
        'per_text' => array(
            'label'    => __( 'Custom text styles', 'badgefable' ),
            'sections' => array('badgefable_design_custom_texts'),
        ),
    );
    // Anything registered but not listed above is appended to
    // the General tab, so the nav never grows a surprise tab.
    $bf_assigned = array();
    foreach ( $bf_map as $bf_group ) {
        foreach ( $bf_group['sections'] as $bf_sid ) {
            $bf_assigned[$bf_sid] = true;
        }
    }
    $bf_extra = array();
    foreach ( array_keys( $bf_sections ) as $bf_sid ) {
        if ( !isset( $bf_assigned[$bf_sid] ) ) {
            $bf_extra[] = $bf_sid;
        }
    }
    if ( $bf_extra ) {
        $bf_map['general']['sections'] = array_merge( $bf_map['general']['sections'], $bf_extra );
    }
    // Keep only groups that own at least one registered section.
    $bf_groups = array();
    foreach ( $bf_map as $bf_gid => $bf_group ) {
        $bf_ids = array_values( array_intersect( $bf_group['sections'], array_keys( $bf_sections ) ) );
        if ( $bf_ids ) {
            $bf_groups[$bf_gid] = array(
                'label'    => $bf_group['label'],
                'sections' => $bf_ids,
            );
        }
    }
    ?>

						<?php 
    if ( count( $bf_groups ) > 1 ) {
        ?>
							<nav class="badgefable-subtabs" role="tablist" aria-label="<?php 
        echo esc_attr__( 'Settings sections', 'badgefable' );
        ?>">
								<?php 
        $bf_first = true;
        foreach ( $bf_groups as $bf_gid => $bf_group ) {
            ?>
									<button type="button" role="tab" class="badgefable-subtab<?php 
            echo ( $bf_first ? ' is-active' : '' );
            ?>" id="badgefable-subtab-<?php 
            echo esc_attr( $bf_gid );
            ?>" aria-controls="badgefable-subtab-pane-<?php 
            echo esc_attr( $bf_gid );
            ?>" aria-selected="<?php 
            echo ( $bf_first ? 'true' : 'false' );
            ?>" data-badgefable-subtab="<?php 
            echo esc_attr( $bf_gid );
            ?>"><?php 
            echo esc_html( $bf_group['label'] );
            ?></button>
									<?php 
            $bf_first = false;
        }
        ?>
							</nav>
						<?php 
    }
    ?>

						<div class="badgefable-subtab-panes">
							<?php 
    $bf_first = true;
    foreach ( $bf_groups as $bf_gid => $bf_group ) {
        ?>
								<div class="badgefable-subtab-pane<?php 
        echo ( $bf_first ? ' is-active' : '' );
        ?>" role="tabpanel" id="badgefable-subtab-pane-<?php 
        echo esc_attr( $bf_gid );
        ?>" aria-labelledby="badgefable-subtab-<?php 
        echo esc_attr( $bf_gid );
        ?>" data-badgefable-subtab-pane="<?php 
        echo esc_attr( $bf_gid );
        ?>">
									<?php 
        foreach ( $bf_group['sections'] as $bf_sid ) {
            $bf_section = $bf_sections[$bf_sid];
            $bf_title = ( !empty( $bf_section['title'] ) ? $bf_section['title'] : '' );
            // The General tab turns each design section into an
            // accordion card (only one open at a time) to avoid a
            // long scroll. The manager toggle stays visible.
            $bf_is_accordion = 'general' === $bf_gid && 'badgefable_index' !== $bf_sid;
            $bf_render_section = static function () use($bf_section, $bf_sid) {
                global $wp_settings_fields;
                if ( !empty( $bf_section['callback'] ) ) {
                    call_user_func( $bf_section['callback'], $bf_section );
                }
                if ( isset( $wp_settings_fields['badgefable'][$bf_sid] ) ) {
                    echo '<table class="form-table" role="presentation">';
                    do_settings_fields( 'badgefable', $bf_sid );
                    echo '</table>';
                }
            };
            if ( $bf_is_accordion ) {
                // Rendered open so color pickers initialize at
                // full width; JS collapses all but the first.
                echo '<details class="badgefable-acc" open>';
                echo '<summary>' . esc_html( $bf_title ) . '</summary>';
                echo '<div class="badgefable-acc__body">';
                $bf_render_section();
                echo '</div></details>';
            } else {
                if ( '' !== $bf_title ) {
                    echo '<h2>' . esc_html( $bf_title ) . '</h2>';
                }
                $bf_render_section();
            }
        }
        ?>
								</div>
								<?php 
        $bf_first = false;
    }
    ?>
						</div>

						<?php 
    submit_button();
    ?>
					</form>
				</div>
			</div>

			<?php 
    // Default preview = the common/global design (no specific badge
    // type/text override): a neutral "custom" badge named BADGE.
    $bf_preview_markup = $this->buildBadgeMarkup( array(
        'type' => 'custom',
        'text' => 'BADGE',
    ) );
    ?>
			<div class="badgefable-live-preview is-open" data-badgefable-live-preview>
				<div class="badgefable-live-preview__body" data-badgefable-preview-body data-badgefable-preview-handle>
					<div class="badgefable-live-preview__bar">
						<span class="badgefable-live-preview__grip" aria-hidden="true"><span class="dashicons dashicons-move"></span></span>
						<span class="badgefable-live-preview__title"><?php 
    esc_html_e( 'Preview', 'badgefable' );
    ?></span>
						<span class="badgefable-live-preview__caption" data-badgefable-preview-caption><?php 
    echo esc_html__( 'General', 'badgefable' );
    ?></span>
						<button type="button" class="badgefable-live-preview__toggle" data-badgefable-preview-toggle aria-expanded="true" aria-controls="badgefable-live-preview-stage" aria-label="<?php 
    echo esc_attr__( 'Toggle preview', 'badgefable' );
    ?>"><span class="badgefable-live-preview__chevron" aria-hidden="true">&#9662;</span></button>
					</div>
					<div class="badgefable-live-preview__stage" id="badgefable-live-preview-stage" data-badgefable-preview-stage>
						<?php 
    echo $bf_preview_markup;
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by templates/badge.php.
    ?>
					</div>
					<div class="badgefable-live-preview__meta" data-badgefable-preview-meta hidden></div>
				</div>
			</div>
		<?php 
}
?>
	</div>
</div>