<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Acme;

declare(ticks=1);

function makeHandler($id)
{
    return static function () use ($id) {
        return 1;
    };
}

final class FinalClass
{
    final function finalMethod(){}
}
