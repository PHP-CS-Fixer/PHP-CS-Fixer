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

namespace PhpCsFixer\Tests\Fixer\Whitespace;

use PhpCsFixer\Fixer\Whitespace\BlankLineBetweenStatementGroupsFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PhpCsFixer\WhitespacesFixerConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\Whitespace\BlankLineBetweenStatementGroupsFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\Whitespace\BlankLineBetweenStatementGroupsFixer>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(BlankLineBetweenStatementGroupsFixer::class)]
final class BlankLineBetweenStatementGroupsFixerTest extends AbstractFixerTestCase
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
     * @return iterable<string, array{string, 1?: string}>
     */
    public static function provideFixCases(): iterable
    {
        yield 'all kinds' => [
            <<<'PHP'
                <?php
                final class FooTest {
                    public function testFoo() {
                        $foo = new Foo();
                        $bar = Bar::fromString('x');

                        $foo->baz = 5;

                        $foo->setBar($bar);
                        $foo->qux();

                        self::assertSame(5, $foo->baz);
                        self::assertTrue($foo->isQux());

                        $result = $foo->result();

                        self::assertSame('x', $result);
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                final class FooTest {
                    public function testFoo() {
                        $foo = new Foo();
                        $bar = Bar::fromString('x');
                        $foo->baz = 5;
                        $foo->setBar($bar);
                        $foo->qux();
                        self::assertSame(5, $foo->baz);
                        self::assertTrue($foo->isQux());
                        $result = $foo->result();
                        self::assertSame('x', $result);
                    }
                }
                PHP,
        ];

        yield 'initializations with any right-hand side form one group' => [
            <<<'PHP'
                <?php
                function foo() {
                    $a = new A();
                    $b = B::create();
                    $c = $factory->create();
                    $d = $this->createMock(D::class);
                    $e = 1;
                    [$f, $g] = $h;
                    list($i, $j) = $k;
                    $l = &$m;
                }
                PHP,
        ];

        yield 'assignments of all forms form one group' => [
            <<<'PHP'
                <?php
                function foo() {
                    $a = 1;

                    $a->b = 2;
                    $a->b->c = 3;
                    $this->d = 4;
                    $e['f'] = 5;
                    $e[] = 6;
                    A::$g = 7;
                    $h += 1;
                    $i .= 'x';
                    $j ??= 2;
                    $k++;
                    --$l;
                    unset($m);
                    $n->o()->p = 1;

                    $q->r();
                }
                PHP,
            <<<'PHP'
                <?php
                function foo() {
                    $a = 1;
                    $a->b = 2;
                    $a->b->c = 3;
                    $this->d = 4;
                    $e['f'] = 5;
                    $e[] = 6;
                    A::$g = 7;
                    $h += 1;
                    $i .= 'x';
                    $j ??= 2;
                    $k++;
                    --$l;
                    unset($m);
                    $n->o()->p = 1;
                    $q->r();
                }
                PHP,
        ];

        yield 'invocations on the same target form one group' => [
            <<<'PHP'
                <?php
                function foo() {
                    $a->b();
                    $a->b()->c();
                    $a->b->c();
                }
                PHP,
        ];

        yield 'invocations on different targets form different groups' => [
            <<<'PHP'
                <?php
                function foo() {
                    $a->b();

                    $c->d();

                    A::e();
                    \A::f();

                    \B\C::g();

                    h();
                    \i();
                }
                PHP,
            <<<'PHP'
                <?php
                function foo() {
                    $a->b();
                    $c->d();
                    A::e();
                    \A::f();
                    \B\C::g();
                    h();
                    \i();
                }
                PHP,
        ];

        yield '$this, self, static and parent are one target' => [
            <<<'PHP'
                <?php
                class FooTest extends TestCase {
                    public function testFoo() {
                        $this->a();
                        self::assertTrue(true);
                        static::assertTrue(true);
                        parent::b();
                        SELF::c();
                    }
                }
                PHP,
        ];

        yield 'property of $this is a target of its own' => [
            <<<'PHP'
                <?php
                class Foo {
                    public function bar() {
                        $this->baz->a();
                        $this->baz->b();

                        $this->qux->c();

                        $this->d();
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo {
                    public function bar() {
                        $this->baz->a();
                        $this->baz->b();
                        $this->qux->c();
                        $this->d();
                    }
                }
                PHP,
        ];

        yield 'call under test and assertions' => [
            <<<'PHP'
                <?php
                class FooTest {
                    public function testFoo() {
                        $foo = $this->createMock(Foo::class);

                        $foo
                            ->expects(self::once())
                            ->method('bar')
                            ->willReturn(1);

                        $this->expectException(\RuntimeException::class);

                        $foo->bar();

                        self::assertTrue(true);

                        Assert::assertTrue(true);
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class FooTest {
                    public function testFoo() {
                        $foo = $this->createMock(Foo::class);
                        $foo
                            ->expects(self::once())
                            ->method('bar')
                            ->willReturn(1);
                        $this->expectException(\RuntimeException::class);
                        $foo->bar();
                        self::assertTrue(true);
                        Assert::assertTrue(true);
                    }
                }
                PHP,
        ];

        yield 'assignment and invocation on the same target are different kinds' => [
            <<<'PHP'
                <?php
                function foo() {
                    $a->b = 1;

                    $a->c();
                }
                PHP,
            <<<'PHP'
                <?php
                function foo() {
                    $a->b = 1;
                    $a->c();
                }
                PHP,
        ];

        yield 'other statements end a group and get no blank line' => [
            <<<'PHP'
                <?php
                function foo() {
                    $a = 1;
                    if ($a) {
                        $a->b();
                    }
                    $a->c();
                    echo $a;
                    $b = 2;
                    return $b;
                }
                PHP,
        ];

        yield 'control structure with else' => [
            <<<'PHP'
                <?php
                function foo() {
                    if ($a) {
                        $b = 1;
                    } else {
                        $b = 2;
                    }
                    $c = 3;
                }
                PHP,
        ];

        yield 'nested blocks are not inspected' => [
            <<<'PHP'
                <?php
                function foo() {
                    foreach ($a as $b) {
                        $c = 1;
                        $c->d();
                    }
                }
                PHP,
        ];

        yield 'method and closure bodies' => [
            <<<'PHP'
                <?php
                class Foo {
                    public function bar() {
                        $a = new A();

                        $a->x();

                        $b = function () {
                            $c = new C();

                            $c->y();
                        };
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo {
                    public function bar() {
                        $a = new A();
                        $a->x();
                        $b = function () {
                            $c = new C();
                            $c->y();
                        };
                    }
                }
                PHP,
        ];

        yield 'blank line goes above comments before the next group' => [
            <<<'PHP'
                <?php
                function foo() {
                    $a = new A(); // trailing

                    // leading
                    /** @var B $b */
                    $a->x();
                }
                PHP,
            <<<'PHP'
                <?php
                function foo() {
                    $a = new A(); // trailing
                    // leading
                    /** @var B $b */
                    $a->x();
                }
                PHP,
        ];

        yield 'existing blank lines are kept' => [
            <<<'PHP'
                <?php
                function foo() {
                    $a = new A();


                    $a->x();
                }
                PHP,
        ];

        yield 'file scope is not inspected' => [
            <<<'PHP'
                <?php
                $a = new A();
                $a->x();
                function foo() {}
                PHP,
        ];

        yield 'statements on one line are left alone' => [
            <<<'PHP'
                <?php
                function foo() {
                    $a = new A(); $a->x();
                }
                PHP,
        ];

        yield 'static variables and globals end a group' => [
            <<<'PHP'
                <?php
                function foo() {
                    static $a = 1;
                    global $b;
                    $c = 1;
                }
                PHP,
        ];

        yield 'closure as initialization' => [
            <<<'PHP'
                <?php
                function foo() {
                    $a = function () {
                        return 1;
                    };

                    $a->call($this);
                }
                PHP,
            <<<'PHP'
                <?php
                function foo() {
                    $a = function () {
                        return 1;
                    };
                    $a->call($this);
                }
                PHP,
        ];

        yield 'abstract and interface methods' => [
            <<<'PHP'
                <?php
                interface Foo {
                    public function bar();
                }
                abstract class Baz {
                    abstract public function qux();
                }
                PHP,
        ];
    }

    /**
     * @dataProvider provideFix80Cases
     *
     * @requires PHP >= 8.0.0
     */
    #[DataProvider('provideFix80Cases')]
    #[RequiresPhp('>= 8.0.0')]
    public function testFix80(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{string, 1?: string}>
     */
    public static function provideFix80Cases(): iterable
    {
        yield 'nullsafe invocations on the same target form one group' => [
            <<<'PHP'
                <?php
                function foo() {
                    $a->b();
                    $a?->b();
                    $a?->b?->c();
                }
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
     * @return iterable<string, array{string, string}>
     */
    public static function provideWithWhitespacesConfigCases(): iterable
    {
        yield 'windows line endings and tabs' => [
            "<?php\r\nfunction foo() {\r\n\t\$a = new A();\r\n\r\n\t\$a->x();\r\n}",
            "<?php\r\nfunction foo() {\r\n\t\$a = new A();\r\n\t\$a->x();\r\n}",
        ];
    }
}
