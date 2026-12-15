<?php
/**
 * Sistem Sokongan Dwibahasa (Bahasa Melayu & English)
 *
 * Menyimpan pilihan bahasa dalam Session & Cookie (30 hari).
 * Tukar bahasa melalui parameter ?lang=ms atau ?lang=en.
 */

declare(strict_types=1);

/**
 * Dapatkan bahasa aktif ('ms' atau 'en') dan simpan dalam cookie (stateless untuk Vercel & XAMPP).
 */
function getCurrentLang(): string
{
    static $cachedLang = null;
    if ($cachedLang !== null) {
        return $cachedLang;
    }

    $supported = ['ms', 'en'];

    if (isset($_GET['lang']) && in_array($_GET['lang'], $supported, true)) {
        $lang = (string) $_GET['lang'];
        $cachedLang = $lang;
        if (!headers_sent()) {
            setcookie('app_lang', $lang, [
                'expires'  => time() + (86400 * 30),
                'path'     => '/',
                'secure'   => isHttpsRequest(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        $_COOKIE['app_lang'] = $lang;
        return $lang;
    }

    if (isset($_COOKIE['app_lang']) && in_array($_COOKIE['app_lang'], $supported, true)) {
        $cachedLang = (string) $_COOKIE['app_lang'];
        return $cachedLang;
    }

    $cachedLang = 'ms';
    return $cachedLang;
}

/**
 * Bina URL untuk menukar bahasa sambil mengekalkan laluan & parameter sedia ada.
 */
function langSwitchUrl(string $targetLang): string
{
    $params = $_GET;
    $params['lang'] = $targetLang;

    $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $script  = is_string($reqPath) && $reqPath !== '' && $reqPath !== '/'
        ? basename($reqPath)
        : 'index.php';

    return $script . '?' . http_build_query($params);
}

/**
 * Kamus terjemahan Bahasa Melayu (ms) & English (en).
 */
function getTranslations(): array
{
    return [
        'ms' => [
            // Global & Navbar
            'page_title_login'     => 'Log Masuk',
            'page_title_profile'   => 'Profil',
            'status_oauth_active'  => 'Google OAuth Aktif',
            'status_setup_needed'  => 'Perlu Setup .env',
            'nav_my_profile'       => 'Profil Saya',
            'nav_sign_out'         => 'Log Keluar',
            'theme_toggle_label'   => 'Tukar tema gelap/cerah',
            'theme_toggle_title'   => 'Tukar tema',
            'btn_copy'             => 'Salin',
            'copied_default'       => 'Disalin ke papan keratan',

            // Login Card
            'login_title'          => 'Selamat kembali',
            'login_desc'           => 'Log masuk dengan akaun Google untuk memaparkan nama, gambar profil, dan maklumat akaun anda.',
            'logged_out_title'     => 'Berjaya log keluar',
            'logged_out_desc'      => 'Sesi anda telah dipadam dengan selamat.',
            'btn_google'           => 'Teruskan dengan Google',
            'divider_or_preview'   => 'Atau preview tanpa setup',
            'btn_demo_mode'        => 'Cuba Demo Mode',
            'scope_requested'      => 'Scope diminta:',

            // Error Messages
            'err_not_configured_title' => 'Google OAuth belum dikonfigurasi',
            'err_not_configured_desc'  => 'Sila cipta fail .env dan masukkan GOOGLE_CLIENT_ID & GOOGLE_CLIENT_SECRET terlebih dahulu, atau klik "Cuba Demo Mode" untuk preview UI profil.',
            'err_google_denied_title'  => 'Log masuk dibatalkan',
            'err_google_denied_desc'   => 'Anda membatalkan permintaan kebenaran Google OAuth.',
            'err_missing_params_title' => 'Parameter callback tidak lengkap',
            'err_missing_params_desc'  => 'Sila mulakan proses log masuk dari butang "Teruskan dengan Google".',
            'err_invalid_state_title'  => 'Pengesahan CSRF gagal',
            'err_invalid_state_desc'   => 'Token keselamatan state tidak sepadan atau telah tamat tempoh. Sila cuba log masuk semula.',
            'err_ssl_cert_title'       => 'Ralat Sijil SSL cURL pada XAMPP',
            'err_ssl_cert_desc'        => 'PHP cURL tidak menemui fail cacert.pem. Muat turun cacert.pem dari curl.se dan tetapkan curl.cainfo dalam C:\\xampp\\php\\php.ini, kemudian restart Apache.',
            'err_curl_error_title'     => 'Ralat sambungan ke Google API',
            'err_curl_error_desc'      => 'Gagal menghubungi pelayan Google OAuth.',
            'err_token_exchange_title' => 'Gagal menukar Authorization Code',
            'err_token_exchange_desc'  => 'Semak Client Secret dan Authorized Redirect URI anda di Google Cloud Console.',
            'err_profile_fetch_title'  => 'Gagal membaca profil Google',
            'err_profile_fetch_desc'   => 'Access token diterima tetapi maklumat profil tidak dapat diambil.',

            // Guide & OAuth Flow Card
            'guide_title'          => 'Panduan & Cara Kerja Login with Google',
            'guide_desc'           => 'Rujukan pantas untuk setup Google Cloud Console dan penerangan aliran OAuth 2.0.',
            'tab_setup'            => 'Setup Google Cloud',
            'tab_flow'             => 'Aliran OAuth 2.0',

            'setup_step_1_title'   => 'Buka Google Cloud Console',
            'setup_step_1_body'    => 'pergi ke',
            'setup_step_1_tail'    => 'dan cipta projek baru (jika belum ada).',
            'setup_step_2_title'   => 'Konfigurasi OAuth Consent Screen',
            'setup_step_2_body'    => 'pilih <em>External</em>, isi nama aplikasi &amp; emel sokongan, kemudian tambah emel Google anda di bahagian <em>Test users</em>.',
            'setup_step_3_title'   => 'Cipta OAuth 2.0 Client ID',
            'setup_step_3_body'    => 'klik <em>Create Credentials &rarr; OAuth client ID &rarr; Web application</em>, dan masukkan URL di bawah:',
            'setup_origin_label'   => 'Authorized JavaScript origins',
            'setup_redirect_label' => 'Authorized redirect URIs',
            'copied_origin'        => 'Origin URL disalin',
            'copied_redirect'      => 'Redirect URI disalin',
            'setup_step_4_title'   => 'Simpan dalam fail',
            'setup_step_4_body'    => 'salin <code class="font-mono">.env.example</code> kepada <code class="font-mono">.env</code> di dalam folder projek ini dan tampal kredensial anda:',

            'flow_step_1_badge'    => 'Langkah 1',
            'flow_step_1_title'    => 'Redirect ke Google',
            'flow_step_1_desc'     => '<code class="font-mono">auth.php</code> jana token CSRF <code class="font-mono">state</code> dan hantar pengguna ke skrin log masuk Google.',
            'flow_step_2_badge'    => 'Langkah 2',
            'flow_step_2_title'    => 'Pengguna Benarkan',
            'flow_step_2_desc'     => 'Pengguna pilih akaun Google. Google redirect semula ke <code class="font-mono">callback.php</code> bersama <code class="font-mono">code</code>.',
            'flow_step_3_badge'    => 'Langkah 3',
            'flow_step_3_title'    => 'Tukar Access Token',
            'flow_step_3_desc'     => 'Pelayan PHP sahkan <code class="font-mono">state</code> dan tukar <code class="font-mono">code</code> kepada <code class="font-mono">access_token</code> secara selamat (server-to-server).',
            'flow_step_4_badge'    => 'Langkah 4',
            'flow_step_4_title'    => 'Papar Profil',
            'flow_step_4_desc'     => 'Ambil nama, gambar &amp; emel dari Google UserInfo API, simpan dalam session, dan papar di <code class="font-mono">profile.php</code>.',

            // Profile Page
            'demo_banner_title'    => 'Anda sedang melihat Demo Mode',
            'demo_banner_desc'     => 'Data profil di bawah ialah contoh simulasi. Masukkan kredensial dalam <code class="font-mono">.env</code> untuk log masuk dengan akaun Google sebenar.',
            'btn_view_setup'       => 'Lihat Panduan Setup',
            'badge_verified'       => 'Disahkan',
            'badge_unverified'     => 'Belum Disahkan',
            'badge_google_oauth'   => 'Google OAuth 2.0',
            'badge_demo_mode'      => 'Demo Mode',

            'profile_section_title' => 'Maklumat Profil Google',
            'profile_section_desc'  => 'Data akaun yang diterima daripada Google OpenID Connect UserInfo API.',
            'field_full_name'       => 'Nama Penuh (name)',
            'field_email'           => 'Alamat Emel (email)',
            'field_given_name'      => 'Nama Pertama (given_name)',
            'field_family_name'     => 'Nama Akhir (family_name)',
            'field_sub'             => 'Google Subject ID (sub)',
            'field_locale'          => 'Bahasa / Locale (locale)',
            'field_hd'              => 'Domain Workspace (hd)',
            'field_hd_personal'     => 'Akaun Google Peribadi',
            'field_logged_in_at'    => 'Masa Log Masuk',
            'copied_sub'            => 'Google ID disalin',

            'json_section_title'    => 'Raw Google UserInfo Payload',
            'json_section_desc'     => 'Contoh respons JSON sebenar daripada endpoint <code class="font-mono">oauth2/v3/userinfo</code>.',
            'btn_copy_json'         => 'Salin JSON',
            'copied_json'           => 'Payload JSON disalin',
        ],

        'en' => [
            // Global & Navbar
            'page_title_login'     => 'Sign In',
            'page_title_profile'   => 'Profile',
            'status_oauth_active'  => 'Google OAuth Active',
            'status_setup_needed'  => '.env Setup Required',
            'nav_my_profile'       => 'My Profile',
            'nav_sign_out'         => 'Sign Out',
            'theme_toggle_label'   => 'Toggle light/dark theme',
            'theme_toggle_title'   => 'Toggle theme',
            'btn_copy'             => 'Copy',
            'copied_default'       => 'Copied to clipboard',

            // Login Card
            'login_title'          => 'Welcome back',
            'login_desc'           => 'Sign in with your Google account to display your name, profile photo, and account details.',
            'logged_out_title'     => 'Signed out successfully',
            'logged_out_desc'      => 'Your session has been cleared safely.',
            'btn_google'           => 'Continue with Google',
            'divider_or_preview'   => 'Or preview without setup',
            'btn_demo_mode'        => 'Try Demo Mode',
            'scope_requested'      => 'Requested scopes:',

            // Error Messages
            'err_not_configured_title' => 'Google OAuth is not configured yet',
            'err_not_configured_desc'  => 'Create a .env file with your GOOGLE_CLIENT_ID & GOOGLE_CLIENT_SECRET first, or click "Try Demo Mode" to preview the profile UI.',
            'err_google_denied_title'  => 'Sign in cancelled',
            'err_google_denied_desc'   => 'You cancelled the Google OAuth consent request.',
            'err_missing_params_title' => 'Incomplete callback parameters',
            'err_missing_params_desc'  => 'Please start the sign-in flow from the "Continue with Google" button.',
            'err_invalid_state_title'  => 'CSRF verification failed',
            'err_invalid_state_desc'   => 'The security state token did not match or expired. Please try signing in again.',
            'err_ssl_cert_title'       => 'XAMPP cURL SSL Certificate Error',
            'err_ssl_cert_desc'        => 'PHP cURL could not find cacert.pem. Download cacert.pem from curl.se and set curl.cainfo in C:\\xampp\\php\\php.ini, then restart Apache.',
            'err_curl_error_title'     => 'Google API connection error',
            'err_curl_error_desc'      => 'Failed to reach the Google OAuth server.',
            'err_token_exchange_title' => 'Failed to exchange Authorization Code',
            'err_token_exchange_desc'  => 'Double-check your Client Secret and Authorized Redirect URI in Google Cloud Console.',
            'err_profile_fetch_title'  => 'Failed to fetch Google profile',
            'err_profile_fetch_desc'   => 'Access token was received, but user profile details could not be loaded.',

            // Guide & OAuth Flow Card
            'guide_title'          => 'Guide & How Login with Google Works',
            'guide_desc'           => 'Quick reference for setting up Google Cloud Console and understanding the OAuth 2.0 flow.',
            'tab_setup'            => 'Google Cloud Setup',
            'tab_flow'             => 'OAuth 2.0 Flow',

            'setup_step_1_title'   => 'Open Google Cloud Console',
            'setup_step_1_body'    => 'go to',
            'setup_step_1_tail'    => 'and create a new project (if you do not have one yet).',
            'setup_step_2_title'   => 'Configure OAuth Consent Screen',
            'setup_step_2_body'    => 'choose <em>External</em>, fill in your app name &amp; support email, then add your Google email under <em>Test users</em>.',
            'setup_step_3_title'   => 'Create OAuth 2.0 Client ID',
            'setup_step_3_body'    => 'click <em>Create Credentials &rarr; OAuth client ID &rarr; Web application</em>, and enter the URLs below:',
            'setup_origin_label'   => 'Authorized JavaScript origins',
            'setup_redirect_label' => 'Authorized redirect URIs',
            'copied_origin'        => 'Origin URL copied',
            'copied_redirect'      => 'Redirect URI copied',
            'setup_step_4_title'   => 'Save credentials in',
            'setup_step_4_body'    => 'copy <code class="font-mono">.env.example</code> to <code class="font-mono">.env</code> inside this project folder and paste your credentials:',

            'flow_step_1_badge'    => 'Step 1',
            'flow_step_1_title'    => 'Redirect to Google',
            'flow_step_1_desc'     => '<code class="font-mono">auth.php</code> generates a CSRF <code class="font-mono">state</code> token and sends the user to Google Sign-In.',
            'flow_step_2_badge'    => 'Step 2',
            'flow_step_2_title'    => 'User Consents',
            'flow_step_2_desc'     => 'The user picks a Google account. Google redirects back to <code class="font-mono">callback.php</code> with an auth <code class="font-mono">code</code>.',
            'flow_step_3_badge'    => 'Step 3',
            'flow_step_3_title'    => 'Exchange Token',
            'flow_step_3_desc'     => 'The PHP backend verifies <code class="font-mono">state</code> and securely exchanges <code class="font-mono">code</code> for an <code class="font-mono">access_token</code> server-to-server.',
            'flow_step_4_badge'    => 'Step 4',
            'flow_step_4_title'    => 'Display Profile',
            'flow_step_4_desc'     => 'Fetches name, photo &amp; email from the Google UserInfo API, stores them in session, and renders <code class="font-mono">profile.php</code>.',

            // Profile Page
            'demo_banner_title'    => 'You are viewing Demo Mode',
            'demo_banner_desc'     => 'The profile below uses sample data. Add your credentials to <code class="font-mono">.env</code> to sign in with a real Google account.',
            'btn_view_setup'       => 'View Setup Guide',
            'badge_verified'       => 'Verified',
            'badge_unverified'     => 'Unverified',
            'badge_google_oauth'   => 'Google OAuth 2.0',
            'badge_demo_mode'      => 'Demo Mode',

            'profile_section_title' => 'Google Profile Details',
            'profile_section_desc'  => 'Account data returned by the Google OpenID Connect UserInfo API.',
            'field_full_name'       => 'Full Name (name)',
            'field_email'           => 'Email Address (email)',
            'field_given_name'      => 'First Name (given_name)',
            'field_family_name'     => 'Last Name (family_name)',
            'field_sub'             => 'Google Subject ID (sub)',
            'field_locale'          => 'Language / Locale (locale)',
            'field_hd'              => 'Workspace Domain (hd)',
            'field_hd_personal'     => 'Personal Google Account',
            'field_logged_in_at'    => 'Signed In At',
            'copied_sub'            => 'Google ID copied',

            'json_section_title'    => 'Raw Google UserInfo Payload',
            'json_section_desc'     => 'Actual JSON response returned from the <code class="font-mono">oauth2/v3/userinfo</code> endpoint.',
            'btn_copy_json'         => 'Copy JSON',
            'copied_json'           => 'JSON payload copied',
        ],
    ];
}

/**
 * Dapatkan teks terjemahan mengikut kunci dan bahasa aktif.
 */
function t(string $key, ?string $lang = null): string
{
    static $translations = null;
    if ($translations === null) {
        $translations = getTranslations();
    }

    $activeLang = $lang ?? getCurrentLang();
    return $translations[$activeLang][$key]
        ?? $translations['ms'][$key]
        ?? $key;
}
