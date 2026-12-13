<?php
/** Komponen tampilan halaman masuk / daftar / pemulihan (gaya PoliSoccer). */

function auth_open(string $badge, string $title, string $subtitle): void
{
    echo '<div class="auth-stage"><div class="auth-panel">';
    echo '<div class="text-center"><span class="auth-pill">' . e($badge) . '</span></div>';
    echo '<h1 class="auth-title">' . e($title) . '</h1>';
    echo '<p class="auth-sub">' . $subtitle . '</p>'; // $subtitle sudah di-escape oleh pemanggil
}

function auth_close(string $footerHtml): void
{
    echo '<div class="auth-foot">' . $footerHtml . '</div></div></div>';
}

function auth_stepper(array $labels, int $current): void
{
    echo '<div class="auth-steps" role="list">';
    foreach ($labels as $i => $label) {
        $n = $i + 1;
        $cls = $n < $current ? 'done' : ($n === $current ? 'now' : '');
        echo '<div class="auth-step ' . $cls . '" role="listitem"' . ($n === $current ? ' aria-current="step"' : '') . '><span class="bar"></span><span class="lbl">' . e($label) . '</span></div>';
    }
    echo '</div>';
}

function auth_error(?string $message): void
{
    if ($message) {
        echo '<div class="alert alert-danger auth-alert" role="alert"><i class="bi bi-exclamation-circle me-2"></i>' . e($message) . '</div>';
    }
}

function auth_wa_link(): string
{
    if (!defined('WA_HELP_NUMBER') || WA_HELP_NUMBER === '') return '';
    return '<a href="https://wa.me/' . e(WA_HELP_NUMBER) . '" target="_blank" rel="noopener"><i class="bi bi-chat-left-text me-1"></i>Bantuan WA</a>';
}
