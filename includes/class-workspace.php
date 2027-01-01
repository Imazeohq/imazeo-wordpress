<?php
/**
 * Media creation and review screens.
 *
 * @package Imazeo
 */

namespace Imazeo\WordPress;

defined( 'ABSPATH' ) || exit;

final class Workspace {
	public const SLUG = 'imazeo-create';

	public static function register(): void {
		add_action( 'admin_menu', static function (): void {
			add_media_page( __( 'Create with Imazeo', 'imazeo' ), __( 'Create with Imazeo', 'imazeo' ), 'upload_files', self::SLUG, array( self::class, 'page' ) );
		} );
		add_action( 'admin_enqueue_scripts', static function ( string $hook ): void {
			if ( 'media_page_' . self::SLUG === $hook || 'media_page_imazeo-project' === $hook ) {
				wp_enqueue_media();
				wp_enqueue_script( 'imazeo-media-picker', plugins_url( 'assets/media-picker.js', dirname( __DIR__ ) . '/imazeo.php' ), array( 'media-editor' ), '1.3.1', true );
			}
		} );
		add_action( 'wp_ajax_imazeo_inspect', array( self::class, 'inspect' ) );
		add_action( 'admin_post_imazeo_review_media', array( self::class, 'review' ) );
		add_action( 'admin_post_imazeo_queue_media', array( self::class, 'enqueue' ) );
		add_action( 'admin_post_imazeo_private_result', array( self::class, 'download' ) );
	}

	public static function url( array $query = array() ): string {
		return add_query_arg( array( 'page' => self::SLUG ) + $query, admin_url( 'upload.php' ) );
	}

	public static function page(): void {
		if ( ! current_user_can( 'upload_files' ) ) {
			self::denied();
		}
		echo '<div class="wrap iz-admin">';
		Navigation::header( 'create', __( 'Create with Imazeo', 'imazeo' ) );
		$connection = Connection::current();
		if ( ! $connection ) {
			echo '<p>' . esc_html__( 'A site administrator must connect an Imazeo project in Settings → Imazeo.', 'imazeo' ) . '</p></div>';
			return;
		}
		// These parameters only choose a read-only panel.
		$task = isset( $_GET['task'] ) && is_string( $_GET['task'] ) ? sanitize_key( wp_unslash( $_GET['task'] ) ) : 'image'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token = isset( $_GET['review'] ) && is_string( $_GET['review'] ) ? sanitize_text_field( wp_unslash( $_GET['review'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$failure = isset( $_GET['message'] ) && is_string( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $failure ) {
			echo '<div class="notice notice-error"><p>' . esc_html( self::message( $failure ) ) . '</p></div>';
		}
		if ( $token ) {
			self::confirmation( $connection, $token );
			echo '</div>';
			return;
		}
		$tasks = Operations::tasks();
		$task = isset( $tasks[ $task ] ) ? $task : 'image';
		$spec = $tasks[ $task ];
		$selection = isset( $_GET['ids'] ) && is_string( $_GET['ids'] ) ? sanitize_text_field( wp_unslash( $_GET['ids'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$ids = self::ids( $selection );
		if ( $spec[3] && $selection && ( ! $ids || array_filter( $ids, static fn( int $id ): bool => ! Media::eligible( $id, get_current_user_id(), $spec[3] ) ) ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Choose up to 10 editable attachments of the required type. The previous selection was cleared.', 'imazeo' ) . '</p></div>';
			$ids = array();
		}
		$content = isset( $_GET['content'] ) && is_string( $_GET['content'] ) ? esc_url_raw( wp_unslash( $_GET['content'] ), array( 'http', 'https' ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$image_id = isset( $_GET['image'] ) && is_string( $_GET['image'] ) ? sanitize_text_field( wp_unslash( $_GET['image'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$target = isset( $_GET['target'] ) && is_string( $_GET['target'] ) ? absint( $_GET['target'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="iz-layout">
		<?php Navigation::tools( $task, $ids, $target, $image_id ); ?>
		<form class="iz-panel iz-editor" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<h2><?php echo esc_html( $spec[0] ); ?></h2>
			<p class="description"><?php esc_html_e( 'Configure your request, then review the maximum credit cost before approval.', 'imazeo' ); ?></p>
			<input type="hidden" name="action" value="imazeo_review_media">
			<input type="hidden" name="imazeo_task" value="<?php echo esc_attr( $task ); ?>">
			<?php if ( 'image' === $task && Featured_Media::target( $target ) ) : ?>
				<input type="hidden" name="imazeo_target" value="<?php echo esc_attr( (string) $target ); ?>">
			<?php endif; ?>
			<?php wp_nonce_field( 'imazeo_review_media' ); ?>
			<?php if ( $spec[3] ) : ?>
				<section class="iz-source">
					<h3><?php esc_html_e( 'Source media', 'imazeo' ); ?></h3>
					<button type="button" class="button" data-imazeo-picker="imazeo-attachments" data-imazeo-family="<?php echo esc_attr( $spec[3] ); ?>" <?php echo in_array( $task, Operations::MULTIPLE, true ) ? '' : 'data-imazeo-single="1"'; ?>><span class="dashicons dashicons-admin-media" aria-hidden="true"></span> <?php esc_html_e( 'Choose media', 'imazeo' ); ?></button>
					<span class="description"><?php echo esc_html( strtoupper( $spec[3] ) ); ?> · <?php echo in_array( $task, Operations::MULTIPLE, true ) ? esc_html__( 'Up to 10 files', 'imazeo' ) : esc_html__( 'One file', 'imazeo' ); ?> · <?php esc_html_e( '5 MiB per request', 'imazeo' ); ?></span>
					<ol class="iz-selection" aria-live="polite" data-remove="<?php esc_attr_e( 'Remove', 'imazeo' ); ?>" data-up="<?php esc_attr_e( 'Move earlier', 'imazeo' ); ?>" data-down="<?php esc_attr_e( 'Move later', 'imazeo' ); ?>">
						<?php foreach ( $ids as $source_id ) : ?>
							<li data-id="<?php echo (int) $source_id; ?>"><?php echo esc_html( get_the_title( $source_id ) ); ?></li>
						<?php endforeach; ?>
					</ol>
					<details><summary><?php esc_html_e( 'Enter attachment IDs in order', 'imazeo' ); ?></summary>
					<label class="screen-reader-text" for="imazeo-attachments"><?php esc_html_e( 'Attachment IDs', 'imazeo' ); ?></label>
					<input class="regular-text" id="imazeo-attachments" name="imazeo_ids" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>"></details>
				<?php if ( 'image' === $spec[3] ) : ?>
					<p><label for="imazeo-remote"><?php esc_html_e( 'Or use a public image URL', 'imazeo' ); ?></label><br><input class="regular-text" type="url" id="imazeo-remote" name="imazeo_remote" maxlength="2048"></p>
					<?php if ( current_user_can( 'manage_options' ) ) : ?>
						<p><label for="imazeo-project-source"><?php esc_html_e( 'Or reuse an original from this project', 'imazeo' ); ?></label><br><input class="regular-text" id="imazeo-project-source" name="imazeo_project_source" value="<?php echo esc_attr( Api::is_uuid( $image_id ) ? $image_id : '' ); ?>"></p>
					<?php endif; ?>
				<?php endif; ?>
				</section>
			<?php endif; ?>
			<?php if ( 'pdf_crop' === $task ) : ?>
				<p><?php esc_html_e( 'Cropping changes the visible page area. Use Redact content to remove sensitive information.', 'imazeo' ); ?></p>
			<?php endif; ?>
			<?php if ( isset( Operations::INSPECT[ $task ] ) ) : ?>
				<section class="iz-inspect" data-nonce="<?php echo esc_attr( wp_create_nonce( 'imazeo_inspect' ) ); ?>"
					data-failed="<?php esc_attr_e( 'Check your selection and try again.', 'imazeo' ); ?>" data-loading="<?php esc_attr_e( 'Inspecting PDF…', 'imazeo' ); ?>"
					data-page="<?php esc_attr_e( 'Page', 'imazeo' ); ?>" data-empty="<?php esc_attr_e( 'No editable fields were found.', 'imazeo' ); ?>"
					data-limit="<?php esc_attr_e( 'The selection limit has been reached. Remove an entry to add another.', 'imazeo' ); ?>"
					data-rotation="<?php esc_attr_e( 'Rotation', 'imazeo' ); ?>" data-drag="<?php esc_attr_e( 'Drag across the page to select an area, or enter coordinates in the field below.', 'imazeo' ); ?>" data-clear="<?php esc_attr_e( 'Clear selection', 'imazeo' ); ?>">
					<p class="description"><?php esc_html_e( 'Inspect sends the selected PDF to Imazeo now. Editing still requires separate approval.', 'imazeo' ); ?></p>
					<?php if ( in_array( $task, array( 'pdf_crop', 'pdf_redact', 'pdf_organize' ), true ) ) : ?>
						<label for="iz-page"><?php echo 'pdf_organize' === $task ? esc_html__( 'File number', 'imazeo' ) : esc_html__( 'Page', 'imazeo' ); ?></label>
						<input type="number" class="small-text" id="iz-page" min="1" max="<?php echo 'pdf_organize' === $task ? 10 : 100; ?>" step="1" value="1">
					<?php endif; ?>
					<button type="button" class="button" id="iz-inspect"><?php esc_html_e( 'Inspect selected PDF', 'imazeo' ); ?></button>
					<span role="status"></span><div class="iz-preview"></div>
				</section>
			<?php endif; ?>
			<?php if ( 'pdf_watermark' === $task ) : ?>
				<p class="iz-mark"><label for="iz-mark"><?php esc_html_e( 'Watermark image attachment ID', 'imazeo' ); ?></label><br>
				<input type="number" min="1" id="iz-mark" name="imazeo_mark" class="small-text">
				<button type="button" class="button" data-imazeo-picker="iz-mark" data-imazeo-family="image" data-imazeo-single="1"><?php esc_html_e( 'Choose watermark', 'imazeo' ); ?></button></p>
			<?php endif; ?>
			<?php
			$fields = Operations::form( $spec[1], 'image' === $spec[3] );
			// Present the QR payload and output options before the optional design controls.
			if ( 'qr' === $task ) {
				$properties = $fields['body']['properties'];
				$design = array_flip( array( 'transparent', 'design' ) );
				$fields['body']['properties'] = array_diff_key( $properties, $design ) + array_intersect_key( $properties, $design );
			}
			foreach ( array( 'body', 'query' ) as $area ) {
				if ( ! empty( $fields[ $area ]['properties'] ) ) {
					echo '<div class="iz-fields">';
					self::render_fields( $fields[ $area ], $area, array( 'content' => $content ) );
					echo '</div>';
				}
			}
			?>
			<?php if ( in_array( $task, array( 'pdf_unlock', 'pdf_text' ), true ) ) : ?>
				<p><?php esc_html_e( 'This result is a private download only, available for up to one hour.', 'imazeo' ); ?></p>
			<?php elseif ( 'pdf_info' !== $task ) : ?>
				<p class="iz-private"><label><input type="checkbox" name="imazeo_download" value="1"> <?php esc_html_e( 'Download privately instead of adding to the Media Library', 'imazeo' ); ?></label></p>
				<p class="description"><?php esc_html_e( 'Private files expire within one hour. PDF preview bundles, SVGs and sets over 10 files are always private. Media Library files may be publicly accessible.', 'imazeo' ); ?></p>
			<?php endif; ?>
			<?php submit_button( __( 'Review processing credits', 'imazeo' ) ); ?>
		</form></div></div>
		<?php
	}

	public static function label( string $name ): string {
		return match ( $name ) {
			'html' => __( 'HTML source', 'imazeo' ),
			'css' => __( 'CSS styles', 'imazeo' ),
			'pdf' => __( 'PDF output settings', 'imazeo' ),
			'values' => __( 'Form changes (JSON)', 'imazeo' ),
			'boxes' => __( 'Redaction rectangles (JSON)', 'imazeo' ),
			'preview' => __( 'Include a page preview and download privately', 'imazeo' ),
			'url' => __( 'Public URL', 'imazeo' ),
			'id' => __( 'ID', 'imazeo' ),
			'key' => __( 'Request key', 'imazeo' ),
			'maxOutputBytes' => __( 'Maximum output size in bytes', 'imazeo' ),
			'mode' => __( 'Mode', 'imazeo' ),
			'all' => __( 'Render up to the first ten pages', 'imazeo' ),
			'pages' => __( 'Page numbers', 'imazeo' ),
			'qrOptions' => __( 'QR style options', 'imazeo' ),
			'stripMetadata' => __( 'Strip metadata', 'imazeo' ),
			'flip' => __( 'Mirror vertically', 'imazeo' ),
			'flop' => __( 'Mirror horizontally', 'imazeo' ),
			default => ucfirst( strtolower( (string) preg_replace( '/(?<!^)([A-Z])/', ' $1', $name ) ) ),
		};
	}

	/** Present structured request settings and project results in their original hierarchy. */
	public static function render_values( array $data ): void {
		echo '<dl>';
		foreach ( $data as $key => $value ) {
			if ( 'password' === $key || null === $value || array() === $value ) {
				continue;
			}
			echo '<dt><strong>' . esc_html( is_int( $key ) ? (string) ( $key + 1 ) : self::label( $key ) ) . '</strong></dt><dd>';
			if ( is_array( $value ) ) {
				self::render_values( $value );
			} else {
				echo esc_html( '' === $value ? __( 'Clear value', 'imazeo' ) : ( is_bool( $value ) ? ( $value ? __( 'Yes', 'imazeo' ) : __( 'No', 'imazeo' ) ) : (string) $value ) );
			}
			echo '</dd>';
		}
		echo '</dl>';
	}

	/** Render only known fields, with optional style groups collapsed. */
	public static function render_fields( array $schema, string $prefix, array $defaults = array(), string $scope = 'imazeo' ): void {
		foreach ( $schema['properties'] ?? array() as $name => $field ) {
			$key = $prefix . '[' . $name . ']';
			$id = sanitize_html_class( $scope . '-' . str_replace( array( '[', ']' ), array( '-', '' ), $key ) );
			$label = self::label( $name );
			$default = $defaults[ $name ] ?? '';
			$type = $field['type'] ?? '';
			if ( isset( $field['oneOf'] ) && '' === $type ) {
				// The numeric-trim form and the boolean shorthand are equivalent options on the API.
				$field = $field['oneOf'][1] ?? $field['oneOf'][0];
				$type = $field['type'] ?? '';
			}
			if ( 'object' === $type ) {
				echo '<details><summary>' . esc_html( $label ) . '</summary><fieldset>';
				if ( ! empty( $field['description'] ) ) {
					echo '<p class="description">' . esc_html( $field['description'] ) . '</p>';
				}
				self::render_fields( $field, $key, is_array( $default ) ? $default : array(), $scope );
				echo '</fieldset></details>';
				continue;
			}
			$required = in_array( $name, $schema['required'] ?? array(), true ) && in_array( $prefix, array( 'query', 'body' ), true );
			$wide = in_array( $name, array( 'html', 'css', 'content', 'values', 'boxes', 'layout', 'url', 'requestSnapshot' ), true );
			echo '<p class="' . ( $wide ? 'iz-wide' : 'iz-control' ) . '" data-option="' . esc_attr( $name ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . ( $required ? ' <span class="iz-required">' . esc_html__( 'Required', 'imazeo' ) . '</span>' : '' ) . '</label><br>';
			if ( isset( $field['enum'] ) || 'boolean' === $type ) {
				echo '<select name="' . esc_attr( $key ) . '" id="' . esc_attr( $id ) . '"><option value="">' . ( $required ? esc_html__( 'Choose an option', 'imazeo' ) : esc_html__( 'Default', 'imazeo' ) ) . '</option>';
				$options = 'boolean' === $type ? ( $field['enum'] ?? array( true, false ) ) : $field['enum'];
				foreach ( $options as $text ) {
					$value = is_bool( $text ) ? ( $text ? 'true' : 'false' ) : (string) $text;
					$text = is_bool( $text ) ? ( $text ? __( 'Yes', 'imazeo' ) : __( 'No', 'imazeo' ) ) : $text;
					echo '<option value="' . esc_attr( (string) $value ) . '"' . selected( is_bool( $default ) ? ( $default ? 'true' : 'false' ) : $default, $value, false ) . '>' . esc_html( (string) $text ) . '</option>';
				}
				echo '</select>';
			} elseif ( in_array( $type, array( 'integer', 'number' ), true ) ) {
				printf( '<input id="%s" name="%s" type="number" step="%s" value="%s"', esc_attr( $id ), esc_attr( $key ), esc_attr( 'integer' === $type ? '1' : 'any' ), esc_attr( (string) $default ) );
				foreach ( array( 'minimum' => 'min', 'maximum' => 'max' ) as $prop => $attribute ) {
					if ( isset( $field[ $prop ] ) ) {
						echo ' ' . esc_attr( $attribute ) . '="' . esc_attr( (string) $field[ $prop ] ) . '"';
					}
				}
				echo '>';
			} elseif ( 'password' === $name ) {
				echo '<input type="password" autocomplete="new-password" maxlength="127" name="' . esc_attr( $key ) . '" id="' . esc_attr( $id ) . '">';
			} elseif ( in_array( $name, array( 'html', 'css', 'values', 'boxes', 'requestSnapshot' ), true ) ) {
				printf( '<textarea class="large-text code" rows="5" spellcheck="false" id="%s" name="%s" maxlength="%d"></textarea>', esc_attr( $id ), esc_attr( $key ), (int) ( $field['maxLength'] ?? 2048 ) );
			} elseif ( 'content' === $name ) {
				printf( '<textarea id="%s" name="%s" class="large-text" maxlength="%d" rows="2">%s</textarea>', esc_attr( $id ), esc_attr( $key ), (int) ( $field['maxLength'] ?? 2048 ), esc_textarea( (string) $default ) );
			} else {
				printf( '<input id="%s" name="%s" class="regular-text" maxlength="%d" value="%s">', esc_attr( $id ), esc_attr( $key ), (int) ( $field['maxLength'] ?? 2048 ), esc_attr( (string) $default ) );
			}
			if ( 'body' === $prefix && in_array( $name, array( 'title', 'author', 'subject', 'keywords' ), true ) ) {
				echo '<label class="iz-clear"><input type="checkbox" name="imazeo_clear[]" value="' . esc_attr( $name ) . '"> ' . esc_html__( 'Clear existing value', 'imazeo' ) . '</label>';
			}
			if ( ! empty( $field['description'] ) ) {
				echo '<br><span class="description">' . esc_html( $field['description'] ) . '</span>';
			}
			echo '</p>';
		}
	}

	/** The inspector only accepts one local PDF and a fixed, non-editing action. */
	public static function inspect(): void {
		self::check_post( 'upload_files' );
		check_ajax_referer( 'imazeo_inspect', 'nonce' );
		$task = isset( $_POST['task'] ) && is_string( $_POST['task'] ) ? sanitize_key( wp_unslash( $_POST['task'] ) ) : '';
		$id = isset( $_POST['attachment'] ) ? absint( $_POST['attachment'] ) : 0;
		$page = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1;
		$connection = Connection::current();
		if ( ! $connection || ! isset( Operations::INSPECT[ $task ] ) || $page < 1 || $page > 100 ) {
			wp_send_json_error( __( 'Connect an Imazeo project and select a PDF tool.', 'imazeo' ), 400 );
		}
		$files = Processing::reviewed_files( array( $id ), get_current_user_id(), 'pdf' );
		if ( is_wp_error( $files ) ) {
			wp_send_json_error( $files->get_error_message(), 400 );
		}
		$operation = Operations::INSPECT[ $task ];
		$query = in_array( $task, array( 'pdf_redact', 'pdf_crop' ), true ) ? array( 'page' => $page ) : array();
		$result = ( new Api( $connection['key'] ) )->call( $operation, $connection['project'], '', $query, array(), $files );
		if ( is_wp_error( $result ) || ! isset( $result['data'] ) ) {
			wp_send_json_error( is_wp_error( $result ) ? $result->get_error_message() : __( 'No PDF information returned.', 'imazeo' ), 400 );
		}
		wp_send_json_success( $result['data'] );
	}

	public static function review(): void {
		self::check_post( 'upload_files' );
		check_admin_referer( 'imazeo_review_media' );
		$user = get_current_user_id();
		$task = isset( $_POST['imazeo_task'] ) && is_string( $_POST['imazeo_task'] ) ? sanitize_key( wp_unslash( $_POST['imazeo_task'] ) ) : '';
		$spec = Operations::tasks()[ $task ] ?? null;
		$connection = Connection::current();
		$url = self::url( array( 'task' => $task ) );
		if ( ! $spec || ! $connection ) {
			self::back( $url, 'connection' );
		}
		$fields = Operations::form( $spec[1], 'image' === $spec[3] );
		// Fields are constrained and validated recursively against the fixed production schema.
		$body = Operations::fields( $fields['body'] ?: array( 'type' => 'object' ), wp_unslash( $_POST['body'] ?? array() ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$query = Operations::fields( $fields['query'], wp_unslash( $_POST['query'] ?? array() ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( is_wp_error( $body ) || is_wp_error( $query ) ) {
			self::back( $url, 'fields' );
		}
		$ids = isset( $_POST['imazeo_ids'] ) && is_string( $_POST['imazeo_ids'] ) ? self::ids( sanitize_text_field( wp_unslash( $_POST['imazeo_ids'] ) ) ) : array();
		$mark = isset( $_POST['imazeo_mark'] ) && is_string( $_POST['imazeo_mark'] ) ? absint( $_POST['imazeo_mark'] ) : 0;
		if ( 'pdf_metadata' === $task && isset( $_POST['imazeo_clear'] ) && is_array( $_POST['imazeo_clear'] ) ) {
			$clear = array_map( 'sanitize_key', array_filter( wp_unslash( $_POST['imazeo_clear'] ), 'is_string' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized and allowlisted below.
			foreach ( array_intersect( $clear, array( 'title', 'author', 'subject', 'keywords' ) ) as $name ) {
				$body[ $name ] = '';
			}
		}
		if ( ! Document::validate( $task, $body, $query, count( $ids ), $mark ) ) {
			self::back( $url, 'fields' );
		}
		$preview = ! empty( $query['preview'] ) || ! empty( $body['preview'] ) || ! empty( $body['pdf']['preview'] );
		$download = $preview || in_array( $task, array( 'pdf_unlock', 'pdf_text' ), true )
			|| ( isset( $_POST['imazeo_download'] ) && '1' === $_POST['imazeo_download'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Exact value.
		$target = isset( $_POST['imazeo_target'] ) && is_string( $_POST['imazeo_target'] ) ? absint( $_POST['imazeo_target'] ) : 0;
		$remote = isset( $_POST['imazeo_remote'] ) && is_string( $_POST['imazeo_remote'] ) ? esc_url_raw( wp_unslash( $_POST['imazeo_remote'] ), array( 'http', 'https' ) ) : '';
		$project_source = isset( $_POST['imazeo_project_source'] ) && is_string( $_POST['imazeo_project_source'] ) ? sanitize_text_field( wp_unslash( $_POST['imazeo_project_source'] ) ) : '';
		if ( 'image' === $spec[3] ) {
			if ( ( 'pdf_image' === $task && count( $ids ) > 1 ) || (int) (bool) $ids + (int) (bool) $remote + (int) (bool) $project_source !== 1
				|| ( $remote && ! Operations::url( $remote ) ) || ( $project_source && ( ! current_user_can( 'manage_options' ) || ! Api::is_uuid( $project_source ) ) ) ) {
				self::back( $url, 'fields' );
			}
			if ( $remote ) {
				$body['url'] = $remote;
			} elseif ( $project_source ) {
				$body['imageId'] = $project_source;
			}
		} elseif ( $remote || $project_source
			|| ( $spec[3] && ( in_array( $task, Operations::MULTIPLE, true ) ? ! $ids : 1 !== count( $ids ) ) ) || ( ! $spec[3] && $ids ) ) {
			self::back( $url, 'fields' );
		}
		$payload = Document::prepare( $body );
		if ( is_wp_error( $payload ) ) {
			self::back( $url, $payload->get_error_code() );
		}
		$units = Operations::units( $task, $query );
		if ( is_wp_error( $units ) ) {
			self::back( $url, 'fields' );
		}
		$groups = 'image' === $task && $ids ? array_chunk( $ids, 1 ) : array( $ids );
		$group_hashes = array();
		$mark_hash = '';
		foreach ( $groups as $group ) {
			$files = Processing::reviewed_files( $group, $user, $spec[3] );
			if ( is_wp_error( $files ) ) {
				self::back( $url, $files->get_error_code() );
			}
			if ( $mark ) {
				$watermark = Document::watermark( $mark, $user, strlen( reset( $files )['bytes'] ) );
				if ( is_wp_error( $watermark ) ) {
					self::back( $url, 'attachment' );
				}
				$mark_hash = $watermark['hash'];
			}
			$group_hashes[] = array_column( $files, 'hash', null );
			unset( $files );
		}
		$quote = ( new Api( $connection['key'] ) )->quote( $connection['project'], $spec[2], $units, (bool) $remote );
		if ( is_wp_error( $quote ) ) {
			self::back( $url, $quote->get_error_code() );
		}
		$jobs = array();
		foreach ( $groups as $i => $group ) {
			$jobs[] = $payload + array(
				'task' => $task, 'source' => $group[0] ?? 0, 'ids' => $group, 'target' => 'image' === $task && Featured_Media::target( $target ) ? $target : 0,
				'hashes' => array_combine( $group, $group_hashes[ $i ] ),
				'watermark' => $mark, 'mark_hash' => $mark_hash, 'download' => $download,
				'query' => $query, 'units' => $units, 'ceiling' => $quote['credits'],
				'remote_source' => (bool) $remote, 'project_source' => (bool) $project_source,
				'fingerprint' => wp_hash( wp_json_encode( array( $connection['generation'], $task, $group, $group_hashes[ $i ], $mark, $mark_hash, $query, $body, $download ) ) ),
			);
		}
		$token = wp_generate_uuid4();
		if ( ! Queue::store_review( $user, array(
			'token' => $token, 'project' => $connection['project'], 'generation' => $connection['generation'],
			'expires' => strtotime( $quote['expiresAt'] ), 'tasks' => $jobs,
		) ) ) {
			self::back( $url, 'queue' );
		}
		self::back( self::url( array( 'review' => $token ) ) );
	}

	private static function confirmation( array $connection, string $token ): void {
		$review = Queue::review( get_current_user_id(), $token );
		if ( ! $review || ! isset( $review['tasks'] ) || $connection['generation'] !== $review['generation'] ) {
			echo '<p>' . esc_html__( 'That media review has expired.', 'imazeo' ) . '</p>';
			return;
		}
		$jobs = $review['tasks'];
		$first = $jobs[0];
		$settings = $first['body'];
		if ( isset( $settings['pdf'] ) ) {
			$settings['pdf'] = (array) $settings['pdf'];
		}
		if ( ! empty( $first['sealed'] ) ) {
			$private = json_decode( Connection::open( $first['sealed'] ), true );
			if ( ! is_array( $private ) ) {
				echo '<p>' . esc_html__( 'Private inputs could not be read. Start a new review.', 'imazeo' ) . '</p>';
				return;
			}
			if ( isset( $private['password'] ) || isset( $private['pdf']['password'] ) ) {
				echo '<p>' . esc_html__( 'A PDF password will be sent to Imazeo for this request.', 'imazeo' ) . '</p>';
			}
			unset( $private['password'], $private['pdf']['password'] );
			$settings += $private;
		}
		echo '<section class="iz-panel iz-review">';
		?>
		<h2><?php esc_html_e( 'Approve processing', 'imazeo' ); ?></h2>
		<p class="iz-cost"><span class="dashicons dashicons-tickets-alt" aria-hidden="true"></span><?php
		/* translators: %s: maximum approved credit cost. */
		printf( esc_html__( 'Maximum cost: %s processing credits.', 'imazeo' ), esc_html( number_format_i18n( ceil( array_sum( array_column( $jobs, 'ceiling' ) ) * 100 ) / 100, 2 ) ) );
		?></p>
		<ul><?php foreach ( $jobs as $job ) : ?>
			<li><?php echo esc_html( Operations::tasks()[ $job['task'] ][0] ); ?>
				<?php foreach ( $job['ids'] as $id ) : ?>
					<?php if ( user_can( get_current_user_id(), 'edit_post', $id ) ) : ?>
						<span><?php echo esc_html( get_the_title( $id ) ); ?></span>
					<?php endif; ?>
				<?php endforeach; ?>
			</li>
		<?php endforeach; ?></ul>
		<?php if ( ! empty( $first['watermark'] ) && current_user_can( 'edit_post', $first['watermark'] ) ) : ?>
			<p><?php esc_html_e( 'Watermark', 'imazeo' ); ?> · <?php echo esc_html( get_the_title( $first['watermark'] ) ); ?></p>
		<?php endif; ?>
		<?php if ( $first['query'] || $settings ) : ?>
			<details open><summary><?php esc_html_e( 'Review request settings', 'imazeo' ); ?></summary>
				<?php self::render_values( $settings + $first['query'] ); ?>
			</details>
		<?php endif; ?>
		<p><strong><?php esc_html_e( 'Destination', 'imazeo' ); ?></strong> · <?php
		echo 'pdf_info' === $first['task'] ? esc_html__( 'Queue details', 'imazeo' ) : ( ! empty( $first['download'] ) || 'svg' === ( $first['body']['format'] ?? '' ) ? esc_html__( 'Private download for up to one hour', 'imazeo' ) : esc_html__( 'Media Library. Files may be publicly accessible. Sets over 10 files are private downloads.', 'imazeo' ) );
		?></p>
		<p class="iz-expires"><span class="dashicons dashicons-clock" aria-hidden="true"></span><?php esc_html_e( 'Approve before', 'imazeo' ); ?> <?php echo esc_html( wp_date( 'M j, H:i:s T', $review['expires'] ) ); ?></p>
		<p><?php esc_html_e( 'Approval sends the selected files, URLs or text and processing options to Imazeo. Results that you import are stored in the WordPress Media Library.', 'imazeo' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="imazeo_queue_media">
			<input type="hidden" name="imazeo_review" value="<?php echo esc_attr( $token ); ?>">
			<?php wp_nonce_field( 'imazeo_queue_media' ); ?>
			<?php submit_button( __( 'Approve and queue', 'imazeo' ) ); ?>
			<a href="<?php echo esc_url( self::url( array( 'task' => $first['task'], 'ids' => implode( ',', $first['ids'] ) ) ) ); ?>"><?php esc_html_e( 'Cancel and return to the tool', 'imazeo' ); ?></a>
		</form></section>
		<?php
	}

	public static function enqueue(): void {
		self::check_post( 'upload_files' );
		check_admin_referer( 'imazeo_queue_media' );
		$token = isset( $_POST['imazeo_review'] ) && is_string( $_POST['imazeo_review'] ) ? sanitize_text_field( wp_unslash( $_POST['imazeo_review'] ) ) : '';
		$user = get_current_user_id();
		$connection = Connection::current();
		$review = Queue::review( $user, $token );
		if ( ! $connection || empty( $review['tasks'] ) || ! Lifecycle::schedule() ) {
			self::back( self::url(), 'queue' );
		}
		foreach ( $review['tasks'] as $job ) {
			if ( ! empty( $job['watermark'] ) && ! Media::eligible( $job['watermark'], $user, 'image' ) ) {
				self::back( self::url(), 'attachment' );
			}
			foreach ( $job['ids'] as $id ) {
				if ( ! Media::eligible( $id, $user, Operations::tasks()[ $job['task'] ][3] ) ) {
					self::back( self::url(), 'attachment' );
				}
			}
		}
		$result = Queue::enqueue( $user, $token, $connection['generation'] );
		if ( is_wp_error( $result ) ) {
			self::back( self::url(), $result->get_error_code() );
		}
		self::back( admin_url( 'upload.php?page=imazeo-media&imazeo_notice=queued' ) );
	}

	public static function private_links( array $job ): void {
		if ( empty( $job['private_types'] ) || time() >= $job['expires'] ) {
			echo esc_html__( 'Private download expired.', 'imazeo' );
			return;
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="imazeo_private_result">
			<input type="hidden" name="imazeo_job" value="<?php echo esc_attr( $job['id'] ); ?>">
			<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'imazeo_private_result' ) ); ?>">
			<?php if ( count( $job['private_types'] ) > 1 ) : ?>
				<select name="part" aria-label="<?php esc_attr_e( 'Result file', 'imazeo' ); ?>">
					<?php foreach ( $job['private_types'] as $index => $extension ) : ?>
						<option value="<?php echo (int) $index; ?>"><?php echo esc_html( ( $index + 1 ) . ' · ' . strtoupper( $extension ) ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
			<?php submit_button( __( 'Download privately', 'imazeo' ), 'small', 'submit', false ); ?>
			<?php if ( ! empty( $job['has_preview'] ) ) : ?>
				<button type="submit" class="button button-small" name="preview" value="1"><?php esc_html_e( 'Download page preview', 'imazeo' ); ?></button>
			<?php endif; ?>
			<p class="description"><?php esc_html_e( 'Expires', 'imazeo' ); ?> <?php echo esc_html( wp_date( 'M j, H:i T', $job['expires'] ) ); ?></p>
		</form>
		<?php
	}

	public static function download(): void {
		self::check_post( 'upload_files' );
		check_admin_referer( 'imazeo_private_result' );
		$id = isset( $_POST['imazeo_job'] ) && is_string( $_POST['imazeo_job'] ) ? sanitize_text_field( wp_unslash( $_POST['imazeo_job'] ) ) : '';
		$job = Queue::state()['jobs'][ $id ] ?? null;
		if ( ! Api::is_uuid( $id ) || ! $job || ! Queue::visible( $job, get_current_user_id() ) ) {
			self::denied();
		}
		$bytes = get_transient( Processing::PRIVATE_PREFIX . $id );
		if ( 'files' === ( $job['private'] ?? '' ) && $job['expires'] > time() && is_array( $bytes ) ) {
			if ( isset( $_POST['preview'], $bytes['preview'] ) ) {
				$preview = base64_decode( $bytes['preview'], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Stored preview.
				if ( is_string( $preview ) ) {
					self::attachment( $preview, 'imazeo-preview.png' );
				}
			}
			$index = isset( $_POST['part'] ) ? absint( $_POST['part'] ) : 0;
			$file = $bytes['files'][ $index ] ?? null;
			if ( $file ) {
				$content = base64_decode( $file['data'], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Stored file.
				if ( is_string( $content ) ) {
					self::attachment( $content, 'imazeo-result-' . ( $index + 1 ) . '.' . $file['ext'] );
				}
			}
		}
		if ( 'svg' !== ( $job['private'] ?? '' ) || ! is_string( $bytes ) ) {
			wp_die( esc_html__( 'This private download expired.', 'imazeo' ), '', array( 'response' => 404 ) );
		}
		self::attachment( $bytes, 'imazeo-result.svg' );
	}

	public static function attachment( string $bytes, string $filename ): never {
		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		echo $bytes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Private attachment response, served as octet-stream with nosniff.
		exit;
	}

	public static function is_post(): bool {
		return isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] )
			&& 'POST' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) );
	}

	public static function check_post( string $capability ): void {
		if ( ! current_user_can( $capability ) || ! self::is_post() ) {
			self::denied();
		}
	}

	public static function denied(): never {
		wp_die( esc_html__( 'You do not have access to this operation.', 'imazeo' ), '', array( 'response' => 403 ) );
		exit;
	}

	public static function ids( string $input ): array {
		$ids = strlen( $input ) <= 240 && preg_match( '/\A[1-9]\d*(?:,[1-9]\d*)*\z/', $input ) ? wp_parse_id_list( $input ) : array();
		return count( $ids ) <= Queue::MAX_BATCH ? $ids : array();
	}

	public static function back( string $url, string $message = '' ): never {
		wp_safe_redirect( $message ? add_query_arg( 'message', $message, $url ) : $url, 303 );
		exit;
	}

	private static function message( string $issue ): string {
		return match ( $issue ) {
			'encryption' => __( 'Private inputs require OpenSSL and a unique WordPress AUTH_KEY. Check Settings → Imazeo.', 'imazeo' ),
			'connection' => __( 'Connect an Imazeo project before continuing.', 'imazeo' ),
			'credit_insufficient' => __( 'The project has insufficient processing credits.', 'imazeo' ),
			'file', 'type', 'attachment', 'size' => __( 'Choose editable local files of the requested type within the transfer limit.', 'imazeo' ),
			'fields' => __( 'Check the selected files, field values and page selection.', 'imazeo' ),
			'duplicate' => __( 'This media operation is already queued.', 'imazeo' ),
			'full' => __( 'The queue can hold 25 active jobs. Wait for some jobs to finish before approving more.', 'imazeo' ),
			'review' => __( 'This review expired or was already used. Check the queue before starting again.', 'imazeo' ),
			'queue' => __( 'Check your connection, review expiry and WP-Cron in Settings before trying again.', 'imazeo' ),
			default => __( 'Imazeo could not prepare this job. Check your project and queue before retrying.', 'imazeo' ),
		};
	}
}
