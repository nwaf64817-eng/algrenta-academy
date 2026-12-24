<?php
declare(strict_types=1);
/**
 * Shared <head> with exact Tailwind config & fonts from 11.md design system.
 * Expects optional $pageTitle string.
 */
$docTitle = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' — ' . setting('site_name', APP_NAME)
    : setting('site_name', APP_NAME) . ' — ابدأ رحلتك الكروية معنا';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($docTitle) ?></title>
  <meta name="description" content="<?= e($pageDescription ?? 'أكاديمية القرينتا لكرة القدم — تدريب احترافي بأحدث أساليب كرة الصالات وكرة الشوارع للأعمار من 3 إلى 23 سنة.') ?>">
  <meta name="theme-color" content="#5B0E24">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="القرينتا">
  <link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= e(asset('icons/apple-touch-icon.png')) ?>">
  <link rel="icon" type="image/png" sizes="192x192" href="<?= e(asset('icons/icon-192.png')) ?>">
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">
    globalThis.tailwind = globalThis.tailwind || {};
    globalThis.tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            'primary': '#5B0E24',
            'on-primary': '#FFFFFF',
            'primary-container': '#7D293C',
            'on-primary-container': '#FFFFFF',
            'stadium-dark': '#0E0E10',
            'stadium-surface': '#191617',
            'on-stadium': '#FFFFFF',
            'on-stadium-muted': '#D4D4D8',
            'success': '#15803D',
            'on-success': '#FFFFFF',
            'error': '#BA1A1A',
            'on-error': '#FFFFFF',
            'light-surface': '#FFFFFF',
            'light-surface-container-low': '#F5F5F7',
            'light-surface-container': '#E5E5E7',
            'light-surface-container-high': '#D4D4D8',
            'light-on-surface': '#111113',
            'light-on-surface-variant': '#52525B',
            'light-outline': '#D4D4D8',
            'light-outline-variant': '#E4E4E7',
            'dark-surface': '#0E0E10',
            'dark-surface-container-low': '#191617',
            'dark-surface-container': '#241E20',
            'dark-surface-container-high': '#2E2629',
            'dark-on-surface': '#FFFFFF',
            'dark-on-surface-variant': '#D4D4D8',
            'dark-outline': '#3F3F46',
            'dark-outline-variant': '#27272A',
          },
          borderRadius: {
            'sm': '6px',
            'DEFAULT': '10px',
            'md': '12px',
            'lg': '16px',
            'xl': '24px',
            'full': '9999px',
          },
          spacing: {
            'gutter-xs': '4px',
            'gutter-sm': '8px',
            'gutter-md': '16px',
            'gutter-lg': '24px',
            'gutter-xl': '32px',
            'section': '64px',
            'page-margin': '24px',
          },
          fontFamily: {
            'display': ['"Cairo"', 'sans-serif'],
            'headline': ['"Cairo"', 'sans-serif'],
            'title': ['"Cairo"', 'sans-serif'],
            'body': ['"Tajawal"', 'sans-serif'],
            'label': ['"Tajawal"', 'sans-serif'],
            'mono': ['"IBM Plex Mono"', 'monospace'],
          },
          fontSize: {
            'display-lg': ['52px', { lineHeight: '62px', letterSpacing: '0px', fontWeight: '800' }],
            'display-lg-mobile': ['32px', { lineHeight: '40px', letterSpacing: '0px', fontWeight: '800' }],
            'headline-lg': ['34px', { lineHeight: '44px', letterSpacing: '0px', fontWeight: '800' }],
            'headline-lg-mobile': ['26px', { lineHeight: '34px', letterSpacing: '0px', fontWeight: '800' }],
            'headline-md': ['24px', { lineHeight: '32px', letterSpacing: '0px', fontWeight: '700' }],
            'title-lg': ['20px', { lineHeight: '28px', letterSpacing: '0px', fontWeight: '700' }],
            'title-md': ['17px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '700' }],
            'body-lg': ['17px', { lineHeight: '28px', letterSpacing: '0px', fontWeight: '400' }],
            'body-md': ['15px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '400' }],
            'body-sm': ['13px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '400' }],
            'label-lg': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '700' }],
            'label-md': ['13px', { lineHeight: '18px', letterSpacing: '0px', fontWeight: '700' }],
            'label-sm': ['12px', { lineHeight: '16px', letterSpacing: '0px', fontWeight: '500' }],
            'mono-md': ['15px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '600' }],
          },
          transitionDuration: {
            'state-change': '150ms',
            'surface-enter': '250ms',
          },
          transitionTimingFunction: {
            'state-change': 'ease-out',
            'surface-enter': 'cubic-bezier(0.2, 0, 0, 1)',
          },
        },
      },
    };
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest" defer></script>
  <link rel="stylesheet" href="<?= e(asset('css/motion.css')) ?>">
  <style>
    .material-symbols-outlined {
      display: inline-block; width: 1em; height: 1em; line-height: 1 !important;
      box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle;
    }
    [hidden] { display: none !important; }
    html { scroll-behavior: smooth; }
    .toast-enter { animation: toastIn 220ms cubic-bezier(0.2, 0, 0, 1) forwards; }
    @keyframes toastIn { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
  </style>
  <script>
    window.APP_CONFIG = {
      basePath: <?= json_encode(url(''), JSON_UNESCAPED_SLASHES) ?>,
      csrfToken: <?= json_encode(csrf_token()) ?>,
      cartApi: <?= json_encode(url('api/cart.php'), JSON_UNESCAPED_SLASHES) ?>
    };
  </script>
</head>
