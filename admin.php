<?php

class LLM_Txt_Admin_Controller {

	const SETTINGS_PAGE_SLUG       = 'llm-txt-generator';
	const SETTINGS_NONCE_NAME      = 'llm_txt_settings_nonce';
	const IMPORT_NONCE_NAME        = 'llm_txt_import_nonce';
	const OPTION_SITE_TITLE        = 'llm_txt_site_title';
	const OPTION_SITE_DESCRIPTION  = 'llm_txt_site_description';
	const OPTION_SECTIONS          = 'llm_txt_sections';

	// setup all WP hooks/actions
	public function init() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_settings_save' ) );
		add_action( 'admin_init', array( $this, 'handle_import_from_file' ) );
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
		if ( ! check_admin_referer( self::SETTINGS_NONCE_NAME ) ) {
			add_settings_error( 'llm_txt_messages', 'llm_txt_nonce_failed', 'Could not verify the request (nonce verification failed).', 'error' );
			return;
		}

		update_option( self::OPTION_SITE_TITLE, sanitize_text_field( $_POST['llm_txt_site_title'] ?? '' ) );
		update_option( self::OPTION_SITE_DESCRIPTION, sanitize_textarea_field( $_POST['llm_txt_site_description'] ?? '' ) );

		// Decode the JSON sections payload compiled by the form's JS on submit.
		$decoded = json_decode( wp_unslash( $_POST['llm_txt_sections'] ?? '' ), true );

		if ( is_array( $decoded ) ) {
			// Valid payload: sanitize each section and persist.
			$sections = $this->sanitize_sections( $decoded );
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

	// Import the existing llms.txt: parse it, persist the parsed content as the
	// plugin settings, and regenerate the file. Runs on every admin load, so
	// guard first. The page reloads normally afterwards, showing the new values.
	public function handle_import_from_file() {
		if ( ! isset( $_POST['llm_txt_import_file'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! check_admin_referer( self::IMPORT_NONCE_NAME ) ) {
			add_settings_error( 'llm_txt_messages', 'llm_txt_nonce_failed', 'Could not verify the request (nonce verification failed).', 'error' );
			return;
		}

		$parsed = llm_txt_parse_file(); // defaults to ABSPATH . 'llms.txt'
		if ( false === $parsed ) {
			add_settings_error(
				'llm_txt_messages',
				'llm_txt_import_failed',
				'Could not read llms.txt at the site root.',
				'error'
			);
			return;
		}

		$sections = $this->sanitize_sections( $parsed['sections'] );

		update_option( self::OPTION_SITE_TITLE, sanitize_text_field( $parsed['title'] ) );
		update_option( self::OPTION_SITE_DESCRIPTION, sanitize_textarea_field( $parsed['description'] ) );
		update_option( self::OPTION_SECTIONS, $sections );

		add_settings_error( 'llm_txt_messages', 'llm_txt_imported', 'Imported settings from llms.txt.', 'updated' );

		// Regenerate (normalize) llms.txt from the freshly imported settings.
		llm_txt_generate_file(
			get_option( self::OPTION_SITE_TITLE, '' ),
			get_option( self::OPTION_SITE_DESCRIPTION, '' ),
			$sections
		);
	}

	// Sanitize a raw list of sections into the persisted { title, description,
	// urls => [ { title, url } ] } shape. Tolerates the legacy plain-string URL
	// shape and drops URLs that are empty after validation.
	private function sanitize_sections( $raw_sections ) {
		$sections = array();
		foreach ( $raw_sections as $section ) {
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
		return $sections;
	}
}
