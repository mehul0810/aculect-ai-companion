<?php
/**
 * Repository for the indexed internal-link graph.
 *
 * @package Aculect\AICompanion\Intelligence
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Intelligence;

use Aculect\AICompanion\Intelligence\Database\Installer;

/**
 * Reads the bounded link-graph projections used by content workflows.
 */
final class LinkGraphRepository {

	/**
	 * Return outbound indexed target IDs for one source post.
	 *
	 * @param int $source_id Source post ID.
	 * @return list<int>
	 */
	public function linked_target_ids( int $source_id ): array {
		global $wpdb;

		$rows = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT DISTINCT target_id FROM %i WHERE source_id = %d AND target_id IS NOT NULL',
				Installer::link_graph_table(),
				absint( $source_id )
			)
		);

		return array_values( array_filter( array_map( 'absint', is_array( $rows ) ? $rows : array() ) ) );
	}

	/**
	 * Return bounded link-count stats for indexed content IDs.
	 *
	 * Inbound and outbound edges are aggregated before either direction is
	 * joined to the content index. This keeps a source with repeated links from
	 * multiplying the inbound rows, while retaining one zero-count result for
	 * every requested indexed object.
	 *
	 * @param array<int> $object_ids Indexed content IDs.
	 * @return array<int, array{inbound_internal_links: int, outbound_internal_links: int}>
	 */
	public function internal_link_stats( array $object_ids ): array {
		global $wpdb;

		$object_ids = array_values( array_unique( array_filter( array_map( 'absint', array_slice( $object_ids, 0, 50 ) ) ) ) );
		if ( array() === $object_ids ) {
			return array();
		}

		$placeholders = implode( ', ', array_fill( 0, count( $object_ids ), '%d' ) );
		$inbound_sql  = 'SELECT target_id, COUNT(DISTINCT source_id) AS link_count FROM %i WHERE target_id IS NOT NULL AND target_id > 0 AND target_id IN (' . $placeholders . ') GROUP BY target_id';
		$outbound_sql = 'SELECT source_id, COUNT(*) AS link_count FROM %i WHERE target_id IS NOT NULL AND target_id > 0 AND source_id IN (' . $placeholders . ') GROUP BY source_id';
		$rows         = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- The IN list is bounded and built from integer placeholders.
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- The aggregate fragments are fixed and the IN list is generated above.
				'SELECT idx.object_id, COALESCE(inbound.link_count, 0) AS inbound_internal_links, COALESCE(outbound.link_count, 0) AS outbound_internal_links FROM %i idx LEFT JOIN (' . $inbound_sql . ') inbound ON inbound.target_id = idx.object_id LEFT JOIN (' . $outbound_sql . ') outbound ON outbound.source_id = idx.object_id WHERE idx.object_id IN (' . $placeholders . ')',
				...array_merge( array( Installer::content_index_table(), Installer::link_graph_table() ), $object_ids, array( Installer::link_graph_table() ), $object_ids, $object_ids )
			),
			ARRAY_A
		);

		$stats = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$id = absint( $row['object_id'] ?? 0 );
			if ( $id <= 0 ) {
				continue;
			}

			$stats[ $id ] = array(
				'inbound_internal_links'  => (int) ( $row['inbound_internal_links'] ?? 0 ),
				'outbound_internal_links' => (int) ( $row['outbound_internal_links'] ?? 0 ),
			);
		}

		return $stats;
	}

	/**
	 * Return bounded usage stats for existing internal-link anchors.
	 *
	 * @param array<string> $anchors Anchor texts.
	 * @param int           $source_id Optional source ID for source-local duplicate checks.
	 * @return array<string, array{total: int, source_total: int, target_total: int}>
	 */
	public function internal_link_anchor_usage( array $anchors, int $source_id = 0 ): array {
		global $wpdb;

		$anchors = array_values(
			array_unique(
				array_filter(
					array_map(
						fn ( string $anchor ): string => $this->text( $anchor, 255 ),
						array_slice( $anchors, 0, 50 )
					)
				)
			)
		);
		if ( array() === $anchors ) {
			return array();
		}

		$placeholders = implode( ', ', array_fill( 0, count( $anchors ), '%s' ) );
		$rows         = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- The IN list is bounded and built from string placeholders.
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- The IN list is generated above from sanitized anchor text.
				'SELECT anchor_text, COUNT(*) AS total, COUNT(DISTINCT source_id) AS source_total, COUNT(DISTINCT target_id) AS target_total, SUM(CASE WHEN source_id = %d THEN 1 ELSE 0 END) AS source_matches FROM %i WHERE anchor_text IN (' . $placeholders . ') GROUP BY anchor_text',
				...array_merge( array( absint( $source_id ), Installer::link_graph_table() ), $anchors )
			),
			ARRAY_A
		);

		$usage = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$key = $this->normalized_anchor_key( (string) ( $row['anchor_text'] ?? '' ) );
			if ( '' === $key ) {
				continue;
			}

			$usage[ $key ] = array(
				'total'        => (int) ( $row['total'] ?? 0 ),
				'source_total' => (int) ( $row['source_matches'] ?? 0 ),
				'target_total' => (int) ( $row['target_total'] ?? 0 ),
			);
		}

		return $usage;
	}

	/**
	 * Sanitize short text.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $limit Maximum length.
	 */
	private function text( mixed $value, int $limit ): string {
		$text = sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );

		return substr( $text, 0, $limit );
	}

	/**
	 * Normalize an anchor for usage-map keys.
	 *
	 * @param string $anchor Anchor text.
	 */
	private function normalized_anchor_key( string $anchor ): string {
		return trim( strtolower( preg_replace( '/\s+/', ' ', $anchor ) ?? '' ) );
	}
}
