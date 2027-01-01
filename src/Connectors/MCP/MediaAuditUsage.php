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
		foreach ( self::image_ids( $content ) as $id ) {
			if ( isset( $attachments[ $id ] ) ) {
				$matches[ $id ][] = 'wp_image_class';
			}
		}

		// An arbitrary JSON "id" may identify a post, menu or other unrelated entity.
		$blocks = str_contains( $content, '<!-- wp:' ) ? parse_blocks( $content ) : array();
		while ( $blocks ) {
			$block = array_pop( $blocks );
			foreach ( $block['innerBlocks'] ?? array() as $child ) {
				$blocks[] = $child;
			}
			$key = match ( $block['blockName'] ?? '' ) {
				'core/image', 'core/audio', 'core/video', 'core/file', 'core/cover' => 'id',
				'core/media-text' => 'mediaId',
				'core/gallery' => 'ids',
				default => null,
			};
			if ( null !== $key ) {
				foreach ( (array) ( $block['attrs'][ $key ] ?? array() ) as $id ) {
					if ( ( is_int( $id ) || ( is_string( $id ) && preg_match( '/^[0-9]+$/D', $id ) ) ) && isset( $attachments[ (int) $id ] ) ) {
						$matches[ (int) $id ][] = 'block_attribute_id';
					}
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

	/**
	 * Match class tokens on image tags, including legacy editor markup.
	 *
	 * @param string $content Post body.
	 * @return list<int>
	 */
	private static function image_ids( string $content ): array {
		if ( ! str_contains( $content, 'wp-image-' ) ) {
			return array();
		}
		$classes = array();
		if ( class_exists( '\WP_HTML_Tag_Processor' ) ) {
			$html = new \WP_HTML_Tag_Processor( $content );
			while ( $html->next_tag( array( 'tag_name' => 'IMG' ) ) ) {
				$classes[] = (string) $html->get_attribute( 'class' );
			}
		} elseif ( preg_match_all( '~<img\b[^>]*?\sclass\s*=\s*(["\'])(.*?)\1~is', $content, $tags ) ) {
			$classes = $tags[2];
		}
		preg_match_all( '/(?:^|\s)wp-image-(\d+)(?=\s|$)/', implode( ' ', $classes ), $ids );
		return array_map( 'absint', $ids[1] );
	}
}
