# Kafka local

Start with `docker compose -f infra/kafka/compose.yml up -d --wait`; use `localhost:9092` from the host or `kafka:29092` on the `microservices` network. The single-node KRaft broker is plaintext, has no ACL/TLS, and retains data in a local volume. It is not production topology.
Topic auto-creation is local-only; production needs explicit provisioning, ACLs, retention, replication and schema policy. Verify PHP connectivity with `php scripts/kafka-smoke.php` in the service template.