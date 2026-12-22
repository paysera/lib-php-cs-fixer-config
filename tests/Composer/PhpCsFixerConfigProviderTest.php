<?php

declare(strict_types=1);

namespace Paysera\PhpCsFixerConfig\Tests\Composer;

use Paysera\PhpCsFixerConfig\Composer\PhpCsFixerConfigProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class PhpCsFixerConfigProviderTest extends TestCase
{
    private const DEFAULTS_DIRECTORY = __DIR__ . '/../../defaults/';
    private const FILE_NAMES = [
        'php-cs-fixer.php',
        'php-cs-fixer-risky.php',
        'php-cs-fixer-safe.php',
    ];

    private string $previousDirectory;
    private string $projectDirectory;

    protected function setUp(): void
    {
        $this->previousDirectory = getcwd();
        $this->projectDirectory = sys_get_temp_dir() . '/' . uniqid('php-cs-fixer-config-', true);
        mkdir($this->projectDirectory, 0700);
        chdir($this->projectDirectory);
        clearstatcache();
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        foreach (self::FILE_NAMES as $fileName) {
            $path = $this->projectDirectory . '/' . $fileName;
            if (is_dir($path)) {
                rmdir($path);
            } elseif (is_file($path)) {
                unlink($path);
            }
        }
        rmdir($this->projectDirectory);
    }

    public function testCopyPhpCsCreatesMissingFiles()
    {
        PhpCsFixerConfigProvider::copyPhpCs();

        foreach (self::FILE_NAMES as $fileName) {
            $this->assertFileEquals(self::DEFAULTS_DIRECTORY . $fileName, $fileName);
        }
    }

    /**
     * @dataProvider copyPhpCsReplacesOnlyOlderFilesDataProvider
     */
    public function testCopyPhpCsReplacesOnlyOlderFiles(string $fileName, int $ageDifference, bool $replaced)
    {
        $defaultFile = self::DEFAULTS_DIRECTORY . $fileName;
        file_put_contents($fileName, 'edited in the project');
        touch($fileName, filemtime($defaultFile) + $ageDifference);

        PhpCsFixerConfigProvider::copyPhpCs();

        $this->assertStringEqualsFile(
            $fileName,
            $replaced ? file_get_contents($defaultFile) : 'edited in the project',
        );
    }

    public function copyPhpCsReplacesOnlyOlderFilesDataProvider(): iterable
    {
        foreach (self::FILE_NAMES as $fileName) {
            yield $fileName . ' older than the default file' => [$fileName, -1, true];
            yield $fileName . ' as old as the default file' => [$fileName, 0, false];
            yield $fileName . ' newer than the default file' => [$fileName, 1, false];
        }
    }

    /**
     * @dataProvider fileNameDataProvider
     */
    public function testCopyPhpCsKeepsModificationTimeOfTheDefaultFile(string $fileName)
    {
        PhpCsFixerConfigProvider::copyPhpCs();

        clearstatcache();
        $this->assertSame(filemtime(self::DEFAULTS_DIRECTORY . $fileName), filemtime($fileName));
    }

    /**
     * @dataProvider fileNameDataProvider
     */
    public function testCopyPhpCsFailsWhenFileCannotBeWritten(string $fileName)
    {
        mkdir($fileName);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(sprintf('to "%s"', $fileName));

        PhpCsFixerConfigProvider::copyPhpCs();
    }

    public function fileNameDataProvider(): array
    {
        return array_combine(
            self::FILE_NAMES,
            array_map(static fn (string $fileName): array => [$fileName], self::FILE_NAMES),
        );
    }
}
