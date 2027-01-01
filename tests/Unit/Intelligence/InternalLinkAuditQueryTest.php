<?php
/**
 * Exercise the generated audit SQL against an actual, isolated graph.
 *
 * @package Aculect\AICompanion\Tests\Unit\Intelligence
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Tests\Unit\Intelligence;

use Aculect\AICompanion\Intelligence\ContentIndexRepository;
use Aculect\AICompanion\Intelligence\Database\Installer;
use PHPUnit\Framework\TestCase;

/** Verify the same predicates govern paged results and overlapping categories. */
final class InternalLinkAuditQueryTest extends TestCase {

	public function test_aggregate_counts_and_paged_results_agree(): void {
		global $wpdb;

		$original = $wpdb ?? null;
		// phpcs:ignore WordPress.DB.RestrictedClasses.mysql__PDO -- In-memory test database only.
		$db = new \PDO( 'sqlite::memory:' );
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Keep this fixture in memory only.
		$wpdb = new class( $db ) {
			public string $prefix = 'graph_test_';
			public int $queries   = 0;

			public function __construct( private object $db ) {}

			public function prepare( string $sql, mixed ...$args ): string {
				return preg_replace_callback(
					'/%[ids]/',
					function ( array $match ) use ( &$args ): string {
						$value = array_shift( $args );
						return match ( $match[0] ) {
							'%i' => '"' . $value . '"',
							'%d' => (string) (int) $value,
							'%s' => $this->db->quote( $value ),
						};
					},
					$sql
				);
			}

			public function get_results( string $sql, string $mode ): array {
				++$this->queries;
				// phpcs:ignore WordPress.DB.RestrictedClasses.mysql__PDO -- Match wpdb ARRAY_A on the in-memory database.
				return $this->db->query( $sql )->fetchAll( \PDO::FETCH_ASSOC );
			}

			public function get_row( string $sql, string $mode ): array {
				return $this->get_results( $sql, $mode )[0];
			}
		};

		try {
			$index = Installer::content_index_table();
			$links = Installer::link_graph_table();
			$db->exec( "CREATE TABLE $index (object_id INTEGER PRIMARY KEY, word_count, stale, post_type, post_status, title, slug, permalink, excerpt, summary, content_hash, indexed_at, modified_gmt, metadata)" );
			$db->exec( "CREATE TABLE $links (id INTEGER PRIMARY KEY, source_id, target_id)" );
			$db->exec( "INSERT INTO $index (object_id, word_count, stale, post_type, post_status) VALUES (1,300,1,'post','publish'), (2,500,0,'post','publish'), (3,500,0,'page','publish'), (4,700,0,'post','draft')" );
			$db->exec( "INSERT INTO $links (source_id, target_id) VALUES (1,2), (1,2), (1,3), (2,3), (2,NULL), (2,0)" );

			$this->assert_graph_results( new ContentIndexRepository() );
		} finally {
			$wpdb = $original; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restore the test environment.
		}
	}

	/**
	 * Check state totals, distinct referring sources, repeated edges and filters.
	 *
	 * @param ContentIndexRepository $repo In-memory repository.
	 */
	private function assert_graph_results( ContentIndexRepository $repo ): void {
		global $wpdb;

		$args   = array( 'max_outbound_links' => 2 );
		$counts = $repo->internal_link_audit_counts( $args );
		self::assertSame( 1, $wpdb->queries );
		self::assertSame(
			array(
				'all'          => 4,
				'orphan'       => 2,
				'underlinked'  => 1,
				'thin'         => 1,
				'stale'        => 1,
				'link_heavy'   => 1,
				'needs_review' => 3,
			),
			$counts
		);
		$paged  = $args + array( 'per_page' => 1 );
		$first  = $repo->internal_link_audit( $paged, false );
		$second = $repo->internal_link_audit( $paged + array( 'page' => 2 ), false );
		self::assertSame( 3, $wpdb->queries );
		self::assertSame( 1, $first['items'][0]['id'] );
		self::assertSame( 3, $first['items'][0]['outbound_internal_links'] );
		self::assertSame( array( 'orphan', 'thin', 'stale_index', 'link_heavy' ), $first['items'][0]['flags'] );
		self::assertSame( 4, $second['items'][0]['id'] );
		$filtered = $args + array(
			'post_type' => 'post',
			'status'    => 'publish',
		);
		// Both referring posts are outside the filter. Their links must still count.
		$pages = $repo->internal_link_audit(
			$args + array(
				'post_type' => 'page',
				'state'     => 'all',
			)
		);
		self::assertSame( 2, $pages['items'][0]['inbound_internal_links'] );
		$subset = $repo->internal_link_audit_counts( $filtered );
		self::assertSame( 2, $subset['all'] );
		foreach ( $subset as $state => $total ) {
			$page = $repo->internal_link_audit( $filtered + array( 'state' => $state ) );
			self::assertSame( $total, $page['total'] );
			self::assertCount( $total, $page['items'] );
		}
		$item = $repo->internal_link_audit( $args + array( 'state' => 'underlinked' ) )['items'][0];
		self::assertSame( 2, $item['id'] );
		self::assertSame( 1, $item['inbound_internal_links'] );
		self::assertSame( 1, $item['outbound_internal_links'] );
		self::assertSame( 0, array_sum( $repo->internal_link_audit_counts( array( 'post_type' => 'absent' ) ) ) );
	}
}
