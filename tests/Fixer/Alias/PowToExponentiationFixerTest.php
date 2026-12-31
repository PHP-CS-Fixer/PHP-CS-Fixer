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

namespace PhpCsFixer\Tests\Fixer\Alias;

use PhpCsFixer\AbstractFunctionReferenceFixer;
use PhpCsFixer\Fixer\Alias\PowToExponentiationFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\AbstractFunctionReferenceFixer
 * @covers \PhpCsFixer\Fixer\Alias\PowToExponentiationFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\Alias\PowToExponentiationFixer>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(AbstractFunctionReferenceFixer::class)]
#[CoversClass(PowToExponentiationFixer::class)]
final class PowToExponentiationFixerTest extends AbstractFixerTestCase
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
        yield [
            '<?php 1**2;',
            '<?php pow(1,2);',
        ];

        yield [
            '<?php 1**2?>',
            '<?php pow(1,2)?>',
        ];

        yield [
            '<?php 1.2**2.3;',
            '<?php pow(1.2,2.3);',
        ];

        yield [
            '<?php echo (-2)** 3;',
            '<?php echo pow(-2, 3);',
        ];

        yield [
            '<?php echo (-2)**( -3);',
            '<?php echo pow(-2, -3);',
        ];

        yield [
            '<?php echo (-2)**( 1-3);',
            '<?php echo pow(-2, 1-3);',
        ];

        yield [
            '<?php echo (-2)**( -1-3);',
            '<?php echo pow(-2, -1-3);',
        ];

        yield [
            '<?php $a = 3** +2;',
            '<?php $a = pow(3, +2);',
        ];

        yield [
            '<?php $a--**++$b;',
            '<?php pow($a--,++$b);',
        ];

        yield [
            '<?php 1//
                #
                **2/**/ /**  */;',
            '<?php pow(1//
                #
                ,2/**/ /**  */);',
        ];

        yield [
            '<?php /**/a(3/**/,4)**$pow;//pow(1,2);',
            '<?php pow/**/(a(3/**/,4),$pow);//pow(1,2);',
        ];

        yield [
            '<?php \a\pow(5,6);7**8?>',
            '<?php \a\pow(5,6);pow(7,8)?>',
        ];

        yield [
            '<?php (9**10)**(11**12);',
            '<?php pow(pow(9,10),pow(11,12));',
        ];

        yield [
            '<?php $x = ($a** 2)**( ($b + 1)** 2);',
            '<?php $x = pow(pow($a, 2), pow($b + 1, 2));',
        ];

        yield [
            '<?php $x = (($a + 1)** 2)**( ($b + 1)** 2);',
            '<?php $x = pow(pow($a + 1, 2), pow($b + 1, 2));',
        ];

        yield [
            '<?php $x = ($a** 2 + ($b + 1)** 2)** 3;',
            '<?php $x = pow(pow($a, 2) + pow($b + 1, 2), 3);',
        ];

        yield [
            '<?php $x = foo($a** 2)** bar(($b + 1)**( $c + 1), $d** 2);',
            '<?php $x = pow(foo(pow($a, 2)), bar(pow($b + 1, $c + 1), pow($d, 2)));',
        ];

        yield [
            '<?php $x = ($a** 2)**( ($b** 2)**( ($c + 1)** 2));',
            '<?php $x = pow(pow($a, 2), pow(pow($b, 2), pow($c + 1, 2)));',
        ];

        yield [
            '<?php (1 + 2)**( 3 * 4);',
            '<?php pow(1 + 2, 3 * 4);',
        ];

        yield [
            '<?php ($b = 4)** 3;',
            '<?php pow($b = 4, 3);',
        ];

        yield [
            '<?php 13**14;',
            '<?php \pow(13,14);',
        ];

        yield [
            '<?php $a = 15 + (16** 17)** 18;',
            '<?php $a = 15 + \pow(\pow(16, 17), 18);',
        ];

        yield [
            '<?php $a = $b** $c($d + 1);',
            '<?php $a = pow($b, $c($d + 1));',
        ];

        yield [
            '<?php $a = ($a+$b)** ($c-$d);',
            '<?php $a = pow(($a+$b), ($c-$d));',
        ];

        yield [
            "<?php \$a = 2**( '1'.'2'). 2;",
            "<?php \$a = pow(2, '1'.'2'). 2;",
        ];

        yield [
            '<?php A::B** 2;\A\B\C::B** 2;',
            '<?php pow(A::B, 2);pow(\A\B\C::B, 2);',
        ];

        yield [
            '<?php $obj->{$bar}** $obj->{$foo};',
            '<?php pow($obj->{$bar}, $obj->{$foo});',
        ];

        yield [
            '<?php echo ${$bar}** ${$foo};',
            '<?php echo pow(${$bar}, ${$foo});',
        ];

        yield [
            '<?php echo $a[2^3+1]->test(1,2)** $b[2+$c];',
            '<?php echo pow($a[2^3+1]->test(1,2), $b[2+$c]);',
        ];

        yield [
            '<?php ((int)"2")**(float)"3.0";',
            '<?php pow((int)"2",(float)"3.0");',
        ];

        yield [
            '<?php $a = ((float) $b)** (int) $c;',
            '<?php $a = pow((float) $b, (int) $c);',
        ];

        yield [
            '<?php $a = (/* foo */ +(int) $b)** 2;',
            '<?php $a = pow(/* foo */ +(int) $b, 2);',
        ];

        yield [
            '<?php $a = (@$b)** 2 + (~$c)** 2 + (!$d)** 2 + (clone $e)** 2 + ("$f")** 2;',
            '<?php $a = pow(@$b, 2) + pow(~$c, 2) + pow(!$d, 2) + pow(clone $e, 2) + pow("$f", 2);',
        ];

        yield [
            '<?php $a = foo((int) $b)** ((int) $c) + ((int) $d)** 2;',
            '<?php $a = pow(foo((int) $b), ((int) $c)) + pow(((int) $d), 2);',
        ];

        yield [
            '<?php $a = (2** 3) ** 4;',
            '<?php $a = pow(2, 3) ** 4;',
        ];

        yield [
            '<?php $a = 2 ** 3** 4;',
            '<?php $a = 2 ** pow(3, 4);',
        ];

        yield [
            '<?php $a = (($b** 2) /* foo */ ** 3)** $c;',
            '<?php $a = pow(\pow($b, 2) /* foo */ ** 3, $c);',
        ];

        yield [
            '<?php $a = -$b** 2 . (int) $c** 2;',
            '<?php $a = -pow($b, 2) . (int) pow($c, 2);',
        ];

        yield [
            '<?php namespace\Foo::BAR** 2;',
            '<?php pow(namespace\Foo::BAR, 2);',
        ];

        yield [
            '<?php (-1)**( (-2)**( (-3)**( (-4)**( (-5)**( (-6)**( (-7)**( (-8)**( (-9)** 3))))))));',
            '<?php pow(-1, pow(-2, pow(-3, pow(-4, pow(-5, pow(-6, pow(-7, pow(-8, pow(-9, 3)))))))));',
        ];

        yield [
            '<?php
                    $z = 1**2;
                    $a = 1**( 2**( 3**( 4**( 5**( 6**( 7**( 8**( 9** 3))))))));
                    $b = 1**( 2**( 3**( 4**( 5**( 6**( 7**( 8**( 9** 3))))))));
                    $d = 1**2;
                ',
            '<?php
                    $z = pow(1,2);
                    $a = \pow(1, \poW(2, \pOw(3, \pOW(4, \Pow(5, \PoW(6, \POw(7, \POW(8, \pow(9, 3)))))))));
                    $b = \pow(1, \pow(2, \pow(3, \pow(4, \pow(5, \pow(6, \pow(7, \pow(8, \pow(9, 3)))))))));
                    $d = pow(1,2);
                ',
        ];

        yield [
            '<?php $b = 3** __LINE__;',
            '<?php $b = pow(3, __LINE__);',
        ];

        yield [
            '<?php
                    ($a-$b)**(
                    ($a-$b)**(
                    ($a-$b)**(
                    ($a-$b)**(
                    ($a-$b)**($a-$b)
                ))));',
            '<?php
                    pow($a-$b,
                    pow($a-$b,
                    pow($a-$b,
                    pow($a-$b,
                    pow($a-$b,$a-$b)
                ))));',
        ];

        yield [
            '<?php (-1)**( $a** pow(1,2,3, ($a-3)** 4));',
            '<?php pow(-1, pow($a, pow(1,2,3, pow($a-3, 4))));',
        ];

        yield [
            '<?php 1**2    /**/ ?>',
            '<?php pow(1,2)    /**/ ?>',
        ];

        yield [
            '<?php ($$a)**( $$b);',
            '<?php pow($$a, $$b);',
        ];

        yield [
            '<?php [1, 2, 3, 4][$x]** 2;',
            '<?php pow([1, 2, 3, 4][$x], 2);',
        ];

        yield [
            '<?php echo +$a** 2;',
            '<?php echo pow(+$a, 2);',
        ];

        yield [
            '<?php
                interface Test
                {
                    public function pow($a, $b);
                }',
        ];

        yield [
            '<?php
                interface Test
                {
                    public function &pow($a, $b);
                }',
        ];

        yield [
            '<?php echo $a[1]** $b[2+5];',
            '<?php echo pow($a[1], $b[2+5]);',
        ];

        yield [
            '<?php pow($b, ...$a);',
        ];

        yield [
            '<?php echo +$a** 2;',
            '<?php echo pow(+$a, 2,);',
        ];

        yield [
            '<?php echo +$a** 2/*1*//*2*/;',
            '<?php echo pow(+$a, 2/*1*/,/*2*/);',
        ];

        yield [
            '<?php
$a = '.'
    1**
    2
;
',
            '<?php
$a = pow(
    1,
    2,
);
',
        ];

        yield [
            '<?php echo 10_0** 2;',
            '<?php echo pow(10_0, 2);',
        ];

        yield [
            '<?php pow(); ++$a;++$a;++$a;++$a;++$a;++$a;// pow(1,2);',
        ];

        yield [
            '<?php pow(5); ++$a;++$a;++$a;++$a;++$a;++$a;# pow(1,2);',
        ];

        yield [
            '<?php pow(5,1,1); ++$a;++$a;++$a;++$a;++$a;++$a;/* pow(1,2); */',
        ];

        yield [
            '<?php \a\pow(4,3); ++$a;++$a;++$a;++$a;++$a;++$a;/** pow(1,2); */',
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
     * @return iterable<int, array{string, string}>
     */
    public static function provideFixPre80Cases(): iterable
    {
        yield [
            '<?php echo $a{1}** $b{2+5};',
            '<?php echo pow($a{1}, $b{2+5});',
        ];
    }

    /**
     * @requires PHP >= 8.0.0
     *
     * @dataProvider provideFix80Cases
     */
    #[RequiresPhp('>= 8.0.0')]
    #[DataProvider('provideFix80Cases')]
    public function testFix80(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<array{0: string, 1?: string}>
     */
    public static function provideFix80Cases(): iterable
    {
        yield 'named arguments in reverse order' => [
            '<?php $x = pow(exponent: 2, num: 3);',
        ];

        yield 'named exponent after a comment' => [
            '<?php $x = pow(3, /* power */ exponent: 2);',
        ];

        yield 'named argument belongs to the base expression' => [
            '<?php $x = abs(num: -3)** 2;',
            '<?php $x = pow(abs(num: -3), 2);',
        ];

        yield [
            '<?php echo $a[2^3+1]?->test(1,2)** $b[2+$c];',
            '<?php echo pow($a[2^3+1]?->test(1,2), $b[2+$c]);',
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
        yield 'variadic placeholder' => [
            '<?php $f = pow(2, ...);',
        ];

        yield 'partial function application placeholder for base' => [
            '<?php $f = pow(?, 2);',
        ];

        yield 'partial function application placeholder for exponent' => [
            '<?php $f = pow($x, ?);',
        ];

        yield 'partial function application placeholders for base and exponent' => [
            '<?php $f = pow(?, ?);',
        ];

        yield 'partial function application placeholder with leading slash' => [
            '<?php $f = \pow(?, 2);',
        ];

        yield 'partial function application placeholder as named argument' => [
            '<?php $f = pow(num: ?, exponent: 2);',
        ];

        yield 'partial function application placeholder next to call with values' => [
            '<?php $f = pow(?, 2); $x = $y** 2;',
            '<?php $f = pow(?, 2); $x = pow($y, 2);',
        ];
    }
}
