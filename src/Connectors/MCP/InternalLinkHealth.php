<?php
/**
 * Internal link health presentation for MCP audits.
 *
 * @package Aculect\AICompanion\Connectors\MCP
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Connectors\MCP;

/** Format health signals without querying global data or deciding access. */
final class InternalLinkHealth {
	/**
	 * Add a compact internal-link health summary and action queue.
	 *
	 * @param array<string, mixed>    $result Audit result.
	 * @param array<string, mixed>    $queue Readable action candidates.
	 * @param array<string, int>|null $totals Global counts, or null for a restricted reader.
	 * @return array<string, mixed>
	 */
	public function append( array $result, array $queue, ?array $totals ): array {
		$counts = $this->counts( $result, $queue, $totals );
		$score  = $this->score( $counts );

		$result['health_summary'] = array(
			'score'       => $score,
			'status'      => $this->status( $counts, $score ),
			'counts'      => $counts,
			'read_only'   => true,
			'scope'       => $counts['filtered_by_access'] ? 'visible_content' : 'site_index',
			'methodology' => array(
				'version' => 'internal-link-health-v1',
				'basis'   => 'Bounded local content index, link graph, internal-link policy, anchor warnings, and indexed target-state signals.',
				'claim'   => 'Site-structure and discoverability guidance only; this is not an SEO ranking guarantee.',
			),
		);
		$result['action_queue']   = $queue;
		$result['next_actions']   = array_values(
			array_unique(
				array_merge(
					(array) ( $result['next_actions'] ?? array() ),
					array(
						'Work through action_queue in priority order; every action is review-only and requires a separate content edit.',
						'Refresh stale index rows before relying on link counts for large cleanup decisions.',
					)
				)
			)
		);

		return $result;
	}

	/**
	 * Build compact health counts.
	 *
	 * @param array<string, mixed>    $result     Current audit result.
	 * @param array<string, mixed>    $queue      Action queue result.
	 * @param array<string, int>|null $totals Access-checked global counts.
	 * @return array<string, mixed>
	 */
	private function counts( array $result, array $queue, ?array $totals ): array {
		$index             = (array) ( $result['index'] ?? array() );
		$filtered          = ! empty( $result['filtered_by_access'] );
		$global_index      = ! $filtered && null !== $totals;
		$total_items       = $global_index ? (int) ( $index['total_items'] ?? 0 ) : (int) ( $index['visible_items'] ?? $result['visible_total'] ?? 0 );
		$stale_index_items = $global_index ? (int) ( $index['stale_items'] ?? 0 ) : (int) ( $index['stale_visible_items'] ?? 0 );

		$counts = array(
			'total_indexed_items'       => max( 0, $total_items ),
			'orphan_content'            => 0,
			'underlinked_content'       => 0,
			'thin_content'              => 0,
			'stale_index_rows'          => max( 0, $stale_index_items ),
			'link_heavy_content'        => 0,
			'broken_internal_links'     => 0,
			'stale_internal_links'      => 0,
			'anchor_quality_warnings'   => 0,
			'pending_suggestions'       => (int) ( $queue['total'] ?? count( (array) ( $queue['items'] ?? array() ) ) ),
			'filtered_by_access'        => $filtered,
			'total_is_estimated'        => ! empty( $result['total_is_estimated'] ),
			'large_site_bounds_applied' => ! empty( $queue['has_more'] ),
			'candidate_scan_limit'      => (int) ( $queue['bounds']['candidate_scan_limit'] ?? 0 ),
			'action_queue_return_limit' => (int) ( $queue['bounds']['return_limit'] ?? 0 ),
		);

		if ( $global_index ) {
			foreach ( array( 'orphan', 'underlinked', 'thin', 'link_heavy' ) as $state ) {
				$counts[ $state . '_content' ]       = $totals[ $state ];
				$counts['large_site_bounds_applied'] = $counts['large_site_bounds_applied'] || $totals[ $state ] > 1;
			}
		} else {
			foreach ( (array) ( $result['items'] ?? array() ) as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}

				$flags = (array) ( $item['flags'] ?? array() );
				foreach ( array( 'orphan', 'underlinked', 'thin', 'link_heavy' ) as $state ) {
					if ( in_array( $state, $flags, true ) ) {
						++$counts[ $state . '_content' ];
					}
				}
			}
		}

		foreach ( (array) ( $queue['items'] ?? array() ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$action = (string) ( $item['action'] ?? '' );
			if ( 'fix_broken_link' === $action ) {
				++$counts['broken_internal_links'];
			}
			if ( in_array( $action, array( 'refresh_stale_index', 'fix_stale_link_target' ), true ) ) {
				++$counts['stale_internal_links'];
			}
			if ( 'review_anchor_quality' === $action ) {
				++$counts['anchor_quality_warnings'];
			}
		}

		return $counts;
	}

	/**
	 * Score internal-link health from local signals.
	 *
	 * @param array<string, mixed> $counts Health counts.
	 */
	private function score( array $counts ): int {
		$total  = max( 1, (int) ( $counts['total_indexed_items'] ?? 0 ) );
		$score  = 100;
		$score -= min( 30, (int) ceil( ( (int) $counts['orphan_content'] / $total ) * 30 ) );
		$score -= min( 18, (int) ceil( ( (int) $counts['underlinked_content'] / $total ) * 18 ) );
		$score -= min( 14, (int) ceil( ( (int) $counts['stale_index_rows'] / $total ) * 14 ) );
		$score -= min( 10, (int) ceil( ( (int) $counts['link_heavy_content'] / $total ) * 10 ) );
		$score -= min( 8, (int) ceil( ( (int) $counts['thin_content'] / $total ) * 8 ) );
		$score -= min( 20, (int) ( $counts['broken_internal_links'] ?? 0 ) * 6 );
		$score -= min( 12, (int) ( $counts['stale_internal_links'] ?? 0 ) * 4 );
		$score -= min( 8, (int) ( $counts['anchor_quality_warnings'] ?? 0 ) * 2 );

		if ( 0 === (int) ( $counts['total_indexed_items'] ?? 0 ) ) {
			$score = 0;
		}

		return max( 0, min( 100, $score ) );
	}

	/**
	 * Convert a numeric health score into a compact status.
	 *
	 * @param array<string, mixed> $counts Health counts.
	 * @param int                  $score Health score.
	 */
	private function status( array $counts, int $score ): string {
		if ( 0 === (int) ( $counts['total_indexed_items'] ?? 0 ) ) {
			return 'empty_index';
		}

		if ( $score >= 85 ) {
			return 'healthy';
		}
		if ( $score >= 65 ) {
			return 'needs_attention';
		}

		return 'needs_work';
	}
}
