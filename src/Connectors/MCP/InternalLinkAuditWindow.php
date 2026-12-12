<?php
/**
 * Per-call content windows for the internal-link audit.
 *
 * @package Aculect\AICompanion\Connectors\MCP
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Connectors\MCP;

use Aculect\AICompanion\Intelligence\ContentIndexRepository;

/**
 * Shares matching raw rows only. Each consumer still enforces its own access checks.
 */
final class InternalLinkAuditWindow {

	public readonly int $queue_limit;
	public readonly int $scan_limit;

	/**
	 * Unfiltered queue candidates for this one audit.
	 *
	 * @var list<array<string, mixed>>|null
	 */
	private ?array $candidates = null;

	/**
	 * Bind both reads to the same filters and thresholds.
	 *
	 * @param ContentIndexRepository $repository Content projections.
	 * @param array<string, mixed>   $args       Original audit arguments.
	 */
	public function __construct(
		private readonly ContentIndexRepository $repository,
		private readonly array $args
	) {
		$this->queue_limit = max( 1, min( 50, absint( $args['queue_limit'] ?? $args['per_page'] ?? 10 ) ) );
		$this->scan_limit  = min( 50, $this->queue_limit * 3 );
	}

	/**
	 * Split the common first page before applying permissions. Never fill an
	 * unreadable slot with a later row from the larger candidate window.
	 *
	 * @return array<string, mixed>
	 */
	public function page(): array {
		global $wpdb;

		$size = absint( $this->args['per_page'] ?? 10 );
		if ( 'needs_review' !== ( $this->args['state'] ?? 'needs_review' )
			|| 1 !== absint( $this->args['page'] ?? 1 ) || $size < 1 || $size > 50 ) {
			return $this->repository->internal_link_audit( $this->args, false );
		}

		$args   = array( 'per_page' => max( $size, $this->scan_limit ) ) + $this->args;
		$result = $this->repository->internal_link_audit( $args, false );

		// A failed detail query looks like an empty page. Preserve the queue's independent read on failure.
		if ( empty( $wpdb->last_error ) ) {
			$this->candidates = array_slice( $result['items'], 0, $this->scan_limit );
		}
		$result['items']    = array_slice( $result['items'], 0, $size );
		$result['per_page'] = $size;

		return $result;
	}

	/**
	 * Queue suggestions always start at page one, including for target audits.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function candidates(): array {
		if ( null === $this->candidates ) {
			$args = array(
				'state'    => 'needs_review',
				'page'     => 1,
				'per_page' => $this->scan_limit,
			) + $this->args;

			$this->candidates = $this->repository->internal_link_audit( $args, false )['items'];
		}

		return $this->candidates;
	}
}
