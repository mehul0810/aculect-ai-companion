<?php
/**
 * Conservative provenance checks for WordPress abilities.
 *
 * @package Aculect\AICompanion\Connectors\MCP
 */

declare(strict_types=1);

namespace Aculect\AICompanion\Connectors\MCP;

/** Classifies native Core without trusting provider-controlled metadata. */
final class WordPressAbilitySource {

	/** Core abilities already present before WordPress 7.2. */
	private const DEFAULT_CORE_IDS = array(
		'core/get-site-info',
		'core/get-user-info',
		'core/get-environment-info',
	);

	/** Existing Core defaults that moved from callbacks to declarative capabilities in 7.2. */
	private const DECLARATIVE_CORE_DEFAULTS = array(
		'core/get-site-info'        => 'manage_options',
		'core/get-environment-info' => 'view_site_health_checks',
	);

	/**
	 * Core exposes declarative capabilities but no callback getter.
	 * If that internal contract changes, fail closed to administrator opt-in.
	 *
	 * @param object $ability Registered ability.
	 */
	public function is_core( object $ability ): bool {
		if ( 'WP_Ability' !== get_class( $ability ) || ! defined( 'ABSPATH' ) || ! defined( 'WPINC' ) ) {
			return false;
		}
		try {
			$id = $ability->get_name();
			if ( ! str_starts_with( $id, 'core/' ) ) {
				return false;
			}
			$root = realpath( ABSPATH . WPINC );
			if ( false === $root ) {
				return false;
			}
			$execute = $this->callback_path( $ability, 'execute_callback' );
			if ( ! $this->is_core_path( $execute, $root ) ) {
				return false;
			}

			$permission = $this->callback( $ability, 'permission_callback' );
			if ( is_callable( $permission ) ) {
				return $this->is_core_path( $this->callable_path( $permission ), $root );
			}

			// Preserve only the previously enabled built-ins, not new Core abilities.
			return null === $permission
				&& $root . '/abilities.php' === $execute
				&& isset( self::DECLARATIVE_CORE_DEFAULTS[ $id ] )
				&& method_exists( $ability, 'get_required_capabilities' )
				&& array( self::DECLARATIVE_CORE_DEFAULTS[ $id ] ) === $ability->get_required_capabilities();
		} catch ( \Throwable $error ) {
			return false;
		}
	}

	/**
	 * Check the default catalog without expanding it when Core adds abilities.
	 *
	 * @param object $ability Registered ability.
	 */
	public function is_default_core( object $ability ): bool {
		return $ability instanceof \WP_Ability && $this->is_core( $ability ) && $this->is_core_default_id( $ability->get_name() );
	}

	/**
	 * Check whether an already provenance-verified Core ID belongs to the legacy catalog.
	 *
	 * @param string $id Verified ability ID.
	 */
	public function is_core_default_id( string $id ): bool {
		return in_array( $id, self::DEFAULT_CORE_IDS, true );
	}

	/**
	 * Read a callback from the verified native ability class.
	 *
	 * @param object $ability Registered ability.
	 * @param string $field   Native callback field.
	 */
	private function callback( object $ability, string $field ): mixed {
		return ( new \ReflectionProperty( $ability, $field ) )->getValue( $ability );
	}

	/**
	 * Resolve the on-disk definition of a native callback.
	 *
	 * @param object $ability Registered ability.
	 * @param string $field   Native callback field.
	 */
	private function callback_path( object $ability, string $field ): string|false {
		$callback = $this->callback( $ability, $field );
		return is_callable( $callback ) ? $this->callable_path( $callback ) : false;
	}

	/**
	 * Resolve a callable's real file, rejecting built-ins and unverifiable paths.
	 *
	 * @param callable $callback Callback being inspected.
	 */
	private function callable_path( callable $callback ): string|false {
		$file = ( new \ReflectionFunction( \Closure::fromCallable( $callback ) ) )->getFileName();
		return is_string( $file ) ? realpath( $file ) : false;
	}

	/**
	 * Apply the existing Core callback path allowlist.
	 *
	 * @param string|false $path Resolved callback path.
	 * @param string       $root Resolved Core includes directory.
	 */
	private function is_core_path( string|false $path, string $root ): bool {
		return false !== $path && ( $root . '/abilities.php' === $path || str_starts_with( $path, $root . '/abilities/' ) );
	}

	/**
	 * Return a namespace label, not a verified plugin brand.
	 *
	 * @param string $id Registered ID.
	 */
	public function provider( string $id ): string {
		return explode( '/', $id, 2 )[0];
	}
}
