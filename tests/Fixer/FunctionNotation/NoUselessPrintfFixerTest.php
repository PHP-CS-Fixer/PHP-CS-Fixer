<?php

declare(strict_types=1);

/*
 * This file is part of PHP CS Fixer.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *     Dariusz Rumiński <dariusz.ruminski@gmail.com>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace PhpCsFixer\Tests\Fixer\FunctionNotation;

use PhpCsFixer\Fixer\FunctionNotation\NoUselessPrintfFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\FunctionNotation\NoUselessPrintfFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\FunctionNotation\NoUselessPrintfFixer>
 *
 * @author John Paul E. Balandan, CPA <paulbalandan@gmail.com>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(NoUselessPrintfFixer::class)]
final class NoUselessPrintfFixerTest extends AbstractFixerTestCase
{
    /**
     * @dataProvider provideFixCases
     */
    #[DataProvider('provideFixCases')]
    public function testFix(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{0: string, 1?: string}>
     */
    public static function provideFixCases(): iterable
    {
        yield 'single-quoted' => [
            '<?php print \'bar\';',
            '<?php printf(\'bar\');',
        ];

        yield 'double-quoted' => [
            '<?php print "bar\n";',
            '<?php printf("bar\n");',
        ];

        yield 'case insensitive' => [
            '<?php print "bar";',
            '<?php PrInTf("bar");',
        ];

        yield 'trailing comma' => [
            '<?php print "bar";',
            '<?php printf("bar",);',
        ];

        yield 'leading NS separator' => [
            '<?php print "bar";',
            '<?php \printf("bar");',
        ];

        yield 'comment' => [
            '<?php print /* foo */ "bar";',
            '<?php printf(/* foo */ "bar");',
        ];

        yield 'variable' => [
            '<?php printf($bar);',
        ];

        yield 'integer' => [
            '<?php printf(1);',
        ];

        yield 'escaped percent sign' => [
            '<?php printf("100%%");',
        ];

        yield 'conversion specification without value' => [
            "<?php printf('%s');",
        ];

        yield 'interpolated string' => [
            '<?php printf("bar $baz");',
        ];

        yield 'concatenation' => [
            '<?php printf("bar" . "baz");',
        ];

        yield 'multiple calls' => [
            '<?php print "foo"; print "bar";',
            '<?php printf("foo"); printf("bar");',
        ];

        yield 'statement after statement' => [
            '<?php $a = 1; print "bar";',
            '<?php $a = 1; printf("bar");',
        ];

        yield 'statement at start of block' => [
            '<?php if ($a) { print "bar"; }',
            '<?php if ($a) { printf("bar"); }',
        ];

        yield 'statement after block' => [
            '<?php if ($a) {} print "bar";',
            '<?php if ($a) {} printf("bar");',
        ];

        yield 'statement before close tag' => [
            '<?php print "bar" ?>',
            '<?php printf("bar") ?>',
        ];

        yield 'skip assignment' => [
            '<?php $length = printf("bar");',
        ];

        yield 'skip condition' => [
            '<?php if (printf("bar")) {}',
        ];

        yield 'skip logical operator' => [
            '<?php printf("bar") or die();',
        ];

        yield 'skip argument' => [
            '<?php foo(printf("bar"));',
        ];

        yield 'skip return' => [
            '<?php return printf("bar");',
        ];

        yield 'skip echo' => [
            '<?php echo printf("bar");',
        ];

        yield 'skip ternary' => [
            '<?php $a ? printf("bar") : printf("baz");',
        ];

        yield 'skip not global function' => [
            <<<'PHP'
                <?php
                namespace Foo {
                    function printf($arg) {}
                }

                namespace Bar {
                    use function Foo\printf;
                    printf('bar');
                }
                PHP,
        ];

        yield 'skip function cases' => [
            <<<'PHP'
                <?php
                printf();
                printf('%s%s', 'foo', 'bar');
                \Foo\printf('bar');
                printf(...$bar);
                PHP,
        ];

        yield 'skip class cases' => [
            <<<'PHP'
                <?php
                class Foo {
                    public function printf($arg) {}
                }

                class Bar {
                    public static function printf($arg) {}
                }

                (new Foo())->printf('bar');
                Bar::printf('bar');
                PHP,
        ];
    }

    /**
     * @dataProvider provideFix80Cases
     *
     * @requires PHP >= 8.0.0
     */
    #[DataProvider('provideFix80Cases')]
    #[RequiresPhp('>= 8.0.0')]
    public function testFix80(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{0: string, 1?: string}>
     */
    public static function provideFix80Cases(): iterable
    {
        yield 'named argument' => [
            '<?php printf(format: "bar");',
        ];
    }

    /**
     * @dataProvider provideFix81Cases
     *
     * @requires PHP >= 8.1.0
     */
    #[DataProvider('provideFix81Cases')]
    #[RequiresPhp('>= 8.1.0')]
    public function testFix81(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{0: string, 1?: string}>
     */
    public static function provideFix81Cases(): iterable
    {
        yield 'skip first class callable' => [
            '<?php return printf(...);',
        ];
    }

    /**
     * @dataProvider provideFix86Cases
     *
     * @requires PHP >= 8.6.0
     */
    #[DataProvider('provideFix86Cases')]
    #[RequiresPhp('>= 8.6.0')]
    public function testFix86(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{0: string, 1?: string}>
     */
    public static function provideFix86Cases(): iterable
    {
        yield 'partial function application placeholder' => [
            '<?php $f = printf(?);',
        ];

        yield 'partial function application placeholder with leading slash' => [
            '<?php $f = \printf(?,);',
        ];

        yield 'placeholder with comments and trailing comma' => [
            '<?php $f = printf(/* format */ ? /* value */, /* end */);',
        ];

        yield 'partial function application placeholder as named argument' => [
            '<?php $f = printf(format: ?);',
        ];

        yield 'partial function application placeholder next to call with value' => [
            '<?php $f = printf(?); print "bar";',
            '<?php $f = printf(?); printf("bar");',
        ];
    }
}
