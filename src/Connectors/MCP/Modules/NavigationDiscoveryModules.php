<?php

declare(strict_types=1);

namespace Aculect\AICompanion\Connectors\MCP\Modules;

use Aculect\AICompanion\Connectors\MCP\AbilityModuleFactory;
use Aculect\AICompanion\Connectors\MCP\AbilityModuleInterface;
use Aculect\AICompanion\Connectors\MCP\CollectionSchemaFields;
use Aculect\AICompanion\Connectors\MCP\NavigationMenuDiscoveryAbilities;

/** Read-only inventory of menus, registered locations and their items. */
final class NavigationDiscoveryModules {
	use CollectionSchemaFields;

	public function __construct( private readonly AbilityModuleFactory $factory ) {}

	/**
	 * Preserve discovery order when inserting these modules into the catalog.
	 *
	 * @return list<AbilityModuleInterface>
	 */
	public function all(): array {
		return array(
			$this->factory->create(
				'navigation.list_menus',
				'List Navigation Menus',
				'List readable classic menus and wp_navigation entities with clear source markers, bounded counts, and no write capability.',
				'Navigation Intelligence',
				'content:read',
				true,
				$this->navigation_menus_schema(),
				static fn ( array $args ): array => ( new NavigationMenuDiscoveryAbilities() )->list_menus( $args )
			),
			$this->factory->create(
				'navigation.list_locations',
				'List Navigation Locations',
				'List registered classic menu locations and assignments for classic or hybrid themes. This is read-only discovery. To assign or unassign an existing menu, use navigation.read_location_context then navigation.assign_location with fresh expected_state and explicit confirmation.',
				'Navigation Intelligence',
				'content:read',
				true,
				$this->navigation_locations_schema(),
				static fn ( array $args ): array => ( new NavigationMenuDiscoveryAbilities() )->list_locations( $args )
			),
			$this->factory->create(
				'navigation.list_items',
				'List Navigation Items',
				'List readable classic menu items or bounded block-navigation items for one menu, location, or wp_navigation entity. This inventory is read-only and never rewrites serialized navigation markup.',
				'Navigation Intelligence',
				'content:read',
				true,
				$this->navigation_items_schema(),
				static fn ( array $args ): array => ( new NavigationMenuDiscoveryAbilities() )->list_items( $args )
			),
		);
	}

	/**
	 * Build navigation menu listing schema.
	 *
	 * @return array<string, mixed>
	 */
	private function navigation_menus_schema(): array {
		return $this->object_schema(
			array(
				'source_type' => array(
					'type'        => 'string',
					'enum'        => array( 'all', 'classic_menu', 'wp_navigation' ),
					'description' => 'Optional navigation source filter. Defaults to all.',
				),
				'search'      => array(
					'type'        => 'string',
					'description' => 'Optional search term for menu name, title, slug, or source marker.',
				),
				'page'        => $this->page_schema(),
				'per_page'    => $this->per_page_schema( 100, 'Menus per page. Defaults to 20.' ),
				'context'     => $this->context_schema( 'Use compact for inventory or full for bounded structure summaries. Defaults to compact.' ),
			)
		);
	}

	/**
	 * Build navigation location listing schema.
	 *
	 * @return array<string, mixed>
	 */
	private function navigation_locations_schema(): array {
		return $this->object_schema(
			array(
				'search'        => array(
					'type'        => 'string',
					'description' => 'Optional search term for location slug, label, or assigned menu name.',
				),
				'assigned_only' => array(
					'type'        => 'boolean',
					'description' => 'Return only assigned classic locations.',
				),
				'page'          => $this->page_schema(),
				'per_page'      => $this->per_page_schema( 100, 'Locations per page. Defaults to 20.' ),
			)
		);
	}

	/**
	 * Build navigation item listing schema.
	 *
	 * @return array<string, mixed>
	 */
	private function navigation_items_schema(): array {
		return $this->object_schema(
			array(
				'source_type'   => array(
					'type'        => 'string',
					'enum'        => array( 'classic_menu', 'classic_location', 'wp_navigation' ),
					'description' => 'Optional explicit source type for the requested target.',
				),
				'menu_id'       => array(
					'type'        => 'integer',
					'minimum'     => 1,
					'description' => 'Classic menu term ID.',
				),
				'navigation_id' => array(
					'type'        => 'integer',
					'minimum'     => 1,
					'description' => 'wp_navigation post ID.',
				),
				'location'      => array(
					'type'        => 'string',
					'description' => 'Registered classic menu location slug.',
				),
				'page'          => $this->page_schema(),
				'per_page'      => $this->per_page_schema( 100, 'Navigation items per page. Defaults to 20.' ),
				'context'       => $this->context_schema( 'Use compact for item inventory or full for bounded block/link attrs and structure notes. Defaults to compact.' ),
			)
		);
	}
}
