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

namespace PhpCsFixer\DocBlock;

use PhpCsFixer\Preg;

/**
 * @internal
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class DocBlockBoundaryNormalizer
{
    public static function normalize(string $content, string $indent, string $lineEnding): DocBlock
    {
        $doc = new DocBlock($content);

        if (!$doc->isMultiLine()) {
            return $doc;
        }

        $normalizedContent = $content;
        $firstLine = $doc->getLine(0);
        $lastLine = $doc->getLine(\count($doc->getLines()) - 1);

        if (null !== $firstLine && $firstLine->containsUsefulContent()) {
            $normalizedContent = Preg::replace('/\A\/\*\*/', '/**'.$lineEnding.$indent.' *', $normalizedContent);
        }

        if (null !== $lastLine && $lastLine->containsUsefulContent()) {
            $normalizedContent = Preg::replace('/\h*\*\/\z/', $lineEnding.$indent.' */', $normalizedContent);
        }

        return $normalizedContent === $content ? $doc : new DocBlock($normalizedContent);
    }
}
