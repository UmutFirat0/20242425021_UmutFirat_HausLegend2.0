<?php
require_once __DIR__ . '/includes/hesap.php';
require_once __DIR__ . '/includes/sabitler.php';
require_once __DIR__ . '/includes/gorev_kurallari.php';
$kullanici = giris_zorunlu();
$guardian = $kullanici['rol'] === 'Guardian';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    veri_kilitle();
    $kullanicilar = kayitlari_oku('kullanicilar');
    $sira = kayit_sirasi($kullanicilar, $kullanici['id']);
    $islem = form_verisi('islem');

    if ($islem !== 'parola' && !$guardian) {
        mesaj_ayarla('danger', 'Sınıf ve Kalkan Modu yalnızca Guardian hesapları içindir.');
        yonlendir('profil.php');
    }

    if ($islem === 'parola') {
        $yeni = form_verisi('yeni_parola');
        if (!password_verify(form_verisi('mevcut_parola'), $kullanicilar[$sira]['parola_hash'])) {
            mesaj_ayarla('danger', 'Mevcut parolanız yanlış.');
            yonlendir('profil.php');
        }
        if (($hata = parola_hatasi($yeni)) !== null) {
            mesaj_ayarla('danger', $hata);
            yonlendir('profil.php');
        }
        if ($yeni !== form_verisi('yeni_parola_tekrar')) {
            mesaj_ayarla('danger', 'Yeni parolalar birbiriyle aynı değil.');
            yonlendir('profil.php');
        }
        $kullanicilar[$sira]['parola_hash'] = password_hash($yeni, PASSWORD_DEFAULT);
        session_regenerate_id(true);
        mesaj_ayarla('success', 'Parolanız değiştirildi.');
    } elseif ($islem === 'sinif') {
        $sinif = form_verisi('sinif');
        if (!isset(SINIFLAR[$sinif])) {
            mesaj_ayarla('danger', 'Listeden bir uzmanlık sınıfı seçin.');
            yonlendir('profil.php');
        }
        if ($sinif === $kullanicilar[$sira]['sinif']) {
            mesaj_ayarla('danger', 'Zaten bu sınıftasınız.');
            yonlendir('profil.php');
        }
        $bitis = bekleme_bitisi($kullanicilar[$sira]['sinif_tarihi'] ?? null);
        if ($bitis !== null) {
            mesaj_ayarla('danger', 'Sınıfınızı haftada bir kez değiştirebilirsiniz. Yeni değişiklik: ' . $bitis);
            yonlendir('profil.php');
        }
        $kullanicilar[$sira]['sinif'] = $sinif;
        $kullanicilar[$sira]['sinif_tarihi'] = date('Y-m-d');
        mesaj_ayarla('success', 'Uzmanlık sınıfınız kaydedildi.');
    } elseif ($islem === 'kalkan_ac' || $islem === 'kalkan_kapat') {
        $bitis = bekleme_bitisi($kullanicilar[$sira]['kalkan_kapatma'] ?? null);
        if ($islem === 'kalkan_ac' && $bitis !== null) {
            mesaj_ayarla('danger', 'Kalkanı kapattıktan sonra 7 gün beklemelisiniz. Yeniden açabileceğiniz gün: ' . $bitis);
            yonlendir('profil.php');
        }
        $kullanicilar[$sira] = kalkan_ayarla($kullanicilar[$sira], $islem === 'kalkan_ac');
        mesaj_ayarla('success', $islem === 'kalkan_ac' ? 'Kalkan Modu açıldı.' : 'Kalkan Modu kapatıldı.');
    } else {
        mesaj_ayarla('danger', 'Geçersiz işlem.');
        yonlendir('profil.php');
    }

    veri_yaz('kullanicilar', $kullanicilar);
    yonlendir('profil.php');
}

$gecmis = array_filter(kayitlari_oku('gecmis'), fn($kayit) => $kayit['kullanici_id'] === $kullanici['id']);
$son_kayitlar = array_slice(array_reverse($gecmis), 0, 10);
$seri = guncel_seri($kullanici);
$sinif_adi = SINIFLAR[$kullanici['sinif'] ?? '']['ad'] ?? 'Seçilmedi';

require __DIR__ . '/includes/ust_menu.php';

$bilgiler = [
    'Kullanıcı Adı' => $kullanici['kullanici_adi'],
    'Rol' => $kullanici['rol']
];
if ($guardian) {
    $bilgiler['Rütbe'] = rutbe_bul($kullanici['rol'], $kullanici['toplam_xp']);
    $bilgiler['XP / Altın'] = $kullanici['toplam_xp'] . ' XP / ' . $kullanici['altin'] . ' Altın';
    $bilgiler['Uzmanlık Sınıfı'] = $sinif_adi;
    $bilgiler['Günlük Seri'] = $seri . ' gün';
    $bilgiler['Kalkan Modu'] = $kullanici['kalkan_modu'] ? 'Açık' : 'Kapalı';
}
?>
<div class="container-fluid pt-4 px-4">
    <div class="row g-4">
        <div class="col-md-6">
            <div class="bg-secondary rounded p-4 h-100">
                <h6 class="mb-4">Profilim</h6>
                <?php foreach ($bilgiler as $etiket => $deger): ?>
                    <div class="d-flex justify-content-between border-bottom border-dark py-2">
                        <span><?= e($etiket) ?></span>
                        <strong class="text-white"><?= e($deger) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($guardian): ?>
            <div class="col-md-6">
                <div class="bg-secondary rounded p-4 h-100">
                    <h6 class="mb-3">Uzmanlık Sınıfı</h6>
                    <p>Sınıfının odasındaki görevlerden +%<?= SINIF_BONUSU ?> XP alırsın. Haftada bir kez değiştirebilirsin.</p>
                    <form method="POST" action="profil.php" class="mb-4">
                        <select class="form-select bg-dark border-0 mb-2" name="sinif" required>
                            <option value="">Seçiniz</option>
                            <?php foreach (SINIFLAR as $anahtar => $sinif): ?>
                                <option value="<?= e($anahtar) ?>" <?= $kullanici['sinif'] === $anahtar ? 'selected' : '' ?>>
                                    <?= e($sinif['ad']) ?> (<?= e(ODALAR[$sinif['oda']]) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="islem" value="sinif" class="btn btn-primary w-100">Sınıfı Kaydet</button>
                    </form>

                    <h6 class="mb-3">Kalkan Modu</h6>
                    <p>Tatil veya sınav haftasında aç; serin donar: bozulmaz ama artmaz. Kapattıktan sonra 7 gün yeniden açılamaz. Şu anki seri bonusu: +%<?= seri_bonusu($seri) ?> XP.</p>
                    <form method="POST" action="profil.php">
                        <?php if ($kullanici['kalkan_modu']): ?>
                            <button type="submit" name="islem" value="kalkan_kapat" class="btn btn-warning w-100">Kalkanı Kapat</button>
                        <?php else: ?>
                            <button type="submit" name="islem" value="kalkan_ac" class="btn btn-info text-dark w-100">Kalkanı Aç</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="col-md-6">
            <div class="bg-secondary rounded p-4 h-100">
                <h6 class="mb-3">Parola Değiştir</h6>
                <form method="POST" action="profil.php">
                    <input type="password" class="form-control bg-dark border-0 mb-2" name="mevcut_parola" placeholder="Mevcut parola" autocomplete="current-password" required>
                    <input type="password" class="form-control bg-dark border-0 mb-2" name="yeni_parola" placeholder="Yeni parola (en az 8 karakter)" minlength="8" maxlength="72" autocomplete="new-password" required>
                    <input type="password" class="form-control bg-dark border-0 mb-3" name="yeni_parola_tekrar" placeholder="Yeni parola tekrar" minlength="8" maxlength="72" autocomplete="new-password" required>
                    <button type="submit" name="islem" value="parola" class="btn btn-primary w-100">Parolayı Değiştir</button>
                </form>
            </div>
        </div>

        <?php if ($guardian): ?>
            <div class="col-md-6">
                <div class="bg-secondary rounded p-4 h-100">
                    <h6 class="mb-4">Son Tamamladığım Görevler</h6>
                    <?php if (empty($son_kayitlar)): ?>
                        <p class="mb-0">Henüz kayıt eklenmedi</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table align-middle table-bordered table-hover mb-0">
                                <thead>
                                    <tr class="text-white">
                                        <th>Görev Adı</th>
                                        <th>XP</th>
                                        <th>Altın</th>
                                        <th>Tarih</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($son_kayitlar as $kayit): ?>
                                        <tr>
                                            <td><?= e($kayit['baslik']) ?></td>
                                            <td><?= (int) $kayit['xp'] ?></td>
                                            <td><?= (int) $kayit['altin'] ?></td>
                                            <td><?= e(date('d.m.Y H:i', strtotime($kayit['tarih']))) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/alt_bilgi.php'; ?>