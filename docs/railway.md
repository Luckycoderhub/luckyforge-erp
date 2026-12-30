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
