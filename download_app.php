<?php
// download_app.php — Halaman Download Aplikasi Mobile (Android & iOS)
require_once __DIR__ . '/includes/auth.php';
requireAuth();

$pageTitle = "Aplikasi Mobile (Android & iOS)";

$apkRelative = 'downloads/monreport.apk';
$apkFullPath = __DIR__ . '/' . $apkRelative;
$apkExists = file_exists($apkFullPath) && filesize($apkFullPath) > 0;
$apkSizeMb = $apkExists ? round(filesize($apkFullPath) / (1024 * 1024), 2) : 0;
$apkUpdated = $apkExists ? date('d M Y', filemtime($apkFullPath)) : '-';

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/nav_header.php';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<style>
.mr-dl-stage {
    background: var(--mr-surface, #FFFFFF);
    border: 1px solid var(--mr-border, #E5E9F2);
    border-radius: 24px;
    padding: 34px 36px;
    color: var(--mr-ink, #0F172A);
    min-height: calc(100vh - 165px);
    display: grid;
    grid-template-columns: 0.82fr 1.45fr 0.82fr;
    align-items: center;
    gap: 24px;
    position: relative;
    overflow: hidden;
    box-shadow: var(--mr-shadow-lg, 0 14px 38px rgba(15, 23, 42, 0.09));
}
.mr-dl-left {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 100%;
    padding: 8px 0 8px 34px;
    position: relative;
}
.mr-dl-vertical {
    position: absolute;
    left: 0;
    bottom: 24px;
    writing-mode: vertical-rl;
    transform: rotate(180deg);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.35em;
    color: var(--mr-muted, #64748B);
    opacity: 0.7;
    text-transform: uppercase;
}
.mr-dl-heading {
    font-size: clamp(46px, 5vw, 66px);
    font-weight: 800;
    line-height: 0.95;
    letter-spacing: -0.03em;
    color: var(--mr-ink, #0F172A);
    margin-bottom: 10px;
}
.mr-dl-heading span {
    color: var(--mr-accent, #0070E0);
}
.mr-dl-subtag {
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--mr-muted, #64748B);
}
.mr-dl-block-title {
    font-size: 15px;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--mr-ink, #0F172A);
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.mr-dl-block-desc {
    font-size: 13.5px;
    line-height: 1.65;
    color: var(--mr-muted, #64748B);
    margin-bottom: 18px;
    max-width: 310px;
}
.mr-dl-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 24px;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    text-decoration: none !important;
    border: none;
    cursor: pointer;
    transition: transform 0.16s ease, box-shadow 0.16s ease, background 0.16s ease;
}
.mr-dl-btn:hover {
    transform: translateY(-2px);
}
.mr-dl-btn-android {
    background: var(--mr-accent, #0070E0);
    color: #FFFFFF !important;
    box-shadow: 0 10px 24px rgba(0, 112, 224, 0.25);
}
.mr-dl-btn-android:hover {
    filter: brightness(1.08);
}
.mr-dl-btn-disabled {
    background: var(--mr-surface-inset, #F8FAFC);
    border: 1px solid var(--mr-border, #E5E9F2);
    color: var(--mr-muted, #64748B) !important;
    cursor: not-allowed;
    transform: none !important;
}
.mr-dl-btn-ios {
    background: var(--mr-ink, #0F172A);
    color: var(--mr-surface, #FFFFFF) !important;
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.16);
}
.mr-dl-btn-ios:hover {
    opacity: 0.9;
}
.mr-dl-center {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100%;
}
@keyframes mrPhotoMotion {
    0%   { transform: scale(1.0) translate(0px, 0px); }
    50%  { transform: scale(1.03) translate(0px, -3px); }
    100% { transform: scale(1.0) translate(0px, 0px); }
}
.mr-dl-photo-frame {
    width: min(460px, calc(100vh - 210px));
    height: min(460px, calc(100vh - 210px));
    min-width: 280px;
    min-height: 280px;
    aspect-ratio: 1 / 1;
    border-radius: 50%;
    overflow: hidden;
    border: 4px solid var(--mr-border-strong, #CBD5E1);
    box-shadow: 0 18px 40px rgba(15, 23, 42, 0.18);
}
.mr-dl-photo-frame img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center 35%;
    display: block;
    animation: mrPhotoMotion 7s ease-in-out infinite;
    will-change: transform;
}
.mr-dl-right {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    align-items: flex-start;
    height: 100%;
    padding: 8px 0;
}
.mr-dl-edition {
    align-self: flex-end;
    border: 1.5px solid var(--mr-border-strong, #CBD5E1);
    padding: 10px 20px;
    text-align: center;
    border-radius: 6px;
}
.mr-dl-edition small {
    display: block;
    font-size: 9.5px;
    font-weight: 700;
    letter-spacing: 0.25em;
    color: var(--mr-muted, #64748B);
}
.mr-dl-edition strong {
    font-size: 16px;
    font-weight: 800;
    letter-spacing: 0.12em;
    color: var(--mr-ink, #0F172A);
}
@media (max-width: 991.98px) {
    .mr-dl-stage {
        grid-template-columns: 1fr;
        min-height: auto;
        padding: 26px 22px;
        gap: 28px;
    }
    .mr-dl-left {
        padding-left: 0;
    }
    .mr-dl-vertical {
        display: none;
    }
    .mr-dl-edition {
        align-self: flex-start;
    }
    .mr-dl-photo-frame {
        width: min(280px, 72vw);
        height: min(280px, 72vw);
        min-width: 0;
        min-height: 0;
        margin: 0 auto;
    }
    .mr-dl-photo-frame img {
        object-position: center center;
    }
}
</style>

<div class="content-body">
    <div class="container-fluid">
        <div class="mr-dl-stage">
            <!-- KIRI: DOWNLOAD ANDROID -->
            <div class="mr-dl-left">
                <div class="mr-dl-vertical">MONREPORT MOBILE</div>
                <div>
                    <div class="mr-dl-heading">APP<span>.</span></div>
                    <div class="mr-dl-subtag">MonReport Balmon Samarinda</div>
                </div>

                <div>
                    <div class="mr-dl-block-title">
                        <i class="fa-brands fa-android" style="color: var(--mr-accent, #0070E0); font-size: 20px;"></i>
                        Android (.APK)
                    </div>
                    <p class="mr-dl-block-desc">
                        <?php if ($apkExists): ?>
                            Unduh file APK resmi MonReport untuk perangkat Android 7.0+ (Ukuran <?= $apkSizeMb ?> MB · Update <?= htmlspecialchars($apkUpdated) ?>).
                        <?php else: ?>
                            Unduh aplikasi resmi MonReport untuk Android 7.0+. Saat ini paket APK sedang dalam proses build.
                        <?php endif; ?>
                    </p>
                    <?php if ($apkExists): ?>
                        <a href="<?= htmlspecialchars($apkRelative) ?>" download="MONREPORT-Balmon-Samarinda.apk" class="mr-dl-btn mr-dl-btn-android">
                            <i class="fa-solid fa-download"></i> Download Android
                        </a>
                    <?php else: ?>
                        <button type="button" class="mr-dl-btn mr-dl-btn-disabled" disabled>
                            <i class="fa-solid fa-clock"></i> APK Disiapkan
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TENGAH: SKETSA ANIMASI TIM BALMON -->
            <div class="mr-dl-center">
                <div class="mr-dl-photo-frame">
                    <img src="assets/images/mobile_hero_sketch.jpg" alt="Sketsa Tim Balmon Samarinda">
                </div>
            </div>

            <!-- KANAN: DOWNLOAD iOS -->
            <div class="mr-dl-right">
                <div class="mr-dl-edition">
                    <small>EDITION</small>
                    <strong>2026</strong>
                </div>

                <div>
                    <div class="mr-dl-block-title">
                        <i class="fa-brands fa-apple" style="color: var(--mr-ink, #0F172A); font-size: 22px;"></i>
                        iPhone (iOS)
                    </div>
                    <p class="mr-dl-block-desc">
                        Buka MonReport di browser <strong>Safari</strong> iPhone/iPad, ketuk ikon <strong>Bagikan (Share)</strong>, lalu pilih <strong>Add to Home Screen</strong> untuk memasang di layar utama.
                    </p>
                    <a href="login.php" class="mr-dl-btn mr-dl-btn-ios">
                        <i class="fa-brands fa-apple"></i> Download iOS
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
