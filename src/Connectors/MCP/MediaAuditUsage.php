<?php

declare(strict_types=1);

namespace Aculect\AICompanion\Connectors\MCP;

/**
 * Extracts attachment evidence from one readable content post.
 */
final class MediaAuditUsage {
	/**
	 * Extract all attachment evidence from one post in one content pass.
	 *
	 * @param \WP_Post                     $post          Content post.
	 * @param array<int,array{url:string}> $attachments Attachments indexed by ID.
	 * @param array<string,list<int>>      $urls_to_ids   Attachment URLs indexed by URL.
	 * @return array<int,list<string>>
	 */
	public static function matches( \WP_Post $post, array $attachments, array $urls_to_ids ): array {
		$matches = array();
		$content = (string) $post->post_content;
		if ( preg_match_all( '/(?<![0-9])wp-image-(\d+)(?![0-9])/', $content, $class_ids ) ) {
			foreach ( array_unique( array_map( 'absint', $class_ids[1] ) ) as $attachment_id ) {
				if ( isset( $attachments[ $attachment_id ] ) ) {
					$matches[ $attachment_id ][] = 'wp_image_class';
				}
			}
		}

		if ( preg_match_all( '/"id"\s*:\s*(\d+)\b/', $content, $block_ids ) ) {
			foreach ( array_unique( array_map( 'absint', $block_ids[1] ) ) as $attachment_id ) {
				if ( isset( $attachments[ $attachment_id ] ) ) {
					$matches[ $attachment_id ][] = 'block_attribute_id';
				}
			}
		}

		if ( preg_match_all( '#https?://[^\s"\'<>]+#i', $content, $urls ) ) {
			foreach ( array_unique( $urls[0] ) as $url ) {
				$url = rtrim( $url, '.,);]' );
				// Prefer the full URL. Only literal delimiters start a suffix, keeping encoded paths intact.
				if ( ! isset( $urls_to_ids[ $url ] ) ) {
					$url = substr( $url, 0, strcspn( $url, '?#' ) );
				}
				foreach ( $urls_to_ids[ $url ] ?? array() as $attachment_id ) {
					$matches[ $attachment_id ][] = 'source_url';
				}
			}
		}

		$featured_id = (int) get_post_thumbnail_id( $post );
		if ( isset( $attachments[ $featured_id ] ) ) {
			$matches[ $featured_id ][] = 'featured_media';
		}

		foreach ( $matches as $attachment_id => $evidence ) {
			$matches[ $attachment_id ] = array_values( array_unique( $evidence ) );
		}

		return $matches;
	}
}
