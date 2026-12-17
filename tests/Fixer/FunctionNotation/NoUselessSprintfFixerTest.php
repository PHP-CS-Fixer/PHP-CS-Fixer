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

use PhpCsFixer\Fixer\FunctionNotation\NoUselessSprintfFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\FunctionNotation\NoUselessSprintfFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\FunctionNotation\NoUselessSprintfFixer>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(NoUselessSprintfFixer::class)]
final class NoUselessSprintfFixerTest extends AbstractFixerTestCase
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
     * @return iterable<array{0: string, 1?: string}>
     */
    public static function provideFixCases(): iterable
    {
        yield 'simple' => [
            '<?php echo "bar";',
            '<?php echo sprintf("bar");',
        ];

        yield 'simple II' => [
            "<?php echo 'bar' ?>",
            "<?php echo sprintf('bar') ?>",
        ];

        yield 'simple III' => [
            '<?php echo sprintf($bar);',
        ];

        yield 'simple IV' => [
            '<?php echo sprintf(1);',
        ];

        yield 'minimal' => [
            '<?php sprintf($foo);',
        ];

        yield 'escaped percent sign' => [
            '<?php echo sprintf("100%%");',
        ];

        yield 'conversion specification without value' => [
            "<?php echo sprintf('%s');",
        ];

        yield 'interpolated string' => [
            '<?php echo sprintf("bar $baz");',
        ];

        yield 'concatenation' => [
            '<?php echo sprintf("bar" . "baz");',
        ];

        yield 'case insensitive' => [
            '<?php echo "bar";',
            '<?php echo SPRINTF("bar");',
        ];

        yield 'nested' => [
            '<?php echo /* test */"bar";',
            '<?php echo sprintf(sprintf(sprintf(/* test */sprintf(sprintf(sprintf("bar"))))));',
        ];

        yield [
            '<?php namespace Foo {
                function sprintf($foo) {
                    echo $foo;
                }
            }',
        ];

        yield [
            '<?php namespace Foo;
                function sprintf($foo) {
                    echo $foo;
                }
            ',
        ];

        yield [
            '<?php
                echo \Foo\sprintf("abc");
                echo $bar->sprintf($foo);
                echo Bar::sprintf($foo);
                echo sprintf(...$foo);
                echo sprintf("%d", 1);
                echo sprintf("%d%d%d", 1, 2, 3);
                echo sprintf();
            ',
        ];

        yield [
            '<?php echo sprint[2]("foo");',
        ];

        yield 'trailing comma' => [
            '<?php echo "bar";',
            '<?php echo sprintf("bar",);',
        ];

        yield 'leading NS separator' => [
            '<?php echo "bar";',
            '<?php echo \sprintf("bar");',
        ];

        yield 'skip not global function' => [
            <<<'PHP'
                <?php
                namespace Foo {
                    function sprintf($arg) {}
                }

                namespace Bar {
                    use function Foo\sprintf;
                    echo sprintf('bar');
                }
                PHP,
        ];
    }

    /**
     * @dataProvider provideFixPre80Cases
     *
     * @requires PHP < 8.0.0
     */
    #[DataProvider('provideFixPre80Cases')]
    #[RequiresPhp('< 8.0.0')]
    public function testFixPre80(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<int, array{0: string, 1?: string}>
     */
    public static function provideFixPre80Cases(): iterable
    {
        yield [
            '<?php echo  "bar";',
            '<?php echo \ sprintf("bar");',
        ];

        yield [
            '<?php echo A /* 1 */ \ B \ sprintf("bar");',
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
            '<?php echo sprintf(format: "bar");',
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
            '<?php return sprintf(...);',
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
            '<?php $f = sprintf(?);',
        ];

        yield 'partial function application placeholder with leading slash' => [
            '<?php $f = \sprintf(?);',
        ];

        yield 'partial function application placeholder as named argument' => [
            '<?php $f = sprintf(format: ?);',
        ];

        yield 'partial function application placeholder with trailing comma' => [
            '<?php $f = sprintf(?,);',
        ];

        yield 'partial function application placeholder after comment' => [
            '<?php $f = sprintf(/* foo */ ?);',
        ];

        yield 'partial function application placeholder as named argument after comment' => [
            '<?php $f = sprintf(format: /* foo */ ?);',
        ];

        yield 'partial function application placeholder next to call with value' => [
            '<?php $f = sprintf(?); echo "bar";',
            '<?php $f = sprintf(?); echo sprintf("bar");',
        ];
    }
}
