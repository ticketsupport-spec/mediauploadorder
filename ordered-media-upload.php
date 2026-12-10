<?php
/**
 * Plugin Name: Ordered Media Upload
 * Description: Upload media to the WordPress Media Library in a chosen order.
 * Version: 1.0.0
 * Requires at least: 5.3
 * Requires PHP: 7.4
 * Text Domain: ordered-media-upload
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'omu_add_admin_page' );
add_action( 'admin_enqueue_scripts', 'omu_enqueue_assets' );

function omu_can_use_uploader() {
	$user = wp_get_current_user();
	return ( in_array( 'administrator', (array) $user->roles, true ) || ( is_multisite() && is_super_admin() ) )
		&& current_user_can( 'manage_options' )
		&& current_user_can( 'upload_files' );
}

function omu_add_admin_page() {
	if ( ! omu_can_use_uploader() ) {
		return;
	}
	add_media_page(
		__( 'Ordered Upload', 'ordered-media-upload' ),
		__( 'Ordered Upload', 'ordered-media-upload' ),
		'manage_options',
		'ordered-media-upload',
		'omu_render_admin_page'
	);
}

function omu_enqueue_assets( $hook ) {
	if ( 'media_page_ordered-media-upload' !== $hook || ! omu_can_use_uploader() ) {
		return;
	}

	wp_enqueue_style( 'omu-admin', plugins_url( 'assets/admin.css', __FILE__ ), array(), '1.0.0' );
	wp_enqueue_script( 'omu-admin', plugins_url( 'assets/admin.js', __FILE__ ), array(), '1.0.0', true );
	wp_localize_script(
		'omu-admin',
		'omuSettings',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'media-form' ),
			'strings' => array(
				'pending'       => __( 'Waiting', 'ordered-media-upload' ),
				'uploading'     => __( 'Uploading', 'ordered-media-upload' ),
				'done'          => __( 'Uploaded', 'ordered-media-upload' ),
				'failed'        => __( 'Failed', 'ordered-media-upload' ),
				'moveUp'        => __( 'Move up', 'ordered-media-upload' ),
				'moveDown'      => __( 'Move down', 'ordered-media-upload' ),
				'remove'        => __( 'Remove', 'ordered-media-upload' ),
				'upload'        => __( 'Upload files', 'ordered-media-upload' ),
				'retry'         => __( 'Retry remaining files', 'ordered-media-upload' ),
				'complete'      => __( 'Upload complete. Open the Media Library to see your files.', 'ordered-media-upload' ),
				'error'         => __( 'Upload stopped. Check the Media Library before retrying: a failed connection may still have uploaded the file.', 'ordered-media-upload' ),
				'unknownError'  => __( 'The server did not return a valid upload response.', 'ordered-media-upload' ),
				'networkError'  => __( 'The upload request failed or the connection was interrupted.', 'ordered-media-upload' ),
				'dropDisabled'  => __( 'Reset the queue before adding more files.', 'ordered-media-upload' ),
			),
		)
	);
}

function omu_render_admin_page() {
	if ( ! omu_can_use_uploader() ) {
		wp_die( esc_html__( 'You are not allowed to use this uploader.', 'ordered-media-upload' ) );
	}
	?>
	<div class="wrap omu-wrap">
		<h1><?php esc_html_e( 'Ordered Media Upload', 'ordered-media-upload' ); ?></h1>
		<p><?php esc_html_e( 'Add files and arrange them in the order you want to upload them.', 'ordered-media-upload' ); ?></p>
		<p><?php esc_html_e( 'Files are uploaded one at a time, from top to bottom. Check the queue first; browser selection order can vary. The Media Library normally shows newest files first, so its display may be reversed.', 'ordered-media-upload' ); ?></p>
		<div id="omu-drop-zone" class="omu-drop-zone">
			<p><?php esc_html_e( 'Drop files here, or choose files below.', 'ordered-media-upload' ); ?></p>
			<label for="omu-files"><?php esc_html_e( 'Choose media files', 'ordered-media-upload' ); ?></label>
			<input id="omu-files" type="file" multiple>
		</div>
		<h2><?php esc_html_e( 'Upload order', 'ordered-media-upload' ); ?></h2>
		<ol id="omu-queue" class="omu-queue" aria-label="<?php esc_attr_e( 'Files in upload order', 'ordered-media-upload' ); ?>"></ol>
		<p id="omu-message" role="status" aria-live="polite"></p>
		<p>
			<button id="omu-upload" class="button button-primary" type="button" disabled><?php esc_html_e( 'Upload files', 'ordered-media-upload' ); ?></button>
			<button id="omu-reset" class="button" type="button" disabled><?php esc_html_e( 'Reset queue', 'ordered-media-upload' ); ?></button>
			<a href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>"><?php esc_html_e( 'Open Media Library', 'ordered-media-upload' ); ?></a>
		</p>
		<p><?php esc_html_e( 'Resetting the queue does not delete uploaded files.', 'ordered-media-upload' ); ?></p>
	</div>
	<?php
}
