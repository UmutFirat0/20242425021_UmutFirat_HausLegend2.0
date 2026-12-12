<?php

define('VERI_KLASORU', __DIR__ . '/../data/');

date_default_timezone_set('Europe/Istanbul');

function veri_hatasi(string $mesaj): void
{
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><title>Veri Hatası</title></head><body>';
    echo '<h2>Veri hatası</h2>';
    echo '<p>' . htmlspecialchars($mesaj) . '</p>';
    echo '<p>İşlem durduruldu, mevcut veriler değiştirilmedi.</p>';
    echo '</body></html>';
    exit();
}

function veri_oku(string $ad): array
{
    $yol = VERI_KLASORU . $ad . '.json';

    if (!is_file($yol)) {
        veri_hatasi("$ad.json dosyası bulunamadı.");
    }

    $icerik = file_get_contents($yol);
    if ($icerik === false) {
        veri_hatasi("$ad.json dosyası okunamadı.");
    }

    $veri = json_decode($icerik, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($veri)) {
        veri_hatasi("$ad.json dosyasının biçimi bozuk. Dosyayı düzeltin veya yedeğinden geri yükleyin.");
    }

    return $veri;
}

function kayitlari_oku(string $ad): array
{
    $liste = veri_oku($ad);

    foreach ($liste as $kayit) {
        if (!is_array($kayit) || empty($kayit['id'])) {
            veri_hatasi("$ad.json içinde \"id\" alanı olmayan bir kayıt var.");
        }
    }

    return $liste;
}

function veri_yaz(string $ad, array $veri): void
{
    $json = json_encode($veri, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        veri_hatasi("$ad.json için veri hazırlanamadı.");
    }

    $yol = VERI_KLASORU . $ad . '.json';
    $gecici = $yol . '.tmp';

    if (file_put_contents($gecici, $json) === false || !rename($gecici, $yol)) {
        veri_hatasi("$ad.json dosyasına yazılamadı. data klasörünün yazma iznini kontrol edin.");
    }
}

function veri_kilitle(): void
{
    static $kilit = null;

    if ($kilit === null) {
        $kilit = fopen(VERI_KLASORU . '.kilit', 'c');
        if ($kilit === false || !flock($kilit, LOCK_EX)) {
            veri_hatasi('Veri kilidi alınamadı. data klasörünün yazma iznini kontrol edin.');
        }
    }
}

function yeni_id(string $onek): string
{
    return $onek . '_' . bin2hex(random_bytes(6));
}

function kayit_sirasi(array $liste, string $id): ?int
{
    foreach ($liste as $sira => $kayit) {
        if ($kayit['id'] === $id) {
            return $sira;
        }
    }
    return null;
}