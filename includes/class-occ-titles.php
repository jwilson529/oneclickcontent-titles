<?php
/**
 * The file that defines the core plugin class.
 *
 * Registers the editor, settings, and AJAX hooks for title generation.
 *
 * @link       https://oneclickcontent.com
 * @since      1.0.0
 *
 * @package    Occ_Titles
 * @subpackage Occ_Titles/includes
 */

defined( 'ABSPATH' ) || exit;

/**
 * The core plugin class.
 *
 * Registers the admin hooks and maintains the plugin identifier and version.
 *
 * @since      1.0.0
 * @package    Occ_Titles
 * @subpackage Occ_Titles/includes
 * @author     James Wilson <info@oneclickcontent.com>
 */
class Occ_Titles {

	/**
	 * Maintains and registers all hooks for the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      Occ_Titles_Loader $loader Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The string used to uniquely identify this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string $plugin_name The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string $version The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		if ( defined( 'OCC_TITLES_VERSION' ) ) {
			$this->version = OCC_TITLES_VERSION;
		} else {
			$this->version = '2.2.1';
		}
		$this->plugin_name = 'oneclickcontent-titles';

		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - Occ_Titles_Loader: Orchestrates the hooks of the plugin.
	 * - Occ_Titles_I18n: Defines internationalization functionality.
	 * - Occ_Titles_Admin: Defines all hooks for the admin area.
	 * - Occ_Titles_Public: Retained for compatibility with existing integrations.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since 1.0.0
	 * @access private
	 */
	private function load_dependencies() {

		// The class responsible for orchestrating the actions and filters of the core plugin.
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-occ-titles-loader.php';

		// The class responsible for defining internationalization functionality of the plugin.
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-occ-titles-i18n.php';

		// The class responsible for logging plugin events and errors.
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-occ-titles-logger.php';

		// The class responsible for defining all actions that occur in the admin area.
		require_once plugin_dir_path( __DIR__ ) . 'admin/class-occ-titles-admin.php';

		// The class responsible for defining AI helper actions that occur in the admin area.
		require_once plugin_dir_path( __DIR__ ) . 'admin/class-occ-titles-openai-helper.php';
		require_once plugin_dir_path( __DIR__ ) . 'admin/class-occ-titles-google-helper.php';
		require_once plugin_dir_path( __DIR__ ) . 'admin/class-occ-titles-openrouter-helper.php';

		// The class responsible for defining settings actions that occur in the admin area.
		require_once plugin_dir_path( __DIR__ ) . 'admin/class-occ-titles-settings.php';

		// Keep the legacy class available without enqueueing its empty assets on public pages.
		require_once plugin_dir_path( __DIR__ ) . 'public/class-occ-titles-public.php';

		$this->loader = new Occ_Titles_Loader();
	}

	/**
	 * Define the locale handling for this plugin.
	 *
	 * WordPress.org-hosted plugins load translations just in time, so no
	 * manual textdomain bootstrap is required here.
	 *
	 * @since 1.0.0
	 * @access private
	 */
	private function set_locale() {
	}

	/**
	 * Register all of the hooks related to the admin area functionality of the plugin.
	 *
	 * @since 1.0.0
	 * @access private
	 */
	private function define_admin_hooks() {
		$plugin_admin      = new Occ_Titles_Admin( $this->get_plugin_name(), $this->get_version() );
		$plugin_settings   = new Occ_Titles_Settings();
		$openai_helper     = new Occ_Titles_OpenAI_Helper();
		$google_helper     = new Occ_Titles_Google_Helper();
		$openrouter_helper = new Occ_Titles_OpenRouter_Helper();

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles', 5 );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts', 5 );
		$this->loader->add_action( 'enqueue_block_editor_assets', $plugin_admin, 'occ_titles_enqueue_block_editor_assets', 5 );
		$this->loader->add_action( 'add_meta_boxes', $plugin_admin, 'add_meta_box', 5 );

		$this->loader->add_action( 'admin_menu', $plugin_settings, 'occ_titles_register_options_page' );
		$this->loader->add_action( 'admin_init', $plugin_settings, 'occ_titles_register_settings' );
		$this->loader->add_action( 'wp_ajax_occ_titles_generate_titles', $plugin_admin, 'generate_titles' );
		$this->loader->add_action( 'wp_ajax_occ_titles_save_results', $plugin_admin, 'save_generated_results' );
		$this->loader->add_action( 'wp_ajax_occ_titles_get_results', $plugin_admin, 'get_saved_results' );
		$this->loader->add_action( 'wp_ajax_occ_titles_save_voice_sample', $plugin_admin, 'save_voice_sample' );
		$this->loader->add_action( 'wp_ajax_occ_titles_auto_save', $plugin_settings, 'occ_titles_auto_save' );
		$this->loader->add_action( 'wp_ajax_occ_titles_ajax_validate_openai_api_key', $openai_helper, 'occ_titles_ajax_validate_openai_api_key' );
		$this->loader->add_action( 'wp_ajax_occ_titles_ajax_validate_google_api_key', $google_helper, 'occ_titles_ajax_validate_google_api_key' );
		$this->loader->add_action( 'wp_ajax_occ_titles_openrouter', $openrouter_helper, 'ajax_action' );
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since 1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since 1.0.0
	 * @return string The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since 1.0.0
	 * @return Occ_Titles_Loader Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since 1.0.0
	 * @return string The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}
}
