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

namespace PhpCsFixer\Tests;

use PhpCsFixer\AbstractPhpdocToTypeDeclarationFixer;
use PhpCsFixer\Fixer\FunctionNotation\PhpdocToParamTypeFixer;
use PhpCsFixer\Fixer\FunctionNotation\PhpdocToPropertyTypeFixer;
use PhpCsFixer\Fixer\FunctionNotation\PhpdocToReturnTypeFixer;
use PhpCsFixer\Tokenizer\Tokens;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 *
 * @covers \PhpCsFixer\AbstractPhpdocToTypeDeclarationFixer
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(AbstractPhpdocToTypeDeclarationFixer::class)]
final class AbstractPhpdocToTypeDeclarationFixerTest extends TestCase
{
    /**
     * @dataProvider provideFormFeedAfterImportedTypeAliasCases
     */
    #[DataProvider('provideFormFeedAfterImportedTypeAliasCases')]
    public function testFormFeedAfterImportedTypeAlias(string $tag): void
    {
        $code = <<<PHP
            <?php
            /**
             * @{$tag} User from Types as UserData\f
             */
            class Foo {
                /** @var UserData */
                public \$user;

                /**
                 * @param UserData \$user
                 * @return UserData
                 */
                public function update(\$user) {}
            }
            PHP;

        $tokens = Tokens::fromCode($code);
        $file = new \SplFileInfo('test.php');

        foreach ([new PhpdocToParamTypeFixer(), new PhpdocToPropertyTypeFixer(), new PhpdocToReturnTypeFixer()] as $fixer) {
            $fixer->fix($file, $tokens);

            self::assertSame($code, $tokens->generateCode(), $fixer->getName());
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideFormFeedAfterImportedTypeAliasCases(): iterable
    {
        yield 'PHPStan' => ['phpstan-import-type'];

        yield 'Psalm' => ['psalm-import-type'];
    }
}
