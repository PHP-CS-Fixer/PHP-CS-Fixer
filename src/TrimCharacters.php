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
    /** Use when a form feed is part of the input, e.g. a file name or comment. */
    public const PRESERVE_FORM_FEED = " \t\n\r\0\v";

    public const DEFAULT = self::PRESERVE_FORM_FEED."\f";

    private function __construct() {}
}
