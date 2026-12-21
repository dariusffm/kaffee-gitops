<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Infrastructure;

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
final class SchemaTest extends DatenbankTestCase
{
    public function test_die_migration_erzeugt_ein_schema_passend_zum_mapping(): void
    {
        $tester = $this->konsole('doctrine:schema:update', ['--dump-sql' => true]);

        self::assertStringContainsString('Nothing to update', $tester->getDisplay());
    }
}
