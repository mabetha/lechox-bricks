# Deploy lechoxbricks.co.za with GitHub Actions

The workflow in .github/workflows/cpanel.yml runs the application tests on MySQL 8.4 and MariaDB 10.11. It also tests the backup and publishing script inside a temporary home directory. Deployments run from the default branch only. The default manual action is **stage**. No database credentials belong in GitHub.

## One-time connection

1. Use a private GitHub repository. If starting with an empty remote, add its URL locally with `git remote add origin YOUR_REPOSITORY_URL` and push with `git push -u origin main`. For a populated remote, review and merge its history first. Do not force push.
2. Confirm the provider permits external SSH from GitHub-hosted runners. Ask for the SSH hostname, port and verified SSH host public key. The server needs Bash, unzip, sha256sum, rsync and PHP 8.3 CLI with pdo_mysql. Check in cPanel Terminal with `command -v bash unzip sha256sum rsync php`. Verify the domain uses PHP with pdo_mysql and points to ~/public_html.
3. Create a dedicated SSH key for deployment on your own computer. Use an unused filename. For example, run `ssh-keygen -t ed25519 -f ~/.ssh/lechox_deploy -C lechox-deploy`. The unattended workflow needs a key without a passphrase. Import and authorise only the .pub file under cPanel → SSH Access → Manage SSH Keys. Keep the private key out of the repository and chat.
4. In the repository open Settings → Environments → New environment → production. Limit deployments to the default branch and enable a reviewer if available. Add the following environment secrets. Anyone able to edit and run the workflow with these secrets could access the hosting account. Restrict branch and environment access.

| Secret | Value |
| --- | --- |
| CPANEL_HOST | Provider's SSH hostname without protocol or path |
| CPANEL_USER | lechoxbricks |
| CPANEL_PORT | SSH port, defaults to 22 |
| CPANEL_SSH_KEY | Entire dedicated private key, including its header and footer |
| CPANEL_KNOWN_HOSTS | Verified OpenSSH known_hosts entry for that exact hostname and port |

Use the host public key supplied by your provider. An entry looks like `host.example ssh-ed25519 BASE64_PUBLIC_KEY`. For a nonstandard port the first field is `[host.example]:2222`. If using ssh-keyscan, compare its fingerprint against the hosting provider's independently verified fingerprint before saving the entry. Do not use the deployment key as the server host key.

## First installation

1. Back up existing files and databases. Enable SSL and HTTPS redirection. Create a new empty MySQL database with a dedicated user in cPanel Database Wizard. Note the full prefixed names. For an existing Lechox MySQL installation skip the installer, verify the paths, then enable the marker below.
2. In Actions → Deploy to cPanel → Run workflow choose the default branch and **stage**. Copy the release directory printed by the transfer step. Replace RUN-ATTEMPT below with that directory name, for example 123456-1.
3. Check that ~/lechox-private does not already exist and public_html is ready. Review .htaccess, redirects, old index files, any office/install.php and other existing assets. Back up conflicts outside the web root. The publish step replaces matching paths. The first deployment should use a clean web root.
4. Run in cPanel Terminal, entering database credentials and a new admin email and password privately.

```bash
cd "$HOME/lechox-releases/RUN-ATTEMPT" && bash lechox-private/bin/install.sh
```

5. After **Admin created**, from that same directory run the following. The marker allows the deployment job to publish. For a site already installed using the ZIP, only the final touch command is needed.

```bash
test ! -e "$HOME/lechox-private" && mv lechox-private "$HOME/lechox-private"
touch "$HOME/lechox-private/.allow-deploy"
```

6. Run the workflow again with **publish**. Confirm the homepage and /office/ sign-in work. To opt into future automatic releases, create the **repository variable** CPANEL_AUTO_DEPLOY with value true under Settings → Secrets and variables → Actions → Variables. Leave it unset for manual releases. Remove the marker to block publishing on the server.

## Updates and recovery

The workflow verifies a SHA-256 checksum, checks for known conflicts, confirms database access and an active staff account, and copies changed files with rsync. It leaves unrelated files alone and never runs SQL migrations. If the schema changes, back up and migrate the database separately before updating the private schema file. Keep backups outside public_html. Inspect files removed from the project separately because old paths are not automatically deleted.

Each release keeps replaced files in ~/lechox-releases/RUN-ATTEMPT/backup/private and backup/public. A failed health check flags the run and does not roll back automatically. To recover, review the backup and restore the replaced files to their corresponding directories. Check for newly added files separately. Periodically archive old releases outside the hosting account to manage disk usage.
