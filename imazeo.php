<?php
/**
 * Plugin Name: Imazeo
 * Plugin URI: https://imazeo.com/docs/wordpress/
 * Description: Transform images, work with PDFs, render documents and websites, and manage QR codes and barcodes from WordPress.
 * Version: 1.3.0
 * Requires at least: 6.5
 * Requires PHP: 8.2
 * Author: Imazeo
 * Author URI: https://imazeo.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: imazeo
 * Domain Path: /languages
 *
 * @package Imazeo
 */

namespace Imazeo\WordPress;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-api.php';
require_once __DIR__ . '/includes/class-operations.php';
require_once __DIR__ . '/includes/class-document.php';
require_once __DIR__ . '/includes/class-processing.php';
require_once __DIR__ . '/includes/class-connection.php';
require_once __DIR__ . '/includes/class-media.php';
require_once __DIR__ . '/includes/class-queue.php';
require_once __DIR__ . '/includes/class-worker.php';
require_once __DIR__ . '/includes/class-lifecycle.php';

add_filter( 'cron_schedules', array( Lifecycle::class, 'schedules' ) );
add_action( Lifecycle::HOOK, array( Worker::class, 'run' ) );
add_action( 'wp_initialize_site', array( Lifecycle::class, 'initialize_site' ), 20 );
register_activation_hook( __FILE__, array( Lifecycle::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Lifecycle::class, 'deactivate' ) );

if ( is_admin() ) {
	require_once __DIR__ . '/includes/class-navigation.php';
	add_action( 'admin_enqueue_scripts', array( Navigation::class, 'assets' ) );
	add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), static function ( array $links ): array {
		if ( current_user_can( 'manage_options' ) ) {
			array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=imazeo' ) ) . '">' . esc_html__( 'Settings', 'imazeo' ) . '</a>' );
		}
		return $links;
	} );
	require_once __DIR__ . '/includes/class-admin.php';
	require_once __DIR__ . '/includes/class-workspace.php';
	require_once __DIR__ . '/includes/class-project-library.php';
	require_once __DIR__ . '/includes/class-featured-media.php';
	Admin::register();
	Workspace::register();
	Project_Library::register();
	Featured_Media::register();
}
