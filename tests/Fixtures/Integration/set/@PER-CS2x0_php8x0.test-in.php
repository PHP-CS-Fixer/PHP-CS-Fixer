<?php

function parametersMultilineWithoutComma(
    $x,
    $y
) {}

parametersMultilineWithoutComma(x   :   3, y   : 4);

$matchMultilineWithoutComma = match ($a) {
    1 => 0,
    2 => 1
};
#[SingleLineAttribute(1, 2,)]
class SingleLineAttributeClass {}

$closureUseMultilineWithoutComma = function () use (
    $x,
    $y
) {};
