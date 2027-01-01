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

namespace PhpCsFixer\RuleSet\Sets;

use PhpCsFixer\RuleSet\AbstractMigrationSetDefinition;

/**
 * @internal
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class PHPUnit10x0MigrationRiskySet extends AbstractMigrationSetDefinition
{
    public function getRules(): array
    {
        return [
            '@PHPUnit9x1Migration:risky' => true,

            'php_unit_attributes' => ['keep_annotations' => true], // Attributes are introduced in PHPUnit 10, while annotations are still supported; ref https://phpunit.de/announcements/phpunit-10.html#metadata
            'php_unit_data_provider_static' => ['force' => true],
        ];
    }
}
