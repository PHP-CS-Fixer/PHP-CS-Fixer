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

use PhpCsFixer\Fixer\ClassNotation\StaticPrivateMethodFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\ClassNotation\StaticPrivateMethodFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\ClassNotation\StaticPrivateMethodFixer>
 *
 * @author Filippo Tessarotto <zoeslam@gmail.com>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(StaticPrivateMethodFixer::class)]
final class StaticPrivateMethodFixerTest extends AbstractFixerTestCase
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
     * @return iterable<string, array{0: string, 1?: null|string}>
     */
    public static function provideFixCases(): iterable
    {
        yield 'call from other method' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    public $baz;

                    public function bar()
                    {
                        $var = $this->baz;
                        $var = self::baz();
                        if (true) {
                            $var = self::baz();
                        }
                    }

                    private static function baz()
                    {
                        if (true) {
                            return 1;
                        }
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    public $baz;

                    public function bar()
                    {
                        $var = $this->baz;
                        $var = $this->baz();
                        if (true) {
                            $var = $this->baz();
                        }
                    }

                    private function baz()
                    {
                        if (true) {
                            return 1;
                        }
                    }
                }
                PHP,
        ];

        yield 'multiple classes' => [
            <<<'PHP'
                <?php
                abstract class Foo
                {
                    private static function baz() { return 1; }

                    public function xyz()
                    {
                        return 1;
                    }
                }
                abstract class Bar
                {
                    public function baz() { return 1; }

                    abstract protected function xyz1();
                    protected abstract function xyz2();
                    abstract function xyz3();
                }
                PHP,
            <<<'PHP'
                <?php
                abstract class Foo
                {
                    private function baz() { return 1; }

                    public function xyz()
                    {
                        return 1;
                    }
                }
                abstract class Bar
                {
                    public function baz() { return 1; }

                    abstract protected function xyz1();
                    protected abstract function xyz2();
                    abstract function xyz3();
                }
                PHP,
        ];

        yield 'already static' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private static function foo1() { return 1; }
                    static private function foo2() { return 1; }
                }
                PHP,
        ];

        yield 'already static, modifiers in any order' => [
            '<?php
final class Foo
{
    static final private function bar1() {}
    final static private function bar2() {}
    static private final function bar3() {}
    private final static function bar4() {}
}
',
        ];

        yield 'methods containing closures' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private function bar()
                    {
                        return function() {};
                    }

                    private static function baz()
                    {
                        return static function() {};
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    private function bar()
                    {
                        return function() {};
                    }

                    private function baz()
                    {
                        return static function() {};
                    }
                }
                PHP,
        ];

        yield 'method containing static closure' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    public function run(array $values)
                    {
                        return self::normalize($values);
                    }

                    private static function normalize(array $values)
                    {
                        array_walk_recursive($values, static function (&$value) {
                            $value = (string) $value;
                        });

                        return $values;
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    public function run(array $values)
                    {
                        return $this->normalize($values);
                    }

                    private function normalize(array $values)
                    {
                        array_walk_recursive($values, static function (&$value) {
                            $value = (string) $value;
                        });

                        return $values;
                    }
                }
                PHP,
        ];

        yield 'method containing static closure with use and return type' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    public function run(string $prefix)
                    {
                        return self::createHelper($prefix);
                    }

                    private static function createHelper(string $prefix): callable
                    {
                        $helper = static function (string $dir) use ($prefix): iterable {
                            yield $prefix.$dir;
                        };

                        return $helper;
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    public function run(string $prefix)
                    {
                        return $this->createHelper($prefix);
                    }

                    private function createHelper(string $prefix): callable
                    {
                        $helper = static function (string $dir) use ($prefix): iterable {
                            yield $prefix.$dir;
                        };

                        return $helper;
                    }
                }
                PHP,
        ];

        yield 'method containing nested static closures' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private static function bar()
                    {
                        return static function () {
                            return static function () {
                                return 1;
                            };
                        };
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    private function bar()
                    {
                        return static function () {
                            return static function () {
                                return 1;
                            };
                        };
                    }
                }
                PHP,
        ];

        yield 'method containing non-static closure' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private function bar(array $values)
                    {
                        return array_map(function ($value) { return $value; }, $values);
                    }
                }
                PHP,
        ];

        yield 'method containing static closure and instance reference' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private $baz;

                    private function bar(array $values)
                    {
                        $values = array_map(static function ($value) { return (string) $value; }, $values);

                        return $this->baz;
                    }
                }
                PHP,
        ];

        yield 'method calling a parent method' => [
            <<<'PHP'
                <?php
                class Foo extends Bar
                {
                    private function a() { parent::setArguments([]); }
                    private function b() { return Parent :: getArguments(); }
                }
                PHP,
        ];

        yield 'method using a parent constant and property' => [
            <<<'PHP'
                <?php
                class Foo extends Bar
                {
                    private static function a() { return parent::BAZ + parent::$baz; }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo extends Bar
                {
                    private function a() { return parent::BAZ + parent::$baz; }
                }
                PHP,
        ];

        yield 'method calling an instance method with self and static' => [
            <<<'PHP'
                <?php
                abstract class Foo
                {
                    private function a() { return self::getTables(); }
                    private function b() { return static::GETTABLES(); }
                    private function c() { return self::getSize(); }
                    private function d() { return array_map(static fn ($x) => self::getTables(), []); }

                    protected function &getTables() { return $this->tables; }
                    abstract protected function getSize();
                }
                PHP,
        ];

        yield 'method calling an instance method with the class name' => [
            <<<'PHP'
                <?php
                class Foo extends Bar
                {
                    private function a() { return parent::create(); }
                    private function b() { return Foo::a(); }
                    private function c() { return FOO::getTables(); }
                    private static function d() { return Foo::getSize(); }
                    private static function e() { return Baz::getTables(); }

                    protected function getTables() { return $this->tables; }
                    protected static function getSize() { return 1; }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo extends Bar
                {
                    private function a() { return parent::create(); }
                    private function b() { return Foo::a(); }
                    private function c() { return FOO::getTables(); }
                    private function d() { return Foo::getSize(); }
                    private function e() { return Baz::getTables(); }

                    protected function getTables() { return $this->tables; }
                    protected static function getSize() { return 1; }
                }
                PHP,
        ];

        yield 'method in an anonymous class calling an instance method' => [
            <<<'PHP'
                <?php
                new class {
                    private function a() { return self::getTables(); }
                    private static function b() { return Foo::getTables(); }

                    public function getTables() { return $this->tables; }
                };
                PHP,
            <<<'PHP'
                <?php
                new class {
                    private function a() { return self::getTables(); }
                    private function b() { return Foo::getTables(); }

                    public function getTables() { return $this->tables; }
                };
                PHP,
        ];

        yield 'method calling a static method with self and static' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private static function a() { return self::getTables(); }
                    private static function b() { return static::getTables(); }
                    private static function c() { return self::a(); }
                    private static function d() { return self::d(); }

                    protected static function getTables() { return []; }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    private function a() { return self::getTables(); }
                    private function b() { return static::getTables(); }
                    private function c() { return self::a(); }
                    private function d() { return self::d(); }

                    protected static function getTables() { return []; }
                }
                PHP,
        ];

        yield 'method containing static closure with debug_backtrace' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private function bar()
                    {
                        return (static function () {
                            return debug_backtrace()[1]['object'];
                        })();
                    }
                }
                PHP,
        ];

        yield 'instance reference' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private function bar()
                    {
                        if (true) {
                            return $this;
                        }
                    }
                }
                PHP,
        ];

        yield 'method including a file' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private function render($template, array $context) {
                        extract($context);
                        ob_start();
                        include $template;
                        return ob_get_clean();
                    }
                    private function a() { include_once 'a.php'; }
                    private function b() { return require 'b.php'; }
                    private function c() { require_once 'c.php'; }
                }
                PHP,
        ];

        yield 'method evaluating code' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private function bar($code) { return eval($code); }
                }
                PHP,
        ];

        yield 'debug_backtrace' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private function bar()
                    {
                        return debug_backtrace()[1]['object'];
                    }
                }
                PHP,
        ];

        yield 'calls in interpolated strings' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    public function bar(): string
                    {
                        return "a {$this->baz()} {$this->values[self::baz()]} {$this->qux(self::baz())}" . self::baz() . <<<EOT
                            b {$this->baz()}
                            EOT;
                    }
                    private static function baz() { return 1; }
                    private static function qux($a) { return $a; }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    public function bar(): string
                    {
                        return "a {$this->baz()} {$this->values[$this->baz()]} {$this->qux($this->baz())}" . $this->baz() . <<<EOT
                            b {$this->baz()}
                            EOT;
                    }
                    private function baz() { return 1; }
                    private function qux($a) { return $a; }
                }
                PHP,
        ];

        yield 'method calling itself in an interpolated string' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private function bar($a) { return $a ? "a {$this->bar($a - 1)}" : ''; }
                }
                PHP,
        ];

        yield 'references inside non static closures' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    public $baz;

                    public function bar()
                    {
                        $var = function() {
                            $var = $this->baz;
                            $var = self::baz();
                        };
                        // Non valid in runtime, but valid syntax
                        $var = static function() {
                            $var = $this->baz();
                        };
                    }

                    private static function baz()
                    {
                        return 1;
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    public $baz;

                    public function bar()
                    {
                        $var = function() {
                            $var = $this->baz;
                            $var = $this->baz();
                        };
                        // Non valid in runtime, but valid syntax
                        $var = static function() {
                            $var = $this->baz();
                        };
                    }

                    private function baz()
                    {
                        return 1;
                    }
                }
                PHP,
        ];

        yield 'magic methods' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private function __clone() {}
                    private function __construct() {}
                    private function __destruct() {}
                    private function __wakeup() {}
                }
                PHP,
        ];

        yield 'multiple methods' => [
            self::generate50Samples(true),
            self::generate50Samples(false),
        ];

        yield 'method calling itself' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private static function baz()
                    {
                        return self::baz();
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    private function baz()
                    {
                        return $this->baz();
                    }
                }
                PHP,
        ];

        yield 'camelCase method calling itself' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private static function fooBar()
                    {
                        return self::fooBar();
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    private function fooBar()
                    {
                        return $this->fooBar();
                    }
                }
                PHP,
        ];

        yield 'camelCase method calling itself, called from other private method' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    public function run()
                    {
                        return self::buildList();
                    }

                    private static function buildList()
                    {
                        return self::fooBar();
                    }

                    private static function fooBar()
                    {
                        return self::fooBar();
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    public function run()
                    {
                        return $this->buildList();
                    }

                    private function buildList()
                    {
                        return $this->fooBar();
                    }

                    private function fooBar()
                    {
                        return $this->fooBar();
                    }
                }
                PHP,
        ];

        yield 'method calling itself with different casing' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private static function fooBar()
                    {
                        return self::FooBar();
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    private function fooBar()
                    {
                        return $this->FooBar();
                    }
                }
                PHP,
        ];

        yield 'method called with different casing from other method' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    public function run()
                    {
                        return self::FOOBAR();
                    }

                    private static function fooBar()
                    {
                        return self::FooBar();
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    public function run()
                    {
                        return $this->FOOBAR();
                    }

                    private function fooBar()
                    {
                        return $this->FooBar();
                    }
                }
                PHP,
        ];

        yield 'trait' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    use A, B, C {
                        asd as lol;
                    }

                    private static function bar() {}
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    use A, B, C {
                        asd as lol;
                    }

                    private function bar() {}
                }
                PHP,
        ];

        yield 'final' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    final private static function baz1() { return 1; }
                    private final static function baz2() { return 1; }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    final private function baz1() { return 1; }
                    private final function baz2() { return 1; }
                }
                PHP,
        ];

        yield 'call from other method with anonymous class' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    public $baz;

                    public function bar()
                    {
                        $var = $this->baz;
                        $var = self::baz();
                        if (true) {
                            $var = self::baz();
                        }
                    }

                    private static function baz()
                    {
                        if (true) {
                            return new class() {
                                public function baz()
                                {
                                    return $this;
                                }
                            };
                        }
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    public $baz;

                    public function bar()
                    {
                        $var = $this->baz;
                        $var = $this->baz();
                        if (true) {
                            $var = $this->baz();
                        }
                    }

                    private function baz()
                    {
                        if (true) {
                            return new class() {
                                public function baz()
                                {
                                    return $this;
                                }
                            };
                        }
                    }
                }
                PHP,
        ];

        yield 'multiple classes with anonymous class' => [
            <<<'PHP'
                <?php
                abstract class Foo
                {
                    private static function baz() { return 1; }

                    public function xyz()
                    {
                        return new class() extends Wut {
                            public function anonym_xyz()
                            {
                                return $this->baz();
                            }
                        };
                    }
                }
                abstract class Bar
                {
                    public function baz() { return 1; }

                    abstract protected function xyz1();
                    protected abstract function xyz2();
                    abstract function xyz3();
                }
                PHP,
            <<<'PHP'
                <?php
                abstract class Foo
                {
                    private function baz() { return 1; }

                    public function xyz()
                    {
                        return new class() extends Wut {
                            public function anonym_xyz()
                            {
                                return $this->baz();
                            }
                        };
                    }
                }
                abstract class Bar
                {
                    public function baz() { return 1; }

                    abstract protected function xyz1();
                    protected abstract function xyz2();
                    abstract function xyz3();
                }
                PHP,
        ];

        yield 'references inside non-static closures with anonymous class' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    public $baz;

                    public function bar()
                    {
                        $var = function() {
                            $var = $this->baz;
                            $var = self::baz();
                            $var = new class() {
                                public function foo()
                                {
                                    return $this->baz();
                                }
                            };
                        };
                        // Non valid in runtime, but valid syntax
                        $var = static function() {
                            $var = $this->baz();
                        };
                    }

                    private static function baz()
                    {
                        return 1;
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    public $baz;

                    public function bar()
                    {
                        $var = function() {
                            $var = $this->baz;
                            $var = $this->baz();
                            $var = new class() {
                                public function foo()
                                {
                                    return $this->baz();
                                }
                            };
                        };
                        // Non valid in runtime, but valid syntax
                        $var = static function() {
                            $var = $this->baz();
                        };
                    }

                    private function baz()
                    {
                        return 1;
                    }
                }
                PHP,
        ];

        yield 'nested calls' => [
            <<<'PHP'
                <?php class Foo {
                    public function the_function() { return self::function_0(); }
                    private static function function_2() { return self::function_3(); }
                    private static function function_1() { return self::function_2(); }
                    private static function function_3() { return self::function_4(); }
                    private static function function_7() { return self::function_8(); }
                    private static function function_9() { return null; }
                    private static function function_5() { return self::function_6(); }
                    private static function function_8() { return self::function_9(); }
                    private static function function_0() { return self::function_1(); }
                    private static function function_4() { return self::function_5(); }
                    private static function function_6() { return self::function_7(); }
                }
                PHP,
            <<<'PHP'
                <?php class Foo {
                    public function the_function() { return $this->function_0(); }
                    private function function_2() { return $this->function_3(); }
                    private function function_1() { return $this->function_2(); }
                    private function function_3() { return $this->function_4(); }
                    private function function_7() { return $this->function_8(); }
                    private function function_9() { return null; }
                    private function function_5() { return $this->function_6(); }
                    private function function_8() { return $this->function_9(); }
                    private function function_0() { return $this->function_1(); }
                    private function function_4() { return $this->function_5(); }
                    private function function_6() { return $this->function_7(); }
                }
                PHP,
        ];

        yield 'private constructor and abstract method' => [
            <<<'PHP'
                <?php
                abstract class AbstractClass
                {
                    private function __construct() {}
                    abstract protected static function abstractFunction();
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
     * @return iterable<string, array{string, string}>
     */
    public static function provideFix80Cases(): iterable
    {
        yield 'method containing static closure with typed by-reference parameter' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    public function run(array $values): array
                    {
                        return self::normalize($values);
                    }

                    private static function normalize(array $values): array
                    {
                        array_walk_recursive($values, static function (mixed &$value): void {
                            $value = (string) $value;
                        });

                        return $values;
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    public function run(array $values): array
                    {
                        return $this->normalize($values);
                    }

                    private function normalize(array $values): array
                    {
                        array_walk_recursive($values, static function (mixed &$value): void {
                            $value = (string) $value;
                        });

                        return $values;
                    }
                }
                PHP,
        ];

        yield 'method containing static closure with attribute' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    private static function bar()
                    {
                        return #[Pure] static function () {
                            return 1;
                        };
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    private function bar()
                    {
                        return #[Pure] static function () {
                            return 1;
                        };
                    }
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
     * @return iterable<string, array{string, string}>
     */
    public static function provideFix81Cases(): iterable
    {
        yield 'camelCase method calling itself as first-class callable' => [
            <<<'PHP'
                <?php
                class Foo
                {
                    public function run(array $values): array
                    {
                        return self::buildValue($values);
                    }

                    private static function buildValue(array $values): array
                    {
                        return array_map(self::buildValue(...), $values);
                    }
                }
                PHP,
            <<<'PHP'
                <?php
                class Foo
                {
                    public function run(array $values): array
                    {
                        return $this->buildValue($values);
                    }

                    private function buildValue(array $values): array
                    {
                        return array_map($this->buildValue(...), $values);
                    }
                }
                PHP,
        ];
    }

    private static function generate50Samples(bool $fixed): string
    {
        $template = <<<'PHP'
            <?php
            class Foo
            {
                public function userMethodStart()
                {
            %s
                }
            %s
            }

            PHP;
        $usage = '';
        $signature = '';
        for ($inc = 0; $inc < 50; ++$inc) {
            $usage .= \sprintf('$var = %sbar%02s();%s', $fixed ? 'self::' : '$this->', $inc, \PHP_EOL);
            $signature .= \sprintf('private %sfunction bar%02s() {}%s', $fixed ? 'static ' : '', $inc, \PHP_EOL);
        }

        return \sprintf($template, $usage, $signature);
    }
}
