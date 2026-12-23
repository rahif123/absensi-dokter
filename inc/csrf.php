<?php
function tokenCsrf() {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function inputCsrf() {
    return '<input type="hidden" name="csrf" value="' . tokenCsrf() . '">';
}

function wajibCsrf() {
    if (!hash_equals(tokenCsrf(), isian($_POST, 'csrf'))) {
        tolak(403, 'Sesi sudah berakhir. Muat ulang halaman lalu coba lagi.');
    }
}
