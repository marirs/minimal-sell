<?php
/**
 * Plugin Name: Minimal Sell
 * Plugin URI:  https://wordpress.org/plugins/minimal-sell/
 * Description: Lightweight digital downloads for portfolio items. PayPal checkout, secure time-limited download links, no WooCommerce required.
 * Version:     1.0.0
 * Author:      Sriram Govindan
 * Author URI:  https://oneguy.net
 * License:     GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: minimal-sell
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

define( 'MSELL_VERSION', '1.0.0' );
define( 'MSELL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MSELL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Includes
require_once MSELL_PLUGIN_DIR . 'includes/class-msell-settings.php';
require_once MSELL_PLUGIN_DIR . 'includes/class-msell-meta-box.php';
require_once MSELL_PLUGIN_DIR . 'includes/class-msell-frontend.php';
require_once MSELL_PLUGIN_DIR . 'includes/class-msell-download.php';
require_once MSELL_PLUGIN_DIR . 'includes/class-msell-ajax.php';

/**
 * Create downloads table on activation
 */
function msell_activate() {
	global $wpdb;
	$table = $wpdb->prefix . 'msell_downloads';
	$charset = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE IF NOT EXISTS {$table} (
		id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		token VARCHAR(64) NOT NULL,
		post_id BIGINT(20) UNSIGNED NOT NULL,
		buyer_email VARCHAR(255) NOT NULL,
		transaction_id VARCHAR(255) NOT NULL,
		download_count INT(11) NOT NULL DEFAULT 0,
		max_downloads INT(11) NOT NULL DEFAULT 3,
		created_at DATETIME NOT NULL,
		expires_at DATETIME NOT NULL,
		PRIMARY KEY (id),
		UNIQUE KEY token (token),
		KEY post_id (post_id)
	) {$charset};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	// Create protected uploads directory
	$upload_dir = wp_upload_dir();
	$protected_dir = $upload_dir['basedir'] . '/msell-protected/';
	if ( ! file_exists( $protected_dir ) ) {
		wp_mkdir_p( $protected_dir );
		// Add .htaccess to block direct access
		file_put_contents( $protected_dir . '.htaccess', "Order Deny,Allow\nDeny from all\n" );
		// Add index.php for extra protection
		file_put_contents( $protected_dir . 'index.php', '<?php // Silence is golden.' );
	}

	update_option( 'msell_version', MSELL_VERSION );
}
register_activation_hook( __FILE__, 'msell_activate' );

/**
 * Ensure DB table exists (handles symlinked plugins where activation hook doesn't fire)
 */
function msell_maybe_create_table() {
	if ( get_option( 'msell_version' ) !== MSELL_VERSION ) {
		msell_activate();
	}
}
add_action( 'plugins_loaded', 'msell_maybe_create_table' );

/**
 * Initialize plugin
 */
function msell_init() {
	// Settings & admin menu always load
	new MSELL_Settings();

	// Portfolio-dependent classes only load when the post type exists
	if ( ! post_type_exists( 'portfolio' ) ) {
		add_action( 'admin_notices', 'msell_missing_portfolio_notice' );
		return;
	}

	new MSELL_Meta_Box();
	new MSELL_Frontend();
	new MSELL_Download();
	new MSELL_Ajax();
}
add_action( 'init', 'msell_init', 20 );

/**
 * Admin notice when portfolio post type is missing
 */
function msell_missing_portfolio_notice() {
	?>
	<div class="notice notice-warning is-dismissible">
		<p>
			<strong><?php esc_html_e( 'Minimal Sell', 'minimal-sell' ); ?>:</strong>
			<?php esc_html_e( 'The "portfolio" post type was not found. Please activate a theme or plugin that registers it. (e.g: minimalio portfolio or the likes)', 'minimal-sell' ); ?>
		</p>
	</div>
	<?php
}
