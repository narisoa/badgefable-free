<?php
/**
 * One-time welcome experience.
 *
 * @package BadgeFable
 */

namespace Inc\Base;

use Inc\Base\BaseController;

defined( 'ABSPATH' ) || exit;

/**
 * One-time Welcome experience shown after activation.
 * No forced redirect (rejected by .org Review Team): one dismissible
 * notice on the plugins screen instead.
 */
class Welcome extends BaseController {

	const PAGE_SLUG = 'badgefable_welcome';

	const NOTICE_TRANSIENT = 'badgefable_welcome_notice';

	const NOTICE_DISMISS_KEY = 'badgefable_welcome_dismissed';

	const NOTICE_ACTION = 'badgefable_welcome_dismiss';

	/**
	 * Register the welcome hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'addPage' ) );
		add_action( 'admin_notices', array( $this, 'maybeShowNotice' ) );
		add_action( 'wp_ajax_' . self::NOTICE_ACTION, array( $this, 'dismissNotice' ) );
		add_action( 'load-toplevel_page_' . self::PAGE_SLUG, array( $this, 'clearNotice' ) );
	}

	/**
	 * Register the hidden welcome page.
	 *
	 * @return void
	 */
	public function addPage() {
		add_menu_page(
			__( 'Welcome to BadgeFable', 'badgefable' ),
			__( 'Welcome', 'badgefable' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render' ),
			$this->plugin_url . 'assets/images/admin-icon.svg'
		);

		remove_menu_page( self::PAGE_SLUG );
	}

	/**
	 * Show the dismissible welcome notice on the Plugins screen.
	 *
	 * @return void
	 */
	public function maybeShowNotice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id ) {
			return;
		}

		if ( ! get_transient( self::NOTICE_TRANSIENT ) ) {
			return;
		}

		if ( get_user_meta( get_current_user_id(), self::NOTICE_DISMISS_KEY, true ) ) {
			return;
		}

		$welcome_url  = esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) );
		$settings_url = esc_url( admin_url( 'admin.php?page=badgefable' ) );
		$ajax_url     = esc_url_raw( admin_url( 'admin-ajax.php' ) );
		$nonce        = wp_create_nonce( self::NOTICE_ACTION );

		?>
		<div id="badgefable-welcome-notice" class="notice notice-info is-dismissible">
			<p>
				<strong><?php esc_html_e( 'Welcome to BadgeFable!', 'badgefable' ); ?></strong>
				<?php esc_html_e( 'Get started in 3 steps or jump straight to the settings.', 'badgefable' ); ?>
				<a class="button button-primary" style="margin-left:8px;" href="<?php echo esc_url( $welcome_url ); ?>"><?php esc_html_e( 'Open the Welcome screen', 'badgefable' ); ?></a>
				<a class="button" style="margin-left:4px;" href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Settings', 'badgefable' ); ?></a>
			</p>
		</div>
		<?php
		$inline_script = sprintf(
			'(function(){var notice=document.getElementById("badgefable-welcome-notice");if(!notice){return;}var dismiss=notice.querySelector(".notice-dismiss");if(!dismiss){return;}dismiss.addEventListener("click",function(){var form=new FormData();form.append("action",%1$s);form.append("nonce",%2$s);fetch(%3$s,{method:"POST",body:form});});})();',
			wp_json_encode( self::NOTICE_ACTION ),
			wp_json_encode( $nonce ),
			wp_json_encode( $ajax_url )
		);

		wp_print_inline_script_tag( $inline_script );
	}

	/**
	 * Persist the dismissed state for the current user.
	 *
	 * @return void
	 */
	public function dismissNotice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'badgefable' ) ), 403 );
		}

		check_ajax_referer( self::NOTICE_ACTION, 'nonce' );

		update_user_meta( get_current_user_id(), self::NOTICE_DISMISS_KEY, 1 );
		delete_transient( self::NOTICE_TRANSIENT );

		wp_send_json_success();
	}

	/**
	 * Clear the welcome notice when the welcome page loads.
	 *
	 * @return void
	 */
	public function clearNotice() {
		delete_transient( self::NOTICE_TRANSIENT );
	}

	/**
	 * Render the welcome page template.
	 *
	 * @return void
	 */
	public function render() {
		require_once $this->plugin_path . 'templates/welcome.php';
	}
}
