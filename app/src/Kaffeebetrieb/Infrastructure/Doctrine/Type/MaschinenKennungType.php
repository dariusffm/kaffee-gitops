<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Infrastructure\Doctrine\Type;

use App\Kaffeebetrieb\Domain\MaschinenKennung;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

final class MaschinenKennungType extends Type
{
    /** @param array<string, mixed> $column */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL($column);
    }

    public function getBindingType(): ParameterType
    {
        return ParameterType::STRING;
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return $value instanceof MaschinenKennung ? $value->wert : null;
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?MaschinenKennung
    {
        return $value === null ? null : new MaschinenKennung((string) $value);
    }
}
