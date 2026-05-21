<?php
/**
 * Plugin Name:       Newsroom Studio
 * Plugin URI:        https://github.com/victorfdes/WordPress-VIP-Methode-to-Gutenberg
 * Description:       Methode → Gutenberg migration toolkit, custom newsroom blocks, and an editorial-empathy editor sidebar. Built as a WordPress VIP-style demo.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Victor Fernandes
 * License:           GPL-2.0-or-later
 * Text Domain:       newsroom-studio
 *
 * @package NewsroomStudio
 */

namespace NewsroomStudio;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NEWSROOM_STUDIO_VERSION', '1.0.0' );
define( 'NEWSROOM_STUDIO_PATH', plugin_dir_path( __FILE__ ) );
define( 'NEWSROOM_STUDIO_URL', plugin_dir_url( __FILE__ ) );

// Composer autoloader (Phug / pug-php). Guarded so a missing vendor/ never fatals.
if ( file_exists( NEWSROOM_STUDIO_PATH . 'vendor/autoload.php' ) ) {
	require_once NEWSROOM_STUDIO_PATH . 'vendor/autoload.php';
}

require_once NEWSROOM_STUDIO_PATH . 'includes/class-methode-parser.php';
require_once NEWSROOM_STUDIO_PATH . 'includes/class-block-serializer.php';
require_once NEWSROOM_STUDIO_PATH . 'includes/class-migrator.php';
require_once NEWSROOM_STUDIO_PATH . 'includes/class-admin-importer.php';
require_once NEWSROOM_STUDIO_PATH . 'includes/class-pug-renderer.php';

/**
 * Register every block found in the build directory.
 *
 * Each block ships a block.json that @wordpress/scripts copied into build/blocks/.
 * register_block_type() reads that metadata and wires editor/view scripts.
 */
function register_blocks(): void {
	$blocks_dir = NEWSROOM_STUDIO_PATH . 'build/blocks';

	if ( ! is_dir( $blocks_dir ) ) {
		return;
	}

	foreach ( glob( $blocks_dir . '/*', GLOB_ONLYDIR ) as $block_path ) {
		if ( file_exists( $block_path . '/block.json' ) ) {
			register_block_type( $block_path );
		}
	}
}
add_action( 'init', __NAMESPACE__ . '\\register_blocks' );

/**
 * Enqueue the editorial-empathy sidebar in the block editor only.
 */
function enqueue_editorial_sidebar(): void {
	$asset_file = NEWSROOM_STUDIO_PATH . 'build/editorial/index.asset.php';

	if ( ! file_exists( $asset_file ) ) {
		return;
	}

	$asset = require $asset_file;

	wp_enqueue_script(
		'newsroom-studio-editorial',
		NEWSROOM_STUDIO_URL . 'build/editorial/index.js',
		$asset['dependencies'],
		$asset['version'],
		true
	);

	wp_set_script_translations( 'newsroom-studio-editorial', 'newsroom-studio' );
}
add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\\enqueue_editorial_sidebar' );

/**
 * Register the WP-CLI migration command when running under WP-CLI.
 *
 * Usage: wp newsroom migrate <file.xml> [--dry-run]
 */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once NEWSROOM_STUDIO_PATH . 'includes/class-migrate-command.php';
	\WP_CLI::add_command( 'newsroom migrate', __NAMESPACE__ . '\\Migrate_Command' );
}

// Boot the admin importer page.
add_action( 'plugins_loaded', static function (): void {
	( new Admin_Importer() )->init();
} );
