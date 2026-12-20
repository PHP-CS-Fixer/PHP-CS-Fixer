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

namespace PhpCsFixer\Fixer\FunctionNotation;

use PhpCsFixer\AbstractFixer;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\Analyzer\ArgumentsAnalyzer;
use PhpCsFixer\Tokenizer\Analyzer\FunctionsAnalyzer;
use PhpCsFixer\Tokenizer\CT;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;

/**
 * @author John Paul E. Balandan, CPA <paulbalandan@gmail.com>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class NoUselessPrintfFixer extends AbstractFixer
{
    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'There must be no `printf` calls with only the first argument.',
            [
                new CodeSample(
                    "<?php\n\nprintf('bar');\n",
                ),
            ],
            null,
            'Risky when the `printf` function is overridden.',
        );
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isTokenKindFound(\T_STRING);
    }

    public function isRisky(): bool
    {
        return true;
    }

    /**
     * {@inheritdoc}
     *
     * Must run before EchoTagSyntaxFixer, NoExtraBlankLinesFixer, NoMixedEchoPrintFixer.
     */
    public function getPriority(): int
    {
        return 10;
    }

    protected function applyFix(\SplFileInfo $file, Tokens $tokens): void
    {
        $functionsAnalyzer = new FunctionsAnalyzer();
        $argumentsAnalyzer = new ArgumentsAnalyzer();

        $printfIndices = [];

        for ($index = \count($tokens) - 1; $index > 0; --$index) {
            if (!$tokens[$index]->isGivenKind(\T_STRING)) {
                continue;
            }

            if ('printf' !== strtolower($tokens[$index]->getContent())) {
                continue;
            }

            if (!$functionsAnalyzer->isGlobalFunctionCall($tokens, $index)) {
                continue;
            }

            $openParenthesisIndex = $tokens->getNextTokenOfKind($index, ['(']);

            if ($tokens[$tokens->getNextMeaningfulToken($openParenthesisIndex)]->isGivenKind([\T_ELLIPSIS, CT::T_FIRST_CLASS_CALLABLE])) {
                continue;
            }

            $closeParenthesisIndex = $tokens->findBlockEnd(Tokens::BLOCK_TYPE_PARENTHESIS, $openParenthesisIndex);

            $lastIndex = $tokens->getPrevMeaningfulToken($closeParenthesisIndex);
            $hasTrailingComma = $tokens[$lastIndex]->equals(',');
            $argumentEndIndex = $hasTrailingComma ? $tokens->getPrevMeaningfulToken($lastIndex) : $lastIndex;

            if (1 !== $argumentsAnalyzer->countArguments($tokens, $openParenthesisIndex, $closeParenthesisIndex)
                || $tokens[$argumentEndIndex]->isGivenKind(CT::T_PARTIAL_FUNCTION_APPLICATION_PLACEHOLDER)
            ) {
                continue;
            }

            // only a string literal without a percent sign has neither a conversion specification nor an escaped percent sign, so leave any other argument as is
            if (!$this->isStringLiteralWithoutPercentSign($tokens, $openParenthesisIndex, $closeParenthesisIndex)) {
                continue;
            }

            // printf() returns the length of the output, but print always returns 1, so leave a call whose return value is used as is
            if (!$this->isStatement($tokens, $index, $closeParenthesisIndex)) {
                continue;
            }

            $tokens->clearTokenAndMergeSurroundingWhitespace($closeParenthesisIndex);

            if ($hasTrailingComma) {
                $tokens->clearTokenAndMergeSurroundingWhitespace($lastIndex);
            }

            $tokens->clearTokenAndMergeSurroundingWhitespace($openParenthesisIndex);
            $tokens->clearTokenAndMergeSurroundingWhitespace($index);

            $prevMeaningfulTokenIndex = $tokens->getPrevMeaningfulToken($index);

            if ($tokens[$prevMeaningfulTokenIndex]->isGivenKind(\T_NS_SEPARATOR)) {
                $tokens->clearTokenAndMergeSurroundingWhitespace($prevMeaningfulTokenIndex);
            }

            $printfIndices[] = $index;
        }

        if ([] === $printfIndices) {
            return;
        }

        $slices = [];

        foreach ($printfIndices as $printfIndex) {
            $slices[$printfIndex] = [new Token([\T_PRINT, 'print']), new Token([\T_WHITESPACE, ' '])];
        }

        $tokens->insertSlices($slices);
    }

    private function isStringLiteralWithoutPercentSign(Tokens $tokens, int $openParenthesisIndex, int $closeParenthesisIndex): bool
    {
        $argumentIndex = $tokens->getNextMeaningfulToken($openParenthesisIndex);

        if (!$tokens[$argumentIndex]->isGivenKind(\T_CONSTANT_ENCAPSED_STRING)) {
            return false;
        }

        if (str_contains($tokens[$argumentIndex]->getContent(), '%')) {
            return false;
        }

        $nextIndex = $tokens->getNextMeaningfulToken($argumentIndex);

        if ($tokens[$nextIndex]->equals(',')) {
            $nextIndex = $tokens->getNextMeaningfulToken($nextIndex);
        }

        return $closeParenthesisIndex === $nextIndex;
    }

    private function isStatement(Tokens $tokens, int $index, int $closeParenthesisIndex): bool
    {
        $prevIndex = $tokens->getPrevMeaningfulToken($index);

        if ($tokens[$prevIndex]->isGivenKind(\T_NS_SEPARATOR)) {
            $prevIndex = $tokens->getPrevMeaningfulToken($prevIndex);
        }

        if (!$tokens[$prevIndex]->equalsAny([';', '{', '}', [\T_OPEN_TAG]])) {
            return false;
        }

        $nextIndex = $tokens->getNextMeaningfulToken($closeParenthesisIndex);

        if (null === $nextIndex) {
            return false;
        }

        return $tokens[$nextIndex]->equalsAny([';', [\T_CLOSE_TAG]]);
    }
}
