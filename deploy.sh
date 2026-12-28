#!/bin/bash

# ==============================================================================
# Script Otomatis Deployment - KP-SPAMS Damar Wulan (PAMSIMAS - TA)
# Repository : https://github.com/alpaenf/TA.git
# Framework  : Laravel 12 + Inertia Vue 3 (Vite)
# ==============================================================================
# Cara Penggunaan:
#   chmod +x deploy.sh
#   ./deploy.sh
#
# Opsi Tambahan:
#   ./deploy.sh --skip-build    (Lewati proses build frontend / npm)
#   ./deploy.sh --skip-composer (Lewati instalasi composer / dependensi PHP)
#   ./deploy.sh --skip-migrate  (Lewati proses migrasi database)
#   ./deploy.sh --seed          (Jalankan seeder database jika inisialisasi)
#
# Override cPanel (jika Document Root terpisah dari folder Laravel):
#   PUBLIC_HTML_PATH="/home/user/domainbaru.com" LARAVEL_PATH="/home/user/pamsimas" ./deploy.sh
# ==============================================================================

# Hentikan eksekusi jika terjadi error kritis di luar blok penanganan
set -e

MAINTENANCE_ACTIVE=false
cleanup_on_exit() {
    local code=$?
    if [ $code -ne 0 ] && [ "$MAINTENANCE_ACTIVE" = true ]; then
        echo ""
        echo "❌ Deploy terhenti (exit $code). Mengembalikan website agar tetap online..."
        $PHP_BIN artisan up >/dev/null 2>&1 || true
    fi
}
trap cleanup_on_exit EXIT

# ------------------------------------------------------------------------------
# 1. Konfigurasi Path, Repository & Environment
# ------------------------------------------------------------------------------
# Repository GitHub Resmi (bisa di-override lewat env REPO_URL)
REPO_URL="${REPO_URL:-https://github.com/alpaenf/TA.git}"
BRANCH="${BRANCH:-main}"

# Path direktori Laravel utama di cPanel / Server (otomatis folder aktif saat ini)
LARAVEL_PATH="${LARAVEL_PATH:-$PWD}"

# Nama folder project otomatis diambil dari nama folder aktif saat ini
PROJECT_DIR="$(basename "$PWD")"

# Path folder publik terpisah untuk cPanel / Shared Hosting.
# Sengaja kosong secara default agar TIDAK menimpa ../public_html domain lain.
# Isi lewat env jika Document Root memang dipisah dari folder Laravel.
PUBLIC_HTML_PATH="${PUBLIC_HTML_PATH:-}"

# Executables (bisa di-override lewat env variable)
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
NPM_BIN="${NPM_BIN:-npm}"

# Flag Opsi Default
SKIP_BUILD=false
SKIP_COMPOSER=false
SKIP_MIGRATE=false
RUN_SEED=false

for arg in "$@"; do
    case $arg in
        --skip-build|--skip-npm)
            SKIP_BUILD=true
            shift
            ;;
        --skip-composer)
            SKIP_COMPOSER=true
            shift
            ;;
        --skip-migrate)
            SKIP_MIGRATE=true
            shift
            ;;
        --seed)
            RUN_SEED=true
            shift
            ;;
    esac
done

echo "===================================================================="
echo "🚀 MEMULAI DEPLOYMENT: KP-SPAMS DAMAR WULAN (PAMSIMAS - TA)"
echo "📂 Project Directory    : $PROJECT_DIR"
echo "🌐 Laravel Path (cPanel): $LARAVEL_PATH"
echo "🌿 Branch               : $BRANCH"
echo "🕒 Tanggal/Waktu        : $(date '+%Y-%m-%d %H:%M:%S')"
echo "===================================================================="

# ------------------------------------------------------------------------------
# 2. Verifikasi File .env
# ------------------------------------------------------------------------------
echo "🔍 [1/8] Memeriksa konfigurasi environment (.env)..."
if [ ! -f ".env" ]; then
    if [ -f ".env.production" ]; then
        echo "   📄 Menyalin .env.production ke .env..."
        cp .env.production .env
    elif [ -f ".env.production.example" ]; then
        echo "   ⚠️ File .env tidak ditemukan! Menyalin dari .env.production.example..."
        cp .env.production.example .env
        $PHP_BIN artisan key:generate --force
    elif [ -f ".env.example" ]; then
        echo "   ⚠️ File .env tidak ditemukan! Menyalin dari .env.example..."
        cp .env.example .env
        $PHP_BIN artisan key:generate --force
    else
        echo "   ❌ ERROR: File .env tidak ditemukan dan tidak ada template."
        exit 1
    fi
fi

# ------------------------------------------------------------------------------
# 3. Mode Maintenance Sementara (Opsional / Graceful)
# ------------------------------------------------------------------------------
echo "🚧 [2/8] Mengaktifkan Maintenance Mode sementara..."
if $PHP_BIN artisan --version >/dev/null 2>&1; then
    if [ -n "${MAINTENANCE_SECRET:-}" ]; then
        $PHP_BIN artisan down --render="errors::503" --secret="$MAINTENANCE_SECRET" || true
    else
        $PHP_BIN artisan down --render="errors::503" || true
    fi
    MAINTENANCE_ACTIVE=true
fi

# ------------------------------------------------------------------------------
# 4. Tarik Pembaruan dari Git
# ------------------------------------------------------------------------------
echo "📥 [3/8] Mengambil kode terbaru dari Git ($REPO_URL)..."
if [ ! -d ".git" ]; then
    echo "   ℹ️ Inisialisasi Git remote ke $REPO_URL..."
    git init
fi

if ! git remote get-url origin >/dev/null 2>&1; then
    git remote add origin "$REPO_URL"
fi
ACTIVE_REMOTE="$(git remote get-url origin)"
echo "   🔗 Remote origin: ${ACTIVE_REMOTE//:*@/:***@}"

if ! git fetch origin "$BRANCH"; then
    echo "   ❌ GAGAL menjalankan 'git fetch origin $BRANCH'!"
    echo "   ℹ️ Jika repository GitHub bersifat PRIVATE, jalankan dengan token atau SSH:"
    echo "      git remote set-url origin https://<GITHUB_TOKEN>@github.com/alpaenf/TA.git"
    exit 1
fi

if git rev-parse --verify HEAD >/dev/null 2>&1; then
    OLD_COMMIT="$(git rev-parse --short HEAD)"
    git stash >/dev/null 2>&1 || true
    if ! git pull --ff-only origin "$BRANCH"; then
        echo "   ⚠️ Ada perbedaan lokal, menyinkronkan ke origin/$BRANCH..."
        git reset --hard "origin/$BRANCH"
    fi
else
    OLD_COMMIT="(awal)"
    echo "   ℹ️ Menghubungkan folder hosting yang sudah ada ke origin/$BRANCH..."
    git checkout -f -B "$BRANCH" "origin/$BRANCH"
fi

NEW_COMMIT="$(git rev-parse --short HEAD)"
echo "   ✅ Commit aktif: $OLD_COMMIT -> $NEW_COMMIT ($(git log -1 --pretty=%s))"

# ------------------------------------------------------------------------------
# 5. Composer Dependencies (Optimized for Production)
# ------------------------------------------------------------------------------
echo "📦 [4/8] Menginstall dependensi Composer (PHP)..."
if [ "$COMPOSER_BIN" = "composer" ] && ! command -v composer >/dev/null 2>&1; then
    for cand in /opt/cpanel/composer/bin/composer /usr/local/bin/composer /usr/bin/composer; do
        if [ -x "$cand" ]; then
            COMPOSER_BIN="$cand"
            break
        fi
    done
fi

if [ "$SKIP_COMPOSER" = true ]; then
    echo "   ⏭️ Melewati instalasi composer (--skip-composer aktif)."
elif command -v "$COMPOSER_BIN" >/dev/null 2>&1 || [ -x "$COMPOSER_BIN" ]; then
    # --no-scripts agar aman di shared hosting & menghindari error hook 'filament:upgrade'
    "$COMPOSER_BIN" install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts --ignore-platform-req=ext-fileinfo || \
    "$COMPOSER_BIN" install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts --ignore-platform-reqs || \
    echo "   ⚠️ Composer install dibatasi pada hosting ini, melanjutkan proses..."

    # Jalankan package discovery secara native via PHP CLI (aman tanpa proc_open)
    $PHP_BIN artisan package:discover --ansi 2>/dev/null || true
else
    echo "   ⚠️ $COMPOSER_BIN tidak ditemukan di PATH sistem. Melewati composer install."
fi

# ------------------------------------------------------------------------------
# 6. Kompilasi Frontend Assets (Vite / Vue)
# ------------------------------------------------------------------------------
echo "🎨 [5/8] Memeriksa & mengompilasi aset frontend (Vite)..."
# Hapus file hot dev server agar Laravel selalu memakai build produksi
rm -f public/hot 2>/dev/null || true
if [ -n "$PUBLIC_HTML_PATH" ]; then
    rm -f "$PUBLIC_HTML_PATH/hot" 2>/dev/null || true
fi

if [ "$SKIP_BUILD" = false ]; then
    if command -v "$NPM_BIN" >/dev/null 2>&1; then
        echo "   ⚡ Menjalankan npm run build..."
        $NPM_BIN run build
    else
        echo "   ℹ️ npm tidak ditemukan di server. Menggunakan aset build produksi dari repository."
    fi
else
    echo "   ⏭️ Melewati kompilasi frontend (--skip-build aktif)."
fi

# Pastikan file hot selalu terhapus setelah proses apapun
rm -f public/hot 2>/dev/null || true
if [ -n "$PUBLIC_HTML_PATH" ]; then
    rm -f "$PUBLIC_HTML_PATH/hot" 2>/dev/null || true
fi

# ------------------------------------------------------------------------------
# 7. Migrasi Database & Seeder
# ------------------------------------------------------------------------------
echo "🗄️ [6/8] Menjalankan migrasi database..."
if [ "$SKIP_MIGRATE" = false ]; then
    $PHP_BIN artisan migrate --force
    if [ "$RUN_SEED" = true ]; then
        echo "   🌱 Menjalankan database seeder..."
        $PHP_BIN artisan db:seed --force
    fi
else
    echo "   ⏭️ Melewati migrasi database (--skip-migrate aktif)."
fi

# ------------------------------------------------------------------------------
# 8. Optimasi Cache Laravel & Permission
# ------------------------------------------------------------------------------
echo "⚡ [7/8] Mengoptimasi Cache & Pengaturan Hak Akses (Storage & Cache)..."
$PHP_BIN artisan optimize:clear
$PHP_BIN artisan config:cache
if ! $PHP_BIN artisan route:cache 2>/dev/null; then
    $PHP_BIN artisan route:clear >/dev/null 2>&1 || true
    echo "   ℹ️ route:cache dilewati (ada Closure route di routes/web.php)."
fi
$PHP_BIN artisan view:cache
$PHP_BIN artisan event:cache 2>/dev/null || true

# Buat / perbarui symbolic link storage Laravel secara aman
if [ -L "public/storage" ] && [ -e "public/storage" ]; then
    echo "   🔗 Symlink public/storage sudah aktif dan valid."
else
    rm -rf public/storage
    $PHP_BIN artisan storage:link >/dev/null 2>&1 || true
    echo "   🔗 Symlink public/storage berhasil disinkronkan."
fi

# Pastikan folder writable oleh web server
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

# ------------------------------------------------------------------------------
# 9. Penanganan Khusus cPanel / Shared Hosting (Document Root Terpisah)
# ------------------------------------------------------------------------------
echo "🌐 [8/8] Memeriksa struktur Document Root (cPanel / VPS)..."

if [ -n "$PUBLIC_HTML_PATH" ] && [ -d "$PUBLIC_HTML_PATH" ]; then
    echo "   📂 Terdeteksi Document Root terpisah: $PUBLIC_HTML_PATH"
    echo "   📋 Menyalin file publik ke $PUBLIC_HTML_PATH..."

    # Pastikan file hot tidak terbawa ke folder publik
    rm -f public/hot "$PUBLIC_HTML_PATH/hot" 2>/dev/null || true

    # Salin semua isi public/ ke folder publik
    cp -r public/* "$PUBLIC_HTML_PATH/"

    # Pastikan kembali file hot terhapus di folder publik
    rm -f "$PUBLIC_HTML_PATH/hot" 2>/dev/null || true

    # Salin .htaccess jika ada
    if [ -f "public/.htaccess" ]; then
        cp public/.htaccess "$PUBLIC_HTML_PATH/.htaccess"
    fi

    # Buat file index.php yang terhubung secara benar ke folder project ini
    echo "   📝 Mengonfigurasi index.php khusus cPanel..."
    cat > "$PUBLIC_HTML_PATH/index.php" << EOL
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Path ke Laravel utama
\$laravelPath = '${LARAVEL_PATH}';

// Maintenance mode
if (file_exists(\$maintenance = \$laravelPath.'/storage/framework/maintenance.php')) {
    require \$maintenance;
}

// Register Composer autoloader
require \$laravelPath.'/vendor/autoload.php';

// Bootstrap Laravel
/** @var Application \$app */
\$app = require_once \$laravelPath.'/bootstrap/app.php';

\$app->handleRequest(Request::capture());
EOL

    # Perbaiki Symbolic Link Storage di folder publik
    echo "   🔗 Memperbaiki Symlink Storage di $PUBLIC_HTML_PATH/storage..."
    rm -rf "$PUBLIC_HTML_PATH/storage"
    ln -sfn "${LARAVEL_PATH}/storage/app/public" "$PUBLIC_HTML_PATH/storage" 2>/dev/null || \
    ln -sfn "../${PROJECT_DIR}/storage/app/public" "$PUBLIC_HTML_PATH/storage" 2>/dev/null || \
    cp -r "storage/app/public" "$PUBLIC_HTML_PATH/storage"
else
    echo "   ℹ️ Menjalankan mode standar (Document Root langsung mengarah ke public/)."
    echo "   ℹ️ Jika Document Root terpisah, jalankan dengan PUBLIC_HTML_PATH=/path/ke/domain."
fi

# ------------------------------------------------------------------------------
# 10. Matikan Maintenance Mode (Website Kembali Online)
# ------------------------------------------------------------------------------
echo "🟢 Mengaktifkan kembali website (php artisan up)..."
$PHP_BIN artisan up || true
MAINTENANCE_ACTIVE=false

echo "===================================================================="
echo "✅ DEPLOYMENT BERHASIL SELESAI!"
echo "✨ KP-SPAMS Damar Wulan (PAMSIMAS - TA) Siap Digunakan!"
echo "===================================================================="
