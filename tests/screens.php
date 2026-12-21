<?php
/** Render the complete Create workspace using the offline WordPress fixtures. */

use Imazeo\WordPress\Operations;
use Imazeo\WordPress\Workspace;

ob_start();
require __DIR__ . '/unit.php';
ob_end_clean();
foreach ( array( 'workspace', 'navigation', 'featured-media', 'lifecycle' ) as $module ) {
	require __DIR__ . '/../includes/class-' . $module . '.php';
}

function current_user_can( string $cap ): bool { return 'manage_options' !== $cap || $GLOBALS['admin']; }
function get_current_user_id(): int { return 7; }
function esc_html__( string $value ): string { return esc_html( $value ); }
function esc_attr__( string $value ): string { return esc_attr( $value ); }
function esc_html_e( string $value ): void { echo esc_html( $value ); }
function esc_attr_e( string $value ): void { echo esc_attr( $value ); }
function esc_textarea( string $value ): string { return esc_html( $value ); }
function sanitize_html_class( string $value ): string { return $value; }
function admin_url( string $path ): string { return '/wp-admin/' . $path; }
function add_query_arg( array|string $args, string $value, string $url = '' ): string {
	return is_array( $args ) ? $value . '?' . http_build_query( $args ) : $url . '?' . http_build_query( array( $args => $value ) );
}
function get_edit_post_link( int $id ): string { return admin_url( 'post.php?post=' . $id ); }
function get_the_title( int $id ): string { return 'Fixture ' . $id; }
function wp_attachment_is_image( int $id ): bool { return false; }
function wp_date( string $format, int $time ): string { return gmdate( $format, $time ); }
function wp_next_scheduled( string $hook ): bool { return false; }
function esc_url( string $url ): string { return esc_attr( $url ); }
function wp_nonce_field( string $action ): void { echo '<input type="hidden" name="_wpnonce">'; }
function wp_create_nonce( string $action ): string { return 'fixture'; }
function submit_button( string $text ): void { echo '<button type="submit">' . esc_html( $text ) . '</button>'; }
function selected( mixed $value, mixed $option ): string { return (string) $value === (string) $option ? ' selected' : ''; }

$requests_before = count( $requests );
$tasks = Operations::tasks();
foreach ( array( true, false ) as $admin ) {
	foreach ( $tasks as $task => $spec ) {
		$_GET = array( 'task' => $task );
		ob_start();
		Workspace::page();
		$html = ob_get_clean();
		expect( str_contains( $html, 'name="imazeo_task" value="' . $task . '"' ), "Missing form for $task" );
		expect( ! str_contains( $html, IMAZEO_API_KEY ), 'The API key must stay on the server.' );
		expect( $admin === str_contains( $html, 'page=imazeo-project' ), 'Only admins may see the project library.' );
		expect( isset( Operations::INSPECT[ $task ] ) === str_contains( $html, 'id="iz-inspect"' ), "Inspection controls for $task" );
		expect( (bool) $spec[3] === str_contains( $html, 'name="imazeo_ids"' ), "Source control for $task" );
		preg_match_all( '/[?;]task=([a-z_]+)/', $html, $links );
		expect( count( $tasks ) === count( $links[1] ) && ! array_diff( array_keys( $tasks ), $links[1] ), 'Each task must appear exactly once.' );
		preg_match_all( '/ id="([^"]+)"/', $html, $ids );
		expect( count( array_unique( $ids[1] ) ) === count( $ids[1] ), "Duplicate ID on $task" );
		if ( $admin && ( $argv[1] ?? '' ) === '--render' ) {
			echo json_encode( array( $task, $html ), JSON_THROW_ON_ERROR ) . "\n";
		}
	}
}
$admin = true;
$_GET = array();
ob_start();
Imazeo\WordPress\Admin::settings();
Imazeo\WordPress\Admin::media();
Imazeo\WordPress\Project_Library::page();
Imazeo\WordPress\Featured_Media::page();
$html = ob_get_clean();
foreach ( array( 'Site readiness', 'Download page preview', 'ToolArtifactsController_save', 'Review featured image' ) as $text ) {
	expect( str_contains( $html, $text ), "Missing admin control $text" );
}
expect( ! str_contains( $html, IMAZEO_API_KEY ) && ! str_contains( $html, $part['pdf'] ), 'Do not preload credentials or private files.' );
expect( count( $requests ) === $requests_before, 'Rendering a screen must not contact Imazeo.' );
if ( ( $argv[1] ?? '' ) !== '--render' ) {
	echo "Passed administrator screens and Create forms for both permission levels.\n";
}
