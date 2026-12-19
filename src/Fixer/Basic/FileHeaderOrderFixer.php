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

namespace PhpCsFixer\Fixer\Basic;

use PhpCsFixer\AbstractFixer;
use PhpCsFixer\Fixer\WhitespacesAwareFixerInterface;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\Tokenizer\FCT;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;

/**
 * Ensures that the file-level docblock appears before declare statements.
 *
 * @author John Rayes <live627@gmail.com>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class FileHeaderOrderFixer extends AbstractFixer implements WhitespacesAwareFixerInterface
{
    public function getDefinition(): FixerDefinition
    {
        return new FixerDefinition(
            'Ensures that the file-level docblock appears before declare statements.',
            [
                new CodeSample(
                    <<<'PHP'
                        <?php
                        declare(strict_types=1);

                        /**
                         * Bootstrap for the application.
                         */

                        namespace App;

                        PHP,
                ),
                new CodeSample(
                    <<<'PHP'
                        <?php
                        declare(ticks=1);
                        declare(strict_types=1);

                        /**
                         * Bootstrap for the application.
                         */

                        namespace App;

                        PHP,
                ),
            ],
            'PSR-12 Section 3 requires the file-level docblock to precede declare statements.',
        );
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isMonolithicPhp() && !$tokens->isTokenKindFound(\T_OPEN_TAG_WITH_ECHO) && $tokens->isTokenKindFound(\T_DECLARE);
    }

    /**
     * {@inheritdoc}
     *
     * Must run after DeclareStrictTypesFixer, HeaderCommentFixer.
     */
    public function getPriority(): int
    {
        return -40;
    }

    protected function applyFix(\SplFileInfo $file, Tokens $tokens): void
    {
        $openTag = $tokens[0]->isGivenKind(\T_INLINE_HTML) ? 1 : 0;
        $first = $tokens->getNextNonWhitespace($openTag);

        if (
            null === $first
            || !$tokens[$openTag]->isGivenKind(\T_OPEN_TAG)
            || !$tokens[$first]->isGivenKind(\T_DECLARE)
        ) {
            return;
        }

        // Walk the run of consecutive declare statements. $last ends up as the
        // index of the final ';', and $index as the first token after the run.
        $index = $first;
        $last = null;

        while (null !== $index && $tokens[$index]->isGivenKind(\T_DECLARE)) {
            $open = $tokens->getNextMeaningfulToken($index);

            if (null === $open || !$tokens[$open]->equals('(')) {
                return;
            }

            $close = $tokens->findBlockEnd(Tokens::BLOCK_TYPE_PARENTHESIS, $open);
            $semicolon = $tokens->getNextMeaningfulToken($close);

            if (null === $semicolon || !$tokens[$semicolon]->equals(';')) {
                return;
            }

            $last = $semicolon;
            $index = $tokens->getNextNonWhitespace($semicolon);
        }

        // The token right after the declares must be the file docblock. Anything
        // else (class docblock, code, namespace, a plain comment) means no fix.
        if (null === $index || !$tokens[$index]->isGivenKind(\T_DOC_COMMENT)) {
            return;
        }

        $docblockIndex = $index;
        $lineEnding = $this->whitespacesConfig->getLineEnding();

        // A docblock directly above a class-like declaration documents that
        // declaration, not the file. Too ambiguous to move. If another docblock
        // follows, that one belongs to the class and this one is the file header.
        $afterDocblock = $tokens->getNextNonWhitespace($docblockIndex);

        if (null !== $afterDocblock && !$tokens[$afterDocblock]->isGivenKind(\T_DOC_COMMENT)) {
            $next = $tokens->getNextMeaningfulToken($docblockIndex);

            if (
                null !== $next
                && (
                    $tokens[$next]->isClassy()
                    || $tokens[$next]->isGivenKind([\T_ABSTRACT, \T_FINAL, FCT::T_READONLY, FCT::T_ATTRIBUTE])
                )
            ) {
                return;
            }
        }

        // Whitespace between the last declare and the docblock, if any. Reusing it as
        // the docblock/declare separator avoids inventing a new token.
        $gap = $last + 1;
        $gapToken = $gap < $docblockIndex ? $tokens[$gap] : null;

        // Keep the gap if it already holds a blank line. Otherwise insert one.
        $separator = null !== $gapToken && $gapToken->isWhitespace() && substr_count($gapToken->getContent(), "\n") >= 2
            ? $gapToken
            : new Token([\T_WHITESPACE, $lineEnding.$lineEnding]);

        $newTokens = [$tokens[$docblockIndex], $separator];

        for ($i = $first; $i <= $last; ++$i) {
            $newTokens[] = $tokens[$i];
        }

        $beforeFirst = $tokens[$first - 1];

        if ($beforeFirst->isWhitespace()) {
            $prefix = str_contains($tokens[$openTag]->getContent(), "\n")
                ? $lineEnding
                : $lineEnding.$lineEnding;

            $tokens[$first - 1] = new Token([\T_WHITESPACE, $prefix]);
        } else {
            // Nothing separates the open tag from the declare.
            $prefix = str_contains($beforeFirst->getContent(), "\n")
                ? $lineEnding
                : $lineEnding.$lineEnding;

            $newTokens = [
                new Token([\T_WHITESPACE, $prefix]),
                ...$newTokens,
            ];
        }

        $tokens->overrideRange($first, $docblockIndex, $newTokens);
    }
}
