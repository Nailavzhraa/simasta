#!/usr/bin/env bash
# Perbarui SIMASTA di server dari GitHub lalu sinkronkan database:
#   1. backup database (schema simasta + presensi) dan kode lama
#   2. salin kode baru (vendor, runtime, storage, .env TIDAK disentuh)
#   3. php artisan migrate (logbook tanpa approval + tanggal_selesai)
#   4. hak baca SIMASTA ke schema presensi (logbook wajib absen, monitoring)
#   5. akun uji Aiska + data contoh mahasiswa untuk semua status (bila DUMMY_PASSWORD diisi)
#   6. akun Admin (opsional, sama untuk SIMASTA & Presensi)
#
# Pemakaian:  sudo bash update-server.sh [branch/tag/commit]   (default: main)
# Buat/atur ulang akun uji Aiska: sudo DUMMY_PASSWORD='...' bash update-server.sh
# Buat/atur ulang akun Admin (admin@bpskotabatu.com): sudo ADMIN_PASSWORD='...' bash update-server.sh
# Password akun uji sengaja tidak ditulis di sini karena repositori GitHub publik.
set -Eeuo pipefail
umask 027
[[ $EUID -eq 0 ]] || { echo 'Jalankan dengan sudo.'; exit 1; }

ref=${1:-main}
repo=${SIMASTA_REPO:-Nailavzhraa/simasta}
target=/var/www/simasta.bpskotabatu.com
php="$target/runtime/usr/bin/php8.4"
export PHP_INI_SCAN_DIR=
psql_root() { runuser -u postgres -- psql -X -v ON_ERROR_STOP=1 -d db_magang "$@"; }
app_php() { (cd "$target" && runuser -u simasta -- env PHP_INI_SCAN_DIR= "$php" -c /etc/simasta/php.ini "$@"); }
artisan() { app_php artisan "$@"; }
langkah() { printf '\n==> %s\n' "$*"; }

[[ -f $target/.env && -x $php && -f $target/vendor/autoload.php ]] \
    || { echo "Instalasi SIMASTA tidak ditemukan di $target."; exit 1; }

stamp=$(date -u +%Y%m%dT%H%M%SZ)
backup=/var/backups/simasta/update-$stamp
work=$(mktemp -d /var/tmp/simasta-update.XXXXXX)
install -d -m 0700 "$backup"

kode_diganti=0
migrasi_selesai=0
mode_perawatan=0
on_exit() {
    result=$?
    if [[ $result -ne 0 ]]; then
        echo
        echo "GAGAL (kode $result)."
        if [[ $kode_diganti -eq 1 && $migrasi_selesai -eq 0 ]]; then
            echo 'Mengembalikan kode lama...'
            tar -xzf "$backup/code-before.tgz" -C "$target"
            chown -R root:simasta "$target/app" "$target/config" "$target/database" "$target/resources" "$target/routes" || true
            artisan optimize:clear >/dev/null 2>&1 || true
            systemctl restart simasta-php || true
            echo 'Kode lama dipulihkan. Migrasi yang gagal dibatalkan otomatis (transaksi PostgreSQL);'
            echo 'migrasi sebelumnya yang sudah selesai tetap ada. Untuk kembali penuh, pakai perintah pg_restore di bawah.'
        elif [[ $migrasi_selesai -eq 1 ]]; then
            echo 'Kode baru & migrasi sudah terpasang; langkah setelahnya gagal. Perbaiki lalu jalankan ulang skrip ini.'
        fi
        [[ $mode_perawatan -eq 1 ]] && artisan up >/dev/null 2>&1 || true
        echo "Backup: $backup"
        echo "Pulihkan database bila perlu: sudo -u postgres pg_restore --clean --if-exists -d db_magang $backup/database-before.dump"
    fi
    rm -rf "$work"
}
trap on_exit EXIT

if [[ -n ${SIMASTA_ARCHIVE:-} ]]; then
    langkah "Pakai paket kode $SIMASTA_ARCHIVE"
    cp "$SIMASTA_ARCHIVE" "$work/src.tgz"
else
    langkah "Unduh kode $repo@$ref dari GitHub"
    curl -fsSL --retry 3 "https://codeload.github.com/$repo/tar.gz/$ref" -o "$work/src.tgz"
fi
install -d "$work/src"
tar -xzf "$work/src.tgz" -C "$work/src" --strip-components=1
src="$work/src"
[[ -f $src/artisan && -f $src/database/migrations/2026_12_08_000000_logbook_tanpa_persetujuan.php && -f $src/deploy/dummy-aiska.php ]] \
    || { echo 'Kode di GitHub belum berisi pembaruan logbook/presensi. Push dulu dari laptop.'; exit 1; }

if [[ -f $target/composer.lock ]] && ! cmp -s "$src/composer.lock" "$target/composer.lock"; then
    echo 'composer.lock berbeda dengan server: folder vendor perlu diperbarui dulu. Dibatalkan tanpa perubahan.'
    exit 1
fi
shopt -s globstar
for f in "$src"/app/**/*.php "$src"/routes/*.php "$src"/config/*.php "$src"/database/migrations/*.php "$src"/deploy/dummy-aiska.php "$src"/deploy/admin-akun.php "$src"/deploy/dummy-mahasiswa.php; do
    "$php" -n -l "$f" >/dev/null || { echo "Sintaks PHP salah: $f"; exit 1; }
done

langkah 'Pemeriksaan data sebelum migrasi (hanya membaca)'
psql_root < "$src/deploy/preflight-update.sql"
echo 'Migrasi yang akan dijalankan:'
ls "$src/database/migrations" | sed 's/\.php$//' | sort > "$work/migrasi-kode.txt"
psql_root -Atc 'SELECT migration FROM simasta.migrations' | sort > "$work/migrasi-db.txt"
comm -23 "$work/migrasi-kode.txt" "$work/migrasi-db.txt" | sed 's/^/  - /'

langkah 'Backup database (simasta + presensi) dan kode lama'
runuser -u postgres -- pg_dump -Fc -n simasta -n presensi db_magang > "$backup/database-before.dump"
tar -czf "$backup/code-before.tgz" -C "$target" \
    --exclude=./vendor --exclude=./runtime --exclude=./storage --exclude=./node_modules \
    --exclude=./public/build --exclude=./public/storage --exclude=./bootstrap/cache \
    --exclude=./.env .
echo "Backup: $backup"

langkah 'Pasang kode baru (mode perawatan)'
artisan down --retry=15 >/dev/null && mode_perawatan=1
kode_diganti=1
for dir in app config database resources routes lang scripts deploy; do
    [[ -d $src/$dir ]] || continue
    rm -rf "${target:?}/$dir"
    cp -a "$src/$dir" "$target/$dir"
done
install -m 0640 "$src/bootstrap/app.php" "$target/bootstrap/app.php"
[[ -f $src/bootstrap/providers.php ]] && install -m 0640 "$src/bootstrap/providers.php" "$target/bootstrap/providers.php"
for f in artisan composer.json composer.lock; do install -m 0640 "$src/$f" "$target/$f"; done
# public/: salin file aplikasi tanpa menyentuh build/ dan symlink storage.
(cd "$src/public" && find . -path ./build -prune -o -path ./storage -prune -o -type f -print0) \
    | while IFS= read -r -d '' f; do install -D -m 0640 "$src/public/$f" "$target/public/$f"; done
for dir in app config database resources routes lang scripts deploy public bootstrap; do
    [[ -e $target/$dir ]] || continue
    chown -R root:simasta "$target/$dir"
    find "$target/$dir" -path "$target/public/storage" -prune -o -path "$target/bootstrap/cache" -prune -o -type d -exec chmod 0750 {} +
    find "$target/$dir" -path "$target/public/storage" -prune -o -path "$target/bootstrap/cache" -prune -o -type f -exec chmod 0640 {} +
done
chown root:simasta "$target/artisan" "$target/composer.json" "$target/composer.lock"
chown -R simasta:simasta "$target/storage" "$target/bootstrap/cache"

langkah 'Migrasi database'
artisan optimize:clear
artisan migrate --force
migrasi_selesai=1

langkah 'Hak baca SIMASTA ke data presensi'
app_role=$(grep -E '^DB_USERNAME=' "$target/.env" | tail -n1 | cut -d= -f2- | tr -d "\"'\r")
app_role=${app_role:-simasta_app}
psql_root -v app_role="$app_role" < "$src/deploy/presensi-read-grants.sql"

if [[ -n ${DUMMY_PASSWORD:-} ]]; then
langkah 'Akun uji Aiska'
(cd "$target" && runuser -u simasta -- env PHP_INI_SCAN_DIR= DUMMY_EMAIL=aiskan@gmail.com DUMMY_PASSWORD="$DUMMY_PASSWORD" "$php" -c /etc/simasta/php.ini deploy/dummy-aiska.php)
langkah 'Data contoh mahasiswa (semua status)'
(cd "$target" && runuser -u simasta -- env PHP_INI_SCAN_DIR= DUMMY_PASSWORD="$DUMMY_PASSWORD" "$php" -c /etc/simasta/php.ini deploy/dummy-mahasiswa.php)
else
    echo; echo '(Akun uji dilewati: DUMMY_PASSWORD tidak diisi.)'
fi

if [[ -n ${ADMIN_PASSWORD:-} ]]; then
langkah 'Akun Admin'
(cd "$target" && runuser -u simasta -- env PHP_INI_SCAN_DIR= ADMIN_EMAIL="${ADMIN_EMAIL:-admin@bpskotabatu.com}" ADMIN_PASSWORD="$ADMIN_PASSWORD" "$php" -c /etc/simasta/php.ini deploy/admin-akun.php)
fi

langkah 'Optimasi & nyalakan kembali'
artisan optimize
systemctl restart simasta-php
artisan up && mode_perawatan=0
for attempt in {1..30}; do
    curl --fail --silent --max-time 3 http://127.0.0.1:5013/login -o /dev/null && break
    sleep 1
done
curl --fail --silent --show-error --max-time 10 http://127.0.0.1:5013/login -o /dev/null

langkah 'Pemeriksaan'
presensi_ok=$(app_php -r 'require "vendor/autoload.php"; $a = require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo app(App\Services\PresensiService::class)->tersedia() ? "ya" : "tidak";')
echo "SIMASTA dapat membaca data presensi : $presensi_ok"
if [[ $presensi_ok != ya ]]; then
    echo 'PERINGATAN: selama data presensi tidak terbaca, SEMUA mahasiswa tidak bisa mengisi logbook.'
    echo "  Cek log: sudo tail -n 50 $target/storage/logs/laravel.log"
    echo "  Sementara matikan wajib absen: echo PRESENSI_WAJIB_ABSEN=false | sudo tee -a $target/.env && sudo bash -c 'cd $target && runuser -u simasta -- env PHP_INI_SCAN_DIR= $php -c /etc/simasta/php.ini artisan optimize'"
fi

identitas=$(psql_root -Atc "SELECT count(*) FROM information_schema.views WHERE table_schema='simasta' AND table_name='presensi_accounts'")
if [[ $identitas == 1 ]]; then
    psql_root -c "SELECT a.email, a.role, a.magang_status, a.can_authenticate AS boleh_login_presensi,
                         (p.id IS NOT NULL) AS akun_presensi_ada
                  FROM simasta.presensi_accounts a
                  LEFT JOIN presensi.users p ON p.simasta_user_id = a.id
                  WHERE a.email = 'aiskan@gmail.com' OR a.email LIKE '%.dummy@mahasiswa.test' OR a.role = 'admin'
                  ORDER BY a.role, a.email"
else
    echo 'PERINGATAN: integrasi akun bersama SIMASTA-Presensi belum aktif (view simasta.presensi_accounts tidak ada).'
    echo '            Aiska bisa login SIMASTA, tapi login Presensi butuh deploy/activate-release.sh lebih dulu.'
fi
for svc in simasta-php simasta-web presensi-backend presensi-web; do
    printf '%-18s %s\n' "$svc" "$(systemctl is-active "$svc" 2>/dev/null || true)"
done

echo
echo 'SELESAI. SIMASTA diperbarui dan database tersinkron.'
[[ -n ${DUMMY_PASSWORD:-} ]] && echo 'Akun uji  : aiskan@gmail.com + *.dummy@mahasiswa.test (password sesuai DUMMY_PASSWORD; sama untuk SIMASTA dan Presensi)'
[[ -n ${ADMIN_PASSWORD:-} ]] && echo "Admin     : ${ADMIN_EMAIL:-admin@bpskotabatu.com} (password sesuai ADMIN_PASSWORD; sama untuk SIMASTA dan Presensi)"
echo "Backup    : $backup"
