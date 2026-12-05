# Restaurant Web

This directory contains the existing Laravel 13 application for the restaurant SaaS. It keeps its current routes, Blade/Livewire interface, migrations and PostgreSQL-backed runtime; this reorganization only changes its repository path.

Use the repository root [README](../../../README.md) for Docker setup and local commands. The root Compose file mounts this directory as `/var/www/html` and keeps the existing named dependency and database volumes.

The application can evolve into the restaurant web app/BFF boundary described in [the microservices architecture](../../../docs/architecture/microservices-kafka.md); this move does not extract domain behavior into the independent services.
