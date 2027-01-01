<?php

declare(strict_types=1);

namespace Aculect\AICompanion\Tests\Unit\Connectors\MCP;

use Aculect\AICompanion\Connectors\MCP\AbilityExecutionGateway;
use Aculect\AICompanion\Connectors\MCP\AbilityExecutionRequest;
use Aculect\AICompanion\Connectors\MCP\AccessLockdown;
use Aculect\AICompanion\Connectors\MCP\IntelligenceRegistry;
use Aculect\AICompanion\Connectors\MCP\McpToolResultPresenter;
use PHPUnit\Framework\TestCase;
use WP_Block_Type_Registry;

final class ContextReadBudgetTest extends TestCase {

	private IntelligenceRegistry $registry;

	protected function setUp(): void {
		parent::setUp();
		$GLOBALS['aculect_ai_companion_test_current_user_id'] = 1;
		$GLOBALS['aculect_ai_companion_test_options']         = array();
		$this->registry                                       = new IntelligenceRegistry();
		$blocks = WP_Block_Type_Registry::get_instance();
		$blocks->unregister_all();
		foreach ( range( 15, 1 ) as $i ) {
			$blocks->register( "example/card-$i", array( 'title' => "Image grid $i" ) );
		}
		$blocks->register( 'core/paragraph', array( 'title' => 'Paragraph' ) );
	}

	protected function tearDown(): void {
		WP_Block_Type_Registry::get_instance()->unregister_all();
		AccessLockdown::delete();
		parent::tearDown();
	}

	public function test_summary_uses_one_inventory_and_matches_separate_filtered_pages(): void {
		$content = $this->registry->execute( 'intelligence_content_get_context', array() );
		self::assertSame( 1, WP_Block_Type_Registry::get_instance()->inventory_reads );
		$summary = $content['block_summary'];
		foreach ( array(
			''       => 10,
			'text'   => 8,
			'media'  => 8,
			'layout' => 8,
		) as $family => $limit ) {
			$page  = $this->registry->execute(
				'intelligence_blocks_list_available',
				array(
					'purpose'  => $family,
					'per_page' => $limit,
					'context'  => 'compact',
				)
			);
			$group = '' === $family ? $summary : $summary['groups'][ $family ];
			self::assertSame( $page['items'], $group['items'] );
			self::assertSame( $page['total'], $group['total'] );
		}
		self::assertCount( 8, $summary['groups']['layout']['items'] );
		self::assertSame( 15, $summary['groups']['media']['total'] );
		WP_Block_Type_Registry::get_instance()->unregister_all();
		$fresh = $this->registry->execute( 'intelligence_content_get_context', array() );
		self::assertSame( 0, $fresh['block_summary']['total'] );
	}

	public function test_combined_read_reuses_shared_fields_and_reduces_presented_bytes(): void {
		$presenter = new McpToolResultPresenter();
		foreach ( array( 'full', 'compact' ) as $format ) {
			$args      = array( 'context' => $format );
			$site      = $this->registry->execute( 'intelligence_site_get_context', $args );
			$content   = $this->registry->execute( 'intelligence_content_get_context', $args );
			$developer = $this->registry->execute( 'intelligence_developer_get_context', $args );
			WP_Block_Type_Registry::get_instance()->inventory_reads = 0;
			$both = $this->registry->execute( 'intelligence_site_get_context', $args + array( 'include' => 'content_and_developer' ) );
			self::assertSame( 1, WP_Block_Type_Registry::get_instance()->inventory_reads );
			// Compact blocked maps are JSON objects, not shared PHP object instances.
			self::assertSame( wp_json_encode( $site ), wp_json_encode( array_diff_key( $both, array_flip( array( 'content', 'developer' ) ) ) ) );
			foreach ( array(
				'content'   => $content,
				'developer' => $developer,
			) as $key => $single ) {
				$shared = array_intersect_key( $site, $single );
				unset( $shared['label'], $shared['type'], $shared['description'] );
				self::assertSame( wp_json_encode( $shared ), wp_json_encode( array_intersect_key( $single, $shared ) ) );
				self::assertSame( array_diff_key( $single, $shared ), $both[ $key ] );
				$only = $this->registry->execute( 'intelligence_site_get_context', $args + array( 'include' => $key ) );
				self::assertSame( wp_json_encode( $site + array( $key => $both[ $key ] ) ), wp_json_encode( $only ) );
			}
			$bytes = static fn ( array $result ): int => strlen( (string) wp_json_encode( $presenter->present( $result ) ) );
			self::assertLessThan( $bytes( $site ) + $bytes( $content ) + $bytes( $developer ), $bytes( $both ) );
		}
	}

	public function test_gateway_limits_the_bundle_to_authorized_context_reads(): void {
		$gateway = new AbilityExecutionGateway();
		$auth    = array(
			'user_id' => 1,
			'scopes'  => array( 'content:read' ),
		);
		$params  = array(
			'name'      => 'intelligence_site_get_context',
			'arguments' => array( 'include' => 'content_and_developer' ),
		);
		foreach ( array( 'brand', 'content_create_post', array( 'content' ), null ) as $input ) {
			$bad                         = $params;
			$bad['arguments']['include'] = $input;
			self::assertSame( 'invalid_params', $gateway->execute( new AbilityExecutionRequest( $bad, $auth ) )->type );
		}
		$denied = $gateway->execute(
			new AbilityExecutionRequest(
				$params,
				array(
					'user_id' => 1,
					'scopes'  => array(),
				)
			)
		);
		self::assertSame( 'auth_challenge', $denied->type );
		AccessLockdown::set_paused( true );
		self::assertSame( 'tool_error', $gateway->execute( new AbilityExecutionRequest( $params, $auth ) )->type );
		self::assertSame( 0, WP_Block_Type_Registry::get_instance()->inventory_reads );
		AccessLockdown::set_paused( false );
		$ok = $gateway->execute( new AbilityExecutionRequest( $params, $auth ) );
		self::assertSame( 'success', $ok->type );
		self::assertArrayHasKey( 'content', $ok->data['result'] );
		self::assertArrayHasKey( 'developer', $ok->data['result'] );
	}
}
