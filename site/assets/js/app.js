/**
 * Algrenta Football Academy — Client-side Progressive Enhancement
 */
(function () {
  'use strict';

  var cfg = window.APP_CONFIG || { csrfToken: '', cartApi: '/api/cart.php' };

  function showToast(message, type) {
    var container = document.getElementById('toast-container');
    if (!container) return;
    var el = document.createElement('div');
    var bg = type === 'error' ? 'bg-error text-on-error' : 'bg-stadium-dark text-on-stadium border border-primary-container';
    el.className = 'toast-enter pointer-events-auto rounded-lg px-4 py-3 shadow-lg font-headline text-label-md flex items-center gap-2 ' + bg;
    el.innerHTML = '<span class="material-symbols-outlined text-title-md" aria-hidden="true">'
      + (type === 'error' ? 'error' : 'check_circle')
      + '</span><span></span>';
    el.querySelector('span:last-child').textContent = message;
    container.appendChild(el);
    setTimeout(function () {
      el.style.opacity = '0';
      el.style.transition = 'opacity 200ms ease-out';
      setTimeout(function () { el.remove(); }, 220);
    }, 3200);
  }
  window.showToast = showToast;

  function updateCartBadge(count) {
    document.querySelectorAll('#cart-badge, .cart-badge-count').forEach(function (badge) {
      badge.textContent = String(count);
    });
  }

  // Mobile Menu Toggle
  var mobileBtn = document.getElementById('mobile-menu-btn');
  var mobileMenu = document.getElementById('mobile-menu');
  if (mobileBtn && mobileMenu) {
    mobileBtn.addEventListener('click', function () {
      var isHidden = mobileMenu.hasAttribute('hidden');
      if (isHidden) {
        mobileMenu.removeAttribute('hidden');
      } else {
        mobileMenu.setAttribute('hidden', '');
      }
    });
  }

  // Add to Cart (AJAX with session persistence)
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-add-cart]');
    if (!btn) return;
    e.preventDefault();
    var productId = parseInt(btn.getAttribute('data-product-id') || '0', 10);
    if (!productId) return;

    var origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.classList.add('opacity-75');

    fetch(cfg.cartApi, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': cfg.csrfToken
      },
      body: JSON.stringify({ action: 'add', product_id: productId, quantity: 1 })
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data.ok) {
          updateCartBadge(data.count);
          showToast(data.message || 'تمت إضافة المنتج إلى السلة', 'success');
          btn.innerHTML = '<span class="material-symbols-outlined text-title-md" aria-hidden="true">check</span><span>تمت الإضافة</span>';
          setTimeout(function () {
            btn.innerHTML = origHtml;
            btn.disabled = false;
            btn.classList.remove('opacity-75');
          }, 1100);
        } else {
          showToast(data.message || 'تعذر إضافة المنتج', 'error');
          btn.disabled = false;
          btn.classList.remove('opacity-75');
        }
      })
      .catch(function () {
        showToast('حدث خطأ في الاتصال، حاول مرة أخرى', 'error');
        btn.disabled = false;
        btn.classList.remove('opacity-75');
      });
  });

  // Shop Category Filter Tabs
  var shopTabs = document.querySelectorAll('.shop-tab');
  var shopItems = document.querySelectorAll('.shop-item');
  if (shopTabs.length && shopItems.length) {
    shopTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        var filter = tab.getAttribute('data-filter');
        shopTabs.forEach(function (t) {
          t.classList.remove('bg-primary', 'text-on-primary');
          t.classList.add('bg-light-surface-container', 'text-light-on-surface');
        });
        tab.classList.remove('bg-light-surface-container', 'text-light-on-surface');
        tab.classList.add('bg-primary', 'text-on-primary');
        shopItems.forEach(function (item) {
          if (filter === 'all' || item.getAttribute('data-cat') === filter) {
            item.classList.remove('hidden');
          } else {
            item.classList.add('hidden');
          }
        });
      });
    });
  }

  // Hero Carousel Dots
  var heroSlidesData = window.HERO_SLIDES || [];
  var heroDots = document.querySelectorAll('.hero-dot');
  var heroImg = document.getElementById('hero-bg-img');
  var heroBadge = document.getElementById('hero-badge');
  var heroTitle = document.getElementById('hero-title');
  var heroSub = document.getElementById('hero-subtitle');
  var heroCta1 = document.getElementById('hero-cta-primary');
  var heroCta2 = document.getElementById('hero-cta-secondary');
  var activeSlide = 0;

  function goToSlide(idx) {
    if (!heroSlidesData.length || !heroDots.length) return;
    activeSlide = (idx + heroSlidesData.length) % heroSlidesData.length;
    var s = heroSlidesData[activeSlide];
    if (heroImg && s.image) {
      heroImg.classList.add('hero-swapping');
      setTimeout(function () {
        heroImg.src = s.image;
        heroImg.onload = function () { heroImg.classList.remove('hero-swapping'); };
        setTimeout(function () { heroImg.classList.remove('hero-swapping'); }, 220);
      }, 170);
    }
    if (heroBadge && s.badge_text) heroBadge.textContent = s.badge_text;
    if (heroTitle && s.title) heroTitle.textContent = s.title;
    if (heroSub && s.subtitle) heroSub.textContent = s.subtitle;
    if (heroCta1 && s.cta_primary_text) {
      heroCta1.textContent = s.cta_primary_text;
      if (s.cta_primary_url) heroCta1.href = s.cta_primary_url;
    }
    if (heroCta2 && s.cta_secondary_text) {
      heroCta2.textContent = s.cta_secondary_text;
      if (s.cta_secondary_url) heroCta2.href = s.cta_secondary_url;
    }
    heroDots.forEach(function (d, i) {
      if (i === activeSlide) {
        d.className = 'hero-dot w-7 h-2 rounded-full bg-primary-container transition-all duration-state-change';
      } else {
        d.className = 'hero-dot w-2 h-2 rounded-full bg-on-stadium/40 hover:bg-on-stadium/70 transition-all duration-state-change';
      }
    });
  }

  if (heroSlidesData.length > 1 && heroDots.length) {
    heroDots.forEach(function (dot) {
      dot.addEventListener('click', function () {
        var idx = parseInt(dot.getAttribute('data-slide') || '0', 10);
        goToSlide(idx);
      });
    });
    setInterval(function () {
      goToSlide(activeSlide + 1);
    }, 6500);
  }

  // Contact / Trial Booking Form AJAX Enhancement
  var contactForm = document.getElementById('contact-form');
  if (contactForm && contactForm.getAttribute('data-ajax') === 'true') {
    contactForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var submitBtn = contactForm.querySelector('button[type="submit"]');
      var feedback = document.getElementById('form-feedback');
      var formData = new FormData(contactForm);
      if (submitBtn) submitBtn.disabled = true;

      fetch(contactForm.getAttribute('action'), {
        method: 'POST',
        headers: { 'X-CSRF-Token': cfg.csrfToken },
        body: formData
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (feedback) {
            feedback.hidden = false;
            feedback.classList.remove('hidden');
            feedback.textContent = (data.message || (data.ok ? 'تم استلام طلبك بنجاح!' : 'تعذر إرسال الطلب.'))
              + (data.ok && data.id ? ' — رقم الطلب: #TR-' + data.id : '');
          }
          if (data.ok) {
            contactForm.reset();
            showToast(data.message || 'تم استلام طلبك بنجاح، سنتواصل معك قريباً!', 'success');
          } else {
            showToast(data.message || 'يرجى التحقق من البيانات المدخلة', 'error');
          }
          if (submitBtn) submitBtn.disabled = false;
        })
        .catch(function () {
          showToast('حدث خطأ في الاتصال، حاول مرة أخرى', 'error');
          if (submitBtn) submitBtn.disabled = false;
        });
    });
  }

  // ==================== PRO SCROLL & ATHLETIC MOTION ENGINE ====================
  var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Create Scroll Progress Bar dynamically
  if (!document.getElementById('scroll-progress')) {
    var prog = document.createElement('div');
    prog.id = 'scroll-progress';
    document.body.prepend(prog);
  }
  var progressBar = document.getElementById('scroll-progress');
  var backTopBtn = document.getElementById('back-to-top');
  var stickyHeader = document.querySelector('.site-header-sticky');
  var parallaxEls = document.querySelectorAll('.parallax-bg');

  if (backTopBtn) {
    backTopBtn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  var ticking = false;
  function updateImageParallax() {
    if (prefersReduced) return;
    var vh = window.innerHeight || 800;
    document.querySelectorAll('.bg-scroll-glide').forEach(function (el) {
      var host = el.parentElement || el;
      var r = host.getBoundingClientRect();
      if (r.bottom < -120 || r.top > vh + 120) return;
      var progress = ((r.top + r.height * 0.5) - vh * 0.5) / vh;
      var shift = Math.max(-42, Math.min(42, -progress * 38));
      el.style.setProperty('--px-y', shift.toFixed(1) + 'px');
    });
    document.querySelectorAll('.img-parallax-card').forEach(function (el) {
      var host = el.parentElement || el;
      var r = host.getBoundingClientRect();
      if (r.bottom < -80 || r.top > vh + 80) return;
      var progress = ((r.top + r.height * 0.5) - vh * 0.5) / vh;
      var shift = Math.max(-18, Math.min(18, -progress * 16));
      el.style.setProperty('--px-y', shift.toFixed(1) + 'px');
    });
  }

  function onScroll() {
    var y = window.scrollY || window.pageYOffset || 0;
    var docH = document.documentElement.scrollHeight - window.innerHeight;
    if (progressBar && docH > 0) {
      progressBar.style.width = Math.min(100, Math.max(0, (y / docH) * 100)) + '%';
    }
    if (stickyHeader) {
      stickyHeader.classList.toggle('is-scrolled', y > 40);
    }
    if (backTopBtn) {
      backTopBtn.classList.toggle('show', y > 380);
    }
    if (!ticking) {
      ticking = true;
      requestAnimationFrame(function () {
        if (!prefersReduced && parallaxEls.length && y < 1200) {
          parallaxEls.forEach(function (el) {
            el.style.transform = 'scale(1.06) translate3d(0,' + (y * 0.16).toFixed(1) + 'px,0)';
          });
        }
        updateImageParallax();
        ticking = false;
      });
    }
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Auto-enhance cards & ALL images with scroll motion, parallax glide, and hover shine
  if (!prefersReduced && 'IntersectionObserver' in window) {
    document.documentElement.classList.add('motion-ready');

    // Auto-tag main section articles & headings if not explicitly tagged
    document.querySelectorAll('main section > div > article, main article.rounded-lg, main section > div > div > article').forEach(function (el, i) {
      el.classList.add('card-athletic');
      if (!el.hasAttribute('data-reveal')) {
        el.setAttribute('data-reveal', '');
        el.style.transitionDelay = ((i % 4) * 70) + 'ms';
      }
    });
    document.querySelectorAll('main section img').forEach(function (img) {
      if (img.id === 'hero-bg-img' || img.id === 'hero-img') return;
      if (img.classList.contains('absolute') && img.classList.contains('object-cover')) {
        img.classList.add('bg-scroll-glide');
        return;
      }
      if (img.parentElement && !img.parentElement.classList.contains('img-hover-shine')) {
        var cs = window.getComputedStyle(img.parentElement);
        if (cs.overflow === 'hidden' || img.parentElement.tagName === 'DIV') {
          img.parentElement.classList.add('img-hover-shine');
        }
      }
      img.classList.add('img-reveal', 'img-parallax-card');
    });
    document.querySelectorAll('main section h2, main section h1').forEach(function (h) {
      var wrap = h.closest('div.relative') || h;
      if (!wrap.hasAttribute('data-reveal')) {
        wrap.setAttribute('data-reveal', 'scale');
      }
    });

    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -30px 0px' });

    document.querySelectorAll('[data-reveal], img.img-reveal').forEach(function (el) {
      observer.observe(el);
    });
    updateImageParallax();
  }

  // ==================== SMOOTH COUNT-UP NUMBER ANIMATOR ====================
  function animateCounter(el) {
    if (el.getAttribute('data-counted') === '1') return;
    el.setAttribute('data-counted', '1');
    var target = parseFloat(el.getAttribute('data-count') || '0');
    var decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);
    var prefix = el.getAttribute('data-prefix') || '';
    var suffix = el.getAttribute('data-suffix') || '';
    var duration = 1400;
    var start = null;
    function step(ts) {
      if (!start) start = ts;
      var p = Math.min(1, (ts - start) / duration);
      var eased = 1 - Math.pow(1 - p, 3);
      var val = target * eased;
      var formatted = decimals > 0 ? val.toFixed(decimals) : Math.round(val).toString();
      el.textContent = prefix + formatted + suffix;
      if (p < 1) {
        requestAnimationFrame(step);
      } else {
        el.textContent = prefix + (decimals > 0 ? target.toFixed(decimals) : Math.round(target).toString()) + suffix;
      }
    }
    requestAnimationFrame(step);
  }

  var counters = document.querySelectorAll('[data-count]');
  if (counters.length) {
    if (prefersReduced || !('IntersectionObserver' in window)) {
      counters.forEach(function (el) {
        var prefix = el.getAttribute('data-prefix') || '';
        var suffix = el.getAttribute('data-suffix') || '';
        el.textContent = prefix + (el.getAttribute('data-count') || '0') + suffix;
      });
    } else {
      var counterIo = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting) {
            animateCounter(en.target);
            counterIo.unobserve(en.target);
          }
        });
      }, { threshold: 0.25 });
      counters.forEach(function (c) { counterIo.observe(c); });
    }
  }

  // Initialize crisp modern Lucide SVG icons
  if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }
})();
