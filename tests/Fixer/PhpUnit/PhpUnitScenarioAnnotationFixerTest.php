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

namespace PhpCsFixer\Tests\Fixer\PhpUnit;

use PhpCsFixer\Fixer\PhpUnit\PhpUnitScenarioAnnotationFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\PhpUnit\PhpUnitScenarioAnnotationFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\PhpUnit\PhpUnitScenarioAnnotationFixer>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(PhpUnitScenarioAnnotationFixer::class)]
final class PhpUnitScenarioAnnotationFixerTest extends AbstractFixerTestCase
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
     * @return iterable<string, array{0: string, 1?: string}>
     */
    public static function provideFixCases(): iterable
    {
        yield 'replace the tag and keep the description' => [
            '<?php
final class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /**
     * A method description.
     *
     * @test checks the @scenario tag
     *   with a continuation
     * @group example
     */
    final public function itWorks(): void {}
}',
            '<?php
final class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /**
     * A method description.
     *
     * @scenario checks the @scenario tag
     *   with a continuation
     * @group example
     */
    final public function itWorks(): void {}
}',
        ];

        yield 'single-line annotations with and without a description' => [
            '<?php
class ExampleTest extends \PHPUnit_Framework_TestCase
{
    /** @test with a description */
    public function itWorks() {}

    /** @test */
    public function itAlsoWorks() {}
}',
            '<?php
class ExampleTest extends \PHPUnit_Framework_TestCase
{
    /** @scenario with a description */
    public function itWorks() {}

    /** @scenario */
    public function itAlsoWorks() {}
}',
        ];

        yield 'annotation directly before the closing delimiter' => [
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /** @test*/
    public function itWorks() {}
}',
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /** @scenario*/
    public function itWorks() {}
}',
        ];

        yield 'annotation on a line without an asterisk' => [
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /**
     @test
     */
    public function itWorks() {}
}',
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /**
     @scenario
     */
    public function itWorks() {}
}',
        ];

        yield 'annotation with a colon, which PHPUnit 7 does not accept after the test annotation' => [
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @test User logs in
     */
    public function itWorks() {}
}',
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @scenario: User logs in
     */
    public function itWorks() {}
}',
        ];

        yield 'static methods' => [
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /** @test */
    public static function itWorks() {}

    /** @test */
    static public function itAlsoWorks() {}
}',
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /** @scenario */
    public static function itWorks() {}

    /** @scenario */
    static public function itAlsoWorks() {}
}',
        ];

        yield 'a method with the test prefix is left alone' => [
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /** @scenario */
    public function testItWorks() {}
}',
        ];

        yield 'the word in the text of another annotation is left alone' => [
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @todo: drop the old @scenario tag here
     */
    public function helper() {}
}',
        ];

        yield 'only the first of several annotations is replaced' => [
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @test first
     * @scenario second
     */
    public function itWorks() {}
}',
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @scenario first
     * @scenario second
     */
    public function itWorks() {}
}',
        ];

        yield 'a method that already has the test annotation is left alone' => [
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @scenario User logs in
     * @test
     */
    public function itWorks() {}
}',
        ];

        yield 'abstract methods can carry the annotation' => [
            '<?php
abstract class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /** @test */
    abstract public function itWorks(): void;
}',
            '<?php
abstract class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /** @scenario */
    abstract public function itWorks(): void;
}',
        ];

        yield 'only the actual tag is converted when test is mentioned in prose' => [
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Describes @test.
     * {@scenario}
     * More prose, @scenario is here.
     * @scenarios
     * @scenario-other
     * @testDox
     * @test
     */
    public function itWorks() {}
}',
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Describes @test.
     * {@scenario}
     * More prose, @scenario is here.
     * @scenarios
     * @scenario-other
     * @testDox
     * @scenario
     */
    public function itWorks() {}
}',
        ];

        yield 'ignore comments, unrelated annotations, and non-method docblocks' => [
            '<?php
/** @scenario */
function outsideClass() {}

/** @scenario */
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /** @scenario */
    public $property;

    /** @scenario */
    public const UNRELATED = 1;

    /* @scenario */
    public function ordinaryComment() {}

    /** @group example */
    public function unrelatedDocBlock() {}

    /** Describes @scenario and {@scenario}. */
    public function descriptiveDocBlock() {}

    /** @scenarios */
    public function similarTag() {}

    public function testOuter() {
        /** @scenario */
        function nested() {}

        $lambda = /** @scenario */ function () {};

        $object = new class {
            /** @scenario */
            public function unrelated() {}
        };
    }
}

class Example extends ParentExample
{
    /** @scenario */
    public function unrelated() {}
}',
        ];
    }

    /**
     * @dataProvider provideFix80Cases
     *
     * @requires PHP >= 8.0.0
     */
    #[RequiresPhp('>= 8.0.0')]
    #[DataProvider('provideFix80Cases')]
    public function testFix80(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{0: string, 1?: string}>
     */
    public static function provideFix80Cases(): iterable
    {
        yield 'attributes between the docblock and method' => [
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /** @test */
    #[Example([1, 2])]
    // Retain this comment.
    public function itWorks() {}
}',
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /** @scenario */
    #[Example([1, 2])]
    // Retain this comment.
    public function itWorks() {}
}',
        ];

        yield 'the test attribute of the method before does not count' => [
            '<?php
abstract class ExampleTest extends \PHPUnit\Framework\TestCase
{
    #[\PHPUnit\Framework\Attributes\Test]
    abstract public function first(): void;

    /** @test */
    public function second() {}
}',
            '<?php
abstract class ExampleTest extends \PHPUnit\Framework\TestCase
{
    #[\PHPUnit\Framework\Attributes\Test]
    abstract public function first(): void;

    /** @scenario */
    public function second() {}
}',
        ];

        yield 'a method with the test attribute is left alone' => [
            '<?php
class ExampleTest extends \PHPUnit\Framework\TestCase
{
    /** @scenario User logs in */
    #[\PHPUnit\Framework\Attributes\Test]
    public function itWorks() {}
}',
        ];
    }
}
