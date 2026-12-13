<?php
require_once __DIR__ . '/includes/oturum.php';
$kullanici = giris_zorunlu();
$guardian = $kullanici['rol'] === 'Guardian';

function odul_don(string $tur, string $metin): void
{
    mesaj_ayarla($tur, $metin);
    yonlendir('oduller.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    veri_kilitle();
}

$ekonomi = veri_oku('ekonomi') + ['oduller' => [], 'alimlar' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = form_verisi('islem');

    if ($islem === 'al') {
        if (!$guardian) {
            odul_don('danger', 'Ödülleri yalnızca Guardian hesapları alabilir.');
        }
        $sira = kayit_sirasi($ekonomi['oduller'], form_verisi('id'));
        if ($sira === null) {
            odul_don('danger', 'Ödül bulunamadı. Hiçbir veri değiştirilmedi.');
        }
        $odul = $ekonomi['oduller'][$sira];
        $kullanicilar = kayitlari_oku('kullanicilar');
        $ben = kayit_sirasi($kullanicilar, $kullanici['id']);
        if ($kullanicilar[$ben]['altin'] < $odul['fiyat']) {
            odul_don('danger', 'Bu ödül için ' . $odul['fiyat'] . ' Altın gerekiyor.');
        }
        $kullanicilar[$ben]['altin'] -= $odul['fiyat'];
        $ekonomi['alimlar'][] = [
            'id' => yeni_id('s'),
            'kullanici_id' => $kullanici['id'],
            'ad' => $odul['ad'],
            'fiyat' => $odul['fiyat'],
            'tarih' => date('Y-m-d H:i:s'),
            'teslim' => false
        ];
        veri_yaz('kullanicilar', $kullanicilar);
        veri_yaz('ekonomi', $ekonomi);
        odul_don('success', $odul['ad'] . ' alındı. Legend Master teslim edecek.');
    }

    if ($guardian) {
        odul_don('danger', 'Bu işlemi yalnızca Legend Master yapabilir.');
    }

    if ($islem === 'ekle') {
        $ad = form_verisi('ad');
        $aciklama = form_verisi('aciklama');
        $fiyat = filter_var(form_verisi('fiyat'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
        if ($ad === '' || strlen($ad) > 100) {
            odul_don('danger', 'Ödül adı boş bırakılamaz ve çok uzun olamaz.');
        }
        if (strlen($aciklama) > 300) {
            odul_don('danger', 'Açıklama çok uzun.');
        }
        if ($fiyat === false) {
            odul_don('danger', 'Fiyat 1 ile 10000 arasında bir tam sayı olmalı.');
        }
        $ekonomi['oduller'][] = ['id' => yeni_id('o'), 'ad' => $ad, 'aciklama' => $aciklama, 'fiyat' => $fiyat];
        veri_yaz('ekonomi', $ekonomi);
        odul_don('success', 'Yeni ödül eklendi.');
    }

    if ($islem === 'sil') {
        $sira = kayit_sirasi($ekonomi['oduller'], form_verisi('id'));
        if ($sira === null) {
            odul_don('danger', 'Ödül bulunamadı. Hiçbir veri değiştirilmedi.');
        }
        array_splice($ekonomi['oduller'], $sira, 1);
        veri_yaz('ekonomi', $ekonomi);
        odul_don('success', 'Ödül silindi.');
    }

    if ($islem === 'teslim') {
        $sira = kayit_sirasi($ekonomi['alimlar'], form_verisi('id'));
        if ($sira === null) {
            odul_don('danger', 'Kayıt bulunamadı. Hiçbir veri değiştirilmedi.');
        }
        $ekonomi['alimlar'][$sira]['teslim'] = true;
        veri_yaz('ekonomi', $ekonomi);
        odul_don('success', 'Ödül teslim edildi olarak işaretlendi.');
    }

    odul_don('danger', 'Geçersiz işlem.');
}

$adlar = array_column(kayitlari_oku('kullanicilar'), 'kullanici_adi', 'id');
$alimlar = array_reverse($ekonomi['alimlar']);
if ($guardian) {
    $alimlar = array_filter($alimlar, fn($alim) => $alim['kullanici_id'] === $kullanici['id']);
}

require __DIR__ . '/includes/ust_menu.php';
?>
<div class="container-fluid pt-4 px-4">
    <div class="row g-4">
        <div class="col-12">
            <div class="bg-secondary rounded p-4">
                <h6 class="mb-3">Ödül Dükkanı</h6>
                <?php if ($guardian): ?>
                    <p>Kasandaki Altın: <strong class="text-white"><?= (int) $kullanici['altin'] ?></strong></p>
                <?php else: ?>
                    <form method="POST" action="oduller.php" class="row g-2 mb-4">
                        <div class="col-md-3">
                            <input type="text" class="form-control bg-dark border-0" name="ad" placeholder="Ödül adı" maxlength="50" required>
                        </div>
                        <div class="col-md-5">
                            <input type="text" class="form-control bg-dark border-0" name="aciklama" placeholder="Açıklama" maxlength="150">
                        </div>
                        <div class="col-md-2">
                            <input type="number" class="form-control bg-dark border-0" name="fiyat" placeholder="Altın" min="1" max="10000" required>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" name="islem" value="ekle" class="btn btn-primary w-100">Ödül Ekle</button>
                        </div>
                    </form>
                <?php endif; ?>

                <?php if (empty($ekonomi['oduller'])): ?>
                    <p class="mb-0">Henüz kayıt eklenmedi</p>
                <?php endif; ?>

                <div class="row g-3">
                    <?php foreach ($ekonomi['oduller'] as $odul): ?>
                        <div class="col-sm-6 col-xl-3">
                            <div class="bg-dark rounded p-3 h-100 d-flex flex-column text-center">
                                <i class="fa fa-gift fa-2x text-primary mb-2"></i>
                                <h6><?= e($odul['ad']) ?></h6>
                                <p class="flex-grow-1"><?= e($odul['aciklama']) ?></p>
                                <p class="mb-2"><?= (int) $odul['fiyat'] ?> Altın</p>
                                <form method="POST" action="oduller.php"<?= $guardian ? '' : ' onsubmit="return confirm(\'Bu ödülü silmek istediğinize emin misiniz?\');"' ?>>
                                    <input type="hidden" name="id" value="<?= e($odul['id']) ?>">
                                    <?php if ($guardian): ?>
                                        <button type="submit" name="islem" value="al" class="btn btn-primary w-100" <?= $kullanici['altin'] < $odul['fiyat'] ? 'disabled' : '' ?>>Satın Al</button>
                                    <?php else: ?>
                                        <button type="submit" name="islem" value="sil" class="btn btn-danger w-100">Sil</button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="bg-secondary rounded p-4">
                <h6 class="mb-4"><?= $guardian ? 'Aldığım Ödüller' : 'Satın Alınan Ödüller' ?></h6>
                <?php if (empty($alimlar)): ?>
                    <p class="mb-0">Henüz kayıt eklenmedi</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle table-bordered table-hover mb-0">
                            <thead>
                                <tr class="text-white">
                                    <th>Ödül</th>
                                    <th>Alan</th>
                                    <th>Altın</th>
                                    <th>Tarih</th>
                                    <th>Durum</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($alimlar as $alim): ?>
                                    <tr>
                                        <td><?= e($alim['ad']) ?></td>
                                        <td><?= e($adlar[$alim['kullanici_id']] ?? 'Silinmiş kullanıcı') ?></td>
                                        <td><?= (int) $alim['fiyat'] ?></td>
                                        <td><?= e(date('d.m.Y H:i', strtotime($alim['tarih']))) ?></td>
                                        <td>
                                            <?php if ($alim['teslim']): ?>
                                                <span class="badge bg-success">Teslim edildi</span>
                                            <?php elseif ($guardian): ?>
                                                <span class="badge bg-warning text-dark">Bekliyor</span>
                                            <?php else: ?>
                                                <form method="POST" action="oduller.php">
                                                    <input type="hidden" name="id" value="<?= e($alim['id']) ?>">
                                                    <button type="submit" name="islem" value="teslim" class="btn btn-sm btn-success">Teslim Et</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/alt_bilgi.php'; ?>