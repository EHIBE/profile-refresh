<?php

declare(strict_types=1);

namespace Tests\Support;

use Psr\Http\Message\StreamInterface;
use RuntimeException;

final class CountingStream implements StreamInterface
{
    private int $bytes_read = 0;

    private bool $closed = false;

    public function __construct(private readonly int $size) {}

    public function bytesRead(): int
    {
        return $this->bytes_read;
    }

    public function __toString(): string
    {
        return $this->read($this->size - $this->bytes_read);
    }

    public function close(): void
    {
        $this->closed = true;
    }

    public function detach()
    {
        $this->closed = true;

        return null;
    }

    public function getSize(): ?int
    {
        return null;
    }

    public function tell(): int
    {
        return $this->bytes_read;
    }

    public function eof(): bool
    {
        return $this->closed || $this->bytes_read >= $this->size;
    }

    public function isSeekable(): bool
    {
        return false;
    }

    public function seek(int $offset, int $whence = SEEK_SET): void
    {
        throw new RuntimeException('The counting stream is not seekable.');
    }

    public function rewind(): void
    {
        throw new RuntimeException('The counting stream is not seekable.');
    }

    public function isWritable(): bool
    {
        return false;
    }

    public function write(string $string): int
    {
        throw new RuntimeException('The counting stream is read only.');
    }

    public function isReadable(): bool
    {
        return ! $this->closed;
    }

    public function read(int $length): string
    {
        $chunk = max(0, min($length, $this->size - $this->bytes_read));
        $this->bytes_read += $chunk;

        return str_repeat('a', $chunk);
    }

    public function getContents(): string
    {
        return $this->read($this->size - $this->bytes_read);
    }

    public function getMetadata(?string $key = null): mixed
    {
        return $key === null ? [] : null;
    }
}
