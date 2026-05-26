<?php

class LLM_Txt_Admin_Controller {

	const SETTINGS_PAGE_SLUG       = 'llm-txt-generator';
	const SETTINGS_NONCE_NAME      = 'llm_txt_settings_nonce';
	const OPTION_SITE_TITLE        = 'llm_txt_site_title';
	const OPTION_SITE_DESCRIPTION  = 'llm_txt_site_description';
	const OPTION_SECTIONS          = 'llm_txt_sections';

	// setup all WP hooks/actions
	public function init() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_settings_save' ) );
	}

	// Setup the menu in the admin panel
	public function add_admin_menu() {
		add_menu_page(
			'LLM TXT Generator',
			'LLM TXT',
			'administrator',
			self::SETTINGS_PAGE_SLUG,
			array( $this, 'display_settings_page' ),
			'dashicons-analytics'
		);

		// Register submenu for plugin settings - default page for the plugin
		add_submenu_page(
			self::SETTINGS_PAGE_SLUG, 
			'LLM TXT Settings', 
			'Settings', 
			'administrator', 
			self::SETTINGS_PAGE_SLUG, 
			array( $this, 'display_settings_page' )
		);
	}

	public function display_settings_page() {
		include plugin_dir_path( __FILE__ ) . 'templates/settings-page.php';
	}

	// Persist the settings form. Runs on every admin load, so guard first.
	public function handle_settings_save() {
		if ( ! isset( $_POST['llm_txt_save_settings'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( self::SETTINGS_NONCE_NAME );

		update_option( self::OPTION_SITE_TITLE, sanitize_text_field( $_POST['llm_txt_site_title'] ?? '' ) );
		update_option( self::OPTION_SITE_DESCRIPTION, sanitize_textarea_field( $_POST['llm_txt_site_description'] ?? '' ) );

		// Decode the JSON sections payload compiled by the form's JS on submit.
		$decoded = json_decode( wp_unslash( $_POST['llm_txt_sections'] ?? '' ), true );

		if ( is_array( $decoded ) ) {
			// Valid payload: sanitize each section and persist.
			$sections = array();
			foreach ( $decoded as $section ) {
				$clean_urls = array();
				if ( ! empty( $section['urls'] ) && is_array( $section['urls'] ) ) {
					foreach ( $section['urls'] as $url ) {
						// Tolerate the legacy plain-string shape alongside the
						// new { title, url } object.
						if ( is_string( $url ) ) {
							$url = array( 'title' => '', 'url' => $url );
						}
						$clean_url = esc_url_raw( trim( $url['url'] ?? '' ) );
						if ( '' !== $clean_url ) {
							$clean_urls[] = array(
								'title' => sanitize_text_field( $url['title'] ?? '' ),
								'url'   => $clean_url,
							);
						}
					}
				}
				$sections[] = array(
					'title'       => sanitize_text_field( $section['title'] ?? '' ),
					'description' => sanitize_textarea_field( $section['description'] ?? '' ),
					'urls'        => $clean_urls,
				);
			}
			update_option( self::OPTION_SECTIONS, $sections );
		} else {
			// Empty/malformed payload (e.g. JS failed): preserve existing sections.
			$sections = get_option( self::OPTION_SECTIONS, array() );
		}

		add_settings_error( 'llm_txt_messages', 'llm_txt_saved', 'Settings saved.', 'updated' );

		// Regenerate llms.txt with the latest settings and sections.
		llm_txt_generate_file(
			get_option( self::OPTION_SITE_TITLE, '' ),
			get_option( self::OPTION_SITE_DESCRIPTION, '' ),
			$sections
		);
	}
}
