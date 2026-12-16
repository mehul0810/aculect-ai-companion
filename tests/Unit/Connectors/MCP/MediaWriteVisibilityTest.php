<?php
/**
 * Media visibility before previews and mutations and on completed write receipts.
 *
 * @package Aculect\AICompanion
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Tests\Unit\Connectors\MCP;

use Aculect\AICompanion\Connectors\MCP\AbilityExecutionGateway;
use Aculect\AICompanion\Connectors\MCP\AbilityExecutionRequest;
use Aculect\AICompanion\Connectors\MCP\MediaAbilities;
use Aculect\AICompanion\Connectors\MCP\ToolSafety;
use Aculect\AICompanion\Connectors\OAuth\ConnectionAccessLevel;
use Aculect\AICompanion\Tests\Support\InMemoryExecutionClaimStore;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState( false )]
final class MediaWriteVisibilityTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		require_once dirname( __DIR__, 3 ) . '/fixtures/media-expected-state-stubs.php';
		$GLOBALS['aculect_ai_companion_test_posts']     = array(
			11 => new \WP_Post( array( 'ID' => 11 ) ),
			12 => new \WP_Post( array( 'ID' => 12 ) ),
			81 => new \WP_Post(
				array(
					'ID'          => 81,
					'post_type'   => 'attachment',
					'post_status' => 'inherit',
					'post_title'  => 'Original image',
					'post_parent' => 11,
				)
			),
		);
		$GLOBALS['aculect_ai_companion_test_post_meta'] = array(
			81 => array( '_wp_attachment_image_alt' => 'Original alt' ),
		);
	}

	public function test_upload_parent_is_checked_before_processing_either_payload(): void {
		$media                        = new MediaAbilities();
		get_post( 12 )->post_password = 'synthetic';
		foreach ( array( 12, 81, 999 ) as $parent ) {
			foreach ( array( true, false ) as $preview ) {
				$args = array(
					'post_id' => $parent,
					'dry_run' => $preview,
				);
				self::assertSame( 'forbidden', $media->upload_media( $args )['error'] );
				self::assertSame( 'forbidden', $media->upload_image_data( $args )['error'] );
			}
		}
		self::assertSame( 'invalid_url', $media->upload_media( array( 'post_id' => 11 ) )['error'] );
		self::assertSame( 'invalid_url', $media->upload_media( array() )['error'] );
	}

	public function test_unreadable_current_parent_blocks_previews_and_writes_including_detach(): void {
		require_once dirname( __DIR__, 3 ) . '/fixtures/safe-media-trash-stubs.php';
		define( 'EMPTY_TRASH_DAYS', 30 );
		$GLOBALS['safe_media_trash_calls'] = 0;
		get_post( 11 )->post_password      = 'synthetic';
		$this->assert_update_denied( 0, 'forbidden' );
		$media = new MediaAbilities();
		foreach ( array( true, false ) as $preview ) {
			$args = array(
				'id'      => 81,
				'dry_run' => $preview,
			);
			self::assertSame( 'forbidden', $media->rename_media_file( $args + array( 'filename' => 'new.jpg' ) )['error'] );
			self::assertSame( 'forbidden', $media->delete_media( $args )['error'] );
		}
		self::assertSame( 0, $GLOBALS['safe_media_trash_calls'] );
	}

	public function test_attachment_visibility_and_native_edit_permissions_remain_required(): void {
		$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = array( 81 );
		$this->assert_update_denied( 12, 'forbidden' );
		$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = array();
		$GLOBALS['aculect_ai_companion_test_denied_caps']     = array( 'edit_post' );
		$this->assert_update_denied( 12, 'forbidden' );
	}

	public function test_proposed_relationship_requires_readable_editable_parent_and_visible_attachment(): void {
		$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = array( 12 );
		$this->assert_update_denied( 12, 'invalid_parent' );
		$GLOBALS['aculect_ai_companion_test_denied_post_ids']     = array();
		$GLOBALS['aculect_ai_companion_test_capability_callback'] = static fn ( string $cap, array $args ): bool => 'edit_post' !== $cap || 12 !== ( $args[0] ?? 0 );
		$this->assert_update_denied( 12, 'invalid_parent' );
		$GLOBALS['aculect_ai_companion_test_capability_callback'] = null;
		$GLOBALS['aculect_ai_companion_test_filter_callbacks']['aculect_ai_companion_can_view_content'] = static fn ( bool $visible, \WP_Post $post ): bool => $visible && 12 !== $post->post_parent;
		$this->assert_update_denied( 12, 'invalid_parent' );
	}

	public function test_authorized_preview_and_update_preserve_fields_state_and_detach(): void {
		$media   = new MediaAbilities();
		$args    = array(
			'id'             => 81,
			'post_id'        => 12,
			'title'          => 'New image',
			'alt_text'       => 'New alt',
			'expected_state' => $media->get_media( 81 )['expected_state'],
		);
		$preview = $media->update_media( $args + array( 'dry_run' => true ) );
		self::assertSame( 'preview', $preview['status'] );
		self::assertSame( array( 'Original image', 11, 'Original alt' ), array_column( $preview['changes'], 'from' ) );
		self::assertSame( 11, get_post( 81 )->post_parent );
		$saved = $media->update_media( $args );
		self::assertSame( 'New image', $saved['title'] );
		self::assertSame( 'New alt', $saved['alt_text'] );
		self::assertSame( 12, get_post( 81 )->post_parent );
		self::assertNotSame( $args['expected_state'], $saved['expected_state'] );
		self::assertSame( $media->get_media( 81 ), $saved );
		$detached = $media->update_media(
			array(
				'id'      => 81,
				'post_id' => 0,
			)
		);
		self::assertSame( 0, get_post( 81 )->post_parent );
		self::assertSame( $media->get_media( 81 ), $detached );
	}

	public function test_current_visibility_is_rechecked_before_legacy_write_without_state_token(): void {
		$GLOBALS['aculect_ai_companion_test_filter_callbacks']['aculect_ai_companion_can_view_content'] = static function ( bool $visible, \WP_Post $post ): bool {
			if ( 11 === $post->ID ) {
				$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = array( 81 );
			}
			return $visible;
		};
		$result = ( new MediaAbilities() )->update_media(
			array(
				'id'       => 81,
				'title'    => 'New image',
				'alt_text' => 'New alt',
			)
		);
		self::assertSame( 'forbidden', $result['error'] );
		self::assertSame( 'Original image', get_post( 81 )->post_title );
		self::assertSame( 'Original alt', get_post_meta( 81, '_wp_attachment_image_alt', true ) );
	}

	public function test_post_save_visibility_loss_completes_claim_with_only_an_id_receipt(): void {
		$GLOBALS['aculect_ai_companion_test_current_user_id'] = 1;
		$GLOBALS['aculect_ai_companion_test_users']           = array(
			1 => (object) array(
				'ID'           => 1,
				'roles'        => array( 'administrator' ),
				'display_name' => 'Media Editor',
				'user_login'   => 'media_editor',
			),
		);
		$GLOBALS['aculect_ai_companion_test_filter_callbacks']['aculect_ai_companion_can_view_content'] = static fn ( bool $visible, \WP_Post $post ): bool => $visible && 'New image' !== $post->post_title;
		$gateway = new AbilityExecutionGateway( null, null, null, new ToolSafety( new InMemoryExecutionClaimStore() ) );
		$request = new AbilityExecutionRequest(
			array(
				'name'      => 'media_update_item',
				'arguments' => array(
					'id'              => 81,
					'title'           => 'New image',
					'idempotency_key' => 'media-save-once',
				),
			),
			array(
				'user_id'                  => 1,
				'client_id'                => 'media-gateway-test',
				'provider'                 => 'chatgpt',
				'scopes'                   => array( 'content:read', 'content:draft' ),
				'profile'                  => 'full_access',
				'access_level'             => ConnectionAccessLevel::WRITE,
				'write_permission_enabled' => true,
			)
		);
		$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = array( 11 );
		self::assertSame( 'forbidden', $gateway->execute( $request )->data['result']['error'] );
		self::assertSame( 'Original image', get_post( 81 )->post_title );

		// A pre-save denial releases the claim; a completed write must retain it.
		$GLOBALS['aculect_ai_companion_test_denied_post_ids'] = array();
		$saved = $gateway->execute( $request )->data['result'];
		self::assertSame( 'New image', get_post( 81 )->post_title );
		self::assertSame( 'forbidden', ( new MediaAbilities() )->get_media( 81 )['error'] );
		self::assertSame(
			array( 'id' => 81 ),
			array_diff_key( $saved, array_flip( array( 'confirmation_required', 'confirmation_policy', 'write_permission_enabled', 'access_level' ) ) )
		);
		get_post( 81 )->post_title = 'Later edit';
		$replay                    = $gateway->execute( $request )->data['result'];
		self::assertSame( $saved + array( 'replayed' => true ), $replay );
		self::assertSame( 'Later edit', get_post( 81 )->post_title );
	}

	/**
	 * Verify a denied relationship never returns a field diff or mutates either store.
	 *
	 * @param int    $parent Requested parent.
	 * @param string $error Expected denial code.
	 */
	private function assert_update_denied( int $parent, string $error ): void {
		foreach ( array( true, false ) as $preview ) {
			$result = ( new MediaAbilities() )->update_media(
				array(
					'id'       => 81,
					'post_id'  => $parent,
					'title'    => 'New image',
					'alt_text' => 'New alt',
					'dry_run'  => $preview,
				)
			);
			self::assertSame( $error, $result['error'] );
			self::assertSame( array( 'error', 'message' ), array_keys( $result ) );
			self::assertStringNotContainsString( 'Original', $result['message'] );
			self::assertSame( 11, get_post( 81 )->post_parent );
			self::assertSame( 'Original image', get_post( 81 )->post_title );
			self::assertSame( 'Original alt', get_post_meta( 81, '_wp_attachment_image_alt', true ) );
		}
	}
}
