<?php
// Sayfa üst kısmı. Kullanan sayfa önce $sayfa_basligi değişkenini tanımlar.
$kullanici = aktif_kullanici();
$mesajlar  = mesajlari_al();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($sayfa_basligi ?? 'Eczane Stok') ?> · Eczane Stok Takip</title>
    <script>
        // Tema tercihi sayfa çizilmeden uygulanır; açılışta ekran yanıp sönmez.
        try {
            if (localStorage.getItem('eczane.tema') === 'koyu') {
                document.documentElement.dataset.tema = 'koyu';
            }
        } catch (e) {}
    </script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="ust-cubuk">
    <a class="logo" href="<?= $kullanici ? 'ilaclar.php' : 'login.php' ?>">
        <span class="logo-isaret" aria-hidden="true">✚</span> Eczane Stok Takip
    </a>
    <nav class="menu">
        <?php if ($kullanici): ?>
            <a href="ilaclar.php">İlaçlar</a>
            <a href="ekle.php" class="dugme dugme-kucuk">+ Yeni ilaç</a>
            <span class="kullanici-adi"><?= e($kullanici['ad']) ?></span>
            <form method="post" action="cikis.php" class="satir-ici">
                <?= csrf_alani() ?>
                <button type="submit" class="dugme dugme-kucuk dugme-ikincil">Çıkış</button>
            </form>
        <?php endif; ?>
        <button type="button" id="tema-dugmesi" class="dugme dugme-kucuk dugme-ikincil" title="Açık / koyu tema">
            ◐ Tema
        </button>
    </nav>
</header>

<main class="icerik">
    <?php foreach ($mesajlar as $mesaj): ?>
        <div class="mesaj mesaj-<?= e($mesaj['tur']) ?>" role="alert"><?= e($mesaj['metin']) ?></div>
    <?php endforeach; ?>
