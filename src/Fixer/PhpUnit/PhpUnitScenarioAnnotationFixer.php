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

namespace PhpCsFixer\Fixer\PhpUnit;

use PhpCsFixer\Fixer\AbstractPhpUnitFixer;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Preg;
use PhpCsFixer\Tokenizer\FCT;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;
use PhpCsFixer\Tokenizer\TokensAnalyzer;

/**
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class PhpUnitScenarioAnnotationFixer extends AbstractPhpUnitFixer
{
    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'Replace legacy PHPUnit `@scenario` annotations with `@test`.',
            [
                new CodeSample(
                    <<<'PHP'
                        <?php
                        final class MyTest extends \PHPUnit\Framework\TestCase
                        {
                            /**
                             * @scenario
                             */
                            public function itWorks(): void
                            {
                            }
                        }

                        PHP,
                ),
            ],
            null,
            'This fixer may change which methods PHPUnit runs as tests, including when a class is wrongly seen as a PHPUnit test.',
        );
    }

    public function isRisky(): bool
    {
        return true;
    }

    /**
     * {@inheritdoc}
     *
     * Must run before PhpUnitAttributesFixer, PhpUnitMethodCasingFixer, PhpUnitTestAnnotationFixer.
     */
    public function getPriority(): int
    {
        return 11;
    }

    protected function applyPhpUnitClassFix(Tokens $tokens, int $startIndex, int $endIndex): void
    {
        $tokensAnalyzer = new TokensAnalyzer($tokens);

        for ($index = $startIndex + 1; $index < $endIndex; ++$index) {
            $block = Tokens::detectBlockType($tokens[$index]);

            if (null !== $block && $block['isStart']) {
                $index = $tokens->findBlockEnd($block['type'], $index);

                continue;
            }

            if (!$tokens[$index]->isGivenKind(\T_FUNCTION) || $tokensAnalyzer->isLambda($index)) {
                continue;
            }

            $docBlockIndex = $index;

            do {
                $docBlockIndex = $this->getDocBlockIndex($tokens, $docBlockIndex);
            } while ($tokens[$docBlockIndex]->isGivenKind(\T_STATIC));

            if (!$tokens[$docBlockIndex]->isGivenKind(\T_DOC_COMMENT) || $this->isTestInPhpUnit7($tokens, $index, $docBlockIndex)) {
                continue;
            }

            $content = $tokens[$docBlockIndex]->getContent();
            $newContent = Preg::replace('~^(\h*(?:/\*\*|\*)?\h*)@scenario:?(?=\s|\*/)~m', '$1@test', $content, 1);

            if ($newContent !== $content) {
                $tokens[$docBlockIndex] = new Token([\T_DOC_COMMENT, $newContent]);
            }
        }
    }

    private function isTestInPhpUnit7(Tokens $tokens, int $functionIndex, int $docBlockIndex): bool
    {
        $nameIndex = $tokens->getNextTokenOfKind($functionIndex, [[\T_STRING]]);

        return str_starts_with($tokens[$nameIndex]->getContent(), 'test')
            || Preg::match('~^\h*(?:/\*\*|\*)?\h*@test(?=\s|\*/)~m', $tokens[$docBlockIndex]->getContent())
            || (
                // the attribute has to belong to this method, not to an abstract method before it
                $tokens[$tokens->getPrevTokenOfKind($functionIndex, [';', '{', '}', [FCT::T_ATTRIBUTE]])]->isGivenKind(FCT::T_ATTRIBUTE)
                && $this->isTestAttributePresent($tokens, $functionIndex)
            );
    }
}
