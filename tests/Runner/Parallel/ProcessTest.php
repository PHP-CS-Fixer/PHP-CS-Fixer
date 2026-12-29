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

namespace PhpCsFixer\Tests\Runner\Parallel;

use PhpCsFixer\Runner\Parallel\ParallelisationException;
use PhpCsFixer\Runner\Parallel\Process;
use PhpCsFixer\Runner\Parallel\ProcessUtils;
use PhpCsFixer\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use React\EventLoop\StreamSelectLoop;
use Symfony\Component\Process\PhpExecutableFinder;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Runner\Parallel\Process
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(Process::class)]
final class ProcessTest extends TestCase
{
    public function testRequestCantBeInvokedBeforeStart(): void
    {
        self::expectException(ParallelisationException::class);

        $process = new Process('php -v', new StreamSelectLoop(), 123);
        $process->request([]);
    }

    public function testQuitTerminatesWorkerThatIsNotConnected(): void
    {
        $phpBinary = (new PhpExecutableFinder())->find(false);
        self::assertIsString($phpBinary);

        $loop = new StreamSelectLoop();
        $exited = false;

        $process = new Process(
            \sprintf('%s -r %s', ProcessUtils::escapeArgument($phpBinary), ProcessUtils::escapeArgument('sleep(5);')),
            $loop,
            123,
        );
        $process->start(
            static function (): void {},
            static function (): void {},
            static function () use ($loop, &$exited): void {
                $exited = true;
                $loop->stop();
            },
        );
        $process->quit();

        $loop->addTimer(3, static function () use ($loop): void {
            $loop->stop();
        });
        $loop->run();

        self::assertTrue($exited);
    }
}
