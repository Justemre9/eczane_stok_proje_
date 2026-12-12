<?php
// JSON dosyalarını okuyan ve yazan katman. Veriye yalnızca PHP dokunur.
declare(strict_types=1);

/**
 * JSON dosyasını dizi olarak okur.
 * Dosya okunamazsa veya JSON bozuksa istisna fırlatır; böylece çağıran kod
 * mevcut veriyi yanlışlıkla boş listeyle ezmez.
 */
function json_oku(string $dosya): array
{
    if (!file_exists($dosya)) {
        return []; // Henüz hiç kayıt yok; ilk yazmada dosya oluşur.
    }

    $icerik = @file_get_contents($dosya);
    if ($icerik === false) {
        throw new RuntimeException(basename($dosya) . ' okunamadı. Dosya izinlerini kontrol edin.');
    }
    if (trim($icerik) === '') {
        return [];
    }

    $veri = json_decode($icerik, true);
    if (!is_array($veri)) {
        throw new RuntimeException(
            basename($dosya) . ' bozuk görünüyor (geçersiz JSON). Mevcut veriyi korumak için hiçbir değişiklik yapılmadı.'
        );
    }
    return $veri;
}

/**
 * Diziyi JSON olarak kaydeder. Önce geçici dosyaya yazar, sonra asıl dosyanın
 * yerine taşır; yazma yarıda kesilirse eski dosya sağlam kalır.
 */
function json_yaz(string $dosya, array $veri): void
{
    $json = json_encode(
        array_values($veri),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    if ($json === false) {
        throw new RuntimeException('Veri JSON biçimine çevrilemedi.');
    }

    $gecici = $dosya . '.tmp';
    if (@file_put_contents($gecici, $json . "\n", LOCK_EX) === false) {
        throw new RuntimeException(basename($dosya) . ' kaydedilemedi. data klasörünün yazma iznini kontrol edin.');
    }
    if (!@rename($gecici, $dosya)) {
        @unlink($gecici);
        throw new RuntimeException(basename($dosya) . ' güncellenemedi.');
    }
}

function ilaclari_oku(): array
{
    return json_oku(ILAC_DOSYASI);
}

function ilaclari_kaydet(array $ilaclar): void
{
    json_yaz(ILAC_DOSYASI, $ilaclar);
}

/** Kaydı listedeki sırasına göre değil, değişmeyen id'sine göre bulur. */
function ilac_indeksi(array $ilaclar, string $id): ?int
{
    foreach ($ilaclar as $indeks => $ilac) {
        if (($ilac['id'] ?? null) === $id) {
            return $indeks;
        }
    }
    return null;
}

/** Tahmin edilemez, benzersiz bir kimlik üretir. Ör: ilc_3f9a1c0b7d2e */
function yeni_ilac_id(): string
{
    return 'ilc_' . bin2hex(random_bytes(6));
}
