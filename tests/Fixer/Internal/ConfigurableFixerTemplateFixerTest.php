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

namespace PhpCsFixer\Tests\Fixer\Internal;

use PhpCsFixer\Fixer\Internal\ConfigurableFixerTemplateFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\Internal\ConfigurableFixerTemplateFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\Internal\ConfigurableFixerTemplateFixer>
 *
 * @author Dariusz Rumiński <dariusz.ruminski@gmail.com>
 *
 * @requires OS Linux|Darwin
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(ConfigurableFixerTemplateFixer::class)]
#[RequiresOperatingSystem('Linux|Darwin')]
final class ConfigurableFixerTemplateFixerTest extends AbstractFixerTestCase
{
    /**
     * @dataProvider provideFixCases
     */
    #[DataProvider('provideFixCases')]
    public function testFix(string $expected, string $input): void
    {
        $this->doTest($expected, $input, new \SplFileInfo('SingleLineAfterImportsFixerTest.php'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideFixCases(): iterable
    {
        yield 'use the covered class name without the line ending' => [
            <<<'PHP'
                <?php
                /**
                 * @covers \PhpCsFixer\Fixer\Import\SingleLineAfterImportsFixer
                 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\Import\SingleLineAfterImportsFixer>
                 */
                final class SingleLineAfterImportsFixerTest extends AbstractFixerTestCase {}
                PHP,
            <<<'PHP'
                <?php
                /**
                 * @covers \PhpCsFixer\Fixer\Import\SingleLineAfterImportsFixer
                 */
                final class SingleLineAfterImportsFixerTest extends AbstractFixerTestCase {}
                PHP,
        ];
    }
}
