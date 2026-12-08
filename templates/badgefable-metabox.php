<?php
/**
 * Product metabox: assign one manual badge (Free edition).
 *
 * @package BadgeFable
 *
 * @var bool   $enabled        Badge enabled for this product.
 * @var string $type           Selected badge type.
 * @var string $text           Custom badge text.
 * @var array  $types          Available badge types.
 * @var string $label          Current preview label.
 * @var string $meta_enabled   Meta key for the enable checkbox.
 * @var string $meta_type      Meta key for the badge type.
 * @var string $meta_text      Meta key for the custom text.
 * @var string $nonce_action   Nonce action.
 * @var string $nonce_name     Nonce field name.
 * @var int    $max_length     Custom text max length.
 * @var bool   $global_enabled Whether badges are enabled in settings.
 * @var string $settings_url   BadgeFable settings URL.
 */

defined( 'ABSPATH' ) || exit;

$show_preview = ! empty( $enabled ) && '' !== trim( (string) $label );
?>
<div id="badgefable-badge-metabox" class="badgefable-metabox">
	<?php wp_nonce_field( $nonce_action, $nonce_name ); ?>

	<p>
		<label for="badgefable_badge_enabled">
			<input type="checkbox" id="badgefable_badge_enabled" name="<?php echo esc_attr( $meta_enabled ); ?>" value="1" <?php checked( ! empty( $enabled ) ); ?> />
			<?php esc_html_e( 'Enable a badge for this product', 'badgefable' ); ?>
		</label>
	</p>

	<p>
		<label for="badgefable_badge_type"><strong><?php esc_html_e( 'Badge type', 'badgefable' ); ?></strong></label>
		<select id="badgefable_badge_type" name="<?php echo esc_attr( $meta_type ); ?>" class="widefat">
			<?php foreach ( $types as $badgefable_type_key => $badgefable_type ) : ?>
				<option value="<?php echo esc_attr( $badgefable_type_key ); ?>" <?php selected( $type, $badgefable_type_key ); ?>>
					<?php echo esc_html( $badgefable_type['option'] ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</p>

	<p class="badgefable-custom-text" <?php echo 'custom' === $type ? '' : 'hidden'; ?>>
		<label for="badgefable_badge_text"><?php esc_html_e( 'Custom text', 'badgefable' ); ?></label>
		<input type="text" id="badgefable_badge_text" name="<?php echo esc_attr( $meta_text ); ?>" value="<?php echo esc_attr( $text ); ?>" maxlength="<?php echo esc_attr( $max_length ); ?>" class="widefat" />
	</p>

	<p class="badgefable-metabox-hint badgefable-sale-hint" <?php echo 'sale' === $type ? '' : 'hidden'; ?>>
		<?php esc_html_e( 'SALE only appears while WooCommerce marks the product as on sale. NEW, FEATURED and BEST SELLER are manual.', 'badgefable' ); ?>
	</p>

	<div id="badgefable-badge-preview" class="badgefable-badge-preview" aria-live="polite">
		<span class="badgefable-badge badgefable-badge-<?php echo esc_attr( $type ); ?>" <?php echo $show_preview ? '' : 'hidden'; ?>><?php echo esc_html( $label ); ?></span>
		<span class="badgefable-badge-empty" <?php echo $show_preview ? 'hidden' : ''; ?>><?php esc_html_e( 'No badge displayed.', 'badgefable' ); ?></span>
	</div>

	<?php if ( empty( $global_enabled ) ) : ?>
		<p class="badgefable-metabox-warning">
			<?php esc_html_e( 'Badges are disabled globally: this badge will not display on the storefront.', 'badgefable' ); ?>
			<a href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Open BadgeFable settings', 'badgefable' ); ?></a>
		</p>
	<?php else : ?>
		<p class="badgefable-metabox-link">
			<a href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Open BadgeFable settings', 'badgefable' ); ?></a>
		</p>
	<?php endif; ?>
</div>
