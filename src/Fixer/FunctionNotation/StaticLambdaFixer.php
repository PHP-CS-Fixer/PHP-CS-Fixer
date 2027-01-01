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

namespace PhpCsFixer\Fixer\FunctionNotation;

use PhpCsFixer\AbstractFixer;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\CT;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;
use PhpCsFixer\Tokenizer\TokensAnalyzer;

/**
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class StaticLambdaFixer extends AbstractFixer
{
    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'Lambdas not (indirectly) referencing `$this` must be declared `static`.',
            [
                new CodeSample(
                    <<<'PHP'
                        <?php
                        $a = function () {
                            echo $b;
                        };

                        $b = (function () {
                            \assert($this !== null); // approach you can use to instruct PHP CS Fixer to not convert this lambda to static, e.g. when you see "Cannot bind an instance to a static closure" error caused by lambda handling outside of your control
                        })->bindTo(new stdClass());

                        PHP,
                ),
            ],
            null,
            'Risky when using `->bindTo` on lambdas without referencing `$this`. Making a closure without captured variables static can cause PHP 8.6 and later to reuse the same closure object. This can break code that relies on distinct closure instances, for example when comparing closures with `===` or using them as keys in `WeakMap` or `SplObjectStorage`.',
        );
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isAnyTokenKindsFound([\T_FUNCTION, \T_FN]);
    }

    public function isRisky(): bool
    {
        return true;
    }

    /**
     * {@inheritdoc}
     *
     * Must run after StaticPrivateMethodFixer.
     */
    public function getPriority(): int
    {
        return parent::getPriority();
    }

    protected function applyFix(\SplFileInfo $file, Tokens $tokens): void
    {
        $analyzer = new TokensAnalyzer($tokens);
        $expectedFunctionKinds = [\T_FUNCTION, \T_FN];
        $instanceMethods = $this->getInstanceMethods($tokens, $analyzer);

        for ($index = $tokens->count() - 4; $index > 0; --$index) {
            if (!$tokens[$index]->isGivenKind($expectedFunctionKinds) || !$analyzer->isLambda($index)) {
                continue;
            }

            $prev = $tokens->getPrevMeaningfulToken($index);

            if ($tokens[$prev]->isGivenKind(\T_STATIC)) {
                continue; // lambda is already 'static'
            }

            $argumentsStartIndex = $tokens->getNextTokenOfKind($index, ['(']);
            $argumentsEndIndex = $tokens->findBlockEnd(Tokens::BLOCK_TYPE_PARENTHESIS, $argumentsStartIndex);

            // figure out where the lambda starts and ends

            if ($tokens[$index]->isGivenKind(\T_FUNCTION)) {
                $lambdaOpenIndex = $tokens->getNextTokenOfKind($argumentsEndIndex, ['{']);
                $lambdaEndIndex = $tokens->findBlockEnd(Tokens::BLOCK_TYPE_BRACE, $lambdaOpenIndex);
            } else { // T_FN
                $lambdaOpenIndex = $tokens->getNextTokenOfKind($argumentsEndIndex, [[\T_DOUBLE_ARROW]]);
                $lambdaEndIndex = $analyzer->getLastTokenIndexOfArrowFunction($index);
            }

            if ($this->hasPossibleReferenceToThis($tokens, $lambdaOpenIndex, $lambdaEndIndex, $instanceMethods)) {
                continue;
            }

            if ($this->isDirectSubjectOfBinding($tokens, $index, $lambdaEndIndex)) {
                continue; // "(function () {})->bindTo($foo)" would warn ("Cannot bind an instance to a static closure") once made static
            }

            // make the lambda static
            $tokens->insertAt(
                $index,
                [
                    new Token([\T_STATIC, 'static']),
                    new Token([\T_WHITESPACE, ' ']),
                ],
            );

            $index -= 4; // fixed after a lambda, closes candidate is at least 4 tokens before that
        }
    }

    /**
     * Returns 'true' if the lambda itself, wrapped in parentheses, is the direct subject
     * of a '->bindTo(...)' or '->call(...)' invocation: making such a lambda static would
     * produce "Cannot bind an instance to a static closure" (deprecated in PHP 8.5).
     *
     * @see https://wiki.php.net/rfc/deprecations_php_8_5#deprecate_closure_binding_issues
     */
    private function isDirectSubjectOfBinding(Tokens $tokens, int $lambdaIndex, int $lambdaEndIndex): bool
    {
        $afterLambdaIndex = $tokens->getNextMeaningfulToken($lambdaEndIndex);

        if (null === $afterLambdaIndex || !$tokens[$afterLambdaIndex]->equals(')')) {
            return false;
        }

        $wrapStartIndex = $tokens->findBlockStart(Tokens::BLOCK_TYPE_PARENTHESIS, $afterLambdaIndex);

        if ($tokens->getNextMeaningfulToken($wrapStartIndex) !== $lambdaIndex) {
            return false; // the parentheses contain more than the lambda
        }

        $beforeWrapIndex = $tokens->getPrevMeaningfulToken($wrapStartIndex);

        if (null !== $beforeWrapIndex && $tokens[$beforeWrapIndex]->equalsAny([')', ']', [\T_STRING], [\T_VARIABLE], [CT::T_ARRAY_INDEX_BRACE_CLOSE]])) {
            return false; // the lambda is an argument of a call, whose return value is the subject instead
        }

        $objectOperatorIndex = $tokens->getNextMeaningfulToken($afterLambdaIndex);

        if (!$tokens[$objectOperatorIndex]->isObjectOperator()) {
            return false;
        }

        $methodIndex = $tokens->getNextMeaningfulToken($objectOperatorIndex);

        return $tokens[$methodIndex]->equalsAny([[\T_STRING, 'bindTo'], [\T_STRING, 'call']], false);
    }

    /**
     * Returns all methods in the file that are not static, lowercased, each as `self::name`, `static::name` and `class::name`.
     *
     * @return array<string, true>
     */
    private function getInstanceMethods(Tokens $tokens, TokensAnalyzer $analyzer): array
    {
        $methods = [];

        foreach ($analyzer->getClassyElements() as $index => $element) {
            if ('method' === $element['type'] && !$analyzer->getMethodAttributes($index)['static']) {
                $nameIndex = $tokens->getNextTokenOfKind($index, [[\T_STRING]]);
                $classNameIndex = $tokens->getNextMeaningfulToken($element['classIndex']);

                foreach (['self', 'static', $tokens[$classNameIndex]->getContent()] as $className) {
                    $methods[strtolower($className.'::'.$tokens[$nameIndex]->getContent())] = true;
                }
            }
        }

        return $methods;
    }

    /**
     * Returns 'true' if there is a possible reference to '$this' within the given tokens index range.
     *
     * @param array<string, true> $instanceMethods
     */
    private function hasPossibleReferenceToThis(Tokens $tokens, int $startIndex, int $endIndex, array $instanceMethods): bool
    {
        for ($i = $startIndex; $i <= $endIndex; ++$i) {
            if ($tokens[$i]->isGivenKind(\T_VARIABLE) && '$this' === strtolower($tokens[$i]->getContent())) {
                return true; // directly accessing '$this'
            }

            if ($tokens[$i]->isGivenKind([
                \T_INCLUDE,                    // loading additional symbols we cannot analyse here
                \T_INCLUDE_ONCE,               // "
                \T_REQUIRE,                    // "
                \T_REQUIRE_ONCE,               // "
                CT::T_DYNAMIC_VAR_BRACE_OPEN, // "$h = ${$g};" case
                \T_EVAL,                       // "$c = eval('return $this;');" case
            ])) {
                return true;
            }

            if ($tokens[$i]->isClassy()) {
                $openBraceIndex = $tokens->getNextTokenOfKind($i, ['{']);
                $i = $tokens->getNextMeaningfulToken($i);
                if ($i <= $openBraceIndex && $this->hasPossibleReferenceToThis(
                    $tokens,
                    $i,
                    $openBraceIndex,
                    $instanceMethods,
                )) {
                    return true;
                }
                $i = $tokens->findBlockEnd(Tokens::BLOCK_TYPE_BRACE, $openBraceIndex);

                continue;
            }

            if ($tokens[$i]->equals('$')) {
                $nextIndex = $tokens->getNextMeaningfulToken($i);

                if ($tokens[$nextIndex]->isGivenKind(\T_VARIABLE)) {
                    return true; // "$$a" case
                }
            }

            if ($tokens[$i]->equals([\T_STRING, 'parent'], false)) {
                return true; // parent:: case
            }

            if ($tokens[$i]->isGivenKind(\T_DOUBLE_COLON)) {
                $classNameIndex = $tokens->getPrevMeaningfulToken($i);
                $nameIndex = $tokens->getNextMeaningfulToken($i);

                if ($tokens[$nameIndex]->isGivenKind(\T_STRING)
                    && isset($instanceMethods[strtolower($tokens[$classNameIndex]->getContent().'::'.$tokens[$nameIndex]->getContent())])
                    && $tokens[$tokens->getNextMeaningfulToken($nameIndex)]->equals('(')
                ) {
                    return true; // "self::foo()" case, where "foo" is not static
                }
            }
        }

        return false;
    }
}
