<?php

declare(strict_types=1);

namespace Aculect\AICompanion\Database;

/** Throttle log cleanup separately from its last successful completion. */
final class RetentionSchedule {
	private const INTERVAL = 3600;
	private const RETRY    = 60;

	/**
	 * Try one batch during active logging. The attempt time is a throttle, not a lock:
	 * overlapping workers must still recheck the cutoff when deleting candidate rows.
	 *
	 * @param string          $completed_option Last completed sweep.
	 * @param string          $attempt_option   Last attempted batch.
	 * @param callable():bool $prune            Returns true only when the sweep is complete.
	 */
	public static function run( string $completed_option, string $attempt_option, callable $prune ): void {
		$now = time();
		if ( $now - absint( get_option( $completed_option, 0 ) ) < self::INTERVAL
			|| $now - absint( get_option( $attempt_option, 0 ) ) < self::RETRY ) {
			return;
		}

		if ( update_option( $attempt_option, $now, false ) && $prune() ) {
			update_option( $completed_option, $now, false );
		}
	}
}
