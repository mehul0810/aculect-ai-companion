<?php
/**
 * Read model for content-level internal link audits.
 *
 * @package Aculect\AICompanion\Intelligence
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Intelligence;

use Aculect\AICompanion\Intelligence\Database\Installer;

/**
 * Count distinct referring documents separately from outgoing link occurrences.
 */
final class InternalLinkAuditQuery {

	/**
	 * Scope both detail and aggregate reads to the same content filters.
	 *
	 * @param string $post_type Normalized post type filter.
	 * @param string $status    Normalized post status filter.
	 */
	public function __construct( private string $post_type, private string $status ) {}

	/**
	 * Normalize thresholds once for rows, state counts and action suggestions.
	 *
	 * @param array<string, mixed> $args Audit filters.
	 * @return array{min_inbound_links:int,thin_word_count:int,max_outbound_links:int}
	 */
	public static function thresholds( array $args ): array {
		return array(
			'min_inbound_links'  => max( 1, min( 100, absint( $args['min_inbound_links'] ?? 2 ) ) ),
			'thin_word_count'    => max( 1, min( 5000, absint( $args['thin_word_count'] ?? 300 ) ) ),
			'max_outbound_links' => max( 1, min( 500, absint( $args['max_outbound_links'] ?? 25 ) ) ),
		);
	}

	/**
	 * Read only the requested window. The source contains one row per indexed post.
	 *
	 * @param string             $state      Audit state.
	 * @param array<string, int> $thresholds Normalized thresholds.
	 * @param int                $limit      Bounded page size.
	 * @param int                $offset     Page offset.
	 * @return list<array<string, mixed>>
	 */
	public function rows( string $state, array $thresholds, int $limit, int $offset ): array {
		global $wpdb;

		list( $source, $values )  = $this->source( true );
		list( $condition, $args ) = $this->conditions( $thresholds )[ $state ] ?? array( '1=1', array() );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Fixed fragments and bound parameters for the plugin-owned index.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT idx.* FROM ({$source}) idx WHERE {$condition} ORDER BY idx.stale DESC, inbound_internal_links ASC, idx.word_count ASC, outbound_internal_links DESC, idx.modified_gmt DESC, idx.object_id DESC LIMIT %d OFFSET %d",
				...array_merge( $values, $args, array( $limit, $offset ) )
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber

		return is_array( $rows ) ? array_values( array_filter( $rows, 'is_array' ) ) : array();
	}

	/**
	 * Count overlapping states in one pass, with no detail, offset or summary reads.
	 *
	 * @param array<string, int> $thresholds Normalized thresholds.
	 * @return array<string, int>
	 */
	public function counts( array $thresholds ): array {
		global $wpdb;

		list( $source, $values ) = $this->source( false );
		$select                  = array( 'COUNT(*) AS total' );
		$args                    = array();
		$conditions              = $this->conditions( $thresholds );
		foreach ( $conditions as $state => list( $condition, $parameters ) ) {
			$select[] = "SUM(CASE WHEN {$condition} THEN 1 ELSE 0 END) AS {$state}_count";
			$args     = array_merge( $args, $parameters );
		}

		$columns = implode( ', ', $select );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Column aliases and expressions come only from the fixed state map.
		$row = $wpdb->get_row(
			// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- The fixed state expressions and source supply all placeholders.
			$wpdb->prepare( "SELECT {$columns} FROM ({$source}) idx", ...array_merge( $args, $values ) ),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber

		$counts = array( 'all' => (int) ( $row['total'] ?? 0 ) );
		foreach ( array_keys( $conditions ) as $state ) {
			$counts[ $state ] = (int) ( $row[ $state . '_count' ] ?? 0 );
		}

		return $counts;
	}

	/**
	 * Aggregate each direction before joining to avoid multiplying inbound and outbound rows.
	 *
	 * @param bool $details Whether to include fields used by public_content_row().
	 * @return array{string,list<string>}
	 */
	private function source( bool $details ): array {
		$index  = Installer::content_index_table();
		$links  = Installer::link_graph_table();
		$fields = 'idx.object_id, idx.word_count, idx.stale';
		if ( $details ) {
			$fields .= ', idx.post_type, idx.post_status, idx.title, idx.slug, idx.permalink, idx.excerpt, idx.summary, idx.content_hash, idx.indexed_at, idx.modified_gmt, idx.metadata';
		}

		$where  = array();
		$values = array();
		if ( '' !== $this->post_type ) {
			$where[]  = 'idx.post_type = %s';
			$values[] = $this->post_type;
		}
		if ( '' !== $this->status ) {
			$where[]  = 'idx.post_status = %s';
			$values[] = $this->status;
		}

		// Filter the audited endpoint inside each aggregate, never the opposite end.
		// For example, an inbound link from a post still counts in a pages-only audit.
		$filter  = implode( ' AND ', $where );
		$targets = $where ? " INNER JOIN %i idx ON idx.object_id = target_id AND {$filter}" : '';
		$sources = $where ? " INNER JOIN %i idx ON idx.object_id = source_id AND {$filter}" : '';
		$tables  = $where ? array_merge( array( $links, $index ), $values ) : array( $links );
		$sql     = "SELECT {$fields},
			COALESCE(inbound.link_count, 0) AS inbound_internal_links,
			COALESCE(outbound.link_count, 0) AS outbound_internal_links
			FROM %i idx
			LEFT JOIN (SELECT target_id, COUNT(DISTINCT source_id) AS link_count FROM %i{$targets} GROUP BY target_id) inbound ON inbound.target_id = idx.object_id
			LEFT JOIN (SELECT source_id, COUNT(*) AS link_count FROM %i{$sources} WHERE target_id > 0 GROUP BY source_id) outbound ON outbound.source_id = idx.object_id";
		$sql    .= $where ? ' WHERE ' . $filter : '';

		return array( $sql, array_merge( array( $index ), $tables, $tables, $values ) );
	}

	/**
	 * Use the same predicates for the paged list and every count.
	 *
	 * @param array<string, int> $thresholds Normalized thresholds.
	 * @return array<string, array{string,list<int>}>
	 */
	private function conditions( array $thresholds ): array {
		$conditions = array(
			'orphan'      => array( 'inbound_internal_links = 0', array() ),
			'underlinked' => array( 'inbound_internal_links > 0 AND inbound_internal_links < %d', array( $thresholds['min_inbound_links'] ) ),
			'thin'        => array( 'idx.word_count <= %d', array( $thresholds['thin_word_count'] ) ),
			'stale'       => array( 'idx.stale = 1', array() ),
			'link_heavy'  => array( 'outbound_internal_links > %d', array( $thresholds['max_outbound_links'] ) ),
		);

		$conditions['needs_review'] = array(
			'(' . implode( ') OR (', array_column( $conditions, 0 ) ) . ')',
			array_merge( ...array_column( $conditions, 1 ) ),
		);

		return $conditions;
	}
}
