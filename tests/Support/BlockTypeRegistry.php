<?php

declare(strict_types=1);

if ( ! class_exists( 'WP_Block_Type_Registry' ) ) {
	/**
	 * Minimal block type registry test double.
	 */
	class WP_Block_Type_Registry {

		private static ?self $instance = null;

		public int $inventory_reads = 0;

		/**
		 * Return the singleton registry.
		 */
		public static function get_instance(): self {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		/**
		 * Register a test block.
		 *
		 * @param string              $name Block name.
		 * @param array<string,mixed> $args Block metadata.
		 */
		public function register( string $name, array|object $args = array() ): object {
			$block       = is_object( $args ) ? $args : (object) $args;
			$block->name = $name;

			$GLOBALS['aculect_ai_companion_test_blocks'][ $name ] = $block;

			return $block;
		}

		/**
		 * Return all registered test blocks.
		 *
		 * @return array<string, object>
		 */
		public function get_all_registered(): array {
			++$this->inventory_reads;
			return $GLOBALS['aculect_ai_companion_test_blocks'];
		}

		/**
		 * Return one registered test block.
		 */
		public function get_registered( string $name ): ?object {
			return $GLOBALS['aculect_ai_companion_test_blocks'][ $name ] ?? null;
		}

		/**
		 * Reset registered test blocks.
		 */
		public function unregister_all(): void {
			$this->inventory_reads = 0;
			$GLOBALS['aculect_ai_companion_test_blocks'] = array();
		}
	}
}
