<?php
/**
 * Document request validation and result decoding.
 *
 * @package Imazeo
 */

namespace Imazeo\WordPress;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Document {
	public static function password( string $value ): bool {
		return '' !== trim( $value ) && strlen( $value ) <= 127 && ! preg_match( '/[\x00-\x1f\x7f]/', $value );
	}

	/** Check conditions spanning more than one form control before obtaining a quote. */
	public static function validate( string $task, array $body, array $query, int $count, int $watermark ): bool {
		$password = $body['password'] ?? $body['pdf']['password'] ?? null;
		if ( null !== $password && ! self::password( $password ) ) {
			return false;
		}
		if ( $watermark && 'pdf_watermark' !== $task ) {
			return false;
		}
		if ( isset( $query['ranges'] ) ) {
			$ranges = explode( ',', $query['ranges'] );
			if ( count( $ranges ) > 100 ) {
				return false;
			}
			foreach ( $ranges as $range ) {
				if ( ! preg_match( '/\A([1-9]\d{0,2})(?:[ \t]*-[ \t]*([1-9]\d{0,2}))?\z/', trim( $range ), $match )
					|| (int) $match[1] > 100 || ( isset( $match[2] ) && ( (int) $match[2] < (int) $match[1] || (int) $match[2] > 100 ) ) ) {
					return false;
				}
			}
		}
		switch ( $task ) {
			case 'pdf_watermark':
				if ( 'image' === ( $query['type'] ?? '' ) ) {
					return $watermark > 0 && ! isset( $body['text'] ) && ! array_intersect( array_keys( $query ), array( 'font', 'fontSize', 'color' ) );
				}
				return ! $watermark && '' !== trim( $body['text'] ?? '' ) && ! isset( $query['size'] );
			case 'pdf_split':
				return ( 'ranges' === ( $query['splitMode'] ?? '' ) ) === isset( $query['ranges'] );
			case 'pdf_organize':
				$entries = explode( ',', $query['layout'] );
				$sources = array( 1 => true );
				foreach ( $entries as $entry ) {
					if ( str_contains( $entry, '/' ) ) {
						$sources[ (int) $entry ] = true;
					}
				}
				return count( $entries ) <= 100 && count( $sources ) === $count && max( array_keys( $sources ) ) === $count;
			case 'pdf_resize':
				return 'custom' === $query['pageSize']
					? isset( $query['widthMm'], $query['heightMm'] ) && ! isset( $query['orientation'] )
					: ! isset( $query['widthMm'] ) && ! isset( $query['heightMm'] );
			case 'pdf_crop':
				$edges = array_map( 'intval', explode( ',', $query['cropBox'] ) );
				return 4 === count( $edges ) && self::rectangle( ...$edges );
			case 'pdf_redact':
			case 'pdf_form_fields':
				$redact = 'pdf_redact' === $task;
				$list = json_decode( $body[ $redact ? 'boxes' : 'values' ], false, 8 );
				if ( ! is_array( $list ) || ! $list || count( $list ) > ( $redact ? 50 : 150 ) ) {
					return false;
				}
				$seen = array();
				foreach ( $list as $item ) {
					if ( ! is_object( $item ) ) {
						return false;
					}
					if ( $redact ) {
						if ( 5 !== count( (array) $item ) || ! is_int( $item->page ?? null ) || $item->page < 1 || $item->page > 100
							|| ! self::rectangle( $item->left ?? null, $item->top ?? null, $item->right ?? null, $item->bottom ?? null ) ) {
							return false;
						}
					} else {
						if ( 2 !== count( (array) $item ) || ! property_exists( $item, 'value' ) || ! is_string( $item->name ?? null )
							|| ! self::form_string( $item->name, 1024 ) || '' === $item->name || isset( $seen[ $item->name ] ) || ! self::form_value( $item->value ) ) {
							return false;
						}
						$seen[ $item->name ] = true;
					}
				}
				return true;
			case 'pdf_metadata':
				return (bool) $body;
			case 'pdf_website':
			case 'website':
				return Operations::url( $body['url'] ?? '' );
			default:
				return true;
		}
	}

	private static function rectangle( mixed $left, mixed $top, mixed $right, mixed $bottom ): bool {
		return is_int( $left ) && is_int( $top ) && is_int( $right ) && is_int( $bottom )
			&& $left >= 0 && $top >= 0 && $right <= 1000 && $bottom <= 1000 && $left < $right && $top < $bottom;
	}

	/** The PDF parser counts UTF-16 code units, including pairs for supplementary characters. */
	private static function form_string( mixed $value, int $limit = 2048 ): bool {
		return is_string( $value ) && preg_match_all( '/./us', $value ) + preg_match_all( '/[\x{10000}-\x{10ffff}]/u', $value ) <= $limit;
	}

	private static function form_value( mixed $value ): bool {
		if ( ! is_array( $value ) ) {
			return null === $value || is_bool( $value ) || self::form_string( $value );
		}
		return count( $value ) <= 100 && ! array_filter( $value, static fn( $v ) => ! self::form_string( $v ) )
			&& count( array_unique( $value ) ) === count( $value );
	}

	/** Store password-bearing input separately and keep credentials out of review summaries. */
	public static function prepare( array $body ): array|WP_Error {
		$private = array();
		foreach ( array( 'password', 'html', 'css', 'values' ) as $key ) {
			if ( isset( $body[ $key ] ) ) {
				$private[ $key ] = $body[ $key ];
				unset( $body[ $key ] );
			}
		}
		if ( isset( $body['pdf']['password'] ) ) {
			$private['pdf'] = $body['pdf'];
			unset( $body['pdf'] );
		}
		$sealed = $private ? Connection::seal( wp_json_encode( $private ) ) : '';
		if ( $private && '' === $sealed ) {
			return new WP_Error( 'encryption', __( 'OpenSSL and a unique WordPress authentication key are required for this tool.', 'imazeo' ) );
		}
		return array( 'body' => $body, 'sealed' => $sealed );
	}

	/** Restore protected inputs only inside an authorized worker. */
	public static function payload( array $job ): array|WP_Error {
		$body = $job['body'];
		if ( ! empty( $job['sealed'] ) ) {
			$private = json_decode( Connection::open( $job['sealed'] ), true );
			if ( ! is_array( $private ) || ! $private ) {
				return new WP_Error( 'encryption', __( 'The private request expired. Review the source again.', 'imazeo' ) );
			}
			$body += $private;
		}
		if ( isset( $body['pdf'] ) ) {
			$body['pdf'] = wp_json_encode( $body['pdf'] );
		}
		return $body;
	}

	public static function watermark( int $id, int $user, int $size, ?string $hash = null ): array|WP_Error {
		$image = Media::read( $id, $user, 'image' );
		if ( is_wp_error( $image ) || ! in_array( $image['mime'], array( 'image/jpeg', 'image/png', 'image/webp' ), true )
			|| $size + strlen( $image['bytes'] ) > Api::MAX_BYTES || ( null !== $hash && ! hash_equals( $hash, $image['hash'] ) ) ) {
			return new WP_Error( 'attachment', __( 'Choose an editable PNG, JPEG or WebP watermark within the combined upload limit.', 'imazeo' ) );
		}
		return array( 'field' => 'image', 'name' => 'watermark.' . Media::TYPES[ $image['mime'] ] ) + $image;
	}

	/** Preserve every returned part in API order, including multiple images on one page. */
	public static function items( string $task, array $result ): array|WP_Error {
		if ( isset( $result['bytes'] ) ) {
			return array( 1 => $result );
		}
		$data = $result['data'] ?? array();
		if ( isset( $data['pdf'] ) ) {
			$rows = array( $data );
		} else {
			$rows = match ( $task ) {
				'pdf_render' => $data['pages'] ?? null,
				'pdf_images' => $data['images'] ?? null,
				'pdf_split' => $data['parts'] ?? null,
				default => null,
			};
		}
		if ( ! is_array( $rows ) || ! array_is_list( $rows ) || ! $rows ) {
			return new WP_Error( 'result', __( 'No matching files were returned. Check the page selection and source document.', 'imazeo' ) );
		}
		$items = array();
		foreach ( $rows as $index => $row ) {
			$key = match ( $task ) {
				'pdf_render' => 'data',
				'pdf_images' => 'png',
				default => 'pdf',
			};
			$encoded = $row[ $key ] ?? null;
			$bytes = is_string( $encoded ) ? base64_decode( $encoded, true ) : false; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- API media.
			$mime = match ( $key ) {
				'data' => $row['contentType'] ?? '',
				'png' => 'image/png',
				default => 'application/pdf',
			};
			$number = 'data' === $key ? (int) ( $row['pageNumber'] ?? 0 ) : $index + 1;
			if ( ! $bytes || $number < 1 || isset( $items[ $number ] ) || ! is_string( $mime ) || ! isset( Media::TYPES[ $mime ] )
				|| ( 'application/pdf' === $mime && ! str_starts_with( $bytes, '%PDF-' ) ) ) {
				return new WP_Error( 'result', __( 'The service returned an invalid document result.', 'imazeo' ) );
			}
			$items[ $number ] = array( 'bytes' => $bytes, 'mime' => $mime );
		}
		return $items;
	}
}
