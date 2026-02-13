<?php
/**
 * AJAX handler — Capture PayPal payment and generate download token
 */

defined( 'ABSPATH' ) || exit;

class MSELL_Ajax {

	public function __construct() {
		add_action( 'wp_ajax_msell_capture_payment', [ $this, 'capture_payment' ] );
		add_action( 'wp_ajax_nopriv_msell_capture_payment', [ $this, 'capture_payment' ] );
	}

	/**
	 * Handle payment capture from PayPal JS SDK
	 */
	public function capture_payment() {
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'msell_capture_' . $post_id ) ) {
			wp_send_json_error( [ 'message' => __( 'Security check failed.', 'minimal-sell' ) ] );
		}

		$transaction_id = sanitize_text_field( wp_unslash( $_POST['transaction_id'] ?? '' ) );
		$buyer_email    = sanitize_email( wp_unslash( $_POST['buyer_email'] ?? '' ) );
		$buyer_id       = sanitize_text_field( wp_unslash( $_POST['buyer_email'] ?? '' ) ); // payerID fallback
		$amount_paid    = floatval( $_POST['amount_paid'] ?? 0 );

		if ( empty( $transaction_id ) || empty( $post_id ) ) {
			wp_send_json_error( [ 'message' => __( 'Missing payment data.', 'minimal-sell' ) ] );
		}

		// Use buyer_id as reference if no valid email
		if ( empty( $buyer_email ) ) {
			$buyer_email = $buyer_id;
		}

		// Verify the price matches
		$expected_price = floatval( get_post_meta( $post_id, '_msell_price', true ) );
		if ( abs( $amount_paid - $expected_price ) > 0.01 ) {
			wp_send_json_error( [ 'message' => __( 'Price mismatch.', 'minimal-sell' ) ] );
		}

		// Generate secure download token
		$token = bin2hex( random_bytes( 32 ) );
		$max_downloads = absint( MSELL_Settings::get( 'msell_max_downloads', 3 ) );
		$expiry_hours  = absint( MSELL_Settings::get( 'msell_link_expiry_hours', 48 ) );

		global $wpdb;
		$table = $wpdb->prefix . 'msell_downloads';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Inserting new download record.
		$wpdb->insert( $table, [
			'token'          => $token,
			'post_id'        => $post_id,
			'buyer_email'    => $buyer_email,
			'transaction_id' => $transaction_id,
			'download_count' => 0,
			'max_downloads'  => $max_downloads,
			'created_at'     => current_time( 'mysql' ),
			'expires_at'     => gmdate( 'Y-m-d H:i:s', strtotime( '+' . $expiry_hours . ' hours' ) ),
		], [ '%s', '%d', '%s', '%s', '%d', '%d', '%s', '%s' ] );

		if ( ! $wpdb->insert_id ) {
			wp_send_json_error( [ 'message' => __( 'Failed to create download record.', 'minimal-sell' ) ] );
		}

		$download_url = add_query_arg( 'msell_download', $token, home_url( '/' ) );

		// Send email to buyer (only if we have a valid email)
		if ( is_email( $buyer_email ) ) {
			$this->send_buyer_email( $buyer_email, $post_id, $download_url, $max_downloads, $expiry_hours );
		} else {
			// Still notify seller even without buyer email
			$this->notify_seller( $buyer_email, $post_id );
		}

		wp_send_json_success( [
			'download_url' => $download_url,
			'token'        => $token,
			'message'      => __( 'Payment successful! Your download is ready.', 'minimal-sell' ),
		] );
	}

	/**
	 * Send download link email to buyer
	 */
	private function send_buyer_email( $email, $post_id, $download_url, $max_downloads, $expiry_hours ) {
		$post_title  = get_the_title( $post_id );
		$site_name   = get_bloginfo( 'name' );
		$price       = get_post_meta( $post_id, '_msell_price', true );
		$currency    = MSELL_Settings::get( 'msell_currency', 'USD' );

		$subject = sprintf(
			/* translators: 1: site name, 2: item title */
			__( '[%1$s] Your download: %2$s', 'minimal-sell' ),
			$site_name,
			$post_title
		);

		$message = sprintf(
			/* translators: 1: item title */
			__( "Thank you for your purchase!\n\nItem: %1\$s\nAmount: %2\$s\n\nDownload your file here:\n%3\$s\n\nThis link is valid for %4\$d downloads within %5\$d hours.\n\nIf you have any questions, please contact us at %6\$s.\n\nThank you,\n%7\$s", 'minimal-sell' ),
			$post_title,
			MSELL_Frontend::format_price( $price, $currency ),
			$download_url,
			$max_downloads,
			$expiry_hours,
			get_option( 'admin_email' ),
			$site_name
		);

		$headers = [
			'Content-Type: text/plain; charset=UTF-8',
			'From: ' . $site_name . ' <' . get_option( 'admin_email' ) . '>',
		];

		wp_mail( $email, $subject, $message, $headers );

		// Also notify the seller
		$seller_email = MSELL_Settings::get( 'msell_seller_email', get_option( 'admin_email' ) );
		$seller_subject = sprintf(
			/* translators: 1: item title */
			__( 'New sale: %s', 'minimal-sell' ),
			$post_title
		);
		$seller_message = sprintf(
			/* translators: 1: item title, 2: amount, 3: buyer email, 4: sales URL */
			__( "You have a new sale!\n\nItem: %1\$s\nAmount: %2\$s\nBuyer: %3\$s\n\nView all sales: %4\$s", 'minimal-sell' ),
			$post_title,
			MSELL_Frontend::format_price( $price, $currency ),
			$email,
			admin_url( 'options-general.php?page=msell-settings' )
		);

		wp_mail( $seller_email, $seller_subject, $seller_message, $headers );
	}

	/**
	 * Notify seller only (when buyer email is not available)
	 */
	private function notify_seller( $buyer_ref, $post_id ) {
		$post_title  = get_the_title( $post_id );
		$site_name   = get_bloginfo( 'name' );
		$price       = get_post_meta( $post_id, '_msell_price', true );
		$currency    = MSELL_Settings::get( 'msell_currency', 'USD' );

		$seller_email = MSELL_Settings::get( 'msell_seller_email', get_option( 'admin_email' ) );
		/* translators: %s: item title */
		$subject = sprintf( __( 'New sale: %s', 'minimal-sell' ), $post_title );
		$message = sprintf(
			/* translators: 1: item title, 2: amount, 3: buyer ref, 4: sales URL */
			__( "You have a new sale!\n\nItem: %1\$s\nAmount: %2\$s\nBuyer ref: %3\$s\n\nView all sales: %4\$s", 'minimal-sell' ),
			$post_title,
			MSELL_Frontend::format_price( $price, $currency ),
			$buyer_ref,
			admin_url( 'admin.php?page=msell-sales' )
		);

		$headers = [
			'Content-Type: text/plain; charset=UTF-8',
			'From: ' . $site_name . ' <' . get_option( 'admin_email' ) . '>',
		];

		wp_mail( $seller_email, $subject, $message, $headers );
	}
}
