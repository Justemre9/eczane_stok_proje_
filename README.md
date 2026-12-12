# Eczane Stok Takip

Bir eczanenin ilaç stoğunu takip eden PHP web uygulaması. İlaç kayıtları eklenir, listelenir, güncellenir ve silinir; stok kritik seviyeye düşen ve son kullanma tarihi (SKT) yaklaşan/geçen ilaçlar otomatik olarak işaretlenir.

## Çalışan özellikler

| Özellik | Açıklama |
|---|---|
| CRUD | İlaç ekleme (`ekle.php`), listeleme (`ilaclar.php`), güncelleme (`duzenle.php`), silme (`sil.php`) |
| Kalıcı veri | Kayıtlar `data/ilaclar.json` dosyasında saklanır; okuma ve yazmayı yalnızca PHP yapar |
| Değişmeyen kimlik | Her kaydın `ilc_xxxxxxxxxxxx` biçiminde rastgele bir `id`'si vardır; işlemler liste sırasına göre değil `id`'ye göre yapılır |
| Giriş | Parola `password_hash` ile saklanır, `password_verify` ile doğrulanır; oturum PHP session ile yönetilir |
| Yetki kontrolü | Korunan bütün sayfalar ve veri değiştiren işlemler sunucuda `giris_zorunlu()` ile kontrol edilir |
| localStorage | Tema (açık/koyu) ve liste tercihleri (kategori filtresi, durum filtresi, sıralama) saklanır, açılışta uygulanır |
| Doğrulama | HTML kontrollerine ek olarak bütün alanlar PHP'de kontrol edilir; hata mesajı ilgili alanın altında gösterilir |
| Mesajlar | Başarılı işlem, hata, "Henüz kayıt eklenmedi" ve "Uygun kayıt bulunamadı" mesajları |
| Ek özellikler | Kritik stok ve SKT uyarı rozetleri, özet kartları, arama, barkod tekrar kontrolü, CSRF koruması |

## Kurulum ve çalıştırma

### XAMPP (Windows / Linux)

1. Depoyu indirin (GitHub'da **Code → Download ZIP** veya `git clone https://github.com/Justemre9/eczane_stok_proje_.git eczane-stok`). İçindeki dosyaları `C:\xampp\htdocs\eczane-stok` (Linux: `/opt/lampp/htdocs/eczane-stok`) klasörüne koyun; `index.php` doğrudan bu klasörde olmalı.
2. XAMPP Control Panel'den **Apache**'yi başlatın. (MySQL gerekmez.)
3. Tarayıcıda açın: **http://localhost/eczane-stok/**

### MAMP (macOS)

1. Depodaki dosyaları `/Applications/MAMP/htdocs/eczane-stok` klasörüne koyun.
2. MAMP'ı açıp **Start** ile sunucuları başlatın.
3. Tarayıcıda açın: **http://localhost:8888/eczane-stok/** (MAMP varsayılan portu 8888'dir.)

> GitHub Pages PHP çalıştırmaz; uygulama yalnızca localhost üzerinde çalışır.

**Gereksinim:** PHP 7.4 veya üzeri (XAMPP/MAMP'ın güncel sürümleri yeterli). `data/` klasörünün web sunucusu tarafından yazılabilir olması gerekir. macOS/Linux'ta kayıt eklenemezse: `chmod -R 775 data`

## Deneme hesabı

Yalnızca bu projeye ait sentetik hesap:

| Kullanıcı adı | Parola |
|---|---|
| `eczaci` | `Eczane2026!` |

Yeni parola hash'i üretmek için: `php araclar/hash-olustur.php "YeniParola"` komutunun çıktısını `data/kullanicilar.json` içindeki `parola_hash` alanına yapıştırın.

## Veri dosyaları

| Dosya | İçerik |
|---|---|
| `data/ilaclar.json` | İlaç kayıtları (8 adet sentetik örnek kayıt ile gelir) |
| `data/kullanicilar.json` | Kullanıcı adı ve parola hash'i (düz parola yok) |
| `data/.htaccess` | `data/` klasörüne tarayıcıdan doğrudan erişimi engeller |

Bir ilaç kaydı:

```json
{
    "id": "ilc_a1b2c3d4e5f6",
    "ad": "Parasetamol 500 mg Tablet",
    "etken_madde": "Parasetamol",
    "barkod": "8691234500011",
    "kategori": "Ağrı kesici",
    "recete_turu": "Reçetesiz",
    "stok": 42,
    "kritik_stok": 10,
    "fiyat": 32.5,
    "son_kullanma": "2028-03-31",
    "olusturma": "2026-12-01T10:15:00+03:00",
    "guncelleme": "2026-12-01T10:15:00+03:00"
}
```

JSON dosyası okunamazsa veya bozuksa uygulama hata mesajı gösterir ve dosyaya **hiç yazmaz**; böylece mevcut veri boş listeyle ezilmez. Yazma işlemi önce geçici dosyaya yapılıp sonra asıl dosyanın yerine taşınır.

## Doğrulama kuralları (PHP tarafı)

- İlaç adı ve etken madde: boş olamaz, 2–100 karakter
- Barkod: 13 haneli rakam, başka bir kayıtta kullanılmamış olmalı
- Kategori ve reçete türü: yalnızca listedeki değerler
- Stok ve kritik stok: negatif olmayan tam sayı
- Fiyat: 0'dan büyük sayı (`45,90` ve `45.90` kabul edilir)
- Son kullanma tarihi: geçerli tarih; yeni eklenen ilacın SKT'si geçmiş olamaz

Formdaki **"Tarayıcı kontrollerini kapat"** kutusu işaretlenirse HTML kontrolleri devre dışı kalır ve PHP doğrulaması doğrudan denenebilir.

## localStorage'da saklananlar

| Anahtar | Değer |
|---|---|
| `eczane.tema` | `acik` veya `koyu` |
| `eczane.listeTercihleri` | `{ "kategori": "...", "durum": "...", "siralama": "..." }` |

Parola, parola hash'i veya giriş bilgisi localStorage'da saklanmaz.

## Klasör yapısı

```
eczane-stok/
├── index.php            Girişe veya listeye yönlendirir
├── login.php            Giriş formu
├── cikis.php            Çıkış (POST)
├── ilaclar.php          Liste, özet, arama/filtre
├── ekle.php             Yeni kayıt
├── duzenle.php          Kayıt güncelleme
├── sil.php              Kayıt silme (POST)
├── includes/            Ayarlar, JSON okuma/yazma, oturum, doğrulama, sayfa parçaları
├── assets/              style.css, app.js
├── data/                JSON veri dosyaları
└── araclar/             Parola hash üretme aracı (komut satırı)
```

## Bilinen eksikler

- Üyelik (kayıt olma) ekranı yoktur; önceden hazırlanmış deneme hesabı kullanılır.
- Aynı anda birden fazla kişinin aynı kaydı düzenlemesi için kilitleme yoktur (tek kullanıcılı kullanım için tasarlandı).
- Arama ve filtreleme tarayıcıda yapılır; çok büyük veri setleri için sunucu tarafı sayfalama gerekir.
