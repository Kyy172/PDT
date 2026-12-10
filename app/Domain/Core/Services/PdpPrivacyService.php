<?php

namespace App\Domain\Core\Services;

class PdpPrivacyService
{
    /**
     * Hasilkan ID pseudonim deterministik untuk Node 4 Analitik (UU PDP).
     */
    public function pseudonymize(string $siswaUlid): string
    {
        $salt = (string) config('distribution.klaster.pseudonym_salt', config('app.key'));

        return hash_hmac('sha256', $siswaUlid, $salt);
    }

    public function maskText(?string $value, int $visibleStart = 4, int $visibleEnd = 2): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $len = mb_strlen($value);
        if ($len <= $visibleStart + $visibleEnd) {
            return str_repeat('*', $len);
        }

        return mb_substr($value, 0, $visibleStart)
            . str_repeat('*', max(3, $len - ($visibleStart + $visibleEnd)))
            . mb_substr($value, -$visibleEnd);
    }

    public function maskPhone(?string $phone): string
    {
        if ($phone === null || $phone === '') {
            return '-';
        }

        return $this->maskText($phone, 4, 3);
    }
}
