<?php
/**
 * SEMESTA PERDANA — i18n: pilih bahasa dari ?lang= / cookie / default.
 * Nama bahasa (endonym) tidak diterjemahkan.
 */
function sp_lang_names() {
    return [
        'id' => 'Bahasa Indonesia',
        'en' => 'English',
        'zh' => '中文',
        'ja' => '日本語',
        'ko' => '한국어',
        'ms' => 'Bahasa Melayu',
        'ar' => 'العربية',
        'hi' => 'हिन्दी',
        'es' => 'Español',
        'th' => 'ไทย',
    ];
}
function i18n_init($CFG) {
    $enabled = $CFG['langs_enabled'];
    $code = $CFG['default_lang'];
    if (isset($_GET['lang']) && in_array($_GET['lang'], $enabled, true)) {
        $code = $_GET['lang'];
        if (!headers_sent()) {
            setcookie('sp_lang', $code, time() + 86400 * 30, $GLOBALS['BASE_COOKIE'] ?? '/');
        }
    } elseif (isset($_COOKIE['sp_lang']) && in_array($_COOKIE['sp_lang'], $enabled, true)) {
        $code = $_COOKIE['sp_lang'];
    }
    $file = SP_BASE_DIR . '/lang/' . $code . '.php';
    $data = is_file($file) ? require $file : require SP_BASE_DIR . '/lang/id.php';
    return ['code' => $code, 'data' => $data];
}
