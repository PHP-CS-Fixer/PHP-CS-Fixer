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

namespace PhpCsFixer\Tests\Fixer\ClassNotation;

use PhpCsFixer\Fixer\ClassNotation\PhpdocReadonlyClassCommentToKeywordFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\ClassNotation\PhpdocReadonlyClassCommentToKeywordFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\ClassNotation\PhpdocReadonlyClassCommentToKeywordFixer>
 *
 * @author Marcel Behrmann <marcel@behrmann.dev>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(PhpdocReadonlyClassCommentToKeywordFixer::class)]
final class PhpdocReadonlyClassCommentToKeywordFixerTest extends AbstractFixerTestCase
{
    /**
     * @dataProvider provideFixCases
     *
     * @requires PHP >= 8.2.0
     */
    #[DataProvider('provideFixCases')]
    #[RequiresPhp('>= 8.2.0')]
    public function testFix(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<array{0: string, 1?: string}>
     */
    public static function provideFixCases(): iterable
    {
        yield [
            <<<'EOT'
                <?php


                readonly class C {
                }
                EOT,
            <<<'EOT'
                <?php

                /** @readonly */
                class C {
                }
                EOT,
        ];

        yield [
            <<<'EOT'
                <?php

                /**
                 */
                readonly class C {
                }
                EOT,
            <<<'EOT'
                <?php

                /**
                 * @readonly
                 */
                class C {
                }
                EOT,
        ];

        yield [
            <<<'EOT'
                <?php

                /**
                 * Very impressive class
                 *
                 */
                readonly class C {
                }
                EOT,
            <<<'EOT'
                <?php

                /**
                 * Very impressive class
                 *
                 * @readonly
                 */
                class C {
                }
                EOT,
        ];

        yield [
            <<<'EOT'
                <?php

                /**
                 */
                final readonly class C {
                }
                EOT,
            <<<'EOT'
                <?php

                /**
                 * @readonly
                 */
                final class C {
                }
                EOT,
        ];

        yield [
            <<<'EOT'
                <?php

                /**
                 */
                abstract readonly class C {
                }
                EOT,
            <<<'EOT'
                <?php

                /**
                 * @readonly
                 */
                abstract class C {
                }
                EOT,
        ];

        yield [
            <<<'EOT'
                <?php
                /**
                 */
                readonly class A {
                }
                EOT,
            <<<'EOT'
                <?php
                /**
                 * @readonly
                 */
                readonly class A {
                }
                EOT,
        ];

        yield [
            <<<'EOT'
                <?php
                /** Class A. */
                class A {
                }
                EOT,
        ];

        yield 'typed properties and promoted properties' => [
            <<<'EOT'
                <?php
                /**
                 */
                final readonly class A {
                    public int $a, $b;
                    private ?\Foo\Bar $c;
                    protected (B&C)|null $d;
                    public \Foo\Bar $f;
                    public Foo\Bar $g;
                    public namespace\Foo $h;
                    public function __construct(public string $e = '', ?int $notPromoted = null, public int &$i = 0) {
                        static $counter = 0;
                        $x = new class { public $untypedInAnonymousClass = 1; };
                    }
                }
                EOT,
            <<<'EOT'
                <?php
                /**
                 * @readonly
                 */
                final class A {
                    public int $a, $b;
                    private ?\Foo\Bar $c;
                    protected (B&C)|null $d;
                    public \Foo\Bar $f;
                    public Foo\Bar $g;
                    public namespace\Foo $h;
                    public function __construct(public string $e = '', ?int $notPromoted = null, public int &$i = 0) {
                        static $counter = 0;
                        $x = new class { public $untypedInAnonymousClass = 1; };
                    }
                }
                EOT,
        ];

        yield 'untyped property' => [
            <<<'EOT'
                <?php
                /**
                 * @readonly
                 */
                final class A {
                    /** @var int */
                    public $a;
                }
                EOT,
        ];

        yield 'untyped property declared with var' => [
            <<<'EOT'
                <?php
                /** @readonly */
                class A {
                    var $a;
                }
                EOT,
        ];

        yield 'untyped promoted property' => [
            <<<'EOT'
                <?php
                /** @readonly */
                class A {
                    public function __construct(public int $a, private $b) {}
                }
                EOT,
        ];

        yield 'static property' => [
            <<<'EOT'
                <?php
                /** @readonly */
                class A {
                    public int $a;
                    private static int $b;
                }
                EOT,
        ];
    }

    /**
     * @dataProvider provideFixPre86Cases
     *
     * @requires PHP ~8.2.0 || ~8.3.0 || ~8.4.0 || ~8.5.0
     */
    #[DataProvider('provideFixPre86Cases')]
    #[RequiresPhp('~8.2.0 || ~8.3.0 || ~8.4.0 || ~8.5.0')]
    public function testFixPre86(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{0: string, 1?: string}>
     */
    public static function provideFixPre86Cases(): iterable
    {
        yield 'property with default value' => [
            <<<'EOT'
                <?php
                /** @readonly */
                class A {
                    public int $a = 1;
                }
                EOT,
        ];

        yield 'property with default value in multi-property declaration' => [
            <<<'EOT'
                <?php
                /** @readonly */
                class A {
                    public int $a, $b = 2;
                }
                EOT,
        ];
    }

    /**
     * @dataProvider provideFix86Cases
     *
     * @requires PHP >= 8.6.0
     */
    #[DataProvider('provideFix86Cases')]
    #[RequiresPhp('>= 8.6.0')]
    public function testFix86(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{0: string, 1?: string}>
     */
    public static function provideFix86Cases(): iterable
    {
        yield 'properties with default values' => [
            <<<'EOT'
                <?php

                readonly class A {
                    public int $a = 1;
                    public int $b, $c = 2;
                }
                EOT,
            <<<'EOT'
                <?php
                /** @readonly */
                class A {
                    public int $a = 1;
                    public int $b, $c = 2;
                }
                EOT,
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
     * @return iterable<string, array{0: string, 1?: string}>
     */
    public static function provideFix84Cases(): iterable
    {
        yield 'asymmetric visibility' => [
            <<<'EOT'
                <?php
                /**
                 */
                readonly class A {
                    public private(set) int $a;
                }
                EOT,
            <<<'EOT'
                <?php
                /**
                 * @readonly
                 */
                class A {
                    public private(set) int $a;
                }
                EOT,
        ];

        yield 'property with hooks' => [
            <<<'EOT'
                <?php
                /** @readonly */
                class A {
                    public string $a { get => 'a'; }
                }
                EOT,
        ];
    }
}
