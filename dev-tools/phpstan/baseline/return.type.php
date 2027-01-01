<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Method PhpCsFixer\\Fixer\\ClassNotation\\NoPhp4ConstructorFixer::findFunction() should return array{nameIndex: int, startIndex: int, endIndex: int, bodyIndex: int, modifiers: list<int>}|null but returns array{nameIndex: int<0, max>, startIndex: int, endIndex: int|null, bodyIndex: int|null, modifiers: array<int, int>}.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Fixer/ClassNotation/NoPhp4ConstructorFixer.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method PhpCsFixer\\Fixer\\ClassNotation\\OrderedClassElementsFixer::getElements() should return list<array{start: int, visibility: string, abstract: bool, static: bool, readonly: bool, type: string, name: string, end: int}> but returns list<array{start: int, visibility: non-empty-string, abstract: bool, static: bool, readonly: bool, type: string, name?: string, end: int}|array{start: int, visibility: non-empty-string, abstract: bool, static: bool, readonly: bool}>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Fixer/ClassNotation/OrderedClassElementsFixer.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method PhpCsFixer\\Fixer\\ClassNotation\\OrderedTypesFixer::runTypesThroughSortingAlgorithm() should return list<list<string>>|list<string> but returns list<list<string>|string>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Fixer/ClassNotation/OrderedTypesFixer.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method PhpCsFixer\\Fixer\\FunctionNotation\\ImplodeCallFixer::getArgumentIndices() should return array<int, int> but returns array<int|string, int|null>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Fixer/FunctionNotation/ImplodeCallFixer.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Anonymous function should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Fixer/Phpdoc/NoSuperfluousPhpdocTagsFixer.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method PhpCsFixer\\Fixer\\Phpdoc\\PhpdocAlignFixer::getMatches() should return array{indent: string|null, tag: string|null, hint: string, var: string|null, static: string, desc?: string|null}|null but returns non-empty-array<string>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Fixer/Phpdoc/PhpdocAlignFixer.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method PhpCsFixer\\Preg::split() should return list<array{string, int<0, max>}>|list<string> but returns list<array{string, int<0, max>}|string>.',
    'count' => 2,
    'path' => __DIR__ . '/../../../src/Preg.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method PhpCsFixer\\Tokenizer\\Tokens::findGivenKind() should return array<int, array<int<0, max>, PhpCsFixer\\Tokenizer\\Token>>|array<int<0, max>, PhpCsFixer\\Tokenizer\\Token> but returns non-empty-array<int, array<int, PhpCsFixer\\Tokenizer\\Token>>|array<int, PhpCsFixer\\Tokenizer\\Token>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Tokenizer/Tokens.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
