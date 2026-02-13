<?php
/**
 * Plugin Settings Page
 */

defined( 'ABSPATH' ) || exit;

class MSELL_Settings {

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'add_menu_page' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
	}

	/**
	 * Add top-level menu page with icon
	 */
	public function add_menu_page() {
		add_menu_page(
			__( 'Minimal Sell', 'minimal-sell' ),
			__( 'Minimal Sell', 'minimal-sell' ),
			'manage_options',
			'msell-settings',
			[ $this, 'render_settings_page' ],
			'dashicons-cart',
			58 // After Comments (25), before Appearance (60)
		);

		add_submenu_page(
			'msell-settings',
			__( 'Settings', 'minimal-sell' ),
			__( 'Settings', 'minimal-sell' ),
			'manage_options',
			'msell-settings',
			[ $this, 'render_settings_page' ]
		);

		add_submenu_page(
			'msell-settings',
			__( 'Sales', 'minimal-sell' ),
			__( 'Sales', 'minimal-sell' ),
			'manage_options',
			'msell-sales',
			[ $this, 'render_sales_page' ]
		);
	}

	/**
	 * Register settings
	 */
	public function register_settings() {
		register_setting( 'msell_settings', 'msell_paypal_client_id', 'sanitize_text_field' );
		register_setting( 'msell_settings', 'msell_paypal_mode', 'sanitize_text_field' );
		register_setting( 'msell_settings', 'msell_currency', 'sanitize_text_field' );
		register_setting( 'msell_settings', 'msell_max_downloads', 'absint' );
		register_setting( 'msell_settings', 'msell_link_expiry_hours', 'absint' );
		register_setting( 'msell_settings', 'msell_seller_email', 'sanitize_email' );
		register_setting( 'msell_settings', 'msell_button_color', 'sanitize_text_field' );
		register_setting( 'msell_settings', 'msell_license_text', 'wp_kses_post' );
	}

	/**
	 * Default license text
	 */
	public static function get_default_license() {
		$site = get_bloginfo( 'name' );
		return "DIGITAL DOWNLOAD LICENSE AGREEMENT\n\nThis license is granted by {$site} (\"Licensor\") to the purchaser (\"Licensee\").\n\n1. GRANT OF LICENSE\nThe Licensor grants the Licensee a non-exclusive, non-transferable, worldwide license to use the purchased digital file (\"Work\") subject to the terms below.\n\n2. PERMITTED USES\n- Personal use (prints, wallpapers, personal projects)\n- Commercial use in a single end product (website, marketing material, publication)\n- Social media use with credit to the Licensor\n\n3. RESTRICTIONS\n- The Work may NOT be resold, sublicensed, or redistributed as-is\n- The Work may NOT be used in on-demand print services (POD) without a separate license\n- The Work may NOT be included in any competing stock/download service\n- The Work may NOT be used to train AI or machine learning models\n\n4. ATTRIBUTION\nAttribution is appreciated but not required for personal or commercial use.\n\n5. WARRANTY\nThe Work is provided \"as is\" without warranty of any kind. The Licensor is not liable for any damages arising from the use of the Work.\n\n6. TERMINATION\nThis license is effective until terminated. It terminates automatically if the Licensee breaches any terms. Upon termination, the Licensee must destroy all copies of the Work.\n\nBy downloading the Work, the Licensee agrees to these terms.";
	}

	/**
	 * Get a setting with default
	 */
	public static function get( $key, $default = '' ) {
		return get_option( $key, $default );
	}

	/**
	 * Render settings page
	 */
	public function render_settings_page() {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Minimal Sell — Settings', 'minimal-sell' ); ?></h1>

			<?php if ( self::get( 'msell_paypal_mode', 'sandbox' ) === 'sandbox' ) : ?>
				<div style="background:#fff3cd;border:1px solid #ffc107;border-left:4px solid #ffc107;padding:12px 16px;margin:16px 0;border-radius:4px;display:flex;align-items:center;gap:10px;">
					<span style="font-size:1.4em;">⚠️</span>
					<div>
						<strong><?php esc_html_e( 'Sandbox Mode Active', 'minimal-sell' ); ?></strong> —
						<?php esc_html_e( 'PayPal is in test mode. No real payments will be processed. Switch to Live when you\'re ready.', 'minimal-sell' ); ?>
					</div>
				</div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'msell_settings' ); ?>

				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="msell_paypal_mode"><?php esc_html_e( 'PayPal Mode', 'minimal-sell' ); ?></label>
						</th>
						<td>
							<select id="msell_paypal_mode" name="msell_paypal_mode">
								<option value="sandbox" <?php selected( self::get( 'msell_paypal_mode', 'sandbox' ), 'sandbox' ); ?>>
									<?php esc_html_e( 'Sandbox (Testing)', 'minimal-sell' ); ?>
								</option>
								<option value="live" <?php selected( self::get( 'msell_paypal_mode', 'sandbox' ), 'live' ); ?>>
									<?php esc_html_e( 'Live (Production)', 'minimal-sell' ); ?>
								</option>
							</select>
							<p class="description"><?php esc_html_e( 'Use Sandbox for testing, switch to Live when ready to accept real payments.', 'minimal-sell' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="msell_paypal_client_id"><?php esc_html_e( 'PayPal Client ID', 'minimal-sell' ); ?></label>
						</th>
						<td>
							<input type="text" id="msell_paypal_client_id" name="msell_paypal_client_id" class="regular-text" value="<?php echo esc_attr( self::get( 'msell_paypal_client_id' ) ); ?>">
							<p class="description">
								<?php esc_html_e( 'Get your Client ID from', 'minimal-sell' ); ?>
								<a href="https://developer.paypal.com/dashboard/applications/live" target="_blank">PayPal Developer Dashboard</a>.
								<?php esc_html_e( 'Create an app under REST API apps → copy the Client ID.', 'minimal-sell' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="msell_seller_email"><?php esc_html_e( 'PayPal Email', 'minimal-sell' ); ?></label>
						</th>
						<td>
							<input type="email" id="msell_seller_email" name="msell_seller_email" class="regular-text" value="<?php echo esc_attr( self::get( 'msell_seller_email' ) ); ?>">
							<p class="description"><?php esc_html_e( 'Your PayPal business email address (used in buyer receipts).', 'minimal-sell' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="msell_currency"><?php esc_html_e( 'Currency', 'minimal-sell' ); ?></label>
						</th>
						<td>
							<?php $currency = self::get( 'msell_currency', 'USD' ); ?>
							<select id="msell_currency" name="msell_currency">
								<option value="USD" <?php selected( $currency, 'USD' ); ?>>USD — US Dollar</option>
								<option value="EUR" <?php selected( $currency, 'EUR' ); ?>>EUR — Euro</option>
								<option value="GBP" <?php selected( $currency, 'GBP' ); ?>>GBP — British Pound</option>
								<option value="AED" <?php selected( $currency, 'AED' ); ?>>AED — UAE Dirham</option>
								<option value="INR" <?php selected( $currency, 'INR' ); ?>>INR — Indian Rupee</option>
								<option value="CAD" <?php selected( $currency, 'CAD' ); ?>>CAD — Canadian Dollar</option>
								<option value="AUD" <?php selected( $currency, 'AUD' ); ?>>AUD — Australian Dollar</option>
								<option value="JPY" <?php selected( $currency, 'JPY' ); ?>>JPY — Japanese Yen</option>
								<option value="SGD" <?php selected( $currency, 'SGD' ); ?>>SGD — Singapore Dollar</option>
								<option value="CHF" <?php selected( $currency, 'CHF' ); ?>>CHF — Swiss Franc</option>
								<option value="SEK" <?php selected( $currency, 'SEK' ); ?>>SEK — Swedish Krona</option>
								<option value="NOK" <?php selected( $currency, 'NOK' ); ?>>NOK — Norwegian Krone</option>
								<option value="DKK" <?php selected( $currency, 'DKK' ); ?>>DKK — Danish Krone</option>
								<option value="NZD" <?php selected( $currency, 'NZD' ); ?>>NZD — New Zealand Dollar</option>
								<option value="MXN" <?php selected( $currency, 'MXN' ); ?>>MXN — Mexican Peso</option>
								<option value="BRL" <?php selected( $currency, 'BRL' ); ?>>BRL — Brazilian Real</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="msell_max_downloads"><?php esc_html_e( 'Max Downloads per Purchase', 'minimal-sell' ); ?></label>
						</th>
						<td>
							<input type="number" id="msell_max_downloads" name="msell_max_downloads" class="small-text" min="1" max="100" value="<?php echo esc_attr( self::get( 'msell_max_downloads', 3 ) ); ?>">
							<p class="description"><?php esc_html_e( 'Number of times a buyer can download the file per purchase.', 'minimal-sell' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="msell_link_expiry_hours"><?php esc_html_e( 'Download Link Expiry (hours)', 'minimal-sell' ); ?></label>
						</th>
						<td>
							<input type="number" id="msell_link_expiry_hours" name="msell_link_expiry_hours" class="small-text" min="1" max="720" value="<?php echo esc_attr( self::get( 'msell_link_expiry_hours', 48 ) ); ?>">
							<p class="description"><?php esc_html_e( 'Hours before the download link expires.', 'minimal-sell' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="msell_button_color"><?php esc_html_e( 'PayPal Button Color', 'minimal-sell' ); ?></label>
						</th>
						<td>
							<?php $btn_color = self::get( 'msell_button_color', 'blue' ); ?>
							<select id="msell_button_color" name="msell_button_color">
								<option value="gold" <?php selected( $btn_color, 'gold' ); ?>>Gold</option>
								<option value="blue" <?php selected( $btn_color, 'blue' ); ?>>Blue</option>
								<option value="silver" <?php selected( $btn_color, 'silver' ); ?>>Silver</option>
								<option value="white" <?php selected( $btn_color, 'white' ); ?>>White</option>
								<option value="black" <?php selected( $btn_color, 'black' ); ?>>Black</option>
							</select>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'License', 'minimal-sell' ); ?></h2>
				<p class="description"><?php esc_html_e( 'This license text is included as a downloadable .txt file with every purchase. Edit it to match your terms.', 'minimal-sell' ); ?></p>
				<?php
				$license = self::get( 'msell_license_text' );
				if ( empty( $license ) ) {
					$license = self::get_default_license();
				}
				?>
				<textarea name="msell_license_text" rows="16" class="large-text code" style="font-family:monospace;"><?php echo esc_textarea( $license ); ?></textarea>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render sales page
	 */
	public function render_sales_page() {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Sales', 'minimal-sell' ); ?></h1>
			<?php $this->render_recent_sales(); ?>
		</div>
		<?php
	}

	/**
	 * Render recent sales table
	 */
	private function render_recent_sales() {
		global $wpdb;
		$table = $wpdb->prefix . 'msell_downloads';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only table check.
		$table_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table ) );
		if ( ! $table_exists ) {
			echo '<p>' . esc_html__( 'No sales yet. The downloads table will be created when the plugin is activated.', 'minimal-sell' ) . '</p>';
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Admin sales listing, table name is safe prefix + constant.
		$sales = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names are safe prefix + constants.
			"SELECT d.*, p.post_title FROM {$table} d
			LEFT JOIN {$wpdb->posts} p ON d.post_id = p.ID
			ORDER BY d.created_at DESC LIMIT 25"
		);

		if ( empty( $sales ) ) {
			echo '<p>' . esc_html__( 'No sales yet.', 'minimal-sell' ) . '</p>';
			return;
		}

		echo '<table class="wp-list-table widefat fixed striped">';
		echo '<thead><tr>';
		echo '<th style="width:60px;">' . esc_html__( 'Image', 'minimal-sell' ) . '</th>';
		echo '<th>' . esc_html__( 'Date', 'minimal-sell' ) . '</th>';
		echo '<th>' . esc_html__( 'Item', 'minimal-sell' ) . '</th>';
		echo '<th>' . esc_html__( 'Buyer', 'minimal-sell' ) . '</th>';
		echo '<th>' . esc_html__( 'Transaction ID', 'minimal-sell' ) . '</th>';
		echo '<th>' . esc_html__( 'Downloads', 'minimal-sell' ) . '</th>';
		echo '<th>' . esc_html__( 'Status', 'minimal-sell' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $sales as $sale ) {
			$expired = strtotime( $sale->expires_at ) < time();
			$maxed = $sale->download_count >= $sale->max_downloads;
			$status = ( $expired || $maxed ) ? '<span style="color:#dc3545;">Expired</span>' : '<span style="color:#28a745;">Active</span>';

			$thumb = '';
			if ( has_post_thumbnail( $sale->post_id ) ) {
				$thumb = get_the_post_thumbnail( $sale->post_id, [50, 50], [ 'style' => 'border-radius:4px;' ] );
			}

			echo '<tr>';
			echo '<td>' . wp_kses_post( $thumb ) . '</td>';
			echo '<td>' . esc_html( date_i18n( 'M j, Y g:ia', strtotime( $sale->created_at ) ) ) . '</td>';
			echo '<td>' . esc_html( $sale->post_title ?: '#' . $sale->post_id ) . '</td>';
			echo '<td>' . esc_html( $sale->buyer_email ) . '</td>';
			echo '<td><code>' . esc_html( $sale->transaction_id ) . '</code></td>';
			echo '<td>' . esc_html( $sale->download_count . '/' . $sale->max_downloads ) . '</td>';
			echo '<td>' . wp_kses_post( $status ) . '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
	}
}
