<?php
/**
 * Retention cleanup regression tests.
 *
 * @package Aculect\AICompanion\Tests\Unit\Activity
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Tests\Unit\Activity;

use Aculect\AICompanion\Activity\ActivityLogger;
use Aculect\AICompanion\Activity\ActivityRepository;
use Aculect\AICompanion\Diagnostics\LogRepository;
use Aculect\AICompanion\Diagnostics\Logger;
use Aculect\AICompanion\Diagnostics\LogSettings;
use Aculect\AICompanion\Diagnostics\LogSinkInterface;
use PHPUnit\Framework\TestCase;

final class RetentionCleanupTest extends TestCase {

	private mixed $old_wpdb;
	private RetentionFakeDb $db;

	protected function setUp(): void {
		global $wpdb;
		$this->old_wpdb = $wpdb ?? null;
		$this->db       = new RetentionFakeDb();
		$wpdb           = $this->db; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Isolated unit-test database double.
		$GLOBALS['aculect_ai_companion_test_options'] = array();
	}

	protected function tearDown(): void {
		$GLOBALS['wpdb'] = $this->old_wpdb; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restore the prior global.
	}

	/**
	 * Check failed and unfinished batches are retried with a delay.
	 *
	 * @param string $consumer Repository consumer.
	 * @dataProvider consumers
	 */
	public function test_failure_and_backlog_retry_without_advancing_success( string $consumer ): void {
		$last    = 'activity' === $consumer ? 'aculect_ai_companion_activity_last_pruned_at' : 'aculect_ai_companion_log_last_pruned_at';
		$attempt = 'activity' === $consumer ? 'aculect_ai_companion_activity_prune_attempt_at' : 'aculect_ai_companion_log_prune_attempt_at';

		$this->db->fail_select = true;
		$this->record( $consumer );
		self::assertArrayNotHasKey( $last, $GLOBALS['aculect_ai_companion_test_options'] );
		$this->record( $consumer );
		self::assertSame( 1, $this->db->select_count );
		$GLOBALS['aculect_ai_companion_test_options'][ $attempt ] = time() - 61;

		$this->db->fail_select = false;
		$this->db->ids         = range( 1, 500 );
		$this->db->fail_delete = true;
		$this->record( $consumer );
		self::assertArrayNotHasKey( $last, $GLOBALS['aculect_ai_companion_test_options'] );
		$GLOBALS['aculect_ai_companion_test_options'][ $attempt ] = time() - 61;

		$this->db->fail_delete = false;
		$this->record( $consumer );
		self::assertArrayNotHasKey( $last, $GLOBALS['aculect_ai_companion_test_options'] );
		$GLOBALS['aculect_ai_companion_test_options'][ $attempt ] = time() - 61;
		$this->db->ids = array();
		$this->record( $consumer );
		self::assertArrayHasKey( $last, $GLOBALS['aculect_ai_companion_test_options'] );
	}

	/**
	 * Check the delete uses both selected IDs and the original cutoff.
	 *
	 * @param string $consumer Repository consumer.
	 * @dataProvider consumers
	 */
	public function test_delete_rechecks_cutoff_and_ids_and_preserves_count( string $consumer ): void {
		$this->db->ids           = array( 4, 8 );
		$this->db->delete_result = 1; // One selected row changed eligibility before deletion.

		$repository = 'activity' === $consumer ? new ActivityRepository() : new LogRepository();
		self::assertSame( 1, $repository->prune( 90 ) );
		self::assertStringContainsString( 'created_at < %s AND id IN (%d, %d)', $this->db->delete_sql );
		self::assertSame( array( 4, 8 ), array_slice( $this->db->delete_args, -2 ) );
		self::assertStringContainsString( 'LIMIT %d', $this->db->select_sql );
		self::assertSame( 500, end( $this->db->select_args ) );
		self::assertSame( $this->db->select_args[1], $this->db->delete_args[1] );
	}

	public function test_custom_sink_retains_original_contract(): void {
		$GLOBALS['aculect_ai_companion_test_options']['aculect_ai_companion_log_prune_attempt_at'] = time();
		LogSettings::delete_options();
		self::assertArrayNotHasKey( 'aculect_ai_companion_log_prune_attempt_at', $GLOBALS['aculect_ai_companion_test_options'] );
		LogSettings::set_enabled( true );
		$sink = new RetentionCustomSink();
		( new Logger( $sink ) )->info( 'test' );
		self::assertSame( 1, $sink->prunes );
		self::assertArrayHasKey( 'aculect_ai_companion_log_last_pruned_at', $GLOBALS['aculect_ai_companion_test_options'] );
	}

	/**
	 * Do not perform expensive cleanup when retry throttling cannot be recorded.
	 *
	 * @param string $consumer Repository consumer.
	 * @dataProvider consumers
	 */
	public function test_attempt_write_failure_does_not_start_batch( string $consumer ): void {
		$attempt = 'activity' === $consumer ? 'aculect_ai_companion_activity_prune_attempt_at' : 'aculect_ai_companion_log_prune_attempt_at';
		$GLOBALS['aculect_ai_companion_test_failed_option_updates'] = array( $attempt );
		try {
			$this->record( $consumer );
			self::assertSame( 0, $this->db->select_count );
		} finally {
			$GLOBALS['aculect_ai_companion_test_failed_option_updates'] = array();
		}
	}

	public static function consumers(): array {
		return array( array( 'activity' ), array( 'diagnostics' ) );
	}

	private function record( string $consumer ): void {
		if ( 'activity' === $consumer ) {
			( new ActivityLogger() )->record_user_access_event( 'test', 1, 1, 'test' );
			return;
		}
		LogSettings::set_enabled( true );
		( new Logger() )->info( 'test' );
	}
}

// phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound -- Test-only database double.
final class RetentionFakeDb {
	public string $prefix     = 'wp_';
	public string $last_error = '';
	public bool $fail_select  = false;
	public bool $fail_delete  = false;
	public int $delete_result = 1;
	public int $select_count  = 0;
	public array $ids         = array();
	public string $select_sql = '';
	public string $delete_sql = '';
	public array $select_args = array();
	public array $delete_args = array();

	public function insert( ...$args ): int {
		unset( $args );
		return 1;
	}
	public function prepare( string $sql, ...$args ): string {
		$args = 1 === count( $args ) && is_array( $args[0] ) ? $args[0] : $args;
		if ( str_starts_with( $sql, 'SELECT' ) ) {
			$this->select_sql  = $sql;
			$this->select_args = $args;
		} else {
			$this->delete_sql  = $sql;
			$this->delete_args = $args;
		}
		return $sql;
	}
	public function get_col( string $sql ): array {
		unset( $sql );
		++$this->select_count;
		$this->last_error = $this->fail_select ? 'synthetic failure' : '';
		return $this->fail_select ? array() : $this->ids;
	}
	public function query( string $sql ): int|false {
		unset( $sql );
		return $this->fail_delete ? false : $this->delete_result;
	}
}

// phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound -- Test-only custom sink.
final class RetentionCustomSink implements LogSinkInterface {
	public int $prunes = 0;

	public function insert( array $entry ): bool {
		return true;
	}

	public function prune( int $retention_days ): int {
		++$this->prunes;
		return 0;
	}
}
