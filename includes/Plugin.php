<?php
/**
 * Plugin bootstrap: registers all hooks.
 *
 * @package CodeThem\JuiceLinks
 */

declare(strict_types=1);

namespace CodeThem\JuiceLinks;

use CodeThem\JuiceLinks\Admin\SettingsPage;

defined( 'ABSPATH' ) || exit;

/**
 * Wires JuiceLinks into WordPress.
 */
final class Plugin {

	/**
	 * Constructor.
	 *
	 * @param string $file Main plugin file.
	 */
	public function __construct( private readonly string $file ) {}

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'init', $this->load_textdomain( ... ) );

		add_filter( 'the_content', $this->filter_content( ... ), 10 );
		add_filter( 'comment_text', $this->filter_comment( ... ), 10 );

		foreach ( array( 'save_post', 'deleted_post', 'created_term', 'edited_term', 'delete_term' ) as $hook ) {
			add_action( $hook, Index::flush( ... ) );
		}

		if ( is_admin() ) {
			( new SettingsPage( plugin_basename( $this->file ) ) )->register();
			add_action( 'admin_init', $this->maybe_migrate( ... ) );
		}
	}

	/**
	 * Load bundled translations.
	 */
	private function load_textdomain(): void {
		load_plugin_textdomain( 'juicelinks', false, dirname( plugin_basename( $this->file ) ) . '/languages' );
	}

	/**
	 * Filter callback for the_content.
	 *
	 * @param mixed $content Post content.
	 * @return mixed
	 */
	private function filter_content( mixed $content ): mixed {
		return ( new Linker( Settings::get() ) )->filter_content( $content );
	}

	/**
	 * Filter callback for comment_text.
	 *
	 * @param mixed $text Comment text.
	 * @return mixed
	 */
	private function filter_comment( mixed $text ): mixed {
		return ( new Linker( Settings::get() ) )->filter_comment( $text );
	}

	/**
	 * Import legacy settings if the plugin was set up without the activation hook
	 * firing (e.g. files copied into place, or a must-use install).
	 */
	private function maybe_migrate(): void {
		if ( current_user_can( 'activate_plugins' ) && ( ! Settings::exists() || false !== get_option( Settings::LEGACY_OPTION ) ) ) {
			Settings::migrate();
		}
	}
}
