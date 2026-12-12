<?php
/**
 * Cached lists of linkable posts, pages and terms.
 *
 * @package CodeThem\JuiceLinks
 */

declare(strict_types=1);

namespace CodeThem\JuiceLinks;

defined( 'ABSPATH' ) || exit;

/**
 * Builds and caches the link targets, longest names first.
 */
final class Index {

	private const LIMIT = 2000;

	private const MIN_LENGTH = 4;

	private const POSTS_KEY = 'juicelinks_posts';

	private const TERMS_KEY = 'juicelinks_terms_';

	public const TAXONOMIES = array( 'category', 'post_tag' );

	/**
	 * Published posts and pages.
	 *
	 * @return list<array{id: int, title: string, type: string}>
	 */
	public static function posts(): array {
		$cached = get_transient( self::POSTS_KEY );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;

		// One lightweight query, cached for a day and flushed on content changes.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_title, post_type FROM {$wpdb->posts}
				WHERE post_status = 'publish' AND post_type IN ('post', 'page') AND CHAR_LENGTH(post_title) >= %d
				ORDER BY CHAR_LENGTH(post_title) DESC LIMIT %d",
				self::MIN_LENGTH,
				self::LIMIT
			)
		);

		$posts = array_map(
			static fn ( object $row ): array => array(
				'id'    => (int) $row->ID,
				'title' => (string) $row->post_title,
				'type'  => (string) $row->post_type,
			),
			is_array( $rows ) ? $rows : array()
		);

		set_transient( self::POSTS_KEY, $posts, DAY_IN_SECONDS );

		return $posts;
	}

	/**
	 * Terms of a taxonomy used at least $min_usage times.
	 *
	 * @param string $taxonomy  Taxonomy name.
	 * @param int    $min_usage Minimum post count.
	 * @return list<array{id: int, name: string}>
	 */
	public static function terms( string $taxonomy, int $min_usage ): array {
		$cached = get_transient( self::TERMS_KEY . $taxonomy );
		if ( is_array( $cached ) && ( $cached['min_usage'] ?? null ) === $min_usage ) {
			return $cached['terms'];
		}

		$found = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => self::LIMIT,
			)
		);

		$terms = array();
		foreach ( is_array( $found ) ? $found : array() as $term ) {
			if ( $term->count >= $min_usage && mb_strlen( $term->name ) >= self::MIN_LENGTH ) {
				$terms[] = array(
					'id'   => (int) $term->term_id,
					'name' => (string) $term->name,
				);
			}
		}

		usort( $terms, static fn ( array $a, array $b ): int => mb_strlen( $b['name'] ) <=> mb_strlen( $a['name'] ) );

		set_transient(
			self::TERMS_KEY . $taxonomy,
			array(
				'min_usage' => $min_usage,
				'terms'     => $terms,
			),
			DAY_IN_SECONDS
		);

		return $terms;
	}

	/**
	 * Drop all cached lists.
	 */
	public static function flush(): void {
		delete_transient( self::POSTS_KEY );

		foreach ( self::TAXONOMIES as $taxonomy ) {
			delete_transient( self::TERMS_KEY . $taxonomy );
		}
	}
}
