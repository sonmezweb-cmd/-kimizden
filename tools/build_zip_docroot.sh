#!/usr/bin/env bash
# Tek klasöre (ör. /home/KULLANICI/ikimizden.tr) açılan kurulum ZIP'i: dist/ikimizden-tek-klasor-<sürüm>.zip
#   kök: index.php, .htaccess, assets/, themes/  ·  uygulama/: app, vendor, storage, database, bin (dışarıya kapalı)
set -euo pipefail
cd "$(dirname "$0")/.."
VER=$(php -r "require 'app/bootstrap.php'; echo APP_VERSION;" 2>/dev/null || echo 1.0.0)
OUT=dist; mkdir -p "$OUT"; STAGE=$(mktemp -d); P="$STAGE/pkg"
mkdir -p "$P/uygulama"
cp -r public/. "$P/"
rm -f "$P/router.php" "$P/app-path.php"
find "$P/themes" -name '*.webm' -delete
cp -r app bin database vendor "$P/uygulama/"
mkdir -p "$P/uygulama/storage"/{logs,backups,uploads,cache,sessions}
for d in storage storage/uploads storage/logs storage/backups storage/cache storage/sessions; do cp storage/.htaccess "$P/uygulama/$d/.htaccess"; done
cp storage/.htaccess "$P/uygulama/.htaccess"
mkdir -p "$P/uygulama/belgeler"; cp docs/*.md "$P/uygulama/belgeler/"
cat > "$P/uygulama/index.html" <<'H'
<!doctype html><title>403</title>
H
cat > "$P/KURULUM-OKUBENI.txt" <<'T'
İkimizden — tek klasör kurulumu
===============================
1) Bu ZIP'in içeriğini doğrudan alan adınızın klasörüne açın, ör. /home/datefrnx/ikimizden.tr
   Açtıktan sonra şunlar görünmeli:
     /home/datefrnx/ikimizden.tr/index.php
     /home/datefrnx/ikimizden.tr/.htaccess          (gizli dosya — Dosya Yöneticisi > Ayarlar > Gizli dosyaları göster)
     /home/datefrnx/ikimizden.tr/uygulama/vendor/autoload.php
   Eski denemelerden kalan "public_html" ve "ikimizden" klasörleri varsa silin.
2) cPanel > MySQL Veritabanları: boş bir veritabanı ve kullanıcı oluşturun, kullanıcıya TÜM yetkileri verin.
3) Tarayıcıda https://ikimizden.tr adresini açın; kurulum sihirbazı başlar.
   Temel URL: https://ikimizden.tr   (sonda / yok)
4) "Paket bütünlüğü" satırı yeşil olmalı. Kırmızıysa listelenen dosyaları yeniden yükleyin.
uygulama/ klasörü (kod, yapılandırma, müşteri fotoğrafları) web'den erişilemez: iki ayrı .htaccess kuralıyla kapalıdır.
Ayrıntılı kılavuz: uygulama/belgeler/KURULUM.md
T
python3 - "$P" <<'PY'
import json, os, sys
P = sys.argv[1]
def walk(root, skip_top=None):
    out = {}
    for d, dirs, fs in os.walk(root):
        rel_d = os.path.relpath(d, root)
        if skip_top and (rel_d == skip_top or rel_d.startswith(skip_top + os.sep)):
            continue
        for f in fs:
            rel = os.path.relpath(os.path.join(d, f), root).replace(os.sep, '/')
            if rel.startswith('storage/') or rel == 'manifest.json':
                continue
            out[rel] = os.path.getsize(os.path.join(d, f))
    return dict(sorted(out.items()))
m = {'app': walk(os.path.join(P, 'uygulama')), 'public': walk(P, skip_top='uygulama')}
json.dump(m, open(os.path.join(P, 'uygulama', 'manifest.json'), 'w'), separators=(',', ':'))
print('manifest:', len(m['app']), '+', len(m['public']), 'dosya')
PY
rm -f "$OUT/ikimizden-tek-klasor-$VER.zip"
(cd "$P" && zip -qr "$OLDPWD/$OUT/ikimizden-tek-klasor-$VER.zip" .)
rm -rf "$STAGE"
ls -la "$OUT/ikimizden-tek-klasor-$VER.zip"
