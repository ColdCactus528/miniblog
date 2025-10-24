<?php // src/Jwt.php
declare(strict_types=1);

function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string
{
    return base64_decode(strtr($data, '-_', '+/'));
}

function jwt_sign(array $payload, string $secret, string $alg = 'HS256'): string
{
    $header = ['typ' => 'JWT', 'alg' => $alg];

    $segments = [
        base64url_encode(json_encode($header, JSON_UNESCAPED_SLASHES)),
        base64url_encode(json_encode($payload, JSON_UNESCAPED_SLASHES)),
    ];

    $signing_input = implode('.', $segments);
    $signature     = hash_hmac('sha256', $signing_input, $secret, true);

    $segments[] = base64url_encode($signature);

    return implode('.', $segments);
}

function jwt_verify(string $jwt, string $secret): ?array
{
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) {
        return null;
    }

    [$h, $p, $s] = $parts;

    $signing_input = $h . '.' . $p;
    $expected      = base64url_encode(hash_hmac('sha256', $signing_input, $secret, true));

    if (!hash_equals($expected, $s)) {
        return null;
    }

    $payload = json_decode(base64url_decode($p), true);

    if (isset($payload['exp']) && time() >= $payload['exp']) {
        return null;
    }

    return $payload;
}
