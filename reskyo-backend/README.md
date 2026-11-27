# RESKYO Backend

Laravel 12 REST API and Livewire dashboard for the RESKYO emergency reporting and
responder dispatch system.

Setup, environment variables, demo accounts, and test commands are documented in
the repository root [README](../README.md).

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Dashboard: `http://127.0.0.1:8000` · API: `http://127.0.0.1:8000/api`
