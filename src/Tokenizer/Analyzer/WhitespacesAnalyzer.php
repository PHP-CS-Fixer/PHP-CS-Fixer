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

namespace PhpCsFixer\Tokenizer\Analyzer;

use PhpCsFixer\Preg;
use PhpCsFixer\Tokenizer\Tokens;

/**
 * @internal
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class WhitespacesAnalyzer
{
    public static function detectIndent(Tokens $tokens, int $index): string
    {
        while (true) {
            $whitespaceIndex = $tokens->getPrevTokenOfKind($index, [[\T_WHITESPACE]]);

            if (null === $whitespaceIndex) {
                return '';
            }

            $whitespaceToken = $tokens[$whitespaceIndex];

            if (str_contains($whitespaceToken->getContent(), "\n")) {
                break;
            }

            $prevToken = $tokens[$whitespaceIndex - 1];

            if ($prevToken->isGivenKind([\T_OPEN_TAG, \T_COMMENT]) && "\n" === substr($prevToken->getContent(), -1)) {
                break;
            }

            $index = $whitespaceIndex;
        }

        $explodedContent = explode("\n", $whitespaceToken->getContent());

        return end($explodedContent);
    }

    /**
     * Tells if the tokens around the given one would become different ones without it, e.g. `class` and `Foo` a name, or `-` and `-` a decrement.
     */
    public static function isRequiredInPlaceOf(Tokens $tokens, int $index): bool
    {
        $prevIndex = $tokens->getNonEmptySibling($index, -1);
        $nextIndex = $tokens->getNonEmptySibling($index, 1);

        if (null === $prevIndex || null === $nextIndex) {
            return false;
        }

        $left = $tokens[$prevIndex];
        $right = $tokens[$nextIndex];

        if ($left->equals('.')) {
            return $right->isGivenKind([\T_LNUMBER, \T_DNUMBER]);
        }

        if ($right->equals('.')) {
            return $left->isGivenKind(\T_LNUMBER);
        }

        if ($left->equalsAny(['+', '-', '<'])) {
            return str_starts_with($right->getContent(), $left->getContent());
        }

        return Preg::match('/(?:\w|[^\x00-\x7F])$/', $left->getContent())
            && Preg::match('/^(?:[\w\\\]|[^\x00-\x7F])/', $right->getContent());
    }
}
