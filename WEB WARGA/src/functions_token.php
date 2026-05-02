<?php
function generateToken(string $userId, string $module): string {
    $token = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiry = date('c', time() + 3600); // 1 jam dari sekarang
    $tokensFile = __DIR__ . '/../config/tokens.json';
    $tokens = json_decode(file_get_contents($tokensFile), true);
    if (!$tokens) $tokens = ['tokens' => []];
    $tokens['tokens'][] = [
        'userId' => $userId,
        'token' => $token,
        'module' => $module,
        'expiry' => $expiry
    ];
    file_put_contents($tokensFile, json_encode($tokens, JSON_PRETTY_PRINT));
    return $token;
}

function verifyToken(string $inputToken, string $module) {
    $tokensFile = __DIR__ . '/../config/tokens.json';
    $tokens = json_decode(file_get_contents($tokensFile), true);
    if (!$tokens || !isset($tokens['tokens'])) return false;
    $now = time();
    foreach ($tokens['tokens'] as $idx => $entry) {
        if ($entry['token'] === $inputToken && $entry['module'] === $module) {
            if (strtotime($entry['expiry']) > $now) {
                // Token valid, hapus dari file
                array_splice($tokens['tokens'], $idx, 1);
                file_put_contents($tokensFile, json_encode($tokens, JSON_PRETTY_PRINT));
                return $entry['userId'];
            } else {
                // Token expired, hapus dari file
                array_splice($tokens['tokens'], $idx, 1);
                file_put_contents($tokensFile, json_encode($tokens, JSON_PRETTY_PRINT));
                return false;
            }
        }
    }
    return false;
}
