# HausLegend 2.0

Ortak evde yaşayan öğrenci ve ailelerin ev işlerini RPG görevlerine dönüştüren PHP web uygulaması. Veriler veritabanı yerine JSON dosyalarında tutulur.

## Çalışan özellikler

- `password_hash` / `password_verify` ile giriş, oturum kontrolü ve çıkış
- Legend Master: görev ekleme, listeleme, güncelleme ve silme
- Giriş ekranından hesap başvurusu; Legend Master onaylayınca Guardian hesabı oluşur, reddederse başvuru silinir
- Legend Master: kullanıcı onaylama, güncelleme, parola değiştirme ve silme
- Her kullanıcı profilinden kendi parolasını değiştirebilir
- Guardian: görev üstlenme, alt maddeleri işaretleme, tamamlayıp XP ve Altın kazanma
- Ev Boss'u: Guardian'lar alt maddeleri birlikte bitirir, ödül katkıya göre paylaşılır
- Ters İhale: daha düşük Altın teklifi verilir, Legend Master ihaleyi bitirince görev en düşük teklife atanır
- Rutin görevler tekrar günü dolunca yeniden "Bekliyor" olur
- Profil: uzmanlık sınıfı seçme (sınıfının odasında +%20 XP, haftada bir değiştirilir), tamamlanan görev geçmişi
- Günlük seri: üst üste her gün için +%10, en fazla +%50 bonus XP
- Kalkan Modu: açıkken seri donar (bozulmaz, artmaz); kapattıktan sonra 7 gün yeniden açılamaz
- Güç kartları: 2x XP İksiri, Görev Pas Geçme, Süre Uzatma (seri kurtarma)
- Ortak Ev Kumbarası: Legend Master hedef ekler, Guardian'lar Altın katkısı yapar
- Ödül Dükkanı: Guardian kendi Altınıyla kişisel ödül alır; Legend Master ödül ekler, siler ve teslim edildi olarak işaretler
- Açık / koyu görünüm ve sonraki rütbeye ilerleme çubuğu
- Skor tablosu: haftanın MVP'si, esprili unvanlar ve haftalık XP grafiği
- Oda can barları, Genel Ev Canı ve rütbe
- Görevleri oda, tür ve duruma göre filtreleme, favori işaretleme
- 6 tema (Klasik ve 5 oyun esintili tasarım), her temada 4 renk paleti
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

Tüm CSS, JavaScript ve ikon dosyaları `assets` klasöründedir; uygulama internet olmadan çalışır.

## Deneme hesapları (yalnızca bu projeye ait)

| Kullanıcı adı | Parola | Rol |
|---|---|---|
| master | Master123! | Legend Master |
| shadow | Guardian123! | Guardian |
| frost | Guardian123! | Guardian |
| nova | Guardian123! | Guardian |
| rookie | Guardian123! | Guardian |

Onay bekleyen örnek başvurular `pixel` ve `luna` (parola Guardian123!); Legend Master onaylayınca giriş yapabilirler.

## Veri dosyaları

- `data/kullanicilar.json`
- `data/basvurular.json`
- `data/gorevler.json`
- `data/gecmis.json`
- `data/ekonomi.json`

`data` klasörü web erişimine kapalıdır (`.htaccess` ve `router.php`).

## localStorage

| Anahtar | İçerik |
|---|---|
| `hl_filtre` | Seçili oda, tür, durum ve favori filtresi |
| `hl_favoriler` | Favori görevlerin kimlikleri |
| `hl_tema` | Seçili tema |
| `hl_palet` | Her tema için seçili renk paleti |
| `hl_mod` | Açık veya koyu görünüm |

Parola ve yetki bilgisi `localStorage` içinde saklanmaz.

## Bilinen eksikler

- Unutulan parolayı yalnızca Legend Master sıfırlayabilir; e-posta ile sıfırlama yoktur.
- Profil fotoğrafı yükleme yoktur.

## Arayüz şablonu

DarkPan (HTML Codex). Lisans: `LICENSE.txt`.