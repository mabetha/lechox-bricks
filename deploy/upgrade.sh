#!/bin/bash
# Run only from the extracted update in a new private directory under HOME.
set -euo pipefail
umask 077
cd "$(dirname "$0")"
private="$HOME/lechox-private"
web="$HOME/public_html"
stop() { echo "$1" >&2; exit 1; }
[[ "$PWD" == "$HOME"/lechox-update.* && "$(dirname "$PWD")" == "$HOME" && ! -L "$PWD" ]] || stop 'Extract into a new private ~/lechox-update.XXXXXX directory.'
[[ -f "$private/database.php" && ! -L "$private" && ! -L "$web" && ! -e lechox-private/database.php ]] || stop 'Check the existing private installation.'
grep -q /lechox-private "$web/index.php" && grep -q /lechox-private "$web/office/index.php" || stop 'Unrecognized site.'
[[ ! -e "$web/index.html" && ! -e "$web/office/install.php" ]] || stop 'Review conflicting web files.'
for tool in cp mv chmod mkdir mktemp cmp sha256sum php; do
    command -v "$tool" >/dev/null || stop "Missing command: $tool"
done
sha256sum -c --quiet SHA256SUMS
if ! cmp -s lechox-private/app/schema.sql "$private/app/schema.sql"; then
    # Earlier MySQL releases support this additive upgrade.
    previous=$(sha256sum "$private/app/schema.sql")
    case "${previous%% *}" in
        1e2a9381053b869c0aaf3e6ff1b8bc7fe9c14d48420bdcbedb5f0945a5219641) ;;
        8c1d1dbac0f724da3c71445a6b6ffed16f8a0e87312468c0929ff39d7583854d) ;;
        26cd6d71e70762657d7e6c7fdf302c609a329b60cc273202059e715da7bff162) ;;
        a9001bea83ed6de2dfa3ec4a358347ecb47e5165131b1624d6e6daf527d0baac) ;;
        f7bf3628b39c2abbc5585c1ccfd3cf2d6c6c363b7fbda88aba0f071999a03ee4) ;;
        e0f98828641339402f77010519846f95d3ef9509fbbdec7a9964a2b33438f8c4) ;;
        f817353e6fc7993365a869294523dbf83dd9c0519989630a0175deb14b3740d4) ;;
        50f60fe8c14e7a36c9f7be58baf33c9bb6c2ed1c6b126be7de0b2d42c122c684) ;;
        7b2853b761272eb738e11327d142b5a6c6c5782db7cda01ca092666f1739eb75) ;;
        5aa009fa86ab6749bb9b09eda258800fd6742338589741c0dbcd0949932145d6) ;;
        ba689328a4e2f63834e5aeb1d2ca3ce637057733a54c347044f223942b995bd4) ;;
        c4703bb6b5822a1aa85246dbeea10d2e07996a841b391394812664f5a4d4d6ec) ;;
        aa1434baf766036ffdeb3cde4040e4cea066e767d733cbed19f660fd465fe2e5) ;;
        bfd2b0a8d40bd4e18eeebc464df1c1cb663882355495fe0ac7c08d0cc1992fe4) ;;
        c0469ff4970a5506244893509bcc7ba89859750988605e62b12f1516171ef764) ;;
        10b81e6a2b395f2950ad85ab5405b19313a587ba5348af5d0532a889aee6b309) ;;
        *) stop "Unrecognized schema. Installed schema.sql SHA-256: ${previous%% *}. No database changes made. Share this checksum for review." ;;
    esac
fi
php -r 'require "lechox-private/app/db.php";
if (PHP_VERSION_ID < 80300 || !extension_loaded("pdo_mysql")) exit(1);
$db=database(require $argv[1]);
if (!$db->query("SELECT COUNT(*) FROM users WHERE active=1")->fetchColumn()) exit(1);' "$private/database.php" || stop 'Check PHP 8.3, pdo_mysql, database access and staff accounts.'
echo 'Confirm you backed up the live database and files in cPanel.'
read -r -p 'Type UPDATE to apply the migration and publish: ' answer
[[ $answer == UPDATE ]] || stop 'Cancelled.'
mkdir backup
# Prepare every backup before migrating. Only publish files from the manifest.
prepare_file() {
    local source=$1 root relative parent component dest saved
    root=${source%%/*}
    relative=${source#*/}
    case "$source" in
        lechox-private/database.php|lechox-private/.allow-deploy) stop "Protected path: $source" ;;
        lechox-private/*) saved="backup/private/$relative" ;;
        public_html/*) saved="backup/public/$relative" ;;
        *) stop "Unexpected path: $source" ;;
    esac
    [[ "/$source/" != */../* && "/$source/" != */./* && "$source" != *//* && -f "$source" && ! -L "$source" ]] || stop "Invalid path: $source"
    parent="$HOME/$root"
    while [[ "$relative" == */* ]]; do
        component=${relative%%/*}
        relative=${relative#*/}
        parent="$parent/$component"
        [[ ! -L "$parent" ]] || stop "Symlink in destination: $parent"
        if [[ ! -d "$parent" ]]; then
            if [[ "$root" == public_html ]]; then mkdir -m 755 "$parent"; else mkdir -m 700 "$parent"; fi
        fi
    done
    dest="$HOME/$source"
    [[ -w "$parent" && ! -L "$dest" ]] || stop "Cannot safely update $dest"
    if [[ -e "$dest" ]]; then
        [[ -f "$dest" ]] || stop "Expected a file: $dest"
        if cmp -s "$source" "$dest"; then return; fi
        mkdir -p "${saved%/*}"
        cp -p "$dest" "$saved"
        cmp "$dest" "$saved"
    fi
    printf '%s\n' "$source" >> backup/changes
}
: > backup/changes
while IFS= read -r line; do
    prepare_file "${line#*  }"
done < SHA256SUMS
ln -s "$private/database.php" lechox-private/database.php
trap 'unlink lechox-private/database.php' EXIT
php lechox-private/bin/setup.php
php -r 'require "lechox-private/app/db.php"; $db=database();
foreach (["amount_cents,balance_cents,snapshot FROM order_payments","transport_cost FROM selling_prices","selling_cents,transport_cents FROM order_pricing","snapshot FROM quotations","snapshot FROM paid_invoices","vat_number FROM invoice_supplier","duties FROM attendance_duties","youtube_id,title,is_short,published,position FROM site_videos","username FROM users","address_line1,address_line2 FROM customers","production_hour FROM activity","name FROM customer_villages","cost_cents FROM attendance"] as $fields)
    $db->query("SELECT ".$fields." LIMIT 0");'
while IFS= read -r source; do
    dest="$HOME/$source"
    # Use a non-PHP temporary file and rename only after verifying the copy.
    temp=$(mktemp "${dest%/*}/.lechox.XXXXXX")
    cp "$source" "$temp"
    cmp "$source" "$temp"
    if [[ "$source" == public_html/* ]]; then chmod 644 "$temp"; else chmod 600 "$temp"; fi
    mv -f "$temp" "$dest"
done < backup/changes
echo "Published. Replaced files are in $PWD/backup"
