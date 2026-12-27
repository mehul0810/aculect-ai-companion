<?php
/**
 * Citation-friendly search and fetch projections.
 *
 * @package Aculect\AICompanion\Connectors\MCP
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Connectors\MCP;

/**
 * Format authorized content only. The caller checks access to the live parent
 * before handing indexed text to this formatter.
 */
final class CanonicalContentDocument {

	private const CANONICAL_FETCH_TEXT_LIMIT = 120000;

	/**
	 * Convert an indexed item row to the canonical MCP search result shape.
	 *
	 * @param array<string, mixed> $item Indexed or live item row.
	 * @return array<string, string>
	 */
	public function canonical_search_result( array $item ): array {
		$post_id = absint( $item['id'] ?? $item['post_id'] ?? 0 );
		if ( $post_id <= 0 ) {
			return array();
		}

		$title = sanitize_text_field( (string) ( $item['title'] ?? $item['post_title'] ?? '' ) );
		$url   = $this->canonical_item_url( $item, $post_id );
		if ( '' === $url ) {
			return array();
		}

		return array(
			'id'    => 'wp-post:' . $post_id,
			'title' => '' === $title ? 'Untitled' : $title,
			'url'   => $url,
		);
	}

	/**
	 * Build a canonical post document.
	 *
	 * @param \WP_Post             $post    Post object.
	 * @param array<string, mixed> $indexed Optional indexed item metadata.
	 * @return array<string, mixed>
	 */
	public function canonical_post_document( \WP_Post $post, array $indexed ): array {
		$post_id = absint( $post->ID );

		return array(
			'id'       => 'wp-post:' . $post_id,
			'title'    => $this->canonical_post_title( $post, $indexed ),
			'text'     => $this->canonical_text( ContentIntelligenceAccess::rendered_content( $post ) ),
			'url'      => $this->canonical_post_url( $post, $indexed ),
			'metadata' => $this->canonical_metadata(
				array(
					'source'       => 'wordpress',
					'post_id'      => $post_id,
					'post_type'    => (string) $post->post_type,
					'status'       => (string) $post->post_status,
					'slug'         => (string) $post->post_name,
					'indexed_at'   => (string) ( $indexed['indexed_at'] ?? '' ),
					'content_hash' => (string) ( $indexed['content_hash'] ?? '' ),
					'stale'        => (bool) ( $indexed['stale'] ?? false ),
				)
			),
		);
	}

	/**
	 * Build a canonical chunk document.
	 *
	 * @param array<string, mixed> $chunk Indexed chunk row.
	 * @return array<string, mixed>
	 */
	public function canonical_chunk_document( array $chunk ): array {
		$post_id  = absint( $chunk['post_id'] ?? 0 );
		$chunk_id = sanitize_key( (string) ( $chunk['chunk_id'] ?? $chunk['id'] ?? '' ) );
		$heading  = sanitize_text_field( (string) ( $chunk['heading'] ?? '' ) );
		$title    = '' !== $heading ? $heading : sanitize_text_field( (string) ( $chunk['post_title'] ?? '' ) );
		$text     = (string) ( $chunk['block_markup'] ?? '' );
		if ( '' === $text ) {
			$text = (string) ( $chunk['text'] ?? '' );
		}

		return array(
			'id'       => 'wp-chunk:' . $post_id . ':' . $chunk_id,
			'title'    => '' === $title ? 'Untitled section' : $title,
			'text'     => $this->canonical_text( $text ),
			'url'      => $this->append_url_fragment(
				$this->safe_url( (string) ( $chunk['permalink'] ?? '' ) ),
				(string) ( $chunk['anchor'] ?? '' )
			),
			'metadata' => $this->canonical_metadata(
				array(
					'source'        => 'wordpress_index_chunk',
					'post_id'       => $post_id,
					'post_type'     => (string) ( $chunk['post_type'] ?? '' ),
					'status'        => (string) ( $chunk['post_status'] ?? '' ),
					'chunk_id'      => $chunk_id,
					'section_index' => absint( $chunk['section_index'] ?? 0 ),
					'content_hash'  => (string) ( $chunk['content_hash'] ?? '' ),
					'stale'         => (bool) ( $chunk['stale'] ?? false ),
				)
			),
		);
	}

	/**
	 * Return a canonical title for one post.
	 *
	 * @param \WP_Post             $post    Post object.
	 * @param array<string, mixed> $indexed Optional indexed item metadata.
	 */
	private function canonical_post_title( \WP_Post $post, array $indexed ): string {
		$title = sanitize_text_field( (string) ( $indexed['title'] ?? '' ) );
		if ( '' === $title ) {
			$title = sanitize_text_field( (string) $post->post_title );
		}

		return '' === $title ? 'Untitled' : $title;
	}

	/**
	 * Return a canonical URL for one post.
	 *
	 * @param \WP_Post             $post    Post object.
	 * @param array<string, mixed> $indexed Optional indexed item metadata.
	 */
	private function canonical_post_url( \WP_Post $post, array $indexed ): string {
		$url = $this->safe_url( (string) ( $indexed['permalink'] ?? '' ) );
		if ( '' !== $url ) {
			return $url;
		}

		if ( function_exists( 'get_permalink' ) ) {
			$permalink = get_permalink( $post );
			if ( is_string( $permalink ) ) {
				$url = $this->safe_url( $permalink );
			}
		}

		return '' !== $url ? $url : $this->fallback_post_url( absint( $post->ID ) );
	}

	/**
	 * Return a canonical URL for a search item.
	 *
	 * @param array<string, mixed> $item    Indexed or live item row.
	 * @param int                  $post_id Post ID.
	 */
	private function canonical_item_url( array $item, int $post_id ): string {
		$url = $this->safe_url( (string) ( $item['url'] ?? $item['permalink'] ?? '' ) );

		return '' !== $url ? $url : $this->fallback_post_url( $post_id );
	}

	/**
	 * Return a fallback post URL when permalink helpers are unavailable.
	 *
	 * @param int $post_id Post ID.
	 */
	private function fallback_post_url( int $post_id ): string {
		$path = '?p=' . max( 0, $post_id );

		return function_exists( 'home_url' ) ? $this->safe_url( home_url( $path ) ) : $this->safe_url( 'https://example.com/' . $path );
	}

	/**
	 * Strip markup and bound canonical fetch text.
	 *
	 * @param string $text Raw text or block markup.
	 */
	private function canonical_text( string $text ): string {
		$text = wp_strip_all_tags( $text );
		$text = trim( preg_replace( '/\s+/', ' ', $text ) ?? '' );

		return strlen( $text ) > self::CANONICAL_FETCH_TEXT_LIMIT ? substr( $text, 0, self::CANONICAL_FETCH_TEXT_LIMIT ) : $text;
	}

	/**
	 * Return only useful metadata values.
	 *
	 * @param array<string, mixed> $metadata Metadata.
	 * @return array<string, mixed>
	 */
	private function canonical_metadata( array $metadata ): array {
		return array_filter(
			$metadata,
			static fn ( mixed $value ): bool => null !== $value && '' !== $value
		);
	}

	/**
	 * Sanitize a URL string.
	 *
	 * @param string $url Raw URL.
	 */
	private function safe_url( string $url ): string {
		$url = trim( $url );
		if ( '' === $url ) {
			return '';
		}

		return function_exists( 'esc_url_raw' ) ? esc_url_raw( $url ) : $url;
	}

	/**
	 * Append a fragment to a URL when one is available.
	 *
	 * @param string $url      Base URL.
	 * @param string $fragment Raw fragment.
	 */
	private function append_url_fragment( string $url, string $fragment ): string {
		$fragment = sanitize_key( $fragment );
		if ( '' === $url || '' === $fragment ) {
			return $url;
		}

		return strtok( $url, '#' ) . '#' . $fragment;
	}
}
