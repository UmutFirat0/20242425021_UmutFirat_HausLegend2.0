<?php
require_once __DIR__ . '/oturum.php';
require_once __DIR__ . '/sabitler.php';

function rutinleri_yenile(array $gorevler): array
{
    $bugun = date('Y-m-d');

    foreach ($gorevler as $sira => $gorev) {
        if ($gorev['tur'] !== 'rutin' || $gorev['durum'] !== 'tamamlandi' || empty($gorev['son_tamamlanma'])) {
            continue;
        }
        $yenilenme = date('Y-m-d', strtotime($gorev['son_tamamlanma'] . ' +' . $gorev['tekrar_gun'] . ' days'));
        if ($bugun < $yenilenme) {
            continue;
        }
        $gorevler[$sira]['durum'] = 'bekliyor';
        $gorevler[$sira]['ustlenen_id'] = null;
        foreach (array_keys($gorev['alt_maddeler']) as $madde_sira) {
            $gorevler[$sira]['alt_maddeler'][$madde_sira]['tamamlandi'] = false;
            $gorevler[$sira]['alt_maddeler'][$madde_sira]['tamamlayan_id'] = null;
        }
    }

    return $gorevler;
}

function gorevleri_getir(): array
{
    veri_kilitle();
    $gorevler = kayitlari_oku('gorevler');
    $guncel = rutinleri_yenile($gorevler);

    if ($guncel !== $gorevler) {
        veri_yaz('gorevler', $guncel);
    }

    return $guncel;
}

function boss_cani(array $gorev): int
{
    $toplam = count($gorev['alt_maddeler']);
    if ($toplam === 0) {
        return 0;
    }
    $kalan = count(array_filter($gorev['alt_maddeler'], fn($madde) => !$madde['tamamlandi']));
    return (int) ceil($kalan * 100 / $toplam);
}

function bekleme_bitisi(?string $tarih): ?string
{
    if (empty($tarih)) {
        return null;
    }
    $bitis = date('Y-m-d', strtotime($tarih . ' +7 days'));
    return $bitis > date('Y-m-d') ? date('d.m.Y', strtotime($bitis)) : null;
}

function dun(): string
{
    return date('Y-m-d', strtotime('-1 day'));
}

function seri_bozuldu(array $kullanici): bool
{
    return !$kullanici['kalkan_modu'] && ($kullanici['son_gorev_tarihi'] ?? '') < dun();
}

function guncel_seri(array $kullanici): int
{
    return seri_bozuldu($kullanici) ? 0 : $kullanici['seri'];
}

function seri_ilerlet(array $kullanici): array
{
    $bugun = date('Y-m-d');

    if (!$kullanici['kalkan_modu'] && $kullanici['son_gorev_tarihi'] !== $bugun) {
        $kullanici['seri'] = guncel_seri($kullanici) + 1;
        $kullanici['son_gorev_tarihi'] = $bugun;
    }

    return $kullanici;
}

function seri_bonusu(int $seri): int
{
    return min(50, max(0, $seri - 1) * 10);
}

function bonus_yuzdesi(array $kullanici, array $gorev): int
{
    $sinif_odasi = SINIFLAR[$kullanici['sinif'] ?? '']['oda'] ?? '';
    $sinif_bonusu = $sinif_odasi === $gorev['oda'] ? SINIF_BONUSU : 0;

    return seri_bonusu($kullanici['seri']) + $sinif_bonusu;
}

function kalkan_ayarla(array $kullanici, bool $acik): array
{
    if ($kullanici['kalkan_modu'] === $acik) {
        return $kullanici;
    }

    if ($acik) {
        if (seri_bozuldu($kullanici)) {
            $kullanici['seri'] = 0;
        }
    } else {
        $kullanici['kalkan_kapatma'] = date('Y-m-d');
        if ($kullanici['seri'] > 0 && $kullanici['son_gorev_tarihi'] < dun()) {
            $kullanici['son_gorev_tarihi'] = dun();
        }
    }

    $kullanici['kalkan_modu'] = $acik;
    return $kullanici;
}

function odul_ver(array &$kullanicilar, array &$gecmis, string $kullanici_id, array $gorev, int $xp, int $altin): int
{
    $sira = kayit_sirasi($kullanicilar, $kullanici_id);
    if ($sira === null) {
        return 0;
    }

    $kullanicilar[$sira] = seri_ilerlet($kullanicilar[$sira]);
    $xp += (int) round($xp * bonus_yuzdesi($kullanicilar[$sira], $gorev) / 100);

    if (!empty($kullanicilar[$sira]['xp_iksiri'])) {
        $xp *= 2;
        $kullanicilar[$sira]['xp_iksiri'] = false;
    }

    $kullanicilar[$sira]['toplam_xp'] += $xp;
    $kullanicilar[$sira]['altin'] += $altin;

    $gecmis[] = [
        'id' => yeni_id('i'),
        'kullanici_id' => $kullanici_id,
        'gorev_id' => $gorev['id'],
        'baslik' => $gorev['baslik'],
        'xp' => $xp,
        'altin' => $altin,
        'tarih' => date('Y-m-d H:i:s')
    ];

    return $xp;
}

function boss_odulu_dagit(array &$kullanicilar, array &$gecmis, array $gorev, string $son_vuran): void
{
    $katkilar = array_count_values(array_column($gorev['alt_maddeler'], 'tamamlayan_id'));
    $toplam = count($gorev['alt_maddeler']);
    $paylar = [];

    foreach ($katkilar as $id => $adet) {
        $paylar[$id] = [
            'xp' => intdiv($gorev['xp'] * $adet, $toplam),
            'altin' => intdiv($gorev['altin'] * $adet, $toplam)
        ];
    }

    $paylar[$son_vuran]['xp'] += $gorev['xp'] - array_sum(array_column($paylar, 'xp'));
    $paylar[$son_vuran]['altin'] += $gorev['altin'] - array_sum(array_column($paylar, 'altin'));

    foreach ($paylar as $id => $pay) {
        odul_ver($kullanicilar, $gecmis, $id, $gorev, $pay['xp'], $pay['altin']);
    }
}