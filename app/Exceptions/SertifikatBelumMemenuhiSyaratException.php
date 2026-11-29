<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat siswa belum memenuhi syarat penerbitan/unduh sertifikat topik.
 */
class SertifikatBelumMemenuhiSyaratException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        string $message,
        private readonly string $reason,
        private readonly int $httpStatus,
        private readonly array $context = [],
    ) {
        parent::__construct($message);
    }

    public function reason(): string
    {
        return $this->reason;
    }

    public function httpStatus(): int
    {
        return $this->httpStatus;
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return $this->context;
    }
}
