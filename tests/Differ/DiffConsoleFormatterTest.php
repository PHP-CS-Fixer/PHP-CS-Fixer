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

namespace PhpCsFixer\Tests\Differ;

use PhpCsFixer\Differ\DiffConsoleFormatter;
use PhpCsFixer\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Formatter\OutputFormatter;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Differ\DiffConsoleFormatter
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(DiffConsoleFormatter::class)]
final class DiffConsoleFormatterTest extends TestCase
{
    /**
     * @dataProvider provideDiffConsoleFormatterCases
     */
    #[DataProvider('provideDiffConsoleFormatterCases')]
    public function testDiffConsoleFormatter(string $expected, bool $isDecoratedOutput, string $template, string $diff, string $lineTemplate): void
    {
        $diffFormatter = new DiffConsoleFormatter($isDecoratedOutput, $template);

        self::assertSame(
            str_replace(\PHP_EOL, "\n", $expected),
            str_replace(\PHP_EOL, "\n", $diffFormatter->format($diff, $lineTemplate)),
        );
    }

    /**
     * @return iterable<int, array{string, bool, string, string, string}>
     */
    public static function provideDiffConsoleFormatterCases(): iterable
    {
        yield [
            \sprintf(
                '<comment>   ---------- begin diff ----------</comment>
   '.'
   <fg=cyan>%s</fg=cyan>
    no change
   <fg=red>%s</fg=red>
   <fg=green>%s</fg=green>
   <fg=green>%s</fg=green>
   '.'
<comment>   ----------- end diff -----------</comment>',
                OutputFormatter::escape('@@ -12,51 +12,151 @@'),
                OutputFormatter::escape('-/**\\'),
                OutputFormatter::escape('+/*\\'),
                OutputFormatter::escape('+A'),
            ),
            true,
            \sprintf(
                '<comment>   ---------- begin diff ----------</comment>%s%%s%s<comment>   ----------- end diff -----------</comment>',
                \PHP_EOL,
                \PHP_EOL,
            ),
            '
@@ -12,51 +12,151 @@
 no change
-/**\
+/*\
+A
',
            '   %s',
        ];

        yield [
            '[start]
| '.'
| @@ -12,51 +12,151 @@
|  no change
|  '.'
| -/**\
| +/*\
| +A
| '.'
[end]',
            false,
            \sprintf('[start]%s%%s%s[end]', \PHP_EOL, \PHP_EOL),
            '
@@ -12,51 +12,151 @@
 no change
 '.'
-/**\
+/*\
+A
',
            '| %s',
        ];

        yield [
            (string) mb_convert_encoding("<fg=red>--- Original</fg=red>\n<fg=green>+ausgefüllt</fg=green>", 'ISO-8859-1'),
            true,
            '%s',
            (string) mb_convert_encoding("--- Original\n+ausgefüllt", 'ISO-8859-1'),
            '%s',
        ];

        yield [
            (string) mb_convert_encoding("<fg=red>--- Original</fg=red>\n<fg=green>+++ New</fg=green>\n<fg=cyan>@@ @@</fg=cyan>\n<fg=red>-ausgefüllt</fg=red>", 'ISO-8859-1'),
            true,
            '%s',
            (string) mb_convert_encoding("--- Original\n+++ New\n@@ @@\n-ausgefüllt", 'ISO-8859-1'),
            '%s',
        ];

        yield [
            (string) mb_convert_encoding("--- Original\n+++ New\n@@ @@\n-ausgefüllt", 'ISO-8859-1'),
            false,
            '%s',
            (string) mb_convert_encoding("--- Original\n+++ New\n@@ @@\n-ausgefüllt", 'ISO-8859-1'),
            '%s',
        ];

        // colour sequences (CSI)
        yield [
            '<fg=green>+hello \x1B[31mworld\x1B[0m</fg=green>',
            true,
            '%s',
            "+hello \x1B[31mworld\x1B[0m",
            '%s',
        ];

        // colour sequences (CSI) without decoration
        yield [
            '+hello \x1B[31mworld\x1B[0m',
            false,
            '%s',
            "+hello \x1B[31mworld\x1B[0m",
            '%s',
        ];

        // window title (OSC terminated by BEL)
        yield [
            '<fg=red>-evil \x1B]0;PWNED\x07line</fg=red>',
            true,
            '%s',
            "-evil \x1B]0;PWNED\x07line",
            '%s',
        ];

        // hyperlink (OSC terminated by ST)
        yield [
            '<fg=green>+foo \x1B]8;;https://example.com\x1B\bar</fg=green>',
            true,
            '%s',
            "+foo \x1B]8;;https://example.com\x1B\\bar",
            '%s',
        ];

        // reverse index (two-byte escape) on a context line
        yield [
            ' context \x1BMline',
            true,
            '%s',
            " context \x1BMline",
            '%s',
        ];

        // erased display and moved cursor on a hunk header
        yield [
            '<fg=cyan>@@ -1 +1 @@ \x1B[2J\x1B[999;999H</fg=cyan>',
            true,
            '%s',
            "@@ -1 +1 @@ \x1B[2J\x1B[999;999H",
            '%s',
        ];

        // backspaces hiding preceding text
        yield [
            '<fg=green>+// abc\x08\x08\x08XYZ</fg=green>',
            true,
            '%s',
            "+// abc\x08\x08\x08XYZ",
            '%s',
        ];

        // NUL, unit separator and DEL
        yield [
            '+\x00\x1F\x7F',
            false,
            '%s',
            "+\x00\x1F\x7F",
            '%s',
        ];

        // single-character CSI (U+009B) next to other multibyte characters
        yield [
            '+ausgefüllt \xC2\x9B31mÀ',
            false,
            '%s',
            "+ausgefüllt \u{9B}31mÀ",
            '%s',
        ];

        // single-byte CSI in a line that is not valid UTF-8
        yield [
            (string) mb_convert_encoding('+ausgefüllt \x9B31m', 'ISO-8859-1'),
            false,
            '%s',
            (string) mb_convert_encoding("+ausgefüllt \u{9B}31m", 'ISO-8859-1'),
            '%s',
        ];

        // tabs are kept
        yield [
            "+\tfoo\tbar",
            false,
            '%s',
            "+\tfoo\tbar",
            '%s',
        ];

        // carriage returns of CRLF line endings are not shown
        yield [
            "-foo\n+bar",
            false,
            '%s',
            "-foo\r\n+bar",
            '%s',
        ];
    }
}
