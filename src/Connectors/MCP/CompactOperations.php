<?php
/**
 * Compact view of the current user's operations manifest.
 *
 * @package Aculect\AICompanion\Connectors\MCP
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Connectors\MCP;

/**
 * Projects the resolved manifest without making independent permission decisions.
 */
final class CompactOperations {
	/**
	 * Group operational tools while preserving the session's policy and guidance.
	 *
	 * @param array<string, mixed> $manifest Resolved operations from McpToolAvailability.
	 * @return array<string, mixed>
	 */
	public static function project( array $manifest ): array {
		foreach ( $manifest as $group => $entries ) {
			if ( ! is_array( $entries ) || 'policy' === $group ) {
				continue;
			}

			$read    = array();
			$write   = array();
			$blocked = array();
			foreach ( $entries as $entry ) {
				// Preserve an unfamiliar group intact rather than dropping future metadata.
				if ( ! is_array( $entry ) || ! is_string( $entry['tool'] ?? null ) || ! is_bool( $entry['read_only'] ?? null ) ) {
					continue 2;
				}
				$tool = $entry['tool'];
				if ( true !== ( $entry['available'] ?? false ) ) {
					$blocked[ $tool ] = $entry['blocked_by'] ?? 'unavailable';
				} elseif ( $entry['read_only'] ) {
					$read[] = $tool;
				} else {
					$write[] = $tool;
				}
			}

			$manifest[ $group ] = array(
				'read'    => $read,
				'write'   => $write,
				'blocked' => (object) $blocked,
			);
		}

		return $manifest;
	}
}
