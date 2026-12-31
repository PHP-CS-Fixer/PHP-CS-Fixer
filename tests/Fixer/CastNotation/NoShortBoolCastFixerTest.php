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

namespace PhpCsFixer\Tests\Fixer\CastNotation;

use PhpCsFixer\Fixer\CastNotation\NoShortBoolCastFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\CastNotation\NoShortBoolCastFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\CastNotation\NoShortBoolCastFixer>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(NoShortBoolCastFixer::class)]
final class NoShortBoolCastFixerTest extends AbstractFixerTestCase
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
            '<?php
            $c = // lala
                // cc
            (bool)$content;',
            '<?php
            $c = ! // lala
                // cc
            !$content;',
        ];

        yield [
            '<?php
$a = \'0\';
$b = /*

    */(bool)$a;',
            '<?php
$a = \'0\';
$b = !/*

    */!$a;',
        ];

        yield [
            '<?php
function foo($a, $b) {
    $c = (bool)$a;
    $d = !$a;
    $d1 = !  $a;
    $d2 =    !$a;
    $b = !(!$foo);
    echo \'!!\'; // !! ! !
    $c = (bool) $b;
    $e = (bool) $d1;
    return (bool) $a;
}
                ',
            '<?php
function foo($a, $b) {
    $c = !!$a;
    $d = !$a;
    $d1 = !  $a;
    $d2 =    !$a;
    $b = !(!$foo);
    echo \'!!\'; // !! ! !
    $c = ! ! $b;
    $e = !


    ! $d1;
    return !! $a;
}
                ',
        ];

        yield ['<?php $a = !!$b instanceof C;'];

        yield ['<?php $a = ! ! /* comment */ $b::$c->d()["e"]->{$f} instanceof C;'];

        yield ['<?php $a = !!!clone $b instanceof C;'];

        yield ['<?php $a = !!(new B())->c instanceof namespace\C;'];

        yield [
            '<?php $a = (bool)$b && $c instanceof D;',
            '<?php $a = !!$b && $c instanceof D;',
        ];

        yield [
            '<?php $a = [(bool)$b, $c instanceof D];',
            '<?php $a = [!!$b, $c instanceof D];',
        ];

        yield [
            '<?php $a = (bool)$b ? $c instanceof D : (bool)($e instanceof F);',
            '<?php $a = !!$b ? $c instanceof D : !!($e instanceof F);',
        ];

        yield ['<?php $a = !!(object) $b instanceof C;'];

        yield ['<?php $a = !!"b"() instanceof C;'];

        yield ['<?php $a = !!array($b, "c")() instanceof D;'];

        yield ['<?php $a = !!new class {} instanceof B;'];

        yield ['<?php $a = !!new class(function () { return 1; }) extends B implements C, D { public function e() {} } instanceof C;'];

        yield ['<?php $a = !!function () {} instanceof B;'];

        yield ['<?php $a = !!static function (array $b = []) use ($c, $d): ?E { return $c; } instanceof F;'];

        yield [
            '<?php $a = [(bool)function () {}, $b instanceof C];',
            '<?php $a = [!!function () {}, $b instanceof C];',
        ];

        yield [
            '<?php $a = (bool)(object) $b && $c instanceof D;',
            '<?php $a = !!(object) $b && $c instanceof D;',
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
     * @return iterable<int, array{0: string, 1?: string}>
     */
    public static function provideFix80Cases(): iterable
    {
        yield ['<?php $a = !!match (true) { $b => new C(), default => null } instanceof C;'];

        yield ['<?php $a = !!new #[B] class {} instanceof C;'];

        yield [
            '<?php $a = [(bool)match (true) { default => $b }, $c instanceof D];',
            '<?php $a = [!!match (true) { default => $b }, $c instanceof D];',
        ];
    }

    /**
     * @dataProvider provideFix83Cases
     *
     * @requires PHP >= 8.3.0
     */
    #[DataProvider('provideFix83Cases')]
    #[RequiresPhp('>= 8.3.0')]
    public function testFix83(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<int, array{0: string, 1?: string}>
     */
    public static function provideFix83Cases(): iterable
    {
        yield ['<?php $a = !!new readonly class {} instanceof B;'];
    }
}
