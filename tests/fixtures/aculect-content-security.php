<?php
if ( ! function_exists( 'is_post_type_viewable' ) ) {
	function is_post_type_viewable( WP_Post_Type $type ): bool { return $type->public; }
}
if ( ! function_exists( 'post_password_required' ) ) {
	function post_password_required( WP_Post|int|null $post = null ): bool {
		return $post instanceof WP_Post && '' !== $post->post_password;
	}
}
