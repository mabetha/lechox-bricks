"""Build a cPanel home-directory ZIP without Docker credentials or local data."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

root = Path(__file__).resolve().parents[1]
output = root / 'deploy' / 'lechox-mysql-cpanel.zip'
private = 'lechox-private'
entries = {
    'public/index.php': '$root = dirname(__DIR__);',
    'public/office/index.php': '$root = dirname(__DIR__, 2);',
}
extensions = {
    'public': {'.jpg', '.jpeg', '.webp', '.png', '.ico', '.svg', '.woff2', '.css', '.js', '.txt', '.xml'},
    'app': {'.php', '.sql'},
    'views': {'.php'},
}
with ZipFile(output, 'w', ZIP_DEFLATED) as package:
    for directory, allowed in extensions.items():
        for path in sorted((root / directory).rglob('*')):
            if not path.is_file() or path.is_symlink():
                continue
            rel = path.relative_to(root).as_posix()
            target = rel.replace('public/', 'public_html/', 1) if directory == 'public' else private + '/' + rel
            if rel in {'app/invoice-assets/'+name for name in ('logo.jpg','dm.ttf','metrics.json','OFL.txt')}:
                package.write(path, target)
            elif rel in entries:
                code = path.read_text()
                entry = entries[rel]
                assert code.count(entry) == 1, rel
                package.writestr(target, code.replace(entry, entry[:-1] + " . '/lechox-private';"))
            elif path.suffix.lower() in allowed and not any(part.startswith('.') for part in path.relative_to(root).parts):
                package.write(path, target)
    for script in ['configure.php','install.sh']:
        package.write(root / 'deploy' / script, private + '/bin/' + script)
    package.write(root / 'bin/setup.php', private + '/bin/setup.php')
    package.write(root / 'deploy/CPANEL.md', private + '/CPANEL.md')

with ZipFile(output) as package:
    assert package.testzip() is None
    assert set(entries_key.replace('public/', 'public_html/', 1) for entries_key in entries) <= set(package.namelist())
    assert not any(Path(file).name in ('.env','database.php','.DS_Store') for file in package.namelist())
    print(output, len(package.namelist()), 'files')

# Keep updates separate from the fresh installation archive.
from hashlib import sha256
update = output.with_name('lechox-update.zip')
with ZipFile(output) as package, ZipFile(update, 'w', ZIP_DEFLATED) as archive:
    checksums = []
    for name in package.namelist():
        if name in ('lechox-private/bin/install.sh', 'lechox-private/bin/configure.php', 'lechox-private/CPANEL.md'):
            continue
        data = package.read(name)
        archive.writestr(name, data)
        checksums.append(f'{sha256(data).hexdigest()}  {name}\n')
    archive.writestr('SHA256SUMS', ''.join(checksums))
    archive.write(root / 'deploy/upgrade.sh', 'upgrade.sh')
with ZipFile(update) as archive:
    assert archive.testzip() is None
    print(update, len(archive.namelist()), 'files')
