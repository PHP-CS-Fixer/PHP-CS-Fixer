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
use PhpCsFixer\Tokenizer\Transformer\ReturnRefTransformer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @author Dariusz Rumiński <dariusz.ruminski@gmail.com>
 *
 * @internal
 *
 * @covers \PhpCsFixer\Tokenizer\Transformer\ReturnRefTransformer
 *
 * @phpstan-import-type _TransformerTestExpectedKindsUnderIndex from AbstractTransformerTestCase
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(ReturnRefTransformer::class)]
final class ReturnRefTransformerTest extends AbstractTransformerTestCase
{
    public function testIsNotCandidateWithoutAmpersand(): void
    {
        self::assertFalse($this->transformer->isCandidate(Tokens::fromCode('<?php function foo() {}')));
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
                CT::T_RETURN_REF,
            ],
        );
    }

    /**
     * @return iterable<int, array{0: string, 1?: _TransformerTestExpectedKindsUnderIndex}>
     */
    public static function provideProcessCases(): iterable
    {
        yield [
            '<?php function & foo(): array { return []; }',
            [
                3 => CT::T_RETURN_REF,
            ],
        ];

        yield [
            '<?php $a = 1 & 2;',
        ];

        yield [
            '<?php function fnc(array & $arr) {}',
        ];

        yield [
            '<?php fn &(): array => [];',
            [
                3 => CT::T_RETURN_REF,
            ],
        ];

        yield [
            '<?php fn (array & $arr) => null;',
        ];
    }
}
