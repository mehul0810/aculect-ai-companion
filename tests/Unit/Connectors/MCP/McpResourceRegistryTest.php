<?php
/**
 * Tests for MCP resource registry.
 *
 * @package Aculect\AICompanion\Tests\Unit\Connectors\MCP
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Tests\Unit\Connectors\MCP;

use Aculect\AICompanion\Connectors\MCP\IntelligenceRegistry;
use Aculect\AICompanion\Connectors\MCP\McpInputValidator;
use Aculect\AICompanion\Connectors\MCP\McpResourceRegistry;
use Aculect\AICompanion\Connectors\MCP\McpToolAvailability;
use Aculect\AICompanion\Connectors\MCP\McpToolResultPresenter;
use PHPUnit\Framework\TestCase;

/**
 * Verifies compact MCP resources are discoverable and readable.
 */
final class McpResourceRegistryTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();

		$GLOBALS['aculect_ai_companion_test_options']         = array();
		$GLOBALS['aculect_ai_companion_test_denied_caps']     = array();
		$GLOBALS['aculect_ai_companion_test_current_user_id'] = 1;
		$GLOBALS['aculect_ai_companion_test_users']           = array(
			1 => (object) array(
				'ID'           => 1,
				'roles'        => array( 'administrator' ),
				'display_name' => 'Ada Admin',
				'user_login'   => 'ada',
			),
		);
	}

	public function test_lists_compact_aculect_resources(): void {
		$result = ( new McpResourceRegistry() )->list_resources();
		$uris   = array_column( $result['resources'], 'uri' );

		self::assertContains( 'aculect://capabilities/directory', $uris );
		self::assertContains( 'aculect://site/summary', $uris );
		self::assertContains( 'aculect://site-editor/context', $uris );
		self::assertContains( 'aculect://admin/menu', $uris );
		self::assertContains( 'aculect://workflow/guides', $uris );
		self::assertContains( 'aculect://memory/approved', $uris );
	}

	public function test_reads_capability_directory_resource_as_json_text(): void {
		$result  = ( new McpResourceRegistry() )->read_resource( array( 'uri' => 'aculect://capabilities/directory' ) );
		$content = $result['contents'][0] ?? array();
		$decoded = json_decode( (string) ( $content['text'] ?? '' ), true );

		self::assertSame( 'aculect://capabilities/directory', $content['uri'] );
		self::assertSame( 'application/json', $content['mimeType'] );
		self::assertIsArray( $decoded );
		self::assertArrayHasKey( 'workflows', $decoded );
		self::assertArrayHasKey( 'intelligence', $decoded );
	}

	public function test_context_resources_are_compact_without_losing_the_operations_manifest(): void {
		$registry = new McpResourceRegistry();
		foreach ( array( 'aculect://site/summary', 'aculect://content/model' ) as $uri ) {
			$result = $registry->read_resource( array( 'uri' => $uri ) );
			$text   = $result['contents'][0]['text'];
			self::assertSame( 0, substr_count( $text, "\n" ) );
			self::assertArrayHasKey( 'operations', json_decode( $text, true, 512, JSON_THROW_ON_ERROR ) );
		}
	}

	public function test_compact_tools_and_resources_reuse_the_current_manifest(): void {
		$tools     = new IntelligenceRegistry();
		$resources = new McpResourceRegistry();
		$validator = new McpInputValidator();
		$args      = array( 'context' => 'compact' );
		try {
			foreach ( array( array( 'content:read' ), array() ) as $scopes ) {
				McpToolAvailability::set_current_granted_scopes( $scopes );
				foreach ( array( 'site' => 'site/summary', 'content' => 'content/model' ) as $domain => $path ) {
					$id      = "intelligence_{$domain}_get_context";
					$uri     = "aculect://{$path}?context=compact";
					$full    = $tools->execute( $id, array() );
					$compact = $tools->execute( $id, $args );
					$schema  = $tools->input_schema( $id );
					self::assertNull( $validator->arguments_error( $args, $schema ) );
					self::assertNotNull( $validator->arguments_error( array( 'context' => 'other' ), $schema ) );

					$presented = ( new McpToolResultPresenter() )->present( $compact );
					$resource  = $resources->read_resource( array( 'uri' => $uri ) )['contents'][0];
					self::assertSame( $uri, $resource['uri'] );
					self::assertSame( $compact, $presented['structuredContent'] );
					self::assertSame( json_decode( $presented['content'][0]['text'], true ), json_decode( $resource['text'], true ) );
					self::assertSame( $scopes, $compact['operations']['policy']['granted_scopes'] );

					foreach ( $full['operations'] as $key => $entries ) {
						if ( 'policy' === $key || 'description' === $key ) {
							continue;
						}
						$group = $compact['operations'][ $key ];
						self::assertCount( count( $entries ), array_merge( $group['read'], $group['write'], (array) $group['blocked'] ) );
						foreach ( $entries as $entry ) {
							if ( $entry['available'] ) {
								self::assertContains( $entry['tool'], $group[ $entry['read_only'] ? 'read' : 'write' ] );
							} else {
								self::assertSame( $entry['blocked_by'], ( (array) $group['blocked'] )[ $entry['tool'] ] );
							}
						}
					}
				}
			}
		} finally {
			McpToolAvailability::set_current_granted_scopes( null );
		}

		$invalid = $resources->read_resource( array( 'uri' => 'aculect://site/summary?context=other' ) );
		self::assertSame( 'resource_not_found', $invalid['error'] );
	}

	public function test_unknown_resource_returns_error_payload(): void {
		$result = ( new McpResourceRegistry() )->read_resource( array( 'uri' => 'aculect://unknown' ) );

		self::assertSame( 'resource_not_found', $result['error'] );
	}

	public function test_reads_admin_intelligence_resources_as_json_text(): void {
		$registry = new McpResourceRegistry();

		$site_editor = $registry->read_resource( array( 'uri' => 'aculect://site-editor/context' ) );
		$admin_menu  = $registry->read_resource( array( 'uri' => 'aculect://admin/menu' ) );

		$site_editor_payload = json_decode( (string) ( $site_editor['contents'][0]['text'] ?? '' ), true );
		$admin_menu_payload  = json_decode( (string) ( $admin_menu['contents'][0]['text'] ?? '' ), true );

		self::assertIsArray( $site_editor_payload );
		self::assertSame( 'site_editor', $site_editor_payload['type'] );
		self::assertIsArray( $admin_menu_payload );
		self::assertSame( 'admin_menu', $admin_menu_payload['type'] );
	}
}
