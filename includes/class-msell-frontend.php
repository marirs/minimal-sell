<?php
/**
 * Frontend — PayPal Buy Button on single portfolio pages
 */

defined( 'ABSPATH' ) || exit;

class MSELL_Frontend {

	public function __construct() {
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
		add_filter( 'the_content', [ $this, 'append_buy_button' ] );
	}

	/**
	 * Enqueue PayPal JS SDK and plugin script on single portfolio pages
	 */
	public function enqueue_scripts() {
		if ( ! is_singular( 'portfolio' ) ) {
			return;
		}

		$post_id = get_the_ID();
		if ( get_post_meta( $post_id, '_msell_enabled', true ) !== '1' ) {
			return;
		}

		// Inline CSS — always load for both buy and download states
		wp_add_inline_style( 'wp-block-library', '
			.msell-wrapper {
				display: flex;
				gap: 2rem;
				margin: 2rem 0;
				border: 1px solid #e0e0e0;
				border-radius: 8px;
				background: #fafafa;
				overflow: hidden;
			}
			.msell-wrapper--purchased {
				background: #d4edda;
				border-color: #c3e6cb;
			}
			.msell-col-left {
				flex: 1;
				padding: 1.5rem;
				min-width: 0;
			}
			.msell-col-right {
				flex: 1;
				padding: 1.5rem;
				border-left: 1px solid #e0e0e0;
				min-width: 0;
			}
			.msell-wrapper--purchased .msell-col-right {
				border-left-color: #c3e6cb;
			}
			.msell-col-right h4 {
				margin: 0 0 0.75rem;
				font-size: 1rem;
			}
			.msell-col-right ul {
				margin: 0.5rem 0;
				padding-left: 1.25rem;
			}
			.msell-col-right li {
				margin-bottom: 0.25rem;
			}
			.msell-buy-section h3 {
				margin: 0 0 0.5rem;
				font-size: 1.1rem;
			}
			.msell-price {
				font-size: 1.5rem;
				font-weight: 700;
				margin-bottom: 1rem;
			}
			.msell-paypal-container {
				max-width: 400px;
			}
			.msell-success h3 {
				color: #155724;
				margin: 0 0 0.5rem;
			}
			.msell-success p {
				color: #155724;
				margin: 0.25rem 0;
			}
			.msell-success a.msell-download-link {
				display: inline-block;
				margin-top: 0.75rem;
				padding: 0.6rem 1.5rem;
				background: #28a745;
				color: #fff;
				text-decoration: none;
				border-radius: 5px;
				font-weight: 600;
			}
			.msell-success a.msell-download-link:hover {
				background: #218838;
			}
			.msell-buttons {
				display: flex;
				gap: 0.75rem;
				flex-wrap: wrap;
				margin-top: 0.75rem;
			}
			.msell-buttons a.msell-download-link {
				margin-top: 0;
			}
			.msell-license-link {
				display: inline-block;
				padding: 0.6rem 1.5rem;
				background: #6c757d;
				color: #fff;
				text-decoration: none;
				border-radius: 5px;
				font-weight: 600;
			}
			.msell-license-link:hover {
				background: #5a6268;
				color: #fff;
			}
			@media (max-width: 600px) {
				.msell-wrapper {
					flex-direction: column;
					gap: 0;
				}
				.msell-col-right {
					border-left: none;
					border-top: 1px solid #e0e0e0;
				}
				.msell-wrapper--purchased .msell-col-right {
					border-top-color: #c3e6cb;
				}
			}
		' );

		// Skip PayPal SDK if visitor already has an active download
		if ( self::get_active_download( $post_id ) ) {
			return;
		}

		$client_id = MSELL_Settings::get( 'msell_paypal_client_id' );
		if ( empty( $client_id ) ) {
			return;
		}

		$currency = MSELL_Settings::get( 'msell_currency', 'USD' );

		// PayPal JS SDK — inject directly to avoid WordPress escaping & in URL
		$sdk_url = 'https://www.paypal.com/sdk/js?client-id=' . rawurlencode( $client_id )
			. '&currency=' . rawurlencode( $currency )
			. '&intent=capture&components=buttons&locale=en_US';

		add_action( 'wp_head', function() use ( $sdk_url ) {
			// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- PayPal SDK requires exact URL without WP escaping & in query string.
			printf( '<script src="%s"></script>' . "\n", esc_url( $sdk_url ) );
		} );

		// Plugin script
		wp_enqueue_script(
			'msell-checkout',
			MSELL_PLUGIN_URL . 'js/checkout.js',
			[],
			MSELL_VERSION,
			true
		);

		$price = get_post_meta( $post_id, '_msell_price', true );

		wp_localize_script( 'msell-checkout', 'msellData', [
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'postId'      => $post_id,
			'price'       => $price,
			'currency'    => $currency,
			'nonce'       => wp_create_nonce( 'msell_capture_' . $post_id ),
			'buttonColor' => MSELL_Settings::get( 'msell_button_color', 'blue' ),
			'buttonText'  => sprintf(
				/* translators: %s: formatted price */
				__( 'Buy — %s', 'minimal-sell' ),
				self::format_price( $price, $currency )
			),
		] );
	}

	/**
	 * Append buy button after portfolio content
	 */
	public function append_buy_button( $content ) {
		if ( ! is_singular( 'portfolio' ) ) {
			return $content;
		}

		$post_id = get_the_ID();
		if ( get_post_meta( $post_id, '_msell_enabled', true ) !== '1' ) {
			return $content;
		}

		$client_id = MSELL_Settings::get( 'msell_paypal_client_id' );
		if ( empty( $client_id ) ) {
			return $content;
		}

		$price       = get_post_meta( $post_id, '_msell_price', true );
		$currency    = MSELL_Settings::get( 'msell_currency', 'USD' );
		$description = get_post_meta( $post_id, '_msell_description', true );

		// Check if visitor has an active download for this post
		$active_download = self::get_active_download( $post_id );

		if ( $active_download ) {
			$download_url = add_query_arg( 'msell_download', $active_download->token, home_url( '/' ) );
			$remaining    = $active_download->max_downloads - $active_download->download_count;
			$expires_at   = strtotime( $active_download->expires_at );
			$hours_left   = max( 0, round( ( $expires_at - time() ) / 3600, 1 ) );

			$html = '<div class="msell-wrapper msell-wrapper--purchased">';
			$html .= '<div class="msell-col-left msell-success">';
			$html .= '<h3>' . esc_html__( 'Purchase Complete', 'minimal-sell' ) . '</h3>';
			$html .= '<div class="msell-price">' . esc_html( self::format_price( $price, $currency ) ) . '</div>';
			$html .= '<p>' . sprintf(
				/* translators: 1: remaining download count, 2: hours left */
				esc_html__( '%1$d more download(s) left · %2$s hours remaining', 'minimal-sell' ),
				$remaining,
				$hours_left
			) . '</p>';
			$license_url = add_query_arg( 'msell_license', $active_download->token, home_url( '/' ) );
			$html .= '<div class="msell-buttons">';
			$html .= '<a href="' . esc_url( $download_url ) . '" class="msell-download-link">' . esc_html__( 'Download File', 'minimal-sell' ) . '</a>';
			$html .= '<a href="' . esc_url( $license_url ) . '" class="msell-license-link">' . esc_html__( 'Download License', 'minimal-sell' ) . '</a>';
			$html .= '</div>';
			$html .= '</div>';

			if ( ! empty( $description ) ) {
				$html .= '<div class="msell-col-right">' . wp_kses_post( wpautop( $description ) ) . '</div>';
			}

			$html .= '</div>';

			return $content . $html;
		}

		$html = '<div class="msell-wrapper">';
		$html .= '<div class="msell-col-left msell-buy-section">';
		$html .= '<h3>' . esc_html__( 'Purchase This Image', 'minimal-sell' ) . '</h3>';
		$html .= '<div class="msell-price">' . esc_html( self::format_price( $price, $currency ) ) . '</div>';
		$html .= '<div class="msell-paypal-container" id="msell-paypal-button"></div>';
		$html .= '<div id="msell-success-message" style="display:none;"></div>';
		$html .= '</div>';

		if ( ! empty( $description ) ) {
			$html .= '<div class="msell-col-right">' . wp_kses_post( wpautop( $description ) ) . '</div>';
		}

		$html .= '</div>';

		return $content . $html;
	}

	/**
	 * Check if visitor has an active download token for this post (via cookie)
	 */
	public static function get_active_download( $post_id ) {
		$cookie_name = 'msell_token_' . $post_id;
		if ( empty( $_COOKIE[ $cookie_name ] ) ) {
			return null;
		}

		$token = sanitize_text_field( wp_unslash( $_COOKIE[ $cookie_name ] ) );

		global $wpdb;
		$table = $wpdb->prefix . 'msell_downloads';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Token lookup per request, table name is safe prefix + constant.
		$row   = $wpdb->get_row( $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is safe prefix + constant.
			"SELECT * FROM {$table} WHERE token = %s AND post_id = %d LIMIT 1",
			$token,
			$post_id
		) );

		if ( ! $row ) {
			return null;
		}

		// Check if still active
		$expired = strtotime( $row->expires_at ) < time();
		$maxed   = $row->download_count >= $row->max_downloads;

		if ( $expired || $maxed ) {
			return null;
		}

		return $row;
	}

	/**
	 * Format price with currency symbol
	 */
	public static function format_price( $price, $currency = 'USD' ) {
		$symbols = [
			'USD' => '$',
			'EUR' => '€',
			'GBP' => '£',
			'AED' => 'AED ',
			'INR' => '₹',
			'CAD' => 'CA$',
			'AUD' => 'A$',
			'JPY' => '¥',
			'SGD' => 'S$',
			'CHF' => 'CHF ',
			'SEK' => 'SEK ',
			'NOK' => 'NOK ',
			'DKK' => 'DKK ',
			'NZD' => 'NZ$',
			'MXN' => 'MX$',
			'BRL' => 'R$',
		];

		$symbol = isset( $symbols[ $currency ] ) ? $symbols[ $currency ] : $currency . ' ';

		if ( $currency === 'JPY' ) {
			return $symbol . number_format( (float) $price, 0 );
		}

		return $symbol . number_format( (float) $price, 2 );
	}
}
