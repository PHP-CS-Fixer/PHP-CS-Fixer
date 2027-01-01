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

use PhpCsFixer\Fixer\LanguageConstruct\IsNullFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\LanguageConstruct\IsNullFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\LanguageConstruct\IsNullFixer>
 *
 * @author Vladimir Reznichenko <kalessil@gmail.com>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(IsNullFixer::class)]
final class IsNullFixerTest extends AbstractFixerTestCase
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
     * @return iterable<int, array{0: string, 1?: string}>
     */
    public static function provideFixCases(): iterable
    {
        $multiLinePatternToFix = <<<'FIX'
            <?php $x =
            is_null

            (
                json_decode
                (
                    $x
                )

            )

            ;
            FIX;
        $multiLinePatternFixed = <<<'FIXED'
            <?php $x =
            null === json_decode
                (
                    $x
                )

            ;
            FIXED;

        yield ['<?php $x = "is_null";'];

        yield ['<?php $x = ClassA::is_null(json_decode($x));'];

        yield ['<?php $x = ScopeA\is_null(json_decode($x));'];

        yield ['<?php $x = namespace\is_null(json_decode($x));'];

        yield ['<?php $x = $object->is_null(json_decode($x));'];

        yield ['<?php $x = new \is_null(json_decode($x));'];

        yield ['<?php $x = new is_null(json_decode($x));'];

        yield ['<?php $x = new ScopeB\is_null(json_decode($x));'];

        yield ['<?php is_nullSmth(json_decode($x));'];

        yield ['<?php smth_is_null(json_decode($x));'];

        yield ['<?php namespace Foo; function &is_null($x) { return null === $x; }'];

        yield ['<?php "SELECT ... is_null(json_decode($x)) ...";'];

        yield ['<?php "test" . "is_null" . "in concatenation";'];

        yield ['<?php $x = null === json_decode($x);', '<?php $x = is_null(json_decode($x));'];

        yield ['<?php $x = null !== json_decode($x);', '<?php $x = !is_null(json_decode($x));'];

        yield ['<?php $x = null !== json_decode($x);', '<?php $x = ! is_null(json_decode($x));'];

        yield ['<?php $x = null !== json_decode($x);', '<?php $x = ! is_null( json_decode($x) );'];

        yield ['<?php $x = null === json_decode($x);', '<?php $x = \is_null(json_decode($x));'];

        yield ['<?php $x = null !== json_decode($x);', '<?php $x = !\is_null(json_decode($x));'];

        yield ['<?php $x = null !== json_decode($x);', '<?php $x = ! \is_null(json_decode($x));'];

        yield ['<?php $x = null !== json_decode($x);', '<?php $x = ! \is_null( json_decode($x) );'];

        yield ['<?php $x = (null === json_decode($x)).".dist";', '<?php $x = is_null(json_decode($x)).".dist";'];

        yield ['<?php $x = (null !== json_decode($x)).".dist";', '<?php $x = !is_null(json_decode($x)).".dist";'];

        yield ['<?php $x = (null === json_decode($x)).".dist";', '<?php $x = \is_null(json_decode($x)).".dist";'];

        yield ['<?php $x = (null !== json_decode($x)).".dist";', '<?php $x = !\is_null(json_decode($x)).".dist";'];

        yield [$multiLinePatternFixed, $multiLinePatternToFix];

        yield [
            '<?php $x = /**/null === /**/ /** x*//**//** */json_decode($x)/***//*xx*/;',
            '<?php $x = /**/is_null/**/ /** x*/(/**//** */json_decode($x)/***/)/*xx*/;',
        ];

        yield [
            '<?php $x = null === (null === $x ? z(null === $y) : z(null === $z));',
            '<?php $x = is_null(is_null($x) ? z(is_null($y)) : z(is_null($z)));',
        ];

        yield [
            '<?php $x = null === ($x = array());',
            '<?php $x = is_null($x = array());',
        ];

        yield [
            '<?php null === a(null === a(null === a(null === b())));',
            '<?php \is_null(a(\is_null(a(\is_null(a(\is_null(b())))))));',
        ];

        yield [
            '<?php $d= null === ($a)/*=?*/?>',
            "<?php \$d= is_null(\n(\$a)/*=?*/\n)?>",
        ];

        yield [
            '<?php is_null()?>',
        ];

        // edge cases: is_null wrapped into a binary operations
        yield [
            '<?php $result = (false === (null === $a)); ?>',
            '<?php $result = (false === is_null($a)); ?>',
        ];

        yield [
            '<?php $result = ((null === $a) === false); ?>',
            '<?php $result = (is_null($a) === false); ?>',
        ];

        yield [
            '<?php $result = (false !== (null === $a)); ?>',
            '<?php $result = (false !== is_null($a)); ?>',
        ];

        yield [
            '<?php $result = ((null === $a) !== false); ?>',
            '<?php $result = (is_null($a) !== false); ?>',
        ];

        yield [
            '<?php $result = (false == (null === $a)); ?>',
            '<?php $result = (false == is_null($a)); ?>',
        ];

        yield [
            '<?php $result = ((null === $a) == false); ?>',
            '<?php $result = (is_null($a) == false); ?>',
        ];

        yield [
            '<?php $result = (false != (null === $a)); ?>',
            '<?php $result = (false != is_null($a)); ?>',
        ];

        yield [
            '<?php $result = ((null === $a) != false); ?>',
            '<?php $result = (is_null($a) != false); ?>',
        ];

        yield [
            '<?php $result = (false <> (null === $a)); ?>',
            '<?php $result = (false <> is_null($a)); ?>',
        ];

        yield [
            '<?php $result = ((null === $a) <> false); ?>',
            '<?php $result = (is_null($a) <> false); ?>',
        ];

        yield [
            '<?php if (null === $x) echo "foo"; ?>',
            '<?php if (is_null($x)) echo "foo"; ?>',
        ];

        // check with logical operator
        yield [
            '<?php if (null === $x && $y) echo "foo"; ?>',
            '<?php if (is_null($x) && $y) echo "foo"; ?>',
        ];

        yield [
            '<?php if (null === $x || $y) echo "foo"; ?>',
            '<?php if (is_null($x) || $y) echo "foo"; ?>',
        ];

        yield [
            '<?php if (null === $x xor $y) echo "foo"; ?>',
            '<?php if (is_null($x) xor $y) echo "foo"; ?>',
        ];

        yield [
            '<?php if (null === $x and $y) echo "foo"; ?>',
            '<?php if (is_null($x) and $y) echo "foo"; ?>',
        ];

        yield [
            '<?php if (null === $x or $y) echo "foo"; ?>',
            '<?php if (is_null($x) or $y) echo "foo"; ?>',
        ];

        yield [
            '<?php if ((null === $u or $v) and ($w || null === $x) xor (null !== $y and $z)) echo "foo"; ?>',
            '<?php if ((is_null($u) or $v) and ($w || is_null($x)) xor (!is_null($y) and $z)) echo "foo"; ?>',
        ];

        // edge cases: $isContainingDangerousConstructs, $wrapIntoParentheses
        yield [
            '<?php null === ($a ? $x : $y);',
            '<?php is_null($a ? $x : $y);',
        ];

        yield [
            '<?php $a === (null === $x);',
            '<?php $a === is_null($x);',
        ];

        yield [
            '<?php $a === (null === ($a ? $x : $y));',
            '<?php $a === is_null($a ? $x : $y);',
        ];

        yield [
            '<?php null !== ($a ?? null);',
            '<?php !is_null($a ?? null);',
        ];

        yield [
            '<?php null === $x;',
            '<?php is_null($x, );',
        ];

        yield [
            '<?php null === $x;',
            '<?php is_null( $x , );',
        ];

        yield [
            '<?php null === a(null === a(null === a(null === b(), ), ), );',
            '<?php \is_null(a(\is_null(a(\is_null(a(\is_null(b(), ), ), ), ), ), ), );',
        ];

        yield [
            '<?php if ((null === $u or $v) and ($w || null === $x) xor (null !== $y and $z)) echo "foo"; ?>',
            '<?php if ((is_null($u, ) or $v) and ($w || is_null($x, )) xor (!is_null($y, ) and $z)) echo "foo"; ?>',
        ];

        // edge cases: $isContainingDangerousConstructs, $wrapIntoParentheses
        yield [
            '<?php null === ($a ? $x : $y );',
            '<?php is_null($a ? $x : $y, );',
        ];

        yield [
            '<?php $a === (null === $x);',
            '<?php $a === is_null($x, );',
        ];

        yield [
            '<?php $a === (null === ($a ? $x : $y ));',
            '<?php $a === is_null($a ? $x : $y, );',
        ];

        yield [
            '<?php $a === (int) (null === $x) + (int) (null !== $y);',
            '<?php $a === (int) is_null($x) + (int) !is_null($y);',
        ];

        // edge cases: operators which are evaluated before `===`
        yield [
            '<?php $a = "foo".(null === $b)."bar";',
            '<?php $a = "foo".is_null($b)."bar";',
        ];

        yield [
            '<?php $a = (null === $b) + (null !== $c) - 1;',
            '<?php $a = is_null($b) + !is_null($c) - 1;',
        ];

        yield [
            '<?php $a = 2 * (null === $b) % 3;',
            '<?php $a = 2 * is_null($b) % 3;',
        ];

        yield [
            '<?php $a = (null === $b) <=> (null === $c);',
            '<?php $a = is_null($b) <=> is_null($c);',
        ];

        yield [
            '<?php $a = (null === $b) < (null === ($c ?: $d));',
            '<?php $a = is_null($b) < is_null($c ?: $d);',
        ];

        yield [
            '<?php $a = 1 << (null === $b) | (null === $c) << 1;',
            '<?php $a = 1 << is_null($b) | is_null($c) << 1;',
        ];

        yield [
            '<?php $a = @(null === $b);',
            '<?php $a = @is_null($b);',
        ];

        yield [
            '<?php $a = !(null !== $b);',
            '<?php $a = !!is_null($b);',
        ];

        yield [
            '<?php $a = -(null === $b);',
            '<?php $a = -\is_null($b);',
        ];

        yield [
            '<?php $a = null === $b & null === $c | null === $d ?: null === $e;',
            '<?php $a = is_null($b) & is_null($c) | is_null($d) ?: is_null($e);',
        ];

        // edge cases: operators inside the argument which are evaluated after `===`
        yield [
            '<?php $a = null === ($b && $c);',
            '<?php $a = is_null($b && $c);',
        ];

        yield [
            '<?php $a = null !== ($b or $c);',
            '<?php $a = !is_null($b or $c);',
        ];

        yield [
            '<?php $a = null === ($b == $c);',
            '<?php $a = is_null($b == $c);',
        ];

        yield [
            '<?php $a = null === ($b <=> $c);',
            '<?php $a = is_null($b <=> $c);',
        ];

        yield [
            '<?php $a = null === ($b & $c) || null === ($b & 1) || null === ($b | $c) || null === ($b ^ $c);',
            '<?php $a = is_null($b & $c) || is_null($b & 1) || is_null($b | $c) || is_null($b ^ $c);',
        ];

        yield [
            '<?php $a = null === ($b ??= $c) && $d;',
            '<?php $a = is_null($b ??= $c) && $d;',
        ];

        yield [
            '<?php $a = null === (include $b) && $c;',
            '<?php $a = is_null(include $b) && $c;',
        ];

        yield [
            '<?php function foo() { return null === (yield $a) && $b; }',
            '<?php function foo() { return is_null(yield $a) && $b; }',
        ];

        yield [
            '<?php $a = null === (fn () => $b) && $c;',
            '<?php $a = is_null(fn () => $b) && $c;',
        ];

        yield [
            '<?php $a = null === foo($b && $c, $d ?: $e)[$f == $g] && null === ($b ? $c : $d)->foo;',
            '<?php $a = is_null(foo($b && $c, $d ?: $e)[$f == $g]) && is_null(($b ? $c : $d)->foo);',
        ];

        yield [
            '<?php $a = null === $b + $c || null === $b . $c || null === $b < $c || null === !$b;',
            '<?php $a = is_null($b + $c) || is_null($b . $c) || is_null($b < $c) || is_null(!$b);',
        ];

        // argument unpacking
        yield [
            '<?php $a = is_null(...$args);',
        ];

        yield [
            '<?php $a = !is_null(...$args);',
        ];

        yield [
            '<?php $a = \is_null(...$args);',
        ];

        yield [
            '<?php $a = null === strlen(...$args);',
            '<?php $a = is_null(strlen(...$args));',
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
        yield 'named argument matching the parameter name is fixed' => [
            '<?php $x = null === $y;',
            '<?php $x = is_null(value: $y);',
        ];

        yield 'inverted named argument matching the parameter name is fixed' => [
            '<?php $x = null !== $y;',
            '<?php $x = !is_null(value: $y);',
        ];

        yield 'named argument with extra whitespace and trailing comma is fixed' => [
            '<?php $x = null === $y;',
            '<?php $x = is_null(  value:   $y ,  );',
        ];

        yield 'named argument wrapping an expression is fixed' => [
            '<?php $x = null === ($y ?? $z);',
            '<?php $x = is_null(value: $y ?? $z);',
        ];

        yield 'named argument not matching the parameter name is left untouched' => [
            '<?php $x = is_null(notValue: $y);',
        ];

        yield 'named argument matching the parameter name only case-insensitively is left untouched' => [
            '<?php $x = is_null(Value: $y);',
        ];

        yield 'named argument in a nested call is still fixed' => [
            '<?php $x = null === strlen(string: $y);',
            '<?php $x = is_null(strlen(string: $y));',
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
     * @return iterable<string, array{string}>
     */
    public static function provideFix81Cases(): iterable
    {
        yield 'first-class callable' => [
            '<?php array_filter([], is_null(...));',
        ];

        yield 'first-class callable with leading slash' => [
            '<?php array_filter([], \is_null(...));',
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
        yield 'variadic placeholder after a named value' => [
            '<?php $f = is_null(value: $value, ... /* rest */,);',
        ];

        yield 'variadic placeholder in a nested call' => [
            '<?php $x = null === foo(1, ...);',
            '<?php $x = is_null(foo(1, ...));',
        ];

        yield 'variadic placeholder after a value' => [
            '<?php $f = is_null(42, ...);',
        ];

        yield 'partial function application placeholder' => [
            '<?php $f = is_null(?);',
        ];

        yield 'partial function application placeholder with leading slash' => [
            '<?php $f = \is_null(?);',
        ];

        yield 'partial function application placeholder as named argument' => [
            '<?php $f = is_null(value: ?);',
        ];

        yield 'partial function application placeholder next to call with value' => [
            '<?php $f = is_null(?); $x = null === $y;',
            '<?php $f = is_null(?); $x = is_null($y);',
        ];
    }
}
