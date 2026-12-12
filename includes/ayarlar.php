<?php
// Bütün sayfaların ilk yüklediği dosya: ayarlar, oturum başlatma ve yardımcı dosyalar.
declare(strict_types=1);

date_default_timezone_set('Europe/Istanbul');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'cookie_httponly' => true,   // Oturum çerezine JavaScript erişemez
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

const VERI_KLASORU      = __DIR__ . '/../data';
const ILAC_DOSYASI      = VERI_KLASORU . '/ilaclar.json';
const KULLANICI_DOSYASI = VERI_KLASORU . '/kullanicilar.json';

// Son kullanma tarihine bu kadar gün veya daha az kaldıysa uyarı gösterilir.
const SKT_UYARI_GUNU = 90;

const KATEGORILER = [
    'Ağrı kesici',
    'Antibiyotik',
    'Alerji',
    'Soğuk algınlığı',
    'Vitamin ve takviye',
    'Tansiyon',
    'Diyabet',
    'Mide ve sindirim',
    'Cilt',
    'Diğer',
];

const RECETE_TURLERI = [
    'Reçetesiz',
    'Beyaz reçete',
    'Kırmızı reçete',
    'Yeşil reçete',
    'Mor reçete',
    'Turuncu reçete',
];

require_once __DIR__ . '/yardimci.php';
require_once __DIR__ . '/depo.php';
require_once __DIR__ . '/oturum.php';
require_once __DIR__ . '/dogrulama.php';
