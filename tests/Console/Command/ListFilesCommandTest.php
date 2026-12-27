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

namespace PhpCsFixer\Tests\Console\Command;

use PhpCsFixer\Console\Application;
use PhpCsFixer\Console\Command\ListFilesCommand;
use PhpCsFixer\Tests\Test\TestCaseUtils;
use PhpCsFixer\Tests\TestCase;
use PhpCsFixer\ToolInfo;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;

/**
 * @internal
 *
 * @covers \PhpCsFixer\Console\Command\ListFilesCommand
 *
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise.
 */
#[CoversClass(ListFilesCommand::class)]
final class ListFilesCommandTest extends TestCase
{
    private static ?Filesystem $filesystem;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        self::$filesystem = new Filesystem();
    }

    public static function tearDownAfterClass(): void
    {
        self::$filesystem = null;

        parent::tearDownAfterClass();
    }

    public function testListWithConfig(): void
    {
        $commandTester = $this->doTestExecute([
            '--config' => __DIR__.'/../../Fixtures/ListFilesTest/.php-cs-fixer.php',
        ]);

        $expectedPath = './tests/Fixtures/ListFilesTest/needs-fixing/needs-fixing.php';
        // make the test also work on Windows
        $expectedPath = str_replace('/', \DIRECTORY_SEPARATOR, $expectedPath);

        self::assertSame(0, $commandTester->getStatusCode());
        self::assertSame(escapeshellarg($expectedPath).\PHP_EOL, $commandTester->getDisplay());
    }

    /**
     * @requires OS Linux|Darwin
     *
     * Skip test on Windows as `getcwd()` includes the drive letter with a colon `:` which is illegal in filenames.
     */
    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testListFilesDoesNotCorruptListWithGetcwdInName(): void
    {
        $tmpDir = TestCaseUtils::createTemporaryDirectory();

        try {
            $configFile = $tmpDir.'/.php-cs-fixer.php';
            self::$filesystem->dumpFile(
                $configFile,
                <<<'PHP'
                    <?php

                    return (new PhpCsFixer\Config())
                        ->setFinder((new PhpCsFixer\Finder())->ignoreDotFiles(false)->in([__DIR__.'/using-getcwd']))
                    ;

                    PHP,
            );

            $tmpFile = $tmpDir.'/using-getcwd/'.ltrim((string) getcwd(), '/').'-out.php';
            self::$filesystem->dumpFile($tmpFile, '<?php function a() {  }');

            $tmpFile = realpath($tmpFile);
            self::assertIsString($tmpFile);
            self::assertFileExists($tmpFile);

            $commandTester = $this->doTestExecute([
                '--config' => $configFile,
            ]);
            $expectedPath = str_replace('/', \DIRECTORY_SEPARATOR, './'.Path::makeRelative($tmpFile, (string) getcwd()));
            self::assertSame(0, $commandTester->getStatusCode());
            self::assertSame(escapeshellarg($expectedPath).\PHP_EOL, $commandTester->getDisplay());
        } finally {
            self::$filesystem->remove($tmpDir);
        }
    }

    /**
     * @param array<string, bool|string> $arguments
     */
    private function doTestExecute(array $arguments): CommandTester
    {
        $application = new Application();
        $application->add(new ListFilesCommand(new ToolInfo()));

        $command = $application->find('list-files');
        $commandTester = new CommandTester($command);

        $commandTester->execute($arguments);

        return $commandTester;
    }
}
