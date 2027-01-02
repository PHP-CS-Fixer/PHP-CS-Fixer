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

namespace PhpCsFixer\Linter;

use PhpCsFixer\FileReader;
use PhpCsFixer\Hasher;
use PhpCsFixer\Tokenizer\Parser\NativeParser;
use PhpCsFixer\Tokenizer\Tokens;

/**
 * Handle PHP code linting.
 *
 * @author Dariusz Rumiński <dariusz.ruminski@gmail.com>
 *
 * @readonly
 *
 * @internal
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class TokenizerLinter implements LinterInterface
{
    public function isAsync(): bool
    {
        return false;
    }

    public function lintFile(string $path): LintingResultInterface
    {
        $source = FileReader::createSingleton()->read($path);

        try {
            // Parse the file afresh and cache the tokens for the runner.
            // Note:
            // - This is side-effect hack to pre-populate the cache for Tokens, as we call `lintFile()` in pre-fixing phase, just before building Tokens collection.
            // - In current codebase, the `lintSource` is clled only in post-fixing phase and does not need to pre-populate the cache.

            Tokens::clearCache(Hasher::calculate($source));
            Tokens::fromCode($source);

            return new TokenizerLintingResult();
        } catch (\CompileError|\ParseError $e) {
            return new TokenizerLintingResult($e);
        }
    }

    public function lintSource(string $source): LintingResultInterface
    {
        try {
            // After fixing, only the syntax needs to be checked.
            NativeParser::parse($source);

            return new TokenizerLintingResult();
        } catch (\CompileError|\ParseError $e) {
            return new TokenizerLintingResult($e);
        }
    }
}
