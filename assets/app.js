// Tarayıcı tarafı: tema, liste filtreleme/sıralama ve localStorage tercihleri.
// Not: Yetki veya parola bilgisi localStorage'a KESİNLİKLE yazılmaz; sadece arayüz tercihleri.

const TEMA_ANAHTARI = 'eczane.tema';
const LISTE_ANAHTARI = 'eczane.listeTercihleri';

function tercihOku(anahtar, varsayilan) {
    try {
        const deger = localStorage.getItem(anahtar);
        return deger === null ? varsayilan : JSON.parse(deger);
    } catch (e) {
        return varsayilan; // localStorage kapalı veya bozuk değer
    }
}

function tercihYaz(anahtar, deger) {
    try {
        localStorage.setItem(anahtar, JSON.stringify(deger));
    } catch (e) { /* tercih kaydedilemezse uygulama yine çalışır */ }
}

/* ---------- Tema (açık / koyu) ---------- */
function temayiUygula(tema) {
    if (tema === 'koyu') {
        document.documentElement.dataset.tema = 'koyu';
    } else {
        delete document.documentElement.dataset.tema;
    }
}

const temaDugmesi = document.getElementById('tema-dugmesi');
if (temaDugmesi) {
    temaDugmesi.addEventListener('click', () => {
        const yeniTema = document.documentElement.dataset.tema === 'koyu' ? 'acik' : 'koyu';
        temayiUygula(yeniTema);
        try { localStorage.setItem(TEMA_ANAHTARI, yeniTema); } catch (e) {}
    });
}

/* ---------- Silme onayı ---------- */
document.querySelectorAll('form[data-onay]').forEach((form) => {
    form.addEventListener('submit', (olay) => {
        if (!confirm(form.dataset.onay)) {
            olay.preventDefault();
        }
    });
});

/* ---------- Sunum için: tarayıcı doğrulamasını kapatma ---------- */
const kontrolKutusu = document.getElementById('tarayici-kontrolu-kapat');
if (kontrolKutusu) {
    kontrolKutusu.addEventListener('change', () => {
        const form = document.getElementById('ilac-formu');
        form.noValidate = kontrolKutusu.checked;
        form.querySelectorAll('[required]').forEach((alan) => {
            alan.dataset.gerekli = '1';
        });
        form.querySelectorAll('[data-gerekli]').forEach((alan) => {
            alan.required = !kontrolKutusu.checked;
        });
    });
}

/* ---------- Liste: arama, filtre, sıralama ---------- */
const tablo = document.getElementById('ilac-tablosu');
if (tablo) {
    const govde = tablo.tBodies[0];
    const satirlar = Array.from(govde.querySelectorAll('tr[data-ilac]'));
    const arama = document.getElementById('arama');
    const kategori = document.getElementById('filtre-kategori');
    const durum = document.getElementById('filtre-durum');
    const siralama = document.getElementById('siralama');
    const temizle = document.getElementById('filtreleri-temizle');
    const bosMesaj = document.getElementById('filtre-bos');
    const sayac = document.getElementById('gorunen-sayisi');

    const kucult = (metin) => metin.toLocaleLowerCase('tr');

    const karsilastiricilar = {
        'ad-artan': (a, b) => a.dataset.ad.localeCompare(b.dataset.ad, 'tr'),
        'ad-azalan': (a, b) => b.dataset.ad.localeCompare(a.dataset.ad, 'tr'),
        'skt-artan': (a, b) => a.dataset.skt.localeCompare(b.dataset.skt),
        'stok-artan': (a, b) => a.dataset.stok - b.dataset.stok,
        'stok-azalan': (a, b) => b.dataset.stok - a.dataset.stok,
        'fiyat-artan': (a, b) => a.dataset.fiyat - b.dataset.fiyat,
        'fiyat-azalan': (a, b) => b.dataset.fiyat - a.dataset.fiyat,
    };

    // Seçim kutusunda olmayan eski/bozuk bir değer gelirse varsayılanı kullan
    function secenekVarMi(select, deger) {
        return Array.from(select.options).some((o) => o.value === deger);
    }

    // 1) Sayfa açılırken kayıtlı tercihleri oku ve arayüze uygula
    const kayitli = tercihOku(LISTE_ANAHTARI, {});
    if (kayitli && typeof kayitli === 'object') {
        if (secenekVarMi(kategori, kayitli.kategori)) kategori.value = kayitli.kategori;
        if (secenekVarMi(durum, kayitli.durum)) durum.value = kayitli.durum;
        if (secenekVarMi(siralama, kayitli.siralama)) siralama.value = kayitli.siralama;
    }

    function listeyiGuncelle() {
        const aranan = kucult(arama.value.trim());
        let gorunen = 0;

        const sirali = [...satirlar].sort(karsilastiricilar[siralama.value] || karsilastiricilar['ad-artan']);
        sirali.forEach((satir) => {
            const uygun =
                (!aranan || kucult(satir.dataset.arama).includes(aranan)) &&
                (!kategori.value || satir.dataset.kategori === kategori.value) &&
                (!durum.value || satir.dataset.durum.split(' ').includes(durum.value));

            satir.hidden = !uygun;
            if (uygun) gorunen++;
            govde.appendChild(satir); // Yeni sıraya göre yerleştir
        });

        sayac.textContent = gorunen;
        bosMesaj.hidden = gorunen !== 0;
        tablo.tHead.hidden = gorunen === 0;
    }

    // 2) Her değişiklikte tercihi kaydet
    function tercihleriKaydet() {
        tercihYaz(LISTE_ANAHTARI, {
            kategori: kategori.value,
            durum: durum.value,
            siralama: siralama.value,
        });
    }

    [kategori, durum, siralama].forEach((alan) =>
        alan.addEventListener('change', () => {
            tercihleriKaydet();
            listeyiGuncelle();
        })
    );
    arama.addEventListener('input', listeyiGuncelle);

    temizle.addEventListener('click', () => {
        arama.value = '';
        kategori.value = '';
        durum.value = '';
        siralama.value = 'ad-artan';
        tercihleriKaydet();
        listeyiGuncelle();
    });

    listeyiGuncelle();
}
