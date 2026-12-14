<?php

declare(strict_types=1);

$rawProxies = (string) env('TRUSTED_PROXIES', '127.0.0.1');
$trimmed = trim($rawProxies);

$proxies = match (true) {
    $trimmed === '' => null,
    $trimmed === '*' => '*',
    str_contains($trimmed, ',') => array_values(array_filter(
        array_map(static fn (string $ip): string => trim($ip), explode(',', $trimmed)),
        static fn (string $ip): bool => $ip !== '',
    )),
    default => [$trimmed],
};

return [
    'proxies' => $proxies,
];