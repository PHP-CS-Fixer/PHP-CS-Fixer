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

use PhpCsFixer\AbstractNoUselessElseFixer;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\Tokens;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 *
 * @covers \PhpCsFixer\AbstractNoUselessElseFixer
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(AbstractNoUselessElseFixer::class)]
final class AbstractNoUselessElseFixerTest extends TestCase
{
    /**
     * @dataProvider provideIsSuperfluousElseCases
     */
    #[DataProvider('provideIsSuperfluousElseCases')]
    public function testIsSuperfluousElse(bool $expected, string $code): void
    {
        $fixer = $this->createAbstractNoUselessElseFixerDouble();
        $tokens = Tokens::fromCode($code);
        $index = $tokens->getNextTokenOfKind(0, [[\T_ELSE]]);

        self::assertSame(
            $expected,
            \Closure::bind(static fn (AbstractNoUselessElseFixer $fixer): bool => $fixer->isSuperfluousElse(
                $tokens,
                $index,
            ), null, AbstractNoUselessElseFixer::class)($fixer),
        );
    }

    /**
     * @return iterable<string, array{bool, string}>
     */
    public static function provideIsSuperfluousElseCases(): iterable
    {
        yield 'if' => [
            true,
            '<?php if ($a) { return; } else { foo(); }',
        ];

        yield 'if in loop with braces' => [
            true,
            '<?php while ($a) { if ($b) { break; } else { foo(); } }',
        ];

        yield 'if used as body of if without braces' => [
            false,
            '<?php if ($a) if ($b) { return; } else { foo(); }',
        ];

        yield 'if used as body of do without braces' => [
            false,
            '<?php do if ($a) { break; } else { foo(); } while ($b);',
        ];
    }

    private function createAbstractNoUselessElseFixerDouble(): AbstractNoUselessElseFixer
    {
        return new class extends AbstractNoUselessElseFixer {
            public function getDefinition(): FixerDefinitionInterface
            {
                throw new \BadMethodCallException('Not implemented.');
            }

            public function isCandidate(Tokens $tokens): bool
            {
                throw new \BadMethodCallException('Not implemented.');
            }

            protected function applyFix(\SplFileInfo $file, Tokens $tokens): void
            {
                throw new \BadMethodCallException('Not implemented.');
            }
        };
    }
}
