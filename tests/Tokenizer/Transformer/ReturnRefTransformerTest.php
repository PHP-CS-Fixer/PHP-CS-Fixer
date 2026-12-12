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
use PhpCsFixer\Tokenizer\FCT;
use PhpCsFixer\Tokenizer\Token;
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

    /**
     * @param array{int, string}|string $ampersand
     *
     * @dataProvider provideAmpersandCases
     */
    #[DataProvider('provideAmpersandCases')]
    public function testProcessAmpersand(int $functionKind, $ampersand, int $expectedKind): void
    {
        $tokens = Tokens::fromArray([
            new Token([$functionKind, 'function']),
            new Token([T_WHITESPACE, ' ']),
            new Token($ampersand),
        ]);

        $this->transformer->process($tokens);

        self::assertSame($expectedKind, $tokens[2]->getId());
    }

    public static function provideAmpersandCases(): iterable
    {
        yield 'plain function reference' => [T_FUNCTION, '&', CT::T_RETURN_REF];
        yield 'plain arrow reference' => [T_FN, '&', CT::T_RETURN_REF];
        yield 'followed by variable' => [T_FUNCTION, [FCT::T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG, '&'], CT::T_RETURN_REF];
        yield 'not followed by variable' => [T_FUNCTION, [FCT::T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG, '&'], CT::T_RETURN_REF];
        yield 'custom token' => [T_FUNCTION, [CT::T_TYPE_INTERSECTION, '&'], CT::T_TYPE_INTERSECTION];
    }
}
