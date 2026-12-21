<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Infrastructure\Doctrine;

/** Gemeinsame Festlegung von Schreib- und Leseseite des Verlaufs. */
final class VerlaufTabelle
{
    public const NAME = 'verlauf';

    /** Zeiten stehen in der Datenbank als UTC ohne Zeitzone. */
    public const ZEITFORMAT = 'Y-m-d H:i:s.u';
}
