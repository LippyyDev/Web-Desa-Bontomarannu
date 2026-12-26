<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?? 'Website Desa Bonto Marannu' ?></title>
    <meta name="<?= csrf_header() ?>" content="<?= csrf_hash() ?>">
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/favicon.png') ?>">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <?= $this->renderSection('head_preload') ?>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <?php
    $bundleCssPath = FCPATH . 'assets/css/guest/guest-bundle.min.css';
    $bundleJsPath  = FCPATH . 'assets/js/guest/guest-bundle.min.js';
    $bundleCssVer  = is_file($bundleCssPath) ? filemtime($bundleCssPath) : '1';
    $bundleJsVer   = is_file($bundleJsPath) ? filemtime($bundleJsPath) : '1';
    $hasFlash      = session()->getFlashdata('success')
        || session()->getFlashdata('message')
        || session()->getFlashdata('error')
        || session()->getFlashdata('info');
    $isHomeRoute   = (trim(uri_string(), '/') === '');
    $loadSwal      = (!$isHomeRoute || $hasFlash);
    ?>
    <link rel="stylesheet" href="<?= base_url('assets/css/guest/guest-bundle.min.css?v=' . $bundleCssVer) ?>">
    <?= $this->renderSection('styles') ?>
</head>
<body class="d-flex flex-column min-vh-100">
<?= $this->include('Components/GuestNavbar') ?>

<main class="page-wrapper flex-grow-1 min-vh-100">
    <div class="pt-5"></div>


    <?= $this->renderSection('content') ?>
</main>

<?= $this->include('Guest/footer') ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" defer></script>
<?php if ($loadSwal): ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
<script src="<?= base_url('assets/js/components/sweetalert.js') ?>" defer></script>
<?= $this->include('Components/FlashMessage') ?>
<?php endif; ?>
<script src="<?= base_url('assets/js/guest/guest-bundle.min.js?v=' . $bundleJsVer) ?>" defer></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>

