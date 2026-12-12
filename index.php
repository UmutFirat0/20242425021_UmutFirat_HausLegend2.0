<?php
require_once __DIR__ . '/includes/oturum.php';
require_once __DIR__ . '/includes/sabitler.php';
$kullanici = giris_zorunlu();

$gorevler = array_reverse(kayitlari_oku('gorevler'));
$kullanicilar = kayitlari_oku('kullanicilar');
$adlar = array_column($kullanicilar, 'kullanici_adi', 'id');

$aktif_sayisi = 0;
$biten_sayisi = 0;
$bekleyen = array_fill_keys(array_keys(ODALAR), 0);

foreach ($gorevler as $gorev) {
    if ($gorev['durum'] === 'tamamlandi') {
        $biten_sayisi++;
    } else {
        $aktif_sayisi++;
        $bekleyen[$gorev['oda']]++;
    }
}

$oda_canlari = [];
foreach ($bekleyen as $oda => $sayi) {
    $oda_canlari[$oda] = max(0, 100 - $sayi * 20);
}
$ev_cani = (int) round(array_sum($oda_canlari) / count($oda_canlari));

$skorlar = $kullanicilar;
usort($skorlar, fn($a, $b) => $b['toplam_xp'] <=> $a['toplam_xp']);

require __DIR__ . '/includes/ust_menu.php';

$kartlar = [
    ['fa-star', 'XP / Altın', $kullanici['toplam_xp'] . ' XP / ' . $kullanici['altin']],
    ['fa-tasks', 'Aktif Görevler', $aktif_sayisi . ' Görev'],
    ['fa-check-circle', 'Tamamlananlar', $biten_sayisi . ' Görev'],
    ['fa-heart', 'Genel Ev Canı', '%' . $ev_cani . ' HP']
];
?>
<div class="container-fluid px-4">
    <div class="row g-4">
        <?php foreach ($kartlar as [$ikon, $etiket, $deger]): ?>
            <div class="col-sm-6 col-xl-3">
                <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                    <i class="fa <?= $ikon ?> fa-3x text-primary"></i>
                    <div class="ms-3">
                        <p class="mb-2"><?= e($etiket) ?></p>
                        <h6 class="mb-0"><?= e($deger) ?></h6>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="container-fluid pt-4 px-4">
    <div class="bg-secondary rounded p-4">
        <h6 class="mb-3">Oda Can Barları</h6>
        <div class="row g-3">
            <?php foreach ($oda_canlari as $oda => $can): ?>
                <div class="col-sm-6 col-xl-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span><?= e(ODALAR[$oda]) ?></span>
                        <span>%<?= $can ?></span>
                    </div>
                    <div class="progress bg-dark">
                        <div class="progress-bar bg-primary" style="width: <?= $can ?>%;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="container-fluid pt-4 px-4">
    <div class="row g-4">
        <div class="col-sm-12 col-xl-8">
            <div class="bg-secondary rounded p-4">
                <h6 class="mb-4">Mevcut Görev Havuzu</h6>
                <?php if (empty($gorevler)): ?>
                    <p class="mb-0">Henüz kayıt eklenmedi</p>
                <?php else: ?>
                    <div class="row g-2 mb-3" id="filtre_alani">
                        <?php foreach (['oda' => ['Tüm Odalar', ODALAR], 'tur' => ['Tüm Türler', TURLER], 'durum' => ['Tüm Durumlar', DURUMLAR]] as $alan => [$tumu, $secenekler]): ?>
                            <div class="col-md-3">
                                <select class="form-select form-select-sm bg-dark border-0" id="filtre_<?= $alan ?>">
                                    <option value=""><?= e($tumu) ?></option>
                                    <?php foreach ($secenekler as $deger => $yazi): ?>
                                        <option value="<?= e($deger) ?>"><?= e($yazi) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endforeach; ?>
                        <div class="col-md-3 d-flex align-items-center justify-content-between">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="sadece_favori">
                                <label class="form-check-label" for="sadece_favori">Favoriler</label>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-light" id="filtre_temizle">Temizle</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle table-bordered table-hover mb-0">
                            <thead>
                                <tr class="text-white">
                                    <th>Görev Adı</th>
                                    <th>Oda</th>
                                    <th>Tür</th>
                                    <th>Ödül</th>
                                    <th>Sorumlu</th>
                                    <th>Durum</th>
                                    <th>Aksiyon</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($gorevler as $gorev): ?>
                                    <?php $benim = $gorev['ustlenen_id'] === $kullanici['id']; ?>
                                    <tr data-id="<?= e($gorev['id']) ?>" data-oda="<?= e($gorev['oda']) ?>" data-tur="<?= e($gorev['tur']) ?>" data-durum="<?= e($gorev['durum']) ?>">
                                        <td>
                                            <button type="button" class="btn btn-sm p-0 me-1 favori-dugmesi" title="Favori"><i class="far fa-star"></i></button>
                                            <a href="#" class="text-white fw-bold" data-bs-toggle="modal" data-bs-target="#modal_<?= e($gorev['id']) ?>">
                                                <?= e($gorev['baslik']) ?> <i class="fa fa-eye text-primary ms-1"></i>
                                            </a>
                                            <div class="modal fade" id="modal_<?= e($gorev['id']) ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content bg-secondary text-white border-0">
                                                        <div class="modal-header border-bottom border-dark">
                                                            <h5 class="modal-title text-primary"><?= e($gorev['baslik']) ?></h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Kapat"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p><?= nl2br(e($gorev['aciklama'] !== '' ? $gorev['aciklama'] : 'Açıklama girilmedi.')) ?></p>
                                                            <p class="mb-2">Zorluk: <?= e(ZORLUKLAR[$gorev['zorluk']]) ?></p>
                                                            <?php foreach ($gorev['alt_maddeler'] as $madde): ?>
                                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                                    <span>
                                                                        <i class="fa <?= $madde['tamamlandi'] ? 'fa-check-square text-success' : 'fa-square' ?> me-2"></i>
                                                                        <?= e($madde['metin']) ?>
                                                                    </span>
                                                                    <?php if (!$madde['tamamlandi'] && $benim && $gorev['durum'] === 'ustlenildi'): ?>
                                                                        <form method="POST" action="gorev_yap.php">
                                                                            <input type="hidden" name="id" value="<?= e($gorev['id']) ?>">
                                                                            <input type="hidden" name="madde_id" value="<?= e($madde['id']) ?>">
                                                                            <button type="submit" name="islem" value="madde" class="btn btn-sm btn-outline-light">Bitti</button>
                                                                        </form>
                                                                    <?php endif; ?>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= e(ODALAR[$gorev['oda']]) ?></td>
                                        <td><?= e(TURLER[$gorev['tur']]) ?></td>
                                        <td><?= (int) $gorev['xp'] ?> XP / <?= (int) $gorev['altin'] ?> Altın</td>
                                        <td><?= e($adlar[$gorev['ustlenen_id'] ?? ''] ?? 'Boşta') ?></td>
                                        <td>
                                            <span class="badge <?= $gorev['durum'] === 'tamamlandi' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                                <?= e(DURUMLAR[$gorev['durum']]) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($kullanici['rol'] !== 'Guardian' || $gorev['durum'] === 'tamamlandi'): ?>
                                                -
                                            <?php elseif ($gorev['tur'] === 'boss' || $gorev['tur'] === 'ihale'): ?>
                                                <span class="text-muted">Yakında</span>
                                            <?php elseif ($gorev['durum'] === 'bekliyor' || $benim): ?>
                                                <form method="POST" action="gorev_yap.php">
                                                    <input type="hidden" name="id" value="<?= e($gorev['id']) ?>">
                                                    <?php if ($gorev['durum'] === 'bekliyor'): ?>
                                                        <button type="submit" name="islem" value="ustlen" class="btn btn-sm btn-info text-dark">Üstlen</button>
                                                    <?php else: ?>
                                                        <button type="submit" name="islem" value="tamamla" class="btn btn-sm btn-success">Tamamla</button>
                                                    <?php endif; ?>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted">Kilitli</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="d-none mt-3 mb-0" id="sonuc_yok">Uygun kayıt bulunamadı</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-sm-12 col-xl-4">
            <div class="bg-secondary rounded p-4">
                <h6 class="mb-4">Efsaneler Skor Tablosu</h6>
                <table class="table table-borderless table-hover mb-0">
                    <thead>
                        <tr class="text-white">
                            <th>Kullanıcı ve Rütbe</th>
                            <th>Skor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($skorlar as $skor): ?>
                            <tr>
                                <td>
                                    <span class="d-block text-white fw-bold"><?= e($skor['kullanici_adi']) ?></span>
                                    <small class="text-primary"><?= e(rutbe_bul($skor['rol'], $skor['toplam_xp'])) ?></small>
                                </td>
                                <td><strong><?= (int) $skor['toplam_xp'] ?> XP</strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>  
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/alt_bilgi.php'; ?>