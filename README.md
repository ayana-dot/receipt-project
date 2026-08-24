<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## API Endpoints

### Receipts CRUD

- `GET /api/receipts` — lista recibos con paginación de 15 elementos por página
- `POST /api/receipts` — crea un recibo y responde con `201 Created`
- `GET /api/receipts/{receipt}` — muestra un recibo específico
- `PUT /api/receipts/{receipt}` — actualiza un recibo existente
- `DELETE /api/receipts/{receipt}` — elimina un recibo y responde con `204 No Content`

### Crear recibos con `order_id`

`POST /api/receipts` acepta el campo opcional `order_id`.

Cuando se envía `order_id`, el backend consulta `GET http://localhost:8000/api/orders/{id}` en orders-repo y usa los datos de la orden para autocompletar el recibo:

- `number` → `REC-{order_id}-{timestamp}-{random}`
- `issuer_name` → `Orders System`
- `recipient_name` → `customer_name` de la orden
- `amount` → `total` de la orden
- `currency` → `USD`
- `issue_date` → fecha actual
- `notes` → `notes` de la orden o `Generated from order #{order_id}` si la orden no trae notas
- `status` → `issued`

Si el usuario envía datos junto con `order_id`, los campos del usuario tienen prioridad sobre los valores autocompletados por la orden. Por ejemplo, si se envía `amount: 200` junto con `order_id: 5`, se conserva `amount: 200`.

#### Errores al usar `order_id`

- `422 Unprocessable Entity` — si la orden no existe en orders-repo, o si la orden devuelve datos inválidos como `customer_name` nulo, `total` nulo, `total <= 0` o `total` no numérico
- `502 Bad Gateway` — si la API de orders-repo no responde o no puede ser alcanzada

Sin `order_id`, el endpoint mantiene el comportamiento anterior: el cliente debe enviar todos los campos requeridos del recibo.

## Receipt Model

Campos del modelo `Receipt`:

- `id` — entero autoincremental
- `number` — string único, número de recibo
- `issuer_name` — string, nombre de quien emite
- `issuer_tax_id` — string nullable, tax ID del emisor
- `recipient_name` — string, nombre de quien recibe
- `recipient_tax_id` — string nullable, tax ID del receptor
- `amount` — decimal(10,2), monto
- `currency` — string con valor por defecto `USD`
- `issue_date` — date, fecha de emisión
- `notes` — text nullable, notas
- `status` — string con valor por defecto `issued`
- `created_at` / `updated_at` — timestamps

### Monedas aceptadas

`USD`, `EUR`, `ARS`, `BOB`, `BRL`, `CLP`, `COP`, `MXN`, `PEN`, `UYU`

### Estados posibles

- `issued`
- `cancelled`

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
