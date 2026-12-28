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

namespace PhpCsFixer\Tests\Fixer\Casing;

use PhpCsFixer\Fixer\Casing\ClassReferenceNameCasingFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\Casing\ClassReferenceNameCasingFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\Casing\ClassReferenceNameCasingFixer>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(ClassReferenceNameCasingFixer::class)]
final class ClassReferenceNameCasingFixerTest extends AbstractFixerTestCase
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
     * @return iterable<int, array{0: string, 1?: string}>
     */
    public static function provideFixCases(): iterable
    {
        yield [
            '<?php
                $a = new Exception;
                $b = new \Exception;
                $c = new Exception();
                $d = new \Exception();
                $e = "a".Exception::class;
                $f = "a".\Exception::class;
                $g .= "exception";
                echo \Exception::class;
                print(Exception::class);
                // $a = new exception();
                /** $a = new exception(); */
            ',
            '<?php
                $a = new exception;
                $b = new \exception;
                $c = new exception();
                $d = new \exception();
                $e = "a".exception::class;
                $f = "a".\exception::class;
                $g .= "exception";
                echo \exception::class;
                print(exception::class);
                // $a = new exception();
                /** $a = new exception(); */
            ',
        ];

        yield [
            '<?php namespace Foo {
                $a = new exception;
                $b = new \Exception;
            }',
            '<?php namespace Foo {
                $a = new exception;
                $b = new \exception;
            }',
        ];

        yield [
            '<?php namespace Foo;
                $a = new exception;
                $b = new \Exception;
            ',
            '<?php namespace Foo;
                $a = new exception;
                $b = new \EXCEPTION;
            ',
        ];

        yield [
            '<?php
                $a = exception();
                $b = new A\exception;
                $c = new A\B\C\exception;

                $a1 = \exception();
                $b1 = new \A\exception;
                $c1 = new \A\B\C\exception;
            ',
        ];

        yield [
            '<?php class Foo extends Exception {};',
            '<?php class Foo extends exception {};',
        ];

        yield [
            '<?php class exception {}; new foO();',
        ];

        yield [
            '<?php interface exception {};',
        ];

        yield [
            '<?php trait exception {};',
        ];

        yield [
            '<?php function exception() {};',
        ];

        yield [
            '<?php const exception = "abc";',
        ];

        yield [
            '<?php class Foo { const FIRST = 1, EXCEPTION = 2, ERROR = 3; }',
        ];

        yield [
            '<?php $a = Foo::exception;',
        ];

        yield [
            '<?php $a = $foo->exception;',
        ];

        yield [
            '<?php use Foo as exception;',
        ];

        yield [
            '<?php class Foo { use exception; }',
        ];

        yield [
            '<?php $foo = ["const" => exception];',
        ];

        yield [
            '<?php
namespace {
    $a = new Exception;
    $b = new \Exception;
}

namespace Bar {
    $a = new exception;
    $b = new \Exception;
}

namespace Foo {
    $a = new exception;
    $b = new \Exception;
    $c = new foO();
}',
            '<?php
namespace {
    $a = new exception;
    $b = new \exception;
}

namespace Bar {
    $a = new exception;
    $b = new \exception;
}

namespace Foo {
    $a = new exception;
    $b = new \exception;
    $c = new foO();
}',
        ];

        yield [
            '<?php use Exception as baR;',
            '<?php use exception as baR;',
        ];

        yield [
            '<?php try { foo(); } catch(\LogicException $e) {}',
            '<?php try { foo(); } catch(\logicexception $e) {}',
        ];

        yield [
            '<?php try { foo(); } catch(LogicException $e) {}',
            '<?php try { foo(); } catch(logicexception $e) {}',
        ];

        yield [
            '<?php
                Closure::bind(fn () => null, null, new class {});
                \Closure::bind(fn () => null, null, new class {});

                Foo\Bar::bind(fn () => null, null, new class {});
                \A\B\Bar::bind(fn () => null, null, new class {});
            ',
            '<?php
                CLOSURE::bind(fn () => null, null, new class {});
                \CLOSURE::bind(fn () => null, null, new class {});

                Foo\Bar::bind(fn () => null, null, new class {});
                \A\B\Bar::bind(fn () => null, null, new class {});
            ',
        ];

        yield [
            "<?php
declare(strict_types=1);
use Sonata\\Exporter\\Writer\\EXCEPTION;
\$services->set('sonata.exporter.writer.xml', EXCEPTION::class);
",
        ];

        yield [
            '<?php
                const error = 1;
                foo(error);
                $b2 = $a[error];
                $b21 = [1,error];
                $b22 = [error,2];
                $b23 = [1,error,2];
                $b24 = [1,error,2,];
                $b3 = [error];
                $b4 = $a->{error};
            ',
        ];

        yield [
            '<?php
                foo(\error);
                $b2 = $a[\error];
                $b21 = [1,\error];
                $b22 = [\error,2];
                $b23 = [1,\error,2];
                $b24 = [1,\error,2,];
                $b3 = [\error];
                $b4 = $a->{\error};
            ',
        ];

        yield ['<?php echo error ?><?php echo error;'];

        yield [
            '<?php
                $a = LOCALE . "foo";
                $a = $b === ERROR;
                $a = $b === ERROR ? LOCALE : EXCEPTION;
                $a = [ERROR => 1, "foo" => LOCALE . "bar"];
                foo(LOCALE, $a || ERROR, \ERROR | WARNING);
                if (!DATETIME && $a) {}
                echo LOCALE, "foo";
                class Foo extends Exception { const BAR = ERROR . "bar"; private $baz = ERROR + 1; }
                return LOCALE . "foo";
            ',
            '<?php
                $a = LOCALE . "foo";
                $a = $b === ERROR;
                $a = $b === ERROR ? LOCALE : EXCEPTION;
                $a = [ERROR => 1, "foo" => LOCALE . "bar"];
                foo(LOCALE, $a || ERROR, \ERROR | WARNING);
                if (!DATETIME && $a) {}
                echo LOCALE, "foo";
                class Foo extends EXCEPTION { const BAR = ERROR . "bar"; private $baz = ERROR + 1; }
                return LOCALE . "foo";
            ',
        ];

        yield [
            '<?php namespace Foo; $a = \LOCALE . "foo";',
        ];

        yield [
            '<?php goto error; foo(); error: bar();',
        ];

        yield [
            '<?php function foo(DateTime $a = null, ?DateTime $b = null): ?DateTime {}',
            '<?php function foo(datetime $a = null, ?DATETIME $b = null): ?Datetime {}',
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
     * @return iterable<int, array{0: string, 1?: string}>
     */
    public static function provideFix80Cases(): iterable
    {
        yield [
            '<?php if ($var?->exception instanceof Exception) {};',
        ];

        yield [
            '<?php foo(a: ERROR, b: \LOCALE);',
        ];

        yield [
            '<?php class Foo { private DateTime|Exception $a; function foo(DateTime|Exception $b): Closure|Exception {} }',
            '<?php class Foo { private datetime|EXCEPTION $a; function foo(datetime|EXCEPTION $b): closure|EXCEPTION {} }',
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
     * @return iterable<array{0: string, 1?: string}>
     */
    public static function provideFix81Cases(): iterable
    {
        yield [
            '<?php enum exception {}',
        ];

        yield [
            '<?php enum Foo {
                case exception;
            }',
        ];

        yield 'multiple type catch with variable' => [
            '<?php try { foo(); } catch(\InvalidArgumentException|\LogicException $e) {}',
            '<?php try { foo(); } catch(\INVALIDARGUMENTEXCEPTION|\logicexception $e) {}',
        ];

        yield 'multiple type catch without variable 3' => [
            '<?php try { foo(); } catch(\InvalidArgumentException|\LogicException) {}',
            '<?php try { foo(); } catch(\INVALIDARGUMENTEXCEPTION|\logicexception) {}',
        ];
    }

    /**
     * @dataProvider provideFix83Cases
     *
     * @requires PHP >= 8.3.0
     */
    #[DataProvider('provideFix83Cases')]
    #[RequiresPhp('>= 8.3.0')]
    public function testFix83(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{0: string, 1?: string}>
     */
    public static function provideFix83Cases(): iterable
    {
        yield 'typed constant name matching internal class' => [
            '<?php
                class MessageType
                {
                    public const string ERROR = "ERROR";
                }
            ',
        ];

        yield 'nullable typed constant name matching internal class' => [
            '<?php class Foo { public const ?int EXCEPTION = null; }',
        ];

        yield 'typed constant name matching internal class in multiple declaration' => [
            '<?php class Foo { const string FIRST = "a", ERROR = "b"; }',
        ];

        yield 'class-typed constant name matching internal class' => [
            '<?php class Foo { public const Bar ERROR = Bar::X; }',
        ];
    }
}
