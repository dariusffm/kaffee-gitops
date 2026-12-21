<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Domain;

enum Getraenk: string
{
    case Espresso = 'Espresso';
    case Kaffee = 'Kaffee';
    case Cappuccino = 'Cappuccino';

    public function wasser(): Wassermenge
    {
        return new Wassermenge(match ($this) {
            self::Espresso => 40,
            self::Kaffee => 200,
            self::Cappuccino => 150,
        });
    }

    public function bohnen(): Bohnenmenge
    {
        return new Bohnenmenge(match ($this) {
            self::Espresso => 8,
            self::Kaffee => 12,
            self::Cappuccino => 10,
        });
    }

    public static function kleinstesWasser(): Wassermenge
    {
        return new Wassermenge(min(array_map(
            static fn (self $getraenk): int => $getraenk->wasser()->milliliter,
            self::cases(),
        )));
    }

    public static function kleinsteBohnen(): Bohnenmenge
    {
        return new Bohnenmenge(min(array_map(
            static fn (self $getraenk): int => $getraenk->bohnen()->gramm,
            self::cases(),
        )));
    }

    public static function groessterWasserbedarf(): Wassermenge
    {
        return new Wassermenge(max(array_map(
            static fn (self $getraenk): int => $getraenk->wasser()->milliliter,
            self::cases(),
        )));
    }

    public static function groessterBohnenbedarf(): Bohnenmenge
    {
        return new Bohnenmenge(max(array_map(
            static fn (self $getraenk): int => $getraenk->bohnen()->gramm,
            self::cases(),
        )));
    }
}
