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

use PhpCsFixer\Fixer\FunctionNotation\DefineCallFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\FunctionNotation\DefineCallFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\FunctionNotation\DefineCallFixer>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(DefineCallFixer::class)]
final class DefineCallFixerTest extends AbstractFixerTestCase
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
        yield 'two arguments' => [
            "<?php define('FOO', 'bar');",
        ];

        yield 'variable as third argument' => [
            "<?php define('FOO', 'bar', \$caseInsensitive);",
        ];

        yield 'function call as third argument' => [
            "<?php define('FOO', 'bar', functionWithPotentialSideEffects());",
        ];

        yield 'expression starting with false as third argument' => [
            "<?php define('FOO', 'bar', false || \$caseInsensitive);",
        ];

        yield 'comment in third argument' => [
            "<?php define('FOO', 'bar', /* case insensitive */ false);",
        ];

        yield 'comment after third argument' => [
            "<?php define('FOO', 'bar', false /* case insensitive */);",
        ];

        yield 'comment after third argument with trailing comma' => [
            "<?php define('FOO', 'bar', false /* case insensitive */,);",
        ];

        yield 'comment before comma' => [
            "<?php define('FOO', 'bar' /* value */, false);",
        ];

        yield 'method call' => [
            "<?php \$foo->define('FOO', 'bar', false);",
        ];

        yield 'static method call' => [
            "<?php Foo::define('FOO', 'bar', false);",
        ];

        yield 'namespaced function call' => [
            "<?php Foo\\define('FOO', 'bar', false);",
        ];

        yield 'imported function call' => [
            "<?php namespace Bar; use function Foo\\define; define('FOO', 'bar', false);",
        ];

        yield 'function call relative to current namespace' => [
            "<?php namespace Bar; namespace\\define('FOO', 'bar', false);",
        ];

        yield 'instantiation' => [
            "<?php new define('FOO', 'bar', false);",
        ];

        yield 'function declaration' => [
            '<?php namespace Foo; function define($name, $value, $caseInsensitive) {}',
        ];

        yield 'false as third argument' => [
            "<?php define('FOO', 'bar');",
            "<?php define('FOO', 'bar', false);",
        ];

        yield 'true as third argument' => [
            "<?php define('FOO', 'bar');",
            "<?php define('FOO', 'bar', true);",
        ];

        yield 'upper-case true as third argument' => [
            "<?php define('FOO', 'bar');",
            "<?php define('FOO', 'bar', TRUE);",
        ];

        yield 'false as third argument with leading backslash' => [
            "<?php \\define('FOO', 'bar');",
            "<?php \\define('FOO', 'bar', false);",
        ];

        yield 'fully qualified false as third argument' => [
            "<?php define('FOO', 'bar');",
            "<?php define('FOO', 'bar', \\false);",
        ];

        yield 'upper-case false as third argument' => [
            "<?php DEFINE('FOO', 'bar');",
            "<?php DEFINE('FOO', 'bar', FALSE);",
        ];

        yield 'false as third argument with trailing comma' => [
            "<?php define('FOO', 'bar',);",
            "<?php define('FOO', 'bar', false,);",
        ];

        yield 'false as third argument with whitespace before comma' => [
            "<?php define('FOO', 'bar');",
            "<?php define('FOO', 'bar' , false);",
        ];

        yield 'false as third argument on separate lines' => [
            <<<'PHP'
                <?php define(
                    'FOO',
                    'bar'
                );
                PHP,
            <<<'PHP'
                <?php define(
                    'FOO',
                    'bar',
                    false
                );
                PHP,
        ];

        yield 'false as third argument in namespace' => [
            "<?php namespace Bar; define('FOO', 'bar');",
            "<?php namespace Bar; define('FOO', 'bar', false);",
        ];

        yield 'false as third argument in nested calls' => [
            "<?php define('FOO', define('BAR', 'baz'));",
            "<?php define('FOO', define('BAR', 'baz', false), false);",
        ];

        yield 'false as third argument in multiple calls' => [
            "<?php define('FOO', 'bar'); define('BAZ', 'qux');",
            "<?php define('FOO', 'bar', false); define('BAZ', 'qux', false);",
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
        yield 'named argument other than case_insensitive' => [
            "<?php define(constant_name: 'FOO', value: false, case_insensitive: \$caseInsensitive);",
        ];

        yield 'comment in named argument in first position' => [
            "<?php define(case_insensitive: /* case insensitive */ false, constant_name: 'FOO', value: 'bar');",
        ];

        yield 'comment after named argument in first position' => [
            "<?php define(case_insensitive: false, /* constant name */ constant_name: 'FOO', value: 'bar');",
        ];

        yield 'attribute' => [
            "<?php #[define('FOO', 'bar', false)] function foo() {}",
        ];

        yield 'false as named argument' => [
            "<?php define('FOO', 'bar');",
            "<?php define('FOO', 'bar', case_insensitive: false);",
        ];

        yield 'false as named argument in first position' => [
            "<?php define(constant_name: 'FOO', value: 'bar');",
            "<?php define(case_insensitive: false, constant_name: 'FOO', value: 'bar');",
        ];

        yield 'true as named argument in first position' => [
            "<?php define(constant_name: 'FOO', value: 'bar');",
            "<?php define(case_insensitive: true, constant_name: 'FOO', value: 'bar');",
        ];

        yield 'false as named argument in second position' => [
            "<?php define(constant_name: 'FOO', value: 'bar');",
            "<?php define(constant_name: 'FOO', case_insensitive: false, value: 'bar');",
        ];

        yield 'false as named argument in second position after positional argument' => [
            "<?php define('FOO', value: 'bar');",
            "<?php define('FOO', case_insensitive: false, value: 'bar');",
        ];

        yield 'false as named argument in first position on separate lines' => [
            <<<'PHP'
                <?php
                define(
                    constant_name: 'FOO',
                    value: 'bar',
                );
                PHP,
            <<<'PHP'
                <?php
                define(
                    case_insensitive: false,
                    constant_name: 'FOO',
                    value: 'bar',
                );
                PHP,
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
        yield 'first-class callable' => [
            '<?php $define = define(...);',
        ];
    }
}
