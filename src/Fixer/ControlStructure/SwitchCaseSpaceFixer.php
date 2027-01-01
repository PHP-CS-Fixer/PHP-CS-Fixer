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

namespace PhpCsFixer\Fixer\ControlStructure;

use PhpCsFixer\AbstractProxyFixer;
use PhpCsFixer\Fixer\DeprecatedFixerInterface;
use PhpCsFixer\Fixer\Whitespace\ColonSpaceFixer;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;

/**
 * Fixer for rules defined in PSR2 ¶5.2.
 *
 * @deprecated in favour of ColonSpaceFixer
 *
 * @author Sullivan Senechal <soullivaneuh@gmail.com>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class SwitchCaseSpaceFixer extends AbstractProxyFixer implements DeprecatedFixerInterface
{
    private ColonSpaceFixer $colonSpaceFixer;

    public function __construct()
    {
        $this->colonSpaceFixer = new ColonSpaceFixer();
        $this->colonSpaceFixer->configure([
            'space_before_named_argument' => 'ignore',
            'space_before_return_type' => 'ignore',
        ]);

        parent::__construct();
    }

    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'Removes extra spaces between colon and case value.',
            [
                new CodeSample(
                    <<<'PHP'
                        <?php
                            switch($a) {
                                case 1   :
                                    break;
                                default     :
                                    return 2;
                            }

                        PHP,
                ),
            ],
        );
    }

    public function getPriority(): int
    {
        return 0;
    }

    public function getSuccessorsNames(): array
    {
        return [
            $this->colonSpaceFixer->getName(),
        ];
    }

    protected function createProxyFixers(): array
    {
        return [
            $this->colonSpaceFixer,
        ];
    }
}
