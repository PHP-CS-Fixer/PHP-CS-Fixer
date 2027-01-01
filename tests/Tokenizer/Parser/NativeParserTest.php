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

namespace PhpCsFixer\Tests\Tokenizer\Parser;

use PhpCsFixer\Tests\TestCase;
use PhpCsFixer\Tokenizer\Parser\NativeParser;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Tokenizer\Parser\NativeParser
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(NativeParser::class)]
final class NativeParserTest extends TestCase
{
    public function testParseReturnsNativeTokensAndRestoresErrorHandler(): void
    {
        $handler = static fn (): bool => false;
        set_error_handler($handler);

        try {
            $code = '<?php echo 42;';
            self::assertSame(token_get_all($code, \TOKEN_PARSE), NativeParser::parse($code));
            $restored = set_error_handler(static fn (): bool => false);
            restore_error_handler();
            self::assertSame($handler, $restored);
        } finally {
            restore_error_handler();
        }
    }

    public function testTokenizationErrorHandlerOnlySuppressesDeprecations(): void
    {
        $messages = [];
        set_error_handler(static function (int $type, string $message) use (&$messages): bool {
            $messages[] = [$type, $message];

            return \E_NOTICE === $type;
        });

        try {
            // Diagnostics raised by the parser differ across supported PHP versions.
            \Closure::bind(static function (): void {
                NativeParser::installTokenizationErrorHandler();
            }, null, NativeParser::class)();
            $handler = set_error_handler(static fn (): bool => false);
            restore_error_handler();

            try {
                self::assertNotNull($handler);
                self::assertTrue($handler(\E_DEPRECATED, 'deprecated syntax', __FILE__, __LINE__));
                self::assertFalse($handler(\E_WARNING, 'other warning', __FILE__, __LINE__));
                self::assertTrue($handler(\E_NOTICE, 'handled notice', __FILE__, __LINE__));
                self::assertSame([[\E_WARNING, 'other warning'], [\E_NOTICE, 'handled notice']], $messages);
            } finally {
                restore_error_handler();
            }
        } finally {
            restore_error_handler();
        }
    }

    public function testTokenizationRestoresErrorHandlerAfterParseError(): void
    {
        $handler = static fn (): bool => false;
        set_error_handler($handler);

        try {
            try {
                NativeParser::parse('<?php if (');
                self::fail('Expected a parse error.');
            } catch (\ParseError $e) {
                $restored = set_error_handler(static fn (): bool => false);
                restore_error_handler();
                self::assertSame($handler, $restored);
            }
        } finally {
            restore_error_handler();
        }
    }
}
