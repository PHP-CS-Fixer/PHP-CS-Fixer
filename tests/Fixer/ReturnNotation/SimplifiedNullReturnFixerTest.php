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

namespace PhpCsFixer\Tests\Fixer\ReturnNotation;

use PhpCsFixer\Fixer\ReturnNotation\SimplifiedNullReturnFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\ReturnNotation\SimplifiedNullReturnFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\ReturnNotation\SimplifiedNullReturnFixer>
 *
 * @author Graham Campbell <hello@gjcampbell.co.uk>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(SimplifiedNullReturnFixer::class)]
final class SimplifiedNullReturnFixerTest extends AbstractFixerTestCase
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
     * @return iterable<int, array{0: non-empty-string, 1?: non-empty-string}>
     */
    public static function provideFixCases(): iterable
    {
        // check correct statements aren't changed
        yield ['<?php return  ;'];

        yield ['<?php return \'null\';'];

        yield ['<?php return false;'];

        yield ['<?php return (false );'];

        yield ['<?php return null === foo();'];

        yield ['<?php return array() == null ;'];

        // check we modified those that can be changed
        yield ['<?php return;', '<?php return null;'];

        yield ['<?php return;', '<?php return (null);'];

        yield ['<?php return;', '<?php return ( null    );'];

        yield ['<?php return;', '<?php return ( (( null)));'];

        yield ['<?php return /* hello */;', '<?php return /* hello */ null  ;'];

        yield ['<?php return;', '<?php return NULL;'];

        yield ['<?php return;', "<?php return\n(\nnull\n)\n;"];

        yield ['<?php function foo(): ? /* C */ int { return null; }'];

        yield ['<?php function foo(): ?int { if (false) { return null; } }'];

        yield ['<?php function foo(): int { return null; }'];

        yield ['<?php function foo(): A\B\C { return null; }'];

        yield [
            '<?php function foo(): ?int { return null; } return;',
            '<?php function foo(): ?int { return null; } return null;',
        ];

        yield [
            '<?php function foo() { return; } function bar(): ?A\B\C\D { return null; } function baz() { return; }',
            '<?php function foo() { return null; } function bar(): ?A\B\C\D { return null; } function baz() { return null; }',
        ];

        yield [
            '<?php function foo(): ?int { $bar = function() { return; }; return null; }',
            '<?php function foo(): ?int { $bar = function() { return null; }; return null; }',
        ];

        yield [
            '<?php function foo(): void { return; }',
        ];

        yield ['<?php return ?>', '<?php return null ?>'];

        yield ['<?php return [] ?>'];

        yield [
            '<?php
                    return // hello
                    ?>
                ',
            '<?php
                    return null // hello
                    ?>
                ',
        ];

        yield [
            '<?php
                    return
                    // hello
                    ?>
                ',
            '<?php
                    return null
                    // hello
                    ?>
                ',
        ];

        yield [
            '<?php
                    return // hello
                    ;
                ',
            '<?php
                    return null // hello
                    ;
                ',
        ];

        yield [
            '<?php
                    return
                    // hello
                    ;
                ',
            '<?php
                    return null
                    // hello
                    ;
                ',
        ];

        yield 'single-line comment before null' => [
            '<?php
                    return // hello
                        ;
                ',
            '<?php
                    return // hello
                        null;
                ',
        ];

        yield 'single-line comment before null in parentheses' => [
            '<?php
                    return # hello
                        ;
                ',
            '<?php
                    return # hello
                        (null);
                ',
        ];

        yield [
            '<?php interface Foo { public function bar(): void; } return;',
            '<?php interface Foo { public function bar(): void; } return null;',
        ];

        yield [
            '<?php function foo(?int $x) { return; }',
            '<?php function foo(?int $x) { return null; }',
        ];
    }

    /**
     * @requires PHP >= 8.0.0
     *
     * @dataProvider provideFix80Cases
     */
    #[RequiresPhp('>= 8.0.0')]
    #[DataProvider('provideFix80Cases')]
    public function testFix80(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<int, array{0: non-empty-string, 1?: non-empty-string}>
     */
    public static function provideFix80Cases(): iterable
    {
        yield [
            '<?php
            function test(): null|int
            {
                if (true) { return null; }
                return 42;
            }',
        ];

        yield [
            '<?php
            function test(): null|array
            {
                if (true) { return null; }
                return [];
            }',
        ];

        yield [
            '<?php
            function test(): array|null
            {
                if (true) { return null; }
                return [];
            }',
        ];

        yield [
            '<?php
            function test(): null|callable
            {
                if (true) { return null; }
                return static function (): void {};
            }',
        ];

        yield [
            '<?php
            class Foo
            {
                public function test(): null|static
                {
                    if (true) { return null; }
                    return $this;
                }
            }',
        ];
    }

    /**
     * @dataProvider provideFix82Cases
     *
     * @requires PHP >= 8.2.0
     */
    #[DataProvider('provideFix82Cases')]
    #[RequiresPhp('>= 8.2.0')]
    public function testFix82(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{0: non-empty-string, 1?: non-empty-string}>
     */
    public static function provideFix82Cases(): iterable
    {
        yield 'DNF return type' => [
            '<?php
            function test(): null|(Foo&Bar)
            {
                if (true) { return null; }
                return new FooBar();
            }',
        ];
    }

    /**
     * @dataProvider provideFix84Cases
     *
     * @requires PHP >= 8.4.0
     */
    #[DataProvider('provideFix84Cases')]
    #[RequiresPhp('>= 8.4.0')]
    public function testFix84(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{string, 1?: string}>
     */
    public static function provideFix84Cases(): iterable
    {
        yield 'nullable property with hook' => [
            <<<'PHP'
                <?php class Foo
                {
                    public ?string $bar {
                        get {
                            if ($this->bar === 'top secret') {
                                return null;
                            }
                            return $this->bar;
                        }
                    }
                }
                PHP,
        ];

        yield 'nullable property with hook and callable' => [
            <<<'PHP'
                <?php class Foo
                {
                    public ?string $bar {
                        get {
                            $getSecret = function () {
                                if (random_int(0, 1) === 0) {
                                    return;
                                }
                                return 'top secret';
                            };

                            if ($getSecret() === null) {
                                return null;
                            }
                            return $this->bar;
                        }
                    }
                }
                PHP,
            <<<'PHP'
                <?php class Foo
                {
                    public ?string $bar {
                        get {
                            $getSecret = function () {
                                if (random_int(0, 1) === 0) {
                                    return null;
                                }
                                return 'top secret';
                            };

                            if ($getSecret() === null) {
                                return null;
                            }
                            return $this->bar;
                        }
                    }
                }
                PHP,
        ];
    }
}
