<?php
/**
 * Custom Animated SVG Icons for 11 Monitoring Categories & Pelaporan
 * Crisp vector icons with subtle CSS keyframe animations (lightweight, zero external fonts).
 */
if (!function_exists('renderCustomCategoryIcon')) {
    function renderCustomCategoryIcon($key, int $size = 22): string {
        static $cssEmitted = false;
        $css = '';
        if (!$cssEmitted) {
            $cssEmitted = true;
            $css = <<<'CSS'
<style>
.mr-svg-ico { display: inline-block; vertical-align: middle; overflow: visible; }
@keyframes mrRfPulse { 0%,100% { opacity: 0.35; transform: scale(0.92); } 50% { opacity: 1; transform: scale(1.06); } }
@keyframes mrRfPulse2 { 0%,100% { opacity: 0.2; transform: scale(0.9); } 60% { opacity: 0.95; transform: scale(1.08); } }
@keyframes mrBeamDash { to { stroke-dashoffset: -14; } }
@keyframes mrEqBar1 { 0%,100% { transform: scaleY(0.45); } 50% { transform: scaleY(1); } }
@keyframes mrEqBar2 { 0%,100% { transform: scaleY(0.95); } 50% { transform: scaleY(0.4); } }
@keyframes mrHfWave { 0%,100% { transform: translateX(0); } 50% { transform: translateX(-2.5px); } }
@keyframes mrLedBlink { 0%,100% { opacity: 0.35; } 50% { opacity: 1; } }
@keyframes mrGavel { 0%,75%,100% { transform: rotate(0deg); } 85% { transform: rotate(-14deg); } 92% { transform: rotate(4deg); } }
@keyframes mrShieldPulse { 0%,100% { transform: scale(1); opacity: 0.95; } 50% { transform: scale(1.06); opacity: 1; } }
@keyframes mrStarTwinkle { 0%,100% { transform: scale(0.92) rotate(0deg); } 50% { transform: scale(1.08) rotate(12deg); } }
@keyframes mrAlertBeat { 0%,100% { transform: scale(1); } 45% { transform: scale(1.09); } 65% { transform: scale(0.97); } }
@keyframes mrNeedle { 0%,100% { transform: rotate(-28deg); } 50% { transform: rotate(28deg); } }
@keyframes mrDocFloat { 0%,100% { transform: translateY(0px); } 50% { transform: translateY(-1.5px); } }

.mr-anim-wave1 { transform-origin: center; animation: mrRfPulse 2s ease-in-out infinite; }
.mr-anim-wave2 { transform-origin: center; animation: mrRfPulse2 2s ease-in-out infinite 0.35s; }
.mr-anim-beam { stroke-dasharray: 3.5 3.5; animation: mrBeamDash 1.2s linear infinite; }
.mr-anim-eq1 { transform-origin: bottom; transform-box: fill-box; animation: mrEqBar1 1.1s ease-in-out infinite; }
.mr-anim-eq2 { transform-origin: bottom; transform-box: fill-box; animation: mrEqBar2 1.1s ease-in-out infinite 0.2s; }
.mr-anim-hf { animation: mrHfWave 1.8s ease-in-out infinite; }
.mr-anim-led { animation: mrLedBlink 1.4s ease-in-out infinite; }
.mr-anim-gavel { transform-origin: 15px 15px; animation: mrGavel 2.6s ease-in-out infinite; }
.mr-anim-shield { transform-origin: center; animation: mrShieldPulse 2.4s ease-in-out infinite; }
.mr-anim-star { transform-origin: center; animation: mrStarTwinkle 2.8s ease-in-out infinite; }
.mr-anim-alert { transform-origin: center; animation: mrAlertBeat 1.8s ease-in-out infinite; }
.mr-anim-needle { transform-origin: 12px 15px; animation: mrNeedle 2.4s ease-in-out infinite; }
.mr-anim-doc { animation: mrDocFloat 2.4s ease-in-out infinite; }

.hub-mon-tile:hover .mr-svg-ico,
.mr-app-tile:active .mr-svg-ico { transform: scale(1.12); transition: transform 0.18s ease; }
</style>
CSS;
        }

        $w = $size;
        $h = $size;
        $svg = '';

        switch ((string)$key) {
            case '1': // Monitoring SFR - Tower + animated RF waves
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
                     . '<circle cx="12" cy="8" r="1.6" fill="currentColor"/>'
                     . '<path d="M12 9.6V20M8.5 20h7M9.6 16h4.8"/>'
                     . '<path class="mr-anim-wave1" d="M8.2 11.8a5.4 5.4 0 0 1 0-7.6M15.8 4.2a5.4 5.4 0 0 1 0 7.6"/>'
                     . '<path class="mr-anim-wave2" d="M5.6 14.3a9 9 0 0 1 0-12.6M18.4 1.7a9 9 0 0 1 0 12.6"/>'
                     . '</svg>';
                break;
            case '2': // Microwavelink - Twin towers + animated microwave beam
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
                     . '<path d="M4 20L6 9l2 11M3 20h6M16 20l2-11 2 11M15 20h6"/>'
                     . '<circle cx="6" cy="7.5" r="1.3" fill="currentColor"/>'
                     . '<circle cx="18" cy="7.5" r="1.3" fill="currentColor"/>'
                     . '<path class="mr-anim-beam" d="M7.8 7.5h8.4" stroke-width="2"/>'
                     . '<path class="mr-anim-wave1" d="M9.5 4.8a4 4 0 0 1 5 0"/>'
                     . '</svg>';
                break;
            case '3': // Radio Siaran FM - Radio + animated EQ bars
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
                     . '<path d="M6 7l10-3.5"/>'
                     . '<rect x="3" y="7.5" width="18" height="12.5" rx="2.5"/>'
                     . '<circle cx="8" cy="14" r="2.2"/>'
                     . '<line class="mr-anim-eq1" x1="13.5" y1="16.5" x2="13.5" y2="11.5"/>'
                     . '<line class="mr-anim-eq2" x1="16" y1="16.5" x2="16" y2="10.5"/>'
                     . '<line class="mr-anim-eq1" x1="18.5" y1="16.5" x2="18.5" y2="12.5"/>'
                     . '</svg>';
                break;
            case '4': // TV Digital - Widescreen + animated DVB-T2 signal
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
                     . '<rect x="2.5" y="5" width="19" height="12.5" rx="2.2"/>'
                     . '<path d="M8.5 20.5h7M12 17.5v3"/>'
                     . '<line class="mr-anim-eq1" x1="8" y1="14" x2="8" y2="11.5" stroke-width="2"/>'
                     . '<line class="mr-anim-eq2" x1="11.5" y1="14" x2="11.5" y2="9.5" stroke-width="2"/>'
                     . '<line class="mr-anim-eq1" x1="15" y1="14" x2="15" y2="8.5" stroke-width="2"/>'
                     . '</svg>';
                break;
            case '5': // Monitoring HF - Animated oscilloscope sine wave
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
                     . '<rect x="3" y="4" width="18" height="16" rx="3"/>'
                     . '<path class="mr-anim-hf" d="M5.5 12h2.2l1.6-4.5 2.4 9 2.3-7 1.6 2.5h2.9"/>'
                     . '</svg>';
                break;
            case '6': // Monitoring APT - Handheld RF/HT device + LED pulse
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
                     . '<path d="M9 7V3"/>'
                     . '<rect x="6.5" y="7" width="11" height="14" rx="2.5"/>'
                     . '<rect x="9" y="10" width="6" height="4" rx="1"/>'
                     . '<circle class="mr-anim-led" cx="14.5" cy="17" r="1.1" fill="currentColor" stroke="none"/>'
                     . '<path class="mr-anim-wave1" d="M12.2 3.8a3.2 3.2 0 0 1 3 1.5"/>'
                     . '</svg>';
                break;
            case '7': // Penertiban SFR - Animated gavel
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
                     . '<g class="mr-anim-gavel">'
                     . '<path d="M14.5 5.5l4 4-6.5 6.5-4-4z"/>'
                     . '<path d="M10.5 12.5L5 18"/>'
                     . '</g>'
                     . '<path d="M13 20h7"/>'
                     . '</svg>';
                break;
            case '8': // Penertiban APT - Animated shield check
                $svg = '<svg class="mr-svg-ico mr-anim-shield" width="'.$w.'" height="'.$h.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
                     . '<path d="M12 3l7.5 3v5.5c0 4.8-3.2 8.7-7.5 9.8-4.3-1.1-7.5-5-7.5-9.8V6L12 3z"/>'
                     . '<path d="M8.8 12.3l2.2 2.2 4.3-4.5"/>'
                     . '</svg>';
                break;
            case '9': // Monitoring Lainnya - Twinkling star/compass
                $svg = '<svg class="mr-svg-ico mr-anim-star" width="'.$w.'" height="'.$h.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
                     . '<path d="M12 3l2.4 5.5L20 9.3l-4.2 4 1 5.7L12 16.2 7.2 19l1-5.7L4 9.3l5.6-.8L12 3z"/>'
                     . '</svg>';
                break;
            case '10': // Penanganan Gangguan - Animated alert beat
                $svg = '<svg class="mr-svg-ico mr-anim-alert" width="'.$w.'" height="'.$h.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
                     . '<path d="M10.3 4.2L2.8 17.5a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 4.2a2 2 0 0 0-3.4 0z"/>'
                     . '<path d="M12 9.5v4.2"/>'
                     . '<circle cx="12" cy="16.8" r="0.9" fill="currentColor" stroke="none"/>'
                     . '</svg>';
                break;
            case '11': // Kualitas Layanan (QoS) - Speedometer with sweeping needle
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
                     . '<path d="M4.5 16.5a8.5 8.5 0 1 1 15 0"/>'
                     . '<circle cx="12" cy="15" r="1.4" fill="currentColor"/>'
                     . '<path class="mr-anim-needle" d="M12 15l4-5"/>'
                     . '<path d="M7.5 18.5h9"/>'
                     . '</svg>';
                break;
            default: // Pelaporan & TTE
                $svg = '<svg class="mr-svg-ico mr-anim-doc" width="'.$w.'" height="'.$h.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
                     . '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/>'
                     . '<path d="M14 3v5h5"/>'
                     . '<path d="M9.5 14.5l1.8 1.8 3.5-3.6"/>'
                     . '</svg>';
                break;
        }

        return $css . $svg;
    }
}
