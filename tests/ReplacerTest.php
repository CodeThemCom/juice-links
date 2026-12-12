<?php
/**
 * Tests for Replacer.
 *
 * @package CodeThem\JuiceLinks
 */

declare(strict_types=1);

namespace CodeThem\JuiceLinks\Tests;

use CodeThem\JuiceLinks\Replacer;
use PHPUnit\Framework\TestCase;

final class ReplacerTest extends TestCase {

	private const URL = 'https://example.com/widgets/';

	/**
	 * Single-keyword candidate list.
	 *
	 * @param string          $keyword Keyword.
	 * @param string|\Closure $url     URL.
	 */
	private static function rule( string $keyword, string|\Closure $url = self::URL ): array {
		return array(
			array(
				'keywords' => array( $keyword ),
				'url'      => $url,
			),
		);
	}

	public function test_links_first_occurrence_only_by_default(): void {
		$html = ( new Replacer() )->process( '<p>Widgets are great. More widgets!</p>', self::rule( 'widgets' ) );

		self::assertSame( '<p><a href="' . self::URL . '">Widgets</a> are great. More widgets!</p>', $html );
	}

	public function test_respects_word_boundaries_including_unicode(): void {
		$replacer = new Replacer();

		self::assertSame( '<p>Superwidgets</p>', $replacer->process( '<p>Superwidgets</p>', self::rule( 'widgets' ) ) );
		self::assertSame( '<p>écoles</p>', $replacer->process( '<p>écoles</p>', self::rule( 'école' ) ) );
		self::assertStringContainsString( '>ÉCOLE</a>', $replacer->process( '<p>ÉCOLE.</p>', self::rule( 'école' ) ) );
	}

	public function test_case_sensitive_mode(): void {
		$html = ( new Replacer( case_sensitive: true ) )->process( '<p>Widgets</p>', self::rule( 'widgets' ) );

		self::assertSame( '<p>Widgets</p>', $html );
	}

	public function test_never_links_inside_protected_markup(): void {
		$input = '<h2>Widgets</h2><a href="/x">widgets</a><code>widgets</code>[gallery title="widgets"]'
			. '<img alt="widgets" src="widgets.png"><!-- widgets --><script>var widgets;</script>';

		self::assertSame( $input, ( new Replacer( max_single: 0 ) )->process( $input, self::rule( 'widgets' ) ) );
	}

	public function test_nested_protected_fragments_are_restored(): void {
		$input = '<h2>Widgets <!-- note --></h2><p><img alt="[caption]"> widgets</p>';
		$html  = ( new Replacer() )->process( $input, self::rule( 'widgets' ) );

		self::assertSame( str_replace( '> widgets</p>', '> <a href="' . self::URL . '">widgets</a></p>', $input ), $html );
	}

	public function test_headings_are_linked_when_exclusion_is_off(): void {
		$html = ( new Replacer( exclude_headings: false ) )->process( '<h2>Widgets</h2>', self::rule( 'widgets' ) );

		self::assertSame( '<h2><a href="' . self::URL . '">Widgets</a></h2>', $html );
	}

	public function test_limits_links_per_fragment_and_per_url(): void {
		$candidates = array(
			array( 'keywords' => array( 'alpha' ), 'url' => 'https://example.com/a/' ),
			array( 'keywords' => array( 'beta' ), 'url' => 'https://example.com/a/' ),
			array( 'keywords' => array( 'gamma' ), 'url' => 'https://example.com/g/' ),
			array( 'keywords' => array( 'delta' ), 'url' => 'https://example.com/d/' ),
		);
		$html = ( new Replacer( max_links: 2 ) )->process( '<p>alpha beta gamma delta</p>', $candidates );

		self::assertSame( 2, substr_count( $html, '<a ' ) );
		self::assertStringContainsString( '>alpha</a>', $html );
		self::assertStringNotContainsString( '>beta</a>', $html, 'Second link to the same URL is skipped.' );
		self::assertStringContainsString( '>gamma</a>', $html );
	}

	public function test_new_links_are_not_nested_and_longest_keyword_wins(): void {
		$candidates = array(
			array( 'keywords' => array( 'blue widgets' ), 'url' => 'https://example.com/blue/' ),
			array( 'keywords' => array( 'widgets' ), 'url' => self::URL ),
		);
		$html = ( new Replacer() )->process( '<p>blue widgets</p>', $candidates );

		self::assertSame( '<p><a href="https://example.com/blue/">blue widgets</a></p>', $html );
	}

	public function test_lazy_url_is_resolved_only_on_match_and_empty_url_skips(): void {
		$calls = 0;
		$url   = static function () use ( &$calls ): string {
			++$calls;
			return '';
		};

		$replacer = new Replacer();
		self::assertSame( '<p>nothing</p>', $replacer->process( '<p>nothing</p>', self::rule( 'widgets', $url ) ) );
		self::assertSame( 0, $calls );
		self::assertSame( '<p>widgets</p>', $replacer->process( '<p>widgets</p>', self::rule( 'widgets', $url ) ) );
		self::assertSame( 1, $calls );
	}

	public function test_digit_keywords_do_not_corrupt_placeholders(): void {
		$input = '<p>' . str_repeat( '<b>x</b>', 12 ) . ' 2024 and 11</p>';
		$html  = ( new Replacer() )->process( $input, self::rule( '11' ) );

		self::assertSame( str_replace( ' 11</p>', ' <a href="' . self::URL . '">11</a></p>', $input ), $html );
	}

	public function test_invalid_utf8_is_returned_unchanged(): void {
		$input = "<p>widgets \xC3\x28</p>";

		self::assertSame( $input, ( new Replacer() )->process( $input, self::rule( 'widgets' ) ) );
	}
}
