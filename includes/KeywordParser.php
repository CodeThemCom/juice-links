<?php
/**
 * Parsing helpers for keyword lists entered in the settings screen.
 *
 * Pure PHP (no WordPress calls) so it can be unit tested in isolation.
 *
 * @package CodeThem\JuiceLinks
 */

declare(strict_types=1);

namespace CodeThem\JuiceLinks;

defined( 'ABSPATH' ) || exit;

/**
 * Turns raw textarea / comma-separated input into structured rules.
 */
final class KeywordParser {

	/**
	 * Parse the custom keyword textarea.
	 *
	 * Each line is "keyword, another keyword, https://target.url". The last
	 * comma-separated chunk is the URL; everything before it is a keyword.
	 *
	 * @param string $raw     Textarea contents.
	 * @param bool   $grouped True to keep all keywords of a line as one rule
	 *                        (only the first match of the group is linked),
	 *                        false to create one rule per keyword.
	 * @return list<array{keywords: list<string>, url: string}>
	 */
	public static function parse( string $raw, bool $grouped ): array {
		$rules = array();

		foreach ( preg_split( '/\R/u', $raw ) ?: array() as $line ) {
			$parts = self::split_list( $line );
			if ( count( $parts ) < 2 ) {
				continue;
			}

			$url = (string) array_pop( $parts );

			if ( $grouped ) {
				$rules[] = array(
					'keywords' => $parts,
					'url'      => $url,
				);
				continue;
			}

			foreach ( $parts as $keyword ) {
				$rules[] = array(
					'keywords' => array( $keyword ),
					'url'      => $url,
				);
			}
		}

		return $rules;
	}

	/**
	 * Split a comma-separated list into trimmed, non-empty items.
	 *
	 * @param string $list Comma-separated values.
	 * @return list<string>
	 */
	public static function split_list( string $list ): array {
		$items = array_map( 'trim', explode( ',', $list ) );

		return array_values( array_filter( $items, static fn ( string $item ): bool => '' !== $item ) );
	}

	/**
	 * Normalise a keyword for comparisons against the ignore list.
	 *
	 * @param string $keyword        Keyword.
	 * @param bool   $case_sensitive Whether matching is case sensitive.
	 */
	public static function normalize( string $keyword, bool $case_sensitive ): string {
		if ( $case_sensitive ) {
			return $keyword;
		}

		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $keyword, 'UTF-8' ) : strtolower( $keyword );
	}
}
