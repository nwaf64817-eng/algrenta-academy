/**
 * ALGRENTA Academy — Mobile App Install Prompt (Android Chrome + iOS Safari)
 * Shows a sleek Arabic RTL install banner ONLY on mobile devices when not already installed.
 */
(function () {
  'use strict';

  var DISMISS_KEY = 'algrenta_pwa_dismissed_at';
  var DISMISS_DAYS = 3;
  var cfg = window.APP_CONFIG || {};
  var base = typeof cfg.basePath === 'string' ? cfg.basePath : '';
  var iconPath = (window.ALGRENTA_PWA_ICON || (base.replace(/\/?$/, '/') + 'assets/icons/icon-192.png'));
  var swPath = (window.ALGRENTA_PWA_SW || (base.replace(/\/?$/, '/') + 'sw.js'));

  // Register Service Worker cleanly (works on HTTPS and localhost)
  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(swPath).catch(function () {});
    });
  }

  function isStandalone() {
    return (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
      || window.navigator.standalone === true;
  }

  function isIOS() {
    var ua = window.navigator.userAgent || '';
    var iOSDevice = /iphone|ipad|ipod/i.test(ua);
    var iPadOS = navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1;
    return iOSDevice || iPadOS;
  }

  function isAndroid() {
    return /android/i.test(window.navigator.userAgent || '');
  }

  function isMobileDevice() {
    return isIOS() || isAndroid() || (window.innerWidth <= 900 && ('ontouchstart' in window || navigator.maxTouchPoints > 0));
  }

  function isDismissedRecently() {
    try {
      var ts = parseInt(localStorage.getItem(DISMISS_KEY) || '0', 10);
      if (!ts) return false;
      return (Date.now() - ts) < (DISMISS_DAYS * 24 * 60 * 60 * 1000);
    } catch (e) {
      return false;
    }
  }

  function markDismissed() {
    try { localStorage.setItem(DISMISS_KEY, String(Date.now())); } catch (e) {}
  }

  var deferredPrompt = null;
  var bannerEl = null;

  function removeBanner() {
    if (bannerEl && bannerEl.parentNode) {
      bannerEl.style.opacity = '0';
      bannerEl.style.transform = 'translateY(24px)';
      setTimeout(function () { if (bannerEl && bannerEl.parentNode) bannerEl.remove(); bannerEl = null; }, 220);
    }
  }

  function buildBanner(mode, forceShow) {
    if (bannerEl || (isStandalone() && !forceShow)) return;
    if (!forceShow && (!isMobileDevice() || isDismissedRecently())) return;

    var el = document.createElement('div');
    el.id = 'algrenta-pwa-banner';
    el.setAttribute('dir', 'rtl');
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-label', 'تثبيت تطبيق أكاديمية القرينتا');
    el.style.cssText = 'position:fixed;inset-inline:12px;bottom:14px;z-index:9999;max-width:440px;margin:0 auto;background:rgba(25,22,23,0.96);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);color:#fff;border:1px solid rgba(125,41,60,0.85);border-radius:20px;box-shadow:0 18px 50px rgba(0,0,0,0.55);padding:14px 16px;font-family:"Tajawal","Cairo",system-ui,sans-serif;transition:opacity 220ms ease,transform 220ms ease;';

    var androidSub = mode === 'android-native'
      ? 'وصول سريع للحجوزات، المتجر، وبوابة اللاعب من شاشة جوالك.'
      : 'أضف الموقع إلى شاشة جوالك الرئيسية ليعمل كتطبيق سريع.';

    var isIosMode = (mode === 'ios');

    el.innerHTML =
      '<div style="display:flex;align-items:center;gap:12px;">' +
        '<img src="' + iconPath + '" alt="أكاديمية القرينتا" style="width:48px;height:48px;border-radius:12px;object-fit:cover;flex-shrink:0;border:1px solid rgba(255,255,255,0.18);">' +
        '<div style="flex:1;min-width:0;">' +
          '<div style="font-family:\'Cairo\',sans-serif;font-weight:800;font-size:15px;line-height:1.3;color:#fff;">ثبّت تطبيق أكاديمية القرينتا</div>' +
          '<div style="font-size:12.5px;line-height:1.45;color:#D4D4D8;margin-top:2px;">' + (isIosMode ? 'متوافق مع iPhone — أضفه للشاشة الرئيسية بـ 3 خطوات بسيطة.' : androidSub) + '</div>' +
        '</div>' +
        '<button type="button" id="pwa-close-btn" aria-label="إغلاق" style="width:28px;height:28px;border-radius:999px;background:rgba(255,255,255,0.1);color:#fff;border:0;font-size:16px;cursor:pointer;flex-shrink:0;display:flex;align-items:center;justify-content:center;">×</button>' +
      '</div>' +
      '<div id="pwa-ios-steps" hidden style="margin-top:12px;padding:12px;border-radius:14px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12);font-size:12.5px;line-height:1.65;color:#F4F4F5;">' +
        '<div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;"><span style="width:20px;height:20px;border-radius:999px;background:#5B0E24;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:11px;flex-shrink:0;">1</span><span>اضغط على زر <strong>المشاركة</strong> <span style="display:inline-block;padding:0 5px;border-radius:5px;background:rgba(255,255,255,0.15);font-size:11px;">⬆︎</span> أسفل المتصفح</span></div>' +
        '<div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;"><span style="width:20px;height:20px;border-radius:999px;background:#5B0E24;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:11px;flex-shrink:0;">2</span><span>اختر <strong>«إضافة إلى الصفحة الرئيسية»</strong> من القائمة</span></div>' +
        '<div style="display:flex;align-items:center;gap:8px;"><span style="width:20px;height:20px;border-radius:999px;background:#5B0E24;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:11px;flex-shrink:0;">3</span><span>اضغط <strong>«إضافة»</strong> في أعلى الشاشة ليعمل كتطبيق!</span></div>' +
      '</div>' +
      '<div id="pwa-android-steps" hidden style="margin-top:12px;padding:12px;border-radius:14px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12);font-size:12.5px;line-height:1.65;color:#F4F4F5;">' +
        '<div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;"><span style="width:20px;height:20px;border-radius:999px;background:#5B0E24;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:11px;flex-shrink:0;">1</span><span>اضغط على قائمة المتصفح <strong>(⋮)</strong> بالأعلى</span></div>' +
        '<div style="display:flex;align-items:center;gap:8px;"><span style="width:20px;height:20px;border-radius:999px;background:#5B0E24;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:11px;flex-shrink:0;">2</span><span>اختر <strong>«تثبيت التطبيق»</strong> أو <strong>«الإضافة إلى الشاشة الرئيسية»</strong></span></div>' +
      '</div>' +
      '<div style="display:flex;align-items:center;gap:8px;margin-top:12px;">' +
        '<button type="button" id="pwa-install-btn" style="flex:1;border:0;border-radius:999px;background:linear-gradient(90deg,#5B0E24,#7D293C);color:#fff;padding:10px 16px;font-family:\'Cairo\',sans-serif;font-weight:700;font-size:13.5px;cursor:pointer;box-shadow:0 6px 18px rgba(91,14,36,0.45);">' + (isIosMode ? 'طريقة التثبيت على آيفون' : 'تثبيت التطبيق الآن') + '</button>' +
        '<button type="button" id="pwa-later-btn" style="border:1px solid rgba(255,255,255,0.22);border-radius:999px;background:transparent;color:#D4D4D8;padding:10px 16px;font-family:\'Cairo\',sans-serif;font-weight:700;font-size:12.5px;cursor:pointer;">لاحقاً</button>' +
      '</div>';

    document.body.appendChild(el);
    bannerEl = el;

    document.getElementById('pwa-close-btn').addEventListener('click', function () { markDismissed(); removeBanner(); });
    document.getElementById('pwa-later-btn').addEventListener('click', function () { markDismissed(); removeBanner(); });
    document.getElementById('pwa-install-btn').addEventListener('click', function () {
      if (deferredPrompt) {
        deferredPrompt.prompt();
        deferredPrompt.userChoice.then(function (choice) {
          deferredPrompt = null;
          if (choice && choice.outcome === 'accepted') {
            removeBanner();
          } else {
            markDismissed();
            removeBanner();
          }
        }).catch(function () { removeBanner(); });
      } else if (isIosMode) {
        var iosSteps = document.getElementById('pwa-ios-steps');
        if (iosSteps) {
          iosSteps.hidden = !iosSteps.hidden;
          this.textContent = iosSteps.hidden ? 'طريقة التثبيت على آيفون' : 'إخفاء الخطوات';
        }
      } else {
        var andSteps = document.getElementById('pwa-android-steps');
        if (andSteps) {
          andSteps.hidden = !andSteps.hidden;
          this.textContent = andSteps.hidden ? 'طريقة التثبيت' : 'إخفاء الخطوات';
        }
      }
    });
  }

  // Android / Chrome native install event
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferredPrompt = e;
    if (bannerEl) {
      var btn = document.getElementById('pwa-install-btn');
      if (btn) btn.textContent = 'تثبيت التطبيق الآن';
    } else {
      setTimeout(function () { buildBanner('android-native'); }, 1200);
    }
  });

  window.addEventListener('appinstalled', function () {
    deferredPrompt = null;
    removeBanner();
    try { localStorage.removeItem(DISMISS_KEY); } catch (e) {}
  });

  // Fallback prompt for iOS Safari & Android browsers without beforeinstallprompt
  window.addEventListener('load', function () {
    if (isStandalone() || !isMobileDevice() || isDismissedRecently()) return;
    setTimeout(function () {
      if (bannerEl || isStandalone()) return;
      if (isIOS()) {
        buildBanner('ios');
      } else if (isAndroid()) {
        buildBanner(deferredPrompt ? 'android-native' : 'android-manual');
      } else {
        buildBanner('android-manual');
      }
    }, 1800);
  });

  // Expose helper so any button/menu can re-open the install prompt manually
  window.openAlgrentaInstallPrompt = function () {
    try { localStorage.removeItem(DISMISS_KEY); } catch (e) {}
    if (bannerEl) { bannerEl.remove(); bannerEl = null; }
    if (isStandalone()) {
      if (window.showToast) window.showToast('التطبيق مثبّت بالفعل على جهازك!', 'success');
      return;
    }
    buildBanner(isIOS() ? 'ios' : (deferredPrompt ? 'android-native' : 'android-manual'), true);
  };
})();
