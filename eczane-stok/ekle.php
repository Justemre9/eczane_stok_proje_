<?php
require_once __DIR__ . '/includes/ayarlar.php';
giris_zorunlu();

$form = bos_ilac_formu();
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol('ekle.php');
    $form = formdan_al($_POST);

    try {
        $ilaclar = ilaclari_oku();
        $sonuc = ilac_dogrula($_POST, $ilaclar);
        $hatalar = $sonuc['hatalar'];

        if (!$hatalar) {
            $simdi = date('c');
            $yeni_ilac = ['id' => yeni_ilac_id()] + $sonuc['veri'] + [
                'olusturma'  => $simdi,
                'guncelleme' => $simdi,
            ];
            $ilaclar[] = $yeni_ilac;
            ilaclari_kaydet($ilaclar);

            mesaj_ekle('basari', '"' . $yeni_ilac['ad'] . '" stoğa eklendi.');
            yonlendir('ilaclar.php'); // Yenilemede form tekrar gönderilmesin (PRG)
        }
    } catch (RuntimeException $istisna) {
        mesaj_ekle('hata', $istisna->getMessage());
        yonlendir('ilaclar.php');
    }
}

$sayfa_basligi = 'Yeni ilaç';
$form_eylemi = 'ekle.php';
$dugme_metni = 'İlacı kaydet';
$ilac_id = null;

require __DIR__ . '/includes/ust.php';
?>
<div class="sayfa-basi">
    <h1>Yeni ilaç ekle</h1>
</div>
<?php require __DIR__ . '/includes/ilac_formu.php'; ?>
<?php require __DIR__ . '/includes/alt.php'; ?>
