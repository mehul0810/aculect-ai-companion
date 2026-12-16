<?php
/**
 * Request-time access policy for live and indexed editorial content.
 *
 * @package Aculect\AICompanion\Connectors\MCP
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Connectors\MCP;

/**
 * A stored index row may include unfiltered text or markup. Never use it
 * as proof that the current user can see the underlying WordPress record.
 */
final class ContentIntelligenceAccess {

	/**
	 * Check the current user's editorial access to the current post.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function can_read( int $post_id ): bool {
		$post = $post_id > 0 ? get_post( $post_id ) : null;

		return $post instanceof \WP_Post && self::can_read_content( $post );
	}

	/**
	 * Authorize raw editorial data or protected editorial metadata.
	 *
	 * @param \WP_Post $post Existing post.
	 */
	public static function can_read_content( \WP_Post $post ): bool {
		if ( 'attachment' === $post->post_type ) {
			return self::can_read_media( $post );
		}

		return self::viewable_type( $post->post_type ) && self::can_read_editorial_record( $post );
	}

	/**
	 * Authorize explicitly typed native editorial records as well as public posts.
	 *
	 * @param \WP_Post $post Existing post or a known native editor object.
	 */
	public static function can_read_editorial_record( \WP_Post $post ): bool {
		return $post->ID > 0 && current_user_can( 'read_post', $post->ID )
			&& current_user_can( 'edit_post', $post->ID ) && self::passes_visibility( $post );
	}

	/**
	 * Prevent an attachment from bypassing its parent's visibility. Keep the
	 * check bounded: attachments are never accepted as editorial parents.
	 *
	 * @param \WP_Post $post Existing attachment.
	 */
	public static function can_read_media( \WP_Post $post ): bool {
		if ( 'attachment' !== $post->post_type || ! self::can_read_editorial_record( $post ) ) {
			return false;
		}

		return self::can_use_media_parent( (int) $post->post_parent );
	}

	/**
	 * Allow unattached media or a visible, editable editorial parent.
	 *
	 * @param int $parent_id Proposed or existing parent.
	 */
	public static function can_use_media_parent( int $parent_id ): bool {
		if ( 0 === $parent_id ) {
			return true;
		}

		$parent = get_post( $parent_id );

		return $parent instanceof \WP_Post && 'attachment' !== $parent->post_type && self::can_read_content( $parent );
	}

	/**
	 * Enforce password and installed visibility integrations without granting
	 * any capability. Integrations can deny, but cannot override core checks.
	 *
	 * @param \WP_Post $post Existing post.
	 */
	public static function passes_visibility( \WP_Post $post ): bool {
		return ! post_password_required( $post )
			&& ( ! function_exists( 'members_can_current_user_view_post' ) || (bool) members_can_current_user_view_post( $post->ID ) )
			&& true === apply_filters( 'aculect_ai_companion_can_view_content', true, $post, get_current_user_id() );
	}

	/**
	 * Exclude internal records, even when stored as published posts.
	 *
	 * @param string $name Registered post type.
	 */
	public static function viewable_type( string $name ): bool {
		$type = get_post_type_object( $name );

		return $type instanceof \WP_Post_Type && is_post_type_viewable( $type );
	}

	/**
	 * Apply front-end content filters with the intended post in scope.
	 *
	 * @param \WP_Post $record Post to render.
	 */
	public static function rendered_content( \WP_Post $record ): string {
		// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- Scope context for content filters and restore it even if a callback throws.
		$previous        = $GLOBALS['post'] ?? null;
		$GLOBALS['post'] = $record;
		try {
			return (string) apply_filters( 'the_content', $record->post_content );
		} finally {
			if ( null === $previous ) {
				unset( $GLOBALS['post'] );
			} else {
				$GLOBALS['post'] = $previous;
			}
		}
		// phpcs:enable WordPress.WP.GlobalVariablesOverride.Prohibited
	}
}
