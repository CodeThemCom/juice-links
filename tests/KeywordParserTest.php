<?php
/**
 * Tests for KeywordParser.
 *
 * @package CodeThem\JuiceLinks
 */

declare(strict_types=1);

namespace CodeThem\JuiceLinks\Tests;

use CodeThem\JuiceLinks\KeywordParser;
use PHPUnit\Framework\TestCase;

final class KeywordParserTest extends TestCase {

	public function test_one_rule_per_keyword_by_default(): void {
		$rules = KeywordParser::parse( "cars, car , https://example.com/cars/\nhosting, https://example.com/", false );

		self::assertSame(
			array(
				array( 'keywords' => array( 'cars' ), 'url' => 'https://example.com/cars/' ),
				array( 'keywords' => array( 'car' ), 'url' => 'https://example.com/cars/' ),
				array( 'keywords' => array( 'hosting' ), 'url' => 'https://example.com/' ),
			),
			$rules
		);
	}

	public function test_grouped_mode_keeps_keywords_together(): void {
		$rules = KeywordParser::parse( "cars, car, https://example.com/cars/\r\n", true );

		self::assertSame(
			array( array( 'keywords' => array( 'cars', 'car' ), 'url' => 'https://example.com/cars/' ) ),
			$rules
		);
	}

	public function test_malformed_lines_are_ignored(): void {
		self::assertSame( array(), KeywordParser::parse( "just a keyword\n\n , ,\n", false ) );
	}

	public function test_split_list_trims_and_drops_empty_items(): void {
		self::assertSame( array( 'about', 'contact us' ), KeywordParser::split_list( ' about, ,contact us ,' ) );
		self::assertSame( array(), KeywordParser::split_list( '' ) );
	}

	public function test_normalize_is_unicode_aware(): void {
		self::assertSame( 'école', KeywordParser::normalize( 'ÉCOLE', false ) );
		self::assertSame( 'ÉCOLE', KeywordParser::normalize( 'ÉCOLE', true ) );
	}
}
