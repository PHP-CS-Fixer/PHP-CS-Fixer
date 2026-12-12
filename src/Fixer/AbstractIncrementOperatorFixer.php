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

namespace PhpCsFixer\Fixer;

use PhpCsFixer\AbstractFixer;
use PhpCsFixer\Tokenizer\CT;
use PhpCsFixer\Tokenizer\Tokens;

/**
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
abstract class AbstractIncrementOperatorFixer extends AbstractFixer
{
    /**
     * @return int index of the first token of the variable before the operator, or the index of the operator if the variable cannot be found
     */
    final protected function findStart(Tokens $tokens, int $index): int
    {
        $operatorIndex = $index;

        do {
            $index = $this->findOperandStart($tokens, $tokens->getPrevMeaningfulToken($index));

            if (null === $index) {
                return $operatorIndex;
            }

            $prevIndex = $tokens->getPrevMeaningfulToken($index);
            $prevToken = $tokens[$prevIndex];

            if ($prevToken->isGivenKind(\T_NEW)) {
                return $prevIndex;
            }

            $startIndex = $index;
            $index = $prevIndex;
        } while ($prevToken->isObjectOperator() || $prevToken->isGivenKind(\T_PAAMAYIM_NEKUDOTAYIM));

        return $startIndex;
    }

    /**
     * Finds the start of a variable, name or expression in parentheses, followed or not by array accesses and arguments.
     */
    private function findOperandStart(Tokens $tokens, int $index): ?int
    {
        while (null !== $blockType = Tokens::detectBlockType($tokens[$index])) {
            if ($blockType['isStart']) {
                return null;
            }

            $index = $tokens->findBlockStart($blockType['type'], $index);

            if ($tokens[$index]->equals('{')) {
                return $this->isDynamicMethodStart($tokens, $index) ? $index : null;
            }

            if (
                $tokens[$index]->isGivenKind([CT::T_ARRAY_BRACKET_OPEN, CT::T_CLASS_INSTANTIATION_PARENTHESIS_OPEN, CT::T_DYNAMIC_CLASS_CONSTANT_FETCH_BRACE_OPEN, CT::T_DYNAMIC_PROP_BRACE_OPEN])
                || ($tokens[$index]->equalsAny(['(', '[']) && !$this->isArgumentsOrAccessStart($tokens, $index))
            ) {
                return $index;
            }

            $index = $tokens->getPrevMeaningfulToken($index);
        }

        if ($tokens[$index]->equalsAny(['$', [\T_VARIABLE]])) {
            while ($tokens[$tokens->getPrevMeaningfulToken($index)]->equals('$')) {
                $index = $tokens->getPrevMeaningfulToken($index);
            }

            return $index;
        }

        if ($tokens[$index]->isGivenKind(\T_STRING)) {
            $index = $tokens->getTokenNotOfKindsSibling($index, -1, [CT::T_NAMESPACE_OPERATOR, \T_NS_SEPARATOR, \T_STRING]);

            return $tokens->getNextMeaningfulToken($index);
        }

        return $tokens[$index]->isGivenKind([\T_ARRAY, \T_CONSTANT_ENCAPSED_STRING, \T_STATIC]) ? $index : null;
    }

    private function isArgumentsOrAccessStart(Tokens $tokens, int $index): bool
    {
        $index = $tokens->getPrevMeaningfulToken($index);

        if ($tokens[$index]->equals(')')) {
            $index = $tokens->getPrevMeaningfulToken($tokens->findBlockStart(Tokens::BLOCK_TYPE_PARENTHESIS, $index));

            return !$tokens[$index]->isGivenKind([\T_DECLARE, \T_ELSEIF, \T_FOR, \T_FOREACH, \T_IF, \T_SWITCH, \T_WHILE]);
        }

        if ($tokens[$index]->equals('}')) {
            return $this->isDynamicMethodStart($tokens, $tokens->findBlockStart(Tokens::BLOCK_TYPE_BRACE, $index));
        }

        return $tokens[$index]->equalsAny([
            ']',
            [CT::T_ARRAY_BRACKET_CLOSE],
            [CT::T_ARRAY_INDEX_BRACE_CLOSE],
            [CT::T_CLASS_INSTANTIATION_PARENTHESIS_CLOSE],
            [CT::T_DYNAMIC_CLASS_CONSTANT_FETCH_BRACE_CLOSE],
            [CT::T_DYNAMIC_PROP_BRACE_CLOSE],
            [CT::T_DYNAMIC_VAR_BRACE_CLOSE],
            [\T_ARRAY],
            [\T_CONSTANT_ENCAPSED_STRING],
            [\T_STATIC],
            [\T_STRING],
            [\T_VARIABLE],
        ]);
    }

    /**
     * Checks if the brace is the first one of `Foo::{$method}()`.
     */
    private function isDynamicMethodStart(Tokens $tokens, int $index): bool
    {
        return $tokens[$tokens->getPrevMeaningfulToken($index)]->isGivenKind(\T_PAAMAYIM_NEKUDOTAYIM);
    }
}
