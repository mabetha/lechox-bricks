"""Exercise the packaged schema gate without connecting to a live database."""
from pathlib import Path
from tempfile import TemporaryDirectory
from zipfile import ZipFile
import subprocess

root = Path(__file__).resolve().parents[1]
with ZipFile(root / 'deploy/lechox-update.zip') as archive:
    script = archive.read('upgrade.sh').decode()
    current = archive.read('lechox-private/app/schema.sql').decode()

# Recreate the preceding releases by reversing their additive DDL changes.
previous = current.split('CREATE TABLE IF NOT EXISTS order_payments')[0].rstrip() + '\n'
deductions = previous.replace('transport_cents >= 0)', 'transport_cents >= 0 AND transport_cents < selling_cents)').replace(
    'transport_cost >= 0)', 'transport_cost >= 0 AND transport_cost < price)')
orders = ''.join(line for line in deductions.splitlines(True) if 'transport_cost' not in line)
quotes = orders[:orders.index('CREATE TABLE IF NOT EXISTS order_pricing')] + orders[orders.index('CREATE TABLE IF NOT EXISTS login_limits'):]
versions = [current, current.split("CREATE TABLE IF NOT EXISTS purchase_material_receipts")[0].rstrip() + "\n", current.split("CREATE TABLE IF NOT EXISTS purchase_receipts")[0].rstrip() + "\n", current.split("CREATE TABLE IF NOT EXISTS expense_receipts")[0].rstrip() + "\n", current.split("CREATE TABLE IF NOT EXISTS expense_categories")[0].rstrip() + "\n", current.split("CREATE TABLE IF NOT EXISTS yard_expenses")[0].rstrip() + "\n", previous, deductions, orders, quotes]
for marker in ['CREATE TABLE IF NOT EXISTS quotations', 'CREATE TABLE IF NOT EXISTS invoice_supplier',
               '-- A custom workday', '-- Seed only']:
    versions.append(quotes.split(marker)[0].rstrip() + '\n')
versions.append(versions[-1].replace('    username VARCHAR(48) NOT NULL UNIQUE,\n', ''))

gate = script[script.index('if ! cmp -s lechox-private/app/schema.sql'):script.index("php -r 'require")]
with TemporaryDirectory() as tmp:
    base = Path(tmp)
    for folder in ['installed/app', 'lechox-private/app']:
        (base / folder).mkdir(parents=True)
    (base / 'lechox-private/app/schema.sql').write_text(current)
    prefix = 'set -eu; private=installed; stop() { echo "$1"; exit 1; };\n'
    # macOS provides shasum instead of GNU sha256sum.
    prefix += 'command -v sha256sum >/dev/null || sha256sum() { shasum -a 256 "$@"; }\n'
    for schema in versions + [current.replace('customer_id INT NOT NULL', 'customer_id TEXT')]:
        (base / 'installed/app/schema.sql').write_text(schema)
        result = subprocess.run(['bash', '-c', prefix + gate], cwd=tmp, capture_output=True, text=True)
        if schema in versions:
            assert result.returncode == 0, result.stdout + result.stderr
        else:
            assert result.returncode != 0 and 'Unrecognized schema' in result.stdout
print(f'{len(versions)} recognized versions passed, unknown schema blocked')
