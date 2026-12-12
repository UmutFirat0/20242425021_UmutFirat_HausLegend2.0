<?php
require_once __DIR__ . '/includes/oturum.php';
$kullanici = giris_zorunlu();

function geri_don(string $tur, string $metin): void
{
    mesaj_ayarla($tur, $metin);
    yonlendir('index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    yonlendir('index.php');
}

if ($kullanici['rol'] !== 'Guardian') {
    geri_don('danger', 'Görevleri yalnızca Guardian hesapları üstlenip tamamlayabilir.');
}

veri_kilitle();
$gorevler = kayitlari_oku('gorevler');
$kullanicilar = kayitlari_oku('kullanicilar');
$gecmis = kayitlari_oku('gecmis');

$gorev_sira = kayit_sirasi($gorevler, form_verisi('id'));
if ($gorev_sira === null) {
    geri_don('danger', 'Görev bulunamadı. Hiçbir veri değiştirilmedi.');
}

$gorev = $gorevler[$gorev_sira];
$islem = form_verisi('islem');

if ($gorev['tur'] === 'boss' || $gorev['tur'] === 'ihale') {
    geri_don('warning', 'Bu görev türü sonraki adımda açılacak.');
}

if ($islem === 'ustlen') {
    if ($gorev['durum'] !== 'bekliyor') {
        geri_don('danger', 'Bu görev zaten üstlenilmiş veya tamamlanmış.');
    }
    $gorevler[$gorev_sira]['durum'] = 'ustlenildi';
    $gorevler[$gorev_sira]['ustlenen_id'] = $kullanici['id'];
    veri_yaz('gorevler', $gorevler);
    geri_don('success', 'Görevi üstlendiniz.');
}

if ($gorev['durum'] !== 'ustlenildi' || $gorev['ustlenen_id'] !== $kullanici['id']) {
    geri_don('danger', 'Bu işlem için önce görevi üstlenmiş olmalısınız.');
}

if ($islem === 'madde') {
    $madde_sira = kayit_sirasi($gorev['alt_maddeler'], form_verisi('madde_id'));
    if ($madde_sira === null) {
        geri_don('danger', 'Alt madde bulunamadı. Hiçbir veri değiştirilmedi.');
    }
    $gorevler[$gorev_sira]['alt_maddeler'][$madde_sira]['tamamlandi'] = true;
    $gorevler[$gorev_sira]['alt_maddeler'][$madde_sira]['tamamlayan_id'] = $kullanici['id'];
    veri_yaz('gorevler', $gorevler);
    geri_don('success', 'Alt madde tamamlandı.');
}

if ($islem === 'tamamla') {
    foreach ($gorev['alt_maddeler'] as $madde) {
        if (!$madde['tamamlandi']) {
            geri_don('danger', 'Önce tüm alt maddeleri tamamlayın.');
        }
    }

    $gorevler[$gorev_sira]['durum'] = 'tamamlandi';
    $gorevler[$gorev_sira]['son_tamamlanma'] = date('Y-m-d');

    $kullanici_sira = kayit_sirasi($kullanicilar, $kullanici['id']);
    $kullanicilar[$kullanici_sira]['toplam_xp'] += $gorev['xp'];
    $kullanicilar[$kullanici_sira]['altin'] += $gorev['altin'];

    $gecmis[] = [
        'id' => yeni_id('i'),
        'kullanici_id' => $kullanici['id'],
        'gorev_id' => $gorev['id'],
        'baslik' => $gorev['baslik'],
        'xp' => $gorev['xp'],
        'altin' => $gorev['altin'],
        'tarih' => date('Y-m-d H:i:s')
    ];

    veri_yaz('gorevler', $gorevler);
    veri_yaz('kullanicilar', $kullanicilar);
    veri_yaz('gecmis', $gecmis);
    geri_don('success', 'Görev tamamlandı: +' . $gorev['xp'] . ' XP, +' . $gorev['altin'] . ' Altın.');
}

geri_don('danger', 'Geçersiz işlem.');