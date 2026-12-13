<?php
require_once __DIR__ . '/includes/oturum.php';
require_once __DIR__ . '/includes/sabitler.php';
require_once __DIR__ . '/includes/gorev_kurallari.php';
master_zorunlu();

function tam_sayi(string $deger, int $en_az, int $en_cok): ?int
{
    $sayi = filter_var($deger, FILTER_VALIDATE_INT, ['options' => ['min_range' => $en_az, 'max_range' => $en_cok]]);
    return $sayi === false ? null : $sayi;
}

function maddeleri_hazirla(string $metin, array $eski_maddeler): array
{
    $maddeler = [];
    foreach (explode("\n", $metin) as $satir) {
        $satir = trim($satir);
        if ($satir === '') {
            continue;
        }
        $madde = ['id' => yeni_id('a'), 'metin' => $satir, 'tamamlandi' => false, 'tamamlayan_id' => null];
        foreach ($eski_maddeler as $sira => $eski) {
            if ($eski['metin'] === $satir) {
                $madde = $eski;
                unset($eski_maddeler[$sira]);
                break;
            }
        }
        $maddeler[] = $madde;
    }
    return $maddeler;
}

$form = [
    'id' => '', 'baslik' => '', 'aciklama' => '', 'oda' => '', 'zorluk' => '', 'tur' => 'normal',
    'xp' => '', 'altin' => '0', 'tekrar_gun' => '1', 'alt_maddeler' => '', 'ustlenen_id' => ''
];
$hatalar = [];

$gorevler = gorevleri_getir();
$kullanicilar = kayitlari_oku('kullanicilar');
$adlar = array_column($kullanicilar, 'kullanici_adi', 'id');
$guardianlar = [];
foreach ($kullanicilar as $kullanici) {
    if ($kullanici['rol'] === 'Guardian') {
        $guardianlar[$kullanici['id']] = $kullanici['kullanici_adi'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($form) as $alan) {
        $form[$alan] = form_verisi($alan);
    }

    $gorev_sira = null;
    if ($form['id'] !== '') {
        $gorev_sira = kayit_sirasi($gorevler, $form['id']);
        if ($gorev_sira === null) {
            mesaj_ayarla('danger', 'Güncellenecek görev bulunamadı. Hiçbir veri değiştirilmedi.');
            yonlendir('gorev_islemleri.php');
        }
    }
    $eski = $gorev_sira === null ? null : $gorevler[$gorev_sira];

    if ($form['baslik'] === '') {
        $hatalar[] = 'Görev başlığı boş bırakılamaz.';
    } elseif (strlen($form['baslik']) > 200) {
        $hatalar[] = 'Görev başlığı çok uzun.';
    }
    if (!isset(ODALAR[$form['oda']])) {
        $hatalar[] = 'Listeden bir oda seçin.';
    }
    if (!isset(ZORLUKLAR[$form['zorluk']])) {
        $hatalar[] = 'Listeden bir zorluk seçin.';
    }
    if (!isset(TURLER[$form['tur']])) {
        $hatalar[] = 'Listeden bir görev türü seçin.';
    }

    $xp = tam_sayi($form['xp'], 1, 1000);
    if ($xp === null) {
        $hatalar[] = 'XP, 1 ile 1000 arasında bir tam sayı olmalı.';
    }
    $altin = tam_sayi($form['altin'], 0, 1000);
    if ($altin === null) {
        $hatalar[] = 'Altın, 0 ile 1000 arasında bir tam sayı olmalı.';
    } elseif ($form['tur'] === 'ihale' && $altin === 0) {
        $hatalar[] = 'Ters İhale görevinde Altın en az 1 olmalı.';
    }

    $tekrar_gun = 0;
    if ($form['tur'] === 'rutin') {
        $tekrar_gun = tam_sayi($form['tekrar_gun'], 1, 365);
        if ($tekrar_gun === null) {
            $hatalar[] = 'Rutin görevde tekrar günü 1 ile 365 arasında olmalı.';
        }
    }

    $maddeler = maddeleri_hazirla($form['alt_maddeler'], $eski['alt_maddeler'] ?? []);
    if ($form['tur'] === 'boss') {
        if (empty($maddeler)) {
            $hatalar[] = 'Ev Boss\'u için en az bir alt madde yazın.';
        } elseif (($eski['durum'] ?? '') !== 'tamamlandi' && !in_array(false, array_column($maddeler, 'tamamlandi'), true)) {
            $hatalar[] = 'Ev Boss\'unda en az bir tamamlanmamış alt madde kalmalı.';
        }
    }

    if ($form['ustlenen_id'] !== '') {
        if (!isset($guardianlar[$form['ustlenen_id']])) {
            $hatalar[] = 'Atanacak kişi bulunamadı.';
        } elseif ($form['tur'] === 'boss' || $form['tur'] === 'ihale') {
            $hatalar[] = 'Ev Boss\'u ve Ters İhale görevleri bir kişiye atanamaz.';
        }
    }

    if (empty($hatalar)) {
        $gorev = [
            'id' => $eski['id'] ?? yeni_id('g'),
            'baslik' => $form['baslik'],
            'aciklama' => $form['aciklama'],
            'oda' => $form['oda'],
            'zorluk' => $form['zorluk'],
            'tur' => $form['tur'],
            'xp' => $xp,
            'altin' => $altin,
            'alt_maddeler' => $maddeler,
            'tekrar_gun' => $tekrar_gun,
            'son_tamamlanma' => $eski['son_tamamlanma'] ?? null,
            'ihale_teklif' => $form['tur'] === 'ihale' ? ($eski['ihale_teklif'] ?? null) : null,
            'ihale_sahibi' => $form['tur'] === 'ihale' ? ($eski['ihale_sahibi'] ?? null) : null,
            'durum' => $eski['durum'] ?? 'bekliyor',
            'ustlenen_id' => $eski['ustlenen_id'] ?? null
        ];

        $ihale_atanmis = $form['tur'] === 'ihale' && ($eski['tur'] ?? '') === 'ihale' && $gorev['durum'] === 'ustlenildi';

        if ($gorev['durum'] !== 'tamamlandi' && !$ihale_atanmis) {
            $gorev['ustlenen_id'] = $form['ustlenen_id'] === '' ? null : $form['ustlenen_id'];
            $gorev['durum'] = $form['ustlenen_id'] === '' ? 'bekliyor' : 'ustlenildi';
        }

        if ($gorev_sira === null) {
            $gorevler[] = $gorev;
            mesaj_ayarla('success', 'Görev başarıyla eklendi.');
        } else {
            $gorevler[$gorev_sira] = $gorev;
            mesaj_ayarla('success', 'Görev başarıyla güncellendi.');
        }
        veri_yaz('gorevler', $gorevler);
        yonlendir('gorev_islemleri.php');
    }
} elseif (isset($_GET['duzenle'])) {
    $gorev_sira = is_string($_GET['duzenle']) ? kayit_sirasi($gorevler, $_GET['duzenle']) : null;
    if ($gorev_sira === null) {
        mesaj_ayarla('danger', 'Düzenlenecek görev bulunamadı.');
        yonlendir('gorev_islemleri.php');
    }
    $gorev = $gorevler[$gorev_sira];
    foreach (['id', 'baslik', 'aciklama', 'oda', 'zorluk', 'tur', 'xp', 'altin'] as $alan) {
        $form[$alan] = (string) $gorev[$alan];
    }
    $form['tekrar_gun'] = (string) max(1, $gorev['tekrar_gun']);
    $form['alt_maddeler'] = implode("\n", array_column($gorev['alt_maddeler'], 'metin'));
    $form['ustlenen_id'] = in_array($gorev['tur'], ['boss', 'ihale'], true) ? '' : ($gorev['ustlenen_id'] ?? '');
}

require __DIR__ . '/includes/ust_menu.php';

$secim_kutulari = [
    'oda' => ['Oda', ODALAR],
    'zorluk' => ['Zorluk Derecesi', ZORLUKLAR],
    'tur' => ['Görev Türü', TURLER]
];
?>
<div class="container-fluid pt-4 px-4">
    <div class="row g-4">
        <div class="col-12">
            <div class="bg-secondary rounded p-4">
                <h6 class="mb-4"><?= $form['id'] === '' ? 'Yeni Ev Görevi Ekle' : 'Görevi Güncelle (' . e($form['id']) . ')' ?></h6>

                <?php if (!empty($hatalar)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php foreach ($hatalar as $hata): ?>
                            <div><?= e($hata) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="gorev_islemleri.php">
                    <input type="hidden" name="id" value="<?= e($form['id']) ?>">
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" id="g_baslik" name="baslik" value="<?= e($form['baslik']) ?>" placeholder="Görev Başlığı" maxlength="80" required>
                        <label for="g_baslik">Görev Başlığı</label>
                    </div>
                    <div class="row g-3 mb-3">
                        <?php foreach ($secim_kutulari as $ad => [$etiket, $secenekler]): ?>
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select class="form-select" id="g_<?= $ad ?>" name="<?= $ad ?>" required>
                                        <option value="">Seçiniz</option>
                                        <?php foreach ($secenekler as $deger => $yazi): ?>
                                            <option value="<?= e($deger) ?>" <?= $form[$ad] === $deger ? 'selected' : '' ?>><?= e($yazi) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="g_<?= $ad ?>"><?= e($etiket) ?></label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <div class="form-floating">
                                <input type="number" class="form-control" id="g_xp" name="xp" value="<?= e($form['xp']) ?>" min="1" max="1000" placeholder="XP" required>
                                <label for="g_xp">Ödül (XP)</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-floating">
                                <input type="number" class="form-control" id="g_altin" name="altin" value="<?= e($form['altin']) ?>" min="0" max="1000" placeholder="Altın" required>
                                <label for="g_altin">Ödül (Altın)</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-floating">
                                <input type="number" class="form-control" id="g_tekrar" name="tekrar_gun" value="<?= e($form['tekrar_gun']) ?>" min="1" max="365" placeholder="Gün">
                                <label for="g_tekrar">Tekrar Günü (yalnızca rutin)</label>
                            </div>
                        </div>
                    </div>
                    <div class="form-floating mb-3">
                        <textarea class="form-control" id="g_aciklama" name="aciklama" placeholder="Açıklama" style="height: 90px;"><?= e($form['aciklama']) ?></textarea>
                        <label for="g_aciklama">Görev Detayları</label>
                    </div>
                    <div class="form-floating mb-3">
                        <textarea class="form-control" id="g_maddeler" name="alt_maddeler" placeholder="Alt maddeler" style="height: 100px;"><?= e($form['alt_maddeler']) ?></textarea>
                        <label for="g_maddeler">Alt Maddeler (her satıra bir tane)</label>
                    </div>
                    <div class="form-floating mb-4">
                        <select class="form-select" id="g_atanan" name="ustlenen_id">
                            <option value="">Herkese Açık (Havuz Görevi)</option>
                            <?php foreach ($guardianlar as $id => $ad): ?>
                                <option value="<?= e($id) ?>" <?= $form['ustlenen_id'] === $id ? 'selected' : '' ?>><?= e($ad) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="g_atanan">Atanacak Kişi (İsteğe Bağlı)</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-3"><?= $form['id'] === '' ? 'Görevi Havuza Gönder' : 'Değişiklikleri Kaydet' ?></button>
                    <?php if ($form['id'] !== ''): ?>
                        <a href="gorev_islemleri.php" class="btn btn-outline-light w-100 mt-2">Vazgeç</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="col-12">
            <div class="bg-secondary rounded p-4">
                <h6 class="mb-4">Mevcut Görevleri Yönet</h6>
                <?php if (empty($gorevler)): ?>
                    <p class="mb-0">Henüz kayıt eklenmedi</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle table-bordered table-hover mb-0">
                            <thead>
                                <tr class="text-white">
                                    <th>Kimlik</th>
                                    <th>Görev Adı</th>
                                    <th>Oda</th>
                                    <th>Tür</th>
                                    <th>Ödül</th>
                                    <th>Sorumlu</th>
                                    <th>Durum</th>
                                    <th>Yönetim</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_reverse($gorevler) as $gorev): ?>
                                    <tr>
                                        <td><small><?= e($gorev['id']) ?></small></td>
                                        <td><?= e($gorev['baslik']) ?></td>
                                        <td><?= e(ODALAR[$gorev['oda']]) ?></td>
                                        <td><?= e(TURLER[$gorev['tur']]) ?></td>
                                        <td><?= (int) $gorev['xp'] ?> XP / <?= (int) $gorev['altin'] ?> Altın</td>
                                        <td><?= e($adlar[$gorev['ustlenen_id'] ?? ''] ?? 'Boşta') ?></td>
                                        <td><?= e(DURUMLAR[$gorev['durum']]) ?></td>
                                        <td class="text-nowrap">
                                            <a href="gorev_islemleri.php?duzenle=<?= e($gorev['id']) ?>" class="btn btn-sm btn-warning">Düzenle</a>
                                            <form method="POST" action="gorev_sil.php" class="d-inline" onsubmit="return confirm('Bu görevi kalıcı olarak silmek istediğinize emin misiniz?');">
                                                <input type="hidden" name="id" value="<?= e($gorev['id']) ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Sil</button>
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
    </div>
</div>
<?php require __DIR__ . '/includes/alt_bilgi.php'; ?>