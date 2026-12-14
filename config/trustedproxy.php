<?php

$proxies = array_map('trim', explode(',', (string) env('TRUSTED_PROXIES')));

return [
    'proxies' => array_values(array_filter($proxies, static function (string $proxy): bool {
        [$ip, $prefix] = array_pad(explode('/', $proxy, 2), 2, null);

        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        return $prefix === null || (ctype_digit($prefix) && (int) $prefix > 0
            && (int) $prefix <= (str_contains($ip, ':') ? 128 : 32));
    })),
];
