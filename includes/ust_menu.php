<?php
require_once __DIR__ . '/oturum.php';
$menu_kullanici = giris_zorunlu();
$menu_resim = 'assets/img/user.jpg';
$unvan = rutbe_bul($menu_kullanici['rol'], $menu_kullanici['toplam_xp']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>HausLegend - Yönetim Paneli</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/tema.css" rel="stylesheet">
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
                        <img class="rounded-circle" src="<?php echo $menu_resim; ?>" alt="" style="width: 40px; height: 40px; object-fit: contain; background-color: #191c24;">
                        <div class="bg-success rounded-circle border border-2 border-white position-absolute end-0 bottom-0 p-1"></div>
                    </div>
                    <div class="ms-3">
                        <h6 class="mb-0"><?php echo e($menu_kullanici['kullanici_adi']); ?></h6>
                        <span><?php echo e($menu_kullanici['rol']); ?></span>
                        <small class="d-block text-primary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px;"><?php echo e($unvan); ?></small>
                    </div>
                </div>
                <div class="navbar-nav w-100">
                    <a href="index.php" class="nav-item nav-link"><i class="fa fa-tachometer-alt me-2"></i>Ana Panel</a>
                    <?php if ($menu_kullanici['rol'] === 'Legend Master'): ?>
                        <a href="gorev_islemleri.php" class="nav-item nav-link"><i class="fa fa-tasks me-2"></i>Görev İşlemleri</a>
                    <?php endif; ?>
                    <a href="cikis.php" class="nav-item nav-link"><i class="fa fa-sign-out-alt me-2"></i>Çıkış Yap</a>
                </div>
            </nav>
        </div>
        <div class="content">
            <nav class="navbar navbar-expand bg-secondary navbar-dark sticky-top px-4 py-0" style="height: 64px;">
                <a href="#" class="sidebar-toggler flex-shrink-0"><i class="fa fa-bars"></i></a>
                <select id="tema_secimi" class="form-select form-select-sm bg-dark border-0 w-auto ms-3" aria-label="Tema rengi">
                    <option value="kirmizi">Kırmızı</option>
                    <option value="zumrut">Zümrüt</option>
                    <option value="altin">Altın</option>
                    <option value="buz">Buz Mavisi</option>
                </select>
                <div class="navbar-nav align-items-center ms-auto">
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <img class="rounded-circle me-lg-2" src="<?php echo $menu_resim; ?>" alt="" style="width: 40px; height: 40px; object-fit: contain; background-color: #191c24;">
                            <span class="d-none d-lg-inline-flex"><?php echo e($menu_kullanici['kullanici_adi']); ?> (<?php echo e($unvan); ?>)</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="cikis.php" class="dropdown-item">Çıkış Yap</a>
                        </div>
                    </div>
                </div>
            </nav>
            <div class="container-fluid pt-4 px-4"><?php mesaj_goster(); ?></div>