<?php
/* Endpoint: GET /out/{id} — v4.82.0 Hari 82 (analitik klik WA, self-host)
   Mencatat klik (id saja, tanpa IP) lalu 302 ke WhatsApp dgn pesan yang sama. */
$id = (int)($m[1] ?? 0);
$x = null;
foreach ($GLOBALS['INDEX'] as $y) if ((int)$y['id'] === $id) { $x = $y; break; }
if (!$x) { http_response_code(404); require SP_BASE_DIR . '/pages/404.php'; return; }
sp_track_click($id);
$src = (string)($_GET['src'] ?? null);
if ($src !== '' && (!str_starts_with($src, '/') || str_starts_with($src, '//'))) $src = null; /* v4.85.0: hanya path internal */
header('Location: ' . wa_link($x, $src !== '' ? $src : null), true, 302);
exit;
