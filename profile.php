<?php
/**
 * Halaman Profil Pengguna (Selepas Log Masuk Google)
 * Memaparkan gambar profil, nama, emel, status pengesahan, Google ID, dan payload JSON.
 * Reka bentuk: shadcn/ui (Zinc) + Font Geist + Dwibahasa (BM / EN)
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

startSecureSession();
$lang = getCurrentLang();

if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];

$name          = (string) ($user['name'] ?? 'Google User');
$givenName     = (string) ($user['given_name'] ?? '-');
$familyName    = (string) ($user['family_name'] ?? '-');
$email         = (string) ($user['email'] ?? '-');
$emailVerified = (bool) ($user['email_verified'] ?? false);
$picture       = (string) ($user['picture'] ?? '');
$sub           = (string) ($user['sub'] ?? '-');
$locale        = (string) ($user['locale'] ?? '-');
$hd            = (string) ($user['hd'] ?? '');
$loginMode     = (string) ($user['login_mode'] ?? 'google');
$loggedInAt    = (string) ($user['logged_in_at'] ?? '-');
$rawPayload    = $user['raw_payload'] ?? $user;

// Jana huruf awal (initials) untuk fallback avatar
$nameParts = preg_split('/\s+/', trim($name)) ?: [];
$initials  = '';
foreach (array_slice($nameParts, 0, 2) as $part) {
    if ($part !== '') {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
}
if ($initials === '') {
    $initials = 'U';
}

$prettyJson = json_encode($rawPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(t('page_title_profile', $lang)) ?> — <?= e($name) ?> · <?= e(APP_NAME) ?></title>

  <!-- Geist & Geist Mono Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@400;500&family=Geist:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Prevent theme flash -->
  <script>
    (function () {
      try {
        var saved = localStorage.getItem('shadcn-theme');
        if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
          document.documentElement.classList.add('dark');
        }
      } catch (_) {}
    })();
  </script>

  <link rel="stylesheet" href="assets/shadcn.css">
</head>
<body class="bg-grid-subtle">

  <!-- Top Navigation -->
  <header class="navbar">
    <div class="container-app navbar-inner">
      <a href="profile.php" style="display:flex;align-items:center;gap:0.625rem;text-decoration:none;color:inherit;">
        <div style="width:1.75rem;height:1.75rem;border-radius:0.45rem;background:hsl(var(--primary));color:hsl(var(--primary-foreground));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.8125rem;">
          G
        </div>
        <span style="font-weight:600;letter-spacing:-0.02em;"><?= e(APP_NAME) ?></span>
      </a>

      <div style="display:flex;align-items:center;gap:0.625rem;">
        <div style="display:flex;align-items:center;gap:0.5rem;">
          <div class="avatar" style="width:1.75rem;height:1.75rem;font-size:0.75rem;">
            <?php if ($picture !== ''): ?>
              <img src="<?= e($picture) ?>" alt="<?= e($name) ?>" referrerpolicy="no-referrer" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
              <span style="display:none;align-items:center;justify-content:center;width:100%;height:100%;"><?= e($initials) ?></span>
            <?php else: ?>
              <span><?= e($initials) ?></span>
            <?php endif; ?>
          </div>
          <span style="font-size:0.8125rem;font-weight:500;"><?= e($name) ?></span>
        </div>

        <!-- Language Switcher (BM / EN) -->
        <div class="lang-switch" role="group" aria-label="Language switcher">
          <a href="<?= e(langSwitchUrl('ms')) ?>" class="<?= $lang === 'ms' ? 'active' : '' ?>">BM</a>
          <a href="<?= e(langSwitchUrl('en')) ?>" class="<?= $lang === 'en' ? 'active' : '' ?>">EN</a>
        </div>

        <button id="theme-toggle" type="button" class="btn btn-ghost btn-icon" aria-label="<?= e(t('theme_toggle_label', $lang)) ?>" title="<?= e(t('theme_toggle_title', $lang)) ?>">
          <svg id="icon-sun" style="display:none;" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="4"></circle>
            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
          </svg>
          <svg id="icon-moon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
          </svg>
        </button>

        <a href="logout.php" class="btn btn-outline btn-sm"><?= e(t('nav_sign_out', $lang)) ?></a>
      </div>
    </div>
  </header>

  <!-- Main Content -->
  <main class="container-app" style="padding-top:2.25rem;padding-bottom:4rem;display:flex;flex-direction:column;gap:1.5rem;max-width:780px;">

    <?php if ($loginMode === 'demo'): ?>
      <div class="alert alert-warning" style="justify-content:space-between;align-items:center;flex-wrap:wrap;">
        <div style="display:flex;align-items:flex-start;gap:0.75rem;">
          <svg width="16" height="16" style="flex-shrink:0;margin-top:2px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="16" x2="12" y2="12"></line>
            <line x1="12" y1="8" x2="12.01" y2="8"></line>
          </svg>
          <div>
            <p class="alert-title"><?= e(t('demo_banner_title', $lang)) ?></p>
            <div style="color:hsl(var(--muted-foreground));"><?= t('demo_banner_desc', $lang) ?></div>
          </div>
        </div>
        <a href="index.php?view=setup" class="btn btn-outline btn-sm"><?= e(t('btn_view_setup', $lang)) ?></a>
      </div>
    <?php endif; ?>

    <!-- Profile Hero Card -->
    <section class="card">
      <div class="card-content" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1.5rem;">
        <div style="display:flex;align-items:center;gap:1.25rem;flex-wrap:wrap;">
          <div class="avatar" style="width:5.25rem;height:5.25rem;font-size:1.75rem;">
            <?php if ($picture !== ''): ?>
              <img src="<?= e($picture) ?>" alt="<?= e($name) ?>" referrerpolicy="no-referrer" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
              <span style="display:none;align-items:center;justify-content:center;width:100%;height:100%;"><?= e($initials) ?></span>
            <?php else: ?>
              <span><?= e($initials) ?></span>
            <?php endif; ?>
          </div>

          <div style="display:flex;flex-direction:column;gap:0.35rem;">
            <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
              <h1 style="margin:0;font-size:1.5rem;font-weight:600;letter-spacing:-0.025em;line-height:1.2;">
                <?= e($name) ?>
              </h1>
              <?php if ($emailVerified): ?>
                <span class="badge badge-success">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                  </svg>
                  <?= e(t('badge_verified', $lang)) ?>
                </span>
              <?php endif; ?>
            </div>

            <div style="font-size:0.9375rem;color:hsl(var(--muted-foreground));">
              <?= e($email) ?>
            </div>

            <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;margin-top:0.2rem;">
              <span class="badge badge-secondary">
                <?php if ($loginMode === 'google'): ?>
                  <span class="status-dot status-dot-green"></span>
                  <?= e(t('badge_google_oauth', $lang)) ?>
                <?php else: ?>
                  <span class="status-dot status-dot-amber"></span>
                  <?= e(t('badge_demo_mode', $lang)) ?>
                <?php endif; ?>
              </span>
              <span class="badge badge-outline font-mono">
                ID: <?= e(mb_strlen($sub) > 14 ? mb_substr($sub, 0, 14) . '…' : $sub) ?>
              </span>
            </div>
          </div>
        </div>

        <div style="display:flex;align-items:center;gap:0.5rem;">
          <a href="logout.php" class="btn btn-destructive-outline btn-sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
              <polyline points="16 17 21 12 16 7"></polyline>
              <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
            <?= e(t('nav_sign_out', $lang)) ?>
          </a>
        </div>
      </div>
    </section>

    <!-- Account Details Grid Card -->
    <section class="card">
      <div class="card-header">
        <h2 class="card-title"><?= e(t('profile_section_title', $lang)) ?></h2>
        <p class="card-description"><?= e(t('profile_section_desc', $lang)) ?></p>
      </div>
      <div class="card-content">
        <div class="grid-2">
          <div class="field-item">
            <div class="field-label"><?= e(t('field_full_name', $lang)) ?></div>
            <div class="field-value"><?= e($name) ?></div>
          </div>

          <div class="field-item">
            <div class="field-label"><?= e(t('field_email', $lang)) ?></div>
            <div class="field-value" style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
              <span><?= e($email) ?></span>
              <span class="badge <?= $emailVerified ? 'badge-success' : 'badge-secondary' ?>">
                <?= e($emailVerified ? t('badge_verified', $lang) : t('badge_unverified', $lang)) ?>
              </span>
            </div>
          </div>

          <div class="field-item">
            <div class="field-label"><?= e(t('field_given_name', $lang)) ?></div>
            <div class="field-value"><?= e($givenName !== '' ? $givenName : '-') ?></div>
          </div>

          <div class="field-item">
            <div class="field-label"><?= e(t('field_family_name', $lang)) ?></div>
            <div class="field-value"><?= e($familyName !== '' ? $familyName : '-') ?></div>
          </div>

          <div class="field-item">
            <div class="field-label"><?= e(t('field_sub', $lang)) ?></div>
            <div class="field-value" style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
              <code class="font-mono" style="font-size:0.8125rem;"><?= e($sub) ?></code>
              <button type="button" class="btn btn-outline btn-sm" data-copy="<?= e($sub) ?>" data-copy-label="<?= e(t('copied_sub', $lang)) ?>"><?= e(t('btn_copy', $lang)) ?></button>
            </div>
          </div>

          <div class="field-item">
            <div class="field-label"><?= e(t('field_locale', $lang)) ?></div>
            <div class="field-value font-mono"><?= e($locale !== '' ? $locale : '-') ?></div>
          </div>

          <div class="field-item">
            <div class="field-label"><?= e(t('field_hd', $lang)) ?></div>
            <div class="field-value"><?= e($hd !== '' ? $hd : t('field_hd_personal', $lang)) ?></div>
          </div>

          <div class="field-item">
            <div class="field-label"><?= e(t('field_logged_in_at', $lang)) ?></div>
            <div class="field-value font-mono"><?= e($loggedInAt) ?></div>
          </div>
        </div>
      </div>
    </section>

    <!-- Raw JSON Payload Card -->
    <section class="card">
      <div class="card-header" style="flex-direction:row;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;">
        <div>
          <h2 class="card-title"><?= e(t('json_section_title', $lang)) ?></h2>
          <p class="card-description"><?= t('json_section_desc', $lang) ?></p>
        </div>
        <button type="button" class="btn btn-outline btn-sm" data-copy="<?= e($prettyJson) ?>" data-copy-label="<?= e(t('copied_json', $lang)) ?>">
          <?= e(t('btn_copy_json', $lang)) ?>
        </button>
      </div>
      <div class="card-content">
        <pre class="code-block font-mono"><?= e($prettyJson) ?></pre>
      </div>
    </section>

  </main>

  <footer class="site-footer">
    <div class="container-app">
      Developed By <strong class="font-mono">./Irfan</strong>
    </div>
  </footer>

  <script src="assets/app.js"></script>
</body>
</html>
