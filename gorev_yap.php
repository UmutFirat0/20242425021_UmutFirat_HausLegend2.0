<?php
require_once __DIR__ . '/includes/oturum.php';
require_once __DIR__ . '/includes/gorev_kurallari.php';
$kullanici = giris_zorunlu();

function geri_don(string $tur, string $metin): void
{
    mesaj_ayarla($tur, $metin);
    yonlendir('index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    yonlendir('index.php');
}

$islem = form_verisi('islem');

if ($islem === 'ihale_bitir') {
    if ($kullanici['rol'] !== 'Legend Master') {
        geri_don('danger', 'İhaleyi yalnızca Legend Master bitirebilir.');
    }
} elseif ($kullanici['rol'] !== 'Guardian') {
    geri_don('danger', 'Görevleri yalnızca Guardian hesapları üstlenip tamamlayabilir.');
}

$gorevler = gorevleri_getir();
$kullanicilar = kayitlari_oku('kullanicilar');
$gecmis = kayitlari_oku('gecmis');

$gorev_sira = kayit_sirasi($gorevler, form_verisi('id'));
if ($gorev_sira === null) {
    geri_don('danger', 'Görev bulunamadı. Hiçbir veri değiştirilmedi.');
}

$gorev = $gorevler[$gorev_sira];
$benim = $gorev['durum'] === 'ustlenildi' && $gorev['ustlenen_id'] === $kullanici['id'];

if ($gorev['durum'] === 'tamamlandi') {
    geri_don('danger', 'Bu görev zaten tamamlanmış.');
}

if ($islem === 'teklif') {
    if ($gorev['tur'] !== 'ihale' || $gorev['durum'] !== 'bekliyor') {
        geri_don('danger', 'Bu görev için teklif verilemez.');
    }
    $tavan = ($gorev['ihale_teklif'] ?? $gorev['altin'] + 1) - 1;
    if ($tavan < 1) {
        geri_don('danger', 'Daha düşük bir teklif verilemez.');
    }
    $teklif = filter_var(form_verisi('teklif'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $tavan]]);
    if ($teklif === false) {
        geri_don('danger', 'Teklif 1 ile ' . $tavan . ' arasında bir tam sayı olmalı.');
    }
    $gorevler[$gorev_sira]['ihale_teklif'] = $teklif;
    $gorevler[$gorev_sira]['ihale_sahibi'] = $kullanici['id'];
    veri_yaz('gorevler', $gorevler);
    geri_don('success', 'Teklifiniz kaydedildi: ' . $teklif . ' Altın.');
}

if ($islem === 'ihale_bitir') {
    if ($gorev['tur'] !== 'ihale' || $gorev['durum'] !== 'bekliyor' || $gorev['ihale_sahibi'] === null) {
        geri_don('danger', 'Bitirilebilecek bir ihale yok.');
    }
    $gorevler[$gorev_sira]['durum'] = 'ustlenildi';
    $gorevler[$gorev_sira]['ustlenen_id'] = $gorev['ihale_sahibi'];
    veri_yaz('gorevler', $gorevler);
    geri_don('success', 'İhale bitti, görev en düşük teklifi verene atandı.');
}

if ($islem === 'ustlen') {
    if ($gorev['tur'] === 'boss' || $gorev['tur'] === 'ihale') {
        geri_don('danger', 'Bu görev türü doğrudan üstlenilemez.');
    }
    if ($gorev['durum'] !== 'bekliyor') {
        geri_don('danger', 'Bu görev zaten üstlenilmiş veya tamamlanmış.');
    }
    $gorevler[$gorev_sira]['durum'] = 'ustlenildi';
    $gorevler[$gorev_sira]['ustlenen_id'] = $kullanici['id'];
    veri_yaz('gorevler', $gorevler);
    geri_don('success', 'Görevi üstlendiniz.');
}

if ($islem === 'madde') {
    if ($gorev['tur'] !== 'boss' && !$benim) {
        geri_don('danger', 'Bu işlem için önce görevi üstlenmiş olmalısınız.');
    }
    $madde_sira = kayit_sirasi($gorev['alt_maddeler'], form_verisi('madde_id'));
    if ($madde_sira === null) {
        geri_don('danger', 'Alt madde bulunamadı. Hiçbir veri değiştirilmedi.');
    }
    if ($gorev['alt_maddeler'][$madde_sira]['tamamlandi']) {
        geri_don('danger', 'Bu alt madde zaten tamamlanmış.');
    }
    $gorevler[$gorev_sira]['alt_maddeler'][$madde_sira]['tamamlandi'] = true;
    $gorevler[$gorev_sira]['alt_maddeler'][$madde_sira]['tamamlayan_id'] = $kullanici['id'];

    if ($gorev['tur'] !== 'boss') {
        veri_yaz('gorevler', $gorevler);
        geri_don('success', 'Alt madde tamamlandı.');
    }

    $can = boss_cani($gorevler[$gorev_sira]);
    if ($can > 0) {
        veri_yaz('gorevler', $gorevler);
        geri_don('success', 'Boss hasar aldı! Kalan can: %' . $can);
    }

    $gorevler[$gorev_sira]['durum'] = 'tamamlandi';
    $gorevler[$gorev_sira]['son_tamamlanma'] = date('Y-m-d');
    boss_odulu_dagit($kullanicilar, $gecmis, $gorevler[$gorev_sira], $kullanici['id']);

    veri_yaz('gorevler', $gorevler);
    veri_yaz('kullanicilar', $kullanicilar);
    veri_yaz('gecmis', $gecmis);
    geri_don('success', 'Ev Boss\'u devrildi! Ödül katkı verenlere paylaştırıldı.');
}

if ($islem === 'tamamla') {
    if (!$benim) {
        geri_don('danger', 'Bu işlem için önce görevi üstlenmiş olmalısınız.');
    }
    foreach ($gorev['alt_maddeler'] as $madde) {
        if (!$madde['tamamlandi']) {
            geri_don('danger', 'Önce tüm alt maddeleri tamamlayın.');
        }
    }

    $altin = $gorev['tur'] === 'ihale' ? ($gorev['ihale_teklif'] ?? $gorev['altin']) : $gorev['altin'];
    $gorevler[$gorev_sira]['durum'] = 'tamamlandi';
    $gorevler[$gorev_sira]['son_tamamlanma'] = date('Y-m-d');
    $kazanilan = odul_ver($kullanicilar, $gecmis, $kullanici['id'], $gorev, $gorev['xp'], $altin);
    $bonus = $kazanilan - $gorev['xp'];

    veri_yaz('gorevler', $gorevler);
    veri_yaz('kullanicilar', $kullanicilar);
    veri_yaz('gecmis', $gecmis);
    geri_don('success', 'Görev tamamlandı: +' . $kazanilan . ' XP, +' . $altin . ' Altın.' . ($bonus > 0 ? ' (Bonus: +' . $bonus . ' XP)' : ''));
}

geri_don('danger', 'Geçersiz işlem.');