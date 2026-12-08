<?php
/**
 * Admin page render callbacks.
 *
 * @package BadgeFable
 */

namespace Inc\Api\Callbacks;

use Inc\Base\BaseController;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the BadgeFable admin screens.
 */
class AdminCallbacks extends BaseController {

	/**
	 * Render the main BadgeFable settings screen.
	 *
	 * @return void
	 */
	public function adminDashboard() {
		require_once "$this->plugin_path/templates/admin.php";
	}
}
