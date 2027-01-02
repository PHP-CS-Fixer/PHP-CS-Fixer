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

namespace PhpCsFixer\Fixer\LanguageConstruct;

use PhpCsFixer\AbstractFixer;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\Analyzer\ArgumentsAnalyzer;
use PhpCsFixer\Tokenizer\Analyzer\FunctionsAnalyzer;
use PhpCsFixer\Tokenizer\CT;
use PhpCsFixer\Tokenizer\FCT;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;

/**
 * @author Vladimir Reznichenko <kalessil@gmail.com>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class IsNullFixer extends AbstractFixer
{
    /**
     * Name of the single parameter of `is_null()`.
     */
    private const PARAMETER_NAME = 'value';

    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'Replaces `is_null($var)` expression with `null === $var`.',
            [
                new CodeSample("<?php\n\$a = is_null(\$b);\n"),
            ],
            null,
            'Risky when the function `is_null` is overridden.',
        );
    }

    /**
     * {@inheritdoc}
     *
     * Must run before YodaStyleFixer.
     */
    public function getPriority(): int
    {
        return 1;
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isTokenKindFound(\T_STRING);
    }

    public function isRisky(): bool
    {
        return true;
    }

    protected function applyFix(\SplFileInfo $file, Tokens $tokens): void
    {
        $functionsAnalyzer = new FunctionsAnalyzer();
        $argumentsAnalyzer = new ArgumentsAnalyzer();
        $currIndex = 0;

        while (true) {
            // recalculate "end" because we might have added tokens in previous iteration
            $matches = $tokens->findSequence([[\T_STRING, 'is_null'], '('], $currIndex, $tokens->count() - 1, false);

            // stop looping if didn't find any new matches
            if (null === $matches) {
                break;
            }

            // 0 and 1 accordingly are "is_null", "(" tokens
            $matches = array_keys($matches);
            \assert(isset($matches[1]));

            // move the cursor just after the sequence
            [$isNullIndex, $currIndex] = $matches;

            if (!$functionsAnalyzer->isGlobalFunctionCall($tokens, $matches[0])) {
                continue;
            }

            $next = $tokens->getNextMeaningfulToken($currIndex);

            if ($tokens[$next]->equals(')')) {
                continue;
            }

            // an unpacked argument is not a value that can be compared to `null`, so leave such call as is
            if ($tokens[$next]->isGivenKind(\T_ELLIPSIS)) {
                continue;
            }

            $referenceEnd = $tokens->findBlockEnd(Tokens::BLOCK_TYPE_PARENTHESIS, $currIndex);
            $arguments = $argumentsAnalyzer->getArguments($tokens, $currIndex, $referenceEnd);

            if ($argumentsAnalyzer->hasPartialFunctionApplicationPlaceholder($tokens, $arguments)) {
                continue;
            }

            // `is_null()` takes a single parameter, so only the first token inside the parentheses can carry a name
            $possibleNamedArgumentColonIndex = $tokens->getNextMeaningfulToken($next);

            if (null !== $possibleNamedArgumentColonIndex && $tokens[$possibleNamedArgumentColonIndex]->isGivenKind(CT::T_NAMED_ARGUMENT_COLON)) {
                // a name other than the one `is_null()` declares does not resolve to its parameter, so leave such call as is
                if (!$tokens[$next]->equals([CT::T_NAMED_ARGUMENT_NAME, self::PARAMETER_NAME], true)) {
                    continue;
                }

                // the name is redundant for a single-parameter call, drop it to not break the transformation
                $tokens->clearTokenAndMergeSurroundingWhitespace($possibleNamedArgumentColonIndex);
                $tokens->clearTokenAndMergeSurroundingWhitespace($next);
                $tokens->removeTrailingWhitespace($matches[1]);
            }

            $prevTokenIndex = $tokens->getPrevMeaningfulToken($matches[0]);

            // handle function references with namespaces
            if ($tokens[$prevTokenIndex]->isGivenKind(\T_NS_SEPARATOR)) {
                $tokens->removeTrailingWhitespace($prevTokenIndex);
                $tokens->clearAt($prevTokenIndex);

                $prevTokenIndex = $tokens->getPrevMeaningfulToken($prevTokenIndex);
            }

            // check if inversion being used, text comparison is due to not existing constant
            $isInvertedNullCheck = false;

            if ($tokens[$prevTokenIndex]->equals('!')) {
                $isInvertedNullCheck = true;

                // get rid of inverting for proper transformations
                $tokens->removeTrailingWhitespace($prevTokenIndex);
                $tokens->clearAt($prevTokenIndex);
            }

            // before getting rid of `()` around a parameter, ensure it does not contain an operator which would take the comparison as its operand
            $isContainingDangerousConstructs = $this->isContainingOperatorOfSameOrLowerPrecedence($tokens, $matches[1], $referenceEnd);

            // edge cases: is_null() followed/preceded by an operator which would take a part of the comparison as its operand
            $wrapIntoParentheses = $this->isOfSameOrHigherPrecedence($tokens[$tokens->getPrevMeaningfulToken($isNullIndex)])
                || $this->isOfSameOrHigherPrecedence($tokens[$tokens->getNextMeaningfulToken($referenceEnd)]);

            // possible trailing comma removed
            $prevIndex = $tokens->getPrevMeaningfulToken($referenceEnd);

            if ($tokens[$prevIndex]->equals(',')) {
                $tokens->clearTokenAndMergeSurroundingWhitespace($prevIndex);
            }

            if (!$isContainingDangerousConstructs) {
                // closing parenthesis removed with leading spaces
                $tokens->removeLeadingWhitespace($referenceEnd);
                $tokens->clearAt($referenceEnd);

                // opening parenthesis removed with trailing spaces
                $tokens->removeLeadingWhitespace($matches[1]);
                $tokens->removeTrailingWhitespace($matches[1]);
                $tokens->clearAt($matches[1]);
            }

            // sequence which we'll use as a replacement
            $replacement = [
                new Token([\T_STRING, 'null']),
                new Token([\T_WHITESPACE, ' ']),
                new Token($isInvertedNullCheck ? [\T_IS_NOT_IDENTICAL, '!=='] : [\T_IS_IDENTICAL, '===']),
                new Token([\T_WHITESPACE, ' ']),
            ];

            if ($wrapIntoParentheses) {
                array_unshift($replacement, new Token('('));
                $tokens->insertAt($referenceEnd + 1, new Token(')'));
            }

            $tokens->overrideRange($isNullIndex, $isNullIndex, $replacement);

            // nested is_null calls support
            $currIndex = $isNullIndex;
        }
    }

    /**
     * Checks whether there is an operator of the same or a lower precedence than `===` between the given parentheses, ignoring nested blocks.
     */
    private function isContainingOperatorOfSameOrLowerPrecedence(Tokens $tokens, int $openIndex, int $closeIndex): bool
    {
        for ($index = $openIndex + 1; $index < $closeIndex; ++$index) {
            $blockType = Tokens::detectBlockType($tokens[$index]);

            if (null !== $blockType && $blockType['isStart']) {
                $index = $tokens->findBlockEnd($blockType['type'], $index);

                continue;
            }

            if ($this->isOfSameOrLowerPrecedence($tokens[$index])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks whether the given token is an operator of the same or a lower precedence than `===`.
     */
    private function isOfSameOrLowerPrecedence(Token $token): bool
    {
        return $token->isGivenKind([
            \T_AND_EQUAL,            // &=
            \T_BOOLEAN_AND,          // &&
            \T_BOOLEAN_OR,           // ||
            \T_COALESCE,             // ??
            \T_COALESCE_EQUAL,       // ??=
            \T_CONCAT_EQUAL,         // .=
            \T_DIV_EQUAL,            // /=
            \T_FN,                   // fn
            \T_INCLUDE,              // include
            \T_INCLUDE_ONCE,         // include_once
            \T_IS_EQUAL,             // ==
            \T_IS_IDENTICAL,         // ===
            \T_IS_NOT_EQUAL,         // !=
            \T_IS_NOT_IDENTICAL,     // !==
            \T_LOGICAL_AND,          // and
            \T_LOGICAL_OR,           // or
            \T_LOGICAL_XOR,          // xor
            \T_MINUS_EQUAL,          // -=
            \T_MOD_EQUAL,            // %=
            \T_MUL_EQUAL,            // *=
            \T_OR_EQUAL,             // |=
            \T_PLUS_EQUAL,           // +=
            \T_POW_EQUAL,            // **=
            \T_PRINT,                // print
            \T_REQUIRE,              // require
            \T_REQUIRE_ONCE,         // require_once
            \T_SL_EQUAL,             // <<=
            \T_SPACESHIP,            // <=>
            \T_SR_EQUAL,             // >>=
            \T_THROW,                // throw
            \T_XOR_EQUAL,            // ^=
            \T_YIELD,                // yield
            \T_YIELD_FROM,           // yield from
            FCT::T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG,
            FCT::T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG,
        ]) || $token->equalsAny([
            '&',
            '=',
            '?',
            '^',
            '|',
        ]);
    }

    /**
     * Checks whether the given token is an operator of the same or a higher precedence than `===`.
     */
    private function isOfSameOrHigherPrecedence(Token $token): bool
    {
        return $token->isCast()
            || $token->isGivenKind([
                \T_INSTANCEOF,          // instanceof
                \T_IS_EQUAL,            // ==
                \T_IS_GREATER_OR_EQUAL, // >=
                \T_IS_IDENTICAL,        // ===
                \T_IS_NOT_EQUAL,        // !=
                \T_IS_NOT_IDENTICAL,    // !==
                \T_IS_SMALLER_OR_EQUAL, // <=
                \T_POW,                 // **
                \T_SL,                  // <<
                \T_SPACESHIP,           // <=>
                \T_SR,                  // >>
                FCT::T_PIPE,            // |>
            ])
            || $token->equalsAny([
                '!',
                '%',
                '*',
                '+',
                '-',
                '.',
                '/',
                '<',
                '>',
                '@',
                '~',
            ]);
    }
}
