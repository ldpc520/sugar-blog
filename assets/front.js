(function () {
  'use strict';

  /* 主题切换 */
  var root = document.documentElement;
  var saved = localStorage.getItem('blog-theme');
  if (saved) root.setAttribute('data-theme', saved);
  document.getElementById('theme-toggle')?.addEventListener('click', function () {
    var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    localStorage.setItem('blog-theme', next);
    // 通知 Giscus 换肤
    try {
      var iframe = document.querySelector('iframe.giscus-frame');
      if (iframe) iframe.contentWindow.postMessage({ giscus: { setConfig: { theme: next === 'dark' ? 'dark' : 'light' } } }, 'https://giscus.app');
    } catch (e) {}
  });

  /* 导航栏：页面顶部时透明，滚动后浮现背景（对齐 sugarat 主题行为） */
  var header = document.querySelector('.site-header');
  if (header) {
    var onScrollHeader = function () {
      header.classList.toggle('at-top', window.scrollY < 10);
    };
    window.addEventListener('scroll', onScrollHeader, { passive: true });
    onScrollHeader();
  }

  /* Ctrl / Cmd + K 打开搜索 */
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      var link = document.querySelector('.nav-search');
      if (link) { e.preventDefault(); window.location.href = link.href; }
    }
  });

  /* 移动端菜单 */
  document.getElementById('menu-toggle')?.addEventListener('click', function () {
    document.getElementById('main-nav')?.classList.toggle('open');
  });

  /* 导航下拉：移动端点击展开，桌面端 hover 由 CSS 处理 */
  document.querySelectorAll('.nav-dropdown > .nav-link').forEach(function (link) {
    link.addEventListener('click', function (e) {
      if (window.innerWidth > 900 || link.getAttribute('href') !== '#') return;
      e.preventDefault();
      link.parentElement.classList.toggle('open');
    });
  });

  /* 首页轮播语 */
  var inspiring = document.querySelector('.hero-inspiring[data-texts]');
  if (inspiring) {
    try {
      var texts = JSON.parse(inspiring.dataset.texts || '[]');
      var timeout = parseInt(inspiring.dataset.timeout, 10) || 0;
      var target = document.getElementById('inspiring-text');
      if (texts.length > 1 && target && timeout > 0) {
        var idx = 0;
        setInterval(function () {
          target.style.opacity = 0;
          setTimeout(function () {
            idx = (idx + 1) % texts.length;
            target.textContent = texts[idx];
            target.style.opacity = 1;
          }, 320);
        }, timeout);
        target.style.transition = 'opacity .32s';
      }
    } catch (e) {}
  }

  /* 公告关闭 */
  var ann = document.getElementById('announcement');
  if (ann) {
    var key = 'blog-ann-' + ann.dataset.key;
    if (localStorage.getItem(key)) {
      ann.remove();
    } else {
      var close = document.getElementById('ann-close');
      var dismiss = function () { localStorage.setItem(key, '1'); ann.remove(); };
      close?.addEventListener('click', dismiss);
      var duration = parseInt(ann.dataset.duration, 10) || 0;
      if (duration > 0) setTimeout(dismiss, duration);
    }
  }

  /* 目录滚动高亮 + 左侧滑动指示器 */
  var links = Array.prototype.slice.call(document.querySelectorAll('.toc-link'));
  if (links.length) {
    var marker = document.querySelector('.toc-marker');
    var sections = links.map(function (a) { return document.getElementById(a.dataset.target); }).filter(Boolean);
    var onScroll = function () {
      var current = null;
      var line = window.scrollY + 120;
      sections.forEach(function (sec) { if (sec.offsetTop <= line) current = sec.id; });
      var matched = false;
      links.forEach(function (a) {
        var isActive = a.dataset.target === current;
        a.classList.toggle('active', isActive);
        if (isActive && marker) {
          marker.style.top = (a.offsetTop + 4) + 'px';
          matched = true;
        }
      });
      if (marker) marker.style.opacity = matched ? '1' : '0';
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* 图片点击放大 */
  document.addEventListener('click', function (e) {
    var img = e.target;
    if (img.tagName === 'IMG' && img.closest('.markdown-body')) {
      var overlay = document.createElement('div');
      overlay.style.cssText = 'position:fixed;inset:0;z-index:999;background:rgba(0,0,0,.88);display:flex;align-items:center;justify-content:center;cursor:zoom-out;padding:30px';
      var big = document.createElement('img');
      big.src = img.src;
      big.style.cssText = 'max-width:100%;max-height:100%;object-fit:contain;border-radius:6px';
      overlay.appendChild(big);
      overlay.addEventListener('click', function () { overlay.remove(); });
      document.body.appendChild(overlay);
    }
  });

  /* 代码块一键复制 */
  function fallbackCopy(text) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.cssText = 'position:fixed;left:-9999px;top:0';
    document.body.appendChild(ta);
    ta.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) {}
    document.body.removeChild(ta);
    return ok;
  }
  document.querySelectorAll('.copy-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var wrap = btn.closest('.code-wrap');
      var code = wrap && wrap.querySelector('code');
      if (!code) return;
      var text = code.textContent;
      var done = function () {
        btn.textContent = '已复制';
        btn.classList.add('copied');
        setTimeout(function () { btn.textContent = '复制'; btn.classList.remove('copied'); }, 1800);
      };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done, function () { if (fallbackCopy(text)) done(); });
      } else if (fallbackCopy(text)) {
        done();
      }
    });
  });
})();
