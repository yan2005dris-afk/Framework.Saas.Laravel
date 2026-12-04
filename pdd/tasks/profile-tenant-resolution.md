# Task: Profile tenant-only resolver for BFF authentication context

Slug: profile-tenant-resolution
Status: active
Date: 2026-12-04

## Context

The BFF needs a trusted tenant UUID before staff login, which may begin without a branch. Profile currently resolves only a tenant+branch slug pair. The BFF must not accept `tenant_id` from the browser, and Identity must not query Profile's database.

## Specs

- **S1**: Add a public `GET /api/v1/tenants/{tenantSlug}` resolver in Restaurant Profile. Return the existing opaque tenant UUID and safe regional context; unknown slugs return 404.
- **S2**: The BFF uses this endpoint to derive tenant context before staff authentication. It passes the UUID to Identity only over the authenticated workload channel. Browser-supplied tenant IDs remain non-authoritative.
- **S3**: Document the endpoint in the Profile OpenAPI contract and add feature coverage for success and unknown tenant.

## Tasks

- [x] T1: Freeze and approve the tenant-only Profile API contract and plan.
- [x] T2: Implement the resolver, route, tests and PDD evidence after approval.
- [x] T3: Verify OpenAPI/PHPUnit/Compose and open a PR to `develop`.

## Log

- L1: Task scaffolded for slug "profile-tenant-resolution": Profile tenant-only resolver for BFF authentication context.
