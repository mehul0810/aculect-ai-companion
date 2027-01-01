<?php

declare(strict_types=1);

namespace Aculect\AICompanion\Connectors\MCP;

/** Collect bounded evidence without retaining every post for frequently used media. */
final class MediaUsageScanner {
	/**
	 * Return compact content usage for each attachment ID.
	 *
	 * @param array $attachments Attachment posts.
	 * @param int   $limit       Maximum content posts to scan.
	 * @phpstan-param list<\WP_Post> $attachments
	 * @param array $statuses Candidate post statuses.
	 * @phpstan-param list<string> $statuses
	 * @return array{status:string,matches:array<int,array{count:int,references:list<array<string,mixed>>}>}
	 */
	public static function scan( array $attachments, int $limit, array $statuses ): array {

		$map = array();
		if ( array() === $attachments || $limit <= 0 || ! function_exists( 'get_posts' ) ) {
			return array(
				'status'  => 0 === $limit ? 'disabled' : 'unavailable',
				'matches' => array(),
			);
		}

		$attachments_by_id = array();
		$urls_to_ids       = array();
		foreach ( $attachments as $attachment ) {
			$attachment_id                       = (int) $attachment->ID;
			$url                                 = (string) wp_get_attachment_url( $attachment_id );
			$attachments_by_id[ $attachment_id ] = array( 'url' => $url );
			if ( '' !== $url ) {
				$urls_to_ids[ $url ][] = $attachment_id;
			}
		}

		$posts = get_posts(
			array(
				'post_type'              => 'any',
				'post_status'            => $statuses,
				'posts_per_page'         => $limit + 1,
				'perm'                   => 'readable',
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);

		// Count candidates before the access check. A filtered row still consumes query budget.
		$status = count( $posts ) > $limit ? 'partial' : 'complete';
		foreach ( array_slice( $posts, 0, $limit ) as $post ) {
			if ( ! $post instanceof \WP_Post || 'attachment' === $post->post_type || ! ContentIntelligenceAccess::can_read_content( $post ) ) {
				continue;
			}

			$details = null;
			foreach ( MediaAuditUsage::matches( $post, $attachments_by_id, $urls_to_ids ) as $id => $evidence ) {
				$map[ $id ] ??= array(
					'count'      => 0,
					'references' => array(),
				);
				if ( ++$map[ $id ]['count'] > 5 ) {
					continue;
				}
				$details                  ??= array(
					'post_id' => (int) $post->ID,
					'title'   => get_the_title( $post ),
					'type'    => $post->post_type,
					'status'  => $post->post_status,
					'link'    => get_permalink( $post ),
				);
				$map[ $id ]['references'][] = $details + array( 'evidence' => $evidence );
			}
		}

		return array(
			'status'  => $status,
			'matches' => $map,
		);
	}
}
