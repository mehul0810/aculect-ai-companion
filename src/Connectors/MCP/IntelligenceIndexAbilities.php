<?php
/**
 * MCP abilities backed by the local Aculect Intelligence index.
 *
 * @package Aculect\AICompanion\Connectors\MCP
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Connectors\MCP;

use Aculect\AICompanion\Brand\BrandProfile;
use Aculect\AICompanion\Intelligence\ContentIndexer;
use Aculect\AICompanion\Intelligence\ContentIndexRepository;
use Aculect\AICompanion\Intelligence\InternalLinkAuditQuery;
use Aculect\AICompanion\Intelligence\InternalLinkPolicy;
use Aculect\AICompanion\Intelligence\InternalLinkSuggestionRepository;
use Aculect\AICompanion\Intelligence\InternalLinkTargetInspector;
use Aculect\AICompanion\Intelligence\LearningSuggestionRepository;
use Aculect\AICompanion\Intelligence\Memory\MemoryService;

/**
 * Exposes indexed search, chunk retrieval, link suggestions, memories, and batch refresh to MCP clients.
 */
final class IntelligenceIndexAbilities extends AbstractAbilityService {

	/**
	 * Search WordPress content using the canonical MCP retrieval contract.
	 *
	 * @param array<string, mixed> $args Search args.
	 * @return array<string, mixed>
	 */
	public function canonical_search( array $args ): array {
		$query = sanitize_text_field( (string) ( $args['query'] ?? '' ) );
		if ( '' === $query ) {
			return array( 'results' => array() );
		}

		$items = $this->first_readable_items( array( 'query' => $query ) );

		return array(
			'results' => array_values(
				array_filter(
					array_map( array( new CanonicalContentDocument(), 'canonical_search_result' ), $items )
				)
			),
		);
	}

	/**
	 * Collect a single bounded batch for canonical search and workflow loops.
	 * These consumers cannot request the next page themselves.
	 *
	 * @param array<string, mixed> $args Search filters.
	 * @return list<array<string, mixed>>
	 */
	public function first_readable_items( array $args ): array {
		$args['per_page'] = max( 1, min( 50, absint( $args['per_page'] ?? 10 ) ) );
		if ( ! $this->index_runtime_available() ) {
			return $this->degraded_live_items( $args );
		}

		$args['include_total']         = false;
		$args['include_index_summary'] = false;
		$repo                          = $this->repo();
		$items                         = array();
		for ( $page = 1; $page <= 5; ++$page ) {
			$args['page'] = $page;
			$result       = $repo->search_items( $args );
			if ( 1 === $page && empty( $result['items'] ) ) {
				return $this->degraded_live_items( $args );
			}

			$items = array_merge( $items, $this->filter_readable_items( $result['items'] ) );
			if ( count( $items ) >= $args['per_page'] || ! $result['has_more'] ) {
				break;
			}
		}

		return array_slice( $items, 0, $args['per_page'] );
	}

	/**
	 * Fetch one WordPress content item using the canonical MCP retrieval contract.
	 *
	 * @param array<string, mixed> $args Fetch args.
	 * @return array<string, mixed>
	 */
	public function canonical_fetch( array $args ): array {
		$id = sanitize_text_field( (string) ( $args['id'] ?? '' ) );
		if ( '' === $id ) {
			return $this->error_response( 'invalid_id', 'Provide an ID returned by search or a readable WordPress post ID.' );
		}

		$chunk = $this->canonical_chunk_identity( $id );
		if ( null !== $chunk ) {
			return $this->canonical_fetch_chunk( (int) $chunk['post_id'], (string) $chunk['chunk_id'] );
		}

		$post_id = $this->canonical_post_id( $id );
		if ( $post_id <= 0 ) {
			return $this->error_response( 'invalid_id', 'Provide an ID returned by search or a readable WordPress post ID.' );
		}

		if ( ! $this->can_read_post( $post_id ) ) {
			return $this->error_response( 'forbidden', 'You do not have permission to read that content item.' );
		}

		$post = function_exists( 'get_post' ) ? get_post( $post_id ) : null;
		if ( ! $post instanceof \WP_Post ) {
			return $this->error_response( 'not_found', 'No readable WordPress content item exists for that ID.' );
		}

		$indexed = $this->index_runtime_available() ? $this->repo()->content_item( $post_id ) : array();

		return ( new CanonicalContentDocument() )->canonical_post_document( $post, $indexed );
	}

	/**
	 * Search indexed content items.
	 *
	 * @param array<string, mixed> $args Search args.
	 * @return array<string, mixed>
	 */
	public function search_items( array $args ): array {
		$result          = $this->readable_search_page( $args, false );
		$result['usage'] = array(
			'preferred_next_step' => 'Use content_search_chunks when a result needs section-level context or block markup.',
			'freshness'           => 'Rows marked stale should be refreshed with content_index_refresh_batch before large edits.',
		);
		if ( true === ( $result['degraded'] ?? false ) ) {
			unset( $result['has_more'] );
			$result['total_is_estimated'] = true;
			$result['usage']['degraded']  = 'This is a limited live WordPress sample, not a complete indexed page. Call content_index_refresh_batch with mode=queued, then retry for indexed results and pagination.';
			$result['next_actions']       = array( 'Call content_index_refresh_batch with mode=queued to build the index, then retry content_search_items.' );
		}

		return $result;
	}

	/**
	 * Run a bounded live WordPress search when the index cannot answer.
	 *
	 * AI clients cannot act on an empty result plus a prose freshness hint;
	 * a degraded live result keeps the tool useful on fresh installs and
	 * after large imports while the index catches up.
	 *
	 * @param array<string, mixed> $args Original search args.
	 * @return list<array<string, mixed>>
	 */
	private function degraded_live_items( array $args ): array {
		if ( ! function_exists( 'get_posts' ) || ! current_user_can( 'edit_posts' ) || array_key_exists( 'stale', $args ) ) {
			return array();
		}

		$per_page  = max( 1, min( 50, absint( $args['per_page'] ?? 10 ) ) );
		$post_type = sanitize_key( (string) ( $args['post_type'] ?? '' ) );
		$status    = sanitize_key( (string) ( $args['status'] ?? '' ) );
		$max_words = absint( $args['max_word_count'] ?? 0 );

		if ( '' !== $post_type && ! ContentIntelligenceAccess::viewable_type( $post_type ) ) {
			return array();
		}

		$posts = get_posts(
			array(
				's'                      => sanitize_text_field( (string) ( $args['query'] ?? '' ) ),
				'post_type'              => '' === $post_type ? 'any' : $post_type,
				'post_status'            => '' === $status ? array( 'publish', 'future', 'draft', 'pending', 'private' ) : $status,
				'posts_per_page'         => $per_page,
				'perm'                   => 'readable',
				'suppress_filters'       => false,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$items = array();
		foreach ( $posts as $post ) {
			if ( ! $post instanceof \WP_Post || ! $this->can_read_post( (int) $post->ID ) ) {
				continue;
			}
			if ( '' !== $post_type && $post_type !== (string) $post->post_type ) {
				continue;
			}
			if ( '' !== $status && $status !== (string) $post->post_status ) {
				continue;
			}

			$text  = wp_strip_all_tags( ContentIntelligenceAccess::rendered_content( $post ) );
			$words = str_word_count( $text );
			if ( $max_words > 0 && $words > $max_words ) {
				continue;
			}

			$items[] = array(
				'id'           => (int) $post->ID,
				'type'         => (string) $post->post_type,
				'status'       => (string) $post->post_status,
				'title'        => (string) get_the_title( $post ),
				'slug'         => (string) $post->post_name,
				'permalink'    => (string) get_permalink( $post ),
				'excerpt'      => wp_trim_words( $text, 45 ),
				'summary'      => wp_trim_words( $text, 45 ),
				'word_count'   => $words,
				'content_hash' => '',
				'indexed_at'   => '',
				'modified_gmt' => (string) $post->post_modified_gmt,
				'stale'        => true,
				'metadata'     => array(),
				'degraded'     => true,
			);
		}

		return $items;
	}

	/**
	 * Search indexed content chunks.
	 *
	 * @param array<string, mixed> $args Search args.
	 * @return array<string, mixed>
	 */
	public function search_chunks( array $args ): array {
		$result          = $this->readable_search_page( $args, true );
		$result['usage'] = array(
			'compact' => 'Compact responses include section text snippets for fast planning.',
			'full'    => 'Use context=full only when exact serialized block markup is needed for a long-form section update.',
		);

		return $result;
	}

	/**
	 * Both ranking paths need a bounded set of readable candidates. The caller
	 * supplies its own access-aware summary, so skip global aggregates here.
	 *
	 * @param string               $query Search text.
	 * @param array<string, mixed> $args  Discovery filters.
	 * @param int                  $limit Requested suggestion count.
	 * @return list<array<string, mixed>>
	 */
	private function related_candidates( string $query, array $args, int $limit ): array {
		$result = $this->repo()->search_items(
			array(
				'query'                 => $query,
				'post_type'             => $args['post_type'] ?? '',
				'status'                => $args['status'] ?? '',
				'per_page'              => min( 50, max( $limit * 3, 10 ) ),
				'include_total'         => false,
				'include_index_summary' => false,
			)
		);

		return $this->filter_readable_items( (array) ( $result['items'] ?? array() ) );
	}

	/**
	 * Find related indexed content for a source post or topic.
	 *
	 * @param array<string, mixed> $args Related-content args.
	 * @return array<string, mixed>
	 */
	public function find_related( array $args ): array {
		$ranking = new InternalLinkRanking();
		$post_id = absint( $args['post_id'] ?? 0 );
		$source  = $post_id > 0 ? $this->repo()->content_item( $post_id ) : array();
		$query   = sanitize_text_field( (string) ( $args['query'] ?? '' ) );

		if ( $post_id > 0 && ! $this->can_read_post( $post_id ) ) {
			return $this->error_response( 'forbidden', 'You do not have permission to read the source content item.' );
		}

		if ( '' === $query && array() !== $source ) {
			$query = trim( (string) ( $source['title'] ?? '' ) . ' ' . (string) ( $source['summary'] ?? '' ) );
		}

		if ( '' === $query ) {
			return $this->error_response( 'invalid_query', 'Provide post_id for an indexed source item or a related-content query.' );
		}

		$limit = max( 1, min( 20, absint( $args['limit'] ?? 10 ) ) );

		$items = array_values(
			array_filter(
				$this->related_candidates( $query, $args, $limit ),
				static fn ( array $item ): bool => (int) ( $item['id'] ?? 0 ) !== $post_id
			)
		);

		$items = $ranking->rank_items( $query, $items );

		return array(
			'items'        => array_slice( $items, 0, $limit ),
			'total'        => min( count( $items ), $limit ),
			'query'        => $query,
			'source_post'  => $source,
			'context'      => 'compact',
			'index'        => $this->index_summary_for_items( $items ),
			'next_actions' => array( 'Use content_find_internal_links to turn related items into anchor suggestions.' ),
		);
	}

	/**
	 * Find internal link candidates for content planning or updates.
	 *
	 * @param array<string, mixed> $args Link args.
	 * @return array<string, mixed>
	 */
	public function find_internal_links( array $args ): array {
		$ranking   = new InternalLinkRanking();
		$source_id = absint( $args['source_id'] ?? 0 );
		$topic     = sanitize_text_field( (string) ( $args['topic'] ?? $args['query'] ?? '' ) );
		$source    = $source_id > 0 ? $this->repo()->content_item( $source_id ) : array();
		$policy    = $this->internal_link_policy()->active();

		if ( $source_id > 0 && ! $this->can_read_post( $source_id ) ) {
			return $this->error_response( 'forbidden', 'You do not have permission to read the source content item.' );
		}

		if ( '' === $topic && array() !== $source ) {
			$topic = trim( (string) ( $source['title'] ?? '' ) . ' ' . (string) ( $source['summary'] ?? '' ) );
		}

		if ( '' === $topic ) {
			return $this->error_response( 'invalid_topic', 'Provide source_id for an indexed post or a topic/query for internal link discovery.' );
		}

		$already_linked = $source_id > 0 ? $this->repo()->linked_target_ids( $source_id ) : array();
		$limit          = max( 1, min( (int) $policy['limits']['max_suggestions_per_source'], absint( $args['limit'] ?? $policy['limits']['max_suggestions_per_source'] ) ) );
		$related_items  = $this->internal_link_policy()->filter_candidates(
			0,
			$source,
			$ranking->rank_items( $topic, $this->related_candidates( $topic, $args, $limit ) )
		);
		$target_ids     = array_values(
			array_filter(
				array_map(
					static fn ( array $item ): int => (int) ( $item['id'] ?? 0 ),
					$related_items
				),
				static fn ( int $id ): bool => $id > 0
			)
		);
		if ( $source_id > 0 ) {
			$target_ids[] = $source_id;
		}

		$link_stats = $this->repo()->internal_link_stats( $target_ids );
		$anchors    = array_map(
			fn ( array $item ): string => $ranking->anchor_text( $item, $topic ),
			$related_items
		);
		$usage      = $this->repo()->internal_link_anchor_usage( $anchors, $source_id );
		$source_seo = $source_id > 0 ? $ranking->seo_terms_for_post( $source_id ) : array();
		$excluded   = array(
			'self_links'             => 0,
			'already_linked_targets' => 0,
		);

		$items = array();
		foreach ( $related_items as $item ) {
			$id = (int) ( $item['id'] ?? 0 );
			if ( $id <= 0 ) {
				continue;
			}

			if ( $id === $source_id ) {
				++$excluded['self_links'];
				continue;
			}

			if ( in_array( $id, $already_linked, true ) ) {
				++$excluded['already_linked_targets'];
				continue;
			}

			$anchor  = $ranking->anchor_text( $item, $topic );
			$quality = $ranking->internal_link_quality(
				$source,
				$item,
				$anchor,
				$topic,
				$link_stats[ $id ] ?? array(),
				$link_stats[ $source_id ] ?? array(),
				$usage[ $ranking->anchor_key( $anchor ) ] ?? array(),
				$source_seo,
				$ranking->seo_terms_for_post( $id )
			);

			$items[] = array(
				'post_id'         => $id,
				'title'           => (string) ( $item['title'] ?? '' ),
				'permalink'       => (string) ( $item['permalink'] ?? '' ),
				'anchor_text'     => $anchor,
				'score'           => (int) $quality['score'],
				'quality_score'   => (int) $quality['score'],
				'relevance_score' => (int) ( $item['score'] ?? 0 ),
				'confidence'      => (string) $quality['confidence'],
				'reasons'         => (array) $quality['reasons'],
				'warnings'        => (array) $quality['warnings'],
				'quality_signals' => (array) $quality['signals'],
				'reason'          => implode( ' ', (array) $quality['reasons'] ),
				'stale'           => ! empty( $item['stale'] ),
			);

			if ( count( $items ) >= $limit ) {
				break;
			}
		}

		return array(
			'items'              => $items,
			'total'              => count( $items ),
			'source_post'        => $source,
			'topic'              => $topic,
			'already_linked_ids' => $this->visible_link_targets( $already_linked ),
			'context'            => 'compact',
			'index'              => $this->index_summary_for_items( $items ),
			'quality_summary'    => array(
				'read_only'       => true,
				'excluded'        => $excluded,
				'scoring_version' => 'anchor-quality-v1',
				'bounds'          => array(
					'candidate_scan_limit' => min( 50, max( $limit * 3, 10 ) ),
					'return_limit'         => $limit,
					'max_new_links'        => (int) $policy['limits']['max_new_links_per_source'],
					'max_repeated_targets' => (int) $policy['limits']['max_repeated_target_links'],
				),
			),
			'policy'             => $policy,
			'usage'              => $this->internal_link_policy()->guidance(),
			'next_actions'       => array( 'Use the suggested anchors inside semantic paragraph/list blocks, not raw HTML.', 'Do not add more than the active policy max_new_links_per_source without explicit user review.' ),
		);
	}

	/**
	 * Keep all graph edges for duplicate suppression, but disclose only targets
	 * the current actor may still access. Indexed visibility can be stale.
	 *
	 * @param int[] $ids Linked targets from the source post.
	 * @return list<int>
	 */
	private function visible_link_targets( array $ids ): array {
		if ( $ids && function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( $ids, false, false );
		}

		return array_values( array_filter( $ids, $this->can_read_post( ... ) ) );
	}

	/**
	 * Audit indexed content for internal-link health signals.
	 *
	 * @param array<string, mixed> $args Audit args.
	 * @return array<string, mixed>
	 */
	public function audit_internal_links( array $args ): array {
		$window = new InternalLinkAuditWindow( $this->repo(), $args );
		$state  = sanitize_key( (string) ( $args['state'] ?? 'needs_review' ) );
		if ( in_array( $state, array( 'broken', 'missing_target', 'unreadable_target', 'unpublished_target', 'stale_permalink', 'redirected' ), true ) ) {
			$result = $this->audit_internal_link_targets( $args, $state );

			return $this->with_internal_link_health( $result, $args, $window );
		}

		$result = $window->page();
		$policy = $this->internal_link_policy()->active();
		$items  = array_values(
			array_filter(
				$this->filter_readable_items( (array) ( $result['items'] ?? array() ) ),
				fn ( array $item ): bool => $this->internal_link_policy()->allows_item( $item, $policy )
			)
		);

		$result['items']         = $items;
		$result['visible_total'] = count( $items );
		if ( $this->can_view_global_index_summary() ) {
			$result['filtered_by_access'] = false;
			$result['total_is_estimated'] = false;
		} else {
			$result['total']              = count( $items );
			$result['filtered_by_access'] = true;
			$result['total_is_estimated'] = true;
		}

		$filters           = (array) ( $result['filters'] ?? array() );
		$result['index']   = $this->index_summary_for_items( $items );
		$result['summary'] = array(
			'returned_items' => count( $items ),
			'state'          => (string) ( $filters['state'] ?? 'needs_review' ),
			'thresholds'     => (array) ( $result['thresholds'] ?? array() ),
		);
		$result['policy']  = $policy;
		$result['usage']   = array(
			'read_only'       => 'This audit reports indexed link-health signals only; it does not store suggestions or apply content changes.',
			'freshness'       => 'Rows marked stale_index should be refreshed with content_index_refresh_batch before relying on counts.',
			'next_tool'       => 'Use content_find_internal_links for candidate anchors after selecting a source item.',
			'large_site_note' => 'Use page, per_page, post_type, status, and state filters instead of requesting the whole graph.',
			'policy'          => $this->internal_link_policy()->guidance(),
		);

		return $this->with_internal_link_health( $result, $args, $window );
	}

	/**
	 * Add a compact internal-link health summary and action queue.
	 *
	 * @param array<string, mixed>    $result Audit result.
	 * @param array<string, mixed>    $args   Audit args.
	 * @param InternalLinkAuditWindow $window Current audit windows.
	 * @return array<string, mixed>
	 */
	private function with_internal_link_health( array $result, array $args, InternalLinkAuditWindow $window ): array {
		$thresholds = $result['thresholds'] ?? InternalLinkAuditQuery::thresholds( $args );
		$queue      = $this->internal_link_action_queue( $args, $thresholds, $window );
		$totals     = null;
		if ( empty( $result['filtered_by_access'] ) && $this->can_view_global_index_summary() ) {
			$totals = $this->repo()->internal_link_audit_counts( $args );
			// Target audits count links, not content rows.
			if ( ! isset( $result['audit_type'] ) ) {
				$result['total'] = $totals[ $result['filters']['state'] ];
			}
		}

		return ( new InternalLinkHealth() )->append( $result, $queue, $totals );
	}

	/**
	 * Return a prioritized, bounded action queue.
	 *
	 * @param array<string, mixed>    $args       Audit args.
	 * @param array<string, int>      $thresholds Audit thresholds.
	 * @param InternalLinkAuditWindow $window Current audit windows.
	 * @return array<string, mixed>
	 */
	private function internal_link_action_queue( array $args, array $thresholds, InternalLinkAuditWindow $window ): array {
		$limit      = $window->queue_limit;
		$scan_limit = $window->scan_limit;
		$candidates = array_merge(
			$this->internal_link_target_actions( $args, $scan_limit ),
			$this->internal_link_content_actions( $window, $thresholds )
		);
		$candidates = array_values( $candidates );
		$total      = count( $candidates );

		usort(
			$candidates,
			static function ( array $a, array $b ): int {
				$priority = (int) ( $b['priority_score'] ?? 0 ) <=> (int) ( $a['priority_score'] ?? 0 );
				if ( 0 !== $priority ) {
					return $priority;
				}

				return strcmp( (string) ( $a['title'] ?? '' ), (string) ( $b['title'] ?? '' ) );
			}
		);

		return array(
			'items'     => array_slice( $candidates, 0, $limit ),
			'total'     => min( $total, $scan_limit * 2 ),
			'has_more'  => $total > $limit,
			'context'   => 'compact',
			'read_only' => true,
			'bounds'    => array(
				'candidate_scan_limit' => $scan_limit,
				'return_limit'         => $limit,
			),
			'usage'     => array(
				'no_auto_apply' => 'Queue items are recommendations only; they do not mutate content.',
				'pagination'    => 'Increase queue_limit up to 50 or use state filters to inspect specific issue classes.',
			),
		);
	}

	/**
	 * Return action candidates for broken or stale indexed targets.
	 *
	 * @param array<string, mixed> $args       Audit args.
	 * @param int                  $scan_limit Candidate scan limit.
	 * @return list<array<string, mixed>>
	 */
	private function internal_link_target_actions( array $args, int $scan_limit ): array {
		$result  = $this->audit_internal_link_targets(
			array_merge(
				$args,
				array(
					'state'    => 'broken',
					'page'     => 1,
					'per_page' => $scan_limit,
				)
			),
			'broken',
			true
		);
		$actions = array();

		foreach ( (array) ( $result['items'] ?? array() ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$source = (array) ( $item['source_post'] ?? array() );
			$state  = (string) ( $item['state'] ?? '' );
			$action = 'stale_permalink' === $state || 'redirected' === $state ? 'fix_stale_link_target' : 'fix_broken_link';
			$score  = 'fix_broken_link' === $action ? 96 : 88;
			if ( ! empty( $source['stale'] ) ) {
				$score -= 8;
			}

			$actions[] = array(
				'id'             => 'link:' . (int) ( $item['link_id'] ?? 0 ),
				'action'         => $action,
				'title'          => (string) ( $source['title'] ?? '' ),
				'post_id'        => (int) ( $source['post_id'] ?? 0 ),
				'post_type'      => (string) ( $source['post_type'] ?? '' ),
				'post_status'    => (string) ( $source['post_status'] ?? '' ),
				'priority_score' => max( 0, min( 100, $score ) ),
				'reasons'        => array_values(
					array_filter(
						array(
							'fix_broken_link' === $action ? 'Indexed internal link points to a missing, unreadable, or unpublished local target.' : 'Indexed internal link appears to use a stale URL or redirect destination.',
							(string) ( $item['suggested_next_action'] ?? '' ),
						)
					)
				),
				'signals'        => array(
					'target_state' => $state,
					'anchor_text'  => (string) ( $item['anchor_text'] ?? '' ),
					'target_url'   => (string) ( $item['target_url'] ?? '' ),
					'source_stale' => ! empty( $source['stale'] ),
				),
			);
		}

		return $actions;
	}

	/**
	 * Return action candidates for content-level internal-link health flags.
	 *
	 * @param InternalLinkAuditWindow $window     Current audit windows.
	 * @param array<string, int>      $thresholds Audit thresholds.
	 * @return list<array<string, mixed>>
	 */
	private function internal_link_content_actions( InternalLinkAuditWindow $window, array $thresholds ): array {
		$policy  = $this->internal_link_policy()->active();
		$actions = array();
		$items   = $window->candidates();
		$this->prime_post_caches( $items, 'id' );

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || ! $this->can_read_post( (int) ( $item['post_id'] ?? $item['id'] ?? 0 ) ) || ! $this->internal_link_policy()->allows_item( $item, $policy ) ) {
				continue;
			}

			$actions[] = $this->internal_link_content_action( $item, $thresholds );
		}

		return array_values( array_filter( $actions ) );
	}

	/**
	 * Convert one content audit row into a queue action.
	 *
	 * @param array<string, mixed> $item       Content audit row.
	 * @param array<string, int>   $thresholds Audit thresholds.
	 * @return array<string, mixed>
	 */
	private function internal_link_content_action( array $item, array $thresholds ): array {
		$flags   = (array) ( $item['flags'] ?? array() );
		$action  = '';
		$reasons = array();
		$score   = 0;

		if ( in_array( 'stale_index', $flags, true ) ) {
			$action    = 'refresh_stale_index';
			$score     = 82;
			$reasons[] = 'Indexed row is stale; refresh it before trusting link counts or recommendations.';
		} elseif ( in_array( 'orphan', $flags, true ) || in_array( 'underlinked', $flags, true ) ) {
			$action    = 'add_inbound_links';
			$score     = in_array( 'orphan', $flags, true ) ? 78 : 68;
			$reasons[] = in_array( 'orphan', $flags, true ) ? 'No inbound internal links are indexed for this content.' : 'Indexed inbound links are below the configured threshold.';
		} elseif ( in_array( 'link_heavy', $flags, true ) ) {
			$action    = 'reduce_link_heavy_page';
			$score     = 56;
			$reasons[] = 'Outbound internal links exceed the configured link-heavy threshold.';
		} elseif ( in_array( 'thin', $flags, true ) ) {
			$action    = 'review_anchor_quality';
			$score     = 48;
			$reasons[] = 'Thin indexed content may need stronger context before adding more internal links.';
		}

		if ( '' === $action ) {
			return array();
		}

		$inbound  = (int) ( $item['inbound_internal_links'] ?? 0 );
		$outbound = (int) ( $item['outbound_internal_links'] ?? 0 );
		$words    = (int) ( $item['word_count'] ?? 0 );
		if ( $words >= 900 && in_array( $action, array( 'add_inbound_links', 'review_anchor_quality' ), true ) ) {
			$score += 6;
		}
		if ( $outbound > (int) $thresholds['max_outbound_links'] ) {
			$score += 4;
		}
		if ( 0 === $inbound ) {
			$score += 5;
		}

		return array(
			'id'             => 'post:' . (int) ( $item['post_id'] ?? $item['id'] ?? 0 ) . ':' . $action,
			'action'         => $action,
			'title'          => (string) ( $item['title'] ?? '' ),
			'post_id'        => (int) ( $item['post_id'] ?? $item['id'] ?? 0 ),
			'post_type'      => (string) ( $item['type'] ?? $item['post_type'] ?? '' ),
			'post_status'    => (string) ( $item['status'] ?? $item['post_status'] ?? '' ),
			'priority_score' => max( 0, min( 100, $score ) ),
			'reasons'        => $reasons,
			'signals'        => array(
				'flags'                   => $flags,
				'inbound_internal_links'  => $inbound,
				'outbound_internal_links' => $outbound,
				'word_count'              => $words,
				'stale_index'             => ! empty( $item['stale'] ),
			),
		);
	}

	/**
	 * Audit indexed outbound internal links for broken or stale targets.
	 *
	 * @param array<string, mixed> $args  Audit args.
	 * @param string               $state Requested target state.
	 * @param bool                 $queue_only Read only items for the internal action queue.
	 * @return array<string, mixed>
	 */
	private function audit_internal_link_targets( array $args, string $state, bool $queue_only = false ): array {
		$args['state'] = 'broken';
		$result        = $this->repo()->internal_link_target_audit( $args, ! $queue_only && $this->can_view_global_index_summary() );
		$policy        = $this->internal_link_policy()->active();
		$inspector     = new InternalLinkTargetInspector();
		$items         = array();

		foreach ( (array) ( $result['items'] ?? array() ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$source = (array) ( $item['source_post'] ?? array() );
			if ( ! $this->can_read_post( (int) ( $source['post_id'] ?? 0 ) ) || ! $this->internal_link_policy()->allows_item( $source, $policy ) ) {
				continue;
			}

			$inspection = $inspector->inspect( $item );
			$item_state = (string) ( $inspection['state'] ?? '' );
			if ( ! $inspector->is_reportable_state( $item_state ) ) {
				continue;
			}
			if ( 'broken' !== $state && $state !== $item_state ) {
				continue;
			}

			$items[] = array_merge(
				$item,
				array(
					'state'                 => $item_state,
					'suggested_next_action' => (string) ( $inspection['suggested_next_action'] ?? '' ),
					'evidence'              => (array) ( $inspection['evidence'] ?? array() ),
				)
			);
		}

		if ( $queue_only ) {
			return array( 'items' => $items );
		}

		$result['items']         = $items;
		$result['visible_total'] = count( $items );
		$result['filters']       = array_merge( (array) ( $result['filters'] ?? array() ), array( 'state' => $state ) );
		if ( $this->can_view_global_index_summary() ) {
			$result['filtered_by_access'] = false;
			$result['total_is_estimated'] = false;
		} else {
			$result['total']              = count( $items );
			$result['filtered_by_access'] = true;
			$result['total_is_estimated'] = true;
		}

		if ( $result['filtered_by_access'] ) {
			$result['index'] = $this->index_summary_for_link_targets( $items );
		}
		$result['summary']      = array(
			'returned_items' => count( $items ),
			'state'          => $state,
			'audit_type'     => 'internal_link_targets',
		);
		$result['policy']       = $policy;
		$result['usage']        = array(
			'read_only'       => 'This audit reports indexed internal links whose local targets appear missing, unreadable, unpublished, stale, or redirected; it does not rewrite links or create redirects.',
			'freshness'       => 'Refresh source rows with content_index_refresh_batch before making large cleanup decisions from older index data.',
			'large_site_note' => 'Use page, per_page, post_type, status, and state filters to scan the indexed link graph in bounded batches.',
			'redirects'       => 'Redirect evidence is included only when local Rank Math redirect data is available to the current user.',
		);
		$result['next_actions'] = array(
			'Review source_post and bounded evidence before editing content.',
			'Use content_find_internal_links after cleanup when replacement targets are needed.',
		);

		return $result;
	}

	/**
	 * Return active internal-link policy defaults and limits.
	 *
	 * @return array<string, mixed>
	 */
	public function internal_link_policy_context(): array {
		$policy = $this->internal_link_policy()->active();

		return array(
			'type'         => 'internal_link_policy',
			'policy'       => $policy,
			'limits'       => $policy['limits'],
			'guidance'     => $this->internal_link_policy()->guidance(),
			'capabilities' => array(
				'reads_policy'           => true,
				'filters_suggestions'    => true,
				'filters_audit_rows'     => true,
				'reviewable_suggestions' => true,
				'dry_run_apply_plan'     => true,
				'applies_content_links'  => true,
			),
		);
	}

	/**
	 * Create reviewable internal-link suggestion records.
	 *
	 * @param array<string, mixed> $args Suggestion args.
	 * @return array<string, mixed>
	 */
	public function create_internal_link_suggestions( array $args ): array {
		$source_id = absint( $args['source_id'] ?? $args['post_id'] ?? 0 );
		if ( $source_id <= 0 || ! $this->can_edit_post( $source_id ) ) {
			return $this->error_response( 'forbidden', 'You do not have permission to create suggestions for that source content item.' );
		}

		foreach ( $this->suggestion_target_ids( $args ) as $target_id ) {
			if ( ! $this->can_read_post( $target_id ) ) {
				return $this->error_response( 'forbidden', 'You do not have permission to read one of the target content items.' );
			}
		}

		$result = ( new InternalLinkSuggestionRepository() )->create( $args );
		if ( ! isset( $result['error'] ) ) {
			$result['capabilities'] = array(
				'execute_apply' => true,
				'dry_run_apply' => true,
			);
			$result['usage']        = array(
				'review_required' => 'Suggestions are review records only. Approve or reject each suggestion before dry-run or execute apply.',
				'no_auto_apply'   => 'This tool never mutates post content.',
			);
		}

		return $result;
	}

	/**
	 * List reviewable internal-link suggestion records.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array<string, mixed>
	 */
	public function list_internal_link_suggestions( array $args ): array {
		$result = ( new InternalLinkSuggestionRepository() )->list( $args );
		$items  = array_values(
			array_filter(
				(array) ( $result['items'] ?? array() ),
				fn ( mixed $item ): bool => is_array( $item )
					&& $this->can_read_post( (int) ( $item['source_post']['id'] ?? 0 ) )
					&& $this->can_read_post( (int) ( $item['target_post']['id'] ?? 0 ) )
			)
		);

		$result['items']              = $items;
		$result['visible_total']      = count( $items );
		$result['filtered_by_access'] = true;
		$result['usage']              = array(
			'review_first'  => 'Approve or reject suggestions before asking for an apply plan.',
			'execute_apply' => 'Approved suggestions can be applied one at a time through the targeted content.update_block path.',
		);

		return $result;
	}

	/**
	 * Approve or reject one internal-link suggestion.
	 *
	 * @param array<string, mixed> $args Review args.
	 * @return array<string, mixed>
	 */
	public function review_internal_link_suggestion( array $args ): array {
		$id         = sanitize_key( (string) ( $args['id'] ?? $args['suggestion_id'] ?? '' ) );
		$repository = new InternalLinkSuggestionRepository();
		$suggestion = $repository->find( $id );
		if ( array() === $suggestion ) {
			return $this->error_response( 'suggestion_not_found', 'No internal-link suggestion was found for that ID.' );
		}

		if ( ! $this->can_edit_post( (int) ( $suggestion['source_post']['id'] ?? 0 ) ) ) {
			return $this->error_response( 'forbidden', 'You do not have permission to review suggestions for that source content item.' );
		}

		return $repository->review(
			$id,
			(string) ( $args['action'] ?? $args['status'] ?? '' ),
			(string) ( $args['note'] ?? $args['review_note'] ?? '' )
		);
	}

	/**
	 * Apply or dry-run one approved internal-link suggestion.
	 *
	 * @param array<string, mixed> $args Apply args.
	 * @return array<string, mixed>
	 */
	public function apply_internal_link_suggestion( array $args ): array {
		$id         = sanitize_key( (string) ( $args['id'] ?? $args['suggestion_id'] ?? '' ) );
		$repository = new InternalLinkSuggestionRepository();
		$suggestion = $repository->find( $id );
		if ( array() === $suggestion ) {
			return $this->error_response( 'suggestion_not_found', 'No internal-link suggestion was found for that ID.' );
		}

		$source_id = (int) ( $suggestion['source_post']['id'] ?? 0 );
		if ( ! $this->can_edit_post( $source_id ) ) {
			return $this->error_response( 'forbidden', 'You do not have permission to apply this source content item.' );
		}

		return $repository->apply_plan( $id, $this->is_dry_run( $args ) );
	}

	/**
	 * List durable Aculect memory items.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array<string, mixed>
	 */
	public function list_memories( array $args ): array {
		return ( new MemoryListService() )->list( $args, $this->can_view_global_index_summary() );
	}

	/**
	 * Save or update one durable memory item.
	 *
	 * @param array<string, mixed> $args Memory args.
	 * @return array<string, mixed>
	 */
	public function save_memory( array $args ): array {
		if ( ! $this->can_view_global_index_summary() ) {
			return $this->error_response( 'forbidden', 'You do not have permission to manage Aculect memory.' );
		}
		if ( $this->is_memory_bootstrap_request( $args ) ) {
			return $this->bootstrap_memories( $args, 'memory.save' );
		}
		$status = sanitize_key( (string) ( $args['status'] ?? 'pending' ) );
		if ( ! in_array( $status, array( 'approved', 'pending', 'dismissed' ), true ) ) {
			$status = 'pending';
		}
		if ( $this->is_dry_run( $args ) ) {
			return $this->preview_response(
				'memory.save',
				$args,
				array(
					'type' => 'memory',
					'id'   => sanitize_text_field( (string) ( $args['key'] ?? $args['memory_key'] ?? '' ) ),
				),
				array(
					$this->change( 'value', null, sanitize_text_field( (string) ( $args['value'] ?? '' ) ) ),
					$this->change( 'status', null, $status ),
				),
				'approved' === $status
					? array( 'Approved memories affect future Aculect Intelligence responses; use this only for explicit durable guidance.' )
					: array( 'Pending memories require admin review before they affect future Aculect Intelligence responses.' )
			);
		}
		$result = ( new MemoryService() )->save( $args );
		if ( 'success' === ( $result['status'] ?? '' ) ) {
			$memory_status           = (string) ( $result['memory']['status'] ?? $status );
			$result['review_status'] = array(
				'status'                => $memory_status,
				'admin_review_required' => 'approved' !== $memory_status,
				'updates_memory'        => 'approved' === $memory_status,
			);
			$result['next_actions']  = 'approved' === $memory_status
				? array( 'Call memory_list to confirm the durable memory is available to future workflows.' )
				: array( 'Review and approve this pending memory in Aculect Intelligence before relying on it in future workflows.' );
		}
		return $result;
	}

	/**
	 * Bootstrap durable memory from local intelligence signals.
	 *
	 * @param array<string, mixed> $args Bootstrap args.
	 * @return array<string, mixed>
	 */
	public function bootstrap_memory( array $args ): array {
		if ( ! $this->can_view_global_index_summary() ) {
			return $this->error_response( 'forbidden', 'You do not have permission to manage Aculect memory.' );
		}
		return $this->bootstrap_memories( $args, 'memory.bootstrap' );
	}

	/**
	 * Return whether a memory_save request should bootstrap initial memory.
	 *
	 * @param array<string, mixed> $args Tool args.
	 */
	private function is_memory_bootstrap_request( array $args ): bool {
		$mode      = sanitize_key( (string) ( $args['mode'] ?? '' ) );
		$has_key   = '' !== sanitize_text_field( (string) ( $args['key'] ?? $args['memory_key'] ?? '' ) );
		$has_value = '' !== sanitize_text_field( (string) ( $args['value'] ?? '' ) );

		return 'bootstrap' === $mode || ( ! $has_key && ! $has_value );
	}

	/**
	 * Bootstrap missing memory rows.
	 *
	 * @param array<string, mixed> $args   Tool args.
	 * @param string               $action Tool action.
	 * @return array<string, mixed>
	 */
	private function bootstrap_memories( array $args, string $action ): array {
		$status = sanitize_key( (string) ( $args['status'] ?? 'pending' ) );
		if ( ! in_array( $status, array( 'approved', 'pending' ), true ) ) {
			$status = 'pending';
		}
		$force         = ! empty( $args['force'] );
		$candidates    = $this->initial_memory_candidates();
		$existing      = $this->repo()->list_memories(
			array(
				'status'   => '',
				'per_page' => 100,
			)
		);
		$existing_keys = array_fill_keys( array_map( 'strval', array_column( (array) ( $existing['items'] ?? array() ), 'key' ) ), true );
		$items         = array();
		$skipped       = array();
		foreach ( $candidates as $candidate ) {
			$key = (string) ( $candidate['key'] ?? '' );
			if ( '' === $key ) {
				continue;
			}

			$memory = array_merge( $candidate, array( 'status' => $status ) );
			if ( isset( $existing_keys[ $key ] ) && ! $force ) {
				$skipped[] = array_merge( $memory, array( 'reason' => 'already_exists' ) );
				continue;
			}

			$items[] = $memory;
		}

		if ( $this->is_dry_run( $args ) ) {
			return array(
				'dry_run'               => true,
				'status'                => 'preview',
				'action'                => $action,
				'risk_level'            => 'update',
				'target'                => array(
					'type' => 'memory_bootstrap',
					'id'   => 'initial_memory',
				),
				'items'                 => $items,
				'skipped'               => $skipped,
				'changes'               => array_map(
					static fn ( array $item ): array => array(
						'field' => (string) ( $item['key'] ?? '' ),
						'from'  => null,
						'to'    => (string) ( $item['value'] ?? '' ),
					),
					$items
				),
				'warnings'              => $this->bootstrap_warnings( $items, $skipped, $status ),
				'confirmation_required' => true,
				'next_actions'          => array( 'Repeat this tool call with confirmation_token to store these memory rows.' ),
			);
		}
		$batch    = ( new MemoryService() )->save_batch( $items );
		$saved    = $batch['saved'];
		$failures = $batch['failures'];

		return array(
			'status'        => array() !== $failures ? 'error' : ( array() === $saved ? 'unchanged' : 'success' ),
			'message'       => array() !== $failures
				? 'Aculect memory bootstrap stopped with one or more failed rows.'
				: ( array() === $saved
				? 'No new Aculect memory rows were created. Existing memory already covers the bootstrap keys.'
				: 'Aculect memory bootstrap stored local memory rows for future MCP workflows.' ),
			'items'         => $saved,
			'failures'      => $failures,
			'skipped'       => $skipped,
			'summary'       => array(
				'created'  => count( $saved ),
				'failed'   => count( $failures ),
				'skipped'  => count( $skipped ),
				'status'   => $status,
				'existing' => (int) ( $existing['total'] ?? count( $existing_keys ) ),
			),
			'review_status' => array(
				'status'                => $status,
				'admin_review_required' => 'approved' !== $status,
				'updates_memory'        => 'approved' === $status,
			),
			'next_actions'  => 'approved' === $status
				? array( 'Call memory_list to use the new approved memory in planning.' )
				: array( 'Review and approve pending memory rows in the Aculect Intelligence admin screen before relying on them in future workflows.' ),
		);
	}

	/**
	 * Return bootstrap warnings.
	 *
	 * @param list<array<string, mixed>> $items   Proposed items.
	 * @param list<array<string, mixed>> $skipped Skipped items.
	 * @param string                     $status  Review status.
	 * @return list<string>
	 */
	private function bootstrap_warnings( array $items, array $skipped, string $status ): array {
		$warnings = array();
		if ( array() === $items && array() !== $skipped ) {
			$warnings[] = 'Existing memory rows already cover the bootstrap keys. Use force=true to update them.';
		}
		if ( 'approved' !== $status ) {
			$warnings[] = 'Bootstrap memories will be pending by default and must be approved before future workflows treat them as active guidance.';
		}

		return $warnings;
	}

	/**
	 * Build initial memory candidates from local signals.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function initial_memory_candidates(): array {
		$candidates = array_merge(
			$this->brand_memory_candidates(),
			$this->site_memory_candidates(),
			$this->content_memory_candidates(),
			$this->workflow_memory_candidates(),
			$this->approved_learning_memory_candidates()
		);

		return array_values(
			array_filter(
				$candidates,
				static fn ( array $item ): bool => '' !== trim( (string) ( $item['key'] ?? '' ) ) && '' !== trim( (string) ( $item['value'] ?? '' ) )
			)
		);
	}

	/**
	 * Return brand-derived memory candidates.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function brand_memory_candidates(): array {
		$profile = ( new BrandProfile() )->public_profile();
		$fields  = array(
			'brand.site.name'          => array(
				'domain' => 'brand',
				'value'  => $profile['site']['name']['value'] ?? '',
			),
			'brand.site.tagline'       => array(
				'domain' => 'brand',
				'value'  => $profile['site']['tagline']['value'] ?? '',
			),
			'brand.editorial.tone'     => array(
				'domain' => 'brand',
				'value'  => $profile['editorial']['tone']['value'] ?? '',
			),
			'brand.editorial.audience' => array(
				'domain' => 'brand',
				'value'  => $profile['editorial']['audience']['value'] ?? '',
			),
			'brand.editorial.avoid'    => array(
				'domain' => 'brand',
				'value'  => $profile['editorial']['avoid']['value'] ?? '',
			),
			'brand.colors.primary'     => array(
				'domain' => 'brand',
				'value'  => $profile['colors']['primary']['value'] ?? '',
			),
			'brand.colors.accent'      => array(
				'domain' => 'brand',
				'value'  => $profile['colors']['accent']['value'] ?? '',
			),
		);

		return $this->memory_candidates_from_fields( $fields, 'Detected from saved Aculect brand profile or WordPress site defaults.', 'high', 'bootstrap' );
	}

	/**
	 * Return site-derived memory candidates.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function site_memory_candidates(): array {
		$timezone = function_exists( 'wp_timezone' ) ? wp_timezone()->getName() : '';
		$locale   = function_exists( 'get_locale' ) ? (string) get_locale() : '';

		return $this->memory_candidates_from_fields(
			array(
				'site.timezone' => array(
					'domain' => 'site',
					'value'  => $timezone,
				),
				'site.locale'   => array(
					'domain' => 'site',
					'value'  => $locale,
				),
			),
			'Detected from WordPress site settings.',
			'high',
			'bootstrap'
		);
	}

	/**
	 * Return content-derived memory candidates.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function content_memory_candidates(): array {
		$post_types = array();
		if ( function_exists( 'get_post_types' ) ) {
			$objects = get_post_types( array( 'show_in_rest' => true ), 'objects' );
			if ( is_array( $objects ) ) {
				foreach ( $objects as $name => $object ) {
					if ( is_object( $object ) && ! empty( $object->show_ui ) ) {
						$post_types[] = (string) $name;
					}
				}
			}
		}
		if ( array() === $post_types ) {
			$post_types = array( 'post', 'page' );
		}

		return $this->memory_candidates_from_fields(
			array(
				'content.primary_post_types' => array(
					'domain' => 'content',
					'value'  => implode( ', ', array_values( array_unique( $post_types ) ) ),
				),
			),
			'Detected from WordPress REST-visible post types.',
			'medium',
			'bootstrap'
		);
	}

	/**
	 * Return workflow memory candidates.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function workflow_memory_candidates(): array {
		$seo_plugin = defined( 'RANK_MATH_VERSION' ) || class_exists( '\RankMath' ) ? 'Rank Math' : '';

		return $this->memory_candidates_from_fields(
			array(
				'workflow.blocks.no_custom_html'     => array(
					'domain' => 'workflow',
					'value'  => 'Use registered WordPress blocks and patterns; never use raw Custom HTML or core/html for generated content.',
				),
				'workflow.content.prepare_first'     => array(
					'domain' => 'workflow',
					'value'  => 'Call content_workflow_prepare_post before normal content creation or editing, then use workflow write tools when available.',
				),
				'workflow.content.default_status'    => array(
					'domain' => 'workflow',
					'value'  => 'Create and update long-form content as drafts unless the user explicitly asks to publish or schedule and confirmation is available.',
				),
				'workflow.long_form.block_authoring' => array(
					'domain' => 'workflow',
					'value'  => 'Represent long-form content as sectioned serialized WordPress block markup with stable headings, not HTML blobs.',
				),
				'seo.plugin.detected'                => array(
					'domain' => 'seo',
					'value'  => $seo_plugin,
				),
			),
			'Bundled Aculect workflow guidance for safer MCP content management.',
			'high',
			'bootstrap'
		);
	}

	/**
	 * Return memory candidates from approved learning suggestions.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function approved_learning_memory_candidates(): array {
		$items      = ( new LearningSuggestionRepository() )->approved_items();
		$candidates = array();

		foreach ( $items as $item ) {
			$id     = sanitize_key( (string) ( $item['id'] ?? '' ) );
			$domain = sanitize_key( (string) ( $item['domain'] ?? 'content' ) );
			if ( '' === $id ) {
				continue;
			}

			$candidates[] = array(
				'key'        => 'learning.' . $domain . '.' . $id,
				'domain'     => $domain,
				'value'      => (string) ( $item['suggested_update'] ?? '' ),
				'evidence'   => trim( (string) ( $item['issue'] ?? '' ) . ' ' . (string) ( $item['evidence'] ?? '' ) ),
				'confidence' => (string) ( $item['confidence'] ?? 'medium' ),
				'source'     => 'learning',
			);
		}

		return $candidates;
	}

	/**
	 * Convert key/value fields into memory candidates.
	 *
	 * @param array<string, array{domain:string,value:mixed}> $fields Fields keyed by memory key.
	 * @param string                                          $evidence Evidence text.
	 * @param string                                          $confidence Confidence level.
	 * @param string                                          $source Source label.
	 * @return list<array<string, mixed>>
	 */
	private function memory_candidates_from_fields( array $fields, string $evidence, string $confidence, string $source ): array {
		$candidates = array();
		foreach ( $fields as $key => $field ) {
			$value = is_scalar( $field['value'] ) ? trim( (string) $field['value'] ) : '';
			if ( '' === $value ) {
				continue;
			}

			$candidates[] = array(
				'key'        => $key,
				'domain'     => $field['domain'],
				'value'      => $value,
				'evidence'   => $evidence,
				'confidence' => $confidence,
				'source'     => $source,
			);
		}

		return $candidates;
	}

	/**
	 * Refresh the local content index for a bounded batch.
	 *
	 * @param array<string, mixed> $args Batch args.
	 * @return array<string, mixed>
	 */
	public function refresh_batch( array $args ): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $this->error_response( 'forbidden', 'Only administrators can manage the shared content intelligence index.' );
		}

		if ( $this->is_dry_run( $args ) ) {
			return ( new ContentIndexer() )->preview_refresh_batch( $args );
		}

		$mode          = sanitize_key( (string) ( $args['mode'] ?? '' ) );
		$legacy_sync   = '' === $mode && array_key_exists( 'queued', $args ) && false === $args['queued'];
		$explicit_sync = 'sync' === $mode || $legacy_sync;
		if ( $explicit_sync ) {
			$ids = isset( $args['ids'] ) && is_array( $args['ids'] )
				? array_values( array_unique( array_filter( array_map( 'absint', $args['ids'] ) ) ) )
				: array();
			if ( 1 !== count( $ids ) ) {
				return $this->error_response( 'sync_refresh_requires_id', 'Synchronous content index refresh requires exactly one explicit content ID. Use queued mode for queries or larger refreshes.' );
			}

			$args['limit'] = 1;
			$result        = ( new ContentIndexer() )->refresh_batch( $args );
		} else {
			$result = ( new ContentIndexer() )->queue_refresh_batch( $args );
		}

		$result['workflow']     = 'content_index_refresh_batch';
		$result['next_actions'] = 'queued' === ( $result['status'] ?? '' )
			? array( 'Poll content_batch_status with the returned job_key, then use content_search_items or content_search_chunks after completion.' )
			: array( 'Use content_search_items or content_search_chunks for fast MCP retrieval.' );

		return $result;
	}

	/**
	 * Return batch job status.
	 *
	 * @param array<string, mixed> $args Job args.
	 * @return array<string, mixed>
	 */
	public function batch_status( array $args ): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $this->error_response( 'forbidden', 'Only administrators can inspect shared content index jobs.' );
		}

		$key = sanitize_text_field( (string) ( $args['job_key'] ?? '' ) );
		if ( '' === $key ) {
			return $this->error_response( 'invalid_job_key', 'Provide a job_key returned by content_index_refresh_batch.' );
		}

		$job = $this->repo()->job_by_key( $key );
		if ( array() === $job ) {
			return $this->error_response( 'job_not_found', 'No intelligence batch job exists for that key.' );
		}

		return array(
			'status' => 'success',
			'job'    => $job,
			'index'  => $this->repo()->summary(),
		);
	}

	/**
	 * Resolve a canonical post ID.
	 *
	 * @param string $id Canonical or numeric ID.
	 */
	private function canonical_post_id( string $id ): int {
		if ( 1 === preg_match( '/^(?:wp-)?post:(\d+)$/i', $id, $matches ) ) {
			return absint( $matches[1] );
		}

		if ( ctype_digit( $id ) ) {
			return absint( $id );
		}

		return 0;
	}

	/**
	 * Resolve a canonical chunk identity.
	 *
	 * @param string $id Canonical chunk ID.
	 * @return array{post_id: int, chunk_id: string}|null
	 */
	private function canonical_chunk_identity( string $id ): ?array {
		if ( 1 !== preg_match( '/^(?:wp-)?chunk:(\d+):(.+)$/i', $id, $matches ) ) {
			return null;
		}

		$post_id  = absint( $matches[1] );
		$chunk_id = sanitize_key( (string) $matches[2] );
		if ( $post_id <= 0 || '' === $chunk_id ) {
			return null;
		}

		return array(
			'post_id'  => $post_id,
			'chunk_id' => $chunk_id,
		);
	}

	/**
	 * Fetch one indexed chunk as a canonical document.
	 *
	 * @param int    $post_id  Parent post ID.
	 * @param string $chunk_id Chunk ID.
	 * @return array<string, mixed>
	 */
	private function canonical_fetch_chunk( int $post_id, string $chunk_id ): array {
		if ( ! $this->can_read_post( $post_id ) ) {
			return $this->error_response( 'forbidden', 'You do not have permission to read that content section.' );
		}

		if ( ! $this->index_runtime_available() ) {
			return $this->error_response( 'index_unavailable', 'Indexed section fetches require the Aculect content intelligence index.' );
		}

		$chunk = $this->repo()->content_chunk( $post_id, $chunk_id );
		if ( array() !== $chunk ) {
			return ( new CanonicalContentDocument() )->canonical_chunk_document( $chunk );
		}

		return $this->error_response( 'not_found', 'No readable indexed section exists for that ID.' );
	}

	/**
	 * Check whether the local index repository can run database-backed queries.
	 */
	private function index_runtime_available(): bool {
		global $wpdb;

		return is_object( $wpdb )
			&& method_exists( $wpdb, 'prepare' )
			&& method_exists( $wpdb, 'get_row' )
			&& method_exists( $wpdb, 'get_results' );
	}

	/**
	 * Filter item results by current user's read capability.
	 *
	 * @param array<int, mixed> $items Raw items.
	 * @return list<array<string, mixed>>
	 */
	private function filter_readable_items( array $items ): array {
		$this->prime_post_caches( $items, 'id' );

		return array_values(
			array_filter(
				$items,
				fn ( mixed $item ): bool => is_array( $item ) && $this->can_read_post( (int) ( $item['id'] ?? 0 ) )
			)
		);
	}

	/**
	 * Filter chunk results by current user's read capability.
	 *
	 * @param array<int, mixed> $items Raw chunks.
	 * @return list<array<string, mixed>>
	 */
	private function filter_readable_chunks( array $items ): array {
		$this->prime_post_caches( $items, 'post_id' );

		return array_values(
			array_filter(
				$items,
				fn ( mixed $item ): bool => is_array( $item ) && $this->can_read_post( (int) ( $item['post_id'] ?? 0 ) )
			)
		);
	}

	/**
	 * Warm the post cache for one result page before capability filtering.
	 *
	 * Checking current_user_can( 'read_post', $id ) loads the post; without priming,
	 * each row costs one query (N+1 across overfetch pages).
	 *
	 * @param array<int, mixed> $items    Raw result rows.
	 * @param string            $id_field Post ID field name.
	 */
	private function prime_post_caches( array $items, string $id_field ): void {
		if ( ! function_exists( '_prime_post_caches' ) ) {
			return;
		}

		$ids = array();
		foreach ( $items as $item ) {
			$id = is_array( $item ) ? absint( $item[ $id_field ] ?? 0 ) : 0;
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}

		if ( array() !== $ids ) {
			_prime_post_caches( array_values( array_unique( $ids ) ), false, false );
		}
	}

	/**
	 * Keep numbered windows disjoint. A repository lookahead row is not
	 * evidence of another readable result until its parent passes access.
	 *
	 * @param array<string, mixed> $args   Search filters and paging.
	 * @param bool                 $chunks Search sections rather than posts.
	 * @return array<string, mixed>
	 */
	private function readable_search_page( array $args, bool $chunks ): array {
		$args['include_total']         = false;
		$args['include_index_summary'] = false;
		$repo                          = $this->repo();
		$result                        = $chunks ? $repo->search_chunks( $args, true ) : $repo->search_items( $args, true );
		$rows                          = $result['items'];
		$extra                         = $result['has_more'] ? array_pop( $rows ) : null;
		$result['items']               = $chunks ? $this->filter_readable_chunks( $rows ) : $this->filter_readable_items( $rows );
		$result['has_more']            = $this->has_readable_continuation( $args, $chunks, $extra );
		if ( null === $result['has_more'] ) {
			unset( $result['has_more'] );
		}

		// Only a genuine first-window miss can use a non-indexed result.
		if ( ! $chunks && array() === $rows && 1 === $result['page']
			&& ( '' !== trim( (string) ( $args['query'] ?? '' ) ) || absint( $args['max_word_count'] ?? 0 ) > 0 ) ) {
			$live = $this->degraded_live_items( $args );
			if ( array() !== $live ) {
				$result['items']           = $live;
				$result['degraded']        = true;
				$result['degraded_reason'] = $repo->summary_is_empty() ? 'index_empty' : 'index_no_match';
			}
		}

		return $this->filtered_result_metadata( $result, $result['items'] );
	}

	/**
	 * Only signal a confirmed readable match. Never distinguish a hidden
	 * tail from an exhausted result set, even when the scan budget runs out.
	 *
	 * @param array<string, mixed>      $args   Search filters and paging.
	 * @param bool                      $chunks Search sections rather than posts.
	 * @param array<string, mixed>|null $extra  First candidate beyond the page.
	 */
	private function has_readable_continuation( array $args, bool $chunks, ?array $extra ): ?bool {
		if ( null === $extra ) {
			return $this->can_view_global_index_summary() ? false : null;
		}
		if ( $this->can_read_post( (int) $extra[ $chunks ? 'post_id' : 'id' ] ) ) {
			return true;
		}

		$repo         = $this->repo();
		$args['page'] = max( 1, absint( $args['page'] ?? 1 ) );
		for ( $attempt = 0; $attempt < 4; ++$attempt ) {
			++$args['page'];
			$next  = $chunks ? $repo->search_chunks( $args ) : $repo->search_items( $args );
			$items = $chunks ? $this->filter_readable_chunks( $next['items'] ) : $this->filter_readable_items( $next['items'] );
			if ( array() !== $items ) {
				return true;
			}
			if ( ! $next['has_more'] ) {
				break;
			}
		}

		return null;
	}

	/**
	 * Replace repository-wide totals with capability-filtered response metadata.
	 *
	 * The local index may contain drafts/private content so searches stay fast after a
	 * user gains access later. MCP responses must only expose what this connection can read.
	 *
	 * @param array<string, mixed>      $result Search result.
	 * @param list<array<string,mixed>> $items  Visible items.
	 * @return array<string, mixed>
	 */
	private function filtered_result_metadata( array $result, array $items ): array {
		$result['total']              = count( $items );
		$result['visible_total']      = count( $items );
		$result['filtered_by_access'] = ! $this->can_view_global_index_summary();
		$result['total_is_estimated'] = $result['filtered_by_access'];
		$result['index']              = $this->index_summary_for_items( $items );

		return $result;
	}

	/**
	 * Build a permission-safe index summary for the current connection.
	 *
	 * @param list<array<string,mixed>> $items Visible result items.
	 * @return array<string, mixed>
	 */
	private function index_summary_for_items( array $items ): array {
		if ( $this->can_view_global_index_summary() ) {
			return $this->repo()->summary();
		}

		$latest = '';
		$stale  = 0;
		foreach ( $items as $item ) {
			if ( ! empty( $item['stale'] ) ) {
				++$stale;
			}

			$indexed_at = (string) ( $item['indexed_at'] ?? '' );
			if ( '' !== $indexed_at && $indexed_at > $latest ) {
				$latest = $indexed_at;
			}
		}

		return array(
			'visible_items'             => count( $items ),
			'stale_visible_items'       => $stale,
			'latest_visible_indexed_at' => $latest,
			'filtered_by_access'        => true,
		);
	}

	/**
	 * Build a permission-safe index summary for link target audit rows.
	 *
	 * @param list<array<string,mixed>> $items Visible link target rows.
	 * @return array<string, mixed>
	 */
	private function index_summary_for_link_targets( array $items ): array {
		if ( $this->can_view_global_index_summary() ) {
			return $this->repo()->summary();
		}

		$source_items = array();
		foreach ( $items as $item ) {
			$source = (array) ( $item['source_post'] ?? array() );
			if ( array() !== $source ) {
				$source_items[] = array(
					'id'         => (int) ( $source['post_id'] ?? 0 ),
					'indexed_at' => (string) ( $source['indexed_at'] ?? '' ),
					'stale'      => ! empty( $source['stale'] ),
				);
			}
		}

		return $this->index_summary_for_items( $source_items );
	}

	/**
	 * Check read access for a post ID.
	 *
	 * @param int $post_id Post ID.
	 */
	private function can_read_post( int $post_id ): bool {
		return ContentIntelligenceAccess::can_read( $post_id );
	}

	/**
	 * Check edit access for a post ID.
	 *
	 * @param int $post_id Post ID.
	 */
	private function can_edit_post( int $post_id ): bool {
		return $post_id > 0 && ( ! function_exists( 'current_user_can' ) || current_user_can( 'edit_post', $post_id ) );
	}

	/**
	 * Return target IDs from a suggestion create payload.
	 *
	 * @param array<string, mixed> $args Tool args.
	 * @return list<int>
	 */
	private function suggestion_target_ids( array $args ): array {
		$items = isset( $args['items'] ) && is_array( $args['items'] ) ? $args['items'] : array( $args );
		$ids   = array();
		foreach ( array_slice( $items, 0, 20 ) as $item ) {
			if ( is_array( $item ) ) {
				$id = absint( $item['target_id'] ?? $item['post_id'] ?? 0 );
				if ( $id > 0 ) {
					$ids[] = $id;
				}
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Return whether this connection can see global index diagnostics.
	 */
	private function can_view_global_index_summary(): bool {
		return ! function_exists( 'current_user_can' ) || current_user_can( 'manage_options' );
	}

	/**
	 * Return an error payload.
	 *
	 * @param string $code Error code.
	 * @param string $message Error message.
	 * @return array<string, mixed>
	 */
	private function error_response( string $code, string $message ): array {
		return array(
			'status'  => 'error',
			'error'   => $code,
			'message' => $message,
		);
	}

	/**
	 * Return repository instance.
	 */
	private function repo(): ContentIndexRepository {
		return new ContentIndexRepository();
	}

	/**
	 * Return internal-link policy service.
	 */
	private function internal_link_policy(): InternalLinkPolicy {
		return new InternalLinkPolicy();
	}
}
