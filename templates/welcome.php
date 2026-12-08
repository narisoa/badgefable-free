<?php
/**
 * Welcome page template.
 *
 * @package BadgeFable
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap badgefable-welcome">
	<h1><img src="<?php echo esc_url( $this->plugin_url . 'assets/images/badgefable-logo.webp' ); ?>" alt="" width="36" height="36" style="vertical-align:-8px;margin-right:8px;" /><?php esc_html_e( 'Welcome to BadgeFable!', 'badgefable' ); ?></h1>
	<p><?php esc_html_e( 'Highlight your WooCommerce products with smart badges in 3 steps:', 'badgefable' ); ?></p>
	<ol>
		<li><?php esc_html_e( 'Keep WooCommerce active.', 'badgefable' ); ?></li>
		<li><?php esc_html_e( 'Edit a product and enable a BadgeFable badge.', 'badgefable' ); ?></li>
		<li><?php esc_html_e( 'Check the badge on the shop loop and the single product page.', 'badgefable' ); ?></li>
	</ol>
	<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=badgefable' ) ); ?>"><?php esc_html_e( 'Open Settings', 'badgefable' ); ?></a></p>
</div>
