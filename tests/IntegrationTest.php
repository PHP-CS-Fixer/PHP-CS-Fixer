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

use PhpCsFixer\RuleSet\RuleSet;
use PhpCsFixer\Tests\Test\AbstractIntegrationTestCase;
use PhpCsFixer\Tests\Test\IntegrationCase;
use PhpCsFixer\Tests\Test\IntegrationCaseFactoryInterface;
use PhpCsFixer\Tests\Test\InternalIntegrationCaseFactory;
use PhpCsFixer\Tokenizer\Tokens;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresPhp;
use Symfony\Component\Process\Process;

/**
 * Test that parses and runs the fixture '*.test' files found in '/Fixtures/Integration'.
 *
 * @internal
 *
 * @coversNothing
 *
 * @group covers-nothing
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversNothing]
#[Group('covers-nothing')]
final class IntegrationTest extends AbstractIntegrationTestCase
{
    /**
     * @param array<string, true> $rules
     *
     * @requires PHP >= 8.0.0
     *
     * @dataProvider provideClosureIdentityCases
     */
    #[RequiresPhp('>= 8.0.0')]
    #[DataProvider('provideClosureIdentityCases')]
    public function testClosureIdentity(array $rules, string $code, string $expected): void
    {
        $run = static fn (string $source): string => (new Process([\PHP_BINARY]))->setInput($source)->mustRun()->getOutput();
        self::assertSame($expected, $run($code));

        $file = new \SplFileInfo('handlers.php');
        $tokens = Tokens::fromCode($code);
        $fixers = self::createFixerFactory()->useRuleSet(new RuleSet($rules))->getFixers();
        foreach ($fixers as $fixer) {
            $fixer->fix($file, $tokens);
            if ($tokens->isChanged()) {
                $tokens->clearEmptyTokens();
                $tokens->clearChanged();
            }
        }

        self::assertSame($expected, $run($tokens->generateCode()));
    }

    /**
     * @return iterable<string, array{array<string, true>, string, string}>
     */
    public static function provideClosureIdentityCases(): iterable
    {
        yield 'static_lambda preserves arrow function identity' => [
            ['static_lambda' => true],
            <<<'PHP'
                <?php
                function makeHandler(): Closure { return fn () => 1; }
                echo json_encode(makeHandler() === makeHandler());
                PHP,
            'false',
        ];

        yield 'static_lambda preserves distinct SplObjectStorage keys' => [
            ['static_lambda' => true],
            <<<'PHP'
                <?php
                function makeHandler(): Closure { return function () { return 1; }; }
                $handlers = new SplObjectStorage();
                $handlers[makeHandler()] = 'first';
                $handlers[makeHandler()] = 'second';
                echo count($handlers);
                PHP,
            '2',
        ];

        $weakMap = <<<'PHP'
            <?php
            function makeHandler(int $id): Closure
            {
                return %s;
            }

            $first = makeHandler(1);
            $second = makeHandler(2);
            $labels = new WeakMap();
            $labels[$first] = 'first';
            $labels[$second] = 'second';
            echo count($labels), ' ', $labels[$first];
            PHP;

        yield 'static_lambda preserves arrow functions as WeakMap keys' => [
            ['static_lambda' => true],
            \sprintf($weakMap, 'fn () => 1'),
            '2 first',
        ];

        yield 'use_arrow_functions preserves identity when dropping a capture' => [
            ['use_arrow_functions' => true],
            <<<'PHP'
                <?php
                function makeHandler(int $id): Closure { return static function () use ($id) { return 1; }; }
                echo json_encode(makeHandler(1) === makeHandler(2));
                PHP,
            'false',
        ];

        $withCapture = \sprintf($weakMap, 'static function () use ($id) { return 1; }');

        yield 'lambda_not_used_import preserves distinct WeakMap keys' => [
            ['lambda_not_used_import' => true],
            $withCapture,
            '2 first',
        ];

        yield 'lambda_not_used_import and static_lambda together preserve identity' => [
            ['lambda_not_used_import' => true, 'static_lambda' => true],
            <<<'PHP'
                <?php
                function makeHandler(int $id): Closure { return function () use ($id) { return 1; }; }
                echo json_encode(makeHandler(1) === makeHandler(2));
                PHP,
            'false',
        ];

        yield 'static_lambda preserves identity within the same instance' => [
            ['static_lambda' => true],
            <<<'PHP'
                <?php
                class Factory
                {
                    public function makeHandler(): Closure { return fn () => 1; }
                }
                $factory = new Factory();
                echo json_encode($factory->makeHandler() === $factory->makeHandler());
                PHP,
            'false',
        ];

        yield '@Symfony preserves distinct WeakMap keys without risky rules' => [
            ['@Symfony' => true],
            $withCapture,
            '2 first',
        ];
    }

    protected static function getFixturesDir(): string
    {
        return __DIR__.\DIRECTORY_SEPARATOR.'Fixtures'.\DIRECTORY_SEPARATOR.'Integration';
    }

    protected static function getTempFile(): string
    {
        return sys_get_temp_dir().\DIRECTORY_SEPARATOR.'MyClass.php';
    }

    protected static function createIntegrationCaseFactory(): IntegrationCaseFactoryInterface
    {
        return new InternalIntegrationCaseFactory();
    }

    protected static function assertRevertedOrderFixing(IntegrationCase $case, string $fixedInputCode, string $fixedInputCodeWithReversedFixers): void
    {
        parent::assertRevertedOrderFixing($case, $fixedInputCode, $fixedInputCodeWithReversedFixers);

        $settings = $case->getSettings();

        if (!isset($settings['isExplicitPriorityCheck'])) {
            self::markTestIncomplete('Missing `isExplicitPriorityCheck` extension setting.');
        }

        if ($settings['isExplicitPriorityCheck']) {
            self::assertNotSame(
                $fixedInputCode,
                $fixedInputCodeWithReversedFixers,
                \sprintf(
                    'Test "%s" in "%s" is expected to be priority check, but fixers applied in reversed order made the same changes.',
                    $case->getTitle(),
                    $case->getFileName(),
                ),
            );
        }
    }
}
