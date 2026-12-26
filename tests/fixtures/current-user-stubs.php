<?php
if ( ! class_exists( 'WP_User' ) ) {
	/**
	 * Minimal WordPress user object used by unit tests.
	 */
	class WP_User {
		public int $ID              = 0;
		public string $display_name = '';
		public string $user_login   = '';
		public string $user_email   = '';
		/**
		 * User roles.
		 *
		 * @var list<string>
		 */
		public array $roles = array();

		/**
		 * Create a synthetic user.
		 *
		 * @param array<string, mixed> $data User fields.
		 */
		public function __construct( array $data = array() ) {
			$this->ID           = absint( $data['ID'] ?? 0 );
			$this->display_name = (string) ( $data['display_name'] ?? '' );
			$this->user_login   = (string) ( $data['user_login'] ?? '' );
			$this->user_email   = (string) ( $data['user_email'] ?? '' );
			$this->roles        = array_values( array_map( 'strval', (array) ( $data['roles'] ?? array() ) ) );
		}
	}
}
