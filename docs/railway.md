# Run LuckyForge ERP on Railway

Use an empty MySQL service and a single web replica for the first deployment. Back up existing data before applying migrations. The original development database is excluded from this repository.

1. Add MySQL to a Railway project. Create a service from `Luckycoderhub/luckyforge-erp` on `main`. Keep the repository root as the build context.
2. Attach a volume at `/var/www/html/storage/app` for public and private uploads. Enable backups for both MySQL and the volume.
3. Generate a domain under Networking. Generate a unique key locally with `php artisan key:generate --show` and save it as a Railway secret. Keep this key stable across deploys.
4. Set the variables below. Replace the URL and key. Adjust references if the database service has a different name.

```dotenv
APP_NAME="LuckyForge ERP"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.up.railway.app
APP_KEY=<generated-key>
LOG_CHANNEL=stderr
DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
MAIL_MAILER=log
```

5. Deploy. The Docker build installs PHP dependencies and compiles Vite assets. At startup the service prepares upload storage, applies pending migrations and starts Apache on Railway's port. Railway checks `/up`. Inspect the deployment log for migration failures.
6. Open an interactive Railway SSH session in the web service. Run `php artisan luckyforge:admin` once. Enter the administrator's name, email and a unique password at the prompts. This command initializes roles and permissions and refuses to run when users exist.
7. Check `/up` and `/login` over HTTPS. Sign in, configure company details, tax rates, units and warehouses, then test a file upload across a redeployment. Keep the demo gate off until you configure and test mail delivery.

The demo OTP service uses PHPMailer directly. Configure `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` and `DEMO_SALES_EMAIL` with an authorized SMTP account and a monitored inbox. Verify your plan allows outbound SMTP. Keep secrets in service variables.

See Railway's [config reference](https://docs.railway.com/config-as-code/reference) and [volume guide](https://docs.railway.com/guides/volumes).


## Enable the recruiter demo

The web service can host a small, read-only SQLite demo using its existing PHP runtime. It requires no extra service. The published Railway portfolio service defaults both demo switches on only when RAILWAY_ENVIRONMENT_NAME is production and RAILWAY_PUBLIC_DOMAIN is luckyforge-erp-production.up.railway.app. Explicit flags take precedence. Other deployments default both switches off. Startup clears cached Laravel configuration and logs only the effective demo flags and cache status. If setup or read-only checks fail, the demo stays unavailable. The normal login stays available without a demo database.

To activate the demo manually or on a different domain, follow these steps.

1. In the existing Railway project, select the production **LuckyForge ERP web service**. Leave MySQL, the storage volume, `APP_KEY`, and all other variables unchanged. Add these three variables and deploy the changes.

```dotenv
DEMO_MODE=true
DEMO_LOGIN_ENABLED=false
DEMO_READ_ONLY=true
```

2. The startup script runs the following idempotent command as the web user on every boot with `DEMO_MODE=true`. Check deployment logs for **Isolated demo verified**. To repeat the check from an SSH shell running as root inside the web service, run the second command below instead of the first.

```sh
# Local development or an existing www-data shell
php artisan luckyforge:demo-setup

# Railway web container, from a root shell
cd /var/www/html
su -s /bin/sh www-data -c 'php artisan luckyforge:demo-setup'
```

3. Set `DEMO_LOGIN_ENABLED=true` and deploy again. The new container builds its own demo file automatically. Confirm the log shows `Demo mode=1 login=1 read_only=1 config_cached=0`, [the public landing page](https://luckyforge-erp-production.up.railway.app/demo) opens the protected demo via POST, `/up` returns 200 and `/login` displays **Interactive Demo**. Select a role, check its fictional dashboard, switch roles, and exit. Confirm a staff login still follows the normal OTP policy.

4. To disable public access, set `DEMO_LOGIN_ENABLED=false` and redeploy. Existing demo sessions lose workspace access on their next request. Set `DEMO_MODE=false` as well to skip initialization. Leave `DEMO_READ_ONLY=true`. Turning it off disables the demo.

### Isolation and recovery

The application opens `storage/framework/luckyforge-preview-v1.sqlite` in read-only mode for requests. The file lives outside the public directory and the persistent upload volume. It is rebuilt from fictional fixtures on new containers. Demo setup uses PDO SQLite directly and never seeds the business database. Production sessions and throttling continue to use Laravel's configured stores. Do not run the ordinary development seeder in production.

A missing SQLite driver, unsafe path, wrong database marker, missing profile or incomplete report set prevents access. Check the web user's permissions on `storage/framework`, confirm `php -m` lists `pdo_sqlite`, and redeploy a clean web container. Never point the demo at a production database or copy real records into the fixtures.

For local preview use the same three variables in your local environment, enable both switches, then run `php artisan luckyforge:demo-setup`. Build the assets with `npm run build` and start the app as described in the README.
