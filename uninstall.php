<?php
/**
 * Remove JuiceLinks data when the plugin is deleted.
 *
 * @package CodeThem\JuiceLinks
 */

declare(strict_types=1);

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$juicelinks_cleanup = static function (): void {
	delete_option( 'juicelinks_settings' );
	delete_transient( 'juicelinks_posts' );
	delete_transient( 'juicelinks_terms_category' );
	delete_transient( 'juicelinks_terms_post_tag' );
};

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $juicelinks_site_id ) {
		switch_to_blog( (int) $juicelinks_site_id );
		$juicelinks_cleanup();
		restore_current_blog();
	}
} else {
	$juicelinks_cleanup();
}
