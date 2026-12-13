<?php
require_once __DIR__ . '/oturum.php';

function kullanici_adi_hatasi(string $ad): ?string
{
    if (strlen($ad) < 3 || strlen($ad) > 20 || !ctype_alnum(str_replace('_', '', $ad))) {
        return 'Kullanıcı adı 3-20 karakter olmalı; İngilizce harf, rakam ve alt çizgi kullanın.';
    }
    return null;
}

function parola_hatasi(string $parola): ?string
{
    if (strlen($parola) < 8 || strlen($parola) > 72) {
        return 'Parola 8 ile 72 karakter arasında olmalı.';
    }
    return null;
}

function ad_kullaniliyor(array $liste, string $ad, string $haric_id = ''): bool
{
    foreach ($liste as $kayit) {
        if ($kayit['id'] !== $haric_id && strcasecmp($kayit['kullanici_adi'], $ad) === 0) {
            return true;
        }
    }
    return false;
}

function yeni_kullanici(string $ad, string $parola_hash): array
{
    return [
        'id' => yeni_id('k'),
        'kullanici_adi' => $ad,
        'parola_hash' => $parola_hash,
        'rol' => 'Guardian',
        'toplam_xp' => 0,
        'altin' => 0,
        'sinif' => '',
        'seri' => 0,
        'son_gorev_tarihi' => null,
        'kalkan_modu' => false,
        'guc_kartlari' => []
    ];
}