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

namespace PhpCsFixer\Tests\Fixer\Basic;

use PhpCsFixer\Fixer\Basic\FileHeaderOrderFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PhpCsFixer\Tokenizer\Tokens;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\Basic\FileHeaderOrderFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\Basic\FileHeaderOrderFixer>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(FileHeaderOrderFixer::class)]
final class FileHeaderOrderFixerTest extends AbstractFixerTestCase
{
    /**
     * @dataProvider provideFixCases
     */
    #[DataProvider('provideFixCases')]
    public function testFix(string $expected, string $input, bool $expectUnchanged = false): void
    {
        if ($expectUnchanged) {
            $tokens = Tokens::fromCode($input);
            self::assertTrue($this->fixer->isCandidate($tokens));

            $this->fixer->fix(new \SplFileInfo(__FILE__), $tokens);

            self::assertSame($expected, $tokens->generateCode());
            self::assertFalse($tokens->isChanged());

            return;
        }

        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2?: bool}>
     */
    public static function provideFixCases(): iterable
    {
        yield 'move the file docblock before multiple declare statements' => [
            <<<'PHP'
                <?php

                /**
                 * Bootstrap for the application.
                 */

                declare(ticks=1);
                declare(strict_types=1);

                namespace App;
                PHP,
            <<<'PHP'
                <?php
                declare(ticks=1);
                declare(strict_types=1);

                /**
                 * Bootstrap for the application.
                 */

                namespace App;
                PHP,
        ];

        yield 'move the file docblock before a single declare statement' => [
            <<<'PHP'
                <?php

                /** Application header. */

                declare(strict_types=1);

                namespace App;
                PHP,
            <<<'PHP'
                <?php
                declare(strict_types=1);
                /** Application header. */

                namespace App;
                PHP,
        ];

        yield 'add a blank line after the open tag when the declare shares its line' => [
            str_replace('<?php', '<?php ', <<<'PHP'
                <?php

                /** Application header. */

                declare(strict_types=1);

                namespace App;
                PHP),
            <<<'PHP'
                <?php declare(strict_types=1);
                /** Application header. */

                namespace App;
                PHP,
        ];

        yield 'move the file docblock before a declare without a namespace' => [
            <<<'PHP'
                <?php

                /** Application header. */

                declare(strict_types=1);
                final class Example {}
                PHP,
            <<<'PHP'
                <?php
                declare(strict_types=1);
                /** Application header. */
                final class Example {}
                PHP,
        ];

        yield 'retain an existing blank-line gap after the file docblock' => [
            <<<'PHP'
                <?php

                /** Application header. */

                declare(strict_types=1);


                namespace App;
                PHP,
            <<<'PHP'
                <?php
                declare(strict_types=1);

                /** Application header. */


                namespace App;
                PHP,
        ];

        yield 'keep the docblock before the declare when already ordered' => [
            <<<'PHP'
                <?php
                /** Application header. */
                declare(strict_types=1);

                namespace App;
                PHP,
            <<<'PHP'
                <?php
                /** Application header. */
                declare(strict_types=1);

                namespace App;
                PHP,
            true,
        ];

        yield 'do not move a docblock past code following the declare' => [
            <<<'PHP'
                <?php
                declare(strict_types=1);
                $value = 1;
                /** Class documentation. */
                final class Example {}
                PHP,
            <<<'PHP'
                <?php
                declare(strict_types=1);
                $value = 1;
                /** Class documentation. */
                final class Example {}
                PHP,
            true,
        ];

        yield 'testDoesNotMoveDocblockThatFollowsNamespace' => [
            <<<'PHP'
                <?php
                declare(strict_types=1);

                namespace App;

                /** Class documentation. */
                final class Example {}
                PHP,
            <<<'PHP'
                <?php
                declare(strict_types=1);

                namespace App;

                /** Class documentation. */
                final class Example {}
                PHP,
            true,
        ];

        yield 'do not move the docblock past a plain comment' => [
            <<<'PHP'
                <?php
                declare(strict_types=1);
                // Keep this comment in place.
                /** Application header. */

                namespace App;
                PHP,
            <<<'PHP'
                <?php
                declare(strict_types=1);
                // Keep this comment in place.
                /** Application header. */

                namespace App;
                PHP,
            true,
        ];
    }
}
