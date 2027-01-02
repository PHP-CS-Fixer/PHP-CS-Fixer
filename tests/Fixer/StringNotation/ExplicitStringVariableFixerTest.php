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

namespace PhpCsFixer\Tests\Fixer\StringNotation;

use PhpCsFixer\Fixer\StringNotation\ExplicitStringVariableFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\StringNotation\ExplicitStringVariableFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\StringNotation\ExplicitStringVariableFixer>
 *
 * @author Filippo Tessarotto <zoeslam@gmail.com>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(ExplicitStringVariableFixer::class)]
final class ExplicitStringVariableFixerTest extends AbstractFixerTestCase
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
        $input = $expected = '<?php';

        for ($inc = 1; $inc < 15; ++$inc) {
            $expected .= " \$var{$inc} = \"My name is {\$name}!\";";
            $input .= " \$var{$inc} = \"My name is \$name!\";";
        }

        yield [
            $expected,
            $input,
        ];

        yield [
            '<?php $a = "My name is {$name}!";',
            '<?php $a = "My name is $name!";',
        ];

        yield 'adjacent variables with different offset types' => [
            '<?php echo "{$a}{$b[0]}{$c[\'key\']}{$d[$i]}{$e}";',
            '<?php echo "$a$b[0]$c[key]$d[$i]$e";',
        ];

        yield [
            '<?php "My name is {$james}{$bond}!";',
            '<?php "My name is $james$bond!";',
        ];

        yield [
            '<?php $a = <<<EOF
My name is {$name}!
EOF;
',
            '<?php $a = <<<EOF
My name is $name!
EOF;
',
        ];

        yield [
            '<?php $a = "{$b}";',
            '<?php $a = "$b";',
        ];

        yield [
            '<?php $a = "{$b} start";',
            '<?php $a = "$b start";',
        ];

        yield [
            '<?php $a = "end {$b}";',
            '<?php $a = "end $b";',
        ];

        yield [
            '<?php $a = <<<EOF
{$b}
EOF;
',
            '<?php $a = <<<EOF
$b
EOF;
',
        ];

        yield ['<?php $a = \'My name is $name!\';'];

        yield ['<?php $a = "My name is " . $name;'];

        yield ['<?php $a = "My name is {$name}!";'];

        yield [
            '<?php $a = <<<EOF
My name is {$name}!
EOF;
',
        ];

        yield ['<?php $a = "My name is {$user->name}";'];

        yield [
            '<?php $a = <<<EOF
My name is {$user->name}
EOF;
',
        ];

        yield [
            '<?php $a = <<<\'EOF\'
$b
EOF;
',
        ];

        yield [
            '<?php $a = "My name is {$object->property} !";',
            '<?php $a = "My name is $object->property !";',
        ];

        yield [
            '<?php $a = "My name is {$array[1]} !";',
            '<?php $a = "My name is $array[1] !";',
        ];

        yield 'numeric keys' => [
            '<?php $a = "{$b[0]} {$b[12]} {$b[-1]} {$b[9223372036854775807]}";',
            '<?php $a = "$b[0] $b[12] $b[-1] $b[9223372036854775807]";',
        ];

        yield 'numeric keys that are strings' => [
            '<?php $a = "{$b[\'08\']} {$b[\'007\']} {$b[\'0x1\']} {$b[\'-0x1\']} {$b[\'0b1\']} {$b[\'1_000\']} {$b[\'-0\']} {$b[\'-08\']} {$b[\'9223372036854775808\']}";',
            '<?php $a = "$b[08] $b[007] $b[0x1] $b[-0x1] $b[0b1] $b[1_000] $b[-0] $b[-08] $b[9223372036854775808]";',
        ];

        yield 'numeric keys that are strings in heredoc' => [
            '<?php $a = <<<EOF
{$b[\'08\']} {$b[\'-0\']} {$b[1]}
EOF;
',
            '<?php $a = <<<EOF
$b[08] $b[-0] $b[1]
EOF;
',
        ];

        yield 'variable followed by dollar brace' => [
            '<?php $a = "{$b}${c} {$b[0]}${c} {$b->d}${c} {$b}${c[0]} {$b}${c}{$d}";',
            '<?php $a = "$b${c} $b[0]${c} $b->d${c} $b${c[0]} $b${c}$d";',
        ];

        yield 'variable followed by dollar brace with expression' => [
            '<?php $a = "{$b}${$c} {$b}${c[\'k\']} {$b}${c . \'x\'} {$b}${c}${c} {$b}{$c}${c}";',
            '<?php $a = "$b${$c} $b${c[\'k\']} $b${c . \'x\'} $b${c}${c} $b{$c}${c}";',
        ];

        yield 'variable followed by dollar brace in heredoc' => [
            '<?php $a = <<<EOF
{$b}${c}
EOF;
',
            '<?php $a = <<<EOF
$b${c}
EOF;
',
        ];

        yield 'variable directly after explicit variable' => [
            '<?php $a = "{$b}{$c} {$b}{$c[0]} {$b[$d]}{$c[$d]} {$b->c}{$d->e} {$b}{$c}{$d}{$e}{$f}";',
            '<?php $a = "{$b}$c {$b}$c[0] {$b[$d]}$c[$d] {$b->c}$d->e {$b}$c$d{$e}$f";',
        ];

        yield 'variable directly after dollar brace' => [
            '<?php $a = "${b}{$c} ${b[0]}{$c[0]} ${b}{$c->d} ${b}{$c}${d}{$e}";',
            '<?php $a = "${b}$c ${b[0]}$c[0] ${b}$c->d ${b}$c${d}$e";',
        ];

        yield 'variable directly after explicit variable in heredoc' => [
            '<?php $a = <<<EOF
{$b}{$c}
${b}{$c}
EOF;
',
            '<?php $a = <<<EOF
{$b}$c
${b}$c
EOF;
',
        ];

        yield 'variable directly after explicit variable in backticks' => [
            '<?php $a = `{$b}$c ${b}$c`;',
        ];

        yield 'dollar sign before variable' => [
            '<?php $a = "\${$b} \${$b[0]} \${$b->c} \\\\\${$b} \${$b}";',
            '<?php $a = "$$b $$b[0] $$b->c \\\$$b \$$b";',
        ];

        yield 'dollar sign before variable in heredoc' => [
            '<?php $a = <<<EOF
\${$b}
EOF;
',
            '<?php $a = <<<EOF
$$b
EOF;
',
        ];

        yield [
            '<?php $a = "My name is {$array[\'foo\']} !";',
            '<?php $a = "My name is $array[foo] !";',
        ];

        yield [
            '<?php $a = "My name is {$array[$foo]} !";',
            '<?php $a = "My name is $array[$foo] !";',
        ];

        yield [
            '<?php $a = "My name is {$array[$foo]}[{$bar}] !";',
            '<?php $a = "My name is $array[$foo][$bar] !";',
        ];

        yield [
            '<?php $a = "Closure not allowed {$closure}() text";',
            '<?php $a = "Closure not allowed $closure() text";',
        ];

        yield [
            '<?php $a = "Complex object chaining not allowed {$object->property}->method()->array[1] text";',
            '<?php $a = "Complex object chaining not allowed $object->property->method()->array[1] text";',
        ];

        yield [
            '<?php $a = "Complex array chaining not allowed {$array[1]}[2][MY_CONSTANT] text";',
            '<?php $a = "Complex array chaining not allowed $array[1][2][MY_CONSTANT] text";',
        ];

        yield [
            '<?php $a = "Concatenation: {$james}{$bond}{$object->property}{$array[1]}!";',
            '<?php $a = "Concatenation: $james$bond$object->property$array[1]!";',
        ];

        yield [
            '<?php $a = "{$a->b} start";',
            '<?php $a = "$a->b start";',
        ];

        yield [
            '<?php $a = "end {$a->b}";',
            '<?php $a = "end $a->b";',
        ];

        yield [
            '<?php $a = "{$a[1]} start";',
            '<?php $a = "$a[1] start";',
        ];

        yield [
            '<?php $a = "end {$a[1]}";',
            '<?php $a = "end $a[1]";',
        ];

        yield [
            '<?php $a = b"{$a->b} start";',
            '<?php $a = b"$a->b start";',
        ];

        yield [
            '<?php $a = b"end {$a->b}";',
            '<?php $a = b"end $a->b";',
        ];

        yield [
            '<?php $a = b"{$a[1]} start";',
            '<?php $a = b"$a[1] start";',
        ];

        yield [
            '<?php $a = b"end {$a[1]}";',
            '<?php $a = b"end $a[1]";',
        ];

        yield [
            '<?php $a = B"{$a->b} start";',
            '<?php $a = B"$a->b start";',
        ];

        yield [
            '<?php $a = B"end {$a->b}";',
            '<?php $a = B"end $a->b";',
        ];

        yield [
            '<?php $a = B"{$a[1]} start";',
            '<?php $a = B"$a[1] start";',
        ];

        yield [
            '<?php $a = B"end {$a[1]}";',
            '<?php $a = B"end $a[1]";',
        ];

        yield [
            '<?php $a = "*{$a[0]}{$b[1]}X{$c[2]}{$d[3]}";',
            '<?php $a = "*$a[0]$b[1]X$c[2]$d[3]";',
        ];

        yield [
            '<?php $a = "{$a[$i]}{$b[$i]}{$c[0]}{$d[$j]}{$e}";',
            '<?php $a = "$a[$i]$b[$i]$c[0]$d[$j]$e";',
        ];

        yield [
            '<?php $a = "{$a[$i]}${b}{$c[$i]}{$d}{$e}${f}";',
            '<?php $a = "$a[$i]${b}$c[$i]{$d}$e${f}";',
        ];

        yield [
            '<?php $a = `echo $foo`;',
        ];

        yield [
            '<?php $a = "My name is {$name}!"; $a = `echo $foo`; $a = "{$a->b} start";',
            '<?php $a = "My name is $name!"; $a = `echo $foo`; $a = "$a->b start";',
        ];

        yield [
            '<?php $mobileNumberVisible = "***-***-{$last4Digits[0]}{$last4Digits[1]}-{$last4Digits[2]}{$last4Digits[3]}";',
            '<?php $mobileNumberVisible = "***-***-$last4Digits[0]$last4Digits[1]-$last4Digits[2]$last4Digits[3]";',
        ];

        yield [
            '<?php $pair = "{$foo} {$bar[0]}";',
            '<?php $pair = "$foo {$bar[0]}";',
        ];

        yield [
            '<?php $pair = "{$foo}{$bar[0]}";',
            '<?php $pair = "$foo{$bar[0]}";',
        ];

        yield [
            '<?php $a = "My name is {$array[-1]} !";',
            '<?php $a = "My name is $array[-1] !";',
        ];

        yield [
            '<?php $a = "{$a[-1]} start";',
            '<?php $a = "$a[-1] start";',
        ];

        yield [
            '<?php $a = "end {$a[-1]}";',
            '<?php $a = "end $a[-1]";',
        ];

        yield [
            '<?php $a = b"end {$a[-1]}";',
            '<?php $a = b"end $a[-1]";',
        ];

        yield [
            '<?php $a = B"end {$a[-1]}";',
            '<?php $a = B"end $a[-1]";',
        ];
    }

    /**
     * @dataProvider provideFix81Cases
     *
     * @requires PHP >= 8.1.0
     */
    #[DataProvider('provideFix81Cases')]
    #[RequiresPhp('>= 8.1.0')]
    public function testFix81(string $expected, string $input): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideFix81Cases(): iterable
    {
        yield 'explicit octal numeric keys that are strings' => [
            '<?php $a = "{$b[\'0o7\']} {$b[\'0O7\']} {$b[\'-0o7\']}";',
            '<?php $a = "$b[0o7] $b[0O7] $b[-0o7]";',
        ];
    }
}
