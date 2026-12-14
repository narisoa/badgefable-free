<?php
/**
 * Badge markup (single source of truth for front + admin preview).
 *
 * @package BadgeFable
 *
 * @var array $args Badge data: type, text, enabled.
 */

defined( 'ABSPATH' ) || exit;

$badgefable_badge_type = isset( $args['type'] ) ? sanitize_html_class( (string) $args['type'] ) : 'custom';
$badgefable_badge_text = isset( $args['text'] ) ? (string) $args['text'] : '';

if ( '' === $badgefable_badge_type ) {
	$badgefable_badge_type = 'custom';
}

if ( '' === trim( $badgefable_badge_text ) ) {
	return;
}

/**
 * Pro design extension points. The Free build has no filters attached, so
 * the output stays the plain text badge.
 */
$badgefable_badge_classes = (array) apply_filters(
	'badgefable_badge_classes',
	array( 'badgefable-badge', 'badgefable-badge-' . $badgefable_badge_type ),
	$args
);
$badgefable_badge_classes = array_filter( array_map( 'sanitize_html_class', $badgefable_badge_classes ) );
$badgefable_badge_media   = (string) apply_filters( 'badgefable_badge_media_html', '', $args );
?>
<span class="<?php echo esc_attr( implode( ' ', $badgefable_badge_classes ) ); ?>">
<?php
if ( '' !== $badgefable_badge_media ) {
	echo wp_kses(
		$badgefable_badge_media,
		array(
			'img'  => array(
				'src'      => true,
				'alt'      => true,
				'width'    => true,
				'height'   => true,
				'class'    => true,
				'loading'  => true,
				'decoding' => true,
				'srcset'   => true,
				'sizes'    => true,
			),
			'span' => array(
				'class'                => true,
				'aria-hidden'          => true,
				'data-badgefable-icon' => true,
			),
		)
	);
}
?>
<span class="badgefable-badge-text"><?php echo esc_html( $badgefable_badge_text ); ?></span></span>