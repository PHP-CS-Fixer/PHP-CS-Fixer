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

namespace PhpCsFixer\Tests\Tokenizer\Transformer;

use PhpCsFixer\Tests\Test\AbstractTransformerTestCase;
use PhpCsFixer\Tokenizer\CT;
use PhpCsFixer\Tokenizer\Tokens;
use PhpCsFixer\Tokenizer\Transformer\ImportTransformer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @author Gregor Harlan <gharlan@web.de>
 *
 * @internal
 *
 * @covers \PhpCsFixer\Tokenizer\Transformer\ImportTransformer
 *
 * @phpstan-import-type _TransformerTestExpectedKindsUnderIndex from AbstractTransformerTestCase
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(ImportTransformer::class)]
final class ImportTransformerTest extends AbstractTransformerTestCase
{
    public function testIsNotCandidateWithoutUse(): void
    {
        self::assertFalse($this->transformer->isCandidate(Tokens::fromCode('<?php function foo() {} const BAR = 1;')));
    }

    /**
     * @param _TransformerTestExpectedKindsUnderIndex $expectedTokens
     *
     * @dataProvider provideProcessCases
     */
    #[DataProvider('provideProcessCases')]
    public function testProcess(string $source, array $expectedTokens = []): void
    {
        $this->doTest(
            $source,
            $expectedTokens,
            [
                \T_CONST,
                CT::T_CONST_IMPORT,
                \T_FUNCTION,
                CT::T_FUNCTION_IMPORT,
            ],
        );
    }

    /**
     * @return iterable<array{string, _TransformerTestExpectedKindsUnderIndex}>
     */
    public static function provideProcessCases(): iterable
    {
        yield [
            '<?php const FOO = 1;',
            [
                1 => \T_CONST,
            ],
        ];

        yield [
            '<?php use Foo; const FOO = 1;',
            [
                6 => \T_CONST,
            ],
        ];

        yield [
            '<?php class Foo { const BAR = 1; }',
            [
                7 => \T_CONST,
            ],
        ];

        yield [
            '<?php use const Foo\BAR;',
            [
                3 => CT::T_CONST_IMPORT,
            ],
        ];

        yield [
            '<?php function foo() {}',
            [
                1 => \T_FUNCTION,
            ],
        ];

        yield [
            '<?php $a = function () {};',
            [
                5 => \T_FUNCTION,
            ],
        ];

        yield [
            '<?php class Foo { function foo() {} }',
            [
                7 => \T_FUNCTION,
            ],
        ];

        yield [
            '<?php function & foo() {}',
            [
                1 => \T_FUNCTION,
            ],
        ];

        yield [
            '<?php use function Foo\bar;',
            [
                3 => CT::T_FUNCTION_IMPORT,
            ],
        ];

        yield [
            '<?php use Foo\ { function Bar };',
            [
                8 => CT::T_FUNCTION_IMPORT,
            ],
        ];

        yield [
            '<?php use Foo\ {
                    function F1,
                    const Constants\C1,
                    function Functions\F2,
                    const C2,
                    function F3,
                    const C3,
                };',
            [
                8 => CT::T_FUNCTION_IMPORT,
                13 => CT::T_CONST_IMPORT,
                20 => CT::T_FUNCTION_IMPORT,
                27 => CT::T_CONST_IMPORT,
                32 => CT::T_FUNCTION_IMPORT,
                37 => CT::T_CONST_IMPORT,
            ],
        ];

        yield 'function declaration after import' => [
            '<?php use Foo; function bar() {}',
            [
                6 => \T_FUNCTION,
            ],
        ];

        yield 'closure use' => [
            '<?php $a = function () use ($b) {};',
            [
                5 => \T_FUNCTION,
            ],
        ];

        yield 'trait use with constant and function declarations' => [
            '<?php class Foo { use Bar; const BAZ = 1; function bar() {} }',
            [
                12 => \T_CONST,
                21 => \T_FUNCTION,
            ],
        ];

        yield 'multiple import statements' => [
            '<?php namespace A; use function Foo\bar; use const Foo\BAZ;',
            [
                8 => CT::T_FUNCTION_IMPORT,
                17 => CT::T_CONST_IMPORT,
            ],
        ];

        yield 'mixed grouped imports with aliases' => [
            '<?php use Foo\{function bar as baz, const BAZ as QUX, ClassName};',
            [
                6 => CT::T_FUNCTION_IMPORT,
                15 => CT::T_CONST_IMPORT,
            ],
        ];

        yield 'grouped imports followed by declarations' => [
            '<?php namespace A; use Foo\{function bar as baz, const BAZ as QUX, ClassName}; function after() {} const AFTER = 1; use function Other\{one, two}; use const Another\{THREE, FOUR};',
            [
                11 => CT::T_FUNCTION_IMPORT,
                20 => CT::T_CONST_IMPORT,
                33 => \T_FUNCTION,
                42 => \T_CONST,
                53 => CT::T_FUNCTION_IMPORT,
                67 => CT::T_CONST_IMPORT,
            ],
        ];
    }
}
