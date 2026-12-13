<?php
require_once __DIR__ . '/includes/oturum.php';

if (aktif_kullanici() !== null) {
    yonlendir('index.php');
}

$hata = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $ad = $_POST["kullanici_adi"] ?? null;
    $parola = $_POST["parola"] ?? null;

    if (!is_string($ad) || !is_string($parola)) {
        $hata = "Giriş bilgilerini kontrol edin.";
    } else {
        $ad = trim($ad);

        if ($ad === '') {
            $hata = "Kullanıcı adı alanını doldurun.";
        } elseif ($parola === '') {
            $hata = "Parola alanını doldurun.";
        } else {
            foreach (kayitlari_oku('kullanicilar') as $kullanici) {
                if ($kullanici['kullanici_adi'] === $ad && password_verify($parola, $kullanici['parola_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['kullanici_id'] = $kullanici['id'];
                    yonlendir('index.php');
                }
            }
            $hata = "Geçersiz kullanıcı adı veya parola!";
            foreach (kayitlari_oku('basvurular') as $basvuru) {
                if ($basvuru['kullanici_adi'] === $ad && password_verify($parola, $basvuru['parola_hash'])) {
                    $hata = "Hesabınız henüz Legend Master tarafından onaylanmadı.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>HausLegend - Giriş Yap</title>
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
                        <h5 class="mb-0">Giriş Yap</h5>
                    </div>
                    <?php mesaj_goster(); ?>
                    <?php if ($hata !== ''): ?>
                        <div class="alert alert-danger" role="alert"><?= e($hata) ?></div>
                    <?php endif; ?>
                    <form method="POST" action="giris.php">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="floatingInput" name="kullanici_adi" placeholder="Kullanıcı Adı" required>
                            <label for="floatingInput">Kullanıcı Adı</label>
                        </div>
                        <div class="form-floating mb-4">
                            <input type="password" class="form-control" id="floatingPassword" name="parola" placeholder="Parola" required>
                            <label for="floatingPassword">Parola</label>
                        </div>
                        <button type="submit" class="btn btn-primary py-3 w-100 mb-3">Giriş Yap</button>
                    </form>
                    <p class="text-center mb-0">Hesabın yok mu? <a href="kayit.php">Hesap Oluştur</a></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>