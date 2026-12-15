<?php
/**
 * Halaman Log Masuk (Login with Google)
 * Reka bentuk: shadcn/ui (Zinc) + Font Geist + Dwibahasa (BM / EN)
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

$lang        = getCurrentLang();
$currentUser = getAuthenticatedUser();

// Jika pengguna sudah log masuk, terus ke halaman profil (kecuali jika buka ?view=setup)
if ($currentUser !== null && ($_GET['view'] ?? '') !== 'setup') {
    header('Location: profile.php');
    exit;
}

$configured = isGoogleConfigured();
$error      = $_GET['error'] ?? '';
$detail     = $_GET['detail'] ?? '';
$loggedOut  = isset($_GET['logged_out']);

$errorMessages = [
    'not_configured' => [
        'title' => t('err_not_configured_title', $lang),
        'desc'  => t('err_not_configured_desc', $lang),
    ],
    'google_denied' => [
        'title' => t('err_google_denied_title', $lang),
        'desc'  => t('err_google_denied_desc', $lang) . ($detail !== '' ? ' (' . $detail . ')' : ''),
    ],
    'missing_params' => [
        'title' => t('err_missing_params_title', $lang),
        'desc'  => t('err_missing_params_desc', $lang),
    ],
    'invalid_state' => [
        'title' => t('err_invalid_state_title', $lang),
        'desc'  => t('err_invalid_state_desc', $lang),
    ],
    'ssl_cert' => [
        'title' => t('err_ssl_cert_title', $lang),
        'desc'  => t('err_ssl_cert_desc', $lang),
    ],
    'curl_error' => [
        'title' => t('err_curl_error_title', $lang),
        'desc'  => $detail !== '' ? $detail : t('err_curl_error_desc', $lang),
    ],
    'token_exchange' => [
        'title' => t('err_token_exchange_title', $lang),
        'desc'  => $detail !== '' ? $detail : t('err_token_exchange_desc', $lang),
    ],
    'profile_fetch' => [
        'title' => t('err_profile_fetch_title', $lang),
        'desc'  => t('err_profile_fetch_desc', $lang),
    ],
];

$activeError = $errorMessages[$error] ?? null;
$originUrl   = (isHttpsRequest() ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? envValue('VERCEL_URL', 'localhost'));
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(t('page_title_login', $lang)) ?> — <?= e(APP_NAME) ?></title>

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
      <a href="index.php" style="display:flex;align-items:center;gap:0.625rem;text-decoration:none;color:inherit;">
        <div style="width:1.75rem;height:1.75rem;border-radius:0.45rem;background:hsl(var(--primary));color:hsl(var(--primary-foreground));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.8125rem;">
          G
        </div>
        <span style="font-weight:600;letter-spacing:-0.02em;"><?= e(APP_NAME) ?></span>
      </a>

      <div style="display:flex;align-items:center;gap:0.5rem;">
        <?php if ($configured): ?>
          <span class="badge badge-success">
            <span class="status-dot status-dot-green"></span>
            <?= e(t('status_oauth_active', $lang)) ?>
          </span>
        <?php else: ?>
          <span class="badge badge-warning">
            <span class="status-dot status-dot-amber"></span>
            <?= e(t('status_setup_needed', $lang)) ?>
          </span>
        <?php endif; ?>

        <?php if ($currentUser !== null): ?>
          <a href="profile.php" class="btn btn-outline btn-sm"><?= e(t('nav_my_profile', $lang)) ?></a>
        <?php endif; ?>

        <!-- Language Switcher (BM / EN) -->
        <div class="lang-switch" role="group" aria-label="Language switcher">
          <a href="<?= e(langSwitchUrl('ms')) ?>" class="<?= $lang === 'ms' ? 'active' : '' ?>">BM</a>
          <a href="<?= e(langSwitchUrl('en')) ?>" class="<?= $lang === 'en' ? 'active' : '' ?>">EN</a>
        </div>

        <button id="theme-toggle" type="button" class="btn btn-ghost btn-icon" aria-label="<?= e(t('theme_toggle_label', $lang)) ?>" title="<?= e(t('theme_toggle_title', $lang)) ?>">
          <!-- Sun -->
          <svg id="icon-sun" style="display:none;" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="4"></circle>
            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
          </svg>
          <!-- Moon -->
          <svg id="icon-moon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
          </svg>
        </button>
      </div>
    </div>
  </header>

  <!-- Main Content -->
  <main class="container-app" style="padding-top:3rem;padding-bottom:4rem;display:flex;flex-direction:column;align-items:center;gap:2rem;">

    <!-- Centered shadcn Auth Card -->
    <section class="card" style="width:100%;max-width:420px;">
      <div class="card-header" style="text-align:center;align-items:center;">
        <span class="badge badge-outline" style="margin-bottom:0.5rem;">
          OAuth 2.0 · OpenID Connect
        </span>
        <h1 class="card-title" style="font-size:1.5rem;"><?= e(t('login_title', $lang)) ?></h1>
        <p class="card-description">
          <?= e(t('login_desc', $lang)) ?>
        </p>
      </div>

      <div class="card-content">
        <?php if ($loggedOut): ?>
          <div class="alert alert-info" style="margin-bottom:1.25rem;">
            <svg width="16" height="16" style="flex-shrink:0;margin-top:2px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
              <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <div>
              <p class="alert-title"><?= e(t('logged_out_title', $lang)) ?></p>
              <div><?= e(t('logged_out_desc', $lang)) ?></div>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($activeError !== null): ?>
          <div class="alert alert-destructive" style="margin-bottom:1.25rem;">
            <svg width="16" height="16" style="flex-shrink:0;margin-top:2px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="8" x2="12" y2="12"></line>
              <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <div>
              <p class="alert-title"><?= e($activeError['title']) ?></p>
              <div><?= e($activeError['desc']) ?></div>
            </div>
          </div>
        <?php endif; ?>

        <!-- Continue with Google Button -->
        <a href="auth.php" class="btn btn-primary btn-full" style="height:2.75rem;">
          <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
            <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.565 24 12.255 24z"/>
            <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 0 0 0 10.76l3.98-3.09z"/>
            <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
          </svg>
          <span><?= e(t('btn_google', $lang)) ?></span>
        </a>

        <div class="divider-text">
          <span><?= e(t('divider_or_preview', $lang)) ?></span>
        </div>

        <!-- Demo Mode Button -->
        <a href="demo-login.php" class="btn btn-outline btn-full" style="height:2.5rem;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
            <circle cx="12" cy="12" r="3"></circle>
          </svg>
          <span><?= e(t('btn_demo_mode', $lang)) ?></span>
        </a>

        <p style="margin:1.25rem 0 0 0;text-align:center;font-size:0.75rem;color:hsl(var(--muted-foreground));line-height:1.5;">
          <?= e(t('scope_requested', $lang)) ?> <code class="font-mono">openid</code> · <code class="font-mono">email</code> · <code class="font-mono">profile</code>
        </p>
      </div>
    </section>

    <!-- Educational Setup & Architecture Guide Card -->
    <section class="card" style="width:100%;max-width:760px;" data-tabs>
      <div class="card-header" style="flex-direction:row;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem;">
        <div>
          <h2 class="card-title" style="font-size:1.0625rem;"><?= e(t('guide_title', $lang)) ?></h2>
          <p class="card-description"><?= e(t('guide_desc', $lang)) ?></p>
        </div>
        <div class="tabs-list" role="tablist">
          <button type="button" class="tab-trigger active" data-tab-target="setup"><?= e(t('tab_setup', $lang)) ?></button>
          <button type="button" class="tab-trigger" data-tab-target="flow"><?= e(t('tab_flow', $lang)) ?></button>
        </div>
      </div>

      <div class="card-content">
        <!-- Tab 1: Setup Guide -->
        <div class="tab-panel active" data-tab-panel="setup">
          <ol style="margin:0;padding-left:1.25rem;display:flex;flex-direction:column;gap:1rem;">
            <li>
              <strong><?= e(t('setup_step_1_title', $lang)) ?></strong> — <?= e(t('setup_step_1_body', $lang)) ?>
              <a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:underline;text-underline-offset:3px;">
                APIs &amp; Services &rarr; Credentials
              </a>
              <?= e(t('setup_step_1_tail', $lang)) ?>
            </li>
            <li>
              <strong><?= e(t('setup_step_2_title', $lang)) ?></strong> — <?= t('setup_step_2_body', $lang) ?>
            </li>
            <li>
              <strong><?= e(t('setup_step_3_title', $lang)) ?></strong> — <?= t('setup_step_3_body', $lang) ?>
              <div style="display:flex;flex-direction:column;gap:0.5rem;margin-top:0.625rem;">
                <div>
                  <div class="field-label"><?= e(t('setup_origin_label', $lang)) ?></div>
                  <div class="code-row">
                    <code class="font-mono"><?= e($originUrl) ?></code>
                    <button type="button" class="btn btn-outline btn-sm" data-copy="<?= e($originUrl) ?>" data-copy-label="<?= e(t('copied_origin', $lang)) ?>"><?= e(t('btn_copy', $lang)) ?></button>
                  </div>
                </div>
                <div>
                  <div class="field-label"><?= e(t('setup_redirect_label', $lang)) ?></div>
                  <div class="code-row">
                    <code class="font-mono"><?= e(GOOGLE_REDIRECT_URI) ?></code>
                    <button type="button" class="btn btn-outline btn-sm" data-copy="<?= e(GOOGLE_REDIRECT_URI) ?>" data-copy-label="<?= e(t('copied_redirect', $lang)) ?>"><?= e(t('btn_copy', $lang)) ?></button>
                  </div>
                </div>
              </div>
            </li>
            <li>
              <strong><?= e(t('setup_step_4_title', $lang)) ?> <code class="font-mono">.env</code></strong> — <?= t('setup_step_4_body', $lang) ?>
              <pre class="code-block font-mono" style="margin-top:0.5rem;">GOOGLE_CLIENT_ID=xxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-xxxxxxxxxxxx
GOOGLE_REDIRECT_URI=<?= e(GOOGLE_REDIRECT_URI) ?></pre>
            </li>
          </ol>
        </div>

        <!-- Tab 2: OAuth 2.0 Flow -->
        <div class="tab-panel" data-tab-panel="flow">
          <div class="grid-4">
            <div class="field-item">
              <span class="badge badge-secondary" style="margin-bottom:0.5rem;"><?= e(t('flow_step_1_badge', $lang)) ?></span>
              <div class="field-value" style="margin-bottom:0.25rem;"><?= e(t('flow_step_1_title', $lang)) ?></div>
              <div style="font-size:0.75rem;color:hsl(var(--muted-foreground));">
                <?= t('flow_step_1_desc', $lang) ?>
              </div>
            </div>
            <div class="field-item">
              <span class="badge badge-secondary" style="margin-bottom:0.5rem;"><?= e(t('flow_step_2_badge', $lang)) ?></span>
              <div class="field-value" style="margin-bottom:0.25rem;"><?= e(t('flow_step_2_title', $lang)) ?></div>
              <div style="font-size:0.75rem;color:hsl(var(--muted-foreground));">
                <?= t('flow_step_2_desc', $lang) ?>
              </div>
            </div>
            <div class="field-item">
              <span class="badge badge-secondary" style="margin-bottom:0.5rem;"><?= e(t('flow_step_3_badge', $lang)) ?></span>
              <div class="field-value" style="margin-bottom:0.25rem;"><?= e(t('flow_step_3_title', $lang)) ?></div>
              <div style="font-size:0.75rem;color:hsl(var(--muted-foreground));">
                <?= t('flow_step_3_desc', $lang) ?>
              </div>
            </div>
            <div class="field-item">
              <span class="badge badge-secondary" style="margin-bottom:0.5rem;"><?= e(t('flow_step_4_badge', $lang)) ?></span>
              <div class="field-value" style="margin-bottom:0.25rem;"><?= e(t('flow_step_4_title', $lang)) ?></div>
              <div style="font-size:0.75rem;color:hsl(var(--muted-foreground));">
                <?= t('flow_step_4_desc', $lang) ?>
              </div>
            </div>
          </div>
        </div>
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
