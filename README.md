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

## API de Receipts

La API está disponible en `http://localhost:8000`.

### Endpoints

| Método | Ruta | Descripción | Códigos de respuesta |
|---|---|---|---|
| GET | `/api/receipts` | Lista paginada de receipts (15 por página). Filtros: `status` y `customer_name`. | 200 |
| POST | `/api/receipts` | Crear un receipt. | 201, 422 |
| GET | `/api/receipts/{receipt}` | Mostrar un receipt específico. | 200, 404 |
| PUT | `/api/receipts/{receipt}` | Actualizar un receipt completo. | 200, 404, 422 |
| PATCH | `/api/receipts/{receipt}` | Actualizar parcialmente un receipt. | 200, 404, 422 |
| DELETE | `/api/receipts/{receipt}` | Eliminar un receipt. | 204, 404 |

### Modelo Receipt

| Campo | Tipo | Detalle |
|---|---|---|
| `id` | int | Identificador del registro. |
| `number` | string | Único, max 50. Ej: `REC-0001`. |
| `customer_name` | string | Nombre del cliente, max 255. |
| `customer_email` | string|null | Email del cliente, válido. |
| `amount` | decimal(8,2) | Monto entre `0` y `999999.99`. |
| `currency` | string | Default `USD`. Valores permitidos: `USD`, `EUR`, `COP`, `MXN`. |
| `status` | string | Default `pending`. Valores permitidos: `pending`, `paid`, `cancelled`. |
| `issued_at` | datetime ISO 8601 | Fecha de emisión. |
| `notes` | text|null | Notas opcionales. |
| `created_at` | timestamp | Fecha de creación. |
| `updated_at` | timestamp | Fecha de actualización. |

### Ejemplo de input para POST `/api/receipts`

```json
{
  "number": "REC-0001",
  "customer_name": "Juan Pérez",
  "customer_email": "juan@example.com",
  "amount": 150.0,
  "currency": "USD",
  "status": "pending",
  "issued_at": "2025-01-15T10:30:00",
  "notes": "Pago mensual"
}
```

### Ejemplo de output `ReceiptResource`

```json
{
  "data": {
    "id": 1,
    "number": "REC-0001",
    "customer_name": "Juan Pérez",
    "customer_email": "juan@example.com",
    "amount": "150.00",
    "currency": "USD",
    "status": "pending",
    "issued_at": "2025-01-15T10:30:00.000000Z",
    "notes": "Pago mensual",
    "created_at": "2025-01-15T10:30:00.000000Z",
    "updated_at": "2025-01-15T10:30:00.000000Z"
  }
}
```

### Ejemplo de lista paginada `GET /api/receipts`

```json
{
  "data": [
    "...array de ReceiptResource..."
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 5
  },
  "links": {
    "...": "..."
  }
}
```

### Validaciones

#### POST `/api/receipts`

- `number`: required, string, max 50, unique:receipts
- `customer_name`: required, string, max 255
- `customer_email`: nullable, email
- `amount`: required, decimal con 0 a 2 decimales, min 0, max 999999.99
- `currency`: required, in:USD,EUR,COP,MXN
- `status`: sometimes, in:pending,paid,cancelled
- `issued_at`: required, date
- `notes`: nullable, string

#### PUT/PATCH `/api/receipts/{receipt}`

- PATCH soporta actualización parcial.
- Todos los campos son `sometimes`, excepto `notes` que es `nullable` y `status` que es `sometimes`.
- `number` aplica `unique` ignorando el ID actual.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
