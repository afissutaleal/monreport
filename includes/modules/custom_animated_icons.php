<?php
/**
 * Custom Grab-Style 3D Multi-Color Animated SVG Icons (No Background Box)
 * Balmon Kelas I Samarinda
 */
if (!function_exists('renderCustomCategoryIcon')) {
    function renderCustomCategoryIcon($key, int $size = 38): string {
        static $cssEmitted = false;
        static $uidCounter = 0;
        $uidCounter++;
        $u = 'g' . $uidCounter . '_';

        $css = '';
        if (!$cssEmitted) {
            $cssEmitted = true;
            $css = <<<'CSS'
<style>
.mr-svg-ico {
    display: inline-block;
    vertical-align: middle;
    overflow: visible;
    filter: drop-shadow(0 4px 6px rgba(15, 23, 42, 0.14));
    transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
}
@keyframes mrRfPulse { 0%,100% { opacity: 0.4; transform: scale(0.92); } 50% { opacity: 1; transform: scale(1.07); } }
@keyframes mrRfPulse2 { 0%,100% { opacity: 0.22; transform: scale(0.88); } 60% { opacity: 0.95; transform: scale(1.1); } }
@keyframes mrBeamDash { to { stroke-dashoffset: -14; } }
@keyframes mrEqBar1 { 0%,100% { transform: scaleY(0.45); } 50% { transform: scaleY(1); } }
@keyframes mrEqBar2 { 0%,100% { transform: scaleY(0.95); } 50% { transform: scaleY(0.4); } }
@keyframes mrHfWave { 0%,100% { transform: translateX(0); } 50% { transform: translateX(-2px); } }
@keyframes mrLedBlink { 0%,100% { opacity: 0.35; } 50% { opacity: 1; } }
@keyframes mrGavel { 0%,75%,100% { transform: rotate(0deg); } 85% { transform: rotate(-15deg); } 92% { transform: rotate(4deg); } }
@keyframes mrShieldPulse { 0%,100% { transform: scale(1); } 50% { transform: scale(1.06); } }
@keyframes mrStarTwinkle { 0%,100% { transform: scale(0.94) rotate(0deg); } 50% { transform: scale(1.08) rotate(10deg); } }
@keyframes mrAlertBeat { 0%,100% { transform: scale(1); } 45% { transform: scale(1.08); } 65% { transform: scale(0.97); } }
@keyframes mrNeedle { 0%,100% { transform: rotate(-28deg); } 50% { transform: rotate(28deg); } }
@keyframes mrDocFloat { 0%,100% { transform: translateY(0px); } 50% { transform: translateY(-2px); } }

.mr-anim-wave1 { transform-origin: center; animation: mrRfPulse 2s ease-in-out infinite; }
.mr-anim-wave2 { transform-origin: center; animation: mrRfPulse2 2s ease-in-out infinite 0.35s; }
.mr-anim-beam { stroke-dasharray: 3.5 3.5; animation: mrBeamDash 1.1s linear infinite; }
.mr-anim-eq1 { transform-origin: bottom; transform-box: fill-box; animation: mrEqBar1 1.05s ease-in-out infinite; }
.mr-anim-eq2 { transform-origin: bottom; transform-box: fill-box; animation: mrEqBar2 1.05s ease-in-out infinite 0.2s; }
.mr-anim-hf { animation: mrHfWave 1.7s ease-in-out infinite; }
.mr-anim-led { animation: mrLedBlink 1.3s ease-in-out infinite; }
.mr-anim-gavel { transform-origin: 24px 24px; animation: mrGavel 2.6s ease-in-out infinite; }
.mr-anim-shield { transform-origin: center; animation: mrShieldPulse 2.4s ease-in-out infinite; }
.mr-anim-star { transform-origin: center; animation: mrStarTwinkle 2.8s ease-in-out infinite; }
.mr-anim-alert { transform-origin: center; animation: mrAlertBeat 1.8s ease-in-out infinite; }
.mr-anim-needle { transform-origin: 24px 29px; animation: mrNeedle 2.4s ease-in-out infinite; }
.mr-anim-doc { animation: mrDocFloat 2.4s ease-in-out infinite; }

.hub-mon-tile:hover .mr-svg-ico,
.km-card:hover .mr-svg-ico,
.mr-app-tile:active .mr-svg-ico { transform: translateY(-2px) scale(1.1); }
</style>
CSS;
        }

        $w = $size;
        $h = $size;
        $svg = '';

        switch ((string)$key) {
            case '1': // Monitoring SFR - 3D Blue Tower + Glowing Cyan/Amber Waves
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<defs><linearGradient id="'.$u.'a" x1="14" y1="12" x2="34" y2="42" gradientUnits="userSpaceOnUse"><stop stop-color="#3B82F6"/><stop offset="1" stop-color="#1D4ED8"/></linearGradient>'
                     . '<linearGradient id="'.$u.'b" x1="18" y1="6" x2="30" y2="18" gradientUnits="userSpaceOnUse"><stop stop-color="#38BDF8"/><stop offset="1" stop-color="#0284C7"/></linearGradient></defs>'
                     . '<ellipse cx="24" cy="42" rx="11" ry="2.5" fill="#93C5FD" opacity="0.45"/>'
                     . '<path d="M24 16L16 41h4l4-10 4 10h4L24 16z" fill="url(#'.$u.'a)"/>'
                     . '<path d="M19 31h10M20.5 25h7" stroke="#BFDBFE" stroke-width="2" stroke-linecap="round"/>'
                     . '<circle cx="24" cy="14" r="4" fill="url(#'.$u.'b)"/>'
                     . '<circle cx="24" cy="14" r="1.6" fill="#FEF08A"/>'
                     . '<path class="mr-anim-wave1" d="M16.5 20.5a9.5 9.5 0 0 1 0-13M31.5 7.5a9.5 9.5 0 0 1 0 13" stroke="#0EA5E9" stroke-width="2.6" stroke-linecap="round"/>'
                     . '<path class="mr-anim-wave2" d="M11.5 24a15 15 0 0 1 0-20M36.5 4a15 15 0 0 1 0 20" stroke="#38BDF8" stroke-width="2.2" stroke-linecap="round"/>'
                     . '</svg>';
                break;
            case '2': // Microwavelink - Twin Orange 3D Dishes + Animated Laser Beam
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<defs><linearGradient id="'.$u.'a" x1="6" y1="10" x2="18" y2="40" gradientUnits="userSpaceOnUse"><stop stop-color="#FB923C"/><stop offset="1" stop-color="#C2410C"/></linearGradient>'
                     . '<linearGradient id="'.$u.'b" x1="30" y1="10" x2="42" y2="40" gradientUnits="userSpaceOnUse"><stop stop-color="#F97316"/><stop offset="1" stop-color="#9A3412"/></linearGradient></defs>'
                     . '<path d="M11 19L6 41h10l-5-22z" fill="url(#'.$u.'a)"/>'
                     . '<path d="M37 19l-5 22h10l-5-22z" fill="url(#'.$u.'b)"/>'
                     . '<circle cx="11" cy="15" r="5" fill="#FDBA74" stroke="#EA580C" stroke-width="2"/>'
                     . '<circle cx="37" cy="15" r="5" fill="#FDBA74" stroke="#EA580C" stroke-width="2"/>'
                     . '<path class="mr-anim-beam" d="M16 15h16" stroke="#0EA5E9" stroke-width="3" stroke-linecap="round"/>'
                     . '<path class="mr-anim-wave1" d="M18.5 9.5a8 8 0 0 1 11 0" stroke="#F59E0B" stroke-width="2.2" stroke-linecap="round"/>'
                     . '</svg>';
                break;
            case '3': // Radio Siaran FM - 3D Emerald Radio + Animated EQ Bars
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<defs><linearGradient id="'.$u.'a" x1="6" y1="14" x2="42" y2="40" gradientUnits="userSpaceOnUse"><stop stop-color="#34D399"/><stop offset="1" stop-color="#047857"/></linearGradient></defs>'
                     . '<path d="M13 14L33 6" stroke="#0F766E" stroke-width="3" stroke-linecap="round"/>'
                     . '<circle cx="33" cy="6" r="2.2" fill="#FBBF24"/>'
                     . '<rect x="6" y="14" width="36" height="25" rx="6" fill="url(#'.$u.'a)"/>'
                     . '<rect x="9" y="17" width="30" height="19" rx="4" fill="#ECFDF5" opacity="0.22"/>'
                     . '<circle cx="16.5" cy="27.5" r="6.5" fill="#064E3B"/>'
                     . '<circle cx="16.5" cy="27.5" r="3" fill="#6EE7B7"/>'
                     . '<rect x="26" y="19" width="12" height="15" rx="2.5" fill="#064E3B"/>'
                     . '<rect class="mr-anim-eq1" x="28" y="24" width="2" height="8" rx="1" fill="#FDE047"/>'
                     . '<rect class="mr-anim-eq2" x="31.5" y="21" width="2" height="11" rx="1" fill="#34D399"/>'
                     . '<rect class="mr-anim-eq1" x="35" y="25" width="2" height="7" rx="1" fill="#38BDF8"/>'
                     . '</svg>';
                break;
            case '4': // TV Digital - 3D Purple Widescreen + Signal Bars
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<defs><linearGradient id="'.$u.'a" x1="5" y1="9" x2="43" y2="35" gradientUnits="userSpaceOnUse"><stop stop-color="#A78BFA"/><stop offset="1" stop-color="#6D28D9"/></linearGradient></defs>'
                     . '<rect x="17" y="37" width="14" height="3.5" rx="1.75" fill="#4C1D95"/>'
                     . '<rect x="22" y="33" width="4" height="5" fill="#5B21B6"/>'
                     . '<rect x="5" y="9" width="38" height="25" rx="5" fill="url(#'.$u.'a)"/>'
                     . '<rect x="8.5" y="12.5" width="31" height="18" rx="3" fill="#1E1B4B"/>'
                     . '<rect class="mr-anim-eq1" x="15" y="22" width="3.5" height="6" rx="1" fill="#38BDF8"/>'
                     . '<rect class="mr-anim-eq2" x="21.5" y="18" width="3.5" height="10" rx="1" fill="#34D399"/>'
                     . '<rect class="mr-anim-eq1" x="28" y="15" width="3.5" height="13" rx="1" fill="#FBBF24"/>'
                     . '</svg>';
                break;
            case '5': // Monitoring HF - 3D Amber Oscilloscope + Cyan Sine Wave
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<defs><linearGradient id="'.$u.'a" x1="6" y1="8" x2="42" y2="40" gradientUnits="userSpaceOnUse"><stop stop-color="#FBBF24"/><stop offset="1" stop-color="#D97706"/></linearGradient></defs>'
                     . '<rect x="6" y="8" width="36" height="32" rx="7" fill="url(#'.$u.'a)"/>'
                     . '<rect x="10" y="13" width="28" height="19" rx="4" fill="#1E293B"/>'
                     . '<path class="mr-anim-hf" d="M12 22.5h4l3-7 4 14 4-11 3 4h6" stroke="#38BDF8" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>'
                     . '<circle cx="15" cy="36" r="2" fill="#FFFBEB"/>'
                     . '<circle cx="22" cy="36" r="2" fill="#FFFBEB"/>'
                     . '<rect x="29" y="34.5" width="8" height="3" rx="1.5" fill="#78350F"/>'
                     . '</svg>';
                break;
            case '6': // Monitoring APT - 3D Teal Handheld RF Device + Glowing LED
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<defs><linearGradient id="'.$u.'a" x1="13" y1="13" x2="35" y2="42" gradientUnits="userSpaceOnUse"><stop stop-color="#22D3EE"/><stop offset="1" stop-color="#0E7490"/></linearGradient></defs>'
                     . '<path d="M18 14V5" stroke="#0E7490" stroke-width="3.2" stroke-linecap="round"/>'
                     . '<path class="mr-anim-wave1" d="M23 7a6 6 0 0 1 5.5 3.5" stroke="#F59E0B" stroke-width="2.4" stroke-linecap="round"/>'
                     . '<rect x="13" y="13" width="22" height="29" rx="5.5" fill="url(#'.$u.'a)"/>'
                     . '<rect x="17" y="18" width="14" height="9" rx="2" fill="#083344"/>'
                     . '<path d="M19 22.5h10" stroke="#67E8F9" stroke-width="2" stroke-linecap="round"/>'
                     . '<circle cx="20" cy="33" r="2" fill="#CFFAFE"/>'
                     . '<circle class="mr-anim-led" cx="28" cy="33" r="2.2" fill="#4ADE80"/>'
                     . '</svg>';
                break;
            case '7': // Penertiban SFR - 3D Red/Gold Gavel
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<defs><linearGradient id="'.$u.'a" x1="18" y1="8" x2="38" y2="28" gradientUnits="userSpaceOnUse"><stop stop-color="#F87171"/><stop offset="1" stop-color="#B91C1C"/></linearGradient></defs>'
                     . '<g class="mr-anim-gavel">'
                     . '<rect x="20" y="8" width="16" height="10" rx="3" transform="rotate(45 20 8)" fill="url(#'.$u.'a)"/>'
                     . '<path d="M21 21L10 32" stroke="#78350F" stroke-width="4.5" stroke-linecap="round"/>'
                     . '</g>'
                     . '<rect x="24" y="36" width="16" height="5" rx="2.5" fill="#F59E0B"/>'
                     . '<circle class="mr-anim-wave1" cx="32" cy="32" r="2" fill="#FDE047"/>'
                     . '</svg>';
                break;
            case '8': // Penertiban APT - 3D Emerald Shield + Gold Check
                $svg = '<svg class="mr-svg-ico mr-anim-shield" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<defs><linearGradient id="'.$u.'a" x1="10" y1="6" x2="38" y2="42" gradientUnits="userSpaceOnUse"><stop stop-color="#2DD4BF"/><stop offset="1" stop-color="#0F766E"/></linearGradient></defs>'
                     . '<path d="M24 5l15 6v11c0 9.6-6.4 17.4-15 20-8.6-2.6-15-10.4-15-20V11l15-6z" fill="url(#'.$u.'a)"/>'
                     . '<path d="M17.5 24.5l4.5 4.5 9-9.5" stroke="#FEF08A" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round"/>'
                     . '</svg>';
                break;
            case '9': // Monitoring Lainnya - 3D Pink/Gold Star Badge
                $svg = '<svg class="mr-svg-ico mr-anim-star" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<defs><linearGradient id="'.$u.'a" x1="8" y1="6" x2="40" y2="42" gradientUnits="userSpaceOnUse"><stop stop-color="#F472B6"/><stop offset="1" stop-color="#BE185D"/></linearGradient></defs>'
                     . '<path d="M24 5l5.5 11.5 12.5 1.8-9 8.8 2.1 12.5L24 33.7 12.9 39.6 15 27.1l-9-8.8 12.5-1.8L24 5z" fill="url(#'.$u.'a)"/>'
                     . '<circle cx="24" cy="24" r="5" fill="#FDE047"/>'
                     . '</svg>';
                break;
            case '10': // Penanganan Gangguan - 3D Coral Triangle + Lightning
                $svg = '<svg class="mr-svg-ico mr-anim-alert" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<defs><linearGradient id="'.$u.'a" x1="8" y1="8" x2="40" y2="40" gradientUnits="userSpaceOnUse"><stop stop-color="#FB7185"/><stop offset="1" stop-color="#DC2626"/></linearGradient></defs>'
                     . '<path d="M20.6 8.5L5.6 35a4 4 0 0 0 3.4 6h30a4 4 0 0 0 3.4-6L27.4 8.5a4 4 0 0 0-6.8 0z" fill="url(#'.$u.'a)"/>'
                     . '<path d="M25.5 17l-4.5 7h4l-1.5 7 5.5-8h-4l.5-6z" fill="#FEF08A"/>'
                     . '</svg>';
                break;
            case '11': // Kualitas Layanan (QoS) - 3D Indigo Speedometer + Sweeping Needle
                $svg = '<svg class="mr-svg-ico" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<defs><linearGradient id="'.$u.'a" x1="6" y1="10" x2="42" y2="38" gradientUnits="userSpaceOnUse"><stop stop-color="#818CF8"/><stop offset="1" stop-color="#4338CA"/></linearGradient></defs>'
                     . '<path d="M7 33a17 17 0 1 1 34 0H7z" fill="url(#'.$u.'a)"/>'
                     . '<path d="M12 31a12 12 0 0 1 24 0" stroke="#C7D2FE" stroke-width="3" stroke-linecap="round"/>'
                     . '<path class="mr-anim-needle" d="M24 29l7.5-9.5" stroke="#FDE047" stroke-width="3.2" stroke-linecap="round"/>'
                     . '<circle cx="24" cy="29" r="3.2" fill="#FFFFFF"/>'
                     . '</svg>';
                break;
            case 'pk': // Capaian PK - 3D Target Bullseye
                $svg = '<svg class="mr-svg-ico mr-anim-shield" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<circle cx="24" cy="24" r="18" fill="#EF4444"/>'
                     . '<circle cx="24" cy="24" r="12" fill="#FFFFFF"/>'
                     . '<circle cx="24" cy="24" r="6.5" fill="#EF4444"/>'
                     . '<path d="M24 24l13-13" stroke="#1E293B" stroke-width="3" stroke-linecap="round"/>'
                     . '<circle cx="24" cy="24" r="2.5" fill="#FDE047"/>'
                     . '</svg>';
                break;
            case 'anggaran': // Anggaran - 3D Emerald Wallet/Coins
                $svg = '<svg class="mr-svg-ico mr-anim-doc" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<defs><linearGradient id="'.$u.'a" x1="6" y1="12" x2="40" y2="38" gradientUnits="userSpaceOnUse"><stop stop-color="#34D399"/><stop offset="1" stop-color="#059669"/></linearGradient></defs>'
                     . '<rect x="6" y="13" width="34" height="24" rx="5" fill="url(#'.$u.'a)"/>'
                     . '<rect x="28" y="21" width="14" height="8" rx="3" fill="#065F46"/>'
                     . '<circle cx="33" cy="25" r="2" fill="#FDE047"/>'
                     . '<circle cx="17" cy="12" r="5" fill="#FBBF24" stroke="#FFFBEB" stroke-width="1.5"/>'
                     . '</svg>';
                break;
            case 'kalender': // Kalender SPT - 3D Amber/Red Calendar
                $svg = '<svg class="mr-svg-ico mr-anim-doc" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<rect x="7" y="10" width="34" height="30" rx="6" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1.5"/>'
                     . '<path d="M7 16a6 6 0 0 1 6-6h22a6 6 0 0 1 6 6v4H7v-4z" fill="#F59E0B"/>'
                     . '<rect x="14" y="6" width="4" height="7" rx="2" fill="#1E293B"/>'
                     . '<rect x="30" y="6" width="4" height="7" rx="2" fill="#1E293B"/>'
                     . '<rect x="13" y="25" width="6" height="6" rx="1.5" fill="#0EA5E9"/>'
                     . '<rect x="21" y="25" width="6" height="6" rx="1.5" fill="#10B981"/>'
                     . '<rect x="29" y="25" width="6" height="6" rx="1.5" fill="#E2E8F0"/>'
                     . '</svg>';
                break;
            case 'tim': // Diskusi Tim - 3D Pink/Blue Chat Bubbles
                $svg = '<svg class="mr-svg-ico mr-anim-doc" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<path d="M8 12a5 5 0 0 1 5-5h20a5 5 0 0 1 5 5v14a5 5 0 0 1-5 5H17l-6 5v-5H13a5 5 0 0 1-5-5V12z" fill="#EC4899"/>'
                     . '<circle cx="17" cy="19" r="2.2" fill="#FFFFFF"/>'
                     . '<circle cx="23" cy="19" r="2.2" fill="#FFFFFF"/>'
                     . '<circle cx="29" cy="19" r="2.2" fill="#FFFFFF"/>'
                     . '</svg>';
                break;
            case 'vault': // Akun App - 3D Gold Key/Shield
                $svg = '<svg class="mr-svg-ico mr-anim-shield" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<circle cx="17" cy="24" r="9" fill="#F59E0B"/>'
                     . '<circle cx="17" cy="24" r="4" fill="#FEF3C7"/>'
                     . '<path d="M25 22h16v5h-4v4h-4v-4h-8v-5z" fill="#D97706"/>'
                     . '</svg>';
                break;
            default: // Pelaporan & TTE - 3D Sky Document + Green TTE Seal
                $svg = '<svg class="mr-svg-ico mr-anim-doc" width="'.$w.'" height="'.$h.'" viewBox="0 0 48 48" fill="none">'
                     . '<defs><linearGradient id="'.$u.'a" x1="10" y1="6" x2="36" y2="42" gradientUnits="userSpaceOnUse"><stop stop-color="#38BDF8"/><stop offset="1" stop-color="#0284C7"/></linearGradient></defs>'
                     . '<path d="M28 6H14a5 5 0 0 0-5 5v26a5 5 0 0 0 5 5h20a5 5 0 0 0 5-5V17L28 6z" fill="url(#'.$u.'a)"/>'
                     . '<path d="M28 6v11h11" fill="#BAE6FD"/>'
                     . '<circle cx="31" cy="32" r="8" fill="#10B981" stroke="#FFFFFF" stroke-width="2"/>'
                     . '<path d="M27.5 32l2.3 2.3 4.7-4.8" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>'
                     . '</svg>';
                break;
        }

        return $css . $svg;
    }
}
