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

namespace PhpCsFixer\Tests\Tokenizer\Analyzer;

use PhpCsFixer\Tests\TestCase;
use PhpCsFixer\Tokenizer\Analyzer\WhitespacesAnalyzer;
use PhpCsFixer\Tokenizer\Tokens;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Tokenizer\Analyzer\WhitespacesAnalyzer
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(WhitespacesAnalyzer::class)]
final class WhitespacesAnalyzerTest extends TestCase
{
    /**
     * @dataProvider provideIndentCases
     */
    #[DataProvider('provideIndentCases')]
    public function testIndent(string $code, string $indent, int $index): void
    {
        $tokens = Tokens::fromCode($code);

        self::assertSame($indent, WhitespacesAnalyzer::detectIndent($tokens, $index));
    }

    /**
     * @return iterable<int, array{string, string, int}>
     */
    public static function provideIndentCases(): iterable
    {
        yield ['<?php function foo() { return true; }', '', 10];

        yield [
            '<?php
                        function foo() { return true; }
            ',
            '                        ',
            8,
        ];

        $code = '<?php
            // wrong indent
                function foo() { /* foo */ return    true; }
            ';
        $tokens = Tokens::fromCode($code);

        foreach (range(4, $tokens->count() - 2) as $index) {
            yield [$code, '                ', $index];
        }
    }

    /**
     * @dataProvider provideIsRequiredInPlaceOfCases
     */
    #[DataProvider('provideIsRequiredInPlaceOfCases')]
    public function testIsRequiredInPlaceOf(bool $expected, string $code): void
    {
        $tokens = Tokens::fromCode($code);
        $index = $tokens->getNextTokenOfKind(0, [[\T_COMMENT]]);
        \assert(null !== $index);

        self::assertSame($expected, WhitespacesAnalyzer::isRequiredInPlaceOf($tokens, $index));
    }

    /**
     * @return iterable<int, array{bool, string}>
     */
    public static function provideIsRequiredInPlaceOfCases(): iterable
    {
        yield [true, '<?php class/**/Foo {}'];

        yield [true, '<?php class/**/Łuk {}'];

        yield [true, '<?php class A extends/**/\B {}'];

        yield [true, '<?php $a/**/and $b;'];

        yield [true, '<?php $a = 1/**/."b";'];

        yield [true, '<?php $a = "b"./**/1;'];

        yield [true, '<?php $a = "b"./**/.1;'];

        yield [true, '<?php $a +/**/+$b;'];

        yield [true, '<?php $a -/**/--$b;'];

        yield [false, '<?php class /**/Foo {}'];

        yield [false, '<?php class/**/ Foo {}'];

        yield [false, '<?php return/**/$a;'];

        yield [false, '<?php return/**/"a";'];

        yield [false, '<?php foo(/**/1);'];

        yield [false, '<?php $a = $b/**/."c";'];

        yield [false, '<?php $a = "b"./**/$c;'];

        yield [false, '<?php $a +/**/-$b;'];

        yield [false, '<?php /**/$a;'];

        yield [false, '<?php $a;/**/'];
    }
}
