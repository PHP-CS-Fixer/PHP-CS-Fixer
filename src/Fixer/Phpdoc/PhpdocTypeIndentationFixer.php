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

namespace PhpCsFixer\Fixer\Phpdoc;

use PhpCsFixer\AbstractFixer;
use PhpCsFixer\Fixer\WhitespacesAwareFixerInterface;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Preg;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;

/**
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class PhpdocTypeIndentationFixer extends AbstractFixer implements WhitespacesAwareFixerInterface
{
    private const OPENING_BRACKETS = [
        '(' => ')',
        '<' => '>',
        '{' => '}',
    ];

    private const CLOSING_BRACKETS = [
        ')' => '(',
        '>' => '<',
        '}' => '{',
    ];

    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'A PHPDoc type that spans multiple lines must be indented by one level for each line that opens a bracket which is not yet closed.',
            [
                new CodeSample(
                    <<<'PHP'
                        <?php
                        /**
                         * @return array{
                         *  foo: array{
                         *  bar: int,
                         *  },
                         *  baz: string,
                         * }
                         */
                        function foo() {}

                        PHP,
                ),
                new CodeSample(
                    <<<'PHP'
                        <?php
                        /**
                         * @phpstan-type Configuration array{
                         *         syntax?: 'long'|'short',
                         *     }
                         */
                        final class Foo {}

                        PHP,
                ),
            ],
            'Lines are neither joined nor split. Only types of annotations that support types are changed.',
        );
    }

    /**
     * {@inheritdoc}
     *
     * Must run before PhpdocAlignFixer.
     * Must run after AlignMultilineCommentFixer, CommentToPhpdocFixer, PhpdocIndentFixer, PhpdocScalarFixer, PhpdocToCommentFixer, PhpdocTypesFixer.
     */
    public function getPriority(): int
    {
        return 0;
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isTokenKindFound(\T_DOC_COMMENT);
    }

    protected function applyFix(\SplFileInfo $file, Tokens $tokens): void
    {
        foreach ($tokens as $index => $token) {
            if (!$token->isGivenKind(\T_DOC_COMMENT)) {
                continue;
            }

            $content = $this->fixDocBlock($token->getContent());

            if ($content !== $token->getContent()) {
                $tokens[$index] = new Token([\T_DOC_COMMENT, $content]);
            }
        }
    }

    private function fixDocBlock(string $content): string
    {
        $lines = array_values(Preg::split('/(?<=\n)/', $content, -1, \PREG_SPLIT_NO_EMPTY));
        $fixedLines = [];

        foreach ($lines as $lineIndex => $line) {
            if (isset($fixedLines[$lineIndex])) {
                continue;
            }

            $typeStart = $this->findTypeStart($line);

            if (null === $typeStart) {
                continue;
            }

            $fixedLines = array_replace($fixedLines, $this->fixType($lines, $lineIndex, $typeStart));
        }

        return implode('', array_replace($lines, $fixedLines));
    }

    /**
     * Returns the part of the line that starts with the type of the annotation, or null when the line does not start an annotation that supports types.
     */
    private function findTypeStart(string $line): ?string
    {
        if (!Preg::match('/^\h*(?:\/\*\*|\*)\h*@(?<tag>[a-z][a-z-]*)\h+(?<rest>.*)$/is', $line, $matches)) {
            return null;
        }

        $tag = Preg::replace('/^(?:phpstan|psalm)-/i', '', strtolower($matches['tag']));
        $rest = $matches['rest'];

        if (\in_array($tag, ['type', 'import-type'], true) && Preg::match('/^(?:phpstan|psalm)-/i', $matches['tag'])) {
            return Preg::replace('/^[a-z_\x80-\xff][a-z0-9_\x80-\xff]*\h*(?:=\h*)?/i', '', $rest);
        }

        if ('method' === $tag) {
            return Preg::replace('/^static\h+/i', '', $rest);
        }

        if (!\in_array($tag, [
            'extends',
            'implements',
            'param',
            'param-out',
            'property',
            'property-read',
            'property-write',
            'return',
            'throws',
            'type',
            'var',
        ], true)) {
            return null;
        }

        return $rest;
    }

    /**
     * Returns the fixed continuation lines of the type that starts on the line with the given index, keyed by line index.
     *
     * @param list<string> $lines
     *
     * @return array<int, string>
     */
    private function fixType(array $lines, int $lineIndex, string $typeStart): array
    {
        $openBrackets = [];

        if (!$this->scan($typeStart, 0, $openBrackets)) {
            return [];
        }

        $indentation = $this->whitespacesConfig->getIndent();
        $fixedLines = [];

        for ($index = $lineIndex + 1; [] !== $openBrackets; ++$index) {
            if (!isset($lines[$index])) {
                return [];
            }

            if (!Preg::match('/^(?<prefix>\h*\*)(?!\/)\h*(?<content>.*?)(?<lineEnding>\R?)\z/s', $lines[$index], $matches)) {
                return [];
            }

            $content = $matches['content'];

            if ('' === $content) {
                $fixedLines[$index] = $lines[$index];

                continue;
            }

            $level = null;
            $offset = 0;

            while (Preg::match('/\G\h*([)>}])/', $content, $closingMatches, 0, $offset)) {
                $openBracket = array_pop($openBrackets);

                if (null === $openBracket || self::CLOSING_BRACKETS[$closingMatches[1]] !== $openBracket['bracket']) {
                    return [];
                }

                if (null === $level) {
                    $level = $openBracket['level'];
                }

                $offset += \strlen($closingMatches[0]);
            }

            if (null === $level) {
                $level = end($openBrackets)['level'] + 1;
            }

            if (!$this->scan(substr($content, $offset), $level, $openBrackets)) {
                return [];
            }

            $fixedLines[$index] = $matches['prefix'].' '.str_repeat($indentation, $level).$content.$matches['lineEnding'];
        }

        return $fixedLines;
    }

    /**
     * Updates the open brackets with the brackets of the given part of a type on a line with the given level, and returns false when the brackets do not match.
     *
     * @param list<array{bracket: string, level: int}> $openBrackets
     */
    private function scan(string $content, int $level, array &$openBrackets): bool
    {
        $length = \strlen($content);
        $quote = null;

        for ($position = 0; $position < $length; ++$position) {
            $character = $content[$position];

            if (null !== $quote) {
                if ('\\' === $character) {
                    ++$position;
                } elseif ($quote === $character) {
                    $quote = null;
                }

                continue;
            }

            if ('\'' === $character || '"' === $character) {
                $quote = $character;

                continue;
            }

            if (isset(self::OPENING_BRACKETS[$character])) {
                $openBrackets[] = [
                    'bracket' => $character,
                    'level' => $level,
                ];

                continue;
            }

            if (isset(self::CLOSING_BRACKETS[$character])) {
                $openBracket = array_pop($openBrackets);

                if (null === $openBracket || self::CLOSING_BRACKETS[$character] !== $openBracket['bracket']) {
                    return false;
                }

                continue;
            }

            if ([] === $openBrackets && Preg::match('/^\h++(?![|&:])/', substr($content, $position)) && !Preg::match('/[|&:]\h*$/', substr($content, 0, $position))) {
                return true;
            }
        }

        return true;
    }
}
