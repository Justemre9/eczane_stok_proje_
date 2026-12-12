<?php
require_once __DIR__ . '/includes/ayarlar.php';
giris_zorunlu();

// id GET ile (sayfa açılışı) veya POST ile (form gönderimi) gelir.
$id = (string) ($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['id'] ?? '') : ($_GET['id'] ?? ''));

try {
    $ilaclar = ilaclari_oku();
} catch (RuntimeException $istisna) {
    mesaj_ekle('hata', $istisna->getMessage());
    yonlendir('ilaclar.php');
}

$indeks = ilac_indeksi($ilaclar, $id);
if ($indeks === null) {
    mesaj_ekle('hata', 'Düzenlenmek istenen kayıt bulunamadı; hiçbir veri değiştirilmedi.');
    yonlendir('ilaclar.php');
}
$mevcut = $ilaclar[$indeks];

$form = array_intersect_key(array_map('strval', $mevcut), bos_ilac_formu());
$form['fiyat'] = number_format((float) $mevcut['fiyat'], 2, ',', '');
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol('duzenle.php?id=' . urlencode($id));
    $form = formdan_al($_POST);

    $sonuc = ilac_dogrula($_POST, $ilaclar, $mevcut);
    $hatalar = $sonuc['hatalar'];

    if (!$hatalar) {
        // Aynı id'li kaydın üzerine yazılır; yeni kayıt (kopya) oluşmaz.
        $ilaclar[$indeks] = array_merge($mevcut, $sonuc['veri'], ['guncelleme' => date('c')]);
        try {
            ilaclari_kaydet($ilaclar);
            mesaj_ekle('basari', '"' . $ilaclar[$indeks]['ad'] . '" güncellendi.');
        } catch (RuntimeException $istisna) {
            mesaj_ekle('hata', $istisna->getMessage());
        }
        yonlendir('ilaclar.php');
    }
}

$sayfa_basligi = 'İlacı düzenle';
$form_eylemi = 'duzenle.php';
$dugme_metni = 'Değişiklikleri kaydet';
$ilac_id = $mevcut['id'];

require __DIR__ . '/includes/ust.php';
?>
<div class="sayfa-basi">
    <h1>İlacı düzenle</h1>
    <span class="soluk">Kayıt kimliği: <code><?= e($mevcut['id']) ?></code></span>
</div>
<?php require __DIR__ . '/includes/ilac_formu.php'; ?>
<?php require __DIR__ . '/includes/alt.php'; ?>
