<?php
/**
 * Indexed retrieval through the registered MCP tools.
 *
 * @package Aculect\AICompanion\Tests\Unit\Connectors\MCP
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Tests\Unit\Connectors\MCP;

use Aculect\AICompanion\Connectors\MCP\AbilitiesRegistry;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited, Generic.Files.OneObjectStructurePerFile.MultipleFound -- Isolated WordPress test doubles.

/**
 * Search windows must not overlap or disclose unreadable results.
 */
final class IndexedRetrievalTest extends TestCase {

	private array $saved = array();
	private AbilitiesRegistry $registry;

	protected function setUp(): void {
		parent::setUp();
		foreach ( array( 'wpdb', 'aculect_ai_companion_test_posts', 'aculect_ai_companion_test_denied_caps', 'aculect_ai_companion_test_denied_post_ids' ) as $key ) {
			$this->saved[ $key ] = $GLOBALS[ $key ] ?? null;
		}
		$GLOBALS['aculect_ai_companion_test_posts']           = array();
		$GLOBALS['aculect_ai_companion_test_denied_caps']     = array( 'manage_options' );
		$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = array( 8, 5 );
		foreach ( range( 1, 8 ) as $id ) {
			$GLOBALS['aculect_ai_companion_test_posts'][ $id ] = new \WP_Post(
				array(
					'ID'           => $id,
					'post_type'    => 'post',
					'post_status'  => 'publish',
					'post_content' => 'Synthetic paragraph.',
				)
			);
		}
		$GLOBALS['wpdb'] = new IndexedRetrievalDatabase();
		$this->registry  = new AbilitiesRegistry();
	}

	protected function tearDown(): void {
		foreach ( $this->saved as $key => $value ) {
			if ( null === $value ) {
				unset( $GLOBALS[ $key ] );
			} else {
				$GLOBALS[ $key ] = $value;
			}
		}
		parent::tearDown();
	}

	#[RunInSeparateProcess]
	#[PreserveGlobalState( false )]
	public function test_sqlite_uses_escaped_like_for_posts_and_sections(): void {
		define( 'DB_ENGINE', 'sqlite' );
		foreach ( array( 'content_search_items', 'content_search_chunks' ) as $tool ) {
			$this->registry->execute( $tool, array( 'query' => 'Synthetic_100%' ) );
			self::assertStringNotContainsString( 'AGAINST', $GLOBALS['wpdb']->sql );
			self::assertStringContainsString( 'LIKE %s', $GLOBALS['wpdb']->sql );
			self::assertContains( '%Synthetic\\_100\\%%', $GLOBALS['wpdb']->params );
		}
	}

	public function test_fulltext_search_stays_bounded_and_respects_the_existing_opt_out(): void {
		$key   = 'aculect_ai_companion_content_index_use_fulltext';
		$saved = $GLOBALS['aculect_ai_companion_test_filter_callbacks'] ?? array();
		$args  = array( 'query' => 'One two three four five six seven eight nine' );
		$this->registry->execute( 'content_search_items', $args );
		self::assertStringContainsString( 'AGAINST', $GLOBALS['wpdb']->sql );
		self::assertContains( '+one* +two* +three* +four* +five* +six* +seven* +eight*', $GLOBALS['wpdb']->params );
		try {
			$GLOBALS['aculect_ai_companion_test_filter_callbacks'][ $key ] = static fn (): bool => false;
			$this->registry->execute( 'content_search_chunks', $args );
			self::assertStringNotContainsString( 'AGAINST', $GLOBALS['wpdb']->sql );
		} finally {
			$GLOBALS['aculect_ai_companion_test_filter_callbacks'] = $saved;
		}
	}

	public function test_numbered_pages_do_not_borrow_each_others_readable_posts_or_sections(): void {
		foreach ( array(
			'content_search_items'  => 'id',
			'content_search_chunks' => 'post_id',
		) as $tool => $field ) {
			$seen = array();
			foreach ( array( 1, 2, 3 ) as $page ) {
				$result = $this->registry->execute(
					$tool,
					array(
						'page'     => $page,
						'per_page' => 3,
					)
				);
				$seen   = array_merge( $seen, array_column( $result['items'], $field ) );
				self::assertSame( count( $result['items'] ), $result['visible_total'] );
				self::assertArrayNotHasKey( 'total_items', $result['index'] );
			}
			self::assertSame( array( 7, 6, 4, 3, 2, 1 ), $seen );
		}
	}

	public function test_continuation_requires_a_readable_row_and_does_not_expose_global_counts(): void {
		$args   = array( 'per_page' => 3 );
		$result = $this->registry->execute( 'content_search_items', $args );
		self::assertTrue( $result['has_more'] );
		self::assertSame( 2, $result['total'] );
		$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = array( 8, 5, 4, 3, 2, 1 );
		$result = $this->registry->execute( 'content_search_items', $args );
		self::assertArrayNotHasKey( 'has_more', $result );
		self::assertSame( 0, $GLOBALS['wpdb']->aggregates );
	}

	public function test_hidden_tail_cannot_expose_a_raw_continuation_after_scan_limit(): void {
		$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = range( 1, 7 );
		$result = $this->registry->execute( 'content_search_items', array( 'per_page' => 1 ) );
		self::assertSame( array( 8 ), array_column( $result['items'], 'id' ) );
		self::assertArrayNotHasKey( 'has_more', $result );
		self::assertLessThanOrEqual( 5, $GLOBALS['wpdb']->pages );
		// The same first window must not reveal which tail is present.
		$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = range( 2, 7 );
		self::assertSame( $result, $this->registry->execute( 'content_search_items', array( 'per_page' => 1 ) ) );
		$GLOBALS['wpdb']->ids = array( 8 );
		self::assertSame( $result, $this->registry->execute( 'content_search_items', array( 'per_page' => 1 ) ) );
	}

	public function test_live_sample_does_not_claim_the_index_is_exhausted(): void {
		$GLOBALS['wpdb']->ids = array();
		$result               = $this->registry->execute(
			'content_search_items',
			array(
				'query'    => 'Synthetic',
				'per_page' => 2,
			)
		);
		self::assertTrue( $result['degraded'] );
		self::assertTrue( $result['total_is_estimated'] );
		self::assertArrayNotHasKey( 'has_more', $result );
		self::assertCount( 2, $result['items'] );
	}

	public function test_empty_later_pages_and_explicit_freshness_never_restart_live_search(): void {
		foreach ( array( array( 'page' => 5 ), array( 'stale' => false ) ) as $args ) {
			$GLOBALS['wpdb']->ids = array();
			$result               = $this->registry->execute( 'content_search_items', $args + array( 'query' => 'Synthetic' ) );
			self::assertSame( array(), $result['items'] );
			self::assertArrayNotHasKey( 'degraded', $result );
		}
	}

	public function test_section_fetch_is_scoped_to_parent_and_does_not_scan_a_page(): void {
		foreach ( array( 'wp-chunk:3:section-051', 'chunk:3:901' ) as $id ) {
			$result = $this->registry->execute( 'fetch', array( 'id' => $id ) );
			self::assertSame( 'wp-chunk:3:section-051', $result['id'] );
			self::assertSame( 'Synthetic chapter.', $result['text'] );
		}
		self::assertSame( 0, $GLOBALS['wpdb']->pages );
		self::assertSame( 'not_found', $this->registry->execute( 'fetch', array( 'id' => 'wp-chunk:2:901' ) )['error'] );
		$before = $GLOBALS['wpdb']->lookups;
		self::assertSame( 'forbidden', $this->registry->execute( 'fetch', array( 'id' => 'wp-chunk:5:901' ) )['error'] );
		self::assertSame( $before, $GLOBALS['wpdb']->lookups );
	}
}

/**
 * Window-aware fixture: each post has the same section key.
 */
final class IndexedRetrievalDatabase {
	public string $prefix  = 'wp_';
	public array $ids      = array( 8, 7, 6, 5, 4, 3, 2, 1 );
	public int $aggregates = 0;
	public int $pages      = 0;
	public int $lookups    = 0;
	public array $params   = array();
	public string $sql     = '';

	public function prepare( string $sql, mixed ...$args ): string {
		$this->sql    = $sql;
		$this->params = $args;
		return $sql;
	}

	public function esc_like( string $value ): string {
		return addcslashes( $value, '_%\\' );
	}

	public function get_results( string $query, string $output ): array {
		unset( $query, $output );
		++$this->pages;
		list( $limit, $offset ) = array_slice( $this->params, -2 );
		return array_map(
			static fn ( int $id ): array => array(
				'object_id' => $id,
				'id'        => 100 + $id,
				'chunk_id'  => 'section-001',
			),
			array_slice( $this->ids, $offset, $limit )
		);
	}

	public function get_var( string $query ): int {
		unset( $query );
		++$this->aggregates;
		return count( $this->ids );
	}

	public function get_row( string $query, string $output ): ?array {
		unset( $output );
		if ( str_contains( $query, 'MAX(indexed_at)' ) ) {
			++$this->aggregates;
			return array( 'total' => count( $this->ids ) );
		}
		++$this->lookups;
		list( $parent, $key ) = array_slice( $this->params, -2 );
		if ( 3 !== $parent || ! in_array( $key, array( 'section-051', 901 ), true ) ) {
			return null;
		}
		return array(
			'object_id'    => 3,
			'id'           => 901,
			'chunk_id'     => 'section-051',
			'block_markup' => '<p>Synthetic chapter.</p>',
		);
	}
}
