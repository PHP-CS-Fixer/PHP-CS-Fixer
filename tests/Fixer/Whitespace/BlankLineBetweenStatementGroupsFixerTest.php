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

        yield 'reassignment belongs to the same group as an initialization or an assignment next to it' => [
            <<<'PHP'
                <?php
                function foo($a) {
                    $b = 1;
                    $a = 2;
                    $c = 3;
                    $c = $c + 1;
                    $c = $c * 2;
                    $b .= 'x';
                    $d[] = 3;
                    $a = 4;
                    foreach ($e as $f) {
                        $b = $f;
                        $d[] = $f;
                    }
                }
                PHP,
        ];

        yield 'initialization and assignment are different kinds, also after a reassignment' => [
            <<<'PHP'
                <?php
                function foo($a) {
                    $a = 1;
                    $b = 2;

                    $c[] = $b;
                    $a = 3;
                    $c[] = $a;

                    $d = 4;
                }
                PHP,
            <<<'PHP'
                <?php
                function foo($a) {
                    $a = 1;
                    $b = 2;
                    $c[] = $b;
                    $a = 3;
                    $c[] = $a;
                    $d = 4;
                }
                PHP,
        ];

        yield 'reassignment and invocation are different kinds' => [
            <<<'PHP'
                <?php
                function foo($a) {
                    $a = $a->b();

                    $a->c();

                    $a = $a->d();
                }
                PHP,
            <<<'PHP'
                <?php
                function foo($a) {
                    $a = $a->b();
                    $a->c();
                    $a = $a->d();
                }
                PHP,
        ];

        yield 'existing blank line around a reassignment is kept' => [
            <<<'PHP'
                <?php
                function foo($a) {
                    $b = 1;

                    $a = 2;

                    $b .= 'x';
                }
                PHP,
        ];

        yield 'scopes of closures, functions and classes are separate' => [
            <<<'PHP'
                <?php
                $a = 1;
                class Foo {
                    public $b = 1;

                    public function bar($c) {
                        $x[] = 1;
                        $c = 2;
                        $x[] = 2;

                        $d = function () use ($c) {
                            $y[] = 1;
                            $c = 3;
                            $y[] = 2;

                            $e = 4;

                            $e .= 'x';
                        };
                        $f = function () {
                            $y[] = 1;

                            $c = 5;
                            $g = 6;
                        };
                    }
                }
                $z[] = 1;

                $b = 2;
                $h = function () {
                    $y[] = 1;

                    $a = 7;
                    $i = 8;
                };

                $z[] = 2;
                $a = 9;
                PHP,
            <<<'PHP'
                <?php
                $a = 1;
                class Foo {
                    public $b = 1;

                    public function bar($c) {
                        $x[] = 1;
                        $c = 2;
                        $x[] = 2;
                        $d = function () use ($c) {
                            $y[] = 1;
                            $c = 3;
                            $y[] = 2;
                            $e = 4;
                            $e .= 'x';
                        };
                        $f = function () {
                            $y[] = 1;
                            $c = 5;
                            $g = 6;
                        };
                    }
                }
                $z[] = 1;
                $b = 2;
                $h = function () {
                    $y[] = 1;
                    $a = 7;
                    $i = 8;
                };
                $z[] = 2;
                $a = 9;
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

        yield 'nested blocks are inspected' => [
            <<<'PHP'
                <?php
                function foo() {
                    foreach ($a as $b) {
                        $c = 1;

                        $c->d();
                    }
                    if ($a) {
                        $b = 1;

                        $b->c();
                    } elseif ($b) {
                        $c = 1;

                        $c->d();
                    } else {
                        $d = 1;

                        $d->e();
                    }
                    try {
                        $e = 1;

                        $e->f();
                    } catch (\Exception $exception) {
                        $f = 1;

                        $f->g();
                    } finally {
                        $g = 1;

                        $g->h();
                    }
                    while (true) {
                        $h = 1;

                        $h->i();
                    }
                    do {
                        $i = 1;

                        $i->j();
                    } while (true);
                    {
                        $j = 1;

                        $j->k();
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                function foo() {
                    foreach ($a as $b) {
                        $c = 1;
                        $c->d();
                    }
                    if ($a) {
                        $b = 1;
                        $b->c();
                    } elseif ($b) {
                        $c = 1;
                        $c->d();
                    } else {
                        $d = 1;
                        $d->e();
                    }
                    try {
                        $e = 1;
                        $e->f();
                    } catch (\Exception $exception) {
                        $f = 1;
                        $f->g();
                    } finally {
                        $g = 1;
                        $g->h();
                    }
                    while (true) {
                        $h = 1;
                        $h->i();
                    }
                    do {
                        $i = 1;
                        $i->j();
                    } while (true);
                    {
                        $j = 1;
                        $j->k();
                    }
                }
                PHP,
        ];

        yield 'alternative syntax' => [
            <<<'PHP'
                <?php
                if ($a):
                    $b = 1;

                    $b->c();
                elseif ($b):
                    $c = 1;

                    $c->d();
                else:
                    $d = 1;

                    $d->e();
                endif;
                foreach ($a as $b):
                    $c = 1;

                    $c->d();
                endforeach;
                for ($i = 0; $i < 3; ++$i):
                    $c = 1;

                    $c->d();
                endfor;
                while (true):
                    $c = 1;

                    $c->d();
                endwhile;
                PHP,
            <<<'PHP'
                <?php
                if ($a):
                    $b = 1;
                    $b->c();
                elseif ($b):
                    $c = 1;
                    $c->d();
                else:
                    $d = 1;
                    $d->e();
                endif;
                foreach ($a as $b):
                    $c = 1;
                    $c->d();
                endforeach;
                for ($i = 0; $i < 3; ++$i):
                    $c = 1;
                    $c->d();
                endfor;
                while (true):
                    $c = 1;
                    $c->d();
                endwhile;
                PHP,
        ];

        yield 'switch cases' => [
            <<<'PHP'
                <?php
                switch ($a) {
                    case 1:
                        $b = 1;

                        $b->c();

                        break;
                    case $c ? 2 : 3:
                        $d = 1;

                        $d->e();
                    case 4;
                        $f = 1;

                        $f->g();
                    default:
                        $h = 1;

                        $h->i();
                }
                switch ($a):
                    case 1:
                        $b = 1;

                        $b->c();
                endswitch;
                PHP,
            <<<'PHP'
                <?php
                switch ($a) {
                    case 1:
                        $b = 1;
                        $b->c();

                        break;
                    case $c ? 2 : 3:
                        $d = 1;
                        $d->e();
                    case 4;
                        $f = 1;
                        $f->g();
                    default:
                        $h = 1;
                        $h->i();
                }
                switch ($a):
                    case 1:
                        $b = 1;
                        $b->c();
                endswitch;
                PHP,
        ];

        yield 'declarations and expressions with curly braces are left alone' => [
            <<<'PHP'
                <?php
                namespace Foo;
                use Bar;
                use Baz;
                class Foo {
                    use A, B {
                        A::foo insteadof B;
                        B::foo as bar;
                    }
                    public $a = 1;
                    const B = 2;
                    var $c;
                }
                $f = "{$g->h}";
                $i->{'j'}();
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

        yield 'file scope is inspected' => [
            <<<'PHP'
                <?php
                $a = new A();

                $a->x();
                function foo() {}
                PHP,
            <<<'PHP'
                <?php
                $a = new A();
                $a->x();
                function foo() {}
                PHP,
        ];

        yield 'statement ended by a closing tag is left alone' => [
            <<<'PHP'
                <?php
                $a = new A();
                $a->x() ?>
                PHP,
        ];

        yield 'goto labels end a group' => [
            <<<'PHP'
                <?php
                $a = 1;
                foo:
                $a->x();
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

        yield 'bracketed namespace' => [
            <<<'PHP'
                <?php
                namespace Foo {
                    use Bar;
                    use Baz;
                    $a = 1;

                    $a->b();
                }
                PHP,
            <<<'PHP'
                <?php
                namespace Foo {
                    use Bar;
                    use Baz;
                    $a = 1;
                    $a->b();
                }
                PHP,
        ];

        yield 'invocations without any variable' => [
            <<<'PHP'
                <?php
                Foo::bar();

                Baz::qux();
                PHP,
            <<<'PHP'
                <?php
                Foo::bar();
                Baz::qux();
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
     * @dataProvider provideFix81Cases
     *
     * @requires PHP >= 8.1.0
     */
    #[DataProvider('provideFix81Cases')]
    #[RequiresPhp('>= 8.1.0')]
    public function testFix81(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{string, 1?: string}>
     */
    public static function provideFix81Cases(): iterable
    {
        yield 'enum and match are left alone' => [
            <<<'PHP'
                <?php
                enum Bar: string {
                    case A = 'a';
                    case B = 'b';
                }
                $a = match ($b) {
                    1 => $c->d(),
                    default => $e ? 1 : 2,
                };
                $f = 1;
                PHP,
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
        yield 'every property hook is a scope of its own' => [
            <<<'PHP'
                <?php
                class Foo {
                    public string $a {
                        get {
                            $b[] = 1;

                            $a = 2;
                            $c = 3;

                            return $a;
                        }
                        set(string $c) {
                            $b[] = 1;
                            $c = 2;
                            $b[] = 2;

                            $a = 3;
                        }
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo {
                    public string $a {
                        get {
                            $b[] = 1;
                            $a = 2;
                            $c = 3;

                            return $a;
                        }
                        set(string $c) {
                            $b[] = 1;
                            $c = 2;
                            $b[] = 2;
                            $a = 3;
                        }
                    }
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
