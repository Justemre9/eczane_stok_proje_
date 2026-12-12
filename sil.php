<?php
require_once __DIR__ . '/includes/ayarlar.php';
giris_zorunlu();
sadece_post('ilaclar.php');
csrf_kontrol('ilaclar.php');

$id = (string) ($_POST['id'] ?? '');

try {
    $ilaclar = ilaclari_oku();
    $indeks = ilac_indeksi($ilaclar, $id);

    if ($indeks === null) {
        mesaj_ekle('hata', 'Silinmek istenen kayıt bulunamadı; hiçbir veri değiştirilmedi.');
    } else {
        $silinen = $ilaclar[$indeks];
        array_splice($ilaclar, $indeks, 1); // Yalnızca bu kayıt çıkarılır
        ilaclari_kaydet($ilaclar);
        mesaj_ekle('basari', '"' . $silinen['ad'] . '" (barkod ' . $silinen['barkod'] . ') silindi.');
    }
} catch (RuntimeException $istisna) {
    mesaj_ekle('hata', $istisna->getMessage());
}

yonlendir('ilaclar.php');
