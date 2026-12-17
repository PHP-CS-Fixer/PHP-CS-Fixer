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

namespace PhpCsFixer\Fixer\PhpTag;

use PhpCsFixer\AbstractFixer;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\FCT;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;
use PhpCsFixer\Tokenizer\TokensAnalyzer;

/**
 * Fixer for rules defined in PSR2 ¶2.2.
 *
 * @author Dariusz Rumiński <dariusz.ruminski@gmail.com>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class NoClosingTagFixer extends AbstractFixer
{
    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'The closing `?>` tag MUST be omitted from files containing only PHP.',
            [new CodeSample("<?php\nclass Sample\n{\n}\n?>\n")],
        );
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return \count($tokens) >= 2 && $tokens->isMonolithicPhp() && $tokens->isTokenKindFound(\T_CLOSE_TAG);
    }

    protected function applyFix(\SplFileInfo $file, Tokens $tokens): void
    {
        $closeTags = $tokens->findGivenKind(\T_CLOSE_TAG);
        $index = array_key_first($closeTags);

        if (isset($tokens[$index - 1]) && $tokens[$index - 1]->isWhitespace()) {
            $tokens->clearAt($index - 1);
        }
        $tokens->clearAt($index);

        $prevIndex = $tokens->getPrevMeaningfulToken($index);
        if ($tokens[$prevIndex]->equals('}')) {
            $needsSemicolon = $this->isExpressionEnd($tokens, $prevIndex);
        } else {
            $needsSemicolon = !$tokens[$prevIndex]->equalsAny([';', [\T_OPEN_TAG]]);
        }

        if ($needsSemicolon) {
            $tokens->insertAt($prevIndex + 1, new Token(';'));
        }
    }

    /**
     * Checks if the closing brace is the last token of a closure, an anonymous class or a `match`.
     */
    private function isExpressionEnd(Tokens $tokens, int $index): bool
    {
        $tokensAnalyzer = new TokensAnalyzer($tokens);
        $index = $tokens->findBlockStart(Tokens::BLOCK_TYPE_BRACE, $index);

        while (true) {
            $index = $tokens->getPrevMeaningfulToken($index);

            if ($tokens[$index]->equalsAny([';', '}', [\T_OPEN_TAG]])) {
                return false;
            }

            if ($tokens[$index]->isGivenKind(\T_FUNCTION)) {
                return $tokensAnalyzer->isLambda($index);
            }

            if ($tokens[$index]->isGivenKind(\T_CLASS)) {
                return $tokensAnalyzer->isAnonymousClass($index);
            }

            if ($tokens[$index]->isGivenKind(FCT::T_MATCH)) {
                return true;
            }

            $blockType = Tokens::detectBlockType($tokens[$index]);

            if (null !== $blockType && !$blockType['isStart']) {
                $index = $tokens->findBlockStart($blockType['type'], $index);
            }
        }
    }
}
