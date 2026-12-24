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

use InvalidArgumentException;
use Stringable;

/**
 * Serial number of eight bytes, written as sixteen hexadecimal digits.
 */
final readonly class DeviceSerial implements Stringable
{
    private function __construct(public string $bytes)
    {
    }

    public static function generate(): self
    {
        return new self(random_bytes(8));
    }

    public static function fromBytes(string $bytes): self
    {
        return strlen($bytes) === 8 ? new self($bytes) : throw new InvalidArgumentException('Expected 8 bytes.');
    }

    public static function fromText(string $text): self
    {
        return preg_match('/^[0-9a-f]{16}$/D', $text) === 1
            ? new self((string) hex2bin($text))
            : throw new InvalidArgumentException('Expected 16 hexadecimal digits.');
    }

    public function __toString(): string
    {
        return bin2hex($this->bytes);
    }
}
