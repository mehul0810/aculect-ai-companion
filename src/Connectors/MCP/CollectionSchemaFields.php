<?php

declare(strict_types=1);

namespace Aculect\AICompanion\Connectors\MCP;

/** Shared object and pagination contracts for first-party ability registrars. */
trait CollectionSchemaFields {

	/**
	 * Build an object schema.
	 *
	 * @param array<string, mixed> $properties Schema properties.
	 * @param array                $required   Required property names.
	 * @phpstan-param list<string> $required
	 * @return array<string, mixed>
	 */
	private function object_schema( array $properties, array $required = array() ): array {
		$schema = array(
			'type'                 => 'object',
			'properties'           => $properties,
			'additionalProperties' => false,
		);

		if ( array() !== $required ) {
			$schema['required'] = $required;
		}

		return $schema;
	}

	/**
	 * Build a bounded page-number schema.
	 *
	 * @return array<string, mixed>
	 */
	private function page_schema(): array {
		return array(
			'type'        => 'integer',
			'minimum'     => 1,
			'description' => 'One-based page number. Defaults to 1.',
		);
	}

	/**
	 * Build a bounded per-page schema.
	 *
	 * @param int    $maximum     Maximum value accepted by the handler.
	 * @param string $description Schema description.
	 * @return array<string, mixed>
	 */
	private function per_page_schema( int $maximum, string $description ): array {
		return array(
			'type'        => 'integer',
			'minimum'     => 1,
			'maximum'     => $maximum,
			'description' => $description,
		);
	}

	/**
	 * Build a compact/full response context schema.
	 *
	 * @param string $description Schema description.
	 * @return array<string, mixed>
	 */
	private function context_schema( string $description ): array {
		return array(
			'type'        => 'string',
			'enum'        => array( 'compact', 'full' ),
			'description' => $description,
		);
	}
}
