<?php
require_once __DIR__ . '/oturum.php';
$menu_kullanici = giris_zorunlu();
$bas_harf = strtoupper(substr($menu_kullanici['kullanici_adi'], 0, 1));
$unvan = rutbe_bul($menu_kullanici['rol'], $menu_kullanici['toplam_xp']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>HausLegend - Yönetim Paneli</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link href="assets/lib/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/tema.css" rel="stylesheet">
    <script src="assets/js/tema.js"></script>
</head>
<body>
    <div class="container-fluid position-relative d-flex p-0">
        <div class="sidebar pe-4 pb-3">
            <nav class="navbar bg-secondary navbar-dark">
                <a href="index.php" class="navbar-brand mx-4 mb-3">
                    <h3 class="text-primary"><i class="fa fa-gamepad me-2"></i>HausLegend</h3>
                </a>
                <div class="d-flex align-items-center ms-4 mb-4">
                    <div class="position-relative">
                        <span class="avatar"><?php echo e($bas_harf); ?></span>
                        <div class="bg-success rounded-circle border border-2 border-white position-absolute end-0 bottom-0 p-1"></div>
                    </div>
                    <div class="ms-3">
                        <h6 class="mb-0"><?php echo e($menu_kullanici['kullanici_adi']); ?></h6>
                        <small class="d-block text-primary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px;"><?php echo e($unvan); ?></small>
                        <?php if ($menu_kullanici['rol'] === 'Guardian'): ?>
                            <?php $hedef_xp = $menu_kullanici['toplam_xp'] < 41 ? 41 : 101; ?>
                            <div class="progress bg-dark mt-1" style="height: 5px;">
                                <div class="progress-bar bg-primary" style="width: <?php echo min(100, (int) ($menu_kullanici['toplam_xp'] * 100 / $hedef_xp)); ?>%;"></div>
                            </div>
                            <small style="font-size: 0.7rem;"><?php echo $menu_kullanici['toplam_xp'] >= 101 ? 'En yüksek rütbe' : 'Sonraki rütbe: ' . ($hedef_xp - $menu_kullanici['toplam_xp']) . ' XP'; ?></small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="navbar-nav w-100">
                    <a href="index.php" class="nav-item nav-link"><i class="fa fa-tachometer-alt me-2"></i>Ana Panel</a>
                    <a href="profil.php" class="nav-item nav-link"><i class="fa fa-user me-2"></i>Profilim</a>
                    <a href="market.php" class="nav-item nav-link"><i class="fa fa-store me-2"></i>Market</a>
                    <a href="oduller.php" class="nav-item nav-link"><i class="fa fa-gift me-2"></i>Ödül Dükkanı</a>
                    <a href="skor_tablosu.php" class="nav-item nav-link"><i class="fa fa-trophy me-2"></i>Skor Tablosu</a>
                    <?php if ($menu_kullanici['rol'] === 'Legend Master'): ?>
                        <a href="gorev_islemleri.php" class="nav-item nav-link"><i class="fa fa-tasks me-2"></i>Görev İşlemleri</a>
                        <a href="kullanici_yonetimi.php" class="nav-item nav-link"><i class="fa fa-users me-2"></i>Kullanıcılar</a>
                    <?php endif; ?>
                    <a href="cikis.php" class="nav-item nav-link"><i class="fa fa-sign-out-alt me-2"></i>Çıkış Yap</a>
                </div>
            </nav>
        </div>
        <div class="content">
            <nav class="navbar navbar-expand bg-secondary navbar-dark sticky-top px-4 py-0" style="height: 64px;">
                <a href="#" class="sidebar-toggler flex-shrink-0"><i class="fa fa-bars"></i></a>
                <select id="tema_secimi" class="form-select form-select-sm bg-dark border-0 w-auto ms-3" style="max-width: 160px;" aria-label="Tema">
                    <option value="klasik">Klasik</option>
                    <option value="gta">GTA VI</option>
                    <option value="cyberpunk">Cyberpunk 2077</option>
                    <option value="elden">Elden Ring</option>
                    <option value="minecraft">Minecraft</option>
                    <option value="spiderman">Spider-Man</option>
                </select>
                <select id="palet_secimi" class="form-select form-select-sm bg-dark border-0 w-auto ms-2" style="max-width: 160px;" aria-label="Renk paleti"></select>
                <button type="button" id="mod_dugmesi" class="btn btn-sm bg-dark border-0 ms-2" title="Açık / koyu görünüm"><i class="fa fa-adjust text-primary"></i></button>
                <div class="navbar-nav align-items-center ms-auto">
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <span class="avatar me-lg-2"><?php echo e($bas_harf); ?></span>
                            <span class="d-none d-lg-inline-flex"><?php echo e($menu_kullanici['kullanici_adi']); ?></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="profil.php" class="dropdown-item">Profilim</a>
                            <a href="cikis.php" class="dropdown-item">Çıkış Yap</a>
                        </div>
                    </div>
                </div>
            </nav>
            <div class="container-fluid pt-4 px-4"><?php mesaj_goster(); ?></div>