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
use PhpCsFixer\FixerDefinition\VersionSpecification;
use PhpCsFixer\FixerDefinition\VersionSpecificCodeSample;
use PhpCsFixer\Tokenizer\Analyzer\ArgumentsAnalyzer;
use PhpCsFixer\Tokenizer\Analyzer\FunctionsAnalyzer;
use PhpCsFixer\Tokenizer\CT;
use PhpCsFixer\Tokenizer\Tokens;

/**
 * @see https://wiki.php.net/rfc/deprecations_php_8_6#deprecate_define_with_case_insensitive_being_specified
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class DefineCallFixer extends AbstractFixer
{
    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'Function `define` must not be called with the deprecated `case_insensitive` argument.',
            [
                new CodeSample("<?php\ndefine('FOO', 'bar', false);\n"),
                new CodeSample("<?php\ndefine('FOO', 'bar', true);\n"),
                new VersionSpecificCodeSample(
                    "<?php\ndefine('FOO', 'bar', case_insensitive: false);\n",
                    new VersionSpecification(8_00_00),
                ),
                new VersionSpecificCodeSample(
                    "<?php\ndefine(case_insensitive: false, constant_name: 'FOO', value: 'bar');\n",
                    new VersionSpecification(8_00_00),
                ),
            ],
            null,
            'Risky when the function `define` is overridden, or when running on PHP < 8.0, where `true` makes the constant case-insensitive.',
        );
    }

    public function isRisky(): bool
    {
        return true;
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isTokenKindFound(\T_STRING);
    }

    protected function applyFix(\SplFileInfo $file, Tokens $tokens): void
    {
        $argumentsAnalyzer = new ArgumentsAnalyzer();
        $functionsAnalyzer = new FunctionsAnalyzer();

        for ($index = \count($tokens) - 1; $index > 0; --$index) {
            if (!$tokens[$index]->equals([\T_STRING, 'define'], false)) {
                continue;
            }

            if (!$functionsAnalyzer->isGlobalFunctionCall($tokens, $index)) {
                continue;
            }

            $openParenthesisIndex = $tokens->getNextTokenOfKind($index, ['(']);
            $closeParenthesisIndex = $tokens->findBlockEnd(Tokens::BLOCK_TYPE_PARENTHESIS, $openParenthesisIndex);

            $arguments = $argumentsAnalyzer->getArguments($tokens, $openParenthesisIndex, $closeParenthesisIndex);

            if (3 !== \count($arguments)) {
                continue;
            }

            $lastArgumentStartIndex = array_key_last($arguments);

            foreach ($arguments as $argumentStartIndex => $argumentEndIndexIncludingComments) {
                $argumentEndIndex = $tokens->getPrevMeaningfulToken($argumentEndIndexIncludingComments + 1);
                $isLastArgument = $lastArgumentStartIndex === $argumentStartIndex;

                if (!$this->isBooleanCaseInsensitiveArgument($tokens, $argumentStartIndex, $argumentEndIndex, $isLastArgument)) {
                    continue;
                }

                if ($isLastArgument) {
                    // the last argument goes together with the comma before it and anything between that comma and the previous argument
                    $removalStartIndex = $tokens->getPrevMeaningfulToken($tokens->getPrevMeaningfulToken($argumentStartIndex)) + 1;
                    $removalEndIndex = $argumentEndIndex;
                    $commentEndIndex = $argumentEndIndexIncludingComments;
                } else {
                    // any other argument goes together with the comma after it and anything between that comma and the next argument
                    $removalStartIndex = $tokens->getNextMeaningfulToken($argumentStartIndex - 1);
                    $removalEndIndex = $tokens->getNextMeaningfulToken($tokens->getNextMeaningfulToken($argumentEndIndex)) - 1;
                    $commentEndIndex = $removalEndIndex;
                }

                if ($this->containsComment($tokens, min($removalStartIndex, $argumentStartIndex), $commentEndIndex)) {
                    break;
                }

                $tokens->clearRange($removalStartIndex, $removalEndIndex);

                break;
            }
        }
    }

    private function isBooleanCaseInsensitiveArgument(Tokens $tokens, int $argumentStartIndex, int $argumentEndIndex, bool $isLastArgument): bool
    {
        $valueIndex = $tokens->getNextMeaningfulToken($argumentStartIndex - 1);

        if ($tokens[$valueIndex]->isGivenKind(CT::T_NAMED_ARGUMENT_NAME)) {
            if ('case_insensitive' !== $tokens[$valueIndex]->getContent()) {
                return false;
            }

            $valueIndex = $tokens->getNextMeaningfulToken($tokens->getNextMeaningfulToken($valueIndex));
        } elseif (!$isLastArgument) {
            return false;
        }

        if ($tokens[$valueIndex]->isGivenKind(\T_NS_SEPARATOR)) {
            $valueIndex = $tokens->getNextMeaningfulToken($valueIndex);
        }

        if (!$tokens[$valueIndex]->equalsAny([[\T_STRING, 'false'], [\T_STRING, 'true']], false)) {
            return false;
        }

        return $tokens->getNextMeaningfulToken($valueIndex) > $argumentEndIndex;
    }

    private function containsComment(Tokens $tokens, int $startIndex, int $endIndex): bool
    {
        for ($index = $startIndex; $index <= $endIndex; ++$index) {
            if ($tokens[$index]->isComment()) {
                return true;
            }
        }

        return false;
    }
}
