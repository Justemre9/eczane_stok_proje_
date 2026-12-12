<?php
// Formdan gelen ilaç verisinin sunucu tarafı kontrolü.
declare(strict_types=1);

/** Form alanları ve boş başlangıç değerleri. */
function bos_ilac_formu(): array
{
    return [
        'ad'           => '',
        'etken_madde'  => '',
        'barkod'       => '',
        'kategori'     => '',
        'recete_turu'  => 'Reçetesiz',
        'stok'         => '',
        'kritik_stok'  => '5',
        'fiyat'        => '',
        'son_kullanma' => '',
    ];
}

/** Hata olduğunda formu kullanıcının yazdıklarıyla yeniden doldurmak için. */
function formdan_al(array $girdi): array
{
    $form = bos_ilac_formu();
    foreach ($form as $alan => $varsayilan) {
        $form[$alan] = is_string($girdi[$alan] ?? null) ? trim($girdi[$alan]) : '';
    }
    return $form;
}

/**
 * İlaç verisini kontrol eder.
 *
 * @param array      $girdi   $_POST
 * @param array      $ilaclar Kayıtlı bütün ilaçlar (barkod tekrarı kontrolü için)
 * @param array|null $mevcut  Düzenlenen kayıt; yeni kayıtta null
 * @return array ['veri' => temiz veri, 'hatalar' => ['alan' => 'mesaj']]
 */
function ilac_dogrula(array $girdi, array $ilaclar, ?array $mevcut = null): array
{
    $f = formdan_al($girdi);
    $hatalar = [];
    $veri = [];

    // Ad
    if ($f['ad'] === '') {
        $hatalar['ad'] = 'İlaç adı boş bırakılamaz.';
    } elseif (metin_uzunlugu($f['ad']) < 2 || metin_uzunlugu($f['ad']) > 100) {
        $hatalar['ad'] = 'İlaç adı 2 ile 100 karakter arasında olmalıdır.';
    }
    $veri['ad'] = $f['ad'];

    // Etken madde
    if ($f['etken_madde'] === '') {
        $hatalar['etken_madde'] = 'Etken madde boş bırakılamaz.';
    } elseif (metin_uzunlugu($f['etken_madde']) < 2 || metin_uzunlugu($f['etken_madde']) > 100) {
        $hatalar['etken_madde'] = 'Etken madde 2 ile 100 karakter arasında olmalıdır.';
    }
    $veri['etken_madde'] = $f['etken_madde'];

    // Barkod: 13 hane rakam ve başka bir kayıtta kullanılmamış olmalı
    if ($f['barkod'] === '') {
        $hatalar['barkod'] = 'Barkod boş bırakılamaz.';
    } elseif (!ctype_digit($f['barkod']) || strlen($f['barkod']) !== 13) {
        $hatalar['barkod'] = 'Barkod yalnızca rakamlardan oluşmalı ve 13 haneli olmalıdır.';
    } else {
        foreach ($ilaclar as $ilac) {
            $ayni_kayit = $mevcut !== null && $ilac['id'] === $mevcut['id'];
            if (!$ayni_kayit && ($ilac['barkod'] ?? '') === $f['barkod']) {
                $hatalar['barkod'] = 'Bu barkod zaten "' . $ilac['ad'] . '" kaydında kullanılıyor.';
                break;
            }
        }
    }
    $veri['barkod'] = $f['barkod'];

    // Kategori ve reçete türü yalnızca listedeki değerlerden biri olabilir
    if (!in_array($f['kategori'], KATEGORILER, true)) {
        $hatalar['kategori'] = 'Listeden geçerli bir kategori seçin.';
    }
    $veri['kategori'] = $f['kategori'];

    if (!in_array($f['recete_turu'], RECETE_TURLERI, true)) {
        $hatalar['recete_turu'] = 'Listeden geçerli bir reçete türü seçin.';
    }
    $veri['recete_turu'] = $f['recete_turu'];

    // Stok adedi
    $stok = filter_var($f['stok'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
    if ($f['stok'] === '') {
        $hatalar['stok'] = 'Stok adedi boş bırakılamaz.';
    } elseif ($stok === false) {
        $hatalar['stok'] = 'Stok adedi 0 ile 100.000 arasında bir tam sayı olmalıdır (negatif olamaz).';
    }
    $veri['stok'] = $stok === false ? 0 : $stok;

    // Kritik stok seviyesi
    $kritik = filter_var($f['kritik_stok'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10000]]);
    if ($f['kritik_stok'] === '') {
        $hatalar['kritik_stok'] = 'Kritik stok seviyesi boş bırakılamaz.';
    } elseif ($kritik === false) {
        $hatalar['kritik_stok'] = 'Kritik stok seviyesi 0 ile 10.000 arasında bir tam sayı olmalıdır.';
    }
    $veri['kritik_stok'] = $kritik === false ? 0 : $kritik;

    // Fiyat: "45,90" ve "45.90" ikisi de kabul edilir
    $fiyat = filter_var(str_replace(',', '.', $f['fiyat']), FILTER_VALIDATE_FLOAT);
    if ($f['fiyat'] === '') {
        $hatalar['fiyat'] = 'Fiyat boş bırakılamaz.';
    } elseif ($fiyat === false) {
        $hatalar['fiyat'] = 'Fiyat sayı olmalıdır (ör. 45,90).';
    } elseif ($fiyat <= 0) {
        $hatalar['fiyat'] = 'Fiyat 0 TL\'den büyük olmalıdır.';
    } elseif ($fiyat > 100000) {
        $hatalar['fiyat'] = 'Fiyat 100.000 TL\'yi geçemez.';
    }
    $veri['fiyat'] = $fiyat === false ? 0.0 : round((float) $fiyat, 2);

    // Son kullanma tarihi
    $skt = DateTime::createFromFormat('!Y-m-d', $f['son_kullanma']);
    if ($f['son_kullanma'] === '') {
        $hatalar['son_kullanma'] = 'Son kullanma tarihi boş bırakılamaz.';
    } elseif (!$skt || $skt->format('Y-m-d') !== $f['son_kullanma']) {
        $hatalar['son_kullanma'] = 'Son kullanma tarihi geçerli bir tarih olmalıdır.';
    } else {
        $bugun = new DateTime('today');
        $tarih_degismedi = $mevcut !== null && $mevcut['son_kullanma'] === $f['son_kullanma'];
        if ($skt < $bugun && !$tarih_degismedi) {
            $hatalar['son_kullanma'] = 'Son kullanma tarihi geçmiş bir ilaç stoğa eklenemez.';
        } elseif ($skt > (clone $bugun)->modify('+10 years')) {
            $hatalar['son_kullanma'] = 'Son kullanma tarihi 10 yıldan daha ileri olamaz; tarihi kontrol edin.';
        }
    }
    $veri['son_kullanma'] = $f['son_kullanma'];

    return ['veri' => $veri, 'hatalar' => $hatalar];
}
