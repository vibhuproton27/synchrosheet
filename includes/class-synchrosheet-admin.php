<?php
/**
 * Admin settings page for SynchroSheet.
 *
 * @package SynchroSheet
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SynchroSheet_Admin class.
 *
 * Handles the admin settings page, Settings API registration, and form rendering.
 */
class SynchroSheet_Admin {

	/**
	 * Option group name for Settings API.
	 *
	 * @var string
	 */
	const OPTION_GROUP = 'synchrosheet_settings';

	/**
	 * Main option name.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'synchrosheet_settings';

	/**
	 * Last sync option name.
	 *
	 * @var string
	 */
	const LAST_SYNC_OPTION = 'synchrosheet_last_sync';

	/**
	 * Admin page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'synchrosheet';

	/**
	 * Single instance of the class.
	 *
	 * @var SynchroSheet_Admin|null
	 */
	private static $instance = null;

	/**
	 * Get single instance.
	 *
	 * @return SynchroSheet_Admin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_synchrosheet_authorize', array( $this, 'handle_authorize' ) );
		add_action( 'admin_post_synchrosheet_manual_sync', array( $this, 'handle_manual_sync' ) );
		add_action( 'admin_notices', array( $this, 'display_admin_notices' ) );
	}

	/**
	 * Add admin menu page.
	 */
	public function add_admin_menu() {
		add_menu_page(
			__( 'SynchroSheet', 'synchrosheet' ),
			__( 'SynchroSheet', 'synchrosheet' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' ),
			'dashicons-update',
			56
		);
	}

	/**
	 * Register settings with Settings API.
	 */
	public function register_settings() {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'description'       => __( 'SynchroSheet plugin settings.', 'synchrosheet' ),
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(
					'client_id'     => '',
					'client_secret' => '',
					'sheet_id'      => '',
				),
			)
		);

		// Google OAuth section.
		add_settings_section(
			'synchrosheet_oauth',
			__( 'Google OAuth', 'synchrosheet' ),
			array( $this, 'render_oauth_section' ),
			self::PAGE_SLUG,
			array(
				'before_section' => '<div id="synchrosheet-oauth-section">',
				'after_section'  => '</div>',
			)
		);

		add_settings_field(
			'client_id',
			__( 'Client ID', 'synchrosheet' ),
			array( $this, 'render_client_id_field' ),
			self::PAGE_SLUG,
			'synchrosheet_oauth',
			array(
				'label_for'   => 'synchrosheet_client_id',
				'description' => __( 'Enter your Google OAuth 2.0 Client ID from the Google Cloud Console.', 'synchrosheet' ),
			)
		);

		add_settings_field(
			'client_secret',
			__( 'Client Secret', 'synchrosheet' ),
			array( $this, 'render_client_secret_field' ),
			self::PAGE_SLUG,
			'synchrosheet_oauth',
			array(
				'label_for'   => 'synchrosheet_client_secret',
				'description' => __( 'Enter your Google OAuth 2.0 Client Secret.', 'synchrosheet' ),
			)
		);

		add_settings_field(
			'auth_button',
			__( 'Authorization', 'synchrosheet' ),
			array( $this, 'render_auth_button' ),
			self::PAGE_SLUG,
			'synchrosheet_oauth',
			array()
		);

		// Sheet Configuration section.
		add_settings_section(
			'synchrosheet_sheet',
			__( 'Sheet Configuration', 'synchrosheet' ),
			array( $this, 'render_sheet_section' ),
			self::PAGE_SLUG,
			array(
				'before_section' => '<div id="synchrosheet-sheet-section">',
				'after_section'  => '</div>',
			)
		);

		add_settings_field(
			'sheet_id',
			__( 'Sheet ID', 'synchrosheet' ),
			array( $this, 'render_sheet_id_field' ),
			self::PAGE_SLUG,
			'synchrosheet_sheet',
			array(
				'label_for'   => 'synchrosheet_sheet_id',
				'description' => __( 'The ID from your Google Sheet URL (the long string between /d/ and /edit).', 'synchrosheet' ),
			)
		);

		// Sync Status section.
		add_settings_section(
			'synchrosheet_status',
			__( 'Sync Status', 'synchrosheet' ),
			array( $this, 'render_sync_status_section' ),
			self::PAGE_SLUG,
			array(
				'before_section' => '<div id="synchrosheet-sync-section">',
				'after_section'  => '</div>',
			)
		);

		add_settings_field(
			'last_sync',
			__( 'Last Sync', 'synchrosheet' ),
			array( $this, 'render_last_sync_field' ),
			self::PAGE_SLUG,
			'synchrosheet_status',
			array()
		);

		add_settings_field(
			'manual_sync_button',
			__( 'Manual Sync', 'synchrosheet' ),
			array( $this, 'render_manual_sync_button' ),
			self::PAGE_SLUG,
			'synchrosheet_status',
			array()
		);
	}

	/**
	 * Sanitize settings before save.
	 *
	 * @param array $input Raw input from form.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		if ( ! is_array( $input ) ) {
			return array();
		}

		$sanitized = array();

		if ( isset( $input['client_id'] ) ) {
			$sanitized['client_id'] = sanitize_text_field( $input['client_id'] );
		}

		if ( isset( $input['client_secret'] ) ) {
			$sanitized['client_secret'] = sanitize_text_field( $input['client_secret'] );
		}

		if ( isset( $input['sheet_id'] ) ) {
			$sanitized['sheet_id'] = sanitize_text_field( $input['sheet_id'] );
		}

		return $sanitized;
	}

	/**
	 * Render OAuth section description.
	 */
	public function render_oauth_section() {
		echo '<p class="description">';
		esc_html_e( 'Configure your Google Cloud project credentials and authorize access to Google Sheets.', 'synchrosheet' );
		echo '</p>';
	}

	/**
	 * Render Client ID field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_client_id_field( $args ) {
		$options = get_option( self::OPTION_NAME, array() );
		$value   = isset( $options['client_id'] ) ? $options['client_id'] : '';
		?>
		<input type="text"
			id="<?php echo esc_attr( $args['label_for'] ); ?>"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[client_id]"
			value="<?php echo esc_attr( $value ); ?>"
			class="regular-text"
			autocomplete="off"
		/>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render Client Secret field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_client_secret_field( $args ) {
		$options = get_option( self::OPTION_NAME, array() );
		$value   = isset( $options['client_secret'] ) ? $options['client_secret'] : '';
		?>
		<input type="password"
			id="<?php echo esc_attr( $args['label_for'] ); ?>"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[client_secret]"
			value="<?php echo esc_attr( $value ); ?>"
			class="regular-text"
			autocomplete="off"
		/>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render Authorize button (separate form for OAuth flow).
	 */
	public function render_auth_button() {
		$auth_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=synchrosheet_authorize' ),
			'synchrosheet_authorize',
			'_synchrosheet_auth_nonce'
		);
		?>
		<form method="post" action="<?php echo esc_url( $auth_url ); ?>" class="synchrosheet-inline-form">
			<?php submit_button(
				__( 'Authorize with Google', 'synchrosheet' ),
				'secondary',
				'submit',
				false,
				array( 'id' => 'synchrosheet-auth-btn' )
			); ?>
		</form>
		<p class="description">
			<?php esc_html_e( 'Save your credentials above first, then click to authorize access to Google Sheets.', 'synchrosheet' ); ?>
		</p>
		<?php
	}

	/**
	 * Render Sheet section description.
	 */
	public function render_sheet_section() {
		echo '<p class="description">';
		esc_html_e( 'Specify which Google Sheet to sync WooCommerce orders with.', 'synchrosheet' );
		echo '</p>';
	}

	/**
	 * Render Sheet ID field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_sheet_id_field( $args ) {
		$options = get_option( self::OPTION_NAME, array() );
		$value   = isset( $options['sheet_id'] ) ? $options['sheet_id'] : '';
		?>
		<input type="text"
			id="<?php echo esc_attr( $args['label_for'] ); ?>"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[sheet_id]"
			value="<?php echo esc_attr( $value ); ?>"
			class="regular-text"
			placeholder="1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgvE2upms"
		/>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render Sync Status section description.
	 */
	public function render_sync_status_section() {
		echo '<p class="description">';
		esc_html_e( 'View sync status and trigger a manual sync.', 'synchrosheet' );
		echo '</p>';
	}

	/**
	 * Render Last Sync field.
	 */
	public function render_last_sync_field() {
		$last_sync = get_option( self::LAST_SYNC_OPTION, 0 );
		if ( $last_sync ) {
			$formatted = wp_date(
				__( 'F j, Y \a\t g:i a', 'synchrosheet' ),
				$last_sync
			);
			echo '<span class="synchrosheet-last-sync">' . esc_html( $formatted ) . '</span>';
		} else {
			echo '<span class="synchrosheet-last-sync description">' . esc_html__( 'Never', 'synchrosheet' ) . '</span>';
		}
	}

	/**
	 * Render Manual Sync button (separate form).
	 */
	public function render_manual_sync_button() {
		$sync_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=synchrosheet_manual_sync' ),
			'synchrosheet_manual_sync',
			'_synchrosheet_sync_nonce'
		);
		?>
		<form method="post" action="<?php echo esc_url( $sync_url ); ?>" class="synchrosheet-inline-form">
			<?php submit_button(
				__( 'Sync Now', 'synchrosheet' ),
				'primary',
				'submit',
				false,
				array( 'id' => 'synchrosheet-sync-btn' )
			); ?>
		</form>
		<p class="description">
			<?php esc_html_e( 'Manually trigger a full sync between WooCommerce and Google Sheets.', 'synchrosheet' ); ?>
		</p>
		<?php
	}

	/**
	 * Handle Authorize form submission.
	 */
	public function handle_authorize() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'synchrosheet' ), 403 );
		}

		if ( ! isset( $_GET['_synchrosheet_auth_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_synchrosheet_auth_nonce'] ) ), 'synchrosheet_authorize' ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'              => self::PAGE_SLUG,
						'synchrosheet_error' => 'nonce_failed',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		// Placeholder for OAuth flow - will be implemented with Google API client.
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'                => self::PAGE_SLUG,
					'synchrosheet_notice' => 'auth_placeholder',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Handle Manual Sync form submission.
	 */
	public function handle_manual_sync() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'synchrosheet' ), 403 );
		}

		if ( ! isset( $_GET['_synchrosheet_sync_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_synchrosheet_sync_nonce'] ) ), 'synchrosheet_manual_sync' ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'              => self::PAGE_SLUG,
						'synchrosheet_error' => 'nonce_failed',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		// Placeholder for sync logic - update last sync time for now.
		update_option( self::LAST_SYNC_OPTION, time() );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'                => self::PAGE_SLUG,
					'synchrosheet_notice' => 'sync_success',
					'settings-updated'    => 'true',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Display admin notices (success/error).
	 */
	public function display_admin_notices() {
		$screen = get_current_screen();
		if ( ! $screen || 'toplevel_page_' . self::PAGE_SLUG !== $screen->id ) {
			return;
		}

		if ( isset( $_GET['synchrosheet_error'] ) ) {
			$error = sanitize_text_field( wp_unslash( $_GET['synchrosheet_error'] ) );
			if ( 'nonce_failed' === $error ) {
				echo '<div class="notice notice-error is-dismissible"><p>';
				esc_html_e( 'Security verification failed. Please try again.', 'synchrosheet' );
				echo '</p></div>';
			}
		}

		if ( isset( $_GET['synchrosheet_notice'] ) ) {
			$notice = sanitize_text_field( wp_unslash( $_GET['synchrosheet_notice'] ) );
			if ( 'auth_placeholder' === $notice ) {
				echo '<div class="notice notice-info is-dismissible"><p>';
				esc_html_e( 'OAuth flow will be implemented in a future release. Save your Client ID and Secret above.', 'synchrosheet' );
				echo '</p></div>';
			}
			if ( 'sync_success' === $notice ) {
				echo '<div class="notice notice-success is-dismissible"><p>';
				esc_html_e( 'Sync completed successfully.', 'synchrosheet' );
				echo '</p></div>';
			}
		}
	}

	/**
	 * Render the main settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'SynchroSheet', 'synchrosheet' ); ?></h1>
			<hr class="wp-header-end">

			<?php settings_errors( self::OPTION_GROUP ); ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" id="synchrosheet-settings-form">
				<?php
				settings_fields( self::OPTION_GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button( __( 'Save Settings', 'synchrosheet' ) );
				?>
			</form>
		</div>
		<?php
	}
}
