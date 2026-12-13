<?php
require_once __DIR__ . '/../config/veri_yonetimi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($deger): string
{
    return htmlspecialchars((string) $deger, ENT_QUOTES, 'UTF-8');
}

function form_verisi(string $ad): string
{
    $deger = $_POST[$ad] ?? '';
    if (!is_string($deger)) {
        return '';
    }
    return str_contains($ad, 'parola') ? $deger : trim($deger);
}

function yonlendir(string $adres): void
{
    header('Location: ' . $adres);
    exit();
}

function mesaj_ayarla(string $tur, string $metin): void
{
    $_SESSION['mesaj'] = ['tur' => $tur, 'metin' => $metin];
}

function mesaj_goster(): void
{
    if (isset($_SESSION['mesaj'])) {
        echo '<div class="alert alert-' . e($_SESSION['mesaj']['tur']) . '" role="alert">'
            . e($_SESSION['mesaj']['metin']) . '</div>';
        unset($_SESSION['mesaj']);
    }
}

function aktif_kullanici(): ?array
{
    if (empty($_SESSION['kullanici_id'])) {
        return null;
    }

    $kullanicilar = kayitlari_oku('kullanicilar');
    $sira = kayit_sirasi($kullanicilar, $_SESSION['kullanici_id']);

    return $sira === null ? null : $kullanicilar[$sira];
}

function giris_zorunlu(): array
{
    $kullanici = aktif_kullanici();
    if ($kullanici === null) {
        $_SESSION = [];
        yonlendir('giris.php');
    }
    return $kullanici;
}

function master_zorunlu(): array
{
    $kullanici = giris_zorunlu();
    if ($kullanici['rol'] !== 'Legend Master') {
        mesaj_ayarla('danger', 'Bu işlem için Legend Master yetkisi gerekir.');
        yonlendir('index.php');
    }
    return $kullanici;
}

function rutbe_bul(string $rol, int $xp): string
{
    $rutbe_listesi = [
        'baslangic' => 'Squire (Çırak Muhafız)',
        'orta' => 'Guardian (Ev Muhafızı)',
        'zirve' => 'Legend (Ev Efsanesi)'
    ];

    if ($rol === 'Legend Master') {
        return 'Legend Master';
    }
    if ($xp >= 101) {
        return $rutbe_listesi['zirve'];
    }
    if ($xp >= 41) {
        return $rutbe_listesi['orta'];
    }
    return $rutbe_listesi['baslangic'];
}