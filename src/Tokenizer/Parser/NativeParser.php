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

namespace PhpCsFixer\Tokenizer\Parser;

use PhpCsFixer\Tokenizer\Token;

/**
 * @internal
 *
 * @phpstan-import-type _PhpTokenPrototype from Token
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class NativeParser
{
    private function __construct() {}

    /**
     * @return list<_PhpTokenPrototype>
     */
    public static function parse(string $code): array
    {
        self::installTokenizationErrorHandler();

        try {
            return token_get_all($code, \TOKEN_PARSE);
        } finally {
            restore_error_handler();
        }
    }

    private static function installTokenizationErrorHandler(): void
    {
        $prevErrorHandler = set_error_handler(static function ($type, $msg, $file, $line, $context = []) use (&$prevErrorHandler) {
            // Ignore deprecations triggered by token_get_all for tokenized code.
            // It is not the responsibility of PHP CS Fixer to care about deprecations within the code being tokenized.
            if (\E_DEPRECATED === $type) {
                return true;
            }

            return null !== $prevErrorHandler ? $prevErrorHandler($type, $msg, $file, $line, $context) : false;
        });
    }
}
