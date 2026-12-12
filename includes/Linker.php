<?php
/**
 * Connects the replacement engine to WordPress content.
 *
 * @package CodeThem\JuiceLinks
 */

declare(strict_types=1);

namespace CodeThem\JuiceLinks;

use Generator;
use WP_HTML_Tag_Processor;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Decides when to link, gathers link targets and post-processes external links.
 */
final class Linker {

	/**
	 * Constructor.
	 *
	 * @param array<string, bool|int|string> $settings Settings from Settings::get().
	 */
	public function __construct( private readonly array $settings ) {}

	/**
	 * Filter for the_content.
	 *
	 * @param mixed $content Post content.
	 * @return mixed
	 */
	public function filter_content( mixed $content ): mixed {
		if ( ! is_string( $content ) || '' === $content || ! $this->in_linkable_context() ) {
			return $content;
		}

		$post = get_post();
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			return $content;
		}

		$type = $post->post_type;
		if ( ! $this->settings[ $type ] ) {
			return $content;
		}

		$allow_self = (bool) $this->settings[ $type . 'self' ];
		$self_id    = $allow_self ? 0 : $post->ID;
		$self_url   = $allow_self ? '' : trailingslashit( (string) get_permalink( $post ) );

		return $this->external_links( $this->link( $content, $self_id, $self_url ) );
	}

	/**
	 * Filter for comment_text.
	 *
	 * @param mixed $text Comment text.
	 * @return mixed
	 */
	public function filter_comment( mixed $text ): mixed {
		if ( ! is_string( $text ) || '' === $text || ! $this->settings['comment'] || ! $this->in_linkable_context() ) {
			return $text;
		}

		return $this->external_links( $this->link( $text, 0, '' ) );
	}

	/**
	 * Request-level checks: feeds, single views, ignored posts.
	 */
	private function in_linkable_context(): bool {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return false;
		}
		if ( is_feed() ) {
			return (bool) $this->settings['allowfeed'];
		}
		if ( $this->settings['onlysingle'] && ! ( is_single() || is_page() ) ) {
			return false;
		}

		$ignored = KeywordParser::split_list( (string) $this->settings['ignorepost'] );

		return array() === $ignored || ! ( is_page( $ignored ) || is_single( $ignored ) );
	}

	/**
	 * Run the replacement engine.
	 *
	 * @param string $html     HTML.
	 * @param int    $self_id  Post ID that must not be linked (0 = none).
	 * @param string $self_url Trailing-slashed URL that must not be linked ('' = none).
	 */
	private function link( string $html, int $self_id, string $self_url ): string {
		$replacer = new Replacer(
			case_sensitive: (bool) $this->settings['casesens'],
			max_links: (int) $this->settings['maxlinks'],
			max_single: (int) $this->settings['maxsingle'],
			max_single_url: (int) $this->settings['maxsingleurl'],
			exclude_headings: (bool) $this->settings['excludeheading'],
		);

		return $replacer->process( $html, $this->candidates( $self_id, $self_url ) );
	}

	/**
	 * Link targets in priority order: custom keywords, posts/pages, categories, tags.
	 *
	 * @param int    $self_id  Post ID to skip.
	 * @param string $self_url URL to skip.
	 * @return Generator<array{keywords: list<string>, url: string|\Closure}>
	 */
	private function candidates( int $self_id, string $self_url ): Generator {
		$case    = (bool) $this->settings['casesens'];
		$ignored = array_map(
			static fn ( string $k ): string => KeywordParser::normalize( $k, $case ),
			KeywordParser::split_list( (string) $this->settings['ignore'] )
		);
		$allowed = static fn ( string $k ): bool => ! in_array( KeywordParser::normalize( $k, $case ), $ignored, true );

		$rules = KeywordParser::parse( (string) $this->settings['customkey'], (bool) $this->settings['customkey_preventduplicatelink'] );
		foreach ( $rules as $rule ) {
			$url      = esc_url( $rule['url'] );
			$keywords = array_values( array_filter( $rule['keywords'], $allowed ) );
			if ( '' !== $url && array() !== $keywords && trailingslashit( $url ) !== $self_url ) {
				yield array(
					'keywords' => $keywords,
					'url'      => $url,
				);
			}
		}

		if ( $this->settings['lposts'] || $this->settings['lpages'] ) {
			foreach ( Index::posts() as $item ) {
				$enabled = 'post' === $item['type'] ? $this->settings['lposts'] : $this->settings['lpages'];
				if ( $enabled && $item['id'] !== $self_id && $allowed( $item['title'] ) ) {
					yield array(
						'keywords' => array( $item['title'] ),
						'url'      => static fn (): string => esc_url( (string) get_permalink( $item['id'] ) ),
					);
				}
			}
		}

		$taxonomies = array(
			'category' => 'lcats',
			'post_tag' => 'ltags',
		);
		foreach ( $taxonomies as $taxonomy => $setting ) {
			if ( ! $this->settings[ $setting ] ) {
				continue;
			}
			foreach ( Index::terms( $taxonomy, (int) $this->settings['minusage'] ) as $term ) {
				if ( $allowed( $term['name'] ) ) {
					yield array(
						'keywords' => array( $term['name'] ),
						'url'      => static function () use ( $term, $taxonomy ): string {
							$link = get_term_link( $term['id'], $taxonomy );
							return is_wp_error( $link ) ? '' : esc_url( $link );
						},
					);
				}
			}
		}
	}

	/**
	 * Add nofollow / new-window attributes to links pointing off-site.
	 *
	 * @param string $html HTML.
	 */
	private function external_links( string $html ): string {
		$nofollow = (bool) $this->settings['nofolo'];
		$blank    = (bool) $this->settings['blanko'];
		if ( ! $nofollow && ! $blank ) {
			return $html;
		}

		$site_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$tags      = new WP_HTML_Tag_Processor( $html );

		while ( $tags->next_tag( 'a' ) ) {
			$href = $tags->get_attribute( 'href' );
			if ( ! is_string( $href ) || ! $this->is_external( $href, $site_host ) ) {
				continue;
			}

			$current = $tags->get_attribute( 'rel' );
			$rel     = is_string( $current ) ? ( preg_split( '/\s+/', $current, -1, PREG_SPLIT_NO_EMPTY ) ?: array() ) : array();
			if ( $nofollow ) {
				$rel[] = 'nofollow';
			}
			if ( $blank ) {
				$rel[] = 'noopener';
				if ( null === $tags->get_attribute( 'target' ) ) {
					$tags->set_attribute( 'target', '_blank' );
				}
			}
			$tags->set_attribute( 'rel', implode( ' ', array_unique( $rel ) ) );
		}

		return $tags->get_updated_html();
	}

	/**
	 * Whether an href points to another host over http(s).
	 *
	 * @param string $href      Link target.
	 * @param string $site_host Lower-cased host of this site.
	 */
	private function is_external( string $href, string $site_host ): bool {
		$parts = wp_parse_url( $href );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return false;
		}
		if ( isset( $parts['scheme'] ) && ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
			return false;
		}

		return strtolower( $parts['host'] ) !== $site_host;
	}
}
