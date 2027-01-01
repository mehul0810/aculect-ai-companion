<?php

declare(strict_types=1);

namespace Aculect\AICompanion\Admin;

/** Shared shell styling; the actor-only approval view must not load settings scripts. */
final class SettingsStyles {

	private const HANDLE = 'aculect-ai-companion-settings-style';

	/**
	 * Enqueue the generated stylesheet for the current reading direction.
	 *
	 * @param string $version Build hash or plugin version for the script-free queue.
	 */
	public static function enqueue( string $version ): void {
		if ( ! file_exists( ACULECT_AI_COMPANION_PLUGIN_DIR . 'build/style-index.css' ) ) {
			return;
		}
		wp_enqueue_style( self::HANDLE, ACULECT_AI_COMPANION_PLUGIN_URL . 'build/style-index.css', array( 'wp-components' ), $version );
		wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
	}
}
