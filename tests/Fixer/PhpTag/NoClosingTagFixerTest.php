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

namespace PhpCsFixer\Tests\Fixer\PhpTag;

use PhpCsFixer\Fixer\PhpTag\NoClosingTagFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\PhpTag\NoClosingTagFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\PhpTag\NoClosingTagFixer>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(NoClosingTagFixer::class)]
final class NoClosingTagFixerTest extends AbstractFixerTestCase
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
        yield [
            '<?php echo \'Foo\';',
            '<?php echo \'Foo\'; ?>',
        ];

        yield [
            '<?php echo \'Foo\';',
            '<?php echo \'Foo\';?>',
        ];

        yield [
            '<?php echo \'Foo\'; ?> PLAIN TEXT',
        ];

        yield [
            'PLAIN TEXT<?php echo \'Foo\'; ?>',
        ];

        yield [
            '<?php

echo \'Foo\';',
            '<?php

echo \'Foo\';

?>',
        ];

        yield [
            '<?php echo \'Foo\'; ?>
<p><?php echo \'this is a template\'; ?></p>
<?php echo \'Foo\'; ?>',
        ];

        yield [
            '<?php echo "foo";',
            '<?php echo "foo" ?>',
        ];

        yield [
            '<?php
class foo
{
    public function bar()
    {
        echo "Here I am!";
    }
}',
            '<?php
class foo
{
    public function bar()
    {
        echo "Here I am!";
    }
}?>',
        ];

        yield [
            '<?php
function bar()
{
    echo "Here I am!";
}',
            '<?php
function bar()
{
    echo "Here I am!";
}?>',
        ];

        yield [
            '<?php
if (true) {
    echo "Here I am!";
}',
            '<?php
if (true) {
    echo "Here I am!";
}?>',
        ];

        yield 'Trailing linebreak, priority issue with SingleBlankLineAtEofFixer.' => [
            '<?php echo 1;',
            "<?php echo 1;\n?>\n",
        ];

        yield 'Trailing comment.' => [
            '<?php echo 1;// test',
            "<?php echo 1;// test\n?>",
        ];

        yield 'No code' => [
            '<?php ',
            '<?php ?>',
        ];

        yield 'No code, only comment' => [
            '<?php /* license */',
            '<?php /* license */ ?>',
        ];

        yield [
            '<?php ?>aa',
        ];

        yield 'anonymous class' => [
            '<?php return new class($a) extends Foo implements Bar {};',
            '<?php return new class($a) extends Foo implements Bar {} ?>',
        ];

        yield 'closure' => [
            '<?php $a = static function &($b) use ($c): ?int { return 1; };',
            '<?php $a = static function &($b) use ($c): ?int { return 1; } ?>',
        ];

        yield 'function returning reference' => [
            '<?php function &foo(): ?int { return 1; }',
            '<?php function &foo(): ?int { return 1; } ?>',
        ];

        yield 'control structure with closure in condition' => [
            '<?php if ($a = function () {}) { foo(); }',
            '<?php if ($a = function () {}) { foo(); } ?>',
        ];

        yield 'control structure after closure' => [
            '<?php $a = function () {}; { $b = 1; }',
            '<?php $a = function () {}; { $b = 1; } ?>',
        ];

        yield 'anonymous class with closure as argument' => [
            '<?php $a = new class(function () {}) {};',
            '<?php $a = new class(function () {}) {} ?>',
        ];

        yield 'anonymous class after throw' => [
            '<?php throw new class extends \Exception {};',
            '<?php throw new class extends \Exception {} ?>',
        ];

        yield 'closures in ternary' => [
            '<?php $a = $b ? function () {} : function () { return 2; };',
            '<?php $a = $b ? function () {} : function () { return 2; } ?>',
        ];

        yield 'closure in arrow function' => [
            '<?php $a = fn () => function () {};',
            '<?php $a = fn () => function () {} ?>',
        ];

        yield 'interface' => [
            '<?php interface Foo {}',
            '<?php interface Foo {} ?>',
        ];

        yield 'trait' => [
            '<?php trait Foo {}',
            '<?php trait Foo {} ?>',
        ];

        yield 'namespace with braces' => [
            '<?php namespace A { function foo() {} }',
            '<?php namespace A { function foo() {} } ?>',
        ];

        yield 'control structures' => [
            '<?php while ($a) { break; } switch ($a) { default: } try {} catch (\Exception $e) {} finally {}',
            '<?php while ($a) { break; } switch ($a) { default: } try {} catch (\Exception $e) {} finally {} ?>',
        ];
    }

    /**
     * @dataProvider provideFix80Cases
     *
     * @requires PHP >= 8.0.0
     */
    #[DataProvider('provideFix80Cases')]
    #[RequiresPhp('>= 8.0.0')]
    public function testFix80(string $expected, string $input): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideFix80Cases(): iterable
    {
        yield 'match' => [
            '<?php return match ($a) { default => 1 };',
            '<?php return match ($a) { default => 1 } ?>',
        ];

        yield 'match in arrow function' => [
            '<?php $a = fn () => match ($b) { default => function () {} };',
            '<?php $a = fn () => match ($b) { default => function () {} } ?>',
        ];

        yield 'anonymous class with attribute' => [
            '<?php return new #[Foo] class {};',
            '<?php return new #[Foo] class {} ?>',
        ];
    }

    /**
     * @dataProvider provideFix81Cases
     *
     * @requires PHP >= 8.1.0
     */
    #[DataProvider('provideFix81Cases')]
    #[RequiresPhp('>= 8.1.0')]
    public function testFix81(string $expected, string $input): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideFix81Cases(): iterable
    {
        yield 'enum' => [
            '<?php enum Foo { case A; }',
            '<?php enum Foo { case A; } ?>',
        ];
    }

    /**
     * @dataProvider provideFix83Cases
     *
     * @requires PHP >= 8.3.0
     */
    #[DataProvider('provideFix83Cases')]
    #[RequiresPhp('>= 8.3.0')]
    public function testFix83(string $expected, string $input): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideFix83Cases(): iterable
    {
        yield 'readonly anonymous class' => [
            '<?php return new readonly class {};',
            '<?php return new readonly class {} ?>',
        ];
    }

    /**
     * @dataProvider provideWithShortOpenTagCases
     */
    #[DataProvider('provideWithShortOpenTagCases')]
    public function testWithShortOpenTag(string $expected, ?string $input = null): void
    {
        if ('1' !== \ini_get('short_open_tag')) {
            self::markTestSkipped('The short_open_tag option is required to be enabled.');
        }

        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<int, array{0: string, 1?: string}>
     */
    public static function provideWithShortOpenTagCases(): iterable
    {
        yield [
            '<? echo \'Foo\';',
            '<? echo \'Foo\'; ?>',
        ];

        yield [
            '<? echo \'Foo\';',
            '<? echo \'Foo\';?>',
        ];

        yield [
            '<? echo \'Foo\'; ?>
<p><? echo \'this is a template\'; ?></p>
<? echo \'Foo\'; ?>',
        ];

        yield [
            '<? /**/', '<? /**/?>',
        ];

        yield [
            '<?= "somestring"; ?> <?= "anotherstring"; ?>',
        ];

        yield [
            '<?= 1;',
            '<?= 1; ?>',
        ];
    }
}
