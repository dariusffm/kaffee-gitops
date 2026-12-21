<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Infrastructure\Doctrine\Type;

use App\Kaffeebetrieb\Domain\Wassermenge;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

final class WassermengeType extends Type
{
    /** @param array<string, mixed> $column */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getIntegerTypeDeclarationSQL($column);
    }

    public function getBindingType(): ParameterType
    {
        return ParameterType::INTEGER;
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?int
    {
        return $value instanceof Wassermenge ? $value->milliliter : null;
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?Wassermenge
    {
        return $value === null ? null : new Wassermenge((int) $value);
    }
}
