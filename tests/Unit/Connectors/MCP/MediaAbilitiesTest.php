<?php
/**
 * Tests for media MCP abilities.
 *
 * @package Aculect\AICompanion\Tests\Unit\Connectors\MCP
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Tests\Unit\Connectors\MCP;

use Aculect\AICompanion\Connectors\MCP\AbilitiesRegistry;
use Aculect\AICompanion\Connectors\MCP\MediaAbilities;
use Aculect\AICompanion\Connectors\MCP\MediaAuditWindow;
use Aculect\AICompanion\Connectors\MCP\McpToolAvailability;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies media usage intelligence stays bounded and read-only.
 */
final class MediaAbilitiesTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();

		$GLOBALS['aculect_ai_companion_test_denied_caps']      = array();
		$GLOBALS['aculect_ai_companion_test_denied_post_ids']  = array();
		$GLOBALS['aculect_ai_companion_test_posts']            = array();
		$GLOBALS['aculect_ai_companion_test_post_meta']        = array();
		$GLOBALS['aculect_ai_companion_test_filter_callbacks'] = array();
		$GLOBALS['aculect_ai_companion_test_post_statuses']    = array(
			'inherit' => (object) array( 'name' => 'inherit' ),
			'publish' => (object) array( 'name' => 'publish' ),
			'draft'   => (object) array( 'name' => 'draft' ),
			'private' => (object) array( 'name' => 'private' ),
		);
	}

	protected function tearDown(): void {
		$GLOBALS['aculect_ai_companion_test_denied_caps']      = array();
		$GLOBALS['aculect_ai_companion_test_denied_post_ids']  = array();
		$GLOBALS['aculect_ai_companion_test_posts']            = array();
		$GLOBALS['aculect_ai_companion_test_post_meta']        = array();
		$GLOBALS['aculect_ai_companion_test_post_statuses']    = array();
		$GLOBALS['aculect_ai_companion_test_options']          = array();
		$GLOBALS['aculect_ai_companion_test_filter_callbacks'] = array();

		parent::tearDown();
	}

	public function test_audit_reports_attached_unattached_embedded_and_missing_alt_media(): void {
		$this->post( 10, 'post', 'publish', 'Parent post', '' );
		$this->attachment( 101, 'Hero image', 10, 'image/jpeg', 'Hero alt', 'Hero caption', '', 1200, 800 );
		$this->attachment( 102, 'Unused image', 0, 'image/png', '', '', '', 640, 480 );
		$this->attachment( 103, 'Embedded image', 0, 'image/webp', 'Embedded alt', '', 'Useful description.', 800, 600 );
		$this->post(
			20,
			'post',
			'publish',
			'Article',
			'<!-- wp:image {"id":103} --><figure class="wp-block-image"><img class="wp-image-103" src="https://example.com/uploads/image-103.jpg" /></figure><!-- /wp:image -->'
		);

		$result = ( new MediaAbilities() )->audit_usage( array( 'per_page' => 10 ) );
		$items  = array_column( $result['items'], null, 'id' );

		self::assertSame( 3, $result['total'] );
		self::assertTrue( $result['safety']['read_only'] );
		self::assertFalse( $result['safety']['deletion_actions_exposed'] );
		self::assertSame( 1, $result['summary']['attached'] );
		self::assertSame( 2, $result['summary']['unattached'] );
		self::assertSame( 2, $result['summary']['used'] );
		self::assertSame( 1, $result['summary']['likely_unused'] );
		self::assertSame( 1, $result['summary']['missing_alt'] );
		self::assertSame(
			array(
				'width'  => 1200,
				'height' => 800,
			),
			$items[101]['dimensions']
		);
		self::assertSame( 10, $items[101]['parent']['id'] );
		self::assertTrue( $items[101]['usage']['attached'] );
		self::assertFalse( $items[102]['has_alt_text'] );
		self::assertTrue( $items[102]['usage']['likely_unused'] );
		self::assertTrue( $items[103]['usage']['likely_used'] );
		self::assertSame( 20, $items[103]['usage']['content_references'][0]['post_id'] );
		self::assertContains( 'wp_image_class', $items[103]['usage']['content_references'][0]['evidence'] );
	}

	public function test_audit_filters_to_missing_alt_or_unused_media(): void {
		$this->attachment( 201, 'Alt missing', 0, 'image/jpeg', '' );
		$this->attachment( 202, 'Alt present', 0, 'image/jpeg', 'Present alt' );

		$missing = ( new MediaAbilities() )->audit_usage(
			array(
				'status_filter'      => 'missing_alt',
				'content_scan_limit' => 0,
			)
		);
		$unused  = ( new MediaAbilities() )->audit_usage(
			array(
				'status_filter'      => 'unused',
				'content_scan_limit' => 0,
			)
		);

		self::assertSame( array( 201 ), array_column( $missing['items'], 'id' ) );
		self::assertSame( array(), $unused['items'] );
		self::assertSame( 2, $unused['summary']['unverified'] );
		self::assertSame( 'disabled', $unused['bounds']['content_scan_status'] );
	}

	public function test_partial_scan_does_not_imply_unused_media(): void {
		$this->attachment( 201, 'Report', 0, 'application/pdf', '' );
		$this->post( 40, 'post', 'publish', 'Older', 'Text' );
		$this->post( 41, 'post', 'publish', 'Denied', '<!-- wp:file {"id":201} /-->' );
		$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = array( 41 );
		$result = ( new MediaAbilities() )->audit_usage(
			array(
				'content_scan_limit' => 1,
				'status_filter'      => 'unverified',
			)
		);
		self::assertTrue( $result['bounds']['content_scan_truncated'] );
		self::assertSame( 0, $result['summary']['likely_unused'] );
		self::assertSame( 0, $result['items'][0]['usage']['content_matches'] );
	}

	public function test_only_media_context_counts_and_examples_are_bounded(): void {
		$this->attachment( 201, 'Image', 0, 'image/jpeg', '' );
		$this->attachment( 202, 'Other', 0, 'image/jpeg', '' );
		for ( $id = 1; $id <= 8; ++$id ) {
			$this->post( $id, 'post', 'publish', 'Example', 'wp-image-202 <img data-class="wp-image-202"><!-- wp:image {"id":202.5} /--><!-- wp:navigation-link {"id":202} /--><!-- wp:group --><!-- wp:image {"id":201} /--><!-- /wp:group -->' );
		}
		$result = ( new MediaAbilities() )->audit_usage( array( 'content_scan_limit' => 8 ) );
		$items  = array_column( $result['items'], null, 'id' );
		self::assertSame( 'complete', $result['bounds']['content_scan_status'] );
		self::assertSame( 0, $items[202]['usage']['content_matches'] );
		self::assertSame( 8, $items[201]['usage']['content_matches'] );
		self::assertCount( 5, $items[201]['usage']['content_references'] );
	}

	public function test_dense_audit_preserves_totals_across_pages(): void {
		$urls = array();
		for ( $id = 501; $id <= 1000; ++$id ) {
			$this->attachment( $id, 'Photo', 0, 'image/jpeg', '' );
			$urls[] = wp_get_attachment_url( $id );
		}
		$content = implode( ' ', $urls );
		for ( $id = 1; $id <= 250; ++$id ) {
			$this->post( $id, 'post', 'publish', 'Gallery', $content );
		}
		$result = ( new MediaAbilities() )->audit_usage(
			array(
				'content_scan_limit' => 250,
				'page'               => 25,
			)
		);
		self::assertSame( 500, $result['total'] );
		self::assertSame( 500, $result['summary']['used'] );
		self::assertCount( 20, $result['items'] );
		self::assertSame( 501, $result['items'][19]['id'] );
		self::assertSame( 250, $result['items'][19]['usage']['content_matches'] );
		self::assertCount( 5, $result['items'][19]['usage']['content_references'] );
	}

	public function test_audit_omits_inaccessible_media(): void {
		$this->attachment( 301, 'Readable', 0, 'image/jpeg', 'Readable alt' );
		$this->attachment( 302, 'Denied', 0, 'image/jpeg', 'Denied alt' );
		$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = array( 302 );

		$result = ( new MediaAbilities() )->audit_usage( array() );

		self::assertSame( array( 301 ), array_column( $result['items'], 'id' ) );
		self::assertSame( 1, $result['summary']['total_scanned'] );
	}

	/**
	 * Cover literal suffixes and encoded delimiters in the attachment path.
	 *
	 * @return array<string,array{string,bool}>
	 */
	public static function attachment_links(): array {
		return array(
			'exact'          => array( 'report.pdf', true ),
			'fragment'       => array( 'report.pdf#page=2', true ),
			'query'          => array( 'report.pdf?download=1', true ),
			'both'           => array( 'report.pdf?download=1#page=2', true ),
			'longer path'    => array( 'report.pdfx?download=1', false ),
			'encoded suffix' => array( 'report.pdf%23page=2', false ),
			'foreign origin' => array( 'https://other.example/a%23b%3Fc/report.pdf', false ),
		);
	}

	#[DataProvider( 'attachment_links' )]
	public function test_audit_matches_attachment_links( string $link, bool $used ): void {
		$this->attachment( 301, 'Report', 0, 'application/pdf', '' );
		$base = 'https://example.com/a%23b%3Fc/';
		$url  = $base . 'report.pdf';
		$GLOBALS['aculect_ai_companion_test_post_meta'][301]['_source_url'] = $url;
		$href = str_starts_with( $link, 'https://' ) ? $link : $base . $link;
		$this->post( 40, 'post', 'publish', 'Link', '<a href="' . $href . '">Report</a>' );
		$this->post( 41, 'post', 'publish', 'Denied', $url );
		$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = array( 41 );

		$result = ( new MediaAbilities() )->audit_usage( array() );
		$usage  = $result['items'][0]['usage'];
		self::assertSame( ! $used, $usage['likely_unused'] );
		self::assertSame( $used ? 1 : 0, $usage['content_matches'] );
		self::assertSame( $used ? array( 'source_url' ) : array(), $usage['content_references'][0]['evidence'] ?? array() );
	}

	public function test_audit_uses_exact_image_ids_and_keeps_empty_body_featured_evidence(): void {
		$this->attachment( 12, 'Featured image', 0, 'image/jpeg', 'Featured alt' );
		$this->attachment( 123, 'Class image', 0, 'image/jpeg', 'Class alt' );
		$this->post( 40, 'post', 'publish', 'Article', '' );
		$GLOBALS['aculect_ai_companion_test_posts'][40]->post_content        = '';
		$GLOBALS['aculect_ai_companion_test_post_meta'][40]['_thumbnail_id'] = 12;
		$this->post( 41, 'post', 'publish', 'Class article', '<!-- wp:image {"id":123} /--><img class="wp-image-123" />' );

		$result = ( new MediaAbilities() )->audit_usage( array( 'content_scan_limit' => 10 ) );
		$items  = array_column( $result['items'], null, 'id' );

		self::assertSame( array( 'featured_media' ), $items[12]['usage']['content_references'][0]['evidence'] );
		self::assertSame( 1, $items[12]['usage']['content_matches'] );
		self::assertSame( array( 'wp_image_class', 'block_attribute_id' ), $items[123]['usage']['content_references'][0]['evidence'] );
	}

	public function test_audit_continues_after_the_bounded_attachment_window(): void {
		for ( $id = 501; $id >= 1; --$id ) {
			$this->attachment( $id, 'Image ' . $id, 0, 'image/jpeg', 'Alt ' . $id );
		}

		$first = ( new MediaAbilities() )->audit_usage(
			array(
				'per_page'           => 1,
				'content_scan_limit' => 0,
			)
		);
		$next  = ( new MediaAbilities() )->audit_usage(
			array(
				'per_page'           => 10,
				'before_id'          => $first['bounds']['next_before_id'],
				'content_scan_limit' => 0,
			)
		);

		self::assertSame( 500, $first['bounds']['attachments_considered'] );
		self::assertTrue( $first['bounds']['has_more'] );
		self::assertSame( 2, $first['bounds']['next_before_id'] );
		self::assertSame( array( 1 ), array_column( $next['items'], 'id' ) );
	}

	public function test_audit_window_advances_past_hidden_rows_without_exposing_the_internal_cursor(): void {
		$cursors = array();
		$window  = MediaAuditWindow::scan(
			0,
			static function ( int $cursor ) use ( &$cursors ): array {
				$cursors[] = $cursor;
				$ids       = $cursor ? array( 1 ) : range( 2, 502 );
				return array_map( static fn ( int $id ): \WP_Post => new \WP_Post( array( 'ID' => $id ) ), $ids );
			},
			static fn ( \WP_Post $post ): bool => 2 !== $post->ID
		);
		self::assertSame( array( 0, 2 ), $cursors );
		self::assertTrue( $window['has_more'] );
		self::assertSame( 3, $window['next_before_id'] );
		self::assertCount( 500, $window['items'] );
	}

	public function test_audit_stops_when_query_does_not_advance(): void {
		for ( $id = 502; $id >= 1; --$id ) {
			$this->attachment( $id, 'Image ' . $id, 0, 'image/jpeg', 'Alt ' . $id );
		}
		$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = array( 500 );

		$first = ( new MediaAbilities() )->audit_usage( array( 'content_scan_limit' => 0 ) );
		$next  = ( new MediaAbilities() )->audit_usage(
			array(
				'before_id'          => $first['bounds']['next_before_id'],
				'content_scan_limit' => 0,
			)
		);

		self::assertNotContains( 500, array_column( $first['items'], 'id' ) );
		self::assertNull( $first['bounds']['has_more'] );
		self::assertNotContains( 500, array_column( $next['items'], 'id' ) );
	}

	public function test_media_audit_tool_is_registered_in_media_operations(): void {
		$registry = new AbilitiesRegistry();

		self::assertArrayHasKey( 'media.audit_usage', $registry->definitions() );
		self::assertSame( 'media.audit_usage', $registry->internal_id( 'media_audit_usage' ) );

		$operations = ( new McpToolAvailability() )->operations_manifest_for_user( 7, $registry );

		self::assertSame( 'media_audit_usage', $operations['media']['audit_usage']['tool'] );
		self::assertTrue( $operations['media']['audit_usage']['available'] );
	}

	public function test_image_data_rejects_oversized_base64_before_decoding(): void {
		$GLOBALS['aculect_ai_companion_test_filter_callbacks']['aculect_ai_companion_media_upload_max_bytes'] = static fn (): int => 1024;

		$result = ( new MediaAbilities() )->upload_image_data(
			array(
				'mime_type'   => 'image/png',
				'data_base64' => str_repeat( 'A', 1500 ),
				'dry_run'     => true,
			)
		);

		self::assertSame( 'file_too_large', $result['error'] ?? '' );
	}

	public function test_image_data_accepts_standard_line_wrapped_base64_within_limit(): void {
		$GLOBALS['aculect_ai_companion_test_filter_callbacks']['aculect_ai_companion_media_upload_max_bytes'] = static fn (): int => 100000;
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Unit test fixture for line-wrapped image data.
		$encoded = chunk_split( base64_encode( str_repeat( 'x', 100000 ) ), 76, "\r\n" );

		$result = ( new MediaAbilities() )->upload_image_data(
			array(
				'mime_type'   => 'image/png',
				'data_base64' => $encoded,
				'dry_run'     => true,
			)
		);

		self::assertSame( 'preview', $result['status'] ?? '' );
		$changes = array_column( $result['changes'] ?? array(), null, 'field' );
		self::assertSame( 100000, $changes['bytes']['to'] ?? null );
	}

	private function post( int $id, string $type, string $status, string $title, string $content ): void {
		$GLOBALS['aculect_ai_companion_test_posts'][ $id ] = new \WP_Post(
			array(
				'ID'           => $id,
				'post_type'    => $type,
				'post_status'  => $status,
				'post_title'   => $title,
				'post_content' => $content,
			)
		);
	}

	private function attachment( int $id, string $title, int $parent, string $mime_type, string $alt, string $caption = '', string $description = '', int $width = 0, int $height = 0 ): void {
		$GLOBALS['aculect_ai_companion_test_posts'][ $id ] = new \WP_Post(
			array(
				'ID'             => $id,
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_title'     => $title,
				'post_excerpt'   => $caption,
				'post_content'   => $description,
				'post_parent'    => $parent,
				'post_mime_type' => $mime_type,
			)
		);

		$GLOBALS['aculect_ai_companion_test_post_meta'][ $id ] = array(
			'_wp_attachment_image_alt' => $alt,
			'_source_url'              => 'https://example.com/uploads/image-' . $id . '.jpg',
		);

		if ( $width > 0 && $height > 0 ) {
			$GLOBALS['aculect_ai_companion_test_post_meta'][ $id ]['_wp_attachment_metadata'] = array(
				'width'  => $width,
				'height' => $height,
			);
		}
	}
}
