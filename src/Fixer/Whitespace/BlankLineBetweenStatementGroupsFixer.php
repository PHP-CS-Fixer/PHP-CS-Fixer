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

namespace PhpCsFixer\Fixer\Whitespace;

use PhpCsFixer\AbstractFixer;
use PhpCsFixer\Fixer\WhitespacesAwareFixerInterface;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\CT;
use PhpCsFixer\Tokenizer\FCT;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;

/**
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class BlankLineBetweenStatementGroupsFixer extends AbstractFixer implements WhitespacesAwareFixerInterface
{
    private const KIND_INITIALIZATION = 'initialization';

    private const KIND_ASSIGNMENT = 'assignment';

    private const KIND_REASSIGNMENT = 'reassignment';

    private const KIND_INVOCATION = 'invocation';

    private const COMPOUND_ASSIGNMENT_KINDS = [
        \T_AND_EQUAL,
        \T_COALESCE_EQUAL,
        \T_CONCAT_EQUAL,
        \T_DIV_EQUAL,
        \T_MINUS_EQUAL,
        \T_MOD_EQUAL,
        \T_MUL_EQUAL,
        \T_OR_EQUAL,
        \T_PLUS_EQUAL,
        \T_POW_EQUAL,
        \T_SL_EQUAL,
        \T_SR_EQUAL,
        \T_XOR_EQUAL,
        \T_INC,
        \T_DEC,
    ];

    private const EXPRESSION_START_KINDS = [
        \T_DEC,
        \T_INC,
        \T_LIST,
        \T_NS_SEPARATOR,
        \T_STATIC,
        \T_STRING,
        \T_UNSET,
        \T_VARIABLE,
        CT::T_DESTRUCTURING_BRACKET_OPEN,
    ];

    /**
     * Statements that can end with a colon instead of a curly brace block: the header of a control structure in
     * alternative syntax, and a case label.
     */
    private const COLON_HEADER_KINDS = [
        \T_CASE,
        \T_DECLARE,
        \T_DEFAULT,
        \T_ELSE,
        \T_ELSEIF,
        \T_FOR,
        \T_FOREACH,
        \T_IF,
        \T_SWITCH,
        \T_WHILE,
    ];

    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'Groups of statements of different kinds, and invocations on different targets, must be separated by a blank line.',
            [
                new CodeSample(
                    <<<'PHP'
                        <?php
                        function foo() {
                            $foo = new Foo();
                            $bar = Bar::fromString('x');
                            $foo->baz = 5;
                            $foo->setBar($bar);
                            $foo->qux();
                            self::assertSame(5, $foo->baz);
                            self::assertTrue($foo->isQux());
                            $result = $foo->result();
                            self::assertSame('x', $result);
                        }

                        PHP,
                ),
            ],
            'Every list of statements is inspected: the file scope and every curly brace block, such as a function body or the body of a control structure. A statement is an initialization (`$foo = ...;`, where `$foo` does not appear earlier in the same function, method, closure, property hook or file scope), a reassignment (`$foo = ...;`, where `$foo` appears earlier), an assignment (to a property, an array element or a static property, a compound assignment, an increment or decrement, or `unset()`), or an invocation (a call). A reassignment is never separated from an initialization, an assignment or another reassignment next to it, so an initialization and an assignment with only reassignments between them are in the same group. Invocations on different targets form different groups: the target is the variable a call chain starts from, or the class of a static call, where `$this`, `self`, `static` and `parent` are the same target. Any other statement ends a group and gets no blank line from this rule.',
        );
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isAnyTokenKindsFound([\T_DOUBLE_COLON, \T_VARIABLE]) && !$tokens->isTokenKindFound(\T_INLINE_HTML);
    }

    /**
     * {@inheritdoc}
     *
     * Must run after NoMultipleStatementsPerLineFixer.
     */
    public function getPriority(): int
    {
        return -2;
    }

    protected function applyFix(\SplFileInfo $file, Tokens $tokens): void
    {
        $firstAppearances = $this->findFirstAppearances($tokens);

        $this->fixBody($tokens, 0, $tokens->count(), $firstAppearances);

        for ($index = $tokens->count() - 1; $index >= 0; --$index) {
            if ($tokens[$index]->equals('{')) {
                $this->fixBody($tokens, $index, $tokens->findBlockEnd(Tokens::BLOCK_TYPE_BRACE, $index), $firstAppearances);
            }
        }
    }

    /**
     * Returns the indices of all variables that do not appear earlier in the same function, method, closure,
     * property hook or file scope. Parameters and variables imported into a closure count as appearances.
     * Properties, and variables of functions and classes nested in the scope, do not.
     *
     * @return array<int, true>
     */
    private function findFirstAppearances(Tokens $tokens): array
    {
        $functionRanges = $this->findFunctionRanges($tokens) + $this->findPropertyHookRanges($tokens);
        $classRanges = $this->findClassRanges($tokens);

        $firstAppearances = [];
        $scope = ['endIndex' => $tokens->count(), 'isClass' => false, 'variables' => []];
        $outerScopes = [];

        foreach ($tokens as $index => $token) {
            while ($scope['endIndex'] < $index && [] !== $outerScopes) {
                $scope = array_pop($outerScopes);
            }

            $endIndex = $functionRanges[$index] ?? $classRanges[$index] ?? null;

            if (null !== $endIndex) {
                $outerScopes[] = $scope;
                $scope = ['endIndex' => $endIndex, 'isClass' => isset($classRanges[$index]), 'variables' => []];
            }

            if ($scope['isClass'] || !$token->isGivenKind(\T_VARIABLE) || isset($scope['variables'][$token->content])) {
                continue;
            }

            $scope['variables'][$token->content] = true;
            $firstAppearances[$index] = true;
        }

        return $firstAppearances;
    }

    /**
     * Returns the index of the closing curly brace of every function, method and closure that has a body, by the
     * index of its `function` keyword.
     *
     * @return array<int, int>
     */
    private function findFunctionRanges(Tokens $tokens): array
    {
        $functionRanges = [];

        foreach ($tokens->findGivenKind(\T_FUNCTION) as $functionIndex => $token) {
            $parenthesisStartIndex = $tokens->getNextTokenOfKind($functionIndex, ['(']);
            $parenthesisEndIndex = $tokens->findBlockEnd(Tokens::BLOCK_TYPE_PARENTHESIS, $parenthesisStartIndex);
            $bodyStartIndex = $tokens->getNextTokenOfKind($parenthesisEndIndex, ['{', ';']);

            if (null === $bodyStartIndex || !$tokens[$bodyStartIndex]->equals('{')) {
                continue;
            }

            $functionRanges[$functionIndex] = $tokens->findBlockEnd(Tokens::BLOCK_TYPE_BRACE, $bodyStartIndex);
        }

        return $functionRanges;
    }

    /**
     * Returns the index of the closing curly brace of every property hook that has a body, by the index of the
     * first token of the hook.
     *
     * @return array<int, int>
     */
    private function findPropertyHookRanges(Tokens $tokens): array
    {
        $propertyHookRanges = [];

        foreach ($tokens->findGivenKind(CT::T_PROPERTY_HOOK_BRACE_OPEN) as $braceIndex => $token) {
            $endIndex = $tokens->findBlockEnd(Tokens::BLOCK_TYPE_PROPERTY_HOOK, $braceIndex);
            $hookStartIndex = $braceIndex + 1;

            for ($index = $hookStartIndex; $index < $endIndex; ++$index) {
                if ($tokens[$index]->equals(';')) {
                    $hookStartIndex = $index + 1;

                    continue;
                }

                if ($tokens[$index]->equals('{')) {
                    $index = $tokens->findBlockEnd(Tokens::BLOCK_TYPE_BRACE, $index);
                    $propertyHookRanges[$hookStartIndex] = $index;
                    $hookStartIndex = $index + 1;
                }
            }
        }

        return $propertyHookRanges;
    }

    /**
     * Returns the index of the closing curly brace of every class, interface, trait and enum, anonymous classes
     * included, by the index of its keyword.
     *
     * @return array<int, int>
     */
    private function findClassRanges(Tokens $tokens): array
    {
        $classRanges = [];

        foreach ($tokens->findGivenKind([\T_CLASS, \T_INTERFACE, \T_TRAIT, FCT::T_ENUM]) as $keywordTokens) {
            foreach ($keywordTokens as $keywordIndex => $token) {
                if ($tokens[$tokens->getPrevMeaningfulToken($keywordIndex)]->isGivenKind(\T_DOUBLE_COLON)) {
                    continue;
                }

                $bodyStartIndex = $tokens->getNextTokenOfKind($keywordIndex, ['{']);

                $classRanges[$keywordIndex] = $tokens->findBlockEnd(Tokens::BLOCK_TYPE_BRACE, $bodyStartIndex);
            }
        }

        return $classRanges;
    }

    /**
     * @param array<int, true> $firstAppearances
     */
    private function fixBody(Tokens $tokens, int $bodyStartIndex, int $bodyEndIndex, array $firstAppearances): void
    {
        $previousKind = null;
        $previousStatementEndIndex = null;
        $index = $tokens->getNextMeaningfulToken($bodyStartIndex);

        while (null !== $index && $index < $bodyEndIndex) {
            $statementEndIndex = $this->findStatementEnd($tokens, $index, $bodyEndIndex);
            $kind = $tokens[$statementEndIndex]->equals(';') ? $this->classify($tokens, $index, $statementEndIndex, $firstAppearances) : null;

            if (null !== $kind && null !== $previousKind && !$this->belongToSameGroup($previousKind, $kind)) {
                $this->ensureBlankLine($tokens, $previousStatementEndIndex, $index);
            }

            $previousKind = $kind;
            $previousStatementEndIndex = $statementEndIndex;
            $index = $tokens->getNextMeaningfulToken($statementEndIndex);
        }
    }

    /**
     * A reassignment looks like an initialization, and does the same as an assignment, so it is not separated from
     * either of them.
     */
    private function belongToSameGroup(string $previousKind, string $kind): bool
    {
        if ($previousKind === $kind) {
            return true;
        }

        $assigningKinds = [self::KIND_ASSIGNMENT, self::KIND_INITIALIZATION];

        return (self::KIND_REASSIGNMENT === $previousKind && \in_array($kind, $assigningKinds, true))
            || (self::KIND_REASSIGNMENT === $kind && \in_array($previousKind, $assigningKinds, true));
    }

    /**
     * A statement ends with a semicolon or a closing tag. A statement that does not start like an expression (a
     * control structure, for example) also ends with a curly brace block on its own level, so that an `else`,
     * `catch` or `finally` part counts as a statement of its own. The header of a control structure in
     * alternative syntax and a case label end with their colon.
     */
    private function findStatementEnd(Tokens $tokens, int $startIndex, int $bodyEndIndex): int
    {
        $isExpression = $tokens[$startIndex]->isGivenKind(self::EXPRESSION_START_KINDS);
        $endsWithColon = $tokens[$startIndex]->isGivenKind(self::COLON_HEADER_KINDS);
        $openTernaryCount = 0;
        $index = $startIndex;

        while (true) {
            if ($tokens[$index]->equals(';') || $tokens[$index]->isGivenKind(\T_CLOSE_TAG)) {
                return $index;
            }

            if ($endsWithColon && $tokens[$index]->equals('?')) {
                ++$openTernaryCount;
            }

            if ($endsWithColon && $tokens[$index]->equals(':')) {
                if (0 === $openTernaryCount) {
                    return $index;
                }

                --$openTernaryCount;
            }

            $isCurlyBraceBlock = $tokens[$index]->equals('{');
            $index = $this->skipBlock($tokens, $index);

            if ($isCurlyBraceBlock && !$isExpression) {
                return $index;
            }

            $nextIndex = $tokens->getNextMeaningfulToken($index);

            if (null === $nextIndex || $nextIndex >= $bodyEndIndex) {
                return $index;
            }

            $index = $nextIndex;
        }
    }

    private function skipBlock(Tokens $tokens, int $index): int
    {
        $blockType = Tokens::detectBlockType($tokens[$index]);

        if (null !== $blockType && $blockType['isStart']) {
            return $tokens->findBlockEnd($blockType['type'], $index);
        }

        return $index;
    }

    /**
     * Returns the group of the statement: its kind, and for an invocation also its target.
     *
     * @param array<int, true> $firstAppearances
     */
    private function classify(Tokens $tokens, int $startIndex, int $endIndex, array $firstAppearances): ?string
    {
        $startToken = $tokens[$startIndex];

        if ($startToken->isGivenKind([\T_INC, \T_DEC, \T_UNSET])) {
            return self::KIND_ASSIGNMENT;
        }

        if ($startToken->isGivenKind([\T_LIST, CT::T_DESTRUCTURING_BRACKET_OPEN])) {
            return self::KIND_INITIALIZATION;
        }

        $callNames = [];
        $accessCount = 0;
        $firstPropertyName = null;
        $index = $startIndex;

        if ($startToken->isGivenKind(\T_VARIABLE)) {
            $receiver = $startToken->content;
            $index = $tokens->getNextMeaningfulToken($index);
        } elseif ($startToken->isGivenKind([\T_STRING, \T_NS_SEPARATOR, \T_STATIC])) {
            $receiver = '';

            while ($tokens[$index]->isGivenKind([\T_STRING, \T_NS_SEPARATOR, \T_STATIC])) {
                $receiver .= $tokens[$index]->content;
                $index = $tokens->getNextMeaningfulToken($index);
            }

            if ($tokens[$index]->equals('(')) {
                $callNames[] = $receiver;
                $receiver = null;
                $index = $tokens->getNextMeaningfulToken($tokens->findBlockEnd(Tokens::BLOCK_TYPE_PARENTHESIS, $index));
            } elseif (!$tokens[$index]->isGivenKind(\T_DOUBLE_COLON)) {
                return null;
            }
        } else {
            return null;
        }

        while (true) {
            $token = $tokens[$index];

            if ($token->isGivenKind([\T_OBJECT_OPERATOR, FCT::T_NULLSAFE_OBJECT_OPERATOR, \T_DOUBLE_COLON])) {
                $nameIndex = $tokens->getNextMeaningfulToken($index);
                $nextIndex = $tokens->getNextMeaningfulToken($nameIndex);

                if (!$tokens[$nameIndex]->isGivenKind([\T_STRING, \T_VARIABLE, \T_CLASS])) {
                    return null;
                }

                if ($tokens[$nextIndex]->equals('(')) {
                    $callNames[] = $tokens[$nameIndex]->content;
                    $index = $tokens->getNextMeaningfulToken($tokens->findBlockEnd(Tokens::BLOCK_TYPE_PARENTHESIS, $nextIndex));

                    continue;
                }

                if (0 === $accessCount && [] === $callNames && $tokens[$nameIndex]->isGivenKind(\T_STRING)) {
                    $firstPropertyName = $tokens[$nameIndex]->content;
                }

                ++$accessCount;
                $index = $nextIndex;

                continue;
            }

            if ($token->equals('[') || $token->isGivenKind(CT::T_ARRAY_INDEX_BRACE_OPEN)) {
                ++$accessCount;
                $index = $tokens->getNextMeaningfulToken($this->skipBlock($tokens, $index));

                continue;
            }

            break;
        }

        $token = $tokens[$index];

        if ($token->equals('=')) {
            if (0 !== $accessCount) {
                return self::KIND_ASSIGNMENT;
            }

            return isset($firstAppearances[$startIndex]) ? self::KIND_INITIALIZATION : self::KIND_REASSIGNMENT;
        }

        if ($token->isGivenKind(self::COMPOUND_ASSIGNMENT_KINDS)) {
            return self::KIND_ASSIGNMENT;
        }

        if ($index !== $endIndex || [] === $callNames) {
            return null;
        }

        return self::KIND_INVOCATION.':'.$this->resolveTarget($receiver, $firstPropertyName);
    }

    /**
     * Returns the target of an invocation: the variable the call chain starts from, or the class of a static call.
     * `$this`, `self`, `static` and `parent` are one target, the object itself, except that `$this->foo->bar()`
     * targets `$this->foo`. Function calls share one empty target.
     */
    private function resolveTarget(?string $receiver, ?string $firstPropertyName): string
    {
        if (null === $receiver) {
            return '';
        }

        if ('$this' === $receiver || \in_array(strtolower($receiver), ['self', 'static', 'parent'], true)) {
            return null !== $firstPropertyName && '$this' === $receiver ? '$this->'.$firstPropertyName : '$this';
        }

        if ('$' === $receiver[0]) {
            return $receiver;
        }

        return strtolower(ltrim($receiver, '\\'));
    }

    private function ensureBlankLine(Tokens $tokens, int $previousStatementEndIndex, int $statementStartIndex): void
    {
        $firstLineBreakIndex = null;

        for ($index = $previousStatementEndIndex + 1; $index < $statementStartIndex; ++$index) {
            if (!$tokens[$index]->isWhitespace()) {
                continue;
            }

            $lineBreakCount = substr_count($tokens[$index]->content, "\n");

            if ($lineBreakCount > 1) {
                return;
            }

            if (1 === $lineBreakCount && null === $firstLineBreakIndex) {
                $firstLineBreakIndex = $index;
            }
        }

        if (null === $firstLineBreakIndex) {
            return;
        }

        $tokens[$firstLineBreakIndex] = new Token([
            \T_WHITESPACE,
            $this->whitespacesConfig->getLineEnding().ltrim($tokens[$firstLineBreakIndex]->content, " \t"),
        ]);
    }
}
