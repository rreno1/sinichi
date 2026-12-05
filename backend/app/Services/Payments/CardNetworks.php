<?php

namespace App\Services\Payments;

final class CardNetworks
{
    private const LABELS = [
        'VISA' => 'Visa',
        'MASTERCARD' => 'Mastercard',
        'JCB' => 'JCB',
    ];

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::LABELS);
    }

    /** @return list<string> */
    public static function labels(): array
    {
        return array_values(self::LABELS);
    }

    public static function fromToken(array $token): ?string
    {
        $value = data_get($token, 'channel_properties.card_details.network');
        if (! is_string($value)) {
            return null;
        }

        $code = strtoupper(trim($value));

        return isset(self::LABELS[$code]) ? $code : null;
    }
}
