<?php
require_once __DIR__ . '/includes/ayarlar.php';
giris_zorunlu();

$okuma_hatasi = null;
$ilaclar = [];
try {
    $ilaclar = ilaclari_oku();
} catch (RuntimeException $istisna) {
    $okuma_hatasi = $istisna->getMessage();
}

// Varsayılan sıra: ada göre. Kullanıcının seçtiği sıralamayı JavaScript uygular.
usort($ilaclar, fn($a, $b) => strcasecmp($a['ad'], $b['ad']));

// Özet kartları
$toplam_kutu = 0;
$kritik_sayisi = $skt_yakin_sayisi = $skt_gecmis_sayisi = 0;
foreach ($ilaclar as $ilac) {
    $toplam_kutu += (int) $ilac['stok'];
    $durumlar = ilac_durumlari($ilac);
    $kritik_sayisi     += in_array('kritik', $durumlar, true) ? 1 : 0;
    $skt_yakin_sayisi  += in_array('skt-yakin', $durumlar, true) ? 1 : 0;
    $skt_gecmis_sayisi += in_array('skt-gecmis', $durumlar, true) ? 1 : 0;
}

$sayfa_basligi = 'İlaç stoğu';
require __DIR__ . '/includes/ust.php';
?>
<div class="sayfa-basi">
    <h1>İlaç stoğu</h1>
    <a href="ekle.php" class="dugme">+ Yeni ilaç ekle</a>
</div>

<?php if ($okuma_hatasi): ?>
    <div class="mesaj mesaj-hata" role="alert"><?= e($okuma_hatasi) ?></div>

<?php elseif (count($ilaclar) === 0): ?>
    <div class="bos-durum kart">
        <p><strong>Henüz kayıt eklenmedi.</strong></p>
        <p class="soluk">Stoğa ilk ilacı ekleyerek başlayın.</p>
        <a href="ekle.php" class="dugme">+ İlk ilacı ekle</a>
    </div>

<?php else: ?>
    <section class="ozet">
        <div class="ozet-kart"><span><?= count($ilaclar) ?></span>ilaç çeşidi</div>
        <div class="ozet-kart"><span><?= $toplam_kutu ?></span>toplam kutu</div>
        <div class="ozet-kart uyari"><span><?= $kritik_sayisi ?></span>kritik stokta</div>
        <div class="ozet-kart dikkat"><span><?= $skt_yakin_sayisi ?></span>SKT'si <?= SKT_UYARI_GUNU ?> gün içinde</div>
        <div class="ozet-kart tehlike"><span><?= $skt_gecmis_sayisi ?></span>SKT'si geçmiş</div>
    </section>

    <section class="arac-cubugu kart">
        <input type="search" id="arama" placeholder="Ad, etken madde veya barkod ara…" aria-label="Ara">
        <select id="filtre-kategori" aria-label="Kategori">
            <option value="">Tüm kategoriler</option>
            <?php foreach (KATEGORILER as $kategori): ?>
                <option value="<?= e($kategori) ?>"><?= e($kategori) ?></option>
            <?php endforeach; ?>
        </select>
        <select id="filtre-durum" aria-label="Durum">
            <option value="">Tüm durumlar</option>
            <option value="kritik">Kritik stok</option>
            <option value="skt-yakin">SKT yaklaşan</option>
            <option value="skt-gecmis">SKT geçmiş</option>
            <option value="normal">Sorunsuz</option>
        </select>
        <select id="siralama" aria-label="Sıralama">
            <option value="ad-artan">Ad (A → Z)</option>
            <option value="ad-azalan">Ad (Z → A)</option>
            <option value="skt-artan">SKT en yakın önce</option>
            <option value="stok-artan">Stok (az → çok)</option>
            <option value="stok-azalan">Stok (çok → az)</option>
            <option value="fiyat-artan">Fiyat (ucuz → pahalı)</option>
            <option value="fiyat-azalan">Fiyat (pahalı → ucuz)</option>
        </select>
        <button type="button" id="filtreleri-temizle" class="dugme dugme-ikincil dugme-kucuk">Temizle</button>
    </section>

    <p class="soluk sayac"><span id="gorunen-sayisi"><?= count($ilaclar) ?></span> / <?= count($ilaclar) ?> kayıt gösteriliyor</p>

    <div class="tablo-sarici kart">
        <table id="ilac-tablosu">
            <thead>
            <tr>
                <th>İlaç</th>
                <th>Barkod</th>
                <th>Kategori</th>
                <th>Reçete</th>
                <th class="sayi">Stok</th>
                <th class="sayi">Fiyat</th>
                <th>SKT</th>
                <th>Durum</th>
                <th class="islemler-baslik">İşlemler</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($ilaclar as $ilac):
                $durumlar = ilac_durumlari($ilac);
                $kalan = skt_kalan_gun($ilac['son_kullanma']);
                ?>
                <tr data-ilac
                    data-arama="<?= e($ilac['ad'] . ' ' . $ilac['etken_madde'] . ' ' . $ilac['barkod']) ?>"
                    data-ad="<?= e($ilac['ad']) ?>"
                    data-kategori="<?= e($ilac['kategori']) ?>"
                    data-durum="<?= e(implode(' ', $durumlar)) ?>"
                    data-stok="<?= (int) $ilac['stok'] ?>"
                    data-fiyat="<?= e((string) $ilac['fiyat']) ?>"
                    data-skt="<?= e($ilac['son_kullanma']) ?>">
                    <td>
                        <strong><?= e($ilac['ad']) ?></strong>
                        <small class="soluk blok"><?= e($ilac['etken_madde']) ?></small>
                    </td>
                    <td><code><?= e($ilac['barkod']) ?></code></td>
                    <td><?= e($ilac['kategori']) ?></td>
                    <td><?= e($ilac['recete_turu']) ?></td>
                    <td class="sayi"><?= (int) $ilac['stok'] ?> <small class="soluk">/ <?= (int) $ilac['kritik_stok'] ?></small></td>
                    <td class="sayi"><?= e(para_bicimi((float) $ilac['fiyat'])) ?></td>
                    <td><?= e(tarih_bicimi($ilac['son_kullanma'])) ?></td>
                    <td>
                        <?php foreach ($durumlar as $durum): ?>
                            <?php if ($durum === 'kritik'): ?>
                                <span class="rozet rozet-uyari">Kritik stok</span>
                            <?php elseif ($durum === 'skt-yakin'): ?>
                                <span class="rozet rozet-dikkat">SKT <?= $kalan ?> gün</span>
                            <?php elseif ($durum === 'skt-gecmis'): ?>
                                <span class="rozet rozet-tehlike">SKT geçti</span>
                            <?php else: ?>
                                <span class="rozet rozet-normal">Sorunsuz</span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </td>
                    <td class="islemler">
                        <a href="duzenle.php?id=<?= urlencode($ilac['id']) ?>" class="dugme dugme-kucuk dugme-ikincil">Düzenle</a>
                        <form method="post" action="sil.php" class="satir-ici"
                              data-onay="&quot;<?= e($ilac['ad']) ?>&quot; (barkod <?= e($ilac['barkod']) ?>) silinsin mi? Bu işlem geri alınamaz.">
                            <?= csrf_alani() ?>
                            <input type="hidden" name="id" value="<?= e($ilac['id']) ?>">
                            <button type="submit" class="dugme dugme-kucuk dugme-tehlike">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div id="filtre-bos" class="bos-durum" hidden>
            <p><strong>Uygun kayıt bulunamadı.</strong></p>
            <p class="soluk">Arama veya filtreleri değiştirip tekrar deneyin.</p>
        </div>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/alt.php'; ?>
