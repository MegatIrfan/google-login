/**
 * Interaksi UI: Theme Toggle (Light/Dark), Tabs, dan Copy-to-Clipboard Toast
 */

(function () {
  // 1. Theme Toggle
  const themeBtn = document.getElementById('theme-toggle');
  const sunIcon = document.getElementById('icon-sun');
  const moonIcon = document.getElementById('icon-moon');

  function syncThemeIcons() {
    const isDark = document.documentElement.classList.contains('dark');
    if (sunIcon && moonIcon) {
      sunIcon.style.display = isDark ? 'block' : 'none';
      moonIcon.style.display = isDark ? 'none' : 'block';
    }
  }

  syncThemeIcons();

  if (themeBtn) {
    themeBtn.addEventListener('click', function () {
      const isDark = document.documentElement.classList.toggle('dark');
      try {
        localStorage.setItem('shadcn-theme', isDark ? 'dark' : 'light');
      } catch (_) {}
      syncThemeIcons();
    });
  }

  // 2. Tabs
  document.querySelectorAll('[data-tabs]').forEach(function (tabRoot) {
    const triggers = tabRoot.querySelectorAll('[data-tab-target]');
    const panels = tabRoot.querySelectorAll('[data-tab-panel]');

    triggers.forEach(function (trigger) {
      trigger.addEventListener('click', function () {
        const target = trigger.getAttribute('data-tab-target');
        triggers.forEach(function (t) {
          t.classList.toggle('active', t === trigger);
        });
        panels.forEach(function (p) {
          p.classList.toggle('active', p.getAttribute('data-tab-panel') === target);
        });
      });
    });
  });

  // 3. Copy to clipboard + Toast
  let toastTimer = null;
  function showToast(message) {
    let toast = document.getElementById('app-toast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'app-toast';
      toast.className = 'toast';
      document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      toast.classList.remove('show');
    }, 2200);
  }

  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const text = btn.getAttribute('data-copy') || '';
      const label = btn.getAttribute('data-copy-label') || 'Disalin ke papan keratan';
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () {
          showToast(label);
        });
      } else {
        const area = document.createElement('textarea');
        area.value = text;
        document.body.appendChild(area);
        area.select();
        document.execCommand('copy');
        document.body.removeChild(area);
        showToast(label);
      }
    });
  });
})();
