<?php
/**
 * Keyword → link replacement engine.
 *
 * Pure PHP (no WordPress calls) so it can be unit tested in isolation.
 *
 * @package CodeThem\JuiceLinks
 */

declare(strict_types=1);

namespace CodeThem\JuiceLinks;

use Closure;

defined( 'ABSPATH' ) || exit;

/**
 * Links keywords in an HTML fragment while never touching markup, existing
 * links, code, shortcodes or (optionally) headings.
 *
 * Protected fragments are swapped for placeholder tokens built from Unicode
 * private-use characters, so keywords can only ever match visible text.
 * Every link created is protected the same way, which prevents nesting.
 */
final class Replacer {

	private const TOKEN_EDGE = "\u{E000}";

	private const TOKEN_DIGITS = array(
		'0' => "\u{E010}",
		'1' => "\u{E011}",
		'2' => "\u{E012}",
		'3' => "\u{E013}",
		'4' => "\u{E014}",
		'5' => "\u{E015}",
		'6' => "\u{E016}",
		'7' => "\u{E017}",
		'8' => "\u{E018}",
		'9' => "\u{E019}",
	);

	private const HEADING_PATTERN = '#<h([1-6])\b[^>]*>.*?</h\1\s*>#isu';

	/**
	 * Protected fragments keyed by placeholder token.
	 *
	 * @var array<string, string>
	 */
	private array $vault = array();

	/**
	 * Number of distinct keywords/rules that produced a link.
	 */
	private int $links = 0;

	/**
	 * How many rules linked to each URL.
	 *
	 * @var array<string, int>
	 */
	private array $url_counts = array();

	/**
	 * Constructor.
	 *
	 * @param bool $case_sensitive   Match keywords case sensitively.
	 * @param int  $max_links        Max rules that may link per fragment (0 = unlimited).
	 * @param int  $max_single       Max links per keyword (0 = unlimited).
	 * @param int  $max_single_url   Max rules that may link to the same URL (0 = unlimited).
	 * @param bool $exclude_headings Never link inside h1–h6.
	 */
	public function __construct(
		private readonly bool $case_sensitive = false,
		private readonly int $max_links = 3,
		private readonly int $max_single = 1,
		private readonly int $max_single_url = 1,
		private readonly bool $exclude_headings = true,
	) {}

	/**
	 * Link keywords in the given HTML.
	 *
	 * Each candidate URL must already be escaped for an HTML attribute. A
	 * Closure URL is resolved lazily, only once its keyword is found; an
	 * empty URL skips the candidate.
	 *
	 * @param string                                                        $html       HTML fragment.
	 * @param iterable<array{keywords: list<string>, url: string|Closure}> $candidates Rules in priority order.
	 */
	public function process( string $html, iterable $candidates ): string {
		if ( '' === $html || 1 !== preg_match( '//u', $html ) ) {
			return $html;
		}

		$this->vault      = array();
		$this->links      = 0;
		$this->url_counts = array();

		$text = $this->protect( $html );
		if ( null === $text ) {
			return $html;
		}

		foreach ( $candidates as $candidate ) {
			if ( $this->max_links > 0 && $this->links >= $this->max_links ) {
				break;
			}
			$text = $this->apply( $text, $candidate['keywords'], $candidate['url'] );
		}

		return $this->restore( $text );
	}

	/**
	 * Put protected fragments back. Fragments can contain tokens of earlier
	 * fragments (e.g. a comment inside a heading), so repeat until resolved.
	 *
	 * @param string $text Protected text.
	 */
	private function restore( string $text ): string {
		for ( $pass = 0; $pass < 10 && str_contains( $text, self::TOKEN_EDGE ); ++$pass ) {
			$text = strtr( $text, $this->vault );
		}

		return $text;
	}

	/**
	 * Replace every protected fragment with a placeholder token.
	 *
	 * @param string $html HTML fragment.
	 * @return string|null Null when a regex fails (e.g. backtrack limit).
	 */
	private function protect( string $html ): ?string {
		$patterns = array(
			'#<!--.*?-->#su',
			'#<(script|style|textarea|pre|code)\b[^>]*>.*?</\1\s*>#isu',
		);
		if ( $this->exclude_headings ) {
			$patterns[] = self::HEADING_PATTERN;
		}
		$patterns[] = '#<a\b[^>]*>.*?</a\s*>#isu';
		$patterns[] = '#\[[^\[\]]+\]#u';
		$patterns[] = '#<[^>]+>#u';

		foreach ( $patterns as $pattern ) {
			$html = preg_replace_callback( $pattern, fn ( array $m ): string => $this->stash( $m[0] ), $html );
			if ( null === $html ) {
				return null;
			}
		}

		return $html;
	}

	/**
	 * Link the first occurrence(s) of the candidate's keywords.
	 *
	 * @param string         $text     Protected text.
	 * @param list<string>   $keywords Keywords sharing one target.
	 * @param string|Closure $url      Escaped URL, or a Closure returning one.
	 */
	private function apply( string $text, array $keywords, string|Closure $url ): string {
		$keywords = array_filter( $keywords, fn ( string $keyword ): bool => $this->contains( $text, $keyword ) );
		if ( array() === $keywords ) {
			return $text;
		}

		// Prefer the longest keyword when several overlap.
		usort( $keywords, static fn ( string $a, string $b ): int => strlen( $b ) <=> strlen( $a ) );

		$alternation = implode( '|', array_map( static fn ( string $k ): string => preg_quote( $k, '/' ), $keywords ) );
		$pattern     = '/(?<![\p{L}\p{N}_])(?:' . $alternation . ')(?![\p{L}\p{N}_])/u' . ( $this->case_sensitive ? '' : 'i' );

		if ( 1 !== preg_match( $pattern, $text ) ) {
			return $text;
		}

		$url = $url instanceof Closure ? (string) $url() : $url;
		if ( '' === $url || ( $this->max_single_url > 0 && ( $this->url_counts[ $url ] ?? 0 ) >= $this->max_single_url ) ) {
			return $text;
		}

		$count  = 0;
		$result = preg_replace_callback(
			$pattern,
			fn ( array $m ): string => $this->stash( sprintf( '<a href="%s">%s</a>', $url, $m[0] ) ),
			$text,
			$this->max_single > 0 ? $this->max_single : -1,
			$count
		);

		if ( null === $result || 0 === $count ) {
			return $text;
		}

		++$this->links;
		$this->url_counts[ $url ] = ( $this->url_counts[ $url ] ?? 0 ) + 1;

		return $result;
	}

	/**
	 * Cheap pre-check before running a regex.
	 *
	 * @param string $haystack Text.
	 * @param string $needle   Keyword.
	 */
	private function contains( string $haystack, string $needle ): bool {
		if ( '' === $needle ) {
			return false;
		}
		if ( $this->case_sensitive ) {
			return str_contains( $haystack, $needle );
		}

		return function_exists( 'mb_stripos' )
			? false !== mb_stripos( $haystack, $needle, 0, 'UTF-8' )
			: false !== stripos( $haystack, $needle );
	}

	/**
	 * Store a fragment and return its placeholder token.
	 *
	 * @param string $fragment HTML to protect.
	 */
	private function stash( string $fragment ): string {
		$token = self::TOKEN_EDGE . strtr( (string) count( $this->vault ), self::TOKEN_DIGITS ) . self::TOKEN_EDGE;

		$this->vault[ $token ] = $fragment;

		return $token;
	}
}
