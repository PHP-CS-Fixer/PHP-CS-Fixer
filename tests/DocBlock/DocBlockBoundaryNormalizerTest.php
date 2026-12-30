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

namespace PhpCsFixer\Tests\DocBlock;

use PhpCsFixer\DocBlock\DocBlockBoundaryNormalizer;
use PhpCsFixer\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 *
 * @covers \PhpCsFixer\DocBlock\DocBlockBoundaryNormalizer
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(DocBlockBoundaryNormalizer::class)]
final class DocBlockBoundaryNormalizerTest extends TestCase
{
    /**
     * @dataProvider provideNormalizeCases
     */
    #[DataProvider('provideNormalizeCases')]
    public function testNormalize(string $expected, string $input): void
    {
        self::assertSame($expected, DocBlockBoundaryNormalizer::normalize($input, '    ', "\n")->getContent());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideNormalizeCases(): iterable
    {
        yield 'empty content' => ['', ''];

        yield 'single line' => ['/** @return int */', '/** @return int */'];

        yield 'both boundaries' => [
            "/**\n     * @return array<string, mixed>\n     * @throws RuntimeException\n     */",
            "/** @return array<string, mixed>\n     * @throws RuntimeException */",
        ];

        yield 'opening boundary' => [
            "/**\n     * @return array<string, mixed>\n     */",
            "/** @return array<string, mixed>\n     */",
        ];

        yield 'closing boundary' => [
            "/**\n     * @return array<string, mixed>\n     */",
            "/**\n     * @return array<string, mixed> */",
        ];

        yield 'closing boundary on annotation continuation' => [
            "/**\n     * @throws RuntimeException\n     * description\n     */",
            "/**\n     * @throws RuntimeException\n     * description */",
        ];

        yield 'closing boundary on multiline type' => [
            "/**\n     * @return array{\n     *     key: string,\n     * }\n     */",
            "/**\n     * @return array{\n     *     key: string,\n     * } */",
        ];

        yield 'description without annotations' => [
            "/**\n     * Description\n     * continued\n     */",
            "/** Description\n     * continued */",
        ];

        yield 'standalone boundaries' => [
            "/**\n     * @return array<string, mixed>\n     */",
            "/**\n     * @return array<string, mixed>\n     */",
        ];
    }
}
