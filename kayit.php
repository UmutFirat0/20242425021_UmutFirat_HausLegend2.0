<?php
require_once __DIR__ . '/includes/hesap.php';

const BASVURU_SINIRI = 20;

if (aktif_kullanici() !== null) {
    yonlendir('index.php');
}

$ad = '';
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad = form_verisi('kullanici_adi');
    $parola = form_verisi('parola');

    veri_kilitle();
    $basvurular = kayitlari_oku('basvurular');

    if (($hata = kullanici_adi_hatasi($ad)) !== null) {
        $hatalar[] = $hata;
    } elseif (ad_kullaniliyor(kayitlari_oku('kullanicilar'), $ad) || ad_kullaniliyor($basvurular, $ad)) {
        $hatalar[] = 'Bu kullanıcı adı zaten kullanılıyor.';
    }
    if (($hata = parola_hatasi($parola)) !== null) {
        $hatalar[] = $hata;
    } elseif ($parola !== form_verisi('parola_tekrar')) {
        $hatalar[] = 'Parolalar birbiriyle aynı değil.';
    }
    if (count($basvurular) >= BASVURU_SINIRI) {
        $hatalar[] = 'Çok fazla bekleyen başvuru var. Daha sonra tekrar deneyin.';
    }

    if (empty($hatalar)) {
        $basvurular[] = [
            'id' => yeni_id('b'),
            'kullanici_adi' => $ad,
            'parola_hash' => password_hash($parola, PASSWORD_DEFAULT),
            'tarih' => date('Y-m-d H:i:s')
        ];
        veri_yaz('basvurular', $basvurular);
        mesaj_ayarla('success', 'Başvurunuz alındı. Legend Master onayladıktan sonra giriş yapabilirsiniz.');
        yonlendir('giris.php');
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>HausLegend - Hesap Oluştur</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link href="assets/lib/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/tema.css" rel="stylesheet">
    <script src="assets/js/tema.js"></script>
</head>
<body>
    <div class="container-fluid">
        <div class="row align-items-center justify-content-center" style="min-height: 100vh;">
            <div class="col-12 col-sm-8 col-md-6 col-lg-5 col-xl-4">
                <div class="bg-secondary rounded p-4 p-sm-5 my-4 mx-3">
                    <div class="text-center mb-4">
                        <h3 class="text-primary"><i class="fa fa-gamepad me-2"></i>HausLegend</h3>
                        <h5 class="mb-0">Hesap Oluştur</h5>
                    </div>
                    <?php foreach ($hatalar as $hata): ?>
                        <div class="alert alert-danger" role="alert"><?= e($hata) ?></div>
                    <?php endforeach; ?>
                    <form method="POST" action="kayit.php">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="kullanici_adi" name="kullanici_adi" value="<?= e($ad) ?>" placeholder="Kullanıcı Adı" minlength="3" maxlength="20" required>
                            <label for="kullanici_adi">Kullanıcı Adı</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input type="password" class="form-control" id="parola" name="parola" placeholder="Parola" minlength="8" maxlength="72" required>
                            <label for="parola">Parola (en az 8 karakter)</label>
                        </div>
                        <div class="form-floating mb-4">
                            <input type="password" class="form-control" id="parola_tekrar" name="parola_tekrar" placeholder="Parola Tekrar" minlength="8" maxlength="72" required>
                            <label for="parola_tekrar">Parola Tekrar</label>
                        </div>
                        <button type="submit" class="btn btn-primary py-3 w-100 mb-3">Başvuru Gönder</button>
                    </form>
                    <p class="text-center mb-0">Hesabın var mı? <a href="giris.php">Giriş Yap</a></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>