# Docker Instructions — stateful-laravel-app

## Overview

This is a Laravel 10 PHP application served by Apache 2.4 + PHP-FPM 8.2 on Amazon Linux 2023.
The container exposes port **80** for HTTP traffic.

---

## Build

From the root of the extracted source directory:

```bash
docker build -t stateful-laravel-app .
```

---

## Run

```bash
docker run -d \
  -p 8080:80 \
  -e APP_KEY=base64:<your-generated-key> \
  -e APP_ENV=production \
  -e APP_DEBUG=false \
  -e DB_HOST=<your-db-host> \
  -e DB_PORT=3306 \
  -e DB_DATABASE=stateful_app \
  -e DB_USERNAME=<your-db-user> \
  -e DB_PASSWORD=<your-db-password> \
  --name stateful-laravel-app \
  stateful-laravel-app
```

The application will be available at: http://localhost:8080

### Generate an APP_KEY

```bash
php artisan key:generate --show
# or
echo "base64:$(openssl rand -base64 32)"
```

---

## Environment Variables

| Variable           | Required | Description                                              |
|--------------------|----------|----------------------------------------------------------|
| `APP_NAME`         | No       | Application name (default: StatefulLaravelApp)           |
| `APP_ENV`          | Yes      | Environment: `production`, `local`, etc.                 |
| `APP_KEY`          | Yes      | Laravel encryption key (base64-encoded 32-byte string)   |
| `APP_DEBUG`        | No       | Enable debug mode: `true` or `false`                     |
| `APP_URL`          | No       | Base URL of the application                              |
| `SESSION_DRIVER`   | No       | Session backend: `file`, `redis`, `database`, `cookie`   |
| `SESSION_LIFETIME` | No       | Session TTL in minutes (default: 120)                    |
| `CACHE_DRIVER`     | No       | Cache backend: `file`, `redis`, `memcached`              |
| `QUEUE_CONNECTION` | No       | Queue driver: `sync`, `database`, `sqs`                  |
| `FILESYSTEM_DISK`  | No       | Storage disk: `local`, `s3`                              |
| `LOG_CHANNEL`      | No       | Logging channel: `daily`, `single`, `stderr` (recommended for containers) |
| `DB_CONNECTION`    | No       | Database driver (default: `mysql`)                       |
| `DB_HOST`          | Yes      | Database host                                            |
| `DB_PORT`          | No       | Database port (default: 3306)                            |
| `DB_DATABASE`      | Yes      | Database name                                            |
| `DB_USERNAME`      | Yes      | Database username                                        |
| `DB_PASSWORD`      | Yes      | Database password                                        |

> **Security note:** `APP_KEY` and `DB_PASSWORD` are secrets. For ECS deployments, use
> [AWS Secrets Manager with ECS](https://docs.aws.amazon.com/AmazonECS/latest/developerguide/secrets-envvar-secrets-manager.html)
> to inject them securely. For EKS, use
> [Kubernetes Secrets with KMS encryption](https://docs.aws.amazon.com/eks/latest/userguide/security-k8s.html).

---

## Persistent Storage

The following paths should be mounted as persistent volumes in production:

| Container Path                        | Purpose                                  |
|---------------------------------------|------------------------------------------|
| `/var/www/html/storage/app`           | Uploaded files and generated reports     |
| `/var/www/html/public/uploads`        | Publicly accessible uploaded files       |
| `/var/www/html/storage/framework/sessions` | File-based sessions (if `SESSION_DRIVER=file`) |

Example with Docker volumes:

```bash
docker run -d \
  -p 8080:80 \
  -v laravel-storage:/var/www/html/storage/app \
  -v laravel-uploads:/var/www/html/public/uploads \
  -e APP_KEY=base64:<your-key> \
  -e APP_ENV=production \
  -e DB_HOST=<your-db-host> \
  -e DB_DATABASE=stateful_app \
  -e DB_USERNAME=<your-db-user> \
  -e DB_PASSWORD=<your-db-password> \
  --name stateful-laravel-app \
  stateful-laravel-app
```

---

## ECS / Container Logging Recommendation

Set `LOG_CHANNEL=stderr` at runtime so Laravel logs are written to stdout/stderr and captured by CloudWatch Logs:

```bash
-e LOG_CHANNEL=stderr
```

---

## API Endpoints

| Method | Path                          | Description                        |
|--------|-------------------------------|------------------------------------|
| POST   | `/api/cart/add`               | Add item to session cart           |
| GET    | `/api/cart`                   | View cart contents                 |
| DELETE | `/api/cart`                   | Clear cart                         |
| POST   | `/api/files/upload`           | Upload a file                      |
| GET    | `/api/files/{filename}`       | Download a file                    |
| GET    | `/api/files`                  | List uploaded files                |
| GET    | `/api/dashboard`              | Get dashboard stats                |
| PUT    | `/api/dashboard/preferences`  | Update dashboard preferences       |
| POST   | `/api/reports/generate`       | Generate a report                  |
| GET    | `/api/reports/download/{file}`| Download a report                  |
| GET    | `/api/reports`                | List generated reports             |
