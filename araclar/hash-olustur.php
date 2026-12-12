<?php
// Yeni bir parola hash'i üretir. Yalnızca komut satırından çalışır:
//   php araclar/hash-olustur.php "YeniParola123"
// Çıkan değeri data/kullanicilar.json içindeki "parola_hash" alanına yapıştırın.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Bu araç yalnızca komut satırından çalıştırılabilir.');
}

$parola = $argv[1] ?? '';
if ($parola === '') {
    fwrite(STDERR, "Kullanım: php araclar/hash-olustur.php \"Parola\"\n");
    exit(1);
}

echo password_hash($parola, PASSWORD_DEFAULT), PHP_EOL;
