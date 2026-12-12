<?php
require_once __DIR__ . '/includes/ayarlar.php';

yonlendir(aktif_kullanici() ? 'ilaclar.php' : 'login.php');
