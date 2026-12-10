<?php
define( 'ABSPATH', __DIR__ );
$capabilities = array();
$roles = array();
$multisite = false;
$super_admin = false;
$menu_calls = 0;
$enqueue_calls = 0;

function add_action( ...$args ) {}
function wp_get_current_user() {
	global $roles;
	return (object) array( 'roles' => $roles );
}
function is_multisite() {
	global $multisite;
	return $multisite;
}
function is_super_admin() {
	global $super_admin;
	return $super_admin;
}
function current_user_can( $capability ) {
	global $capabilities;
	return in_array( $capability, $capabilities, true );
}
function __( $text, $domain ) { return $text; }
function esc_html__( $text, $domain ) { return $text; }
function wp_die( $message ) { throw new RuntimeException( $message ); }
function add_media_page( ...$args ) {
	global $menu_calls;
	++$menu_calls;
	if ( 'manage_options' !== $args[2] ) {
		throw new RuntimeException( 'The page is not restricted to administrators.' );
	}
}
function plugins_url( ...$args ) { return '/plugin'; }
function admin_url( $path ) { return '/wp-admin/' . $path; }
function wp_create_nonce( $action ) { return $action; }
function wp_enqueue_style( ...$args ) {
	global $enqueue_calls;
	++$enqueue_calls;
}
function wp_enqueue_script( ...$args ) {}
function wp_localize_script( ...$args ) {}

require __DIR__ . '/../ordered-media-upload.php';

foreach ( array( array(), array( 'upload_files' ), array( 'manage_options' ), array( 'manage_options', 'upload_files' ) ) as $capabilities ) {
	omu_add_admin_page();
	omu_enqueue_assets( 'media_page_ordered-media-upload' );
	try {
		omu_render_admin_page();
		throw new RuntimeException( 'Unauthorized page access was allowed.' );
	} catch ( RuntimeException $error ) {
		if ( 'You are not allowed to use this uploader.' !== $error->getMessage() ) {
			throw $error;
		}
	}
}
$roles = array( 'administrator' );
$capabilities = array( 'upload_files' );
if ( omu_can_use_uploader() ) {
	throw new RuntimeException( 'Administrator without required capabilities was allowed.' );
}
if ( 0 !== $menu_calls || 0 !== $enqueue_calls ) {
	throw new RuntimeException( 'Unauthorized menu or assets were registered.' );
}
$capabilities = array( 'manage_options', 'upload_files' );
omu_add_admin_page();
omu_enqueue_assets( 'media_page_ordered-media-upload' );
omu_enqueue_assets( 'upload.php' );
if ( 1 !== $menu_calls || 1 !== $enqueue_calls ) {
	throw new RuntimeException( 'Authorized access or screen restriction failed.' );
}
$roles = array();
$multisite = true;
$super_admin = true;
if ( ! omu_can_use_uploader() ) {
	throw new RuntimeException( 'Authorized multisite super admin was denied.' );
}
echo "Access checks passed.\n";
