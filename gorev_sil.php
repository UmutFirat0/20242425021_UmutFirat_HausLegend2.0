<?php
require_once __DIR__ . '/includes/oturum.php';
master_zorunlu();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    yonlendir('gorev_islemleri.php');
}

veri_kilitle();
$gorevler = kayitlari_oku('gorevler');
$gorev_sira = kayit_sirasi($gorevler, form_verisi('id'));

if ($gorev_sira === null) {
    mesaj_ayarla('danger', 'Silinecek görev bulunamadı. Hiçbir veri değiştirilmedi.');
} else {
    $baslik = $gorevler[$gorev_sira]['baslik'];
    array_splice($gorevler, $gorev_sira, 1);
    veri_yaz('gorevler', $gorevler);
    mesaj_ayarla('success', '"' . $baslik . '" görevi silindi.');
}

yonlendir('gorev_islemleri.php');