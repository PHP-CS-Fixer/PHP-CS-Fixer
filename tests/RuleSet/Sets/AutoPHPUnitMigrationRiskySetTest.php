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

namespace PhpCsFixer\Tests\RuleSet\Sets;

use PhpCsFixer\Fixer\ConfigurableFixerInterface;
use PhpCsFixer\Fixer\PhpUnit\PhpUnitTargetVersion;
use PhpCsFixer\Fixer\PhpUnit\PhpUnitTestCaseStaticMethodCallsFixer;
use PhpCsFixer\Preg;
use PhpCsFixer\RuleSet\AutomaticRuleSetDefinitionInterface;
use PhpCsFixer\RuleSet\RuleSet;
use PhpCsFixer\RuleSet\RuleSetDefinitionInterface;
use PhpCsFixer\RuleSet\Sets\AutoPHPUnitMigrationRiskySet;
use PhpCsFixer\Tests\Test\TestCaseUtils;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 *
 * @covers \PhpCsFixer\RuleSet\Sets\AutoPHPUnitMigrationRiskySet
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(AutoPHPUnitMigrationRiskySet::class)]
final class AutoPHPUnitMigrationRiskySetTest extends AbstractSetTestCase
{
    /**
     * @covers \PhpCsFixer\RuleSet\AutomaticMigrationSetTrait
     */
    public function testCorrectResolutionTowardsOurOwnRepoConfig(): void
    {
        $set = self::getSet();
        $rules = $set->getRules();

        self::assertSame(
            ['@PHPUnit9x1Migration:risky' => true], // bump me when updating minimum supported version in composer.json
            $rules,
        );
    }

    /**
     * @dataProvider provideThatSetDoNotUseNewestTargetCases
     */
    #[DataProvider('provideThatSetDoNotUseNewestTargetCases')]
    public function testThatSetDoNotUseNewestTarget(string $setName): void
    {
        $versionInRuleName = Preg::replace('/^@PHPUnit(\d+)x(\d+)Migration:risky$/', '$1.$2', $setName);

        $set = $this->createSetDefinitionBySetName($setName);

        $rulesWithTarget = array_filter(
            $set->getRules(),
            static fn ($configuration): bool => \is_array($configuration) && isset($configuration['target']),
        );

        if ([] === $rulesWithTarget) {
            $this->addToAssertionCount(1); // no rule that is configured with 'target'

            return;
        }

        foreach ($rulesWithTarget as $configuration) {
            if (!\is_array($configuration) || !isset($configuration['target'])) {
                continue;
            }

            self::assertNotSame(PhpUnitTargetVersion::VERSION_NEWEST, $configuration['target']);
            self::assertSame($versionInRuleName, $configuration['target']);
        }
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function provideThatSetDoNotUseNewestTargetCases(): iterable
    {
        yield from self::provideSets();
    }

    public function testThatHighestSetUsesHighestTargets(): void
    {
        $setDefinition = self::getSet();
        \assert($setDefinition instanceof AutomaticRuleSetDefinitionInterface);

        $highestSet = array_key_last($setDefinition->getRulesCandidates());
        $ruleSet = new RuleSet([$highestSet => true]);

        foreach ($ruleSet->getRules() as $rule => $configuration) {
            self::assertNotFalse($configuration);
            self::assertSame(
                self::getHighestConfigurationForPHPUnitFixer($rule),
                $configuration['target'] ?? null,
                \sprintf(
                    'Rule "%s" configuration is not the highest one.',
                    $rule,
                ),
            );
        }
    }

    /**
     * While there is conflict between declaration (static) and expected usage (dynamic), we do not recommend to blindly go left or right till concluded.
     * Enabling rule on any repo automatically via PHPUnit migration set will cause massive diff, while there is no wide alignment which way to go.
     *
     * We hope for conclusion at PHPUnit directly: https://github.com/sebastianbergmann/phpunit/issues/6458 .
     *
     * @dataProvider provideThatSetDoesNotIncludeProblematicRuleCases
     */
    #[DataProvider('provideThatSetDoesNotIncludeProblematicRuleCases')]
    public function testThatSetDoesNotIncludeProblematicRule(string $setName): void
    {
        $problematicFixer = new PhpUnitTestCaseStaticMethodCallsFixer();

        $set = $this->createSetDefinitionBySetName($setName);
        self::assertArrayNotHasKey(
            $problematicFixer->getName(),
            $set->getRules(),
        );
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function provideThatSetDoesNotIncludeProblematicRuleCases(): iterable
    {
        yield from self::provideSets();
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    private static function provideSets(): iterable
    {
        $setDefinition = self::getSet();
        \assert($setDefinition instanceof AutomaticRuleSetDefinitionInterface);

        $sets = array_keys($setDefinition->getRulesCandidates());

        foreach ($sets as $set) {
            yield $set => [$set];
        }
    }

    private function createSetDefinitionBySetName(string $setName): RuleSetDefinitionInterface
    {
        $setClassName = \sprintf(
            'PhpCsFixer\RuleSet\Sets\%sSet',
            str_replace(['@', ':risky'], ['', 'Risky'], $setName),
        );

        $set = new $setClassName();
        \assert($set instanceof RuleSetDefinitionInterface);

        return $set;
    }

    private static function getHighestConfigurationForPHPUnitFixer(string $rule): ?string
    {
        $fixer = TestCaseUtils::getFixerByName($rule);

        if (!$fixer instanceof ConfigurableFixerInterface) {
            return null;
        }

        $options = $fixer->getConfigurationDefinition()->getOptions();
        $targetOption = array_find(
            $options,
            static fn ($option): bool => 'target' === $option->getName(),
        );

        if (null === $targetOption) {
            return null;
        }

        $allowedVersionValues = array_filter(
            $targetOption->getAllowedValues(),
            static fn ($value): bool => PhpUnitTargetVersion::VERSION_NEWEST !== $value,
        );
        natsort($allowedVersionValues);

        return array_last($allowedVersionValues);
    }
}
