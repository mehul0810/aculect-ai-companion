<?php
/**
 * Tests for bounded internal-link graph reads.
 *
 * @package Aculect\AICompanion\Tests\Unit\Intelligence
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Tests\Unit\Intelligence;

use Aculect\AICompanion\Intelligence\Database\Installer;
use Aculect\AICompanion\Intelligence\LinkGraphRepository;
use PHPUnit\Framework\TestCase;

// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- Focused repository tests replace wpdb with a local test double.

/** Verify independent graph aggregation and bounded SQL parameters. */
final class LinkGraphRepositoryTest extends TestCase {

	private mixed $original_wpdb = null;

	private object $wpdb;

	protected function setUp(): void {
		parent::setUp();

		$this->original_wpdb = $GLOBALS['wpdb'] ?? null;
		// phpcs:ignore WordPress.DB.RestrictedClasses.mysql__PDO -- In-memory test database only.
		$db              = new \PDO( 'sqlite::memory:' );
		$this->wpdb      = new class( $db ) {
			public string $prefix = 'graph_test_';

			/**
			 * Prepared queries, including the unexpanded arguments.
			 *
			 * @var list<array{sql:string,args:list<mixed>}>
			 */
			public array $prepared = array();

			public function __construct( private object $db ) {
				$index = 'graph_test_aculect_ai_content_index';
				$links = 'graph_test_aculect_ai_link_graph';
				$this->db->exec( "CREATE TABLE $index (object_id INTEGER PRIMARY KEY)" );
				$this->db->exec( "CREATE TABLE $links (id INTEGER PRIMARY KEY, source_id INTEGER, target_id INTEGER, anchor_text TEXT)" );
			}

			/** Seed a large graph in SQLite without building a PHP array of all rows. */
			public function seed_graph(): void {
				$this->db->exec(
					'WITH RECURSIVE ids(id) AS (SELECT 1 UNION ALL SELECT id + 1 FROM ids WHERE id < 100000)
					INSERT INTO graph_test_aculect_ai_content_index (object_id) SELECT id FROM ids'
				);
				$this->db->exec(
					'INSERT INTO graph_test_aculect_ai_link_graph (source_id, target_id)
					SELECT object_id, (object_id % 50) + 1 FROM graph_test_aculect_ai_content_index'
				);
				$this->db->exec( 'CREATE INDEX by_target ON graph_test_aculect_ai_link_graph (target_id)' );
				$this->db->exec( 'CREATE INDEX by_source ON graph_test_aculect_ai_link_graph (source_id)' );
			}

			public function prepare( string $sql, mixed ...$args ): string {
				$this->prepared[] = array(
					'sql'  => $sql,
					'args' => $args,
				);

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
				unset( $mode );
				// phpcs:ignore WordPress.DB.RestrictedClasses.mysql__PDO -- Match wpdb ARRAY_A on the in-memory database.
				return $this->db->query( $sql )->fetchAll( \PDO::FETCH_ASSOC );
			}

			public function insert( string $table, array $data, array $formats ): int {
				unset( $formats );
				$columns   = implode( ', ', array_keys( $data ) );
				$values    = array_values( $data );
				$marks     = implode( ', ', array_fill( 0, count( $values ), '?' ) );
				$statement = $this->db->prepare( "INSERT INTO $table ($columns) VALUES ($marks)" );
				$statement->execute( $values );

				return 1;
			}
		};
		$GLOBALS['wpdb'] = $this->wpdb;
	}

	protected function tearDown(): void {
		if ( null !== $this->original_wpdb ) {
			$GLOBALS['wpdb'] = $this->original_wpdb;
		} else {
			unset( $GLOBALS['wpdb'] );
		}

		parent::tearDown();
	}

	public function test_stats_keep_zero_rows_and_do_not_multiply_directions(): void {
		$index = Installer::content_index_table();
		$links = Installer::link_graph_table();
		$this->wpdb->insert( $index, array( 'object_id' => 1 ), array( '%d' ) );
		$this->wpdb->insert( $index, array( 'object_id' => 2 ), array( '%d' ) );
		$this->wpdb->insert( $index, array( 'object_id' => 3 ), array( '%d' ) );
		$this->wpdb->insert( $index, array( 'object_id' => 4 ), array( '%d' ) );
		$this->wpdb->insert(
			$links,
			array(
				'id'        => 1,
				'source_id' => 1,
				'target_id' => 2,
			),
			array()
		);
		$this->wpdb->insert(
			$links,
			array(
				'id'        => 2,
				'source_id' => 1,
				'target_id' => 2,
			),
			array()
		);
		$this->wpdb->insert(
			$links,
			array(
				'id'        => 3,
				'source_id' => 1,
				'target_id' => 3,
			),
			array()
		);
		$this->wpdb->insert(
			$links,
			array(
				'id'        => 4,
				'source_id' => 2,
				'target_id' => 3,
			),
			array()
		);
		$this->wpdb->insert(
			$links,
			array(
				'id'        => 5,
				'source_id' => 2,
				'target_id' => null,
			),
			array()
		);
		$this->wpdb->insert(
			$links,
			array(
				'id'        => 6,
				'source_id' => 2,
				'target_id' => 0,
			),
			array()
		);

		$result = ( new LinkGraphRepository() )->internal_link_stats( array( 1, 2, 3, 4, 999, 0, 2 ) );

		self::assertSame(
			array(
				1 => array(
					'inbound_internal_links'  => 0,
					'outbound_internal_links' => 3,
				),
				2 => array(
					'inbound_internal_links'  => 1,
					'outbound_internal_links' => 1,
				),
				3 => array(
					'inbound_internal_links'  => 2,
					'outbound_internal_links' => 0,
				),
				4 => array(
					'inbound_internal_links'  => 0,
					'outbound_internal_links' => 0,
				),
			),
			$result
		);
	}

	public function test_stats_cap_ids_and_bound_each_aggregate_to_the_requested_set(): void {
		$ids = range( 1, 75 );

		$result = ( new LinkGraphRepository() )->internal_link_stats( $ids );

		self::assertSame( array(), $result );
		self::assertCount( 1, $this->wpdb->prepared );
		$query = $this->wpdb->prepared[0]['sql'];
		$args  = $this->wpdb->prepared[0]['args'];
		self::assertStringContainsString( 'target_id IN (', $query );
		self::assertStringContainsString( 'source_id IN (', $query );
		self::assertStringContainsString( 'idx.object_id IN (', $query );
		self::assertStringContainsString( 'COALESCE(inbound.link_count, 0)', $query );
		self::assertStringContainsString( 'COALESCE(outbound.link_count, 0)', $query );
		self::assertCount( 153, $args );
		self::assertSame( 1, $args[2] );
		self::assertSame( 50, $args[51] );
		self::assertSame( 1, $args[53] );
		self::assertSame( 50, $args[102] );
		self::assertSame( 1, $args[103] );
		self::assertSame( 50, $args[152] );
		self::assertNotContains( 51, $args );
	}

	public function test_large_graph_stats_use_one_bounded_query(): void {
		$this->wpdb->seed_graph();
		$result = ( new LinkGraphRepository() )->internal_link_stats( range( 1, 75 ) );
		self::assertCount( 1, $this->wpdb->prepared );
		self::assertCount( 50, $result );
		foreach ( $result as $counts ) {
			self::assertSame( 2000, $counts['inbound_internal_links'] );
			self::assertSame( 1, $counts['outbound_internal_links'] );
		}
	}

	public function test_empty_stats_input_skips_database_query(): void {
		self::assertSame( array(), ( new LinkGraphRepository() )->internal_link_stats( array() ) );
		self::assertSame( array(), $this->wpdb->prepared );
	}
}
