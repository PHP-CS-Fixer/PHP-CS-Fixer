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
final class PHPUnit12x0MigrationRiskySet extends AbstractMigrationSetDefinition
{
    public function getRules(): array
    {
        return [
            '@PHPUnit11x0Migration:risky' => true,
            'php_unit_attributes' => true, // default config: ['keep_annotations' => false], // Attributes were introduced in PHPUnit 10, while annotations were still supported and deprecated in PHPUnit 11; PHPUnit 12 drops support for annotations; Potentially, annotations could be dropped earlier, yet that can cause harm for multi-PHPUnit setups; ref https://phpunit.de/announcements/phpunit-12.html#metadata
        ];
    }
}
