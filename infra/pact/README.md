# Pact provider verification

The `service-template` provider is verified against the checked-in HTTP and async consumer pacts. The PHPUnit provider test starts the Laravel template as a real PHP HTTP server. Its test-only router exposes the Pact message callback; application routes remain unchanged.

## Local verification with a temporary Broker

Run from the repository root. The Broker uses persistent Docker volume `pact-postgres`. Create `infra/pact/.env` locally with `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD`, `PACT_BROKER_DATABASE_ADAPTER`, `PACT_BROKER_DATABASE_NAME`, `PACT_BROKER_DATABASE_USERNAME`, `PACT_BROKER_DATABASE_PASSWORD`, `PACT_BROKER_BASIC_AUTH_USERNAME`, `PACT_BROKER_BASIC_AUTH_PASSWORD`, `PACT_BROKER_USERNAME`, `PACT_BROKER_PASSWORD`, and `PACT_BROKER_BASE_URL`. Use the same local credentials for the matching database and Broker fields, and set the Broker URL to `http://broker:9292`. The local env file is ignored by Git.

```sh
export PACT_BROKER_PORT=9292
docker compose -f infra/pact/compose.yml up -d --wait postgres broker

# Generate current pacts in the shared contract directory, then publish both consumers.
docker compose -f infra/pact/compose.yml --profile verify run --rm provider-test \
  ./vendor/bin/phpunit tests/Contracts/ConsumerContractsTest.php
docker compose -f infra/pact/compose.yml --profile tools run --rm cli \
  publish /pacts --consumer-app-version local --branch local

# Verify from the Broker and publish provider verification results.
docker compose -f infra/pact/compose.yml --profile verify run --rm provider-test \
  ./vendor/bin/phpunit tests/Contracts/ProviderContractsTest.php

# Gate the exact provider version recorded above.
docker compose -f infra/pact/compose.yml --profile tools run --rm cli \
  can-i-deploy --pacticipant service-template-http --version local
docker compose -f infra/pact/compose.yml --profile tools run --rm cli \
  can-i-deploy --pacticipant service-template-events --version local
```

The verifier and CLI join the Broker's Compose network, so the flow does not depend on host DNS or special gateway mapping. Stop and remove the local stack with `docker compose -f infra/pact/compose.yml down` (add `-v` to discard its Broker database).

The local gate checks the exact published version against all known pact relationships but does not model a deployment environment. Pact Broker warns about this because a production release gate should pass `--to <environment>` and record successful releases with `record-deployment`. Configure the same environment naming across services when using a shared Broker.

The official Pact Broker CLI image is pinned to `0.9.0`; the Broker server image is pinned to `3.0.0-pactbroker2.121.2` using the current image tag scheme. The workflow uses a fresh local Broker by default, including for forked pull requests. Configure repository or organization secrets `PACT_BROKER_BASE_URL`, `PACT_BROKER_USERNAME`, and `PACT_BROKER_PASSWORD` to publish to a shared Broker and gate against versions published by other services. Without those secrets, each CI run can verify its own generated pacts but cannot establish compatibility with other services' independently published versions. The local stack's database password is `PACT_BROKER_DATABASE_PASSWORD`. Never put these values in the repository. This repository does not provision a hosted Broker or credentials, so no remote publication or external deployment decision is implied by a local run.

## References

- [Pact PHP provider verification](https://docs.pact.io/implementation_guides/php/docs/provider)
- [Pact PHP message provider protocol](https://docs.pact.io/implementation_guides/php/docs/messages)
- [Pact Broker Docker deployment](https://docs.pact.io/pact_broker/docker_images)
- [Pact Broker CLI](https://docs.pact.io/implementation_guides/cli/pact-broker-cli)
- [can-i-deploy](https://docs.pact.io/pact_broker/can_i_deploy)
