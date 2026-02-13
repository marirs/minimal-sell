<?php
/**
 * Portfolio Meta Box — Sell settings per portfolio item
 */

defined( 'ABSPATH' ) || exit;

class MSELL_Meta_Box {

	public function __construct() {
		add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ] );
		add_action( 'save_post', [ $this, 'save_meta_box' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_scripts' ] );
		add_action( 'init', [ $this, 'register_meta' ] );
	}

	/**
	 * Register meta fields for REST API (Gutenberg compatibility)
	 */
	public function register_meta() {
		$meta_args = [
			'show_in_rest'  => true,
			'single'        => true,
			'auth_callback' => function() { return current_user_can( 'edit_posts' ); },
		];

		register_post_meta( 'portfolio', '_msell_enabled', array_merge( $meta_args, [
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		] ) );

		register_post_meta( 'portfolio', '_msell_price', array_merge( $meta_args, [
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		] ) );

		register_post_meta( 'portfolio', '_msell_file_id', array_merge( $meta_args, [
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
		] ) );

		register_post_meta( 'portfolio', '_msell_description', array_merge( $meta_args, [
			'type'              => 'string',
			'sanitize_callback' => 'wp_kses_post',
		] ) );
	}

	/**
	 * Add meta boxes to portfolio post type
	 */
	public function add_meta_box() {
		add_meta_box(
			'msell_portfolio_sell',
			__( 'Sell This Item', 'minimal-sell' ),
			[ $this, 'render_meta_box' ],
			'portfolio',
			'side',
			'default'
		);

		add_meta_box(
			'msell_portfolio_description',
			__( 'Purchase Details', 'minimal-sell' ),
			[ $this, 'render_description_box' ],
			'portfolio',
			'normal',
			'default'
		);
	}

	/**
	 * Render meta box
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( 'msell_save_meta', 'msell_meta_nonce' );

		$enabled  = get_post_meta( $post->ID, '_msell_enabled', true );
		$price    = get_post_meta( $post->ID, '_msell_price', true );
		$file_id  = get_post_meta( $post->ID, '_msell_file_id', true );
		$file_url = $file_id ? wp_get_attachment_url( $file_id ) : '';
		$currency = MSELL_Settings::get( 'msell_currency', 'USD' );
		?>
		<p>
			<label>
				<input type="checkbox" name="msell_enabled" value="1" <?php checked( $enabled, '1' ); ?>>
				<?php esc_html_e( 'Enable selling for this item', 'minimal-sell' ); ?>
			</label>
		</p>

		<div id="msell-fields" style="<?php echo $enabled ? '' : 'display:none;'; ?>">
			<p>
					<?php /* translators: %s: currency code */ ?>
			<label for="msell_price"><strong><?php printf( esc_html__( 'Price (%s)', 'minimal-sell' ), esc_html( $currency ) ); ?></strong></label><br>
				<input type="number" id="msell_price" name="msell_price" step="0.01" min="0.01" class="widefat" value="<?php echo esc_attr( $price ); ?>" placeholder="25.00">
			</p>

			<p>
				<label><strong><?php esc_html_e( 'Download File', 'minimal-sell' ); ?></strong></label><br>
				<span class="description"><?php esc_html_e( 'Optional. If empty, the full-size featured image will be used.', 'minimal-sell' ); ?></span>
			</p>
			<p>
				<input type="hidden" id="msell_file_id" name="msell_file_id" value="<?php echo esc_attr( $file_id ); ?>">
				<span id="msell-file-name">
					<?php if ( $file_id ) : ?>
						<?php echo esc_html( basename( get_attached_file( $file_id ) ) ); ?>
					<?php endif; ?>
				</span>
				<br>
				<button type="button" id="msell-upload-btn" class="button"><?php esc_html_e( 'Upload / Select File', 'minimal-sell' ); ?></button>
				<?php if ( $file_id ) : ?>
					<button type="button" id="msell-remove-btn" class="button" style="color:#dc3545;"><?php esc_html_e( 'Remove', 'minimal-sell' ); ?></button>
				<?php else : ?>
					<button type="button" id="msell-remove-btn" class="button" style="color:#dc3545; display:none;"><?php esc_html_e( 'Remove', 'minimal-sell' ); ?></button>
				<?php endif; ?>
			</p>
		</div>

		<script>
		jQuery(function($) {
			$('input[name="msell_enabled"]').on('change', function() {
				$('#msell-fields').toggle(this.checked);
			});

			var frame;
			$('#msell-upload-btn').on('click', function(e) {
				e.preventDefault();
				if (frame) { frame.open(); return; }
				frame = wp.media({
					title: '<?php esc_html_e( 'Select Download File', 'minimal-sell' ); ?>',
					button: { text: '<?php esc_html_e( 'Use This File', 'minimal-sell' ); ?>' },
					multiple: false
				});
				frame.on('select', function() {
					var attachment = frame.state().get('selection').first().toJSON();
					$('#msell_file_id').val(attachment.id);
					$('#msell-file-name').text(attachment.filename);
					$('#msell-remove-btn').show();
				});
				frame.open();
			});

			$('#msell-remove-btn').on('click', function() {
				$('#msell_file_id').val('');
				$('#msell-file-name').text('');
				$(this).hide();
			});
		});
		</script>
		<?php
	}

	/**
	 * Render purchase description meta box
	 */
	public function render_description_box( $post ) {
		$description = get_post_meta( $post->ID, '_msell_description', true );
		$enabled     = get_post_meta( $post->ID, '_msell_enabled', true );
		?>
		<div id="msell-desc-wrap" style="<?php echo $enabled === '1' ? '' : 'display:none;'; ?>">
			<p class="description" style="margin-bottom:8px;"><?php esc_html_e( 'Displayed next to the buy button. Describe what the buyer gets.', 'minimal-sell' ); ?></p>
			<div class="msell-toolbar" style="margin-bottom:4px;display:flex;gap:4px;flex-wrap:wrap;">
				<button type="button" class="button button-small msell-fmt" data-before="&lt;strong&gt;" data-after="&lt;/strong&gt;" title="Bold"><strong>B</strong></button>
				<button type="button" class="button button-small msell-fmt" data-before="&lt;em&gt;" data-after="&lt;/em&gt;" title="Italic"><em>I</em></button>
				<button type="button" class="button button-small msell-fmt" data-before="&lt;h4&gt;" data-after="&lt;/h4&gt;" title="Heading">H4</button>
				<button type="button" class="button button-small msell-fmt" data-before="&lt;ul&gt;&#10;&lt;li&gt;" data-after="&lt;/li&gt;&#10;&lt;/ul&gt;" title="List">&#8226; List</button>
				<button type="button" class="button button-small msell-fmt" data-before="&lt;li&gt;" data-after="&lt;/li&gt;" title="List Item">+ Item</button>
				<button type="button" class="button button-small msell-fmt" data-before='&lt;a href=&quot;&quot;&gt;' data-after="&lt;/a&gt;" title="Link">&#128279; Link</button>
				<button type="button" class="button button-small" id="msell-preview-toggle" title="Preview">&#128065; Preview</button>
			</div>
			<textarea id="msell_description" name="msell_description" rows="10" class="large-text" style="width:100%;font-family:monospace;font-size:13px;"><?php echo esc_textarea( $description ); ?></textarea>
			<div id="msell-preview" style="display:none;padding:12px;border:1px solid #ddd;border-radius:4px;background:#fff;margin-top:8px;"></div>
		</div>
		<div id="msell-desc-notice" style="<?php echo $enabled === '1' ? 'display:none;' : ''; ?>">
			<p class="description"><?php esc_html_e( 'Enable "Sell This Item" in the sidebar to add purchase details.', 'minimal-sell' ); ?></p>
		</div>
		<script>
		jQuery(function($) {
			$('input[name="msell_enabled"]').on('change', function() {
				$('#msell-desc-wrap').toggle(this.checked);
				$('#msell-desc-notice').toggle(!this.checked);
			});

			// Formatting toolbar
			$('.msell-fmt').on('click', function() {
				var ta = document.getElementById('msell_description');
				if (!ta) return;
				var start = ta.selectionStart, end = ta.selectionEnd;
				var before = $(this).data('before'), after = $(this).data('after');
				var selected = ta.value.substring(start, end) || 'text';
				ta.value = ta.value.substring(0, start) + before + selected + after + ta.value.substring(end);
				ta.focus();
				ta.selectionStart = start + before.length;
				ta.selectionEnd = start + before.length + selected.length;
			});

			// Preview toggle
			$('#msell-preview-toggle').on('click', function() {
				var preview = $('#msell-preview');
				if (preview.is(':visible')) {
					preview.hide();
				} else {
					preview.html($('#msell_description').val()).show();
				}
			});
		});
		</script>
		<?php
	}

	/**
	 * Save meta box data
	 */
	public function save_meta_box( $post_id ) {
		if ( get_post_type( $post_id ) !== 'portfolio' ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Verify nonce if present (classic editor & Gutenberg meta box POST)
		$has_nonce = isset( $_POST['msell_meta_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['msell_meta_nonce'] ) ), 'msell_save_meta' );

		// Save sidebar fields only when nonce is verified (they come from our form)
		if ( $has_nonce ) {
			$enabled = isset( $_POST['msell_enabled'] ) ? '1' : '0';
			update_post_meta( $post_id, '_msell_enabled', $enabled );

			if ( isset( $_POST['msell_price'] ) ) {
				update_post_meta( $post_id, '_msell_price', sanitize_text_field( wp_unslash( $_POST['msell_price'] ) ) );
			}

			if ( isset( $_POST['msell_file_id'] ) ) {
				$file_id = absint( $_POST['msell_file_id'] );
				if ( $file_id ) {
					update_post_meta( $post_id, '_msell_file_id', $file_id );
				} else {
					delete_post_meta( $post_id, '_msell_file_id' );
				}
			}
		}

		// Description can come from either meta box — save if present
		if ( $has_nonce && isset( $_POST['msell_description'] ) ) {
			update_post_meta( $post_id, '_msell_description', wp_kses_post( wp_unslash( $_POST['msell_description'] ) ) );
		}
	}

	/**
	 * Enqueue media uploader on portfolio edit screen
	 */
	public function enqueue_admin_scripts( $hook ) {
		global $post_type;
		if ( ( $hook === 'post.php' || $hook === 'post-new.php' ) && $post_type === 'portfolio' ) {
			wp_enqueue_media();
		}
	}
}
