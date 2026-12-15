<?php

namespace App\Services;

class VietQrService
{
    public function imageUrl(int|float $amount, string $referenceCode): string
    {
        $bankId = rawurlencode((string) config('services.vietqr.bank_id', 'MB'));
        $accountNo = rawurlencode((string) config('services.vietqr.account_no', ''));
        $template = rawurlencode((string) (config('services.vietqr.template') ?: 'compact2'));

        $query = http_build_query(array_filter([
            'amount' => max(0, (int) round((float) $amount)),
            'addInfo' => $referenceCode,
            'accountName' => config('services.vietqr.account_name'),
        ], fn ($value) => $value !== null && $value !== ''), '', '&', PHP_QUERY_RFC3986);

        return sprintf('https://img.vietqr.io/image/%s-%s-%s.png?%s', $bankId, $accountNo, $template, $query);
    }
}
