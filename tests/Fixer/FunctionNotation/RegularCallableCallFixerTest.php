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

namespace PhpCsFixer\Tests\Fixer\FunctionNotation;

use PhpCsFixer\Fixer\FunctionNotation\RegularCallableCallFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\FunctionNotation\RegularCallableCallFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\FunctionNotation\RegularCallableCallFixer>
 *
 * @author Dariusz Rumiński <dariusz.ruminski@gmail.com>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(RegularCallableCallFixer::class)]
final class RegularCallableCallFixerTest extends AbstractFixerTestCase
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
     * @return iterable<array{0: string, 1?: string}>
     */
    public static function provideFixCases(): iterable
    {
        yield 'call by name - list' => [
            '<?php
                dont_touch_me(1, 2);
                foo();
                foo();
                call_user_func("foo" . "bar"); // not (yet?) supported by Fixer, possible since PHP 7+
                var_dump(1, 2);
                Bar\Baz::d(1, 2);
                \Bar\Baz::d(1, 2);',
            '<?php
                dont_touch_me(1, 2);
                call_user_func(\'foo\');
                call_user_func("foo");
                call_user_func("foo" . "bar"); // not (yet?) supported by Fixer, possible since PHP 7+
                call_user_func("var_dump", 1, 2);
                call_user_func("Bar\Baz::d", 1, 2);
                call_user_func("\Bar\Baz::d", 1, 2);',
        ];

        yield 'call by name - array' => [
            '<?php Bar\Baz::d(...[1, 2]);',
            '<?php call_user_func_array("Bar\Baz::d", [1, 2]);',
        ];

        yield 'call by array-as-name, not supported' => [
            '<?php
                call_user_func(array("Bar\baz", "myCallbackMethod"), 1, 2);
                call_user_func(["Bar\baz", "myCallbackMethod"], 1, 2);
                call_user_func([$obj, "myCallbackMethod"], 1, 2);
                call_user_func([$obj, $cb."Method"], 1, 2);
                call_user_func(array(__NAMESPACE__ ."Foo", "test"), 1, 2);
                call_user_func(array("Foo", "parent::method"), 1, 2); // no way to convert `parent::`
            ',
        ];

        yield 'call by variable' => [
            '<?php
                $c(1, 2);
                $a["b"]["c"](1, 2);
            ',
            '<?php
                call_user_func($c, 1, 2);
                call_user_func($a["b"]["c"], 1, 2);
            ',
        ];

        yield 'call with comments' => [
            '<?php
                dont_touch_me(/* a */1, 2/** b */);
                foo();
                foo(/* a */1, 2/** b */);
                foo(/* a *//** b *//** c */1/** d */,/** e */ 2);
                call_user_func("foo" . "bar"); // not (yet?) supported by Fixer, possible since PHP 7+
                var_dump(1, /*
                    aaa
                    */ 2);
                var_dump(3 /*
                    aaa
                    */, 4);
                Bar\Baz::d(1, 2);
                \Bar\Baz::d(1, 2);',
            '<?php
                dont_touch_me(/* a */1, 2/** b */);
                call_user_func(\'foo\');
                call_user_func("foo", /* a */1, 2/** b */);
                call_user_func("foo"/* a *//** b */, /** c */1/** d */,/** e */ 2);
                call_user_func("foo" . "bar"); // not (yet?) supported by Fixer, possible since PHP 7+
                call_user_func("var_dump", 1, /*
                    aaa
                    */ 2);
                call_user_func("var_dump", 3 /*
                    aaa
                    */, 4);
                call_user_func("Bar\Baz::d", 1, 2);
                call_user_func("\Bar\Baz::d", 1, 2);',
        ];

        yield 'single var' => [
            '<?php $foo() ?>',
            '<?php \call_user_func($foo) ?>',
        ];

        yield 'unsafe repeated variable' => [
            '<?php call_user_func($foo, $foo = "bar");',
        ];

        yield 'call by property' => [
            '<?php
                ($f->c)(1, 2);
                ($f->{c})(1, 2);
                ($x["y"]->c)(1, 2);
                ($x["y"]->{"c"})(1, 2);
            ',
            '<?php
                call_user_func($f->c, 1, 2);
                call_user_func($f->{c}, 1, 2);
                call_user_func($x["y"]->c, 1, 2);
                call_user_func($x["y"]->{"c"}, 1, 2);
            ',
        ];

        yield 'call by anon-function' => [
            '<?php
                (function ($a, $b) { var_dump($a, $b); })(1, 2);
                (static function ($a, $b) { var_dump($a, $b); })(1, 2);
            ',
            '<?php
                call_user_func(function ($a, $b) { var_dump($a, $b); }, 1, 2);
                call_user_func(static function ($a, $b) { var_dump($a, $b); }, 1, 2);
            ',
        ];

        yield 'complex cases' => [
            '<?php
                call_user_func(\'a\'.$a.$b, 1, 2);
                ($a/**/.$b)(1, 2);
                (function (){})();
                ($a["b"]["c"]->a)(1, 2, 3, 4);
                ($a::$b)(1, 2);
                ($a[1]::$b[2][3])([&$c], array(&$d));
            ',
            '<?php
                call_user_func(\'a\'.$a.$b, 1, 2);
                call_user_func($a/**/.$b, 1, 2);
                \call_user_func(function (){});
                call_user_func($a["b"]["c"]->a, 1, 2, 3, 4);
                call_user_func($a::$b, 1, 2);
                call_user_func($a[1]::$b[2][3], [&$c], array(&$d));
            ',
        ];

        yield [
            '<?php ($a(1, 2))([&$x], array(&$z));',
            '<?php call_user_func($a(1, 2), [&$x], array(&$z));',
        ];

        yield 'redeclare/override' => [
            '<?php
                if (!function_exists("call_user_func")) {
                    function call_user_func($foo){}
                }
            ',
        ];

        yield 'function name with escaped slash' => [
            '<?php \pack(...$args);',
            '<?php call_user_func_array("\\\pack", $args);',
        ];

        yield 'function call_user_func_array with leading slash' => [
            '<?php \pack(...$args);',
            '<?php \call_user_func_array("\\\pack", $args);',
        ];

        yield 'function call_user_func_array caps' => [
            '<?php \pack(...$args);',
            '<?php \CALL_USER_FUNC_ARRAY("\\\pack", $args);',
        ];

        yield [
            '<?php foo(1,);',
            '<?php call_user_func("foo", 1,);',
        ];

        yield 'empty string double quote' => [
            '<?php call_user_func("", 1,);',
        ];

        yield 'empty string single quote' => [
            '<?php call_user_func(\'    \', 1,);',
        ];

        yield 'string with padding' => [
            '<?php call_user_func(" padded  ", 1,);',
        ];

        yield 'hexadecimal escape in a function name' => [
            '<?php call_user_func("\x73trlen", "abc");',
        ];

        yield 'octal escape in a function name' => [
            '<?php call_user_func_array("\163trlen", ["abc"]);',
        ];

        yield 'escaped namespace separator before a lowercase name' => [
            '<?php Acme\run();',
            '<?php call_user_func("Acme\\\run");',
        ];

        yield 'single quoted namespace separator before a lowercase name' => [
            '<?php Acme\run();',
            '<?php call_user_func(\'Acme\run\');',
        ];

        yield 'carriage return escape in a double quoted string' => [
            '<?php call_user_func("Acme\run");',
        ];

        yield 'uppercase hexadecimal escape' => [
            '<?php call_user_func("\X73trlen", "abc");',
        ];

        yield 'unicode escape' => [
            '<?php call_user_func("\u{73}trlen", "abc");',
        ];

        yield 'form feed after a function name' => [
            "<?php call_user_func('strlen\f', 'abc');",
        ];

        yield 'whitespace inside a function name' => [
            '<?php call_user_func("str len", "abc");',
        ];

        yield 'subtraction instead of a function name' => [
            '<?php call_user_func("foo-bar", 1);',
        ];

        yield 'expression instead of a function name' => [
            '<?php call_user_func_array("foo()", $args);',
        ];

        yield 'multiple static method separators' => [
            '<?php call_user_func("Foo::bar::baz");',
        ];

        yield 'invalid method name' => [
            '<?php call_user_func("Foo::123");',
        ];

        yield 'reserved word instead of a function name' => [
            '<?php call_user_func("echo", "abc");',
        ];

        yield 'language construct instead of a function name' => [
            '<?php call_user_func("exit", 1);',
        ];

        yield 'reserved word as a method name' => [
            '<?php Acme\Foo::new();',
            '<?php call_user_func("Acme\Foo::new");',
        ];

        yield 'non-ASCII function name' => [
            '<?php тест();',
            '<?php call_user_func("тест");',
        ];

        yield 'binary string lower double quote' => [
            '<?php call_user_func(b"foo", 1,);',
        ];

        yield 'binary string upper single quote' => [
            '<?php call_user_func(B"foo", 1,);',
        ];

        yield 'static property as first argument' => [
            '<?php
class Foo {
  public static $factory;
  public static function createFromFactory(...$args) {
    return call_user_func_array(static::$factory, $args);
  }
}',
        ];

        yield 'names in a namespace' => [
            '<?php
namespace App;
\Foo::bar(1);
\Foo\Bar::baz(1);
\Foo\bar(...$args);
\Foo::bar(1);
strtolower("A");',
            '<?php
namespace App;
call_user_func("Foo::bar", 1);
call_user_func("Foo\Bar::baz", 1);
call_user_func_array(\'Foo\bar\', $args);
\call_user_func("\Foo::bar", 1);
call_user_func("strtolower", "A");',
        ];

        yield 'relative class names in a namespace' => [
            '<?php
namespace App;
class Foo extends Bar {
    public function baz() {
        return [self::a(), parent::b(), static::c()];
    }
}',
            '<?php
namespace App;
class Foo extends Bar {
    public function baz() {
        return [call_user_func("self::a"), call_user_func("parent::b"), call_user_func("static::c")];
    }
}',
        ];

        yield 'global and named namespace in one file' => [
            '<?php
namespace App { \Foo::bar(); }
namespace { Foo::bar(); }',
            '<?php
namespace App { call_user_func("Foo::bar"); }
namespace { call_user_func("Foo::bar"); }',
        ];
    }

    /**
     * @dataProvider provideFixPre80Cases
     *
     * @requires PHP < 8.0.0
     */
    #[DataProvider('provideFixPre80Cases')]
    #[RequiresPhp('< 8.0.0')]
    public function testFixPre80(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{string, 1?: string}>
     */
    public static function provideFixPre80Cases(): iterable
    {
        yield 'call by variable' => [
            '<?php
                $a{"b"}{"c"}(1, 2);
            ',
            '<?php
                call_user_func($a{"b"}{"c"}, 1, 2);
            ',
        ];
    }

    /**
     * @dataProvider provideFix80Cases
     *
     * @requires PHP >= 8.0.0
     */
    #[DataProvider('provideFix80Cases')]
    #[RequiresPhp('>= 8.0.0')]
    public function testFix80(string $expected): void
    {
        $this->doTest($expected);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideFix80Cases(): iterable
    {
        yield 'named arguments array' => [
            '<?php $result = call_user_func_array("strlen", args: ["abc"]);',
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
     * @return iterable<int, array{string}>
     */
    public static function provideFix81Cases(): iterable
    {
        yield [
            '<?php \call_user_func(...) ?>',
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
        yield 'named arguments array containing a partial call' => [
            '<?php $result = call_user_func_array("count", args: [[trim(?)]]);',
        ];

        yield 'partial call_user_func' => [
            '<?php $f = call_user_func("strlen", ?);',
        ];

        yield 'placeholder in a named argument' => [
            '<?php $f = call_user_func_array("strlen", args: ?);',
        ];

        yield 'placeholder in a nested call' => [
            '<?php $result = strlen(...buildArgs(trim(?)));',
            '<?php $result = call_user_func_array("strlen", buildArgs(trim(?)));',
        ];

        yield 'placeholder for arguments' => [
            '<?php $f = call_user_func_array("strlen", ?);',
        ];

        yield 'variadic placeholder for arguments' => [
            '<?php $f = call_user_func_array($callback, ...);',
        ];
    }
}
