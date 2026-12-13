<?php
require_once __DIR__ . '/includes/oturum.php';
require_once __DIR__ . '/includes/sabitler.php';
require_once __DIR__ . '/includes/gorev_kurallari.php';
$kullanici = giris_zorunlu();
$guardian = $kullanici['rol'] === 'Guardian';

$gorevler = array_reverse(gorevleri_getir());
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

$skorlar = array_filter($kullanicilar, fn($k) => $k['rol'] === 'Guardian');
usort($skorlar, fn($a, $b) => $b['toplam_xp'] <=> $a['toplam_xp']);

require __DIR__ . '/includes/ust_menu.php';

$ilk_kart = $guardian
    ? ['fa-star', 'XP / Altın', $kullanici['toplam_xp'] . ' XP / ' . $kullanici['altin']]
    : ['fa-user-clock', 'Onay Bekleyen', count(kayitlari_oku('basvurular')) . ' Başvuru'];
$kartlar = [
    $ilk_kart,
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
        <div class="col-12">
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
                                    <?php
                                    $benim = $gorev['ustlenen_id'] === $kullanici['id'];
                                    $boss = $gorev['tur'] === 'boss';
                                    $acik_ihale = $gorev['tur'] === 'ihale' && $gorev['durum'] === 'bekliyor';
                                    $tavan = $acik_ihale ? ($gorev['ihale_teklif'] ?? $gorev['altin'] + 1) - 1 : 0;
                                    $altin = $gorev['tur'] === 'ihale' ? ($gorev['ihale_teklif'] ?? $gorev['altin']) : $gorev['altin'];
                                    $sorumlu = $adlar[$gorev['ustlenen_id'] ?? ''] ?? 'Boşta';
                                    if ($boss) {
                                        $katkicilar = array_intersect_key($adlar, array_flip(array_filter(array_column($gorev['alt_maddeler'], 'tamamlayan_id'))));
                                        $sorumlu = empty($katkicilar) ? 'Herkes' : implode(', ', $katkicilar);
                                    } elseif ($acik_ihale && $gorev['ihale_sahibi'] !== null) {
                                        $sorumlu = 'Önde: ' . ($adlar[$gorev['ihale_sahibi']] ?? '-');
                                    }
                                    ?>
                                    <tr data-id="<?= e($gorev['id']) ?>" data-oda="<?= e($gorev['oda']) ?>" data-tur="<?= e($gorev['tur']) ?>" data-durum="<?= e($gorev['durum']) ?>">
                                        <td>
                                            <button type="button" class="btn btn-sm p-0 me-1 favori-dugmesi" title="Favori"><i class="far fa-star"></i></button>
                                            <a href="#" class="text-white fw-bold" data-bs-toggle="modal" data-bs-target="#modal_<?= e($gorev['id']) ?>">
                                                <?= e($gorev['baslik']) ?> <i class="fa fa-eye text-primary ms-1"></i>
                                            </a>
                                            <?php if ($boss): ?>
                                                <div class="progress bg-dark mt-2" title="Boss canı">
                                                    <div class="progress-bar bg-primary" style="width: <?= boss_cani($gorev) ?>%;"></div>
                                                </div>
                                                <small>Boss HP: %<?= boss_cani($gorev) ?></small>
                                            <?php endif; ?>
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
                                                                        <?php if ($madde['tamamlandi']): ?>
                                                                            <small class="text-muted ms-1">(<?= e($adlar[$madde['tamamlayan_id'] ?? ''] ?? '-') ?>)</small>
                                                                        <?php endif; ?>
                                                                    </span>
                                                                    <?php if (!$madde['tamamlandi'] && $guardian && ($boss || ($benim && $gorev['durum'] === 'ustlenildi'))): ?>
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
                                        <td class="text-nowrap"><?= (int) $gorev['xp'] ?> XP / <?= (int) $altin ?> Altın</td>
                                        <td><?= e($sorumlu) ?></td>
                                        <td>
                                            <span class="badge <?= $gorev['durum'] === 'tamamlandi' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                                <?= e(DURUMLAR[$gorev['durum']]) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($gorev['durum'] === 'tamamlandi'): ?>
                                                -
                                            <?php elseif ($acik_ihale && $guardian && $tavan > 0): ?>
                                                <form method="POST" action="gorev_yap.php" class="input-group input-group-sm flex-nowrap">
                                                    <input type="hidden" name="id" value="<?= e($gorev['id']) ?>">
                                                    <input type="number" name="teklif" class="form-control bg-dark" min="1" max="<?= (int) $tavan ?>" placeholder="Altın" style="min-width: 70px;" required>
                                                    <button type="submit" name="islem" value="teklif" class="btn btn-info text-dark text-nowrap">Teklif Ver</button>
                                                </form>
                                            <?php elseif ($acik_ihale && !$guardian && $gorev['ihale_sahibi'] !== null): ?>
                                                <form method="POST" action="gorev_yap.php">
                                                    <input type="hidden" name="id" value="<?= e($gorev['id']) ?>">
                                                    <button type="submit" name="islem" value="ihale_bitir" class="btn btn-sm btn-warning">İhaleyi Bitir</button>
                                                </form>
                                            <?php elseif (!$guardian || $acik_ihale): ?>
                                                -
                                            <?php elseif ($boss): ?>
                                                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modal_<?= e($gorev['id']) ?>">Saldır</button>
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
        <div class="col-12">
            <div class="bg-secondary rounded p-4">
                <h6 class="mb-4">Efsaneler Skor Tablosu</h6>
                <?php if (empty($skorlar)): ?>
                    <p class="mb-0">Henüz kayıt eklenmedi</p>
                <?php endif; ?>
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