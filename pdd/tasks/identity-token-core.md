# Task: Identity signed access tokens and refresh-token storage

Slug: identity-token-core
Status: active
Date: 2026-12-04

## Context

Identity's HTTP auth contract is merged in PR #41, but the service has no JWT signing library or refresh-token persistence. The full authentication cut would exceed the repository's 600-line PR limit, so this work adds testable token primitives only; HTTP routes and runtime mTLS enforcement remain a later cut.

## Specs

- **S1**: Add signed access JWT issuance with an allowlisted RS256 algorithm, `kid`, issuer and the exact common `restaurant-services` audience. Default access lifetime is 300 seconds and is configurable.
- **S2**: Persist opaque refresh-token families and individual token hashes. Default absolute family lifetime is 30 days and is configurable. Successful rotation consumes one token and creates another atomically; reuse of a consumed token revokes its family; logout revokes idempotently.
- **S3**: Keep raw refresh tokens out of persistence and logs. Tokens use 256 bits of CSPRNG entropy; persistence stores only SHA-256 hashes.
- **S4**: Add unit/integration coverage for JWT claims/signature, token expiry, refresh rotation, replay revocation, and logout. Do not add public HTTP endpoints in this cut.

## Tasks

- [x] T1: Human approval of token-core plan.
- [x] T2: Add maintained JWT dependency/configuration and access-token issuer.
- [x] T3: Add refresh-family/token persistence and atomic rotation/revocation service.
- [x] T4: Run Identity test profile, Compose config, `git diff --check`, review and PR-size gate; open PR #43 to `develop`.

## Log

- L1: Task scaffolded for slug "identity-token-core": Identity signed access tokens and refresh-token storage.
