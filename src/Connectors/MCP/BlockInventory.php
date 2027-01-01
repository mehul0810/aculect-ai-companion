<?php
/**
 * Single-read block collection projections.
 *
 * @package Aculect\AICompanion\Connectors\MCP
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Connectors\MCP;

/**
 * One local snapshot, never shared across tool calls or sites.
 */
final class BlockInventory {

	/**
	 * Capture the mapped registry for this projection.
	 *
	 * @param array<string, array<string, mixed>> $blocks Mapped block metadata.
	 */
	public function __construct( private readonly array $blocks ) {}

	/**
	 * Return one bounded page in stable block-name order.
	 *
	 * @param array<string, mixed> $args     Discovery filters.
	 * @param int                  $page     One-based page.
	 * @param int                  $per_page Bounded page size.
	 * @return array{total: int, items: list<array<string, mixed>>}
	 */
	public function page( array $args, int $page, int $per_page ): array {
		$items = array_filter( $this->blocks, fn( array $block ): bool => $this->block_matches_filters( $block, $args ) );
		$this->sort_by_name( $items );

		return array(
			'total' => count( $items ),
			'items' => array_values( array_slice( $items, ( $page - 1 ) * $per_page, $per_page ) ),
		);
	}

	/**
	 * Keep only the first eight matches per family but count all memberships.
	 *
	 * @return array<string, mixed>
	 */
	public function summary(): array {
		$items  = $this->blocks;
		$groups = array_fill_keys(
			array( 'text', 'media', 'layout' ),
			array(
				'total' => 0,
				'items' => array(),
			)
		);
		$this->sort_by_name( $items );
		foreach ( $items as $item ) {
			foreach ( $item['families'] as $family ) {
				if ( ! isset( $groups[ $family ] ) ) {
					continue;
				}

				++$groups[ $family ]['total'];
				if ( $groups[ $family ]['total'] <= 8 ) {
					$groups[ $family ]['items'][] = $item;
				}
			}
		}

		return array(
			'total'          => count( $items ),
			'available'      => true,
			'items'          => array_slice( $items, 0, 10 ),
			'groups'         => $groups,
			'discovery_rule' => 'For image, screenshot, page-layout, grid, columns, card, hero, service page, product page, or landing page requests, call intelligence_blocks_list_available with purpose=layout and call intelligence_patterns_list_available before drafting.',
		);
	}

	/**
	 * Keep the same stable order in filtered lists and summary samples.
	 *
	 * @param array<string, array<string, mixed>> $items Blocks to order.
	 */
	private function sort_by_name( array &$items ): void {
		usort( $items, static fn( array $a, array $b ): int => strcmp( (string) $a['name'], (string) $b['name'] ) );
	}

	/**
	 * Check whether block metadata matches list filters.
	 *
	 * @param array<string, mixed> $block Block item.
	 * @param array<string, mixed> $args  Tool arguments.
	 */
	private function block_matches_filters( array $block, array $args ): bool {
		$namespace = sanitize_key( (string) ( $args['namespace'] ?? '' ) );
		if ( '' !== $namespace && ! str_starts_with( (string) $block['name'], $namespace . '/' ) ) {
			return false;
		}

		$category = sanitize_key( (string) ( $args['category'] ?? '' ) );
		if ( '' !== $category && $category !== $block['category'] ) {
			return false;
		}

		if ( array_key_exists( 'inserter', $args ) && (bool) $args['inserter'] !== (bool) $block['supports_inserter'] ) {
			return false;
		}

		$purpose = sanitize_key( (string) ( $args['purpose'] ?? $args['family'] ?? '' ) );
		if ( '' !== $purpose && ! in_array( $purpose, (array) $block['families'], true ) ) {
			return false;
		}

		$search = strtolower( sanitize_text_field( (string) ( $args['search'] ?? '' ) ) );
		if ( '' === $search ) {
			return true;
		}

		$haystack = strtolower(
			implode(
				' ',
				array_merge(
					array( $block['name'], $block['title'], $block['description'], $block['guidance'] ),
					(array) $block['keywords'],
					(array) $block['best_for']
				)
			)
		);

		return str_contains( $haystack, $search );
	}
}
