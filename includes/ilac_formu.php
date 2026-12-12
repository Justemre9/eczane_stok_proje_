<?php
// Ekleme ve düzenleme sayfalarının ortak formu.
// Beklenen değişkenler: $form (alan => değer), $hatalar, $form_eylemi, $dugme_metni, $ilac_id (düzenlemede)
$hata = fn(string $alan): string => isset($hatalar[$alan])
    ? '<p class="alan-hatasi">' . e($hatalar[$alan]) . '</p>'
    : '';
$sinif = fn(string $alan): string => isset($hatalar[$alan]) ? ' class="hatali"' : '';
?>
<?php if (!empty($hatalar)): ?>
    <div class="mesaj mesaj-hata" role="alert">
        Kayıt yapılmadı. Lütfen aşağıda işaretlenen <?= count($hatalar) ?> alanı düzeltin.
    </div>
<?php endif; ?>

<form method="post" action="<?= e($form_eylemi) ?>" class="kart ilac-formu" id="ilac-formu">
    <?= csrf_alani() ?>
    <?php if (!empty($ilac_id)): ?>
        <input type="hidden" name="id" value="<?= e($ilac_id) ?>">
    <?php endif; ?>

    <div class="alan genis">
        <label for="ad">İlaç adı *</label>
        <input id="ad" name="ad" type="text" required minlength="2" maxlength="100"
               value="<?= e($form['ad']) ?>" placeholder="Ör. Parasetamol 500 mg Tablet"<?= $sinif('ad') ?>>
        <?= $hata('ad') ?>
    </div>

    <div class="alan">
        <label for="etken_madde">Etken madde *</label>
        <input id="etken_madde" name="etken_madde" type="text" required minlength="2" maxlength="100"
               value="<?= e($form['etken_madde']) ?>" placeholder="Ör. Parasetamol"<?= $sinif('etken_madde') ?>>
        <?= $hata('etken_madde') ?>
    </div>

    <div class="alan">
        <label for="barkod">Barkod (13 hane) *</label>
        <input id="barkod" name="barkod" type="text" required inputmode="numeric" pattern="[0-9]{13}" maxlength="13"
               value="<?= e($form['barkod']) ?>" placeholder="869xxxxxxxxxx"<?= $sinif('barkod') ?>>
        <?= $hata('barkod') ?>
    </div>

    <div class="alan">
        <label for="kategori">Kategori *</label>
        <select id="kategori" name="kategori" required<?= $sinif('kategori') ?>>
            <option value="">Seçin…</option>
            <?php foreach (KATEGORILER as $kategori): ?>
                <option value="<?= e($kategori) ?>" <?= $form['kategori'] === $kategori ? 'selected' : '' ?>>
                    <?= e($kategori) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $hata('kategori') ?>
    </div>

    <div class="alan">
        <label for="recete_turu">Reçete türü *</label>
        <select id="recete_turu" name="recete_turu" required<?= $sinif('recete_turu') ?>>
            <?php foreach (RECETE_TURLERI as $tur): ?>
                <option value="<?= e($tur) ?>" <?= $form['recete_turu'] === $tur ? 'selected' : '' ?>>
                    <?= e($tur) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= $hata('recete_turu') ?>
    </div>

    <div class="alan">
        <label for="stok">Stok (kutu) *</label>
        <input id="stok" name="stok" type="number" required min="0" max="100000" step="1"
               value="<?= e($form['stok']) ?>"<?= $sinif('stok') ?>>
        <?= $hata('stok') ?>
    </div>

    <div class="alan">
        <label for="kritik_stok">Kritik stok seviyesi *</label>
        <input id="kritik_stok" name="kritik_stok" type="number" required min="0" max="10000" step="1"
               value="<?= e($form['kritik_stok']) ?>"<?= $sinif('kritik_stok') ?>>
        <small>Stok bu sayıya düşünce uyarı verilir.</small>
        <?= $hata('kritik_stok') ?>
    </div>

    <div class="alan">
        <label for="fiyat">Satış fiyatı (TL) *</label>
        <input id="fiyat" name="fiyat" type="text" required inputmode="decimal"
               value="<?= e($form['fiyat']) ?>" placeholder="Ör. 45,90"<?= $sinif('fiyat') ?>>
        <?= $hata('fiyat') ?>
    </div>

    <div class="alan">
        <label for="son_kullanma">Son kullanma tarihi *</label>
        <input id="son_kullanma" name="son_kullanma" type="date" required
               value="<?= e($form['son_kullanma']) ?>"<?= $sinif('son_kullanma') ?>>
        <?= $hata('son_kullanma') ?>
    </div>

    <div class="form-alti genis">
        <a href="ilaclar.php" class="dugme dugme-ikincil">Vazgeç</a>
        <button type="submit" class="dugme"><?= e($dugme_metni) ?></button>
    </div>

    <label class="sunucu-testi genis">
        <input type="checkbox" id="tarayici-kontrolu-kapat">
        Tarayıcı kontrollerini kapat (yalnızca PHP doğrulamasını denemek için)
    </label>
</form>
