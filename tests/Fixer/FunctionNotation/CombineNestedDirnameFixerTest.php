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

use PhpCsFixer\Fixer\FunctionNotation\CombineNestedDirnameFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\FunctionNotation\CombineNestedDirnameFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\FunctionNotation\CombineNestedDirnameFixer>
 *
 * @author Gregor Harlan
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(CombineNestedDirnameFixer::class)]
final class CombineNestedDirnameFixerTest extends AbstractFixerTestCase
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
            '<?php dirname();',
        ];

        yield [
            '<?php dirname($path);',
        ];

        yield [
            '<?php dirname($path, 3);',
        ];

        yield [
            '<?php dirname($path, 2);',
            '<?php dirname(dirname($path));',
        ];

        yield [
            '<?php dirname /* a */ ( /* b */ /* c */ $path /* d */, 2);',
            '<?php dirname /* a */ ( /* b */ dirname( /* c */ $path) /* d */);',
        ];

        yield [
            '<?php dirname($path, 3);',
            '<?php dirname(\dirname(dirname($path)));',
        ];

        yield [
            '<?php dirname($path, 4);',
            '<?php dirname(dirname($path, 3));',
        ];

        yield [
            '<?php dirname($path, 4);',
            '<?php dirname(dirname($path), 3);',
        ];

        yield [
            '<?php dirname($path, 5);',
            '<?php dirname(dirname($path, 2), 3);',
        ];

        yield [
            '<?php dirname($path, 5);',
            '<?php dirname(dirname(dirname($path), 3));',
        ];

        yield [
            '<?php dirname(dirname($path, $level));',
        ];

        yield [
            '<?php dirname("foo/".dirname($path));',
        ];

        yield [
            '<?php dirname(dirname($path).$foo);',
        ];

        yield [
            '<?php foo\dirname(dirname($path));',
        ];

        yield [
            '<?php dirname(foo(dirname($path, 2)), 2);',
            '<?php dirname(dirname(foo(dirname(dirname($path)))));',
        ];

        yield [
            '<?php new dirname(dirname($path, 2));',
            '<?php new dirname(dirname(dirname($path)));',
        ];

        yield [
            '<?php dirname($path, 3);',
            '<?php dirname(dirname(dirname($path, ), ));',
        ];

        yield [
            '<?php dirname($path, 3);',
            '<?php dirname(dirname(dirname($path, ), ), );',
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
        yield 'unpacking can supply a named path' => [
            '<?php $x = dirname(dirname(...["path" => $path]));',
        ];

        yield 'named path in the inner call' => [
            '<?php $x = dirname(dirname(path: $path));',
        ];

        yield 'named argument belongs to the path expression' => [
            '<?php $x = dirname(trim(string: $path), 2);',
            '<?php $x = dirname(dirname(trim(string: $path)));',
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
     * @return iterable<int, array{string}>
     */
    public static function provideFix81Cases(): iterable
    {
        yield ['<?php $a = dirname(dirname(...));'];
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
            '<?php $a = dirname(dirname(?));',
        ];

        yield 'partial function application placeholder with leading slash' => [
            '<?php $a = dirname(\dirname(?));',
        ];

        yield 'partial function application placeholder as named argument' => [
            '<?php $a = dirname(dirname(path: ?));',
        ];

        yield 'partial function application placeholder with levels' => [
            '<?php $a = dirname(dirname(?, 2));',
        ];

        yield 'partial function application placeholder next to call with value' => [
            '<?php $a = dirname(dirname(?)); $b = dirname($path, 2);',
            '<?php $a = dirname(dirname(?)); $b = dirname(dirname($path));',
        ];
    }
}
