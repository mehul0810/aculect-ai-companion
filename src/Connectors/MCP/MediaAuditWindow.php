<?php

declare(strict_types=1);

namespace Aculect\AICompanion\Connectors\MCP;

/** Bound attachment discovery without disclosing IDs of inaccessible records. */
final class MediaAuditWindow {
	public const MAX_SIZE     = 500;
	private const MAX_BATCHES = 3;

	/**
	 * The internal cursor may cross hidden records. Only a visible ID may
	 * leave the request. Null continuation means the query budget ran out
	 * before a readable lookahead or the end of the result set was found.
	 *
	 * @param int      $before_id  Exclusive upper ID bound, or zero to start.
	 * @param callable $load       Query at most MAX_SIZE + 1 posts by descending ID.
	 * @param callable $is_visible Check live attachment and parent visibility.
	 * @phpstan-param callable(int): list<\WP_Post> $load
	 * @phpstan-param callable(\WP_Post): bool $is_visible
	 * @return array{items:list<\WP_Post>,before_id:int|null,newest_id:int|null,oldest_id:int|null,has_more:bool|null,next_before_id:int|null}
	 */
	public static function scan( int $before_id, callable $load, callable $is_visible ): array {
		$cursor   = $before_id;
		$items    = array();
		$has_more = null;
		for ( $attempt = 0; $attempt < self::MAX_BATCHES; ++$attempt ) {
			$batch = $load( $cursor );
			usort( $batch, static fn ( \WP_Post $a, \WP_Post $b ): int => (int) $b->ID <=> (int) $a->ID );
			$previous = $cursor;
			foreach ( $batch as $post ) {
				$id = (int) $post->ID;
				if ( $id <= 0 || ( $cursor && $id >= $cursor ) ) {
					continue;
				}
				$cursor = $id;
				if ( ! $is_visible( $post ) ) {
					continue;
				}
				if ( self::MAX_SIZE === count( $items ) ) {
					$has_more = true;
					break 2;
				}
				$items[] = $post;
			}
			if ( count( $batch ) <= self::MAX_SIZE ) {
				$has_more = false;
				break;
			}
			if ( $cursor === $previous ) {
				break;
			}
		}

		$oldest_id = $items ? (int) $items[ count( $items ) - 1 ]->ID : null;
		return array(
			'items'          => $items,
			'before_id'      => $before_id > 0 ? $before_id : null,
			'newest_id'      => isset( $items[0] ) ? (int) $items[0]->ID : null,
			'oldest_id'      => $oldest_id,
			'has_more'       => $has_more,
			'next_before_id' => false === $has_more ? null : $oldest_id,
		);
	}
}
