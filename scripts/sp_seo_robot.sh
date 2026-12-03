#!/bin/sh
# SEMESTA PERDANA — ROBOT SEO mingguan (v11.5.0)
# ---------------------------------------------------------------
# Apa : kirim URL baru/berubah ke jaringan IndexNow (Bing, Seznam,
#       Yandex, Naver, Yep) SETELAH pembaruan data mingguan, lalu catat
#       ke data/tmp/seo-robot.log (juga tampil di /admin → ROBOT SEO).
# Kenapa: kunci IndexNow sudah terpasang sejak v7 — robot ini adalah
#       pengirimnya. Google tidak ikut IndexNow: ia menarik via sitemap
#       lastmod (dinamis) + Search Console — dua-duanya sudah aktif.
#
# PASANG DI CPANEL (sekali, 1 menit) — jadwalkan SETELAH cron backup/data:
#   cPanel → Terminal / Cron Jobs → tambahkan baris:
#   20 3 * * 2 /bin/php /home/semestaperdana/public_html/scripts/sp_seo_robot_run.php >> /home/semestaperdana/backup-sp/seo-robot.log 2>&1
#   (Selasa 03.20 waktu server — setelah backup Senin 03.00; ganti path
#    php bila perlu: `which php` di Terminal cPanel)
#
# CATATAN: runner punya jeda minimal 6 jam antar kirim (lihat
# sp_seo_robot_run) — cron lebih rapat pun aman, hanya dilewati.

set -eu
PHP_BIN="${SP_PHP:-php}"
RUNNER="$(dirname "$0")/sp_seo_robot_run.php"
exec "$PHP_BIN" "$RUNNER" --force
