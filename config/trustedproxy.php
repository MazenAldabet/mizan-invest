<?php

// Only explicit IP addresses are accepted. A wildcard or network range must
// never implicitly trust headers from arbitrary clients.
return [
    'proxies' => array_values(array_filter(
        array_map(trim(...), explode(',', (string) env('TRUSTED_PROXY_IPS', ''))),
        fn (string $address): bool => filter_var($address, FILTER_VALIDATE_IP) !== false,
    )),
];
