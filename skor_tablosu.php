<?php
require_once __DIR__ . '/includes/oturum.php';
require_once __DIR__ . '/includes/gorev_kurallari.php';
giris_zorunlu();

function lider(array $haftalik, string $alan): ?string
{
    $en = null;
    foreach ($haftalik as $kisi) {
        if ($kisi[$alan] > 0 && ($en === null || $kisi[$alan] > $en[$alan])) {
            $en = $kisi;
        }
    }
    return $en['ad'] ?? null;
}

$guardianlar = array_values(array_filter(kayitlari_oku('kullanicilar'), fn($k) => $k['rol'] === 'Guardian'));
usort($guardianlar, fn($a, $b) => $b['toplam_xp'] <=> $a['toplam_xp']);

$haftalik = [];
foreach ($guardianlar as $kisi) {
    $haftalik[$kisi['id']] = ['ad' => $kisi['kullanici_adi'], 'xp' => 0, 'gorev' => 0, 'gece' => 0];
}

$sinir = date('Y-m-d H:i:s', strtotime('-7 days'));
$toplam_gorev = 0;

foreach (kayitlari_oku('gecmis') as $kayit) {
    $id = $kayit['kullanici_id'];
    if ($kayit['tarih'] < $sinir || !isset($haftalik[$id])) {
        continue;
    }
    $saat = (int) date('G', strtotime($kayit['tarih']));
    $haftalik[$id]['xp'] += $kayit['xp'];
    $haftalik[$id]['gorev']++;
    if ($saat >= 22 || $saat < 6) {
        $haftalik[$id]['gece']++;
    }
    $toplam_gorev++;
}

$unvanlar = [];
if ($toplam_gorev > 0) {
    $en_az = $haftalik;
    uasort($en_az, fn($a, $b) => $a['gorev'] <=> $b['gorev']);

    $unvanlar = [
        ['fa-crown', 'Haftanın MVP\'si', lider($haftalik, 'xp'), 'Son 7 günde en çok XP'],
        ['fa-bolt', 'En Hızlı Kurtarıcı', lider($haftalik, 'gorev'), 'En çok görev bitiren'],
        ['fa-moon', 'Gece Kuşu', lider($haftalik, 'gece'), 'Gece 22.00 - 06.00 arası çalışan'],
        ['fa-couch', 'Koltuğun Koruyucusu', reset($en_az)['ad'], 'En az görev bitiren']
    ];
}

require __DIR__ . '/includes/ust_menu.php';
?>
<div class="container-fluid pt-4 px-4">
    <div class="row g-4">
        <?php if (empty($unvanlar)): ?>
            <div class="col-12">
                <div class="bg-secondary rounded p-4">
                    <h6 class="mb-3">Haftanın Unvanları</h6>
                    <p class="mb-0">Henüz kayıt eklenmedi</p>
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($unvanlar as [$ikon, $unvan_adi, $sahibi, $aciklama]): ?>
            <div class="col-sm-6 col-xl-3">
                <div class="bg-secondary rounded p-4 h-100 text-center">
                    <i class="fa <?= $ikon ?> fa-3x text-primary mb-3"></i>
                    <h6><?= e($unvan_adi) ?></h6>
                    <h5 class="text-white"><?= e($sahibi ?? 'Henüz yok') ?></h5>
                    <small><?= e($aciklama) ?></small>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="col-xl-7">
            <div class="bg-secondary rounded p-4 h-100">
                <h6 class="mb-4">Liderlik Tablosu</h6>
                <?php if (empty($guardianlar)): ?>
                    <p class="mb-0">Henüz kayıt eklenmedi</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle table-bordered table-hover mb-0">
                            <thead>
                                <tr class="text-white">
                                    <th>Sıra</th>
                                    <th>Guardian</th>
                                    <th>Rütbe</th>
                                    <th>Toplam XP</th>
                                    <th>Haftalık XP</th>
                                    <th>Seri</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($guardianlar as $sira => $kisi): ?>
                                    <tr>
                                        <td><?= $sira + 1 ?></td>
                                        <td><?= e($kisi['kullanici_adi']) ?></td>
                                        <td><?= e(rutbe_bul($kisi['rol'], $kisi['toplam_xp'])) ?></td>
                                        <td><?= (int) $kisi['toplam_xp'] ?></td>
                                        <td><?= (int) $haftalik[$kisi['id']]['xp'] ?></td>
                                        <td><?= (int) guncel_seri($kisi) ?> gün</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="bg-secondary rounded p-4 h-100">
                <h6 class="mb-4">Haftalık XP Grafiği</h6>
                <canvas id="xp_grafigi"></canvas>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    new Chart(document.getElementById('xp_grafigi'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column(array_values($haftalik), 'ad'), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{
                label: 'Son 7 gün XP',
                data: <?= json_encode(array_column(array_values($haftalik), 'xp')) ?>,
                backgroundColor: getComputedStyle(document.documentElement).getPropertyValue('--primary')
            }]
        },
        options: { scales: { y: { beginAtZero: true } } }
    });
});
</script>
<?php require __DIR__ . '/includes/alt_bilgi.php'; ?>