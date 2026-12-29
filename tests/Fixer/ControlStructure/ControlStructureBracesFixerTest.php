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

namespace PhpCsFixer\Tests\Fixer\ControlStructure;

use PhpCsFixer\Fixer\ControlStructure\ControlStructureBracesFixer;
use PhpCsFixer\Tests\Test\AbstractFixerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Fixer\ControlStructure\ControlStructureBracesFixer
 *
 * @extends AbstractFixerTestCase<\PhpCsFixer\Fixer\ControlStructure\ControlStructureBracesFixer>
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(ControlStructureBracesFixer::class)]
final class ControlStructureBracesFixerTest extends AbstractFixerTestCase
{
    /**
     * @dataProvider provideFixCases
     */
    #[DataProvider('provideFixCases')]
    public function testFix(string $expected, ?string $input = null): void
    {
        $this->doTest($expected, $input);
    }

    /**
     * @return iterable<string, array{0: string, 1?: string}>
     */
    public static function provideFixCases(): iterable
    {
        yield 'else with a body starting with a parenthesis' => [
            '<?php if ($a) { b(); } else { (c() && d()) || e(); }',
            '<?php if ($a) { b(); } else (c() && d()) || e();',
        ];

        yield 'nested bracesless control structures with such an else' => [
            "<?php\nif (is_array(\$d)) {\n    foreach (\$d as \$x) {\n        (f(\$x) && g(\$x)) || h(\$x); } }\nelse {\n    (f(\$d) && g(\$d)) || h(\$d); }\n",
            "<?php\nif (is_array(\$d))\n    foreach (\$d as \$x)\n        (f(\$x) && g(\$x)) || h(\$x);\nelse\n    (f(\$d) && g(\$d)) || h(\$d);\n",
        ];

        yield 'do with a body starting with a parenthesis' => [
            '<?php do { (a() && b()) || c(); } while ($x);',
            '<?php do (a() && b()) || c(); while ($x);',
        ];

        yield 'if' => [
            '<?php if ($foo) { foo(); }',
            '<?php if ($foo) foo();',
        ];

        yield 'else' => [
            '<?php
                if ($foo) { foo(); }
                else { bar(); }',
            '<?php
                if ($foo) { foo(); }
                else bar();',
        ];

        yield 'elseif' => [
            '<?php
                if ($foo) { foo(); }
                elseif ($bar) { bar(); }',
            '<?php
                if ($foo) { foo(); }
                elseif ($bar) bar();',
        ];

        yield 'else if' => [
            '<?php
                if ($foo) { foo(); }
                else if ($bar) { bar(); }',
            '<?php
                if ($foo) { foo(); }
                else if ($bar) bar();',
        ];

        yield 'for' => [
            '<?php for (;;) { foo(); }',
            '<?php for (;;) foo();',
        ];

        yield 'foreach' => [
            '<?php foreach ($foo as $bar) { foo(); }',
            '<?php foreach ($foo as $bar) foo();',
        ];

        yield 'while' => [
            '<?php while ($foo) { foo(); }',
            '<?php while ($foo) foo();',
        ];

        yield 'do while' => [
            '<?php
                do { foo(); }
                while ($foo);',
            '<?php
                do foo();
                while ($foo);',
        ];

        yield 'empty if' => [
            '<?php if ($foo);',
        ];

        yield 'empty else' => [
            '<?php
                if ($foo) { foo(); }
                else;',
        ];

        yield 'empty elseif' => [
            '<?php
                if ($foo) { foo(); }
                elseif ($bar);',
        ];

        yield 'empty else if' => [
            '<?php
                if ($foo) { foo(); }
                else if ($bar);',
        ];

        yield 'empty for' => [
            '<?php for (;;);',
        ];

        yield 'empty foreach' => [
            '<?php foreach ($foo as $bar);',
        ];

        yield 'empty while' => [
            '<?php while ($foo);',
        ];

        yield 'empty do while' => [
            '<?php do; while ($foo);',
        ];

        yield 'nested if using alternative syntax' => [
            '<?php if ($foo) { if ($bar): ?> foo <?php endif; } ?>',
            '<?php if ($foo) if ($bar): ?> foo <?php endif; ?>',
        ];

        yield 'nested for using alternative syntax' => [
            '<?php if ($foo) { for (;;): ?> foo <?php endfor; } ?>',
            '<?php if ($foo) for (;;): ?> foo <?php endfor; ?>',
        ];

        yield 'nested foreach using alternative syntax' => [
            '<?php if ($foo) { foreach ($foo as $bar): ?> foo <?php endforeach; } ?>',
            '<?php if ($foo) foreach ($foo as $bar): ?> foo <?php endforeach; ?>',
        ];

        yield 'nested while using alternative syntax' => [
            '<?php if ($foo) { while ($foo): ?> foo <?php endwhile; } ?>',
            '<?php if ($foo) while ($foo): ?> foo <?php endwhile; ?>',
        ];

        yield 'nested switch using alternative syntax' => [
            '<?php if ($foo) { switch ($foo): case 1: ?> foo <?php endswitch; } ?>',
            '<?php if ($foo) switch ($foo): case 1: ?> foo <?php endswitch; ?>',
        ];

        yield 'declare followed by closing tag' => [
            '<?php declare(strict_types=1) ?>',
        ];

        yield 'if with do-while inside' => [
            '<?php if ($a) { do { foo(); } while ($b); }',
            '<?php if ($a) do foo(); while ($b);',
        ];

        yield 'if with try-catch-finally inside' => [
            '<?php if ($a) { try { foo(); } catch (\Exception $e) { bar(); } finally { baz(); } }',
            '<?php if ($a) try { foo(); } catch (\Exception $e) { bar(); } finally { baz(); }',
        ];

        yield 'if with lambda function inside' => [
            '<?php if ($a) { $f = function () { return 1; }; }',
            '<?php if ($a) $f = function () { return 1; };',
        ];

        yield 'if with echo having closing tag and no semicolon' => [
            '<?php if ($a) { echo 1; } ?>',
            '<?php if ($a) echo 1 ?>',
        ];

        yield 'if with echo having comment, closing tag and no semicolon' => [
            '<?php if ($a) { echo 1; } // foo ?>',
            '<?php if ($a) echo 1 // foo ?>',
        ];

        yield 'if with lambda function having closing tag and no semicolon' => [
            '<?php if ($a) { $f = function () { return 1; }; } ?>',
            '<?php if ($a) $f = function () { return 1; } ?>',
        ];

        yield 'if, elseif and else having closing tag and no semicolon' => [
            <<<'PHP'
                <?php if ($a) { echo 1 ?>
                <?php } elseif ($b) { foreach ($c as $d) { echo $d ?>
                <?php } } else { echo 3; } ?>
                <?php if ($e) { echo 4; } ?>
                PHP,
            <<<'PHP'
                <?php if ($a) echo 1 ?>
                <?php elseif ($b) foreach ($c as $d) echo $d ?>
                <?php else echo 3 ?>
                <?php if ($e) echo 4 ?>
                PHP,
        ];

        yield 'if and else having closing tag and no semicolon, with else being indented' => [
            <<<'PHP'
                <?php if ($a) { echo 1 ?>
                <?php
                    } else { echo 2; }
                PHP,
            <<<'PHP'
                <?php if ($a) echo 1 ?>
                <?php
                    else echo 2;
                PHP,
        ];

        yield 'if in alternative syntax with foreach having closing tag and no semicolon before elseif and else' => [
            <<<'PHP'
                <?php
                if ($a):
                    foreach ($b as $c) { echo 1; } ?>
                <?php
                elseif ($d):
                    foreach ($b as $c) { echo 2; } ?>
                <?php
                else:
                    echo 3;
                endif;
                PHP,
            <<<'PHP'
                <?php
                if ($a):
                    foreach ($b as $c) echo 1 ?>
                <?php
                elseif ($d):
                    foreach ($b as $c) echo 2 ?>
                <?php
                else:
                    echo 3;
                endif;
                PHP,
        ];

        yield 'foreach with if, elseif and else in alternative syntax inside' => [
            '<?php foreach ($a as $b) { if ($b): foo(); elseif ($c): bar(); else: baz(); endif; } qux();',
            '<?php foreach ($a as $b) if ($b): foo(); elseif ($c): bar(); else: baz(); endif; qux();',
        ];

        yield 'if with do-while inside, followed by while' => [
            '<?php if ($a) { do { foo(); } while ($b); } while ($c) { bar(); }',
            '<?php if ($a) do foo(); while ($b); while ($c) bar();',
        ];
    }
}
