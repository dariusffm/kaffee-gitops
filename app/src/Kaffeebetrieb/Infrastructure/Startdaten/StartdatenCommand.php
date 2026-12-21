<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Infrastructure\Startdaten;

use App\Kaffeebetrieb\Application\Befehle\MaschinenEinrichten;
use App\Kaffeebetrieb\Application\Befehle\MaschinenEinrichtenHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'kaffee:startdaten', description: 'Legt die Maschinen Flur und Küche an, falls es sie noch nicht gibt.')]
final readonly class StartdatenCommand
{
    private const MASCHINEN = [
        'flur' => 'Flur',
        'kueche' => 'Küche',
    ];
    private const TANK_MILLILITER = 2000;
    private const BEHAELTER_GRAMM = 500;
    private const ENTKALKUNGSGRENZE = 50;

    public function __construct(private MaschinenEinrichtenHandler $maschinenEinrichten)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        foreach (self::MASCHINEN as $kennung => $name) {
            ($this->maschinenEinrichten)(new MaschinenEinrichten(
                $kennung,
                $name,
                self::TANK_MILLILITER,
                self::BEHAELTER_GRAMM,
                self::ENTKALKUNGSGRENZE,
            ));
        }
        $io->success('Maschinen sind eingerichtet.');

        return Command::SUCCESS;
    }
}
