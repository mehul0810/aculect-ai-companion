<?php
/**
 * Rank related posts and score internal link anchors using local metadata.
 *
 * @package Aculect\AICompanion\Connectors\MCP
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Connectors\MCP;

/**
 * Callers must authorize source and target posts before scoring or reading SEO terms.
 */
final class InternalLinkRanking {

	/**
	 * Rank items by token overlap.
	 *
	 * @param string                     $query Search query.
	 * @param list<array<string, mixed>> $items Items.
	 * @return list<array<string, mixed>>
	 */
	public function rank_items( string $query, array $items ): array {
		$query_tokens = $this->tokens( $query );

		foreach ( $items as &$item ) {
			$haystack      = implode( ' ', array( $item['title'] ?? '', $item['summary'] ?? '', $item['excerpt'] ?? '' ) );
			$tokens        = $this->tokens( (string) $haystack );
			$overlap       = count( array_intersect( $query_tokens, $tokens ) );
			$item['score'] = ( $overlap * 10 ) + min( 10, (int) floor( (int) ( $item['word_count'] ?? 0 ) / 250 ) );
		}
		unset( $item );

		usort(
			$items,
			static function ( array $a, array $b ): int {
				$score_compare = (int) ( $b['score'] ?? 0 ) <=> (int) ( $a['score'] ?? 0 );
				if ( 0 !== $score_compare ) {
					return $score_compare;
				}

				return strcmp( (string) ( $a['title'] ?? '' ), (string) ( $b['title'] ?? '' ) );
			}
		);

		return $items;
	}

	/**
	 * Tokenize text for deterministic relevance scoring.
	 *
	 * @param string $text Text.
	 * @return list<string>
	 */
	private function tokens( string $text ): array {
		$text  = strtolower( preg_replace( '/[^a-zA-Z0-9 ]+/', ' ', $text ) ?? '' );
		$parts = preg_split( '/\s+/', $text );
		if ( ! is_array( $parts ) ) {
			return array();
		}

		$stopwords = array_flip( array( 'a', 'an', 'and', 'are', 'as', 'at', 'for', 'from', 'in', 'is', 'of', 'on', 'or', 'the', 'to', 'with' ) );
		$tokens    = array_values(
			array_filter(
				array_unique( $parts ),
				static fn ( string $token ): bool => strlen( $token ) > 2 && ! isset( $stopwords[ $token ] )
			)
		);

		return array_slice( $tokens, 0, 40 );
	}

	/**
	 * Pick a concise anchor suggestion.
	 *
	 * @param array<string, mixed> $item  Candidate item.
	 * @param string               $topic Source topic.
	 */
	public function anchor_text( array $item, string $topic ): string {
		$title  = sanitize_text_field( (string) ( $item['title'] ?? '' ) );
		$tokens = $this->tokens( $topic );

		foreach ( $tokens as $token ) {
			if ( false !== stripos( $title, $token ) ) {
				return $title;
			}
		}

		return '' !== $title ? $title : 'related resource';
	}

	/**
	 * Score one internal-link candidate for anchor quality and review safety.
	 *
	 * @param array<string, mixed> $source       Source indexed row.
	 * @param array<string, mixed> $target       Target indexed row.
	 * @param string               $anchor       Suggested anchor text.
	 * @param string               $topic        Source topic/query.
	 * @param array<string, mixed> $target_stats Target link stats.
	 * @param array<string, mixed> $source_stats Source link stats.
	 * @param array<string, mixed> $anchor_usage Existing anchor usage stats.
	 * @param array<string>        $source_seo   Source SEO terms.
	 * @param array<string>        $target_seo   Target SEO terms.
	 * @return array{score: int, confidence: string, reasons: list<string>, warnings: list<string>, signals: array<string, mixed>}
	 */
	public function internal_link_quality( array $source, array $target, string $anchor, string $topic, array $target_stats, array $source_stats, array $anchor_usage, array $source_seo, array $target_seo ): array {
		$source_terms = $this->metadata_terms( $source );
		$target_terms = $this->metadata_terms( $target );
		$shared_terms = array_values( array_intersect( $source_terms, $target_terms ) );
		$shared_seo   = array_values( array_intersect( $source_seo, $target_seo ) );
		$overlap      = count( array_intersect( $this->tokens( $topic ), $this->tokens( implode( ' ', array( $target['title'] ?? '', $target['summary'] ?? '', $target['excerpt'] ?? '' ) ) ) ) );
		$score        = 55 + min( 20, max( 0, (int) ( $target['score'] ?? 0 ) ) );
		$reasons      = array( 'Indexed content overlaps with the source topic and is not already linked from the source item.' );
		$warnings     = array();
		$anchor_total = (int) ( $anchor_usage['total'] ?? 0 );
		$target_in    = (int) ( $target_stats['inbound_internal_links'] ?? 0 );
		$target_out   = (int) ( $target_stats['outbound_internal_links'] ?? 0 );
		$source_out   = (int) ( $source_stats['outbound_internal_links'] ?? 0 );

		if ( $overlap > 0 ) {
			$score    += min( 10, $overlap * 2 );
			$reasons[] = 'Target title or summary shares query terms with the source context.';
		} else {
			$score     -= 10;
			$warnings[] = 'low_context_match';
		}

		if ( array() !== $shared_terms ) {
			$score    += 8;
			$reasons[] = 'Source and target share indexed taxonomy context.';
		}

		if ( array() !== $shared_seo ) {
			$score    += 6;
			$reasons[] = 'Source and target share locally available SEO keyword context.';
		}

		if ( $target_in <= 1 ) {
			$score    += 6;
			$reasons[] = 'Target has low inbound internal-link coverage in the local index.';
		}

		if ( $anchor_total > 0 ) {
			$score     -= min( 25, $anchor_total * 5 );
			$warnings[] = 'duplicate_anchor';
		}

		if ( $anchor_total >= 3 || (int) ( $anchor_usage['target_total'] ?? 0 ) >= 3 ) {
			$score     -= 12;
			$warnings[] = 'repeated_exact_match_anchor';
		}

		if ( $this->is_over_optimized_anchor( $anchor, $target, $target_seo ) ) {
			$score     -= 10;
			$warnings[] = 'over_optimized_anchor';
		}

		if ( ! empty( $target['stale'] ) ) {
			$score     -= 10;
			$warnings[] = 'stale_index';
		}

		if ( (int) ( $target['word_count'] ?? 0 ) > 0 && (int) ( $target['word_count'] ?? 0 ) < 250 ) {
			$score     -= 6;
			$warnings[] = 'thin_target_context';
		}

		if ( $target_out > 25 ) {
			$score     -= 5;
			$warnings[] = 'target_link_heavy';
		}

		if ( $source_out > 25 ) {
			$score     -= 5;
			$warnings[] = 'source_link_heavy';
		}

		$score = max( 0, min( 100, $score ) );

		return array(
			'score'      => $score,
			'confidence' => $score >= 75 && array() === $warnings ? 'high' : ( $score >= 50 ? 'medium' : 'low' ),
			'reasons'    => array_values( array_unique( $reasons ) ),
			'warnings'   => array_values( array_unique( $warnings ) ),
			'signals'    => array(
				'anchor_usage_count'    => $anchor_total,
				'target_inbound_links'  => $target_in,
				'target_outbound_links' => $target_out,
				'source_outbound_links' => $source_out,
				'shared_taxonomy_terms' => array_slice( $shared_terms, 0, 10 ),
				'shared_seo_terms'      => array_slice( $shared_seo, 0, 10 ),
				'topic_overlap_terms'   => $overlap,
				'index_backed'          => true,
			),
		);
	}

	/**
	 * Return normalized taxonomy term slugs/names from indexed metadata.
	 *
	 * @param array<string, mixed> $item Indexed item.
	 * @return list<string>
	 */
	private function metadata_terms( array $item ): array {
		$metadata = (array) ( $item['metadata'] ?? array() );
		$terms    = array();
		foreach ( (array) ( $metadata['terms'] ?? array() ) as $term ) {
			if ( ! is_array( $term ) ) {
				continue;
			}

			$value = (string) ( $term['slug'] ?? $term['name'] ?? '' );
			$value = $this->anchor_key( $value );
			if ( '' !== $value ) {
				$terms[] = $value;
			}
		}

		return array_values( array_unique( $terms ) );
	}

	/**
	 * Return local SEO focus terms when common SEO plugins expose post meta.
	 *
	 * @param int $post_id Post ID.
	 * @return list<string>
	 */
	public function seo_terms_for_post( int $post_id ): array {
		if ( $post_id <= 0 || ! function_exists( 'get_post_meta' ) ) {
			return array();
		}

		$terms = array();
		foreach ( array( '_yoast_wpseo_focuskw', 'rank_math_focus_keyword' ) as $key ) {
			$value = get_post_meta( $post_id, $key, true );
			if ( ! is_scalar( $value ) ) {
				continue;
			}

				$parts = preg_split( '/[,|]+/', (string) $value );
			foreach ( false === $parts ? array() : $parts as $term ) {
				$term = $this->anchor_key( sanitize_text_field( $term ) );
				if ( '' !== $term ) {
					$terms[] = $term;
				}
			}
		}

		return array_values( array_unique( $terms ) );
	}

	/**
	 * Detect exact-match or keyword-stuffed anchors that should be reviewed.
	 *
	 * @param string               $anchor     Anchor text.
	 * @param array<string, mixed> $target     Target item.
	 * @param array<string>        $target_seo Target SEO terms.
	 */
	private function is_over_optimized_anchor( string $anchor, array $target, array $target_seo ): bool {
		$key = $this->anchor_key( $anchor );
		if ( '' === $key ) {
			return true;
		}

		if ( $key === $this->anchor_key( (string) ( $target['title'] ?? '' ) ) ) {
			return true;
		}

		if ( in_array( $key, $target_seo, true ) ) {
			return true;
		}

		$tokens = $this->tokens( $anchor );
		return count( $tokens ) >= 5 && count( $tokens ) === count( array_intersect( $tokens, $this->tokens( (string) ( $target['title'] ?? '' ) ) ) );
	}

	/**
	 * Normalize anchor-like text for comparisons.
	 *
	 * @param string $anchor Anchor text.
	 */
	public function anchor_key( string $anchor ): string {
		return trim( strtolower( preg_replace( '/\s+/', ' ', sanitize_text_field( $anchor ) ) ?? '' ) );
	}
}
