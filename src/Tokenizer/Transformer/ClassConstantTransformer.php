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

namespace PhpCsFixer\Tokenizer\Transformer;

use PhpCsFixer\Tokenizer\AbstractTransformer;
use PhpCsFixer\Tokenizer\CT;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;

/**
 * Transform `class` class' constant from T_CLASS into CT::T_CLASS_CONSTANT.
 *
 * @author Dariusz Rumiński <dariusz.ruminski@gmail.com>
 *
 * @internal
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class ClassConstantTransformer extends AbstractTransformer
{
    public function getRequiredPhpVersionId(): int
    {
        return 5_05_00;
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isTokenKindFound(\T_DOUBLE_COLON);
    }

    public function process(Tokens $tokens): void
    {
        foreach ($tokens->findGivenKind(\T_DOUBLE_COLON) as $index => $token) {
            $nextIndex = $tokens->getNextMeaningfulToken($index);
            $nextToken = $tokens[$nextIndex];

            if ($nextToken->isGivenKind([\T_CLASS, \T_STRING]) && 0 === strcasecmp($nextToken->getContent(), 'class')) {
                $tokens[$nextIndex] = new Token([CT::T_CLASS_CONSTANT, $nextToken->getContent()]);
            }
        }
    }

    public function getCustomTokens(): array
    {
        return [CT::T_CLASS_CONSTANT];
    }
}
