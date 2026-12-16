<?php
/**
 * WordPress Abilities API contract smoke test.
 *
 * Run with WP-CLI inside a real WordPress environment. The unit suite uses
 * WordPress-light stubs and intentionally cannot prove registration lifecycle,
 * permission callbacks, or core schema handling.
 *
 * @package Aculect\AICompanion
 */

if ( ! function_exists( 'wp_get_abilities' ) ) {
	WP_CLI::log( 'SKIP: WordPress Abilities API is unavailable in this core version.' );
	exit( 0 );
}

$abilities = wp_get_abilities();
if ( ! is_array( $abilities ) ) {
	WP_CLI::error( 'wp_get_abilities() did not return an array.' );
}

$by_name = array();
foreach ( $abilities as $ability ) {
	if ( ! is_object( $ability ) || ! method_exists( $ability, 'get_name' ) ) {
		continue;
	}

	$name = $ability->get_name();
	if ( is_string( $name ) && '' !== $name ) {
		$by_name[ $name ] = $ability;
	}
}

$expected = array(
	'aculect-ai-companion/intelligence-site-get-context',
	'aculect-ai-companion/content-search-items',
	'aculect-ai-companion/plugin-incident-list',
);

foreach ( $expected as $name ) {
	if ( ! isset( $by_name[ $name ] ) ) {
		WP_CLI::error( 'Missing expected Aculect Ability: ' . $name );
	}

	$ability = $by_name[ $name ];
	foreach ( array( 'get_input_schema', 'get_output_schema', 'get_meta', 'check_permissions', 'execute' ) as $method ) {
		if ( ! method_exists( $ability, $method ) ) {
			WP_CLI::error( sprintf( '%s is missing native method %s().', $name, $method ) );
		}
	}

	$input_schema  = $ability->get_input_schema();
	$output_schema = $ability->get_output_schema();
	$meta          = $ability->get_meta();
	if ( ! is_array( $input_schema ) || 'object' !== ( $input_schema['type'] ?? null ) || false !== ( $input_schema['additionalProperties'] ?? null ) ) {
		WP_CLI::error( $name . ' has an invalid or open input schema.' );
	}
	if ( ! is_array( $output_schema ) || 'object' !== ( $output_schema['type'] ?? null ) ) {
		WP_CLI::error( $name . ' has an invalid output schema.' );
	}
	if ( ! is_array( $meta ) || true !== ( $meta['public'] ?? $meta['show_in_rest'] ?? false ) ) {
		WP_CLI::error( $name . ' is not explicitly public.' );
	}

	try {
		$permission = $ability->check_permissions( array() );
	} catch ( Throwable ) {
		WP_CLI::error( $name . ' permission callback failed safely.' );
	}
	if ( ! is_bool( $permission ) && ! is_wp_error( $permission ) ) {
		WP_CLI::error( $name . ' returned an invalid permission result.' );
	}
}

$source  = new \Aculect\AICompanion\Connectors\MCP\WordPressAbilitySource();
$policy  = new \Aculect\AICompanion\Connectors\MCP\WordPressAbilitiesPolicy();
$managed = array_column( $policy->public_definitions(), 'id' );
foreach ( array( 'core/get-site-info', 'core/get-environment-info' ) as $core_id ) {
	if ( ! isset( $by_name[ $core_id ] ) ) {
		continue; // Native baseline varies across supported WordPress versions.
	}
	if ( ! $source->is_core( $by_name[ $core_id ] ) || ! $policy->is_allowed( $core_id ) || in_array( $core_id, $managed, true ) ) {
		WP_CLI::error( 'Native Core ability default or management classification failed: ' . $core_id );
	}
}
// 7.2's declarative capabilities must still be enforced by the native API.
$original_user = get_current_user_id();
wp_set_current_user( 0 );
try {
	foreach ( array( 'core/get-site-info', 'core/get-environment-info' ) as $core_id ) {
		$ability = $by_name[ $core_id ] ?? null;
		if ( null !== $ability && method_exists( $ability, 'get_required_capabilities' ) && $ability->get_required_capabilities() && true === $ability->check_permissions( array() ) ) {
			WP_CLI::error( 'Native Core ability accepted a user without required capabilities: ' . $core_id );
		}
	}
} finally {
	wp_set_current_user( $original_user );
}

// Newly registered Core tools must not become default-active through the compatibility shim.
foreach ( array( 'core/settings-get', 'core/users-query', 'core/content-query' ) as $core_id ) {
	if ( isset( $by_name[ $core_id ] ) && $policy->is_allowed( $core_id ) ) {
		WP_CLI::error( 'Unexpected default exposure of a new Core ability: ' . $core_id );
	}
}

if ( '7.2' === get_bloginfo( 'version' ) ) {
	foreach ( array( 'core/get-site-info', 'core/get-environment-info', 'core/get-user-info' ) as $core_id ) {
		if ( ! isset( $by_name[ $core_id ] ) || ! $policy->is_allowed( $core_id ) ) {
			WP_CLI::error( 'Missing WordPress 7.2 legacy Core default: ' . $core_id );
		}
	}
	foreach ( array( 'core/settings-get', 'core/users-query', 'core/content-query' ) as $core_id ) {
		if ( ! isset( $by_name[ $core_id ] ) ) {
			WP_CLI::error( 'Missing native WordPress 7.2 registration for the default-exposure check: ' . $core_id );
		}
	}
	$editor = new \Aculect\AICompanion\Connectors\MCP\EditorContentPolicy();
	$spacer = '<!-- wp:spacer {"height":"24px"} --><div style="height:24px" aria-hidden="true" class="wp-block-spacer"></div><!-- /wp:spacer -->';
	$extra  = str_replace( 'class="wp-block-spacer"', 'class="wp-block-spacer" proof-unknown="discarded"', $spacer );
	if ( ! $editor->valid( $spacer, true ) || $editor->valid( $extra, true ) ) {
		WP_CLI::error( 'Navigation spacer compatibility must allow attribute ordering only.' );
	}
}

WP_CLI::success( sprintf( 'Validated %d Aculect WordPress Abilities and native Core defaults.', count( $expected ) ) );
