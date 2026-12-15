# SkillBridge

A student skill-exchange platform: *I teach what I know, and I learn what I need.*

Built with Laravel 12 and MySQL. Full documentation: **[SKILLBRIDGE_DOCUMENTATION.md](SKILLBRIDGE_DOCUMENTATION.md)**.

## Quick start (XAMPP)

```powershell
composer install
cp .env.example .env
php artisan key:generate
# configure your database in .env, then:
php artisan migrate --seed
php artisan serve
```

## Documentation

Full technical documentation (schema, models, services, routes) is in [`SKILLBRIDGE_DOCUMENTATION.md`](SKILLBRIDGE_DOCUMENTATION.md).
