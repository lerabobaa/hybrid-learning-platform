# Deploy Hybrid Learning to Ubuntu

This guide assumes Ubuntu already runs Nginx and PHP 8.4 FPM for other sites. Hybrid Learning gets its own Nginx site, PHP-FPM pool, database, and SSH keys on that server. The examples use `learn.lyceum-uz.com` and a local MySQL database. Substitute your domain everywhere if it differs.

## 1. Check the existing services and create the app users

Sign in to Ubuntu with your usual sudo-capable account. Check the existing services and the PHP 8.4 CLI. Laravel needs the PHP 8.4 `dom`, `mbstring`, and `pdo_mysql` extensions. If an extension or the CLI is missing, use the same package source as the installed PHP 8.4 FPM service.

```bash
systemctl is-active nginx
systemctl is-active php8.4-fpm
php8.4 -v
php8.4 -m
```

Install any missing deployment utilities, then create the app-specific users and directory.

```bash
# Run the apt commands only if one of these utilities is missing.
sudo apt update
sudo apt install git curl ca-certificates unzip xz-utils acl

sudo addgroup --system hybrid-learning
sudo adduser --disabled-password --gecos "" hybrid-deploy
sudo adduser --system --no-create-home --ingroup hybrid-learning hybrid-web
sudo usermod -aG hybrid-learning hybrid-deploy
sudo install -d -o hybrid-deploy -g hybrid-learning -m 2755 /var/www/hybrid-learning-platform
```

The deployment user needs Composer's PHP executable or PHAR available as `composer` on its SSH `PATH`. This command should print the Composer version when run on Ubuntu. [Composer installation](https://getcomposer.org/doc/00-intro.md#installation-linux-unix-macos)

```bash
sudo -u hybrid-deploy -H bash -c 'php8.4 "$(command -v composer)" --version'
```

## 2. Give the server read access to GitHub

Generate a repository-specific key on Ubuntu. This key stays with `hybrid-deploy` on the server.

```bash
sudo -u hybrid-deploy -H bash
install -d -m 700 ~/.ssh
ssh-keygen -t ed25519 -N '' -f ~/.ssh/github_hybrid_learning -C hybrid-learning-read-only
cat ~/.ssh/github_hybrid_learning.pub
```

In `lerabobaa/hybrid-learning-platform`, open **Settings → Deploy keys → Add deploy key**. Paste the public key and leave **Allow write access** unchecked. [GitHub deploy keys](https://docs.github.com/en/authentication/connecting-to-github-with-ssh/managing-deploy-keys#deploy-keys)

As `hybrid-deploy`, add GitHub’s published Ed25519 `known_hosts` entry and select the repository key. Verify the entry against GitHub before use. [GitHub SSH key fingerprints](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/githubs-ssh-key-fingerprints)

```bash
umask 077
cat >> ~/.ssh/known_hosts <<'EOF'
github.com ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIOMqqnkVzrm0SdG6UOoqKLsabgH5C9okWi0dh2l9GKJl
EOF
cat >> ~/.ssh/config <<'EOF'
Host github.com
    IdentityFile ~/.ssh/github_hybrid_learning
    IdentitiesOnly yes
    StrictHostKeyChecking yes
EOF
chmod 600 ~/.ssh/config ~/.ssh/known_hosts

umask 022
git clone --branch main git@github.com:lerabobaa/hybrid-learning-platform.git /var/www/hybrid-learning-platform
exit
```

## 3. Install Node.js and configure Laravel

If `node` and `npm` are already available in the deployment user's SSH shell, use Node.js 24 LTS or another version supported by the lockfile. Otherwise, run this on Ubuntu as `hybrid-deploy`. It installs Node.js 24 in the deployment user's home. The workflow adds that location to `PATH`. [Official Node.js 24 downloads](https://nodejs.org/en/download/archive/v24)

```bash
sudo -u hybrid-deploy -H bash
(
  set -euo pipefail
  case "$(dpkg --print-architecture)" in
    amd64) node_arch=x64 ;;
    arm64) node_arch=arm64 ;;
    *) echo 'Use the official Node.js download for your architecture.' >&2; exit 1 ;;
  esac

  node_tmp=$(mktemp -d)
  trap 'rm -rf "$node_tmp"' EXIT
  cd "$node_tmp"
  node_url=https://nodejs.org/dist/latest-v24.x
  curl -fsSLO "$node_url/SHASUMS256.txt"
  node_archive=$(awk -v suffix="-linux-${node_arch}.tar.xz" '$2 ~ (suffix "$") { print $2 }' SHASUMS256.txt)
  curl -fsSLO "$node_url/$node_archive"
  sha256sum --check --ignore-missing SHASUMS256.txt
  mkdir -p "$HOME/.local/node"
  tar -xJf "$node_archive" --strip-components=1 -C "$HOME/.local/node"
)
export PATH="$HOME/.local/node/bin:$PATH"
node --version
npm --version
exit
```

Create a separate database on your MySQL or MariaDB instance. For a local instance, generate a password with `openssl rand -hex 24`, open `sudo env MYSQL_HISTFILE=/dev/null mysql` as the Ubuntu administrator, then use the same password in SQL and Laravel's `.env`.

```sql
CREATE DATABASE hybrid_learning CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'hybrid_learning'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_GENERATED_PASSWORD';
GRANT ALL PRIVILEGES ON hybrid_learning.* TO 'hybrid_learning'@'127.0.0.1';
```

Set permissions for the directories Laravel writes to. The deploy user and the PHP-FPM pool share access to those directories, including files created on later deploys.

```bash
cd /var/www/hybrid-learning-platform
sudo chmod 2750 storage bootstrap/cache
sudo setfacl -R -m u:hybrid-deploy:rwX,u:hybrid-web:rwX storage bootstrap/cache
sudo find storage bootstrap/cache -type d \
  -exec setfacl -m d:u:hybrid-deploy:rwx,d:u:hybrid-web:rwx {} +

sudo -u hybrid-deploy -H bash
cd /var/www/hybrid-learning-platform
test -e .env || install -m 640 .env.example .env
nano .env
```

Set these values in `.env` and keep the other values from `.env.example`. The database backs sessions and cache. Laravel uses synchronous dispatch, with no queue service or worker to provision. The existing Laravel migrations include unused queue tables.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://learn.lyceum-uz.com
APP_MAINTENANCE_DRIVER=file
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hybrid_learning
DB_USERNAME=hybrid_learning
DB_PASSWORD=REPLACE_WITH_GENERATED_PASSWORD

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
QUEUE_FAILED_DRIVER=null
```

For a new installation, install Composer dependencies once so you can generate `APP_KEY`. Keep this key for all subsequent deployments.

```bash
php8.4 "$(command -v composer)" install --no-dev --prefer-dist --no-interaction --optimize-autoloader
php8.4 artisan key:generate --force
exit
```

## 4. Configure DNS, Nginx, and HTTPS

Point the DNS `A` record for `learn.lyceum-uz.com` at this server. Add an `AAAA` record only if it has working public IPv6. Allow inbound HTTP and HTTPS. GitHub Actions needs to reach SSH on TCP port 22.

As the Ubuntu administrator, create `/etc/php/8.4/fpm/pool.d/hybrid-learning.conf`. The new pool handles this site's HTTP requests as `hybrid-web` and starts up to five PHP processes on demand. The Nginx configuration below assumes its runtime user is `www-data`. If your Nginx runs as another user, set the socket owner and group to match. [PHP-FPM pool configuration](https://www.php.net/manual/en/install.fpm.configuration.php)

```ini
[hybrid-learning]
user = hybrid-web
group = hybrid-learning
listen = /run/php/hybrid-learning.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660
pm = ondemand
pm.max_children = 5
php_admin_value[opcache.validate_timestamps] = 1
php_admin_value[opcache.revalidate_freq] = 0
```

Create `/etc/nginx/sites-available/hybrid-learning` with the following server block. The document root is Laravel's `public` directory. [Laravel Nginx configuration](https://laravel.com/docs/13.x/deployment#nginx)

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name learn.lyceum-uz.com;
    root /var/www/hybrid-learning-platform/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/hybrid-learning.sock;
    }

    location ~ \.php(?:$|/) {
        return 404;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
```

Enable the site, validate both configurations, then reload the existing services. With DNS in place, use your existing certificate setup or issue a Let's Encrypt certificate with Certbot's Nginx plugin. [Certbot Nginx instructions](https://certbot.eff.org/instructions?ws=nginx&os=pip)

```bash
sudo ln -s /etc/nginx/sites-available/hybrid-learning /etc/nginx/sites-enabled/hybrid-learning
sudo php-fpm8.4 -t && sudo nginx -t \
  && sudo systemctl reload php8.4-fpm && sudo systemctl reload nginx

# If this server does not already have Certbot installed:
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx --redirect -d learn.lyceum-uz.com
```

## 5. Give GitHub Actions SSH access to Ubuntu

On your workstation, generate a second, dedicated key for the runner. Use an empty passphrase so the runner can connect non-interactively.

```bash
ssh-keygen -t ed25519 -N '' -f ~/.ssh/hybrid_learning_actions -C hybrid-learning-actions
cat ~/.ssh/hybrid_learning_actions.pub
```

On Ubuntu, add the workstation's public key as a new line in `authorized_keys`. Prefix the line with `restrict `, so it starts with `restrict ssh-ed25519`.

```bash
sudo -u hybrid-deploy -H bash
umask 077
nano ~/.ssh/authorized_keys
chmod 600 ~/.ssh/authorized_keys
exit
```

In the repository's **Settings → Secrets and variables → Actions**, add the following values.

| Kind | Name | Value |
| --- | --- | --- |
| Variable | `DEPLOY_HOST` | The exact hostname or IP the runner uses to make a direct SSH connection to Ubuntu |
| Variable | `DEPLOY_URL` | The public HTTPS URL, for example `https://learn.lyceum-uz.com` |
| Secret | `DEPLOY_SSH_PRIVATE_KEY` | The complete contents of the workstation's `~/.ssh/hybrid_learning_actions` file |
| Secret | `DEPLOY_KNOWN_HOSTS` | The checked Ubuntu SSH host key in `known_hosts` format, using the exact `DEPLOY_HOST` value |

To form the `DEPLOY_KNOWN_HOSTS` value, run the following through a trusted server console or an existing authenticated SSH session. Replace `ubuntu.example.com` with `DEPLOY_HOST`. If your server uses a different host key, use its corresponding `.pub` file.

```bash
DEPLOY_HOST=ubuntu.example.com
sudo awk -v host="$DEPLOY_HOST" '{print host, $1, $2}' /etc/ssh/ssh_host_ed25519_key.pub
```

## 6. Run the first deployment

Once the server and GitHub settings are ready, merge the workflow into `main`. The push triggers **Actions → Deploy to Ubuntu**. You can also run the workflow manually from `main`.

The workflow fast-forwards the server checkout to `origin/main`, runs Composer and Artisan with PHP 8.4, and builds Vite assets with the locked npm dependencies. It briefly puts the site in maintenance mode during updates, applies migrations, rebuilds Laravel's caches, and checks that `/up` and `/login` both return HTTP 200. If a rebuild fails during maintenance, fix the error shown in Actions and rerun the workflow to finish the deployment.

After the first successful run, create the first administrator interactively on Ubuntu. Sign in at `/admin/login` to verify the account.

```bash
cd /var/www/hybrid-learning-platform
sudo -u hybrid-deploy -H php8.4 artisan admin:create
```

For server-side errors, check Laravel's `storage/logs/laravel.log`, `/var/log/nginx/error.log`, and `sudo journalctl -u php8.4-fpm`. Back up the database and `.env` before deploying schema changes.
