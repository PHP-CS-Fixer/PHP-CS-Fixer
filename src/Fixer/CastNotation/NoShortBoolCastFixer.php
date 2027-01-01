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

namespace PhpCsFixer\Fixer\CastNotation;

use PhpCsFixer\AbstractFixer;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\CT;
use PhpCsFixer\Tokenizer\FCT;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;

/**
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class NoShortBoolCastFixer extends AbstractFixer
{
    private const OPERAND_KINDS = [
        \T_ARRAY,
        \T_CLONE,
        \T_CONSTANT_ENCAPSED_STRING,
        \T_DOUBLE_COLON,
        \T_NEW,
        \T_NS_SEPARATOR,
        \T_STATIC,
        \T_STRING,
        \T_VARIABLE,
        CT::T_NAMESPACE_OPERATOR,
        FCT::T_MATCH,
        FCT::T_READONLY,
    ];

    /**
     * {@inheritdoc}
     *
     * Must run before CastSpacesFixer.
     */
    public function getPriority(): int
    {
        return -9;
    }

    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'Short cast `bool` using double exclamation mark should not be used.',
            [new CodeSample("<?php\n\$a = !!\$b;\n")],
        );
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isTokenKindFound('!');
    }

    protected function applyFix(\SplFileInfo $file, Tokens $tokens): void
    {
        for ($index = \count($tokens) - 1; $index > 1; --$index) {
            if ($tokens[$index]->equals('!')) {
                $index = $this->fixShortCast($tokens, $index);
            }
        }
    }

    private function fixShortCast(Tokens $tokens, int $index): int
    {
        for ($i = $index - 1; $i > 1; --$i) {
            if ($tokens[$i]->equals('!')) {
                if (!$this->isInstanceofOperand($tokens, $index)) {
                    $this->fixShortCastToBoolCast($tokens, $i, $index);
                }

                break;
            }

            if (!$tokens[$i]->isComment() && !$tokens[$i]->isWhitespace()) {
                break;
            }
        }

        return $i;
    }

    /**
     * A cast has higher precedence than `instanceof`, unlike `!`: `(bool) $a instanceof B` is `((bool) $a) instanceof B`.
     */
    private function isInstanceofOperand(Tokens $tokens, int $index): bool
    {
        while (true) {
            $index = $tokens->getNextMeaningfulToken($index);
            $token = $tokens[$index];
            $blockType = Tokens::detectBlockType($token);

            if (null !== $blockType && $blockType['isStart']) {
                $index = $tokens->findBlockEnd($blockType['type'], $index);
            } elseif ($token->isGivenKind([\T_CLASS, \T_FUNCTION])) {
                $index = $this->findBodyEnd($tokens, $index);
            } elseif (
                !$token->isGivenKind(self::OPERAND_KINDS)
                && !$token->isCast()
                && !$token->isObjectOperator()
                && !$token->equalsAny(['$', '@'])
            ) {
                return $token->isGivenKind(\T_INSTANCEOF);
            }
        }
    }

    /**
     * Finds the end of the body of an anonymous class or a closure.
     */
    private function findBodyEnd(Tokens $tokens, int $index): int
    {
        do {
            $index = $tokens->getNextMeaningfulToken($index);
            $blockType = Tokens::detectBlockType($tokens[$index]);

            if (null !== $blockType && $blockType['isStart']) {
                $index = $tokens->findBlockEnd($blockType['type'], $index);
            }
        } while (!$tokens[$index]->equals('}'));

        return $index;
    }

    private function fixShortCastToBoolCast(Tokens $tokens, int $start, int $end): void
    {
        for (; $start <= $end; ++$start) {
            if (
                !$tokens[$start]->isComment()
                && !($tokens[$start]->isWhitespace() && $tokens[$start - 1]->isComment())
            ) {
                $tokens->clearAt($start);
            }
        }

        $tokens->insertAt($start, new Token([\T_BOOL_CAST, '(bool)']));
    }
}
