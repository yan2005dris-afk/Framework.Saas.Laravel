# Laravel service template

Minimal Laravel 13/PHP 8.4, PHP-FPM, Nginx, `/up`, versioned health API and `rdkafka`. No domain routes or shared database: concrete services own their storage, migrations, secrets and authorization.

```sh
docker compose -f infra/kafka/compose.yml up -d --wait
LOCAL_UID=$(id -u) LOCAL_GID=$(id -g) docker compose -f src/services/_template/compose.yml --profile test run --rm test
export APP_KEY="base64:$(openssl rand -base64 32)"
docker compose -f src/services/_template/compose.yml up -d --build --wait
curl --fail http://localhost:8080/up
curl --fail http://localhost:8080/api/v1/health
docker compose -f src/services/_template/compose.yml exec -T app php scripts/kafka-smoke.php
```