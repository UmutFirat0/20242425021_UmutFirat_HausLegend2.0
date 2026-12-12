# HausLegend 2.0

Ortak evde yaşayan öğrenci ve ailelerin ev işlerini RPG görevlerine dönüştüren PHP web uygulaması. Veriler veritabanı yerine JSON dosyalarında tutulur.

## Çalışan özellikler

- `password_hash` / `password_verify` ile giriş, oturum kontrolü ve çıkış
- Legend Master: görev ekleme, listeleme, güncelleme ve silme
- Guardian: görev üstlenme, alt maddeleri işaretleme, tamamlayıp XP ve Altın kazanma
- Oda can barları, Genel Ev Canı, rütbe ve skor tablosu
- Görevleri oda, tür ve duruma göre filtreleme, favori işaretleme, tema rengi
- PHP tarafında doğrulama, işlem mesajları ve bozuk JSON koruması

## Çalıştırma

PHP 8.0 veya üstü gerekir. MySQL gerekmez.

1. Proje klasörünü `hauslegend` adıyla kopyalayın:
   - XAMPP: `C:\xampp\htdocs\hauslegend`
   - MAMP: `/Applications/MAMP/htdocs/hauslegend`
2. Apache'yi başlatın.
3. Adresi açın:
   - XAMPP (port 80): `http://localhost/hauslegend/giris.php`
   - MAMP (port 8888): `http://localhost:8888/hauslegend/giris.php`

Alternatif: proje klasöründe `php -S localhost:8000 router.php` komutunu çalıştırıp `http://localhost:8000/giris.php` adresini açın.

İkonlar, jQuery ve Bootstrap JavaScript CDN'den yüklendiği için internet bağlantısı gerekir.

## Deneme hesapları (yalnızca bu projeye ait)

| Kullanıcı adı | Parola | Rol |
|---|---|---|
| master | Master123! | Legend Master |
| guardian1 | Guardian123! | Guardian |
| guardian2 | Guardian123! | Guardian |

## Veri dosyaları

- `data/kullanicilar.json`
- `data/gorevler.json`
- `data/gecmis.json`

`data` klasörü web erişimine kapalıdır (`.htaccess` ve `router.php`).

## localStorage

| Anahtar | İçerik |
|---|---|
| `hl_filtre` | Seçili oda, tür, durum ve favori filtresi |
| `hl_favoriler` | Favori görevlerin kimlikleri |
| `hl_tema` | Tema rengi |

Parola ve yetki bilgisi `localStorage` içinde saklanmaz.

## Bilinen eksikler

- Ev Boss'u ve Ters İhale görevleri eklenebiliyor ama henüz üstlenilemiyor.
- Rutin görevler süresi dolunca otomatik yenilenmiyor.
- Sınıf, seri, kalkan modu, güç kartları, kumbara, haftalık MVP, profil ve kullanıcı yönetimi henüz yok.

## Arayüz şablonu

DarkPan (HTML Codex). Lisans: `LICENSE.txt`.