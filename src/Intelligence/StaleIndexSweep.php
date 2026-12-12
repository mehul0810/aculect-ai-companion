<?php
/**
 * Bounded recovery of queued changes and stale content projections.
 *
 * @package Aculect\AICompanion\Intelligence
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Intelligence;

/** Run a single resumable index maintenance slice. */
final class StaleIndexSweep {

	private const SLICE_SIZE  = 5;
	private const TIME_BUDGET = 10.0;
	private const HIGH_WATER  = 100;

	/**
	 * Use the same repository as the per-post indexer.
	 *
	 * @param ContentIndexer         $indexer    Per-post indexer and continuation scheduler.
	 * @param ContentIndexRepository $repository Projection storage.
	 */
	public function __construct(
		private readonly ContentIndexer $indexer,
		private readonly ContentIndexRepository $repository
	) {}

	/**
	 * Keep the watchdog until the next worker is scheduled or completion is known.
	 *
	 * @return array{status:string,processed_items:int,error_count:int,remaining_items:int}
	 */
	public function run(): array {
		global $wpdb;

		$queue = new ContentIndexQueue();
		if ( ! $this->schedule_stale_sweep_recovery() ) {
			$this->indexer->schedule_stale_sweep( 30 );

			return array(
				'status'          => 'partial',
				'processed_items' => 0,
				'error_count'     => 1,
				'remaining_items' => $queue->pending_count(),
			);
		}

		$discovered                 = $this->discover( $queue );
		list( $processed, $errors ) = $this->process( $queue );
		$remaining                  = $queue->pending_count();
		$reliable                   = $discovered && empty( $wpdb->last_error );
		$more                       = 0 < $remaining;

		// A concurrent worker may have drained the lookahead before this count.
		if ( $reliable && ! $more ) {
			$more     = array() !== $this->repository->stale_object_ids( 1 );
			$reliable = empty( $wpdb->last_error );
		}
		if ( $reliable && ( ! $more || $this->indexer->schedule_stale_sweep( 30 ) ) ) {
			$this->clear_stale_sweep_recovery();
		}

		return array(
			'status'          => $reliable && ! $more ? 'complete' : 'partial',
			'processed_items' => $processed,
			'error_count'     => $errors + (int) ! $reliable,
			'remaining_items' => $remaining,
		);
	}

	/**
	 * Admit at most one slice plus a lookahead. Existing generations include
	 * leased, delayed and deleted items; never overwrite them during discovery.
	 *
	 * @param ContentIndexQueue $queue Durable pending generations.
	 */
	private function discover( ContentIndexQueue $queue ): bool {
		global $wpdb;

		$pending = $queue->pending_window( self::HIGH_WATER );
		if ( ! empty( $wpdb->last_error ) ) {
			return false;
		}
		$budget = min( self::SLICE_SIZE + 1, self::HIGH_WATER - count( $pending ) );
		if ( 0 >= $budget ) {
			return true;
		}
		$stale = $this->repository->stale_object_ids( count( $pending ) + $budget );
		if ( ! empty( $wpdb->last_error ) ) {
			return false;
		}

		$success = true;
		foreach ( array_slice( array_diff( $stale, $pending ), 0, $budget ) as $id ) {
			// Another save can win the atomic insert after our snapshot.
			if ( ! $queue->enqueue_if_absent( $id ) && '' === $queue->current_generation( $id )['queue_token'] ) {
				$success = false;
			}
		}
		return $success;
	}

	/**
	 * Process the next ready claims without holding unprocessed leases.
	 *
	 * @param ContentIndexQueue $queue Durable pending generations.
	 * @return array{int,int} Processed and failed item counts.
	 */
	private function process( ContentIndexQueue $queue ): array {
		$claims = $queue->claim( self::SLICE_SIZE );

		$started_at = microtime( true );
		$processed  = 0;
		$errors     = 0;
		foreach ( $claims as $position => $claim ) {
			if ( 0 < $processed && microtime( true ) - $started_at >= self::TIME_BUDGET ) {
				foreach ( array_slice( $claims, $position ) as $unprocessed_claim ) {
					$queue->release_claim( $unprocessed_claim['object_id'], $unprocessed_claim['lock_token'] );
				}
				break;
			}

			$post_id = $claim['object_id'];
			if ( 'delete' === $claim['action'] ) {
				if ( $this->repository->delete_content_item( $post_id ) ) {
					$queue->acknowledge( $post_id, $claim['queue_token'], $claim['lock_token'] );
				} else {
					++$errors;
					$queue->retry( $post_id, $claim['queue_token'], $claim['lock_token'] );
				}
				++$processed;
				continue;
			}

			$result = $this->indexer->index_post( $post_id );
			if ( 'error' === ( $result['status'] ?? '' ) ) {
				++$errors;
				$queue->retry( $post_id, $claim['queue_token'], $claim['lock_token'] );
			} else {
				$this->indexer->finalize_deferred_index( $post_id, $claim['queue_token'], $claim['lock_token'] );
			}
			++$processed;
		}

		return array( $processed, $errors );
	}

	/**
	 * Keep an independent post-lease recovery event while a sweep owns claims.
	 */
	private function schedule_stale_sweep_recovery(): bool {
		if ( ! function_exists( 'wp_schedule_single_event' ) ) {
			return false;
		}
		if (
			function_exists( 'wp_next_scheduled' )
			&& false !== wp_next_scheduled( ContentIndexer::STALE_SWEEP_RECOVERY_HOOK )
		) {
			return true;
		}

		$scheduled = wp_schedule_single_event(
			time() + ContentIndexRepository::DEFAULT_JOB_LEASE_TTL + 5,
			ContentIndexer::STALE_SWEEP_RECOVERY_HOOK,
			array(),
			true
		);

		return false !== $scheduled && ! is_wp_error( $scheduled );
	}

	/**
	 * Remove the recovery event only after continuation or completion is durable.
	 */
	private function clear_stale_sweep_recovery(): void {
		if ( ! function_exists( 'wp_next_scheduled' ) || ! function_exists( 'wp_unschedule_event' ) ) {
			return;
		}

		$scheduled = wp_next_scheduled( ContentIndexer::STALE_SWEEP_RECOVERY_HOOK );
		if ( false !== $scheduled ) {
			wp_unschedule_event( (int) $scheduled, ContentIndexer::STALE_SWEEP_RECOVERY_HOOK );
		}
	}
}
