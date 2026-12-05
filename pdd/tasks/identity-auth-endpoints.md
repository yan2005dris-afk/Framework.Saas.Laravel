# Task: Identity: registro e inicio de sesión

Slug: identity-auth-endpoints
Status: active
Date: 2026-12-04

## Context

Implementar en cortes apilados el primer flujo HTTP usable del servicio Identity para autenticación por tenant, consumiendo el núcleo JWT de #42, refresh persistence de #43 y enforcement mTLS de #44.

## Specs

S1. Customer register/login scoped by tenant: PR1 expone registro e inicio de sesión customer con email único por tenant; usa contexto del BFF autenticado con mTLS, sin confiar en datos autoritativos enviados por el browser. Login solo retorna access JWT; PHP-FPM solo comparte red interna con Nginx.
S2. Staff login with separate scopes: PR2 autentica personal con roles ya provisionados y emite solo scopes existentes; ningún flujo público crea ni eleva cuentas staff.
S3. Argon2id password storage: PR1 configura Laravel Hash para Argon2id y parámetros ajustables con límites; PHP 8.4 runtime verificado; migración segura de hashes legacy solo si existen registros legacy.
S4. Refresh/logout and abuse protections: PR1 aplica throttling y anti-enumeración a customer auth. PR2 integra endpoints rotativos de refresh/logout, limita intentos y revoca idempotentemente.
S5. Contracts and verification: PR1 cubre customer auth en OpenAPI/features. PR2 verifica Pact HTTP/provider y features de staff scopes, refresh/replay/logout.

## Tasks

- [x] T1: Argon2id fail-closed, migración de perfil customer, registro/login customer por tenant, throttling y tests feature; PR1 a `develop` (<600 líneas).
- [x] T2: Login staff con scopes existentes, endpoints refresh/logout, Pact HTTP/provider y actualización del gate de contratos; PR2 apilado sobre PR1.

## Log

- L2: Unidades separadas para respetar el máximo de diff; PR1 es customer auth/Argon2id, PR2 depende de PR1 para staff auth, refresh/logout y Pact.
- L3: T1 completado; final: 23 tests/118 assertions en PHP 8.4.28. Runtime y Argon2id registrados en `pdd/progress/identity-auth-endpoints-apply.md`.
- L4: T2 completado; provider Pact (8 interacciones) y suite Identity pasan con 27 tests/165 assertions en PHP 8.4.28; diff PR2: 539 líneas contando modificaciones y archivos nuevos.
