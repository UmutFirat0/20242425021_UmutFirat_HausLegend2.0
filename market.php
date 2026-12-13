<?php
require_once __DIR__ . '/includes/oturum.php';
require_once __DIR__ . '/includes/gorev_kurallari.php';
$kullanici = giris_zorunlu();
$guardian = $kullanici['rol'] === 'Guardian';

function market_don(string $tur, string $metin): void
{
    mesaj_ayarla($tur, $metin);
    yonlendir('market.php');
}

function ekonomi_oku(): array
{
    $ekonomi = veri_oku('ekonomi');
    if (!isset($ekonomi['kartlar'], $ekonomi['hedefler'])) {
        veri_hatasi('ekonomi.json içinde "kartlar" veya "hedefler" alanı eksik.');
    }
    return $ekonomi;
}

function sayi_al(string $alan, int $en_cok): ?int
{
    $sayi = filter_var(form_verisi($alan), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $en_cok]]);
    return $sayi === false ? null : $sayi;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = form_verisi('islem');
    $master_islemi = $islem === 'hedef_ekle' || $islem === 'hedef_sil';

    if ($master_islemi && $guardian) {
        market_don('danger', 'Kumbara hedeflerini yalnızca Legend Master yönetebilir.');
    }
    if (!$master_islemi && !$guardian) {
        market_don('danger', 'Kart ve katkı işlemleri yalnızca Guardian hesapları içindir.');
    }

    $gorevler = gorevleri_getir();
    $kullanicilar = kayitlari_oku('kullanicilar');
    $ekonomi = ekonomi_oku();
    $sira = kayit_sirasi($kullanicilar, $kullanici['id']);
    $ben = $kullanicilar[$sira];
    $kartlarim = $ben['guc_kartlari'] ?? [];
    $hedef_sira = kayit_sirasi($ekonomi['hedefler'], form_verisi('hedef_id'));
    $kart_sira = kayit_sirasi($ekonomi['kartlar'], form_verisi('kart_id'));

    if ($islem === 'hedef_ekle') {
        $baslik = form_verisi('baslik');
        $tutar = sayi_al('hedef', 100000);
        if ($baslik === '' || strlen($baslik) > 200) {
            market_don('danger', 'Hedef adı boş bırakılamaz ve çok uzun olamaz.');
        }
        if ($tutar === null) {
            market_don('danger', 'Hedef tutarı 1 ile 100000 arasında bir tam sayı olmalı.');
        }
        $ekonomi['hedefler'][] = ['id' => yeni_id('h'), 'baslik' => $baslik, 'hedef' => $tutar, 'biriken' => 0];
        veri_yaz('ekonomi', $ekonomi);
        market_don('success', 'Yeni hedef eklendi.');
    }

    if ($islem === 'hedef_sil') {
        if ($hedef_sira === null) {
            market_don('danger', 'Hedef bulunamadı. Hiçbir veri değiştirilmedi.');
        }
        $hedef = $ekonomi['hedefler'][$hedef_sira];
        if ($hedef['biriken'] > 0 && $hedef['biriken'] < $hedef['hedef']) {
            market_don('danger', 'Katkı yapılmış ve henüz tamamlanmamış hedef silinemez.');
        }
        array_splice($ekonomi['hedefler'], $hedef_sira, 1);
        veri_yaz('ekonomi', $ekonomi);
        market_don('success', 'Hedef silindi.');
    }

    if ($islem === 'katki') {
        if ($hedef_sira === null) {
            market_don('danger', 'Hedef bulunamadı. Hiçbir veri değiştirilmedi.');
        }
        $hedef = $ekonomi['hedefler'][$hedef_sira];
        $tavan = min($ben['altin'], $hedef['hedef'] - $hedef['biriken']);
        if ($tavan < 1) {
            market_don('danger', $hedef['biriken'] >= $hedef['hedef'] ? 'Bu hedef zaten tamamlandı.' : 'Katkı için Altının yok.');
        }
        $miktar = sayi_al('miktar', $tavan);
        if ($miktar === null) {
            market_don('danger', 'Katkı 1 ile ' . $tavan . ' arasında bir tam sayı olmalı.');
        }
        $ekonomi['hedefler'][$hedef_sira]['biriken'] += $miktar;
        $kullanicilar[$sira]['altin'] -= $miktar;
        veri_yaz('ekonomi', $ekonomi);
        veri_yaz('kullanicilar', $kullanicilar);
        market_don('success', 'Kumbaraya ' . $miktar . ' Altın eklendi.');
    }

    if ($kart_sira === null) {
        market_don('danger', 'Kart bulunamadı veya geçersiz işlem.');
    }
    $kart = $ekonomi['kartlar'][$kart_sira];

    if ($islem === 'satin_al') {
        if ($ben['altin'] < $kart['fiyat']) {
            market_don('danger', 'Bu kart için ' . $kart['fiyat'] . ' Altın gerekiyor.');
        }
        $kartlarim[] = $kart['id'];
        $kullanicilar[$sira]['altin'] -= $kart['fiyat'];
        $kullanicilar[$sira]['guc_kartlari'] = $kartlarim;
        veri_yaz('kullanicilar', $kullanicilar);
        market_don('success', $kart['ad'] . ' satın alındı.');
    }

    if ($islem !== 'kullan') {
        market_don('danger', 'Geçersiz işlem.');
    }

    $sahip_sira = array_search($kart['id'], $kartlarim, true);
    if ($sahip_sira === false) {
        market_don('danger', 'Bu karta sahip değilsin.');
    }

    if ($kart['etki'] === 'iksir') {
        if (!empty($ben['xp_iksiri'])) {
            market_don('danger', 'Zaten etkin bir XP İksirin var.');
        }
        $kullanicilar[$sira]['xp_iksiri'] = true;
    } elseif ($kart['etki'] === 'uzatma') {
        $onceki_gun = date('Y-m-d', strtotime('-2 days'));
        if ($ben['kalkan_modu'] || $ben['seri'] < 1 || $ben['son_gorev_tarihi'] !== $onceki_gun) {
            market_don('danger', 'Bu kart yalnızca tam bir gün kaçırdığında kullanılabilir.');
        }
        $kullanicilar[$sira]['son_gorev_tarihi'] = dun();
    } else {
        $gorev_sira = kayit_sirasi($gorevler, form_verisi('gorev_id'));
        if ($gorev_sira === null || $gorevler[$gorev_sira]['durum'] !== 'ustlenildi' || $gorevler[$gorev_sira]['ustlenen_id'] !== $kullanici['id']) {
            market_don('danger', 'Üstlendiğin görevlerden birini seç.');
        }
        $gorevler[$gorev_sira]['durum'] = 'bekliyor';
        $gorevler[$gorev_sira]['ustlenen_id'] = null;
        $gorevler[$gorev_sira]['ihale_teklif'] = null;
        $gorevler[$gorev_sira]['ihale_sahibi'] = null;
        foreach (array_keys($gorevler[$gorev_sira]['alt_maddeler']) as $madde_sira) {
            $gorevler[$gorev_sira]['alt_maddeler'][$madde_sira]['tamamlandi'] = false;
            $gorevler[$gorev_sira]['alt_maddeler'][$madde_sira]['tamamlayan_id'] = null;
        }
        veri_yaz('gorevler', $gorevler);
    }

    array_splice($kartlarim, $sahip_sira, 1);
    $kullanicilar[$sira]['guc_kartlari'] = $kartlarim;
    veri_yaz('kullanicilar', $kullanicilar);
    market_don('success', $kart['ad'] . ' kullanıldı.');
}

$ekonomi = ekonomi_oku();
$sahip_olunan = array_count_values($kullanici['guc_kartlari'] ?? []);
$ustlendiklerim = array_filter(
    gorevleri_getir(),
    fn($gorev) => $gorev['durum'] === 'ustlenildi' && $gorev['ustlenen_id'] === $kullanici['id']
);

require __DIR__ . '/includes/ust_menu.php';
?>
<div class="container-fluid pt-4 px-4">
    <div class="row g-4">
        <?php if ($guardian): ?>
            <div class="col-12">
                <div class="bg-secondary rounded p-4">
                    <h6 class="mb-3">Güç Kartları</h6>
                    <p>Kasandaki Altın: <strong class="text-white"><?= (int) $kullanici['altin'] ?></strong>
                        <?php if (!empty($kullanici['xp_iksiri'])): ?>
                            <span class="badge bg-success ms-2">XP İksiri etkin</span>
                        <?php endif; ?>
                    </p>
                    <div class="row g-3">
                        <?php foreach ($ekonomi['kartlar'] as $kart): ?>
                            <?php $adet = $sahip_olunan[$kart['id']] ?? 0; ?>
                            <div class="col-md-4">
                                <div class="bg-dark rounded p-3 h-100 d-flex flex-column">
                                    <h6><?= e($kart['ad']) ?></h6>
                                    <p class="flex-grow-1"><?= e($kart['aciklama']) ?></p>
                                    <p class="mb-2">Fiyat: <?= (int) $kart['fiyat'] ?> Altın | Sende: <?= $adet ?></p>
                                    <form method="POST" action="market.php" class="mb-2">
                                        <input type="hidden" name="kart_id" value="<?= e($kart['id']) ?>">
                                        <button type="submit" name="islem" value="satin_al" class="btn btn-primary w-100">Satın Al</button>
                                    </form>
                                    <?php if ($adet > 0): ?>
                                        <form method="POST" action="market.php">
                                            <input type="hidden" name="kart_id" value="<?= e($kart['id']) ?>">
                                            <?php if ($kart['etki'] === 'pas'): ?>
                                                <select class="form-select form-select-sm bg-secondary border-0 mb-2" name="gorev_id" required>
                                                    <option value=""><?= empty($ustlendiklerim) ? 'Üstlendiğin görev yok' : 'Görev seç' ?></option>
                                                    <?php foreach ($ustlendiklerim as $gorev): ?>
                                                        <option value="<?= e($gorev['id']) ?>"><?= e($gorev['baslik']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php endif; ?>
                                            <button type="submit" name="islem" value="kullan" class="btn btn-warning w-100">Kullan</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="col-12">
            <div class="bg-secondary rounded p-4">
                <h6 class="mb-4">Ortak Ev Kumbarası</h6>

                <?php if (!$guardian): ?>
                    <form method="POST" action="market.php" class="row g-2 mb-4">
                        <div class="col-md-6">
                            <input type="text" class="form-control bg-dark border-0" name="baslik" placeholder="Hedef adı" maxlength="80" required>
                        </div>
                        <div class="col-md-3">
                            <input type="number" class="form-control bg-dark border-0" name="hedef" placeholder="Gereken Altın" min="1" max="100000" required>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" name="islem" value="hedef_ekle" class="btn btn-primary w-100">Hedef Ekle</button>
                        </div>
                    </form>
                <?php endif; ?>

                <?php if (empty($ekonomi['hedefler'])): ?>
                    <p class="mb-0">Henüz kayıt eklenmedi</p>
                <?php endif; ?>

                <?php foreach ($ekonomi['hedefler'] as $hedef): ?>
                    <?php
                    $yuzde = (int) floor($hedef['biriken'] * 100 / $hedef['hedef']);
                    $tavan = min($kullanici['altin'], $hedef['hedef'] - $hedef['biriken']);
                    ?>
                    <div class="bg-dark rounded p-3 mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <strong class="text-white"><?= e($hedef['baslik']) ?></strong>
                            <span><?= (int) $hedef['biriken'] ?> / <?= (int) $hedef['hedef'] ?> Altın (%<?= $yuzde ?>)</span>
                        </div>
                        <div class="progress bg-secondary mb-2">
                            <div class="progress-bar bg-primary" style="width: <?= $yuzde ?>%;"></div>
                        </div>
                        <?php if ($hedef['biriken'] >= $hedef['hedef']): ?>
                            <span class="badge bg-success">Hedefe ulaşıldı!</span>
                        <?php elseif ($guardian && $tavan > 0): ?>
                            <form method="POST" action="market.php" class="input-group input-group-sm w-auto" style="max-width: 260px;">
                                <input type="hidden" name="hedef_id" value="<?= e($hedef['id']) ?>">
                                <input type="number" class="form-control bg-secondary border-0" name="miktar" min="1" max="<?= (int) $tavan ?>" placeholder="Altın" required>
                                <button type="submit" name="islem" value="katki" class="btn btn-info text-dark">Katkı Yap</button>
                            </form>
                        <?php endif; ?>
                        <?php if (!$guardian && ($hedef['biriken'] === 0 || $hedef['biriken'] >= $hedef['hedef'])): ?>
                            <form method="POST" action="market.php" class="mt-2" onsubmit="return confirm('Bu hedefi silmek istediğinize emin misiniz?');">
                                <input type="hidden" name="hedef_id" value="<?= e($hedef['id']) ?>">
                                <button type="submit" name="islem" value="hedef_sil" class="btn btn-sm btn-danger">Sil</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/alt_bilgi.php'; ?>