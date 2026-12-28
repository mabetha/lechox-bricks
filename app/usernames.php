<?php
declare(strict_types=1);

function defaultUsername(string $email): string
{
    $name = preg_replace('/[^a-zA-Z0-9._-]+/', '-', explode('@', $email, 2)[0]);
    return trim(substr($name, 0, 48), '.-_') ?: 'staff';
}

function staffUsername(string $name): string
{
    $name = trim($name);
    if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{0,47}$/D', $name)) {
        throw new DomainException('Use up to 48 letters, numbers, dots, hyphens or underscores. Start with a letter or number.');
    }
    return $name;
}

function setupUsernames(PDO $db): void
{
    $column = $db->query("SHOW COLUMNS FROM users LIKE 'username'")->fetch();
    if ($column && $column['Null'] === 'NO') return;
    if (!$column) {
        $db->exec('ALTER TABLE users ADD COLUMN username VARCHAR(48) NULL UNIQUE');
    }
    // Resume safely if an earlier upgrade stopped partway through the backfill.
    $accounts = $db->query('SELECT id,email FROM users WHERE username IS NULL ORDER BY id')->fetchAll();
    foreach ($accounts as $account) {
        $base = defaultUsername($account['email']);
        $candidate = $base;
        for ($i = 2; query($db,'SELECT id FROM users WHERE username=?',[$candidate])->fetchColumn(); $i++) {
            $suffix = '-'.$i;
            $candidate = substr($base, 0, 48 - strlen($suffix)).$suffix;
        }
        query($db, 'UPDATE users SET username=? WHERE id=? AND username IS NULL', [$candidate,$account['id']]);
    }
    $db->exec('ALTER TABLE users MODIFY username VARCHAR(48) NOT NULL');
}
