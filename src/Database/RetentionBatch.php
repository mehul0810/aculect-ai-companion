<?php

declare(strict_types=1);

namespace Aculect\AICompanion\Database;

/** Deletes one bounded batch of rows that remain older than the cutoff. */
final class RetentionBatch {

	public const LIMIT = 500;

	/**
	 * Delete at most one batch of expired rows.
	 *
	 * @param string $table Plugin-owned table name.
	 * @param int    $retention_days Retention window.
	 * @return array{deleted: int, complete: bool}|false
	 */
	public static function prune( string $table, int $retention_days ): array|false {
		global $wpdb;

		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( max( 1, $retention_days ) * 86400 ) );
		$ids    = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE created_at < %s ORDER BY created_at ASC, id ASC LIMIT %d', $table, $cutoff, self::LIMIT ) );
		if ( '' !== $wpdb->last_error ) {
			return false;
		}
		if ( array() === $ids ) {
			return array(
				'deleted'  => 0,
				'complete' => true,
			);
		}

		$placeholders = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Placeholders are generated from the bounded query result.
		$query  = $wpdb->prepare( "DELETE FROM %i WHERE created_at < %s AND id IN ($placeholders)", array_merge( array( $table, $cutoff ), $ids ) );
		$result = $wpdb->query( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
		if ( false === $result ) {
			return false;
		}

		return array(
			'deleted'  => (int) $result,
			'complete' => count( $ids ) < self::LIMIT,
		);
	}
}
