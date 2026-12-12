<?php
/**
 * Search text shared by item and section lookups.
 *
 * @package Aculect\AICompanion\Intelligence
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Intelligence;

/**
 * An empty expression selects the repository's escaped LIKE predicates.
 */
final class IndexSearchText {
	/**
	 * Build a bounded boolean-mode full-text query from assistant search text.
	 *
	 * @param string $query Raw query.
	 */
	public static function boolean_query( string $query ): string {
		$text   = strtolower( wp_strip_all_tags( $query ) );
		$tokens = preg_split( '/\s+/', $text );
		$tokens = false === $tokens ? array() : $tokens;
		$terms  = array();

		foreach ( $tokens as $token ) {
			$token = preg_replace( '/[^\pL\pN_-]+/u', '', $token ) ?? '';
			$token = trim( $token, '_-' );
			if ( strlen( $token ) < 3 ) {
				continue;
			}

			$terms[] = '+' . $token . '*';
			if ( count( $terms ) >= 8 ) {
				break;
			}
		}

		// WordPress SQLite does not implement MySQL's MATCH ... AGAINST.
		$sqlite = ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) || is_a( $GLOBALS['wpdb'] ?? null, 'WP_SQLite_DB' );
		if ( array() === $terms || $sqlite || ! apply_filters( 'aculect_ai_companion_content_index_use_fulltext', true ) ) {
			return '';
		}

		return implode( ' ', array_unique( $terms ) );
	}
}
