<?php
/**
 * In-memory comment records for the isolated visibility tests.
 *
 * @package Aculect_AI_Companion
 */

require_once __DIR__ . '/class-wp-comment.php';

function get_comment( int|WP_Comment $id ): ?WP_Comment {
	return $id instanceof WP_Comment ? $id : ( $GLOBALS['aculect_ai_companion_test_comments'][ $id ] ?? null );
}

function wp_insert_comment( array $fields ): int {
	$ids = array_keys( $GLOBALS['aculect_ai_companion_test_comments'] ?? array() );
	$id  = $ids ? max( $ids ) + 1 : 1;
	$GLOBALS['aculect_ai_companion_test_comments'][ $id ] = new WP_Comment( array( 'comment_ID' => $id ) + $fields );
	return $id;
}

function wp_update_comment( array $fields ): int|false {
	$id      = (int) $fields['comment_ID'];
	$comment = get_comment( $id );
	if ( ! $comment ) {
		return false;
	}
	$GLOBALS['aculect_ai_companion_test_comments'][ $id ] = new WP_Comment( $fields + (array) $comment );
	return 1;
}

function wp_set_comment_status( int $id, string $status ): bool {
	$approved = match ( $status ) {
		'approve' => '1',
		'hold'    => '0',
		default   => $status,
	};
	return false !== wp_update_comment(
		array(
			'comment_ID'       => $id,
			'comment_approved' => $approved,
		)
	);
}

function wp_get_comment_status( int|WP_Comment $comment ): string|false {
	$status = get_comment( $comment )?->comment_approved;
	return match ( $status ) {
		'1'     => 'approved',
		'0'     => 'unapproved',
		default => $status ?? false,
	};
}

function get_comment_link( WP_Comment $comment ): string {
	return 'https://example.test/#comment-' . $comment->comment_ID;
}

function sanitize_email( string $email ): string {
	return filter_var( $email, FILTER_VALIDATE_EMAIL ) ? $email : '';
}
