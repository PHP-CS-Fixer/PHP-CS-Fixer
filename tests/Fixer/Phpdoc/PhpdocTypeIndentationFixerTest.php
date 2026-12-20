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

namespace PhpCsFixer\Tests\Fixer\Phpdoc;

use PhpCsFixer\Fixer\Phpdoc\PhpdocTypeIndentationFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PhpCsFixer\WhitespacesFixerConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\Phpdoc\PhpdocTypeIndentationFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\Phpdoc\PhpdocTypeIndentationFixer>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(PhpdocTypeIndentationFixer::class)]
final class PhpdocTypeIndentationFixerTest extends AbstractFixerTestCase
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
        yield 'single line type' => [
            <<<'PHP'
                <?php
                /**
                 * @return array{foo: int, bar: string}
                 */
                function foo() {}

                PHP,
        ];

        yield 'multiline array shape with correct indentation' => [
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *     foo: int,
                 *     bar: string,
                 * }
                 */
                function foo() {}

                PHP,
        ];

        yield 'multiline array shape with too little indentation' => [
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *     foo: int,
                 *     bar: string,
                 * }
                 */
                function foo() {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *  foo: int,
                 *  bar: string,
                 * }
                 */
                function foo() {}

                PHP,
        ];

        yield 'multiline array shape with too much and inconsistent indentation' => [
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *     foo: int,
                 *     bar: string,
                 * }
                 */
                function foo() {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *          foo: int,
                 *   bar: string,
                 *    }
                 */
                function foo() {}

                PHP,
        ];

        yield 'nested multiline array shapes' => [
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *     foo: array{
                 *         bar: int,
                 *         baz: list<string>,
                 *     },
                 *     qux: string,
                 * }
                 */
                function foo() {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *  foo: array{
                 *  bar: int,
                 *  baz: list<string>,
                 *  },
                 *  qux: string,
                 * }
                 */
                function foo() {}

                PHP,
        ];

        yield 'multiline generic with nested multiline array shape' => [
            <<<'PHP'
                <?php
                /**
                 * @return array<
                 *     string,
                 *     array{
                 *         foo: int,
                 *     }
                 * >
                 */
                function foo() {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @return array<
                 * string,
                 * array{
                 * foo: int,
                 * }
                 * >
                 */
                function foo() {}

                PHP,
        ];

        yield 'line opening several brackets adds one level' => [
            <<<'PHP'
                <?php
                /**
                 * @return array<string, array{
                 *     foo: int,
                 *     bar: string,
                 * }>
                 */
                function foo() {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @return array<string, array{
                 *         foo: int,
                 *         bar: string,
                 *     }>
                 */
                function foo() {}

                PHP,
        ];

        yield 'closing brackets of one line on separate lines' => [
            <<<'PHP'
                <?php
                /**
                 * @return array<string, array{
                 *     foo: int,
                 * }
                 * >
                 */
                function foo() {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @return array<string, array{
                 *   foo: int,
                 *   }
                 *   >
                 */
                function foo() {}

                PHP,
        ];

        yield 'multiline object shape' => [
            <<<'PHP'
                <?php
                /**
                 * @var object{
                 *     foo: int,
                 * }
                 */
                $foo = new \stdClass();

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @var object{
                 *  foo: int,
                 * }
                 */
                $foo = new \stdClass();

                PHP,
        ];

        yield 'multiline callable' => [
            <<<'PHP'
                <?php
                /**
                 * @param callable(
                 *     int,
                 *     string,
                 * ): void $foo
                 */
                function foo($foo) {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @param callable(
                 *         int,
                 *         string,
                 *   ): void $foo
                 */
                function foo($foo) {}

                PHP,
        ];

        yield 'parameter with description after multiline type' => [
            <<<'PHP'
                <?php
                /**
                 * @param array{
                 *     foo: int,
                 * } $foo Description of the parameter
                 *        that continues on the next line.
                 */
                function foo($foo) {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @param array{
                 *  foo: int,
                 *  } $foo Description of the parameter
                 *        that continues on the next line.
                 */
                function foo($foo) {}

                PHP,
        ];

        yield 'union type with several spaces around the operator' => [
            <<<'PHP'
                <?php
                /**
                 * @param int  |  array{
                 *     foo: int,
                 * } $foo
                 */
                function foo($foo) {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @param int  |  array{
                 *  foo: int,
                 *  } $foo
                 */
                function foo($foo) {}

                PHP,
        ];

        yield 'description with unbalanced parenthesis after single line type is not changed' => [
            <<<'PHP'
                <?php
                /**
                 * @param int $foo Description of the parameter (which
                 *        continues on the next line).
                 */
                function foo($foo) {}

                PHP,
        ];

        yield 'type alias with phpstan-type' => [
            <<<'PHP'
                <?php
                /**
                 * @phpstan-type _AutogeneratedInputConfiguration array{
                 *     syntax?: 'question_mark'|'union',
                 * }
                 */
                final class Foo {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @phpstan-type _AutogeneratedInputConfiguration array{
                 *  syntax?: 'question_mark'|'union',
                 * }
                 */
                final class Foo {}

                PHP,
        ];

        yield 'type alias with psalm-type and equals sign' => [
            <<<'PHP'
                <?php
                /**
                 * @psalm-type Foo = array{
                 *     bar: int,
                 * }
                 */
                final class Foo {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @psalm-type Foo = array{
                 *  bar: int,
                 * }
                 */
                final class Foo {}

                PHP,
        ];

        yield 'prefixed return tag' => [
            <<<'PHP'
                <?php
                /**
                 * @phpstan-return array{
                 *     foo: int,
                 * }
                 */
                function foo() {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @phpstan-return array{
                 *  foo: int,
                 * }
                 */
                function foo() {}

                PHP,
        ];

        yield 'method tag' => [
            <<<'PHP'
                <?php
                /**
                 * @method static array{
                 *     foo: int,
                 * } foo()
                 */
                final class Foo {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @method static array{
                 *  foo: int,
                 * } foo()
                 */
                final class Foo {}

                PHP,
        ];

        yield 'quoted keys containing brackets' => [
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *     '{': int,
                 *     "}>": string,
                 * }
                 */
                function foo() {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *  '{': int,
                 *  "}>": string,
                 * }
                 */
                function foo() {}

                PHP,
        ];

        yield 'quoted keys containing escaped quotes' => [
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *     'it\'s{': int,
                 * }
                 */
                function foo() {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *  'it\'s{': int,
                 * }
                 */
                function foo() {}

                PHP,
        ];

        yield 'docblock in indented code' => [
            <<<'PHP'
                <?php
                final class Foo
                {
                    /**
                     * @return array{
                     *     foo: int,
                     * }
                     */
                    public function foo() {}
                }

                PHP,
            <<<'PHP'
                <?php
                final class Foo
                {
                    /**
                     * @return array{
                     *  foo: int,
                     * }
                     */
                    public function foo() {}
                }

                PHP,
        ];

        yield 'type on the opening line of the docblock' => [
            <<<'PHP'
                <?php
                /** @var array{
                 *     foo: int,
                 * } $foo
                 */
                $foo = [];

                PHP,
            <<<'PHP'
                <?php
                /** @var array{
                 *  foo: int,
                 * } $foo
                 */
                $foo = [];

                PHP,
        ];

        yield 'several annotations' => [
            <<<'PHP'
                <?php
                /**
                 * @param array{
                 *     foo: int,
                 * } $foo
                 * @param list<
                 *     string
                 * > $bar
                 *
                 * @return array{
                 *     baz: bool,
                 * }
                 */
                function foo($foo, $bar) {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @param array{
                 *  foo: int,
                 * } $foo
                 * @param list<
                 *   string
                 * > $bar
                 *
                 * @return array{
                 *        baz: bool,
                 * }
                 */
                function foo($foo, $bar) {}

                PHP,
        ];

        yield 'tag without types is not changed' => [
            <<<'PHP'
                <?php
                /**
                 * @see foo{
                 *  bar
                 * }
                 */
                function foo() {}

                PHP,
        ];

        yield 'unclosed type is not changed' => [
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *  foo: int,
                 */
                function foo() {}

                PHP,
        ];

        yield 'unclosed type at the end of the docblock is not changed' => [
            <<<'PHP'
                <?php
                /** @return array{
                 *  foo: int */
                function foo() {}

                PHP,
        ];

        yield 'mismatched brackets on the line of the tag are not changed' => [
            <<<'PHP'
                <?php
                /**
                 * @return array{foo: array<int},
                 *  bar: int,
                 * }
                 */
                function foo() {}

                PHP,
        ];

        yield 'mismatched brackets on a continuation line are not changed' => [
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *  foo: array<int},
                 *  bar: int,
                 * }
                 */
                function foo() {}

                PHP,
        ];

        yield 'type with lines without asterisk is not changed' => [
            <<<'PHP'
                <?php
                /**
                 * @return array{
                    foo: int,
                 * }
                 */
                function foo() {}

                PHP,
        ];

        yield 'type with closing bracket without opening bracket is not changed' => [
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *  foo: int,
                 * }}
                 *  bar
                 */
                function foo() {}

                PHP,
        ];

        yield 'blank line inside type is kept' => [
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *     foo: int,
                 *
                 *     bar: string,
                 * }
                 */
                function foo() {}

                PHP,
            <<<'PHP'
                <?php
                /**
                 * @return array{
                 *  foo: int,
                 *
                 *  bar: string,
                 * }
                 */
                function foo() {}

                PHP,
        ];

        yield 'comment that is not a docblock is not changed' => [
            <<<'PHP'
                <?php
                /*
                 * @return array{
                 *  foo: int,
                 * }
                 */
                function foo() {}

                PHP,
        ];
    }

    /**
     * @dataProvider provideWithWhitespacesConfigCases
     */
    #[DataProvider('provideWithWhitespacesConfigCases')]
    public function testWithWhitespacesConfig(string $expected, ?string $input = null): void
    {
        $this->fixer->setWhitespacesConfig(new WhitespacesFixerConfig("\t", "\r\n"));

        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{0: string, 1?: string}>
     */
    public static function provideWithWhitespacesConfigCases(): iterable
    {
        yield 'tabs and carriage return line feed' => [
            "<?php\r\n/**\r\n * @return array{\r\n * \tfoo: array{\r\n * \t\tbar: int,\r\n * \t},\r\n * }\r\n */\r\nfunction foo() {}\r\n",
            "<?php\r\n/**\r\n * @return array{\r\n *  foo: array{\r\n *  bar: int,\r\n *  },\r\n * }\r\n */\r\nfunction foo() {}\r\n",
        ];
    }
}
