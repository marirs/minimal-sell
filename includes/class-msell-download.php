<?php
/**
 * Download Handler — Validates token and serves file
 */

defined( 'ABSPATH' ) || exit;

class MSELL_Download {

	public function __construct() {
		add_action( 'init', [ $this, 'handle_download' ] );
		add_action( 'init', [ $this, 'handle_license_download' ] );
	}

	/**
	 * Handle download requests
	 */
	public function handle_download() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Token-based auth, no nonce needed.
		if ( ! isset( $_GET['msell_download'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Token-based auth.
		$token = sanitize_text_field( wp_unslash( $_GET['msell_download'] ) );
		if ( empty( $token ) ) {
			wp_die( esc_html__( 'Invalid download link.', 'minimal-sell' ), esc_html__( 'Download Error', 'minimal-sell' ), 403 );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'msell_downloads';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Token lookup, table name is safe prefix + constant.
		$record = $wpdb->get_row( $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is safe prefix + constant.
			"SELECT * FROM {$table} WHERE token = %s",
			$token
		) );

		if ( ! $record ) {
			wp_die( esc_html__( 'Invalid download link.', 'minimal-sell' ), esc_html__( 'Download Error', 'minimal-sell' ), 403 );
		}

		// Check expiry
		if ( strtotime( $record->expires_at ) < time() ) {
			wp_die(
				esc_html__( 'This download link has expired.', 'minimal-sell' ),
				esc_html__( 'Link Expired', 'minimal-sell' ),
				410
			);
		}

		// Check download count
		if ( $record->download_count >= $record->max_downloads ) {
			wp_die(
				sprintf(
					/* translators: %d: max download count */
					esc_html__( 'You have reached the maximum number of downloads (%d) for this purchase.', 'minimal-sell' ),
					(int) $record->max_downloads
				),
				esc_html__( 'Download Limit Reached', 'minimal-sell' ),
				403
			);
		}

		// Get the file to serve
		$file_path = $this->get_file_path( $record->post_id );
		if ( ! $file_path || ! file_exists( $file_path ) ) {
			wp_die( esc_html__( 'Download file not found. Please contact the site owner.', 'minimal-sell' ), esc_html__( 'File Not Found', 'minimal-sell' ), 404 );
		}

		// Increment download count
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Counter update.
		$wpdb->update(
			$table,
			[ 'download_count' => $record->download_count + 1 ],
			[ 'id' => $record->id ],
			[ '%d' ],
			[ '%d' ]
		);

		// Serve the file
		$this->serve_file( $file_path );
	}

	/**
	 * Get the file path for a portfolio item
	 * Priority: uploaded download file > featured image full size
	 */
	private function get_file_path( $post_id ) {
		// Check for a specific download file
		$file_id = get_post_meta( $post_id, '_msell_file_id', true );
		if ( $file_id ) {
			$path = get_attached_file( $file_id );
			if ( $path && file_exists( $path ) ) {
				return $path;
			}
		}

		// Fall back to featured image (full size)
		$thumbnail_id = get_post_thumbnail_id( $post_id );
		if ( $thumbnail_id ) {
			$path = get_attached_file( $thumbnail_id );
			if ( $path && file_exists( $path ) ) {
				return $path;
			}
		}

		return false;
	}

	/**
	 * Serve file for download
	 */
	private function serve_file( $file_path ) {
		$filename = basename( $file_path );
		$mime     = wp_check_filetype( $filename );
		$type     = $mime['type'] ?: 'application/octet-stream';
		$size     = filesize( $file_path );

		// Clean output buffer
		if ( ob_get_level() ) {
			ob_end_clean();
		}

		nocache_headers();

		header( 'Content-Type: ' . $type );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . $size );
		header( 'Content-Transfer-Encoding: binary' );
		header( 'Cache-Control: no-cache, no-store, must-revalidate' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Streaming binary file to browser.
		readfile( $file_path );
		exit;
	}

	/**
	 * Handle license download requests
	 */
	public function handle_license_download() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Token-based auth, no nonce needed.
		if ( ! isset( $_GET['msell_license'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Token-based auth.
		$token = sanitize_text_field( wp_unslash( $_GET['msell_license'] ) );
		if ( empty( $token ) ) {
			wp_die( esc_html__( 'Invalid license link.', 'minimal-sell' ), esc_html__( 'License Error', 'minimal-sell' ), 403 );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'msell_downloads';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Token lookup, table name is safe prefix + constant.
		$record = $wpdb->get_row( $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is safe prefix + constant.
			"SELECT * FROM {$table} WHERE token = %s",
			$token
		) );

		if ( ! $record ) {
			wp_die( esc_html__( 'Invalid license link.', 'minimal-sell' ), esc_html__( 'License Error', 'minimal-sell' ), 403 );
		}

		// Check expiry
		if ( strtotime( $record->expires_at ) < time() ) {
			wp_die( esc_html__( 'This link has expired.', 'minimal-sell' ), esc_html__( 'Link Expired', 'minimal-sell' ), 410 );
		}

		// Check download count
		if ( $record->download_count >= $record->max_downloads ) {
			wp_die( esc_html__( 'Download limit reached.', 'minimal-sell' ), esc_html__( 'Limit Reached', 'minimal-sell' ), 403 );
		}

		// Get license text
		$license = MSELL_Settings::get( 'msell_license_text' );
		if ( empty( $license ) ) {
			$license = MSELL_Settings::get_default_license();
		}

		// Add purchase-specific details at the top
		$post_title = get_the_title( $record->post_id );
		$site_name  = get_bloginfo( 'name' );
		$header     = "License for: {$post_title}\n";
		$header    .= "Purchased from: {$site_name}\n";
		$header    .= "Transaction: {$record->transaction_id}\n";
		$header    .= "Date: " . date_i18n( 'F j, Y', strtotime( $record->created_at ) ) . "\n";
		$header    .= str_repeat( '-', 50 ) . "\n\n";

		$content = $header . $license;

		// Serve as .txt download
		if ( ob_get_level() ) {
			ob_end_clean();
		}

		nocache_headers();

		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="license.txt"' );
		header( 'Content-Length: ' . strlen( $content ) );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text file download, not HTML context.
		echo $content;
		exit;
	}
}
