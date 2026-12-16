<?php
/**
 * Synthetic comment for visibility tests.
 *
 * @package Aculect_AI_Companion
 */
class WP_Comment {
	public int $comment_ID              = 0;
	public int $comment_post_ID         = 0;
	public int $comment_parent          = 0;
	public int $comment_karma           = 0;
	public int $user_id                 = 0;
	public string $comment_author       = '';
	public string $comment_author_url   = '';
	public string $comment_author_email = '';
	public string $comment_content      = '';
	public string $comment_date_gmt     = '';
	public string $comment_type         = 'comment';
	public string $comment_approved     = '1';

	public function __construct( array $fields ) {
		foreach ( $fields as $key => $value ) {
			if ( property_exists( $this, $key ) ) {
				$this->{$key} = $value;
			}
		}
	}
}
