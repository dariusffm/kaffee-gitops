<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Infrastructure\Doctrine\Type;

use App\Kaffeebetrieb\Domain\Entkalkungsgrenze;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

final class EntkalkungsgrenzeType extends Type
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
        return $value instanceof Entkalkungsgrenze ? $value->bezuege : null;
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?Entkalkungsgrenze
    {
        return $value === null ? null : new Entkalkungsgrenze((int) $value);
    }
}
