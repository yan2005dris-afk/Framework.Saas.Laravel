# Task: Reservas de mesas multitenant

Slug: reservas-mesas-restaurante
Status: active
Date: 2026-12-04

## Context

Work unit derivado del plan aprobado operaciones-restaurante-multitenant. Implementa S4 y los controles S5 para disponibilidad y gestión de reservas de mesa, en paralelo con pedidos públicos.

## Specs

S1. Disponibilidad y creación de reservas: Permitir consultar disponibilidad por fecha, duración y comensales, asignar mesa con capacidad suficiente y crear reservas públicas en el subdominio del tenant. Evitar reservas solapadas concurrentes con transacción y bloqueo.
S2. Gestión interna de reservas: Permitir a personal autorizado listar y gestionar reservas del tenant, incluyendo confirmar/cancelar/completar; mantener aislamiento de tenant, estados validados y pruebas de concurrencia.

## Tasks

- [ ] T1: Implementar reservas sin doble asignación: Crear modelos/migraciones/controladores/vistas requeridos y pruebas Feature para disponibilidad, solapamientos, carreras concurrentes, permisos y aislamiento. Usa Blade/Livewire/Alpine existente, no React/Vue. SmartBooking es solo referencia; no copies módulos enteros.

## Log

- L1: Task scaffolded for slug "reservas-mesas-restaurante": Reservas de mesas multitenant.
