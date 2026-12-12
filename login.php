<?php
require_once __DIR__ . '/includes/ayarlar.php';

if (aktif_kullanici()) {
    yonlendir('ilaclar.php');
}

$kullanici_adi = '';
$hata = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol('login.php');

    $kullanici_adi = trim((string) ($_POST['kullanici_adi'] ?? ''));
    $parola        = (string) ($_POST['parola'] ?? '');

    if ($kullanici_adi === '' || $parola === '') {
        $hata = 'Kullanıcı adı ve parola boş bırakılamaz.';
    } else {
        try {
            $kullanici = kullanici_dogrula($kullanici_adi, $parola);
            if ($kullanici) {
                oturum_ac($kullanici);
                mesaj_ekle('basari', 'Hoş geldiniz, ' . aktif_kullanici()['ad'] . '.');
                yonlendir('ilaclar.php');
            }
            // Hangi bilginin yanlış olduğu bilerek söylenmez.
            $hata = 'Kullanıcı adı veya parola hatalı.';
        } catch (RuntimeException $istisna) {
            $hata = $istisna->getMessage();
        }
    }
}

$sayfa_basligi = 'Giriş';
require __DIR__ . '/includes/ust.php';
?>
<section class="giris-kutusu kart">
    <h1>Giriş yap</h1>
    <p class="soluk">Stok kayıtlarını görmek ve değiştirmek için giriş yapın.</p>

    <?php if ($hata): ?>
        <div class="mesaj mesaj-hata" role="alert"><?= e($hata) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php">
        <?= csrf_alani() ?>
        <div class="alan">
            <label for="kullanici_adi">Kullanıcı adı</label>
            <input id="kullanici_adi" name="kullanici_adi" type="text" required autocomplete="username"
                   value="<?= e($kullanici_adi) ?>" autofocus>
        </div>
        <div class="alan">
            <label for="parola">Parola</label>
            <input id="parola" name="parola" type="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="dugme dugme-tam">Giriş yap</button>
    </form>

    <p class="demo-bilgi">Deneme hesabı: <code>eczaci</code> / <code>Eczane2026!</code></p>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
