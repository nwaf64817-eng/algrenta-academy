<?php
declare(strict_types=1);
/**
 * Renders the site logo: either the custom uploaded image (from admin/media.php)
 * or the canonical ALGRENTA ACADEMY shield SVG emblem, respecting logo_size (px).
 */
function render_algrenta_logo(string $sizeClass = 'w-20 h-20', bool $useCustomSize = true): string
{
    $customImg = trim(setting('logo_image', ''));
    $rawSize = (int)setting('logo_size', '72');
    $logoSize = max(40, min(180, $rawSize > 0 ? $rawSize : 72));
    $alt = setting('site_short_name', 'أكاديمية القرينتا');

    $wrapperStyle = $useCustomSize ? ' style="height:' . $logoSize . 'px;width:auto;min-width:' . $logoSize . 'px;"' : '';
    $wrapperClass = $useCustomSize
        ? 'relative inline-flex items-center justify-center shrink-0'
        : 'relative flex items-center justify-center ' . e($sizeClass) . ' shrink-0';

    if ($customImg !== '' && !preg_match('/^(javascript|data|vbscript):/i', $customImg) && !str_starts_with($customImg, '//')) {
        $src = image_url($customImg);
        $imgStyle = $useCustomSize
            ? ' style="height:' . $logoSize . 'px;width:auto;max-width:' . (int)round($logoSize * 2.4) . 'px;"'
            : '';
        $imgClass = $useCustomSize ? 'object-contain drop-shadow-md' : 'w-full h-full object-contain drop-shadow-md';
        return '<div class="' . $wrapperClass . '"' . $wrapperStyle . '>'
            . '<img src="' . e($src) . '" alt="' . e($alt) . '" class="' . $imgClass . '"' . $imgStyle . '>'
            . '</div>';
    }

    $svgStyle = $useCustomSize ? ' style="height:' . $logoSize . 'px;width:' . $logoSize . 'px;"' : '';
    return '<div class="' . $wrapperClass . '"' . $wrapperStyle . '>'
        . '<svg viewBox="0 0 120 130" class="w-full h-full drop-shadow-md"' . $svgStyle . ' aria-hidden="true">'
        . '<path d="M60 18 L108 32 L103 78 C99 102 80 118 60 126 C40 118 21 102 17 78 L12 32 Z" class="fill-stadium-dark stroke-light-surface" stroke-width="4" stroke-linejoin="round"></path>'
        . '<path d="M60 22 L16 34 L20 76 C23 94 35 107 52 117 L60 22 Z" class="fill-primary"></path>'
        . '<path d="M60 25 L101 37 L96 76 C93 96 77 110 60 118 C43 110 27 96 24 76 L19 37 Z" fill="none" class="stroke-light-surface/40" stroke-width="1.5"></path>'
        . '<path d="M60 32 L84 82 L71 82 L60 56 L49 82 L36 82 Z" class="fill-light-surface"></path>'
        . '<path d="M51 67 L69 67 L66 74 L54 74 Z" class="fill-primary"></path>'
        . '<circle cx="60" cy="20" r="14" class="fill-light-surface stroke-stadium-dark" stroke-width="2.5"></circle>'
        . '<polygon points="60,13 65,17 63,23 57,23 55,17" class="fill-stadium-dark"></polygon>'
        . '<path d="M60 13 L60 7 M65 17 L71 15 M63 23 L68 29 M57 23 L52 29 M55 17 L49 15" class="stroke-stadium-dark" stroke-width="1.8" stroke-linecap="round"></path>'
        . '<path d="M8 76 Q60 66 112 76 L108 94 Q60 84 12 94 Z" class="fill-primary stroke-light-surface" stroke-width="2.5" stroke-linejoin="round"></path>'
        . '<text x="60" y="85" text-anchor="middle" class="fill-on-primary font-headline" font-size="13" font-weight="800" letter-spacing="1">ALGRENTA</text>'
        . '<text x="60" y="105" text-anchor="middle" class="fill-on-stadium" font-size="7" font-weight="700" letter-spacing="0.8">EST. 2014</text>'
        . '<polygon points="60,109 61.5,112.5 65,112.5 62.2,114.7 63.2,118 60,116 56.8,118 57.8,114.7 55,112.5 58.5,112.5" class="fill-on-stadium"></polygon>'
        . '</svg>'
        . '</div>';
}

function render_brush_heading(string $text, string $tag = 'h2', string $sizeClass = 'text-headline-lg-mobile md:text-headline-lg', string $width = '320'): string
{
    $safeTag = in_array($tag, ['h1', 'h2', 'h3'], true) ? $tag : 'h2';
    $w = (int)$width;
    $mid = (int)($w / 2);
    $r = $w - 10;
    return '<div class="relative inline-flex items-center justify-center px-10 py-2.5">'
        . '<svg viewBox="0 0 ' . $w . ' 56" preserveAspectRatio="none" class="absolute inset-0 w-full h-full fill-primary-container" aria-hidden="true">'
        . '<path d="M10,8 Q' . $mid . ',2 ' . $r . ',10 L' . ($r - 8) . ',48 Q' . $mid . ',54 4,46 Z"></path>'
        . '</svg>'
        . '<' . $safeTag . ' class="relative font-headline ' . e($sizeClass) . ' text-on-primary-container">' . e($text) . '</' . $safeTag . '>'
        . '</div>';
}
