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
use PhpCsFixer\WhitespacesFixerConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\Basic\FileHeaderOrderFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\Basic\FileHeaderOrderFixer>
 *
 * @author John Rayes <live627@gmail.com>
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
    public function testFix(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{0: string, 1?: string}>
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
        ];

        yield 'do not move a docblock past code following the declare' => [
            <<<'PHP'
                <?php
                declare(strict_types=1);
                $value = 1;
                /** Class documentation. */
                final class Example {}
                PHP,
        ];

        yield 'testDoesNotMoveDocblockThatFollowsNamespace' => [
            <<<'PHP'
                <?php
                declare(strict_types=1);

                namespace App;

                /** Class documentation. */
                final class Example {}
                PHP,
        ];

        yield 'do not move the docblock past a plain comment' => [
            <<<'PHP'
                <?php
                declare(strict_types=1);
                // Keep this comment in place.
                /** Application header. */

                namespace App;
                PHP,
        ];

        yield 'collapse extra blank lines between the open tag and the declare' => [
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

        yield 'handle extra spaces between the open tag and a same-line declare' => [
            str_replace('<?php', '<?php ', <<<'PHP'
                <?php

                /** Application header. */

                declare(strict_types=1);

                namespace App;
                PHP),
            <<<'PHP'
                <?php  declare(strict_types=1);
                /** Application header. */

                namespace App;
                PHP,
        ];

        yield 'ignore declare block syntax' => [
            <<<'PHP'
                <?php
                declare(ticks=1) {
                    /** Not a file header. */
                }
                PHP,
        ];

        yield 'move a docblock that directly follows the declare' => [
            <<<'PHP'
                <?php

                /** Application header. */

                declare(strict_types=1);

                namespace App;
                PHP,
            <<<'PHP'
                <?php
                declare(strict_types=1);/** Application header. */

                namespace App;
                PHP,
        ];

        yield 'move a docblock found between two declares' => [
            <<<'PHP'
                <?php

                /** Header. */

                declare(ticks=1);
                declare(strict_types=1);
                PHP,
            <<<'PHP'
                <?php
                declare(ticks=1);
                /** Header. */
                declare(strict_types=1);
                PHP,
        ];

        yield 'ignore a docblock without a declare' => [
            <<<'PHP'
                <?php
                /** Application header. */

                namespace App;
                PHP,
        ];

        yield 'ignore a declare without a docblock' => [
            <<<'PHP'
                <?php
                declare(strict_types=1);

                namespace App;
                PHP,
        ];

        yield 'ignore a declare closed by a close tag in a markup file' => [
            <<<'PHP'
                <?php declare(strict_types=1) ?>
                <html>
                <?php /** Not a file header. */ ?>
                </html>
                PHP,
        ];

        yield 'move the file docblock in a shebang file' => [
            <<<'PHP'
                #!/usr/bin/env php
                <?php

                /** Application header. */

                declare(strict_types=1);

                namespace App;
                PHP,
            <<<'PHP'
                #!/usr/bin/env php
                <?php
                declare(strict_types=1);
                /** Application header. */

                namespace App;
                PHP,
        ];

        yield 'ignore a shebang file that is already ordered' => [
            <<<'PHP'
                #!/usr/bin/env php
                <?php
                /** Application header. */
                declare(strict_types=1);

                namespace App;
                PHP,
        ];

        yield 'move the file docblock before multiple declares in a shebang file' => [
            <<<'PHP'
                #!/usr/bin/env php
                <?php

                /** Application header. */

                declare(ticks=1);
                declare(strict_types=1);

                namespace App;
                PHP,
            <<<'PHP'
                #!/usr/bin/env php
                <?php
                declare(ticks=1);
                declare(strict_types=1);

                /** Application header. */

                namespace App;
                PHP,
        ];

        yield 'move the file docblock in a shebang file with extra blank lines after the open tag' => [
            <<<'PHP'
                #!/usr/bin/env php
                <?php

                /** Application header. */

                declare(strict_types=1);

                namespace App;
                PHP,
            <<<'PHP'
                #!/usr/bin/env php
                <?php


                declare(strict_types=1);
                /** Application header. */

                namespace App;
                PHP,
        ];

        yield 'move the file docblock in a shebang file when the declare shares the open tag line' => [
            str_replace('<?php', '<?php ', <<<'PHP'
                #!/usr/bin/env php
                <?php

                /** Application header. */

                declare(strict_types=1);

                namespace App;
                PHP),
            <<<'PHP'
                #!/usr/bin/env php
                <?php declare(strict_types=1);
                /** Application header. */

                namespace App;
                PHP,
        ];

        yield 'ignore a shebang file with a declare but no docblock' => [
            <<<'PHP'
                #!/usr/bin/env php
                <?php
                declare(strict_types=1);

                namespace App;
                PHP,
        ];

        yield 'ignore a shebang file with a plain comment after the declare' => [
            <<<'PHP'
                #!/usr/bin/env php
                <?php
                declare(strict_types=1);
                // Keep this comment in place.
                /** Application header. */

                namespace App;
                PHP,
        ];

        yield 'ignore leading markup that is not a shebang' => [
            <<<'PHP'
                <html>
                <?php
                declare(strict_types=1);
                /** Application header. */

                namespace App;
                PHP,
        ];

        yield 'ignore a shebang-like line that is not at the start of the file' => [
            <<<'PHP'
                <?php
                declare(strict_types=1);
                ?>
                #!/usr/bin/env php
                <?php
                /** Not a file header. */
                PHP,
        ];

        yield 'ignore an echo tag after a markup-form declare' => [
            <<<'PHP'
                <?php declare(strict_types=1) ?>
                <h1><?= $title ?></h1>
                <?php /** Not a file header. */ ?>
                PHP,
        ];

        yield 'ignore an echo tag that contains a docblock-like comment' => [
            <<<'PHP'
                <?php declare(strict_types=1) ?>
                <?= /** Not a file header. */ $title ?>
                PHP,
        ];
    }

    /**
     * @dataProvider provideWithWhitespacesConfigCases
     */
    #[DataProvider('provideWithWhitespacesConfigCases')]
    public function testWithWhitespacesConfig(string $expected, ?string $input = null): void
    {
        $this->fixer->setWhitespacesConfig(new WhitespacesFixerConfig("\t", "\r\n"));

        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<int, array{string, string}>
     */
    public static function provideWithWhitespacesConfigCases(): iterable
    {
        yield [
            "<?php\r\n\r\n/** Application header. */\r\n\r\ndeclare(strict_types=1);\r\n\r\nnamespace App;",
            "<?php\r\ndeclare(strict_types=1);\r\n/** Application header. */\r\n\r\nnamespace App;",
        ];
    }
}
