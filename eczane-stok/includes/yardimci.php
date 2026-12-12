<?php
// Küçük yardımcı fonksiyonlar: HTML kaçışı, yönlendirme, mesajlar, CSRF, biçimlendirme.
declare(strict_types=1);

/** Ekrana yazılan her kullanıcı verisini HTML'e güvenli hale getirir (XSS'e karşı). */
function e($deger): string
{
    return htmlspecialchars((string) $deger, ENT_QUOTES, 'UTF-8');
}

function yonlendir(string $adres): void
{
    header('Location: ' . $adres);
    exit;
}

/** Bir sonraki sayfada bir kez gösterilecek mesaj ekler. $tur: basari | hata | bilgi */
function mesaj_ekle(string $tur, string $metin): void
{
    $_SESSION['mesajlar'][] = ['tur' => $tur, 'metin' => $metin];
}

/** Bekleyen mesajları döndürür ve siler (bir kez gösterilsinler diye). */
function mesajlari_al(): array
{
    $mesajlar = $_SESSION['mesajlar'] ?? [];
    unset($_SESSION['mesajlar']);
    return $mesajlar;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_alani(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Formla gelen token oturumdakiyle aynı değilse işlemi durdurur. */
function csrf_kontrol(string $donus_adresi): void
{
    $gelen = $_POST['csrf_token'] ?? '';
    if (!is_string($gelen) || !hash_equals(csrf_token(), $gelen)) {
        mesaj_ekle('hata', 'Form süresi dolmuş veya istek geçersiz. Lütfen tekrar deneyin.');
        yonlendir($donus_adresi);
    }
}

/** Veri değiştiren sayfalar yalnızca POST ile çalışır. */
function sadece_post(string $donus_adresi): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        mesaj_ekle('hata', 'Bu işlem yalnızca form üzerinden yapılabilir.');
        yonlendir($donus_adresi);
    }
}

/** Türkçe karakterleri doğru sayan uzunluk (mbstring yoksa da çalışır). */
function metin_uzunlugu(string $metin): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($metin, 'UTF-8')
        : (int) preg_match_all('/./us', $metin);
}

function para_bicimi(float $tutar): string
{
    return number_format($tutar, 2, ',', '.') . ' ₺';
}

function tarih_bicimi(string $ymd): string
{
    $tarih = DateTime::createFromFormat('!Y-m-d', $ymd);
    return $tarih ? $tarih->format('d.m.Y') : $ymd;
}

/** Bugünden son kullanma tarihine kalan gün. Geçmişse negatif döner. */
function skt_kalan_gun(string $ymd): int
{
    $skt = DateTime::createFromFormat('!Y-m-d', $ymd);
    if (!$skt) {
        return 0;
    }
    $bugun = new DateTime('today');
    return (int) $bugun->diff($skt)->format('%r%a');
}

/** Bir ilacın durum etiketleri: kritik, skt-yakin, skt-gecmis veya normal. */
function ilac_durumlari(array $ilac): array
{
    $durumlar = [];
    $kalan = skt_kalan_gun($ilac['son_kullanma']);

    if ($kalan < 0) {
        $durumlar[] = 'skt-gecmis';
    } elseif ($kalan <= SKT_UYARI_GUNU) {
        $durumlar[] = 'skt-yakin';
    }
    if ($ilac['stok'] <= $ilac['kritik_stok']) {
        $durumlar[] = 'kritik';
    }
    return $durumlar ?: ['normal'];
}
