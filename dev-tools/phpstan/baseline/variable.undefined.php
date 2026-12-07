<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Variable $isParallel might not be defined.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Console/Command/FixCommand.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
