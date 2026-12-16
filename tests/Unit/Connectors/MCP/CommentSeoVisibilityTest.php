<?php
/**
 * Comment and SEO write visibility regressions.
 *
 * @package Aculect_AI_Companion
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Tests\Unit\Connectors\MCP;

use Aculect\AICompanion\Connectors\MCP\CommentAbilities;
use Aculect\AICompanion\Connectors\MCP\SeoAbilities;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState( false )]
final class CommentSeoVisibilityTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		require_once dirname( __DIR__, 3 ) . '/fixtures/comment-visibility-stubs.php';

		$GLOBALS['aculect_ai_companion_test_options']   = array( 'active_plugins' => array( 'wordpress-seo/wp-seo.php' ) );
		$GLOBALS['aculect_ai_companion_test_posts']     = array(
			10 => new \WP_Post(
				array(
					'ID'            => 10,
					'post_password' => 'synthetic',
				)
			),
			20 => new \WP_Post( array( 'ID' => 20 ) ),
		);
		$GLOBALS['aculect_ai_companion_test_post_meta'] = array(
			10 => array(
				'_yoast_wpseo_title'    => 'Old title',
				'_yoast_wpseo_metadesc' => 'Stored description',
			),
		);
		$GLOBALS['aculect_ai_companion_test_comments']  = array(
			1 => new \WP_Comment(
				array(
					'comment_ID'      => 1,
					'comment_post_ID' => 10,
					'comment_content' => 'Hidden comment',
				)
			),
			2 => new \WP_Comment(
				array(
					'comment_ID'      => 2,
					'comment_post_ID' => 20,
					'comment_content' => 'Visible comment',
				)
			),
		);
	}

	public function test_comment_creation_discloses_only_readable_results_and_keeps_reply_checks(): void {
		$service = new CommentAbilities();
		$args    = array(
			'post_id' => 10,
			'content' => 'New comment',
		);
		self::assertSame( 'forbidden', $service->create_comment( $args + array( 'parent_id' => 1 ) )['error'] );
		self::assertTrue( $service->create_comment( $args + array( 'dry_run' => true ) )['dry_run'] );
		self::assertCount( 2, $GLOBALS['aculect_ai_companion_test_comments'] );

		$result = $service->create_comment( $args );
		self::assertSame( array( 'id' ), array_keys( $result ) );
		self::assertSame( 'New comment', get_comment( $result['id'] )->comment_content );

		$args['post_id'] = 20;
		$result          = $service->create_comment( $args + array( 'parent_id' => 2 ) );
		self::assertSame( 'New comment', $result['content'] );
		self::assertSame( 2, $result['parent'] );
	}

	public function test_comment_update_hides_previous_content_and_status_but_still_writes(): void {
		$service = new CommentAbilities();
		$args    = array(
			'id'      => 1,
			'content' => 'New content',
		);
		$preview = $service->update_comment( $args + array( 'dry_run' => true ) );
		$this->assert_hidden_change( $preview, 'content', 'New content' );

		$args['status'] = 'trash';
		$preview        = $service->update_comment( $args + array( 'dry_run' => true ) );
		$this->assert_hidden_change( $preview, 'content', 'New content' );
		$this->assert_hidden_change( $preview, 'status', 'trash' );
		self::assertSame( 'Hidden comment', get_comment( 1 )->comment_content );
		self::assertSame( 'approved', wp_get_comment_status( 1 ) );
		self::assertNotEmpty( $preview['warnings'] );

		$result = $service->update_comment( $args );
		self::assertSame( array( 'id', 'recovery' ), array_keys( $result ) );
		self::assertSame( 'trash', $result['recovery']['type'] );
		self::assertSame( 'New content', get_comment( 1 )->comment_content );
		self::assertSame( 'trash', wp_get_comment_status( 1 ) );
		self::assertSame( array( 'id' => 1 ), $service->update_comment( array( 'id' => 1 ) ) );
	}

	public function test_visible_comment_update_keeps_changes_and_result(): void {
		$service = new CommentAbilities();
		$args    = array(
			'id'      => 2,
			'content' => 'Revised',
			'status'  => 'hold',
		);
		$preview = $service->update_comment( $args + array( 'dry_run' => true ) );
		self::assertSame( array( 'Visible comment', 'approved' ), array_column( $preview['changes'], 'from' ) );
		self::assertSame( 'Visible comment', $preview['diff']['fields'][0]['before']['value']['summary'] );

		$result = $service->update_comment( $args );
		self::assertSame( 'Revised', $result['content'] );
		self::assertSame( 'unapproved', $result['status'] );
	}

	public function test_moderator_can_change_status_without_post_read_or_edit_access(): void {
		$GLOBALS['aculect_ai_companion_test_denied_caps']     = array( 'edit_post', 'edit_comment' );
		$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = array( 20 );
		$service = new CommentAbilities();
		$args    = array(
			'id'     => 2,
			'status' => 'hold',
		);
		$this->assert_hidden_change( $service->update_comment( $args + array( 'dry_run' => true ) ), 'status', 'hold' );
		self::assertSame( array( 'id' => 2 ), $service->update_comment( $args ) );
		self::assertSame( 'unapproved', wp_get_comment_status( 2 ) );
	}

	public function test_bulk_moderation_checks_each_comment_independently(): void {
		$service = new CommentAbilities();
		$args    = array(
			'ids'    => array( 1, 2 ),
			'status' => 'spam',
		);
		$preview = $service->bulk_update_comments( $args + array( 'dry_run' => true ) );
		$this->assert_hidden_change( $preview, 'comments.1.status', 'spam' );
		self::assertSame( 'approved', $preview['changes'][1]['from'] );
		self::assertSame( 'approved', $preview['diff']['fields'][1]['before']['value'] );
		self::assertSame( 'approved', wp_get_comment_status( 1 ) );
		self::assertSame( 'approved', wp_get_comment_status( 2 ) );

		$result = $service->bulk_update_comments( $args );
		self::assertSame( 2, $result['total'] );
		self::assertSame( array( 'id' => 1 ), $result['items'][0] );
		self::assertSame( 'spam', wp_get_comment_status( 1 ) );
		self::assertSame( 'Visible comment', $result['items'][1]['content'] );
		self::assertSame( 'spam', $result['items'][1]['status'] );
	}

	public function test_seo_hides_previous_and_unmodified_fields_until_readable(): void {
		$service = new SeoAbilities();
		$args    = array(
			'id'         => 10,
			'meta_title' => 'New title',
		);
		$preview = $service->update_seo( $args + array( 'dry_run' => true ) );
		$this->assert_hidden_change( $preview, '_yoast_wpseo_title', 'New title', 'meta_title' );
		self::assertSame( 'content', $preview['target']['type'] );
		self::assertSame( 'Old title', get_post_meta( 10, '_yoast_wpseo_title', true ) );
		self::assertSame(
			array(
				'post_id' => 10,
				'plugin'  => 'yoast',
			),
			$service->update_seo( $args )
		);
		self::assertSame( 'New title', get_post_meta( 10, '_yoast_wpseo_title', true ) );

		$GLOBALS['aculect_ai_companion_test_posts'][10]->post_password = '';
		$args['meta_title'] = 'Visible title';
		$preview            = $service->update_seo( $args + array( 'dry_run' => true ) );
		self::assertSame( 'New title', $preview['changes'][0]['from'] );
		self::assertSame( 'New title', $preview['diff']['fields'][0]['before']['value'] );
		$result = $service->update_seo( $args );
		self::assertSame( 'Visible title', $result['fields']['meta_title'] );
		self::assertSame( 'Stored description', $result['fields']['meta_description'] );
	}

	public function test_denied_writers_cannot_modify_records(): void {
		$GLOBALS['aculect_ai_companion_test_denied_caps'] = array( 'edit_post', 'edit_comment', 'moderate_comments' );
		$service = new CommentAbilities();
		$args    = array(
			'id'      => 2,
			'status'  => 'spam',
			'content' => 'New content',
		);
		self::assertSame( 'forbidden', $service->update_comment( $args )['error'] );
		self::assertSame( 'forbidden', $service->bulk_update_comments( $args + array( 'ids' => array( 2 ) ) )['error'] );
		self::assertSame( 'forbidden', $service->create_comment( $args + array( 'post_id' => 20 ) )['error'] );
		self::assertSame( 'Visible comment', get_comment( 2 )->comment_content );
		self::assertSame( 'approved', wp_get_comment_status( 2 ) );
		self::assertCount( 2, $GLOBALS['aculect_ai_companion_test_comments'] );

		$seo = ( new SeoAbilities() )->update_seo(
			array(
				'id'         => 10,
				'meta_title' => 'New title',
			)
		);
		self::assertSame( 'forbidden', $seo['error'] );
		self::assertSame( 'Old title', get_post_meta( 10, '_yoast_wpseo_title', true ) );
	}

	/**
	 * Verify neither representation exposes previous values or equality.
	 *
	 * @param array<string, mixed> $preview   Preview response.
	 * @param string               $field     Storage field name.
	 * @param string               $proposed  Proposed value.
	 * @param string|null          $diff_key  Public name when distinct.
	 */
	private function assert_hidden_change( array $preview, string $field, string $proposed, ?string $diff_key = null ): void {
		$changes = array_column( $preview['changes'], null, 'field' );
		$diff    = array_column( $preview['diff']['fields'], null, 'field' )[ $diff_key ?? $field ];
		self::assertNull( $changes[ $field ]['from'] );
		self::assertSame( $proposed, $changes[ $field ]['to'] );
		self::assertFalse( $diff['before']['available'] );
		self::assertSame( 'not_readable', $diff['before']['reason'] );
		self::assertArrayNotHasKey( 'value', $diff['before'] );
		self::assertNull( $diff['changed'] );
	}
}
