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

namespace PhpCsFixer\Tests\Fixer\LanguageConstruct;

use PhpCsFixer\Fixer\LanguageConstruct\ExitParenthesesFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\LanguageConstruct\ExitParenthesesFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\LanguageConstruct\ExitParenthesesFixer>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(ExitParenthesesFixer::class)]
final class ExitParenthesesFixerTest extends AbstractFixerTestCase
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
     * @return iterable<string, array{0: string, 1?: null|string}>
     */
    public static function provideFixCases(): iterable
    {
        yield 'bare exit statement' => [
            '<?php exit();',
            '<?php exit;',
        ];

        yield 'bare die statement' => [
            '<?php die();',
            '<?php die;',
        ];

        yield 'uppercase exit preserves casing' => [
            '<?php EXIT();',
            '<?php EXIT;',
        ];

        yield 'mixed case die preserves casing' => [
            '<?php Die();',
            '<?php Die;',
        ];

        yield 'exit already with empty parentheses' => [
            '<?php exit();',
        ];

        yield 'exit with argument' => [
            '<?php exit(0);',
        ];

        yield 'die with string argument' => [
            '<?php die("bye");',
        ];

        yield 'exit inside if with no braces' => [
            '<?php if ($x) exit();',
            '<?php if ($x) exit;',
        ];

        yield 'exit and die inside braced if branches' => [
            '<?php if ($x) { exit(); } else { die(); }',
            '<?php if ($x) { exit; } else { die; }',
        ];

        yield 'die inside if with no braces' => [
            '<?php if ($x) die();',
            '<?php if ($x) die;',
        ];

        yield 'exit inside arrow function' => [
            '<?php $f = fn () => exit();',
            '<?php $f = fn () => exit;',
        ];

        yield 'exit followed by closing tag' => [
            "<?php exit()?>\n",
            "<?php exit?>\n",
        ];

        yield 'die followed by closing tag' => [
            "<?php die()?>\n",
            "<?php die?>\n",
        ];

        yield 'exit with space before semicolon' => [
            '<?php exit() ;',
            '<?php exit ;',
        ];

        yield 'exit with newline before semicolon' => [
            "<?php exit()\n;",
            "<?php exit\n;",
        ];

        yield 'string containing exit is not touched' => [
            '<?php $x = "exit";',
        ];

        yield 'comment containing exit is not touched' => [
            "<?php // exit;\n\$x = 1;",
        ];

        yield 'heredoc containing exit is not touched' => [
            "<?php \$x = <<<EOT\nexit\nEOT;\n",
        ];

        yield 'multiple exits on separate lines' => [
            "<?php\nif (\$a) exit();\nif (\$b) die();\n",
            "<?php\nif (\$a) exit;\nif (\$b) die;\n",
        ];

        yield 'nested ternary with exit' => [
            '<?php $x ? exit() : null;',
            '<?php $x ? exit : null;',
        ];

        yield 'exit with comment between keyword and semicolon' => [
            '<?php exit() /* done */ ;',
            '<?php exit /* done */ ;',
        ];

        yield 'exit with comment before existing argument parentheses' => [
            '<?php exit /* argument */ (0);',
        ];

        yield 'die with newline and comment before existing argument parentheses' => [
            "<?php die\n/* argument */ (\"bye\");",
        ];

        yield 'exit with parenthesis on next line already' => [
            "<?php exit\n(0);",
        ];

        yield 'class constant named exit is not touched' => [
            '<?php class Foo { const EXIT = 1; } Foo::EXIT;',
        ];

        yield 'class constant access to exit is not touched' => [
            '<?php echo Foo::exit;',
        ];

        yield 'property named exit on object is not touched' => [
            '<?php $foo->exit;',
        ];

        yield 'method call named exit is not touched' => [
            '<?php $foo->exit();',
        ];

        yield 'switch case label exit is not touched' => [
            '<?php switch ($x) { case exit: break; }',
        ];

        yield 'switch case label uppercase exit is not touched' => [
            '<?php switch ($x) { case EXIT: break; }',
        ];

        yield 'switch case label with intervening comment is not touched' => [
            '<?php switch ($x) { case /* label */ exit: break; }',
        ];

        yield 'exit in switch case body is fixed' => [
            '<?php switch ($x) { case 1: exit(); }',
            '<?php switch ($x) { case 1: exit; }',
        ];

        yield 'exit with class instantiation argument' => [
            '<?php exit(new Foo());',
        ];

        yield 'die with class instantiation argument' => [
            '<?php die(new Foo());',
        ];

        yield 'exit with class instantiation argument without parentheses' => [
            '<?php exit(new Foo);',
        ];

        yield 'exit with space before class instantiation argument' => [
            '<?php exit (new Foo());',
        ];

        yield 'exit with comment before class instantiation argument' => [
            '<?php exit /* c */ (new Foo());',
        ];

        yield 'exit with newline before class instantiation argument' => [
            "<?php exit\n(new Foo());",
        ];

        yield 'exit with anonymous class instantiation argument' => [
            '<?php exit(new class() {});',
        ];

        yield 'exit with wrapped class instantiation invoked' => [
            '<?php exit((new Foo())());',
        ];

        yield 'exit in assignment expression' => [
            '<?php $result = exit();',
            '<?php $result = exit;',
        ];

        yield 'exit and die in nested conditional expression' => [
            '<?php $result = $condition ? exit() : die();',
            '<?php $result = $condition ? exit : die;',
        ];

        yield 'exit inside loop after conditional break' => [
            '<?php while ($condition) { if ($stop) break; exit(); }',
            '<?php while ($condition) { if ($stop) break; exit; }',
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
     * @return iterable<string, array{0: string, 1?: null|string}>
     */
    public static function provideFix80Cases(): iterable
    {
        yield 'exit inside match arm' => [
            "<?php match (\$x) {\n    1 => exit(),\n    default => null,\n};",
            "<?php match (\$x) {\n    1 => exit,\n    default => null,\n};",
        ];

        yield 'namespace-qualified exit is not touched' => [
            '<?php \exit;',
        ];

        yield 'namespace-qualified die is not touched' => [
            '<?php \die;',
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
     * @return iterable<string, array{0: string, 1?: null|string}>
     */
    public static function provideFix81Cases(): iterable
    {
        yield 'enum case named exit is not touched' => [
            '<?php enum E { case EXIT; }',
        ];
    }

    /**
     * @dataProvider provideFix84Cases
     *
     * @requires PHP >= 8.4.0
     */
    #[DataProvider('provideFix84Cases')]
    #[RequiresPhp('>= 8.4.0')]
    public function testFix84(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{0: string, 1?: null|string}>
     */
    public static function provideFix84Cases(): iterable
    {
        yield 'exit with method call on class instantiation argument' => [
            '<?php exit(new Foo()->bar());',
        ];

        yield 'exit with invoked class instantiation argument' => [
            '<?php exit(new Foo()());',
        ];
    }
}
