<?php
/* Halaman: Offline (/offline) — v4.59.0 Hari 59
   Fallback service worker saat jaringan hilang. Statis, ringkas, berbranding. */
$page = [
    'title' => 'Offline — SEMESTA PERDANA', 'desc' => 'Koneksi internet terputus.',
    'path' => '/offline', 'nav' => '', 'body_class' => 'page-offline', 'noindex' => true,
];
layout_header($page);
?>
<div class="container" style="padding-top:60px;text-align:center">
  <div class="reveal" style="max-width:520px;margin:0 auto">
    <div style="font-size:3rem;line-height:1">📡</div>
    <h1 style="margin-top:14px">Kamu sedang offline</h1>
    <p class="m-note" style="margin-top:10px">Koneksi internet terputus. Halaman yang pernah kamu buka tetap bisa dilihat dari cache — coba muat ulang saat jaringan kembali.</p>
    <div class="load-wrap" style="margin-top:18px"><a class="btn btn-gold" href="/">Coba Beranda →</a></div>
  </div>
</div>
<?php layout_footer($page); ?>
