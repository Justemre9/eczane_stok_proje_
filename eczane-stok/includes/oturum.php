<?php
// Giriş, oturum kontrolü ve çıkış işlemleri.
declare(strict_types=1);

function aktif_kullanici(): ?array
{
    return $_SESSION['kullanici'] ?? null;
}

/**
 * Korunan her sayfanın en başında çağrılır. Giriş yoksa sayfa hiç
 * çalışmadan login sayfasına yönlendirir (kontrol sunucuda yapılır).
 */
function giris_zorunlu(): void
{
    if (aktif_kullanici() === null) {
        mesaj_ekle('hata', 'Bu sayfaya erişmek için giriş yapmalısınız.');
        yonlendir('login.php');
    }
    // Çıkıştan sonra "geri" tuşuyla önbellekteki sayfa görünmesin.
    header('Cache-Control: no-store, no-cache, must-revalidate');
}

/** Kullanıcı adı ve parola doğruysa kullanıcıyı, değilse null döndürür. */
function kullanici_dogrula(string $kullanici_adi, string $parola): ?array
{
    $kullanicilar = json_oku(KULLANICI_DOSYASI);

    foreach ($kullanicilar as $kullanici) {
        if (($kullanici['kullanici_adi'] ?? '') === $kullanici_adi) {
            // Düz parola hiçbir yerde saklanmaz; hash ile karşılaştırılır.
            return password_verify($parola, (string) ($kullanici['parola_hash'] ?? ''))
                ? $kullanici
                : null;
        }
    }
    return null;
}

function oturum_ac(array $kullanici): void
{
    session_regenerate_id(true); // Oturum sabitleme saldırısına karşı yeni kimlik
    $_SESSION['kullanici'] = [
        'id'            => $kullanici['id'],
        'kullanici_adi' => $kullanici['kullanici_adi'],
        'ad'            => $kullanici['ad'] ?? $kullanici['kullanici_adi'],
    ];
}

function oturum_kapat(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
