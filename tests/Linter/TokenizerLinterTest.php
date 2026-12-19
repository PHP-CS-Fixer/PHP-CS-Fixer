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

namespace PhpCsFixer\Tests\Linter;

use PhpCsFixer\Linter\LinterInterface;
use PhpCsFixer\Linter\TokenizerLinter;
use PhpCsFixer\Linter\TokenizerLintingResult;
use PhpCsFixer\Tokenizer\Tokens;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * @author Dariusz Rumiński <dariusz.ruminski@gmail.com>
 *
 * @internal
 *
 * @covers \PhpCsFixer\Linter\TokenizerLinter
 * @covers \PhpCsFixer\Linter\TokenizerLintingResult
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(TokenizerLinter::class)]
#[CoversClass(TokenizerLintingResult::class)]
final class TokenizerLinterTest extends AbstractLinterTestCase
{
    public function testIsAsync(): void
    {
        self::assertFalse($this->createLinter()->isAsync());
    }

    public function testLintSourcePreservesCachedTokens(): void
    {
        $source = '<?php echo 123;';
        $tokens = Tokens::fromCode($source);

        $this->createLinter()->lintSource($source)->check();

        self::assertSame($tokens, Tokens::fromCode($source));
    }

    protected function createLinter(): LinterInterface
    {
        return new TokenizerLinter();
    }
}
