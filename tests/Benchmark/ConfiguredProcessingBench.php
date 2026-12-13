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

namespace PhpCsFixer\Tests\Benchmark;

use PhpCsFixer\Config;
use PhpCsFixer\Console\ConfigurationResolver;
use PhpCsFixer\Fixer\AbstractFixer;
use PhpCsFixer\Fixer\FixerInterface;
use PhpCsFixer\Tokenizer\Tokens;
use PhpCsFixer\ToolInfo;
use Symfony\Component\Finder\Finder;

/**
 * @example PHP_CS_FIXER_BENCH_FILES_LIMIT=500 ./vendor/bin/phpbench run tests/Benchmark/ConfiguredProcessingBench.php
 *
 * @BeforeMethods("setUp")
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class ConfiguredProcessingBench
{
    private string $sourcePath;

    private FixerInterface $fixer;

    /**
     * @var array<non-empty-string, FixerInterface>
     */
    private array $fixersByName;

    /**
     * @var list<array{file: \SplFileInfo, tokens: Tokens}>
     */
    private array $files;

    public function __construct()
    {
        $rootPath = \dirname(__DIR__, 2);
        $this->sourcePath = $rootPath.\DIRECTORY_SEPARATOR.'src';
        $configPath = $rootPath.\DIRECTORY_SEPARATOR.'.php-cs-fixer.dist.php';

        $configurationResolver = new ConfigurationResolver(
            new Config(),
            ['config' => $configPath],
            $rootPath,
            new ToolInfo(),
        );

        $fixers = $configurationResolver->getFixers();
        $this->fixersByName = [];

        foreach ($fixers as $fixer) {
            $this->fixersByName[$fixer->getName()] = $fixer;
        }
    }

    /**
     * @param array{fixer: string} $params
     */
    public function setUp(array $params): void
    {
        \assert(isset($this->fixersByName[$params['fixer']]));
        $this->fixer = $this->fixersByName[$params['fixer']];

        $this->files = [];

        foreach (Finder::create()->in($this->sourcePath)->files()->getIterator() as $file) {
            $this->files[] = [
                'file' => $file,
                'tokens' => Tokens::fromCode($file->getContents()),
            ];
        }
    }

    /**
     * @param array{fixer: string} $params
     *
     * @ParamProviders({
     *     "provideFixerNames"
     * })
     *
     * @Revs(1)
     *
     * @Iterations(1)
     */
    public function benchConfiguredFixer(array $params): void
    {
        foreach ($this->files as $item) {
            $tokens = clone $item['tokens'];

            if (
                !$this->fixer instanceof AbstractFixer
                && (!$this->fixer->supports($item['file']) || !$this->fixer->isCandidate($tokens))
            ) {
                continue;
            }

            $this->fixer->fix($item['file'], $tokens);
        }
    }

    /**
     * @return iterable<string, array{fixer: string}>
     */
    public function provideFixerNames(): iterable
    {
        $names = array_keys($this->fixersByName);
        sort($names);

        foreach ($names as $fixerName) {
            yield $fixerName => ['fixer' => $fixerName];
        }
    }
}