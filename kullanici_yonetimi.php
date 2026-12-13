<?php
require_once __DIR__ . '/includes/hesap.php';
require_once __DIR__ . '/includes/gorev_kurallari.php';
$master = master_zorunlu();

const ROLLER = ['Guardian', 'Legend Master'];

function gorevlerden_cikar(array $gorevler, string $id): array
{
    foreach ($gorevler as $sira => $gorev) {
        if ($gorev['durum'] === 'tamamlandi') {
            continue;
        }
        if ($gorev['ustlenen_id'] === $id) {
            $gorevler[$sira]['durum'] = 'bekliyor';
            $gorevler[$sira]['ustlenen_id'] = null;
        }
        if (($gorev['ihale_sahibi'] ?? null) === $id) {
            $gorevler[$sira]['ihale_teklif'] = null;
            $gorevler[$sira]['ihale_sahibi'] = null;
        }
        foreach ($gorev['alt_maddeler'] as $madde_sira => $madde) {
            if ($madde['tamamlayan_id'] === $id) {
                $gorevler[$sira]['alt_maddeler'][$madde_sira]['tamamlandi'] = false;
                $gorevler[$sira]['alt_maddeler'][$madde_sira]['tamamlayan_id'] = null;
            }
        }
    }
    return $gorevler;
}

$form = ['id' => '', 'kullanici_adi' => '', 'rol' => 'Guardian'];
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    veri_kilitle();
}

$kullanicilar = kayitlari_oku('kullanicilar');
$basvurular = kayitlari_oku('basvurular');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = form_verisi('islem');

    if ($islem === 'onayla' || $islem === 'reddet') {
        $sira = kayit_sirasi($basvurular, form_verisi('id'));
        if ($sira === null) {
            mesaj_ayarla('danger', 'Başvuru bulunamadı. Hiçbir veri değiştirilmedi.');
            yonlendir('kullanici_yonetimi.php');
        }
        $basvuru = $basvurular[$sira];
        if ($islem === 'onayla') {
            if (ad_kullaniliyor($kullanicilar, $basvuru['kullanici_adi'])) {
                mesaj_ayarla('danger', 'Bu kullanıcı adı artık kullanılıyor. Başvuruyu reddedin.');
                yonlendir('kullanici_yonetimi.php');
            }
            $kullanicilar[] = yeni_kullanici($basvuru['kullanici_adi'], $basvuru['parola_hash']);
            veri_yaz('kullanicilar', $kullanicilar);
        }
        array_splice($basvurular, $sira, 1);
        veri_yaz('basvurular', $basvurular);
        mesaj_ayarla('success', $islem === 'onayla' ? 'Başvuru onaylandı, hesap oluşturuldu.' : 'Başvuru reddedildi.');
        yonlendir('kullanici_yonetimi.php');
    }

    foreach (array_keys($form) as $alan) {
        $form[$alan] = form_verisi($alan);
    }
    $parola = form_verisi('parola');

    $sira = $form['id'] === '' ? null : kayit_sirasi($kullanicilar, $form['id']);
    if ($sira === null) {
        mesaj_ayarla('danger', 'Kullanıcı bulunamadı. Hiçbir veri değiştirilmedi.');
        yonlendir('kullanici_yonetimi.php');
    }

    if ($islem === 'sil') {
        if ($form['id'] === $master['id']) {
            mesaj_ayarla('danger', 'Kendi hesabınızı silemezsiniz.');
            yonlendir('kullanici_yonetimi.php');
        }
        veri_yaz('gorevler', gorevlerden_cikar(gorevleri_getir(), $form['id']));
        array_splice($kullanicilar, $sira, 1);
        veri_yaz('kullanicilar', $kullanicilar);
        mesaj_ayarla('success', 'Kullanıcı silindi.');
        yonlendir('kullanici_yonetimi.php');
    }

    if ($islem !== 'kaydet') {
        mesaj_ayarla('danger', 'Geçersiz işlem.');
        yonlendir('kullanici_yonetimi.php');
    }

    $ad = $form['kullanici_adi'];
    if (($hata = kullanici_adi_hatasi($ad)) !== null) {
        $hatalar[] = $hata;
    } elseif (ad_kullaniliyor($kullanicilar, $ad, $form['id']) || ad_kullaniliyor($basvurular, $ad)) {
        $hatalar[] = 'Bu kullanıcı adı zaten kullanılıyor.';
    }
    if (!in_array($form['rol'], ROLLER, true)) {
        $hatalar[] = 'Listeden bir rol seçin.';
    }
    if ($form['id'] === $master['id'] && $form['rol'] !== 'Legend Master') {
        $hatalar[] = 'Kendi rolünüzü değiştiremezsiniz.';
    }
    if ($parola !== '' && ($hata = parola_hatasi($parola)) !== null) {
        $hatalar[] = $hata;
    }

    if (empty($hatalar)) {
        if ($kullanicilar[$sira]['rol'] === 'Guardian' && $form['rol'] !== 'Guardian') {
            veri_yaz('gorevler', gorevlerden_cikar(gorevleri_getir(), $form['id']));
        }
        $kullanicilar[$sira]['kullanici_adi'] = $ad;
        $kullanicilar[$sira]['rol'] = $form['rol'];
        if ($parola !== '') {
            $kullanicilar[$sira]['parola_hash'] = password_hash($parola, PASSWORD_DEFAULT);
        }
        veri_yaz('kullanicilar', $kullanicilar);
        mesaj_ayarla('success', 'Kullanıcı güncellendi.');
        yonlendir('kullanici_yonetimi.php');
    }
} elseif (isset($_GET['duzenle'])) {
    $sira = is_string($_GET['duzenle']) ? kayit_sirasi($kullanicilar, $_GET['duzenle']) : null;
    if ($sira === null) {
        mesaj_ayarla('danger', 'Düzenlenecek kullanıcı bulunamadı.');
        yonlendir('kullanici_yonetimi.php');
    }
    foreach (array_keys($form) as $alan) {
        $form[$alan] = $kullanicilar[$sira][$alan];
    }
}

require __DIR__ . '/includes/ust_menu.php';
?>
<div class="container-fluid pt-4 px-4">
    <div class="row g-4">
        <div class="col-12">
            <div class="bg-secondary rounded p-4">
                <h6 class="mb-4">Onay Bekleyen Hesaplar</h6>
                <?php if (empty($basvurular)): ?>
                    <p class="mb-0">Bekleyen başvuru yok.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle table-bordered table-hover mb-0">
                            <thead>
                                <tr class="text-white">
                                    <th>Kullanıcı Adı</th>
                                    <th>Başvuru Tarihi</th>
                                    <th>Karar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($basvurular as $basvuru): ?>
                                    <tr>
                                        <td><?= e($basvuru['kullanici_adi']) ?></td>
                                        <td><?= e(date('d.m.Y H:i', strtotime($basvuru['tarih']))) ?></td>
                                        <td class="text-nowrap">
                                            <form method="POST" action="kullanici_yonetimi.php" class="d-inline">
                                                <input type="hidden" name="id" value="<?= e($basvuru['id']) ?>">
                                                <button type="submit" name="islem" value="onayla" class="btn btn-sm btn-success">Onayla</button>
                                                <button type="submit" name="islem" value="reddet" class="btn btn-sm btn-danger">Reddet</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($form['id'] !== ''): ?>
            <div class="col-xl-4">
                <div class="bg-secondary rounded p-4">
                    <h6 class="mb-4">Kullanıcıyı Güncelle</h6>

                    <?php if (!empty($hatalar)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php foreach ($hatalar as $hata): ?>
                                <div><?= e($hata) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="kullanici_yonetimi.php" autocomplete="off">
                        <input type="hidden" name="id" value="<?= e($form['id']) ?>">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="k_ad" name="kullanici_adi" value="<?= e($form['kullanici_adi']) ?>" placeholder="Kullanıcı Adı" minlength="3" maxlength="20" required>
                            <label for="k_ad">Kullanıcı Adı</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input type="password" class="form-control" id="k_parola" name="parola" placeholder="Parola" minlength="8" maxlength="72" autocomplete="new-password">
                            <label for="k_parola">Yeni Parola (boşsa değişmez)</label>
                        </div>
                        <div class="form-floating mb-4">
                            <select class="form-select" id="k_rol" name="rol">
                                <?php foreach (ROLLER as $rol): ?>
                                    <option value="<?= e($rol) ?>" <?= $form['rol'] === $rol ? 'selected' : '' ?>><?= e($rol) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <label for="k_rol">Rol</label>
                        </div>
                        <button type="submit" name="islem" value="kaydet" class="btn btn-primary w-100 py-2">Değişiklikleri Kaydet</button>
                        <a href="kullanici_yonetimi.php" class="btn btn-outline-light w-100 mt-2">Vazgeç</a>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="<?= $form['id'] === '' ? 'col-12' : 'col-xl-8' ?>">
            <div class="bg-secondary rounded p-4">
                <h6 class="mb-4">Kullanıcılar</h6>
                <div class="table-responsive">
                    <table class="table align-middle table-bordered table-hover mb-0">
                        <thead>
                            <tr class="text-white">
                                <th>Kullanıcı Adı</th>
                                <th>Rol</th>
                                <th>XP</th>
                                <th>Altın</th>
                                <th>Yönetim</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kullanicilar as $kullanici): ?>
                                <tr>
                                    <td><?= e($kullanici['kullanici_adi']) ?></td>
                                    <td><?= e($kullanici['rol']) ?></td>
                                    <td><?= (int) $kullanici['toplam_xp'] ?></td>
                                    <td><?= (int) $kullanici['altin'] ?></td>
                                    <td class="text-nowrap">
                                        <a href="kullanici_yonetimi.php?duzenle=<?= e($kullanici['id']) ?>" class="btn btn-sm btn-warning">Düzenle</a>
                                        <?php if ($kullanici['id'] !== $master['id']): ?>
                                            <form method="POST" action="kullanici_yonetimi.php" class="d-inline" onsubmit="return confirm('Bu kullanıcıyı silmek istediğinize emin misiniz?');">
                                                <input type="hidden" name="id" value="<?= e($kullanici['id']) ?>">
                                                <button type="submit" name="islem" value="sil" class="btn btn-sm btn-danger">Sil</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/alt_bilgi.php'; ?>