<?= $this->extend('Guest/layout') ?>

<?= $this->section('head_preload') ?>
<link rel="preload" as="image" href="<?= base_url('assets/img/bantaeng-1.webp') ?>" fetchpriority="high">
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<!-- AOS (Animate On Scroll) — non-blocking load -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css"></noscript>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$mapsEmbed = $desaProfile['maps_embed_url'] ?? null;
$defaultEmbed = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3979.9782469360237!2d120.245!3d-5.435!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zNcKwMjYnMDYuMCJTIDEyMMKwMTQnNDIuMCJF!5e0!3m2!1sen!2sid!4v1704090000';
$profileDescription = $desaProfile['deskripsi_lokasi'] ?? 'Padang Loang adalah desa yang terus bergerak maju dengan semangat gotong royong, pelayanan yang terbuka, dan pembangunan yang dekat dengan kebutuhan masyarakat.';
$heroImage = !empty($albums[0]['thumbnail'])
    ? base_url($albums[0]['thumbnail'])
    : (!empty($news[0]['thumbnail']) ? base_url($news[0]['thumbnail']) : base_url('assets/img/logolandscape.webp'));
?>
<?php
$heroImages = [
    base_url('assets/img/bantaeng-1.webp'),
    base_url('assets/img/bantaeng-2.webp'),
    base_url('assets/img/bantaeng-3.webp'),
    base_url('assets/img/bantaeng-4.webp'),
    base_url('assets/img/bantaeng-5.webp')
];
?>

<section class="hero-section position-relative overflow-hidden d-flex flex-column">
    <div class="hero-media" aria-hidden="true">
        <div id="heroBgCarousel" class="carousel slide carousel-fade h-100 w-100" data-bs-ride="carousel" data-bs-pause="false" data-bs-interval="4000">
            <div class="carousel-inner h-100 w-100">
                <?php foreach ($heroImages as $index => $img): ?>
                    <?php if ($index === 0): ?>
                        <div class="carousel-item h-100 w-100 active">
                            <img src="<?= esc($img) ?>" alt="" width="1600" height="900" class="w-100 h-100 object-fit-cover" fetchpriority="high" decoding="async">
                        </div>
                    <?php else: ?>
                        <div class="carousel-item h-100 w-100"
                             data-hero-bg="<?= esc($img) ?>"
                             style="background-size: cover; background-position: center;">
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="hero-overlay" aria-hidden="true"></div>
    <div class="hero-texture position-absolute w-100 h-100" aria-hidden="true" style="inset: 0; z-index: -1; pointer-events: none;"></div>
    
    <div class="container position-relative flex-grow-1 d-flex flex-column justify-content-center align-items-center text-center z-2">
        <div class="hero-content">
            <span class="hero-kicker-new">SELAMAT DATANG DI WEBSITE</span>
            <h1 class="hero-title-new">Desa<br>Bonto Marannus<br><span style="font-size: 0.45em; font-weight: 600; opacity: 0.9; position: relative; top: -0.5em;">Kabupaten Bantaeng</span></h1>
            <p class="hero-subtitle-new">Informasi layanan, berita, dan dokumentasi kegiatan Desa Bonto Marannu.</p>
            <a href="#about" class="btn btn-hero-glass">Mulai Jelajah</a>
        </div>
    </div>
    
    <div class="hero-footer-weather w-100 pb-5 text-center z-2 position-relative">
        <div class="d-flex justify-content-center align-items-center gap-3 gap-md-4 flex-wrap px-3" style="color: #ffffff; opacity: 0.95; font-size: 0.9rem; font-weight: 500;">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-geo-alt-fill"></i>
                <span>Bantaeng</span>
            </div>
            <div class="d-none d-md-block opacity-50">|</div>
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-clock"></i>
                <span id="current-time">--:-- WITA</span>
            </div>
            <div class="d-none d-md-block opacity-50">|</div>
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-cloud-sun" id="weather-icon"></i>
                <span id="weather-temp">--°C</span>
            </div>
            <div class="d-none d-md-block opacity-50">|</div>
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-droplet"></i>
                <span id="weather-humidity">--%</span>
            </div>
            <div class="d-none d-md-block opacity-50">|</div>
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-wind"></i>
                <span id="weather-wind">-- km/h</span>
            </div>
            <div class="d-none d-md-block opacity-50">|</div>
            <div class="d-flex align-items-center gap-2" title="Kualitas Udara (US AQI)">
                <i class="bi bi-lungs"></i>
                <span id="weather-aqi">AQI: --</span>
            </div>
        </div>
    </div>
</section>

<section id="about" class="about-hero-section">
    <div class="container-fluid px-xl-5">
        <div class="about-grid">
            <!-- Left Column -->
            <div class="about-left">
                <div class="about-kicker" data-aos="fade-up">TENTANG DESA</div>
                <h2 class="about-title" data-aos="fade-up" data-aos-delay="100">Mengenal <strong class="fw-bold" style="color: #166534;">Desa</strong> Bonto Marannu</h2>
                <div class="about-checks mt-4 mb-4" data-aos="fade-up" data-aos-delay="200">
                    <span class="me-3"><i class="bi bi-check2 text-primary"></i> Udara pegunungan</span>
                    <span><i class="bi bi-check2 text-primary"></i> Gotong royong</span>
                </div>
                <p class="about-desc text-muted mb-5" style="line-height: 1.6;" data-aos="fade-up" data-aos-delay="300">
                    Desa Bonto Marannu berada di dataran tinggi Kecamatan Uluere, Kabupaten Bantaeng. Udaranya sejuk dan perbukitannya hijau. Warga menanam kopi dan sayuran, dan peternakan sapi perahnya menjadi daya tarik ekowisata.
                </p>
                <a href="<?= base_url('/profil') ?>" class="about-cta-link fw-bold text-dark text-decoration-none d-inline-flex align-items-center hover-arrow" data-aos="fade-up" data-aos-delay="400">
                    Profil Desa <span class="icon-circle ms-3"><i class="bi bi-arrow-right"></i></span>
                </a>
            </div>

            <!-- Center Column (Carousel) -->
            <div class="about-center d-flex justify-content-center" data-aos="zoom-in" data-aos-delay="150">
                <div class="about-image-card">
                    
                    <div id="aboutCarousel" class="carousel slide carousel-fade h-100" data-bs-ride="carousel">
                        <div class="carousel-inner h-100">
                            <div class="carousel-item active h-100">
                                <img src="<?= base_url('assets/img/bantaeng-card-1.webp') ?>" width="405" height="595" loading="lazy" decoding="async" class="d-block w-100 h-100 object-fit-cover" alt="Bantaeng 1">
                            </div>
                            <div class="carousel-item h-100">
                                <img src="<?= base_url('assets/img/bantaeng-card-2.webp') ?>" width="405" height="595" loading="lazy" decoding="async" class="d-block w-100 h-100 object-fit-cover" alt="Bantaeng 2">
                            </div>
                            <div class="carousel-item h-100">
                                <img src="<?= base_url('assets/img/bantaeng-card-3.webp') ?>" width="405" height="595" loading="lazy" decoding="async" class="d-block w-100 h-100 object-fit-cover" alt="Bantaeng 3">
                            </div>
                        </div>
                        <div class="about-carousel-controls">
                            <button class="btn btn-sm btn-light rounded-circle shadow-sm" type="button" data-bs-target="#aboutCarousel" data-bs-slide="prev">
                                <i class="bi bi-chevron-left"></i>
                            </button>
                            <button class="btn btn-sm btn-light rounded-circle shadow-sm ms-2" type="button" data-bs-target="#aboutCarousel" data-bs-slide="next">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="about-card-overlay">
                        <p class="about-card-subtitle mb-0 d-flex align-items-center fs-5 fw-bold text-white">
                            <i class="bi bi-geo-alt-fill me-2"></i> Bantaeng
                        </p>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="about-right" data-aos="fade-up" data-aos-delay="200">
                <div class="about-info-list">
                    <div class="info-item d-flex justify-content-between align-items-center py-3 border-bottom">
                        <span class="info-label text-muted">Profil Desa</span>
                        <a href="<?= base_url('/profil') ?>" class="info-val fw-bold text-dark text-decoration-none d-inline-flex align-items-center hover-arrow">Lihat Profil <i class="bi bi-arrow-right ms-2 fs-5"></i></a>
                    </div>
                    <div class="info-item d-flex justify-content-between align-items-center py-3 border-bottom">
                        <span class="info-label text-muted">Geografi Desa</span>
                        <a href="<?= base_url('/geografis') ?>" class="info-val fw-bold text-dark text-decoration-none d-inline-flex align-items-center hover-arrow">Lihat Peta <i class="bi bi-arrow-right ms-2 fs-5"></i></a>
                    </div>
                    <div class="info-item d-flex justify-content-between align-items-center py-3 border-bottom">
                        <span class="info-label text-muted">Pemerintahan</span>
                        <a href="<?= base_url('/perangkat-desa') ?>" class="info-val fw-bold text-dark text-decoration-none d-inline-flex align-items-center hover-arrow">Perangkat Desa <i class="bi bi-arrow-right ms-2 fs-5"></i></a>
                    </div>
                </div>

                <div class="about-map-card p-0 bg-white rounded-4 shadow-sm border border-light w-100 position-relative overflow-hidden">
                    <!-- data-src: lazy loaded via IntersectionObserver di home.js -->
                    <iframe data-src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d7943.595994392008!2d119.91249047356614!3d-5.447609309467859!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dbeb0e2a1e219d5%3A0x964855ec2fd33e44!2sBonto%20Marannu%2C%20Kec.%20Uluere%2C%20Kabupaten%20Bantaeng%2C%20Sulawesi%20Selatan!5e0!3m2!1sid!2sid!4v1768373212743!5m2!1sid!2sid" style="border:0; position:absolute; top:0; left:0; width:100%; height:100%;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="home-pengumuman-section py-5">
    <div style="max-width: 1400px; margin: 0 auto; width: 100%; padding: 0 1rem;">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-5">
            <div class="mb-4 mb-md-0" data-aos="fade-up">
                <span class="section-kicker text-start d-block" style="color: #a7f3d0;">Informasi Publik</span>
                <h2 class="section-title text-start mb-0 text-white">Pengumuman <span style="color: #4ade80;">Terbaru</span></h2>
            </div>
            <div data-aos="fade-up" data-aos-delay="150">
                <a href="<?= base_url('/pengumuman') ?>" class="btn btn-light rounded-pill px-4 fw-bold" style="color: #166534;">Lihat Semua</a>
            </div>
        </div>
        
        <?php if (!empty($pengumuman)): ?>
            <div class="row g-4">
                <?php foreach ($pengumuman as $index => $item): ?>
                    <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="<?= min($index * 100, 400) ?>">
                        <div class="pengumuman-card h-100">
                            <div class="pengumuman-img-wrapper">
                                <div class="pengumuman-date-pill">
                                    <i class="bi bi-calendar-event"></i> <?= tanggal_indo('d M Y', strtotime($item['created_at'])) ?>
                                </div>
                                <?php if (!empty($item['thumbnail'])): ?>
                                    <img src="<?= base_url($item['thumbnail']) ?>" alt="<?= esc($item['judul']) ?>" loading="lazy" decoding="async">
                                <?php else: ?>
                                    <div class="pengumuman-placeholder"><i class="bi bi-megaphone"></i></div>
                                <?php endif; ?>
                            </div>
                            <div class="pengumuman-card-body">
                                <h5 class="pengumuman-title"><?= esc($item['judul']) ?></h5>
                                <p class="pengumuman-excerpt"><?= esc(word_limiter(teks_polos($item['isi']), 12, '...')) ?></p>
                                <div class="pengumuman-footer">
                                    <a href="<?= base_url('/pengumuman') ?>" class="pengumuman-action text-success stretched-link text-decoration-none px-0">
                                        Baca Selengkapnya <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <div class="text-center text-white-50 py-4">
                <p>Belum ada pengumuman terbaru.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="home-berita-section py-5">
    <div style="max-width: 1400px; margin: 0 auto; width: 100%; padding: 0 1rem;">
        <div class="text-center mb-5" data-aos="fade-up">
            <span class="section-kicker d-block mx-auto text-dark">Warta Desa</span>
            <h2 class="section-title mb-3 text-dark">Informasi <span style="color: #166534;">Terkini</span></h2>
            <p class="text-muted mx-auto" style="max-width: 600px;">Kabar terbaru tentang kegiatan warga dan pemerintah desa.</p>
        </div>

        <?php if (!empty($news) && count($news) > 0): ?>
            <div class="berita-magazine-grid">
                <!-- Large Card (Left) -->
                <?php $mainNews = $news[0]; ?>
                <div class="berita-float-wrapper" style="animation-delay: 0s;" data-aos="zoom-in">
                    <a href="<?= base_url('/berita/' . $mainNews['id']) ?>" class="berita-card berita-main-card" data-tilt data-tilt-max="10" data-tilt-speed="400" data-tilt-glare data-tilt-max-glare="0.5" data-tilt-scale="1.03" data-tilt-gyroscope="false">
                        <div class="berita-main-img-wrapper">
                            <?php if (!empty($mainNews['thumbnail'])): ?>
                                <img src="<?= base_url($mainNews['thumbnail']) ?>" alt="<?= esc($mainNews['judul']) ?>" loading="lazy" decoding="async" onerror="this.onerror=null;this.parentElement.innerHTML='<div class=\'berita-placeholder\'><i class=\'bi bi-newspaper\'></i></div>'">
                            <?php else: ?>
                                <div class="berita-placeholder"><i class="bi bi-newspaper"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="berita-main-body">
                            <div class="berita-meta">
                                <span class="category">BERITA DESA</span>
                                <span class="date"><i class="bi bi-dot"></i> <?= tanggal_indo('d M Y', strtotime($mainNews['tanggal_waktu'])) ?></span>
                            </div>
                            <h3 class="berita-main-title"><?= esc($mainNews['judul']) ?></h3>
                            <p class="berita-main-excerpt"><?= esc(character_limiter(teks_polos($mainNews['isi']), 150, '...')) ?></p>
                        </div>
                    </a>
                </div>

                <!-- Small Cards Stack (Right) -->
                <div class="berita-side-cards">
                    <?php for ($i = 1; $i < min(5, count($news)); $i++): ?>
                        <?php $item = $news[$i]; ?>
                        <div class="berita-float-wrapper" style="animation-delay: <?= $i * 0.4 ?>s;" data-aos="zoom-in" data-aos-delay="<?= min($i * 120, 400) ?>">
                            <a href="<?= base_url('/berita/' . $item['id']) ?>" class="berita-card berita-small-card" data-tilt data-tilt-max="12" data-tilt-speed="400" data-tilt-glare data-tilt-max-glare="0.5" data-tilt-scale="1.04" data-tilt-gyroscope="false">
                                <div class="berita-small-img-wrapper">
                                    <?php if (!empty($item['thumbnail'])): ?>
                                        <img src="<?= base_url($item['thumbnail']) ?>" alt="<?= esc($item['judul']) ?>" loading="lazy" decoding="async" onerror="this.onerror=null;this.parentElement.innerHTML='<div class=\'berita-placeholder\'><i class=\'bi bi-newspaper\'></i></div>'">
                                    <?php else: ?>
                                        <div class="berita-placeholder"><i class="bi bi-newspaper"></i></div>
                                    <?php endif; ?>
                                </div>
                                <div class="berita-small-body">
                                    <div class="berita-meta">
                                        <span class="category">BERITA DESA</span>
                                        <span class="date"><i class="bi bi-dot"></i> <?= tanggal_indo('d M Y', strtotime($item['tanggal_waktu'])) ?></span>
                                    </div>
                                    <h4 class="berita-small-title"><?= esc(character_limiter($item['judul'], 60, '...')) ?></h4>
                                </div>
                            </a>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="text-center mt-5">
                <a href="<?= base_url('/berita') ?>" class="btn-solid-green px-5 py-2">Lihat Semua</a>
            </div>
        <?php else: ?>
            <div class="text-center text-muted py-4">
                <p>Belum ada berita terbaru.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="home-galeri-section py-5 mb-5 position-relative overflow-hidden">
    <!-- Dynamic Background & Dark Overlay -->
    <div class="galeri-dynamic-bg" style="position:absolute; inset:0; z-index:-2; background-size:cover; background-position:center; filter:blur(10px); transform:scale(1.1); transition: background-image 0.8s ease-in-out;"></div>
    <div class="galeri-dark-overlay" style="position:absolute; inset:0; z-index:-1; background:rgba(0,0,0,0.65);"></div>

    <div style="max-width: 1400px; margin: 0 auto; width: 100%; padding: 0 1rem; position:relative; z-index:1;">
        <div class="row align-items-center">
            <!-- Left Column: Text & Controls -->
            <div class="col-lg-4 mb-5 mb-lg-0 pe-lg-4">
                <span class="section-kicker text-start d-block" style="color: #a7f3d0;" data-aos="fade-up">Galeri Desa</span>
                <h2 class="section-title text-start mb-3 text-white" data-aos="fade-up" data-aos-delay="100">Koleksi <span style="color: #4ade80;">Foto</span></h2>
                <p class="text-white-50 mb-4" style="line-height: 1.6;" data-aos="fade-up" data-aos-delay="200">
                    Foto kegiatan dan pemandangan Desa Bonto Marannu.
                </p>
                <div class="d-flex align-items-center mb-4" data-aos="fade-up" data-aos-delay="300">
                    <a href="<?= base_url('/galeri') ?>" class="btn btn-light rounded-pill px-4 fw-bold" style="color: #166534;">Lihat Semua</a>
                </div>
                
                <?php if (!empty($albums) && count($albums) > 0): ?>
                <div class="galeri-controls">
                    <button class="btn-galeri-nav" id="btn-galeri-prev" aria-label="Previous image">
                        <i class="bi bi-chevron-left"></i>
                    </button>
                    <button class="btn-galeri-nav" id="btn-galeri-next" aria-label="Next image">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right Column: Slider -->
            <div class="col-lg-8" data-aos="fade-up" data-aos-delay="150">
                <?php if (!empty($albums) && count($albums) > 0): ?>
                    <?php $galeriItems = array_slice($albums, 0, 5); ?>
                    <div class="galeri-slider-container" id="galeri-slider-container">
                        <div class="galeri-slider-track" id="galeri-slider-track">
                            <?php foreach ($galeriItems as $album): ?>
                                <a href="<?= base_url('/galeri/' . $album['id']) ?>" class="galeri-slide-card">
                                    <?php if (!empty($album['thumbnail'])): ?>
                                        <img src="<?= base_url($album['thumbnail']) ?>" alt="<?= esc($album['nama_album']) ?>" class="galeri-img" loading="lazy" decoding="async" onerror="this.onerror=null;this.outerHTML='<div class=\'galeri-placeholder\'><i class=\'bi bi-images\'></i></div>'">
                                    <?php else: ?>
                                        <div class="galeri-placeholder"><i class="bi bi-images"></i></div>
                                    <?php endif; ?>
                                    <div class="galeri-overlay">
                                        <div class="galeri-kicker">Album</div>
                                        <h3 class="galeri-title"><?= esc($album['nama_album']) ?></h3>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="text-center text-white-50 py-4 h-100 d-flex align-items-center justify-content-center">
                        <p class="mb-0">Belum ada galeri terbaru.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
    // Infinite Slider Logic for Galeri with Dynamic Background
    document.addEventListener('DOMContentLoaded', function() {
        const track = document.getElementById('galeri-slider-track');
        const btnPrev = document.getElementById('btn-galeri-prev');
        const btnNext = document.getElementById('btn-galeri-next');
        const section = document.querySelector('.home-galeri-section');
        
        if (!track || !btnPrev || !btnNext || !section) return;

        const defaultBg = '<?= base_url('assets/img/section-foto.webp') ?>';
        let galeriBgReady = false;

        function updateBackground(activeCard) {
            let bgUrl = defaultBg;
            if (activeCard) {
                const imgElement = activeCard.querySelector('img.galeri-img');
                if (imgElement && imgElement.src) {
                    bgUrl = imgElement.src;
                }
            }
            
            const bgElement = document.querySelector('.galeri-dynamic-bg');
            if (bgElement && bgUrl) {
                bgElement.style.backgroundImage = `url('${bgUrl}')`;
            }
        }

        // Lazy-initialize dynamic background only when section approaches viewport
        const initialCards = track.querySelectorAll('.galeri-slide-card');
        if (initialCards.length > 0) {
            if ('IntersectionObserver' in window) {
                const bgObs = new IntersectionObserver((entries) => {
                    if (entries[0].isIntersecting && !galeriBgReady) {
                        galeriBgReady = true;
                        updateBackground(initialCards[0]);
                        bgObs.disconnect();
                    }
                }, { rootMargin: '400px 0px' });
                bgObs.observe(section);
            } else {
                updateBackground(initialCards[0]);
            }
        }

        let isAnimating = false;

        btnNext.addEventListener('click', () => {
            if (isAnimating) return;
            isAnimating = true;
            
            const cards = track.querySelectorAll('.galeri-slide-card');
            if (cards.length < 2) {
                isAnimating = false;
                return;
            }
            
            const firstCard = cards[0];
            const nextCard = cards[1]; // This will be the new active card
            const cardWidth = firstCard.offsetWidth;
            const gap = parseFloat(window.getComputedStyle(track).gap) || 24; // 1.5rem = 24px
            
            // Change background immediately as it starts sliding to the next one
            updateBackground(nextCard);
            
            // Animate moving left
            track.style.transition = 'transform 0.5s cubic-bezier(0.25, 1, 0.5, 1)';
            track.style.transform = `translateX(-${cardWidth + gap}px)`;
            
            // After animation, append first item to end and reset transform
            setTimeout(() => {
                track.style.transition = 'none';
                track.appendChild(firstCard);
                track.style.transform = 'translateX(0)';
                isAnimating = false;
            }, 500);
        });

        btnPrev.addEventListener('click', () => {
            if (isAnimating) return;
            isAnimating = true;
            
            const cards = track.querySelectorAll('.galeri-slide-card');
            if (cards.length < 2) {
                isAnimating = false;
                return;
            }
            
            const lastCard = cards[cards.length - 1];
            const cardWidth = lastCard.offsetWidth;
            const gap = parseFloat(window.getComputedStyle(track).gap) || 24;
            
            // Baca layout properties DULU sebelum ada write DOM (hindari forced reflow)
            // cardWidth & gap sudah dibaca di atas — aman

            // Lakukan semua DOM writes sekaligus
            track.style.transition = 'none';
            track.prepend(lastCard);
            track.style.transform = `translateX(-${cardWidth + gap}px)`;
            updateBackground(lastCard);

            // Gunakan double requestAnimationFrame sebagai pengganti forced reflow:
            // rAF pertama: pastikan frame dengan transition:none sudah di-commit
            // rAF kedua: baru tambahkan transition untuk animasi slide-in
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    track.style.transition = 'transform 0.5s cubic-bezier(0.25, 1, 0.5, 1)';
                    track.style.transform = 'translateX(0)';
                    setTimeout(() => {
                        isAnimating = false;
                    }, 500);
                });
            });
        });
    });
</script>

<!-- ================================================
     UMKM PRODUK SECTION
     ================================================ -->
<section class="home-umkm-section py-5 mb-5">
    <div style="max-width: 1400px; margin: 0 auto; width: 100%; padding: 0 1rem;">
        <!-- 10 Cards Grid with Left Title -->
        <div class="row g-4 align-items-stretch">
            <!-- Title Section (Takes 2 cards width = col-lg-6) -->
            <div class="col-12 col-lg-6 d-flex flex-column justify-content-center align-items-start pe-lg-5 mb-4 mb-lg-0" data-aos="fade-up">
                <span class="section-kicker text-dark d-block">UMKM Desa</span>
                <h2 class="section-title text-dark mb-4" style="font-size: 3.5rem; line-height: 1.1;">Produk <br/><span style="color: #166534;">Unggulan</span></h2>
                <p class="text-muted mb-5" style="font-size: 1.1rem; line-height: 1.6;">Produk buatan warga Desa Bonto Marannu.</p>
                <a href="<?= base_url('/umkm') ?>" class="btn-solid-green px-5 py-3 rounded-pill fw-bold">
                    Lihat Semua Katalog <i class="bi bi-arrow-right ms-2"></i>
                </a>
            </div>

            <?php 
            // 6 product slots (2 cards row 1, 4 cards row 2)
            for ($i = 0; $i < 6; $i++): 
            ?>
                <div class="col-6 col-md-4 col-lg-3" data-aos="fade-up" data-aos-delay="<?= min($i * 100, 500) ?>">
                    <?php if (isset($umkmProducts[$i])): ?>
                        <?php $produk = $umkmProducts[$i]; ?>
                        <a href="<?= base_url('/umkm/' . $produk['umkm_id']) ?>" class="umkm-card">
                            <div class="umkm-img-wrapper">
                                <?php if (!empty($produk['gambar_path'])): ?>
                                    <img src="<?= base_url($produk['gambar_path']) ?>" alt="<?= esc($produk['nama_produk']) ?>" loading="lazy" decoding="async" onerror="this.onerror=null;this.outerHTML='<div class=\'umkm-placeholder\'><i class=\'bi bi-shop\'></i></div>'">
                                <?php else: ?>
                                    <div class="umkm-placeholder"><i class="bi bi-shop"></i></div>
                                <?php endif; ?>
                            </div>
                            <div class="umkm-card-body">
                                <h5 class="umkm-title text-truncate d-block w-100" title="<?= esc($produk['nama_produk']) ?>"><?= esc($produk['nama_produk']) ?></h5>
                                <div class="umkm-price-row">
                                    <span class="umkm-price">Rp <?= number_format($produk['harga'], 0, ',', '.') ?></span>
                                    <span class="umkm-action-icon">
                                        <i class="bi bi-arrow-right"></i>
                                    </span>
                                </div>
                            </div>
                        </a>
                    <?php else: ?>
                        <!-- Placeholder "Segera Hadir" -->
                        <div class="umkm-card d-flex flex-column justify-content-center align-items-center text-center p-4" style="background: rgba(255,255,255,0.5); border: 2px dashed rgba(0,0,0,0.1); box-shadow: none;">
                            <i class="bi bi-box-seam text-muted mb-3" style="font-size: 3rem; opacity: 0.3;"></i>
                            <h5 class="fw-bold text-muted mb-2">Segera Hadir</h5>
                            <p class="text-muted small mb-0 opacity-75">Produk unggulan baru sedang dipersiapkan oleh warga desa.</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endfor; ?>
        </div>
    </div>
</section>



<!-- ================================================
     PARIWISATA SECTION
     ================================================ -->
<section class="home-pariwisata-section py-5 mb-5 position-relative overflow-hidden">
    <!-- Dynamic Background & Dark Overlay -->
    <div class="pariwisata-dynamic-bg" style="position:absolute; inset:0; z-index:-2; background-size:cover; background-position:center; filter:blur(10px); transform:scale(1.1); transition: background-image 0.8s ease-in-out;"></div>
    <div class="pariwisata-dark-overlay" style="position:absolute; inset:0; z-index:-1; background:rgba(0,0,0,0.65);"></div>

    <div style="max-width: 1400px; margin: 0 auto; width: 100%; padding: 0 1rem; position:relative; z-index:1;">
        <!-- Header -->
        <div class="text-center mb-5 mt-3" data-aos="fade-up">
            <span class="section-kicker text-light d-block mb-2" style="opacity: 0.9; letter-spacing: 2px;">Jelajahi Keindahan Alam</span>
            <h2 class="section-title text-white mb-3" style="font-size: 3.5rem;">Destinasi <span style="color: #4ade80;">Wisata</span></h2>
            <p class="text-white-50 mx-auto" style="max-width: 600px; font-size: 1.1rem; line-height: 1.6;">
                Daftar tempat wisata di sekitar Desa Bonto Marannu.
            </p>
        </div>

        <?php if (!empty($pariwisataList)): ?>
            <div class="swiper pariwisataSwiper">
                <div class="swiper-wrapper">
                    <?php foreach ($pariwisataList as $wisata): ?>
                        <div class="swiper-slide" data-bg="<?= !empty($wisata['thumbnail_display']) ? base_url($wisata['thumbnail_display']) : base_url('assets/img/logolandscape.webp') ?>">
                            <a href="<?= base_url('/pariwisata/' . $wisata['id']) ?>" class="d-block w-100 h-100 position-relative text-decoration-none">
                                <?php if (!empty($wisata['thumbnail_display'])): ?>
                                    <img src="<?= base_url($wisata['thumbnail_display']) ?>" alt="<?= esc($wisata['nama_tempat']) ?>" class="w-100 h-100" style="object-fit: cover;" loading="lazy" decoding="async">
                                <?php else: ?>
                                    <div class="w-100 h-100 d-flex align-items-center justify-content-center bg-light text-muted">
                                        <i class="bi bi-image" style="font-size: 4rem;"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="pariwisata-overlay">
                                    <div class="pariwisata-kicker">Destinasi Wisata</div>
                                    <h3 class="pariwisata-title"><?= esc($wisata['nama_tempat']) ?></h3>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>

            </div>

            <div class="text-center mt-5 mb-3">
                <a href="<?= base_url('/pariwisata') ?>" class="btn rounded-pill px-5 py-3 fw-bold text-white" style="background: rgba(255, 255, 255, 0.15); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.3); letter-spacing: 1px; transition: all 0.3s ease;" onmouseover="this.style.background='rgba(255, 255, 255, 0.25)'" onmouseout="this.style.background='rgba(255, 255, 255, 0.15)'">
                    Jelajahi Semua Wisata
                </a>
            </div>
        <?php else: ?>
            <div class="text-center text-muted py-5">
                <i class="bi bi-geo-alt d-block mb-3" style="font-size: 3rem; opacity: 0.3;"></i>
                <p>Belum ada destinasi wisata yang ditambahkan.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ================================================
     CTA LAPORAN SECTION
     ================================================ -->
<section class="home-cta-section py-5 my-5">
    <div style="max-width: 1400px; margin: 0 auto; width: 100%; padding: 0 1rem;">
        <div class="row align-items-center">
            <!-- Text Content -->
            <div class="col-lg-7 py-5 pe-lg-5 text-start" data-aos="fade-up">
                <div class="me-lg-5 my-3">
                    <span class="section-kicker text-dark d-block mb-3">Layanan Masyarakat</span>
                    <h2 class="section-title text-dark mb-4" style="font-size: 3rem; line-height: 1.2;">Ada Pertanyaan atau <br/><span style="color: #166534;">Laporan?</span></h2>
                    <p class="text-muted fs-5 mb-5" style="line-height: 1.6;">
                        Sampaikan pertanyaan, masukan, atau laporan Anda lewat formulir pengaduan. Petugas desa akan membacanya.
                    </p>
                    <a href="<?= base_url('/pengaduan') ?>" class="btn-solid-green d-inline-block text-center" style="padding: 1.1rem 3rem; font-size: 1.1rem; font-weight: 600; border-radius: 50px; box-shadow: 0 8px 20px rgba(22, 101, 52, 0.2);">
                        Buat Laporan Sekarang
                    </a>
                </div>
            </div>
            <!-- Illustration -->
            <div class="col-lg-5 d-none d-lg-flex justify-content-center align-items-center position-relative" style="min-height: 400px;" data-aos="fade-up" data-aos-delay="200">
                <img src="<?= base_url('assets/img/laporan-illustration.webp') ?>" alt="Laporan Masyarakat" width="336" height="748" class="img-fluid" loading="lazy" decoding="async" style="object-fit: contain; max-height: 500px; mix-blend-mode: multiply;">
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<!-- AOS JS -->
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js" defer></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // 0. Init AOS
    if (typeof AOS !== 'undefined') {
        AOS.init({
            once: true,
            duration: 700,
            offset: 70,
            easing: 'ease-out-quad',
            disable: function() {
                return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            }
        });
    }

    // Helper: lazy load below-the-fold libraries hanya saat user mulai scroll
    let extraLibsLoaded = false;
    function loadBelowFoldLibraries() {
        if (extraLibsLoaded) return;
        extraLibsLoaded = true;

        // 0a. Lazy-load Vanilla Tilt untuk kartu berita (desktop only)
        if (window.innerWidth > 768 && document.querySelector('[data-tilt]')) {
            const tiltScript = document.createElement('script');
            tiltScript.src = 'https://cdn.jsdelivr.net/npm/vanilla-tilt@1.8.1/dist/vanilla-tilt.min.js';
            tiltScript.onload = () => {
                if (typeof VanillaTilt !== 'undefined') {
                    VanillaTilt.init(document.querySelectorAll('[data-tilt]'));
                }
            };
            document.body.appendChild(tiltScript);
        }

        // 0b. Lazy-load Swiper CSS + JS untuk section Pariwisata
        const pariwisataEl = document.querySelector('.pariwisataSwiper');
        if (pariwisataEl) {
            // Swiper membuat halaman jauh lebih pendek, jadi posisi animasi AOS harus dihitung ulang
            const refreshAos = () => {
                if (typeof AOS !== 'undefined') AOS.refresh();
            };

            const swiperCss = document.createElement('link');
            swiperCss.rel = 'stylesheet';
            swiperCss.href = 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css';
            swiperCss.onload = refreshAos;
            document.head.appendChild(swiperCss);

            const swiperScript = document.createElement('script');
            swiperScript.src = 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js';
            swiperScript.onload = () => {
                initPariwisataSwiper();
                refreshAos();
            };
            document.body.appendChild(swiperScript);
        }
    }

    function initPariwisataSwiper() {
        if (typeof Swiper === 'undefined' || !document.querySelector('.pariwisataSwiper')) return;
        const pariwisataSection = document.querySelector('.home-pariwisata-section');
        let pariwisataBgVisible = false;
        let activeSwiperInstance = null;

        function updatePariwisataBg(swiper) {
            if (!pariwisataBgVisible || !swiper) return;
            const activeSlide = swiper.slides[swiper.activeIndex];
            if (!activeSlide) return;
            const bgUrl = activeSlide.getAttribute('data-bg');
            const bgElement = document.querySelector('.pariwisata-dynamic-bg');
            if (bgElement && bgUrl) {
                bgElement.style.backgroundImage = `url('${bgUrl}')`;
            }
        }

        activeSwiperInstance = new Swiper('.pariwisataSwiper', {
            effect: 'coverflow',
            grabCursor: true,
            centeredSlides: true,
            slidesPerView: 'auto',
            loop: true,
            loopedSlides: 5,
            autoplay: {
                delay: 3000,
                disableOnInteraction: false,
                pauseOnMouseEnter: true,
            },
            coverflowEffect: {
                rotate: 0,
                stretch: -10,
                depth: 150,
                modifier: 1.5,
                slideShadows: true,
            },
            on: {
                init: function(swiper) {
                    updatePariwisataBg(swiper);
                },
                slideChange: function(swiper) {
                    updatePariwisataBg(swiper);
                },
                beforeInit: function(swiper) {
                    const wrapper = swiper.wrapperEl;
                    const origSlides = Array.from(wrapper.children);
                    if (origSlides.length < 6) {
                        const needed = Math.ceil(6 / origSlides.length);
                        for (let i = 0; i < needed; i++) {
                            origSlides.forEach(slide => {
                                wrapper.appendChild(slide.cloneNode(true));
                            });
                        }
                    }
                }
            }
        });

        if (pariwisataSection && 'IntersectionObserver' in window) {
            const pObs = new IntersectionObserver((entries) => {
                if (entries[0].isIntersecting) {
                    pariwisataBgVisible = true;
                    updatePariwisataBg(activeSwiperInstance);
                    pObs.disconnect();
                }
            }, { rootMargin: '400px 0px' });
            pObs.observe(pariwisataSection);
        } else {
            pariwisataBgVisible = true;
            updatePariwisataBg(activeSwiperInstance);
        }
    }

    if (window.pageYOffset > 50 || window.location.hash) {
        loadBelowFoldLibraries();
    } else {
        const onFirstScroll = () => {
            if (window.pageYOffset > 20) {
                loadBelowFoldLibraries();
                window.removeEventListener('scroll', onFirstScroll);
            }
        };
        window.addEventListener('scroll', onFirstScroll, { passive: true });
    }

    // 1. Text Typing Animation (Only for Title)
    const title = document.querySelector('.hero-title-new');
    
    if (title) {
        const tHTML = title.innerHTML;
        title.innerHTML = '';
        
        function typeHTML(element, htmlString, speed) {
            let i = 0;
            element.style.visibility = 'visible';
            function type() {
                if (i <= htmlString.length) {
                    if (htmlString.charAt(i) === '<') {
                        while (htmlString.charAt(i) !== '>' && i < htmlString.length) i++;
                        i++;
                    } else {
                        i++;
                    }
                    element.innerHTML = htmlString.substring(0, i);
                    if (i < htmlString.length) {
                        setTimeout(type, speed);
                    }
                }
            }
            type();
        }
        
        typeHTML(title, tHTML, 50);
    }

    // 2. Clock & Weather Logic
    const timeEl = document.getElementById('current-time');
    if (timeEl) {
        const updateTime = () => {
            const now = new Date();
            timeEl.textContent = `${now.toLocaleTimeString('id-ID', { timeZone: 'Asia/Makassar', hour: '2-digit', minute: '2-digit', second: '2-digit' })} WITA`;
        };
        updateTime();
        setInterval(updateTime, 1000);
    }

    function applyWeatherData(current) {
        document.getElementById('weather-temp').textContent = `${Math.round(current.temperature_2m)}°C`;
        document.getElementById('weather-humidity').textContent = `${current.relative_humidity_2m}%`;
        document.getElementById('weather-wind').textContent = `${current.wind_speed_10m} km/h`;
        if (current.us_aqi !== undefined) {
            document.getElementById('weather-aqi').textContent = `AQI: ${current.us_aqi}`;
        }
        
        const code = current.weather_code;
        const iconEl = document.getElementById('weather-icon');
        if (code === 0) iconEl.className = 'bi bi-sun';
        else if (code >= 1 && code <= 3) iconEl.className = 'bi bi-cloud-sun';
        else if (code >= 45 && code <= 48) iconEl.className = 'bi bi-cloud-fog';
        else if (code >= 51 && code <= 67) iconEl.className = 'bi bi-cloud-drizzle';
        else if (code >= 71 && code <= 77) iconEl.className = 'bi bi-cloud-snow';
        else if (code >= 80 && code <= 82) iconEl.className = 'bi bi-cloud-rain';
        else if (code >= 95 && code <= 99) iconEl.className = 'bi bi-cloud-lightning-rain';
    }

    async function fetchWeather() {
        const cacheKey = 'bantaeng_weather_data_v3';
        const cacheTimeKey = 'bantaeng_weather_time_v3';
        const cacheDuration = 2 * 60 * 60 * 1000;

        const cachedData = localStorage.getItem(cacheKey);
        const cachedTime = localStorage.getItem(cacheTimeKey);
        const now = Date.now();

        if (cachedData && cachedTime && (now - cachedTime < cacheDuration)) {
            applyWeatherData(JSON.parse(cachedData));
            return;
        }

        const loadRemoteWeather = async () => {
            try {
                const apiUrl = "<?= esc(env('OPEN_METEO_URL', 'https://api.open-meteo.com/v1/forecast')) ?>";
                const aqiUrl = "<?= esc(env('OPEN_METEO_AQI_URL', 'https://air-quality-api.open-meteo.com/v1/air-quality')) ?>";

                // Jalankan paralel (bukan berurutan)
                const [res, aqiRes] = await Promise.all([
                    fetch(`${apiUrl}?latitude=-5.5491&longitude=119.9431&current=temperature_2m,relative_humidity_2m,wind_speed_10m,weather_code&timezone=Asia%2FMakassar`),
                    fetch(`${aqiUrl}?latitude=-5.5491&longitude=119.9431&current=us_aqi&timezone=Asia%2FMakassar`)
                ]);
                const [data, aqiData] = await Promise.all([res.json(), aqiRes.json()]);

                if (data && data.current) {
                    const combinedData = {
                        ...data.current,
                        us_aqi: aqiData && aqiData.current ? aqiData.current.us_aqi : '--'
                    };
                    localStorage.setItem(cacheKey, JSON.stringify(combinedData));
                    localStorage.setItem(cacheTimeKey, now.toString());
                    applyWeatherData(combinedData);
                }
            } catch (error) {
                if (cachedData) {
                    applyWeatherData(JSON.parse(cachedData));
                }
            }
        };

        // Tunda fetch eksternal setelah halaman selesai dimuat agar tidak membebani initial load
        const scheduleFetch = () => {
            if ('requestIdleCallback' in window) {
                requestIdleCallback(loadRemoteWeather, { timeout: 2500 });
            } else {
                setTimeout(loadRemoteWeather, 1200);
            }
        };

        if (document.readyState === 'complete') {
            scheduleFetch();
        } else {
            window.addEventListener('load', scheduleFetch, { once: true });
        }
    }
    fetchWeather();
});
</script>
<?= $this->endSection() ?>
