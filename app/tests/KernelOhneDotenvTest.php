<?php

declare(strict_types=1);

namespace App\Tests;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('integration')]
final class KernelOhneDotenvTest extends TestCase
{
    public function test_S40_kernel_bootet_nur_mit_umgebungsvariablen_ohne_dotenv(): void
    {
        $projekt = dirname(__DIR__);
        $umgebung = [
            'APP_ENV' => 'test',
            'APP_SECRET' => 'nur-fuer-tests-kein-geheimnis',
            'DATABASE_URL' => 'postgresql://kaffee_test:nur-fuer-tests@kaffee-test-db:5432/kaffee_test?serverVersion=18&charset=utf8',
            'PATH' => (string) getenv('PATH'),
        ];

        $prozess = proc_open(
            [PHP_BINARY, $projekt.'/bin/console', 'debug:container', '--parameter=kernel.environment'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $projekt,
            $umgebung,
        );
        $ausgabe = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
        $status = proc_close($prozess);

        self::assertSame(0, $status, $ausgabe);
        self::assertStringContainsString('test', $ausgabe);
    }

    public function test_dotenv_ist_ausgeschaltet(): void
    {
        $composer = json_decode((string) file_get_contents(dirname(__DIR__).'/composer.json'), true, flags: JSON_THROW_ON_ERROR);

        self::assertTrue($composer['extra']['runtime']['disable_dotenv']);
    }
}
