<?php
// includes/modules/category_workspaces/_bento_widgets.php
// Reusable Insighta-style Bento & Telemetry UI primitives for all 11 monitoring categories
require_once __DIR__ . '/_helpers.php';

if (!function_exists('cwRenderTickGauge')) {
    /**
     * Renders an Insighta-style 180-degree semi-circular segmented radial tick gauge (SVG).
     */
    function cwRenderTickGauge($pct, $accentColor, $centerVal, $centerSub) {
        $pct = max(0, min(100, (float)$pct));
        $totalTicks = 18;
        $filledTicks = (int)round(($pct / 100) * $totalTicks);
        $cx = 120; $cy = 108; $rIn = 62; $rOut = 88;
        $ticksSvg = '';
        for ($i = 0; $i < $totalTicks; $i++) {
            $angleDeg = 180 - ($i * (180 / ($totalTicks - 1)));
            $rad = deg2rad($angleDeg);
            $x1 = round($cx + $rIn * cos($rad), 2);
            $y1 = round($cy - $rIn * sin($rad), 2);
            $x2 = round($cx + $rOut * cos($rad), 2);
            $y2 = round($cy - $rOut * sin($rad), 2);
            $isActive = ($i < $filledTicks);
            $stroke = $isActive ? $accentColor : 'rgba(148, 163, 184, 0.28)';
            $ticksSvg .= "<line x1=\"$x1\" y1=\"$y1\" x2=\"$x2\" y2=\"$y2\" stroke=\"$stroke\" stroke-width=\"7.5\" stroke-linecap=\"round\"/>";
        }
        return '
        <div class="cw-gauge-wrap">
            <svg viewBox="0 0 240 124" style="width: 100%; max-width: 230px; height: auto;">
                ' . $ticksSvg . '
                <text x="120" y="92" text-anchor="middle" fill="var(--cw-text-main, #0f172a)" style="font-family: \'Plus Jakarta Sans\', sans-serif; font-size: 26px; font-weight: 800;">' . htmlspecialchars((string)$centerVal) . '</text>
                <text x="120" y="110" text-anchor="middle" fill="var(--cw-text-muted, #64748b)" style="font-size: 10.5px; font-weight: 600;">' . htmlspecialchars((string)$centerSub) . '</text>
            </svg>
        </div>';
    }
}

if (!function_exists('cwRenderSegmentedMeter')) {
    /**
     * Renders a vertical stacked segmented block bar (like Engagement/Satisfaction meters).
     */
    function cwRenderSegmentedMeter($valueLabel, $subLabel, $pct, $variant = 'lime', $accentHex = '#7c3aed', $segments = 8) {
        $pct = max(0, min(100, (float)$pct));
        $filled = (int)round(($pct / 100) * $segments);
        $blocksHtml = '';
        for ($i = $segments; $i >= 1; $i--) {
            $cls = '';
            if ($i <= $filled) {
                $cls = $variant === 'coral' ? 'is-filled-coral' : ($variant === 'accent' ? 'is-filled-accent' : 'is-filled-lime');
            }
            $blocksHtml .= '<div class="cw-seg-block ' . $cls . '" style="--cw-accent:' . htmlspecialchars($accentHex) . ';"></div>';
        }
        return '
        <div>
            <div class="cw-hero-num" style="font-size: 1.5rem;">' . htmlspecialchars((string)$valueLabel) . '</div>
            <div class="fs-11 text-muted mb-2">' . htmlspecialchars((string)$subLabel) . '</div>
            <div class="cw-seg-bar-col">' . $blocksHtml . '</div>
        </div>';
    }
}

if (!function_exists('cwRenderMonthlyHeatmap')) {
    /**
     * Renders a 12-month heatmap grid with hatched empty months and tiered glow active months.
     */
    function cwRenderMonthlyHeatmap($reports, $accentHex, $yearLabel = null) {
        $yr = $yearLabel ?? (function_exists('monGetSelectedYear') ? monGetSelectedYear() : 2026);
        $counts = array_fill(1, 12, 0);
        $links = [];
        foreach ($reports as $r) {
            $t = json_decode($r['technical_data'] ?? '{}', true) ?: [];
            $refDate = $t['spt_data']['start_date'] ?? $r['date_monitored'];
            $m = (int)date('n', strtotime($refDate ?: "$yr-01-01"));
            if ($m >= 1 && $m <= 12) {
                $counts[$m]++;
                $links[$m] = (int)$r['id'];
            }
        }
        $mNames = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
        $max = max(1, max($counts));
        $html = '<div class="cw-hm-grid" style="--cw-accent:' . htmlspecialchars($accentHex) . ';">';
        foreach ($mNames as $mNum => $lbl) {
            $c = $counts[$mNum];
            $lvl = '';
            if ($c > 0) {
                $ratio = $c / $max;
                $lvl = $ratio >= 0.7 ? 'lvl-3' : ($ratio >= 0.35 ? 'lvl-2' : 'lvl-1');
            }
            $href = isset($links[$mNum]) ? 'report_detail.php?id=' . $links[$mNum] : '#';
            $tag = isset($links[$mNum]) ? 'a href="' . $href . '"' : 'div';
            $endTag = isset($links[$mNum]) ? 'a' : 'div';
            $html .= '<' . $tag . ' class="cw-hm-cell ' . $lvl . '" title="' . $lbl . ' ' . (int)$yr . ': ' . $c . ' laporan">'
                   . '<div class="fs-10">' . $lbl . '</div>'
                   . '<div class="fs-12 font-monospace">' . $c . '</div>'
                   . '</' . $endTag . '>';
        }
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('cwRenderInsightGlowCard')) {
    function cwRenderInsightGlowCard($badge, $headline, $pctFilled, $gradientCss) {
        $onCount = max(1, min(10, (int)round(($pctFilled / 100) * 10)));
        $sq = '';
        for ($i = 1; $i <= 10; $i++) {
            $sq .= '<div class="cw-insight-sq ' . ($i <= $onCount ? 'on' : '') . '"></div>';
        }
        return '
        <div class="cw-insight-glow-card" style="background: ' . htmlspecialchars($gradientCss) . ';">
            <div class="cw-spark-dots"></div>
            <div class="position-relative" style="z-index: 2;">
                <span class="cw-insight-pill">
                    <i class="fa fa-wand-magic-sparkles"></i>' . htmlspecialchars($badge) . '
                </span>
                <div class="fw-bold fs-14 text-white mb-3" style="line-height: 1.4;">' . $headline . '</div>
            </div>
            <div class="position-relative cw-insight-squares" style="z-index: 2;">' . $sq . '</div>
        </div>';
    }
}

if (!function_exists('cwRenderBentoSubheader')) {
    /**
     * Subheader atas dihapus pada semua halaman monitoring agar tata letak ringkas dan seragam.
     */
    function cwRenderBentoSubheader($catNum, $title, $subtitle, $accentHex, $catId, $modalBtnLabel, $extraHtml = '') {
        return '';
    }
}
