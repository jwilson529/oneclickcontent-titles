<?php
/**
 * Tests for the main plugin class.
 *
 * @package Occ_Titles
 * @since 1.1.0
 */

defined( 'ABSPATH' ) || exit;

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/includes/class-occ-titles.php';

/**
 * Main class tests.
 *
 * @since 1.1.0
 */
class MainClassTest extends Occ_Titles_Test_Case {

	/**
	 * Ensure plugin name and version are set as expected.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function test_plugin_name_and_version() {
		$plugin_root = dirname( __DIR__ ) . '/';

		if ( ! defined( 'OCC_TITLES_VERSION' ) ) {
			define( 'OCC_TITLES_VERSION', '2.0.0' );
		}

		Functions\when( 'plugin_dir_path' )->alias(
			function () use ( $plugin_root ) {
				return $plugin_root;
			}
		);

		$plugin = new Occ_Titles();

		$this->assertSame( 'oneclickcontent-titles', $plugin->get_plugin_name() );
		$this->assertSame( '2.0.0', $plugin->get_version() );
	}

	/**
	 * Title generation belongs in the editor and adds no front-end assets.
	 *
	 * @return void
	 */
	public function test_assets_are_registered_only_for_admin_and_editor() {
		Functions\when( 'plugin_dir_path' )->justReturn( dirname( __DIR__ ) . '/' );
		$hooks = array();
		Functions\when( 'add_action' )->alias(
			function ( $hook, $callback ) use ( &$hooks ) {
				$hooks[ $hook ][] = $callback[1];
				return true;
			}
		);

		$plugin = new Occ_Titles();
		$plugin->run();

		$this->assertArrayNotHasKey( 'wp_enqueue_scripts', $hooks );
		$this->assertContains( 'enqueue_styles', $hooks['admin_enqueue_scripts'] );
		$this->assertContains( 'enqueue_scripts', $hooks['admin_enqueue_scripts'] );
		$this->assertContains( 'occ_titles_enqueue_block_editor_assets', $hooks['enqueue_block_editor_assets'] );
	}
}
