<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Unused PhpCsFixer\\Tokenizer\\Token::getId',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Tokenizer/Token.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
