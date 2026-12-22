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

namespace PhpCsFixer\Fixer\ArrayNotation;

use PhpCsFixer\AbstractFixer;
use PhpCsFixer\Fixer\WhitespacesAwareFixerInterface;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Preg;
use PhpCsFixer\Tokenizer\CT;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;

/**
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class FullyMultilineArrayFixer extends AbstractFixer implements WhitespacesAwareFixerInterface
{
    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'An array that spans multiple lines must have each element on its own line, with the opening bracket at the end of its line and the closing bracket on a line of its own.',
            [
                new CodeSample(
                    <<<'PHP'
                        <?php
                        $foo = [$bar,
                            $baz, $qux];
                        $quux = [$bar, $baz, $qux];

                        PHP,
                ),
                new CodeSample(
                    <<<'PHP'
                        <?php
                        $foo = array('bar' => $bar,
                            'baz' => $baz);

                        PHP,
                ),
            ],
        );
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isAnyTokenKindsFound([\T_ARRAY, CT::T_ARRAY_BRACKET_OPEN]);
    }

    /**
     * {@inheritdoc}
     *
     * Must run before ArrayIndentationFixer, TrailingCommaInMultilineFixer.
     * Must run after NoMultilineWhitespaceAroundDoubleArrowFixer.
     */
    public function getPriority(): int
    {
        return 30;
    }

    protected function applyFix(\SplFileInfo $file, Tokens $tokens): void
    {
        for ($index = $tokens->count() - 1; $index >= 0; --$index) {
            $token = $tokens[$index];

            if ($token->isGivenKind(CT::T_ARRAY_BRACKET_OPEN)) {
                $this->fixArray($tokens, $index, $tokens->findBlockEnd(Tokens::BLOCK_TYPE_ARRAY_BRACKET, $index));

                continue;
            }

            if ($token->isGivenKind(\T_ARRAY)) {
                $startIndex = $tokens->getNextMeaningfulToken($index);

                $this->fixArray($tokens, $startIndex, $tokens->findBlockEnd(Tokens::BLOCK_TYPE_PARENTHESIS, $startIndex));
            }
        }
    }

    private function fixArray(Tokens $tokens, int $startIndex, int $endIndex): void
    {
        if ($tokens->getNextMeaningfulToken($startIndex) === $endIndex) {
            return;
        }

        if (!$this->isMultiline($tokens, $startIndex, $endIndex)) {
            return;
        }

        $existingIndentation = $this->findExistingIndentation($tokens, $startIndex);

        if (null === $existingIndentation) {
            return;
        }

        $lineEnding = $this->whitespacesConfig->getLineEnding();
        $indentation = $existingIndentation.$this->whitespacesConfig->getIndent();

        $previousIndex = $tokens->getPrevNonWhitespace($endIndex);

        if (!$this->isEndOfLineComment($tokens, $previousIndex)) {
            $tokens->ensureWhitespaceAtIndex(
                $tokens[$endIndex - 1]->isWhitespace() ? $endIndex - 1 : $endIndex,
                0,
                $lineEnding.$existingIndentation,
            );
        }

        for ($index = $tokens->getPrevNonWhitespace($endIndex); $index > $startIndex; --$index) {
            $index = $this->skipBlock($tokens, $index);

            if ($tokens[$index]->equals(',')) {
                $this->ensureNewlineAfter($tokens, $index, $lineEnding.$indentation);
            }
        }

        $this->ensureNewlineAfter($tokens, $startIndex, $lineEnding.$indentation);
    }

    /**
     * Returns whether a newline appears directly inside the array, outside of any nested block, or an element is a heredoc or nowdoc.
     */
    private function isMultiline(Tokens $tokens, int $startIndex, int $endIndex): bool
    {
        for ($index = $endIndex - 1; $index > $startIndex; --$index) {
            if ($tokens[$index]->isGivenKind(\T_END_HEREDOC)) {
                return true;
            }

            $index = $this->skipBlock($tokens, $index);
            $token = $tokens[$index];

            if (($token->isWhitespace() || $token->isComment()) && str_contains($token->getContent(), "\n")) {
                return true;
            }
        }

        return false;
    }

    /**
     * When the token at the given index closes a nested block, returns the index of the token that opens it.
     */
    private function skipBlock(Tokens $tokens, int $index): int
    {
        $token = $tokens[$index];

        if ($token->equals(')')) {
            return $tokens->findBlockStart(Tokens::BLOCK_TYPE_PARENTHESIS, $index);
        }

        if ($token->equals('}')) {
            return $tokens->findBlockStart(Tokens::BLOCK_TYPE_BRACE, $index);
        }

        $blockType = Tokens::detectBlockType($token);

        if (null !== $blockType && false === $blockType['isStart']) {
            return $tokens->findBlockStart($blockType['type'], $index);
        }

        if ($token->isGivenKind(\T_END_HEREDOC)) {
            return $tokens->getPrevTokenOfKind($index, [[\T_START_HEREDOC]]);
        }

        return $index;
    }

    /**
     * Returns the indentation of the line on which the token at the given index appears, or null when it cannot be determined.
     */
    private function findExistingIndentation(Tokens $tokens, int $index): ?string
    {
        do {
            $index = $tokens->getPrevTokenOfKind(
                $index,
                [[\T_ENCAPSED_AND_WHITESPACE], [\T_INLINE_HTML], [\T_OPEN_TAG], [\T_WHITESPACE]],
            );
        } while (null !== $index && !str_contains($tokens[$index]->getContent(), "\n"));

        if (null === $index) {
            return '';
        }

        if (!$tokens[$index]->isGivenKind([\T_OPEN_TAG, \T_WHITESPACE])) {
            return null;
        }

        return Preg::replace('/^.*\n/s', '', $tokens[$index]->getContent());
    }

    private function ensureNewlineAfter(Tokens $tokens, int $index, string $whitespace): void
    {
        $nextIndex = $tokens->getNextNonWhitespace($index);

        if ($this->isEndOfLineComment($tokens, $nextIndex)) {
            return;
        }

        if ($tokens[$nextIndex]->isComment() && !$this->isNewline($tokens[$index + 1])) {
            $nextIndex = $tokens->getNextMeaningfulToken($nextIndex);

            if (!$this->isNewline($tokens[$nextIndex - 1])) {
                $tokens->ensureWhitespaceAtIndex(
                    $tokens[$nextIndex - 1]->isWhitespace() ? $nextIndex - 1 : $nextIndex,
                    0,
                    $whitespace,
                );
            }

            return;
        }

        if (
            $tokens[$tokens->getNextMeaningfulToken($index)]->isGivenKind(CT::T_ARRAY_BRACKET_CLOSE)
            || $tokens[$tokens->getNextMeaningfulToken($index)]->equals(')')
        ) {
            return;
        }

        if ($this->isNewline($tokens[$index + 1])) {
            return;
        }

        $tokens->ensureWhitespaceAtIndex($index + 1, 0, $whitespace);
    }

    /**
     * Returns whether the token at the given index is a comment that is directly followed by a newline.
     */
    private function isEndOfLineComment(Tokens $tokens, int $index): bool
    {
        if (!$tokens[$index]->isComment()) {
            return false;
        }

        if (str_ends_with($tokens[$index]->getContent(), "\n")) {
            return true;
        }

        return $this->isNewline($tokens[$index + 1]);
    }

    private function isNewline(Token $token): bool
    {
        return $token->isWhitespace() && str_contains($token->getContent(), "\n");
    }
}
