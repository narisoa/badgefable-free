<?php
/**
 * Post-checkout and post-purchase admin notices.
 *
 * @package BadgeFable
 */

namespace Inc\Base;

use Inc\Base\BaseController;

defined( 'ABSPATH' ) || exit;

/**
 * Post-checkout safety net (customer point of view).
 * Shown on our own screens, only when Pro is NOT active yet.
 */
class CheckoutNotice extends BaseController {

	/**
	 * Register the admin notices hook.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_notices', array( $this, 'maybeShowNotice' ) );
	}

	/**
	 * Show the purchase / install-Pro notice on our screens.
	 *
	 * @return void
	 */
	public function maybeShowNotice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$needs_install = function_exists( 'badgefable_needs_premium_install' ) && badgefable_needs_premium_install();
		$can_use_pro   = function_exists( 'badgefable_can_use_pro' ) && badgefable_can_use_pro();

		// Read-only screen/query detection only; no state is changed from these.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended

		if ( $needs_install ) {
			$screen     = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			$on_plugins = isset( $_GET['page'] ) ? false : ( $screen && 'plugins' === $screen->id );
			$on_ours    = isset( $_GET['page'] ) && 'badgefable' === sanitize_key( wp_unslash( $_GET['page'] ) );

			if ( ! $on_plugins && ! $on_ours ) {
				return;
			}

			$upload_url  = esc_url( admin_url( 'plugin-install.php?tab=upload' ) );
			$account_url = ( function_exists( 'badgefable_fs' ) && is_callable( array( badgefable_fs(), 'get_account_url' ) ) )
				? esc_url( badgefable_fs()->get_account_url() )
				: esc_url( admin_url( 'plugins.php' ) );
			?>
			<div class="notice notice-warning is-dismissible">
				<p><strong><?php esc_html_e( 'Pro license active — install the Pro version to unlock everything.', 'badgefable' ); ?></strong>
				<?php esc_html_e( 'Your license is active on the Free code: upload badgefable-pro.zip (purchase email or Account) via Extensions → Add → Upload, then activate it.', 'badgefable' ); ?></p>
				<p><a class="button button-primary" href="<?php echo esc_url( $upload_url ); ?>"><?php esc_html_e( 'Upload the Pro version', 'badgefable' ); ?></a>
				<a class="button" style="margin-left:4px;" href="<?php echo esc_url( $account_url ); ?>"><?php esc_html_e( 'Open my Account', 'badgefable' ); ?></a></p>
			</div>
			<?php
			return;
		}

		if ( $can_use_pro ) {
			return;
		}

		if ( ! isset( $_GET['page'] ) ) {
			return;
		}

		$page = sanitize_key( wp_unslash( $_GET['page'] ) );
		if ( 'badgefable' !== $page ) {
			return;
		}

		if ( ! isset( $_GET['purchase_completed'] ) ) {
			return;
		}

		$plan  = isset( $_GET['purchased_plan'] )
			? sanitize_text_field( wp_unslash( $_GET['purchased_plan'] ) )
			: '';
		$email = isset( $_GET['purchase_email'] )
			? sanitize_email( wp_unslash( $_GET['purchase_email'] ) )
			: '';

		$plugins_url = esc_url( admin_url( 'plugins.php' ) );
		$fs          = function_exists( 'badgefable_fs' ) ? badgefable_fs() : null;
		$account_url = ( $fs instanceof \Freemius && is_callable( array( $fs, 'get_account_url' ) ) && $fs->is_registered() )
			? esc_url( $fs->get_account_url() )
			: '';

		?>
		<div class="notice notice-success is-dismissible">
			<p>
				<strong><?php esc_html_e( 'Thank you for your purchase!', 'badgefable' ); ?></strong>
				<?php
				if ( '' !== $plan ) {
					echo ' ' . sprintf(
						/* translators: %s: purchased plan name. */
						esc_html__( 'Your %s license key and installation instructions were sent by email.', 'badgefable' ),
						'<strong>' . esc_html( $plan ) . '</strong>'
					);
				} else {
					echo ' ' . esc_html__( 'Your license key and installation instructions were sent by email.', 'badgefable' );
				}
				if ( '' !== $email ) {
					echo ' ' . sprintf(
						/* translators: %s: buyer email address. */
						esc_html__( 'Check the inbox of %s (and the spam folder after 5 min).', 'badgefable' ),
						'<strong>' . esc_html( $email ) . '</strong>'
					);
				}
				?>
			</p>
			<p>
				<?php esc_html_e( 'To activate Pro on this site:', 'badgefable' ); ?>
				<?php esc_html_e( '1) Open Extensions, 2) click "Activate License" on the BadgeFable row, 3) paste the key and confirm.', 'badgefable' ); ?>
				<a class="button button-primary" style="margin-left:8px;" href="<?php echo esc_url( $plugins_url ); ?>"><?php esc_html_e( 'Open Extensions', 'badgefable' ); ?></a>
				<?php if ( '' !== $account_url ) : ?>
					<a class="button" style="margin-left:4px;" href="<?php echo esc_url( $account_url ); ?>"><?php esc_html_e( 'Open my Account', 'badgefable' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
		<?php
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}
}
