#!/usr/bin/env bash
# Maurisafe: first install and every update on LWS shared hosting.
# Run it in the LWS Panel "SSH Terminal", from the site's main folder:
#
#     bash deploy/lws/setup.sh
#
# Safe to run again after uploading a new version: it only adds what is missing.
# It never prints or asks for a password. Guide: docs/deploy-lws.md
set -euo pipefail

cd "$(dirname "$0")/../.."
ROOT="$(pwd)"
ok()   { printf '\033[32m✓\033[0m %s\n' "$1"; }
step() { printf '\n\033[1m%s\033[0m\n' "$1"; }
stop() { printf '\n\033[31m✗ %s\033[0m\n' "$1"; exit 1; }

step "1. PHP version"
PHP="${PHP:-php}"
# LWS keeps every PHP version in /opt/phpX.Y/bin: if the default one is too old, use a newer one.
if ! "$PHP" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' 2>/dev/null; then
  for v in 8.5 8.4 8.3; do
    if [ -x "/opt/php$v/bin/php" ]; then PHP="/opt/php$v/bin/php"; break; fi
  done
fi
"$PHP" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' \
  || stop "PHP $("$PHP" -r 'echo PHP_VERSION;') is too old. Run it as: PHP=/opt/php8.3/bin/php bash deploy/lws/setup.sh  (see docs/deploy-lws.md)."
for ext in pdo_mysql mbstring openssl fileinfo; do
  "$PHP" -r "exit(extension_loaded('$ext') ? 0 : 1);" || stop "The PHP extension \"$ext\" is off. Turn it on in the LWS Panel PHP settings."
done
"$PHP" -r "exit(extension_loaded('gd') ? 0 : 1);" || echo "  (GD is off: photos are kept as sent and demo exam papers are skipped. Fine for a demo.)"
ok "PHP $("$PHP" -r 'echo PHP_VERSION;') ($PHP) in $ROOT"
if [ "$PHP" != "php" ]; then
  echo "  Tip: your terminal's \"php\" is older. For the commands below, type $PHP instead of php,"
  echo "  or make it the default once: echo 'export PATH=$(dirname "$PHP"):\$PATH' >> ~/.profile && source ~/.profile"
fi

step "2. Code libraries (vendor/)"
if [ ! -f vendor/autoload.php ]; then
  command -v composer >/dev/null || stop "vendor/ is missing and composer is not available. Upload the ready-made zip (it includes vendor/)."
  composer install --no-dev --optimize-autoloader --no-interaction
fi
ok "vendor/ is in place"

step "3. Settings (.env)"
if [ ! -f .env ]; then
  cp .env.lws.example .env
  "$PHP" artisan key:generate --force >/dev/null
  echo "  .env created from .env.lws.example, with a new APP_KEY."
  echo "  Now open .env in the LWS File Manager, fill in every value under \"# FILL IN\","
  echo "  save it, and run this script again."
  exit 0
fi
grep -q '^APP_KEY=base64:' .env || "$PHP" artisan key:generate --force >/dev/null
grep -Eq '^DB_DATABASE=.+' .env || stop ".env has no DB_DATABASE yet. Fill in the database lines, then run this script again."
if ! err="$("$PHP" artisan --version 2>&1)"; then
  echo "$err" | tail -3
  stop ".env has a mistake (see above). A value with spaces or # must be in double quotes, like DB_PASSWORD=\"my pass\"."
fi
ok ".env is filled in"

step "4. Folders the app writes to"
mkdir -p storage/app/private/exam-papers storage/app/public storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache public/uploads/courses
chmod -R u+rwX,go-w storage bootstrap/cache public/uploads
ok "storage/, bootstrap/cache and public/uploads are writable"

step "5. Main-folder .htaccess (sends visits into public/)"
cp deploy/lws/root.htaccess .htaccess
if ! grep -Eq '^MAURISAFE_DEMO=(true|1)' .env; then
  sed -i '/>>> PRIVATE PREVIEW/,/<<< PRIVATE PREVIEW/d' .htaccess
  echo "  Real site: search engines are welcome."
else
  echo "  Private preview: search engines are kept out."
fi
ok ".htaccess written"

step "6. Database tables"
"$PHP" artisan config:clear >/dev/null
"$PHP" artisan migrate --force
"$PHP" artisan db:seed --class=CourseCatalogSeeder --force
ok "tables and course catalogue are up to date"

if grep -Eq '^MAURISAFE_DEMO=(true|1)' .env; then
  step "7. Demo data (preview only)"
  "$PHP" artisan maurisafe:demo-data
fi

step "8. Speed: cache settings, routes and pages"
"$PHP" artisan optimize
ok "cached"

printf '\n\033[32mDone.\033[0m Next, if you have not yet:\n'
echo "  - check email:        $PHP artisan maurisafe:mail-test you@example.com"
echo "  - your own account:   $PHP artisan maurisafe:create-staff"
