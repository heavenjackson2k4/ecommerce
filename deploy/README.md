# Production deployment

This Compose setup runs Laravel, FastAPI, MySQL, Redis, and RabbitMQ on one VPS. Caddy is the only service published to the host; it obtains and renews HTTPS certificates for `APP_DOMAIN`. MySQL, Redis, and RabbitMQ use persistent Docker volumes and are reachable only on the private Compose network. Qdrant is external/managed and is not exposed or managed by this Compose project. Cloudinary and Gemini are external APIs.

## Prepare the host

1. Use Ubuntu 24.04, update it, and install Docker Engine with the Compose plugin from Docker's official Ubuntu repository.
2. Configure the VPS provider firewall and Ubuntu firewall to allow SSH (TCP 22), HTTP (TCP 80), and HTTPS (TCP 443). UDP 443 is optional for HTTP/3. Do not expose MySQL, Redis, or RabbitMQ ports.
3. For production, register a domain and point its DNS A record to the VPS public IPv4. For a temporary IP-only HTTP smoke test, follow [Temporary IP smoke test](#temporary-ip-smoke-test-http-only) instead.
4. For this private GitHub repository, create an SSH deploy key on the VPS, add only its public key to the repository with read-only access, then clone the `main` branch. Never copy the private key into the repository or share it in chat.
5. From the repository root, copy `.env.production.example` to `.env.production`, `deploy/laravel.env.production.example` to `deploy/laravel.env.production`, and `deploy/fastapi.env.production.example` to `deploy/fastapi.env.production`. Set restrictive permissions on these files and keep them out of version control.
6. Replace every example value. Generate database, Redis, RabbitMQ, Laravel-to-FastAPI, Reverb, and Laravel application keys on the VPS. Use alphanumeric Compose passwords (for example `openssl rand -hex 32`) so the MySQL initialization script can safely create the recommendation account.
7. Set `APP_DOMAIN` and `APP_URL` to the registered domain. Use the same `REVERB_APP_KEY` in the Laravel environment file and `VITE_REVERB_APP_KEY` in `.env.production`; set matching Reverb domain, secret, and allowed origin.
8. Configure the external Qdrant host, API key, HTTPS, and port, plus `GEMINI_API_KEY` and the Cloudinary credentials/preset listed below. Do not send these secrets through chat or commit them.

### Install Docker on Ubuntu 24.04

Run as root, or prefix the commands with `sudo`:

```sh
apt-get update
apt-get install -y ca-certificates curl
install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
chmod a+r /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo "${UBUNTU_CODENAME:-$VERSION_CODENAME}") stable" > /etc/apt/sources.list.d/docker.list
apt-get update
apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
docker run --rm hello-world
```

If using UFW, allow SSH before enabling it, then permit only the public web ports:

```sh
ufw allow OpenSSH
ufw allow 80/tcp
ufw allow 443/tcp
ufw allow 443/udp
ufw enable
ufw status verbose
```

Apply the same inbound rules in the VPS provider firewall. Never add public firewall rules for ports 3306, 6379, 5672, or 15672.

### Clone the private repository and prepare environment files

Create an SSH deploy key on the VPS and add its `.pub` value to GitHub repository **Settings → Deploy keys** with read-only access:

```sh
mkdir -p ~/.ssh
chmod 700 ~/.ssh
ssh-keygen -t ed25519 -C "ecommerce-vps-deploy" -f ~/.ssh/ecommerce_deploy_key
cat ~/.ssh/ecommerce_deploy_key.pub
```

After adding the public key in GitHub, configure the key and clone `main`:

```sh
printf 'Host github-ecommerce\n  HostName github.com\n  User git\n  IdentityFile ~/.ssh/ecommerce_deploy_key\n  IdentitiesOnly yes\n' >> ~/.ssh/config
chmod 600 ~/.ssh/config
git clone --branch main git@github-ecommerce:nguyennhathai2505/ecommerce.git /opt/ecommerce
cd /opt/ecommerce
umask 077
cp .env.production.example .env.production
cp deploy/laravel.env.production.example deploy/laravel.env.production
cp deploy/fastapi.env.production.example deploy/fastapi.env.production
chmod 600 .env.production deploy/laravel.env.production deploy/fastapi.env.production
```

Edit those three files on the VPS. Run `openssl rand -hex 32` separately for each database, Redis, RabbitMQ, and service token secret; put each result directly in its environment file. Set `APP_DOMAIN`, `APP_URL`, `SESSION_DOMAIN`, Reverb hosts/origins, and the Qdrant host before building. Keep the shared Laravel/FastAPI service token identical in both application files. The generated `APP_KEY` is added after the image build in the next section.

Compose supplies the private MySQL, Redis, and RabbitMQ service names and credentials to all Laravel/FastAPI processes. The MySQL initialization script creates a separate `ecommerce_recommendation` database and least-privilege `recommendation_app` user on first startup. It runs only when the MySQL data volume is empty. Do not delete the data volumes to retry initialization after data has been written.

## Temporary IP smoke test (HTTP only)

This mode is for a short test only: it has no TLS, so do not use real customer data or credentials in browser sessions. It uses a separate Caddyfile and Compose override; the production HTTPS configuration remains unchanged. Install Docker, clone the repo, prepare the three environment files, and set real secrets as described above first. You also need valid Qdrant credentials for recommendation ingestion.

1. Edit `.env.production` and set `APP_DOMAIN` to the VPS public IPv4. In `deploy/laravel.env.production`, set `APP_URL=http://<VPS_IP>`, `SESSION_SECURE_COOKIE=false`, `REVERB_HOST=<VPS_IP>`, `REVERB_PORT=80`, `REVERB_SCHEME=http`, and `REVERB_ALLOWED_ORIGINS=<VPS_IP>`. Comment out `SESSION_DOMAIN` so the browser uses a host-only cookie.
2. In `deploy/fastapi.env.production`, set `LARAVEL_API_URL=http://<VPS_IP>` and configure the real external Qdrant host, API key, HTTPS, and port. Replace `<VPS_IP>` with the numeric public IPv4, without `http://`.
3. Build and start the private data services with the IP override on every Compose command:

```sh
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml config --quiet
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml build laravel
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml build laravel-web
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml build fastapi
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml up -d mysql redis rabbitmq
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml ps
```

Build the Laravel runtime and Nginx web images with the same Vite build arguments. Laravel renders the asset manifest while Nginx serves the compiled files; a mismatch can make the browser receive 404s for CSS/JS and render the page without styling. On later Blade, CSS, JS, or public asset changes, rebuild both `laravel` and `laravel-web` before recreating them.

4. Generate `APP_KEY` and copy the output into `deploy/laravel.env.production`:

```sh
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml run --rm --no-deps laravel php artisan key:generate --show
```

5. Apply schemas and start the app:

```sh
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml run --rm laravel php artisan migrate --force
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml run --rm laravel php artisan db:seed --class='Database\Seeders\AdminUserSeeder' --force
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml run --rm fastapi python -c "from app.database import Base, engine; import app.models; Base.metadata.create_all(bind=engine)"
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml up -d
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml ps
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml logs --tail=100 caddy laravel fastapi
```

6. After the queue worker is running, enqueue the catalog sync and visit `http://<VPS_IP>`:

```sh
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml run --rm laravel php artisan recommendations:sync-catalog
```

FastAPI's DB check is available at `http://<VPS_IP>/ai/api/v1/health/db`. Keep using both Compose files for logs, restarts, and other commands while testing by IP. When switching to a real domain, set the HTTPS/domain values in the environment files, build and run with only `docker-compose.yml`, and set `SESSION_SECURE_COOKIE=true`.

FastAPI supports Redis username/password and TLS (`REDIS_SSL`); this same-VPS setup uses password authentication without TLS inside the private Docker network. Qdrant uses its API key and HTTPS settings (`QDRANT_API_KEY`, `QDRANT_HTTPS`). Its MySQL connection uses a SQLAlchemy URL object so passwords containing reserved URL characters are handled correctly. Laravel's RabbitMQ package uses its configured host/port credentials; RabbitMQ is not published to the host.

FastAPI uses the Gemini Developer API for chat ranking and embeddings. Set `GEMINI_API_KEY` and use the Gemini model names in the FastAPI environment file. Gemini embeddings are stored in the `products_gemini` Qdrant collection by default; do not mix vectors created by a different embedding model in the same collection. After changing embedding models, re-sync products to generate new vectors.

Laravel calls FastAPI over the internal service URL with the `X-Service-Token` header. Set the same strong random value in Laravel's `FASTAPI_SERVICE_TOKEN` and FastAPI's `SERVICE_API_TOKEN`; do not expose this token to browser code. In Compose, use `http://fastapi:8001` for Laravel's base URL. On local development, use `http://127.0.0.1:8001`.

### Configure Cloudinary

In the Cloudinary Console, copy the product environment's **Cloud name**, **API Key**, and **API Secret** from the account details/API Keys page. Create an upload preset under **Settings → Upload → Upload presets** and set its signing mode to **Signed** because Laravel uploads through the server-side SDK. Use a separate Cloudinary environment/preset for production if you need isolation from development.

On the VPS, set these values in `deploy/laravel.env.production`:

```dotenv
CLOUDINARY_CLOUD_NAME=<cloud-name>
CLOUDINARY_API_KEY=<api-key>
CLOUDINARY_API_SECRET=<api-secret>
CLOUDINARY_UPLOAD_PRESET=<signed-upload-preset-name>
CLOUDINARY_URL=
```

`CLOUDINARY_URL` is optional. Leave it empty when using the four individual settings above; if provided, it takes precedence and must be a valid `cloudinary://API_KEY:API_SECRET@CLOUD_NAME` URL. Keep the API secret server-side only; never put it in `VITE_*`, frontend code, or a browser upload configuration. Laravel reads the upload preset from cached Laravel config, so do not read it directly from `env()` in application code.

For an existing VPS deployment, commit and push the code changes, then edit `deploy/laravel.env.production` on the VPS and set the Cloudinary values there. If switching from an old `CLOUDINARY_URL` to the separate credentials, clear the old URL so it does not override them. Validate the Compose files and rebuild the Laravel runtime and Nginx images sequentially:

```sh
cd /opt/ecommerce
git pull --ff-only origin main
nano deploy/laravel.env.production

docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml config --quiet
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml build laravel
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml build laravel-web
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml up -d --force-recreate laravel laravel-web laravel-worker laravel-scheduler laravel-reverb
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml ps -a
docker compose --env-file .env.production -f docker-compose.yml -f docker-compose.ip.yml logs --tail=100 laravel laravel-web
```

Test an image upload in the admin UI. Do not print or paste the env file into terminal output, logs, or chat. For an env-only update after the code is already deployed, skip `git pull` and image builds, then recreate the Laravel services so they receive the changed env values.

## Recommendation event workflow

### Stage 1 — User interaction

- **Participants:** browser, Laravel web routes, identity middleware.
- **Input:** product view/scroll, cart add/update/remove, search, wishlist add/remove, checkout start/order placement, rating, and recommendation impression/click.
- **Processing:** authenticated events use the server-authenticated customer ID. Guests receive a random, encrypted `anonymous_id` cookie and a Laravel `session_id`. Product views and sampled scrolls are weak signals; cart, wishlist, checkout, rating, and purchase are stronger signals. The browser never supplies a trusted user ID.
- **Output:** a normalized event type and business payload.
- **Reliability:** events are queued only after the relevant business write succeeds. Scroll capture is one sampled event per product page; recommendation impressions are observed once when a card becomes visible.

### Stage 2 — Core event emission

- **Participants:** Laravel controllers/services, `recommendation_outbox`, queue worker.
- **Input:** the interaction and its user/session/anonymous identity.
- **Processing:** Laravel stores `event_id`, `type`, UTC `timestamp`, `user_id`, `session_id`, `anonymous_id`, `payload`, and `version` in the same DB transaction as cart, wishlist, or order changes. The after-commit job publishes to RabbitMQ; a scheduled scanner requeues unpublished or stale outbox records.
- **Output:** a versioned event envelope ready for the broker.
- **Reliability:** the outbox UUID is unique. Queue retry/backoff plus the scheduled scanner cover transient outages. Delivery is at least once: a publish followed by a crash before `published_at` may redeliver, so consumers must deduplicate by `event_id`.

### Stage 3 — Message transport

- **Participants:** Laravel publisher, RabbitMQ topic exchange `ecommerce.events`, durable `recommendation_events` queue, retry queue, and `recommendation_events.dlq`.
- **Input:** persistent JSON messages routed by event type (for example `cart.added` and `order.placed`).
- **Processing:** RabbitMQ holds messages while FastAPI is offline. Failed consumer messages are retried up to five times with a TTL delay, then sent to the DLQ. Main-queue messages have a one-day TTL; DLQ messages are retained for 30 days.
- **Output:** ordered messages to the FastAPI consumer.
- **Reliability:** publisher confirms, durable exchange/queues, persistent messages, and consumer acknowledgements after DB commit. A single consumer preserves main-queue delivery order except where delayed retries allow later events to pass. Horizontal consumers may also reorder one user's events. DLQ messages need inspection and deliberate replay.

### Stage 4 — FastAPI consume and recommendation pipeline

- **Participants:** RabbitMQ consumer, FastAPI event/inbox models, SQLAlchemy, MySQL, Qdrant, Gemini, Redis, recommendation API.
- **Input:** a versioned RabbitMQ event and its optional product snapshot.

1. Validate the Pydantic event envelope and deduplicate through the unique `interaction_events.event_id`.
2. Enrich from recent authenticated/anonymous events and the synchronized product feature data. Session and identity are retained for guest history.
3. Retrieve Qdrant candidates using vector similarity with category, price-range, active-product, and positive-stock filters.
4. Exclude duplicates and interacted/purchased products; rerank candidates with existing Gemini ranking rules.
5. Use Gemini for concise explanations when configured. If Gemini/Qdrant retrieval is unavailable, use popular in-stock feature records; Laravel also keeps its related-product fallback.
6. Persist the recommendation rows with identity, context, score, and ten-minute expiry.
7. This version uses pull delivery, so it does not publish recommendation-result events back to Laravel. A Reverb/WebSocket push path can be added separately if a real-time client update is required.

- **Output:** deduplicated behavior history, product features/vectors, and cached/persisted recommendation items. The consumer persists behavior; the retrieval/ranking steps run when Laravel pulls recommendations.
- **Reliability:** the consumer ACKs only after the inbox and authenticated interaction writes commit. Redis cache keys are invalidated after new behavior. Schema-invalid events go directly to DLQ; processing failures use the bounded retry queue.

### Stage 5 — Core delivery

- **Participants:** Laravel `RecommendationService`, FastAPI pull API, Redis, product models and Blade views.
- **Input:** personalized or similar-product request for the current customer/guest.
- **Processing:** Laravel requests up to four items; FastAPI caches results for ten minutes. After checkout, the order response returns only a seed product ID and the browser separately calls `GET /recommendations/pull`. Laravel hydrates IDs against active products, images, variants, stock, and category data before rendering. If RAG is unavailable or has no usable result, checkout falls back to up to four recently created, active, in-stock products from the seed product's category; product detail retains its related-product fallback.
- **Output:** full product cards with image, name, category, price, color/size, stock, and explanation.
- **Reliability:** recommendations do not participate in the cart/order transaction. FastAPI calls have short timeouts; a recommendation outage does not undo a successful shopping action. Pull results can be stale until the event consumer invalidates their cache.

### Stage 6 — Feedback loop

- **Participants:** recommendation cards in Laravel, feedback route, outbox, RabbitMQ, FastAPI.
- **Input:** `recommendation.impressed` and `recommendation.clicked` events; authenticated product ratings can be sent to `POST /customer/products/{product}/rating`.
- **Processing:** feedback goes through the same outbox and deduplication path and informs future ranking.
- **Output:** measurable impression, click, and rating signals.
- **Reliability:** feedback requests are CSRF-protected and throttled. The rating route records recommendation feedback; this repository does not yet have a separate product-review domain/table.

### Run the event pipeline locally (Windows)

Use the existing local MySQL/Redis/Qdrant services and a local RabbitMQ broker. If RabbitMQ is not already running, one option is:

```powershell
docker run -d --name ecommerce-rabbitmq -p 5672:5672 -p 15672:15672 rabbitmq:3-management
```

Set matching RabbitMQ host, port, username, password, vhost, queue, and exchange values in Laravel and FastAPI `.env` files. For Docker RabbitMQ, create a non-guest user for host clients and grant it access to the chosen vhost; the built-in `guest` account is restricted to localhost by default. Set the same internal service token in Laravel and FastAPI. Keep actual credentials in `.env`, not `.env.example`.

For an existing FastAPI database, apply `fastapi/sql/upgrade_recommendation_events.sql` once. For a new database, create the mapped tables from `C:\ecommerce-project\fastapi`:

```powershell
python -c "from app.database import Base, engine; import app.models; Base.metadata.create_all(bind=engine)"
```

Then run the Laravel migration:

```powershell
Set-Location C:\ecommerce-project\laravel
php artisan migrate
php artisan recommendations:sync-catalog
```

The catalog command creates outbox events for active and inactive products; keep the Laravel queue worker running so FastAPI can populate product features and Qdrant vectors. Run it again after bulk catalog or inventory imports.

Run each process in a separate terminal:

```powershell
# Laravel, from C:\ecommerce-project\laravel
php artisan queue:work database --queue=recommendations --tries=10
php artisan schedule:work

# FastAPI, from C:\ecommerce-project\fastapi
uvicorn app.main:app --host 127.0.0.1 --port 8001
python -m app.workers.event_consumer
```

The queue worker publishes the outbox to RabbitMQ; the FastAPI consumer must run separately from Uvicorn. Verify by viewing a product, adding/removing a cart item, searching, adding/removing a wishlist item, and placing an order; then check `recommendation_outbox.published_at`, FastAPI's `interaction_events`, RabbitMQ's queue/DLQ, and the cards rendered on the product/checkout page.

To replay an outbox event after correcting a transient processing issue, run `php artisan recommendations:replay-event <event_id>` from the Laravel directory. It republishes the original event ID; FastAPI's inbox dedupe prevents duplicate interactions if the original was already committed.

## Build and start

```sh
docker compose --env-file .env.production config --quiet
docker compose --env-file .env.production build laravel
docker compose --env-file .env.production build laravel-web
docker compose --env-file .env.production build fastapi
docker compose --env-file .env.production up -d mysql redis rabbitmq
docker compose --env-file .env.production ps
```

Run builds sequentially to reduce peak memory use on a small VPS. Wait until MySQL, Redis, and RabbitMQ are healthy before continuing.

After the Laravel image is built, generate an application key and copy the output into `APP_KEY` in `deploy/laravel.env.production`:

```sh
docker compose --env-file .env.production run --rm --no-deps laravel php artisan key:generate --show
```

Apply the Laravel schema, initialize the FastAPI tables, then start the application services:

```sh
docker compose --env-file .env.production run --rm laravel php artisan migrate --force
docker compose --env-file .env.production run --rm fastapi python -c "from app.database import Base, engine; import app.models; Base.metadata.create_all(bind=engine)"
docker compose --env-file .env.production up -d
docker compose --env-file .env.production ps
docker compose --env-file .env.production logs --tail=100 caddy laravel fastapi
```

This creates schemas only; import or create the product catalog before expecting product pages and recommendations to contain real data. Do not run `php artisan db:seed --force` without reviewing the default seeder, which creates a test user. To create only the admin account, set a unique `ADMIN_SEED_PASSWORD` in `deploy/laravel.env.production` and run the dedicated seeder below.

The admin seeder creates or updates `admin@example.com` with the configured password and admin role. Running it again resets that account's password to the current `ADMIN_SEED_PASSWORD`. The seeded password is read through `config('services.admin_seed.password')`; the seeder fails explicitly if the setting is empty.

Once the queue worker is running, seed the product snapshot outbox so Qdrant receives catalog features and stock:

```sh
docker compose --env-file .env.production run --rm laravel php artisan recommendations:sync-catalog
```

For future releases, apply Laravel migrations explicitly before restarting app services. For ongoing FastAPI schema changes, introduce and run a migration tool (for example Alembic) rather than relying on `create_all`.

The website is served at `https://APP_DOMAIN`; FastAPI is reverse-proxied under `https://APP_DOMAIN/ai/` (for example `/ai/api/v1/health/db`), and Reverb WebSockets use the same domain. App containers have no published host ports.

## Release and operations

This small single-VPS setup builds images locally (`IMAGE_PREFIX=ecommerce`, `IMAGE_TAG=local`). For repeatable releases, build and test immutable images in CI, then deploy the same tag. Back up the MySQL data volume and any required RabbitMQ state independently; Cloudinary stores media separately. Keep the Compose env files and Caddy's `caddy_data` volume persistent and protected. Monitor disk space, container health, and logs; do not run database migrations automatically in the web container's startup command. A 4 GB VPS is suitable for a low-traffic initial deployment; monitor memory and consider moving MySQL or RabbitMQ to managed services if memory pressure occurs.
