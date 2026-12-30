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
     * @requires PHP >= 8.0.0
     *
     * @dataProvider provideClosureIdentityCases
     */
    #[RequiresPhp('>= 8.0.0')]
    #[DataProvider('provideClosureIdentityCases')]
    public function testClosureIdentity(string $rule, string $closure): void
    {
        $code = \sprintf(<<<'PHP'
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
            PHP, $closure);

        $run = static fn (string $source): string => (new Process([\PHP_BINARY]))->setInput($source)->mustRun()->getOutput();
        self::assertSame('2 first', $run($code));

        $file = new \SplFileInfo('handlers.php');
        $tokens = Tokens::fromCode($code);
        $fixers = self::createFixerFactory()->useRuleSet(new RuleSet([$rule => true]))->getFixers();
        foreach ($fixers as $fixer) {
            $fixer->fix($file, $tokens);
            if ($tokens->isChanged()) {
                $tokens->clearEmptyTokens();
                $tokens->clearChanged();
            }
        }

        self::assertSame('2 first', $run($tokens->generateCode()));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideClosureIdentityCases(): iterable
    {
        $withCapture = 'static function () use ($id) { return 1; }';

        yield '@Symfony' => ['@Symfony', $withCapture];

        yield 'lambda_not_used_import' => ['lambda_not_used_import', $withCapture];

        yield 'use_arrow_functions' => ['use_arrow_functions', $withCapture];

        yield 'static_lambda' => ['static_lambda', 'function () { return 1; }'];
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
