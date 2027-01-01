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

namespace PhpCsFixer\Tests\Fixer\ArrayNotation;

use PhpCsFixer\Fixer\ArrayNotation\FullyMultilineArrayFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PhpCsFixer\WhitespacesFixerConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\ArrayNotation\FullyMultilineArrayFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\ArrayNotation\FullyMultilineArrayFixer>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(FullyMultilineArrayFixer::class)]
final class FullyMultilineArrayFixerTest extends AbstractFixerTestCase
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
        yield 'empty array' => [
            "<?php\n\$foo = [];\n",
        ];

        yield 'empty multiline array' => [
            "<?php\n\$foo = [\n];\n",
        ];

        yield 'single line array' => [
            "<?php\n\$foo = [\$bar, \$baz, \$qux];\n",
        ];

        yield 'single line long syntax array' => [
            "<?php\n\$foo = array(\$bar, \$baz, \$qux);\n",
        ];

        yield 'fully multiline array' => [
            "<?php\n\$foo = [\n    \$bar,\n    \$baz,\n];\n",
        ];

        yield 'multiline array' => [
            "<?php\n\$foo = [\n    \$bar,\n    \$baz,\n    \$qux\n];\n",
            "<?php\n\$foo = [\$bar,\n    \$baz, \$qux];\n",
        ];

        yield 'multiline long syntax array' => [
            "<?php\n\$foo = array(\n    'bar' => \$bar,\n    'baz' => \$baz\n);\n",
            "<?php\n\$foo = array('bar' => \$bar,\n    'baz' => \$baz);\n",
        ];

        yield 'multiline array with single element' => [
            "<?php\n\$foo = [\n    \$bar\n];\n",
            "<?php\n\$foo = [\$bar\n];\n",
        ];

        yield 'multiline array with newline only before closing bracket' => [
            "<?php\n\$foo = [\n    \$bar,\n    \$baz\n];\n",
            "<?php\n\$foo = [\$bar, \$baz\n];\n",
        ];

        yield 'multiline array with trailing comma' => [
            "<?php\n\$foo = [\n    \$bar,\n    \$baz,\n];\n",
            "<?php\n\$foo = [\$bar,\n    \$baz,];\n",
        ];

        yield 'multiline array in indented code' => [
            "<?php\nfunction foo()\n{\n    return [\n        \$bar,\n        \$baz\n    ];\n}\n",
            "<?php\nfunction foo()\n{\n    return [\$bar,\n        \$baz];\n}\n",
        ];

        yield 'single line array with multiline nested array' => [
            "<?php\n\$foo = [\$bar, [\n    \$baz,\n    \$qux\n]];\n",
            "<?php\n\$foo = [\$bar, [\$baz,\n    \$qux]];\n",
        ];

        yield 'multiline array with multiline nested array' => [
            "<?php\n\$foo = [\n    \$bar,\n    [\n        \$baz,\n        \$qux\n    ]\n];\n",
            "<?php\n\$foo = [\$bar,\n    [\$baz,\n        \$qux]];\n",
        ];

        yield 'multiline array with single line nested array' => [
            "<?php\n\$foo = [\n    \$bar,\n    [\$baz, \$qux]\n];\n",
            "<?php\n\$foo = [\$bar,\n    [\$baz, \$qux]];\n",
        ];

        yield 'single line array with element that spans multiple lines' => [
            "<?php\n\$foo = [bar(\$baz,\n    \$qux), \$quux];\n",
        ];

        yield 'single line array with closure' => [
            "<?php\n\$foo = [function () {\n    return 1;\n}, \$bar];\n",
        ];

        yield 'multiline array with end of line comment' => [
            "<?php\n\$foo = [\n    \$bar, // bar\n    \$baz\n];\n",
            "<?php\n\$foo = [\$bar, // bar\n    \$baz];\n",
        ];

        yield 'multiline array with end of line comment before closing bracket' => [
            "<?php\n\$foo = [\n    \$bar,\n    \$baz // baz\n];\n",
            "<?php\n\$foo = [\$bar,\n    \$baz // baz\n];\n",
        ];

        yield 'multiline array with block comment' => [
            "<?php\n\$foo = [\n    \$bar, /* bar */\n    \$baz,\n    \$qux\n];\n",
            "<?php\n\$foo = [\$bar, /* bar */ \$baz,\n    \$qux];\n",
        ];

        yield 'multiline array with heredoc elements' => [
            "<?php\n\$foo = [\n    <<<'EOF'\n    bar\n    EOF,\n    <<<'EOF'\n    baz\n    EOF\n];\n",
            "<?php\n\$foo = [<<<'EOF'\n    bar\n    EOF, <<<'EOF'\n    baz\n    EOF];\n",
        ];

        yield 'multiline array with single heredoc element' => [
            "<?php\n\$foo = [\n    <<<'EOF'\n    bar\n    EOF\n];\n",
            "<?php\n\$foo = [<<<'EOF'\n    bar\n    EOF];\n",
        ];

        yield 'single line array with heredoc in nested call' => [
            "<?php\n\$foo = [bar(<<<'EOF'\n    baz\n    EOF), \$qux];\n",
        ];

        yield 'multiline destructuring is not changed' => [
            "<?php\n[\$bar,\n    \$baz] = \$foo;\n",
        ];

        yield 'multiline array as function argument' => [
            "<?php\nfoo([\n    \$bar,\n    \$baz\n]);\n",
            "<?php\nfoo([\$bar,\n    \$baz]);\n",
        ];

        yield 'array type declaration is not changed' => [
            "<?php\nfunction foo(array \$bar,\n    array \$baz) {}\n",
        ];

        yield 'multiline array on the line of the opening tag' => [
            "<?php \$foo = [\n    \$bar,\n    \$baz\n];\n",
            "<?php \$foo = [\$bar,\n    \$baz];\n",
        ];

        yield 'multiline array after inline HTML on the line of the opening tag is not changed' => [
            "foo\n<?php \$foo = [\$bar,\n    \$baz];\n",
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
            "<?php\r\n\$foo = [\r\n\t\$bar,\r\n\t\$baz\r\n];\r\n",
            "<?php\r\n\$foo = [\$bar,\r\n\t\$baz];\r\n",
        ];
    }
}
