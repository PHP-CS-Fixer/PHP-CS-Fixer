<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Unused PhpCsFixer\\Tokenizer\\Token::getId',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Tokenizer/Token.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Unused PhpCsFixer\\ToolInfoInterface::getComposerVersion',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/ToolInfoInterface.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Unused PhpCsFixer\\UnsupportedPhpVersionAllowedConfigInterface::setUnsupportedPhpVersionAllowed',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/UnsupportedPhpVersionAllowedConfigInterface.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
