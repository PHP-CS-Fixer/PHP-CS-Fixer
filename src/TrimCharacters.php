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

namespace PhpCsFixer;

/**
 * PHP 8.6 added form feed to the default character list of trim(), ltrim() and rtrim().
 *
 * @internal
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
final class TrimCharacters
{
    public const PRE_8_6_DEFAULT = " \t\n\r\0\v";

    // Keep the native behaviour where changing it could affect generated code.
    public const RUNTIME_DEFAULT = \PHP_VERSION_ID >= 8_06_00 ? self::PRE_8_6_DEFAULT."\f" : self::PRE_8_6_DEFAULT;
}
