<?php
require_once __DIR__ . '/includes/ayarlar.php';

sadece_post('ilaclar.php');
csrf_kontrol('ilaclar.php');

oturum_kapat();

// Mesajı gösterebilmek için yeni, boş bir oturum açılır.
session_start();
mesaj_ekle('bilgi', 'Güvenli çıkış yapıldı.');
yonlendir('login.php');
