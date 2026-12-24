<?php
/*
 * This file is part of the F0ska/AutoGridTest package.
 *
 * (c) Victor Shvets
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace F0ska\AutoGridTestBundle\Doctrine;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Stores a serial number as binary data.
 */
final class DeviceSerialType extends Type
{
    public const string NAME = 'device_serial';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getBinaryTypeDeclarationSQL(['length' => 8, 'fixed' => true]);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?DeviceSerial
    {
        return match (true) {
            $value === null, $value instanceof DeviceSerial => $value,
            default => DeviceSerial::fromBytes(
                is_resource($value) ? (string) stream_get_contents($value) : (string) $value
            ),
        };
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return match (true) {
            $value === null => null,
            $value instanceof DeviceSerial => $value->bytes,
            default => DeviceSerial::fromText((string) $value)->bytes,
        };
    }

    public function getBindingType(): ParameterType
    {
        return ParameterType::BINARY;
    }

    public function getName(): string
    {
        return self::NAME;
    }
}
