<?php
/**
 * PHPUnit bootstrap for the pure (WordPress-free) classes.
 *
 * @package CodeThem\JuiceLinks
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . '/' );

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
require_once dirname( __DIR__ ) . '/includes/KeywordParser.php';
require_once dirname( __DIR__ ) . '/includes/Replacer.php';
