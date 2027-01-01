<?php
/**
 * Shared WordPress admin navigation.
 *
 * @package Imazeo
 */

namespace Imazeo\WordPress;

defined( 'ABSPATH' ) || exit;

final class Navigation {
	public static function assets( string $hook ): void {
		if ( ! in_array( $hook, array( 'settings_page_imazeo', 'media_page_imazeo-media', 'media_page_imazeo-create', 'media_page_imazeo-project', 'media_page_imazeo-featured' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'imazeo-admin', plugins_url( 'assets/admin.css', dirname( __DIR__ ) . '/imazeo.php' ), array(), '1.3.1' );
	}

	public static function header( string $active, string $title ): void {
		?>
		<header class="iz-header">
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php self::links( $active ); ?>
		</header>
		<hr class="wp-header-end">
		<?php
	}

	public static function links( string $active ): void {
		$links = array();
		if ( current_user_can( 'upload_files' ) ) {
			$links['create'] = array( __( 'Create', 'imazeo' ), 'upload.php?page=imazeo-create', 'edit' );
			$links['queue'] = array( __( 'Processing queue', 'imazeo' ), 'upload.php?page=imazeo-media', 'list-view' );
		}
		if ( current_user_can( 'manage_options' ) ) {
			$links['library'] = array( __( 'Project library', 'imazeo' ), 'upload.php?page=imazeo-project', 'portfolio' );
			$links['settings'] = array( __( 'Settings', 'imazeo' ), 'options-general.php?page=imazeo', 'admin-settings' );
		}
		?>
		<nav class="iz-links" aria-label="<?php esc_attr_e( 'Imazeo', 'imazeo' ); ?>">
			<?php foreach ( $links as $key => $item ) : ?>
				<a href="<?php echo esc_url( admin_url( $item[1] ) ); ?>" aria-current="<?php echo $active === $key ? 'page' : 'false'; ?>">
					<span aria-hidden="true" class="dashicons dashicons-<?php echo esc_attr( $item[2] ); ?>"></span><?php echo esc_html( $item[0] ); ?>
				</a>
			<?php endforeach; ?>
		</nav>
		<?php
	}

	public static function tools( string $task, array $ids, int $target, string $image_id ): void {
		$tasks = Operations::tasks();
		$groups = array(
			__( 'Images and codes', 'imazeo' ) => array( 'image', 'qr', 'barcode' ),
			__( 'Create a PDF', 'imazeo' ) => array( 'pdf_image', 'pdf_docx', 'pdf_xlsx', 'pdf_pptx', 'pdf_html', 'pdf_website' ),
			__( 'PDF pages', 'imazeo' ) => array( 'pdf_organize', 'pdf_merge', 'pdf_split', 'pdf_extract', 'pdf_crop', 'pdf_resize', 'pdf_page_numbers' ),
			__( 'Edit and secure', 'imazeo' ) => array( 'pdf_form_fields', 'pdf_metadata', 'pdf_watermark', 'pdf_redact', 'pdf_protect', 'pdf_unlock' ),
			__( 'Inspect and convert', 'imazeo' ) => array( 'pdf_info', 'pdf_render', 'pdf_text', 'pdf_images', 'pdf_ocr', 'pdf_compress', 'pdf_flatten', 'pdf_repair', 'pdf_pdfa' ),
			__( 'Document and web images', 'imazeo' ) => array( 'docx', 'xlsx', 'pptx', 'website', 'html' ),
		);
		?>
		<nav class="iz-tools" aria-label="<?php esc_attr_e( 'Media tools', 'imazeo' ); ?>">
			<label for="iz-search"><?php esc_html_e( 'Find a tool', 'imazeo' ); ?></label>
			<div class="iz-search">
				<span class="dashicons dashicons-search" aria-hidden="true"></span>
				<input type="search" id="iz-search" autocomplete="off" aria-controls="iz-categories">
			</div>
			<p role="status" hidden><?php esc_html_e( 'No matching tools. Try a different search.', 'imazeo' ); ?></p>
			<div id="iz-categories">
			<?php foreach ( $groups as $name => $keys ) : ?>
				<details <?php echo in_array( $task, $keys, true ) ? 'open' : ''; ?>>
					<summary><?php echo esc_html( $name ); ?></summary>
					<?php foreach ( $keys as $key ) :
						$args = array( 'task' => $key );
						if ( $tasks[ $key ][3] && $tasks[ $key ][3] === $tasks[ $task ][3] ) {
							$args['ids'] = implode( ',', in_array( $key, Operations::MULTIPLE, true ) ? $ids : array_slice( $ids, 0, 1 ) );
							if ( 'image' === $tasks[ $key ][3] && Api::is_uuid( $image_id ) && current_user_can( 'manage_options' ) ) {
								$args['image'] = $image_id;
							}
							if ( $target && 'image' === $key ) {
								$args['target'] = $target;
							}
						}
						?>
						<a aria-current="<?php echo $task === $key ? 'page' : 'false'; ?>" href="<?php echo esc_url( Workspace::url( $args ) ); ?>"><?php echo esc_html( $tasks[ $key ][0] ); ?></a>
					<?php endforeach; ?>
				</details>
			<?php endforeach; ?>
			</div>
		</nav>
		<?php
	}

	public static function diagnostics(): void {
		$next = wp_next_scheduled( Lifecycle::HOOK );
		$types = array();
		foreach ( array( 'application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif' ) as $mime ) {
			if ( Media::can_import( get_current_user_id(), $mime ) ) {
				$types[] = strtoupper( Media::TYPES[ $mime ] );
			}
		}
		?>
		<section class="iz-panel iz-checks">
			<h2><span class="dashicons dashicons-heart" aria-hidden="true"></span><?php esc_html_e( 'Site readiness', 'imazeo' ); ?></h2>
			<dl>
				<dt><?php esc_html_e( 'Project key source', 'imazeo' ); ?></dt>
				<dd><?php echo defined( 'IMAZEO_API_KEY' ) ? esc_html__( 'WordPress configuration', 'imazeo' ) : esc_html__( 'Encrypted site option', 'imazeo' ); ?></dd>
				<dt><?php esc_html_e( 'Private inputs', 'imazeo' ); ?></dt>
				<dd><?php echo Connection::can_seal() ? esc_html__( 'Encryption available', 'imazeo' ) : esc_html__( 'Enable OpenSSL and set a unique AUTH_KEY.', 'imazeo' ); ?></dd>
				<dt><?php esc_html_e( 'Next queue check', 'imazeo' ); ?></dt>
				<dd><?php echo $next ? esc_html( wp_date( 'M j, Y H:i', $next ) ) : esc_html__( 'No scheduled event', 'imazeo' ); ?></dd>
				<dt><?php esc_html_e( 'Available imports for your account', 'imazeo' ); ?></dt>
				<dd><?php echo $types ? esc_html( implode( ', ', $types ) ) : esc_html__( 'Check upload permissions and image editor support.', 'imazeo' ); ?></dd>
			</dl>
			<p><?php esc_html_e( 'File transfers are limited to 5 MiB per request and responses to 16 MiB. Site and project limits also apply.', 'imazeo' ); ?></p>
			<?php if ( current_user_can( 'view_site_health_checks' ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'site-health.php' ) ); ?>"><?php esc_html_e( 'Open Site Health', 'imazeo' ); ?></a>
			<?php endif; ?>
		</section>
		<?php
	}
}
