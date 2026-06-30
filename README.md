# FinTrack API

API REST para gestión de finanzas personales, desarrollada con Laravel 13, PostgreSQL y autenticación por tokens con Laravel Sanctum.

**Materia:** INF560 — Desarrollo Web Backend  
**Autor:** Clyder Remmy Moreira Quispe (Remmy002)  

---

## Stack tecnológico

- Laravel 13
- PHP 8.5
- PostgreSQL (driver pgsql)
- Laravel Sanctum (autenticación por tokens)
- PHPUnit (tests automatizados)

---

## Características

- Registro, login y logout con tokens Sanctum
- Token abilities (tokens de solo lectura vs. lectura/escritura)
- Rate limiting (60 req/min autenticado, 10 req/min anónimo)
- CRUD completo de categorías y transacciones
- Aislamiento de datos por usuario (cada usuario solo ve/edita lo suyo)
- Validación con Form Requests
- API Resources para formato de salida consistente
- Filtros y paginación en listado de transacciones
- Endpoint de resumen financiero (ingresos, egresos, balance)
- 23 tests automatizados con PHPUnit

---

## Instalación

**1. Clonar el repositorio:**

```bash
git clone https://github.com/Remmy002/fintrack-api.git
cd fintrack-api
```

**2. Instalar dependencias:**

```bash
composer install
```

**3. Copiar el archivo de entorno y generar la key:**

```bash
cp .env.example .env
php artisan key:generate
```

**4. Configurar la base de datos en `.env`:**

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=fintrack_api
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_contraseña

**5. Crear la base de datos en PostgreSQL:**

```bash
psql -U postgres -h localhost -c "CREATE DATABASE fintrack_api;"
```

**6. Ejecutar las migraciones:**

```bash
php artisan migrate
```

**7. Levantar el servidor:**

```bash
php artisan serve
```

La API estará disponible en `http://127.0.0.1:8000/api`.

---

## Ejecutar los tests

**1. Crear la base de datos de pruebas:**

```bash
psql -U postgres -h localhost -c "CREATE DATABASE fintrack_api_testing;"
```

**2. Configurar las credenciales en `phpunit.xml` (sección `<php>`):**

```xml
<env name="DB_CONNECTION" value="pgsql"/>
<env name="DB_DATABASE" value="fintrack_api_testing"/>
<env name="DB_USERNAME" value="postgres"/>
<env name="DB_PASSWORD" value="tu_contraseña"/>
```

**3. Correr la suite:**

```bash
php artisan test
```

Resultado esperado: 23 tests, 0 fallos.

---

## Endpoints

### Autenticación

| Método | Endpoint | Auth | Descripción |
|--------|----------|------|-------------|
| POST | `/api/register` | No | Registra un usuario, devuelve token con todas las abilities |
| POST | `/api/login` | No | Inicia sesión, devuelve token con todas las abilities |
| POST | `/api/login/read-only` | No | Inicia sesión, devuelve token de solo lectura |
| POST | `/api/logout` | Sí | Revoca el token actual |
| GET | `/api/user` | Sí | Devuelve el usuario autenticado |

### Categorías

| Método | Endpoint | Auth | Descripción |
|--------|----------|------|-------------|
| GET | `/api/categories` | Sí | Lista las categorías del usuario |
| POST | `/api/categories` | Sí | Crea una categoría (201) |
| GET | `/api/categories/{id}` | Sí | Muestra una categoría propia |
| PUT | `/api/categories/{id}` | Sí | Actualiza una categoría propia |
| DELETE | `/api/categories/{id}` | Sí | Elimina una categoría propia (204) |

### Transacciones

| Método | Endpoint | Auth | Descripción |
|--------|----------|------|-------------|
| GET | `/api/transactions` | Sí | Lista transacciones (paginado). Filtros: `?type=&category_id=&from=&to=` |
| POST | `/api/transactions` | Sí | Crea una transacción (201) |
| GET | `/api/transactions/{id}` | Sí | Muestra una transacción propia |
| PUT | `/api/transactions/{id}` | Sí | Actualiza una transacción propia |
| DELETE | `/api/transactions/{id}` | Sí | Elimina una transacción propia (204) |

### Resumen

| Método | Endpoint | Auth | Descripción |
|--------|----------|------|-------------|
| GET | `/api/summary` | Sí | Totales de ingresos, egresos y balance. Filtros: `?from=&to=` |

---

## Autenticación

Todas las rutas protegidas requieren los siguientes headers:

Authorization: Bearer {token}
Accept: application/json
---

## Token Abilities

Los tokens emitidos en `/api/register` y `/api/login` tienen las abilities:

categories:read, categories:write, transactions:read, transactions:write, summary:read

Los tokens emitidos en `/api/login/read-only` tienen solo:

categories:read, transactions:read, summary:read


Un token de solo lectura recibe `403 Forbidden` al intentar crear, actualizar o eliminar categorías.

---

## Aislamiento de datos

Cada usuario solo puede ver, crear, actualizar y eliminar sus propias categorías y transacciones. Intentar acceder a un recurso de otro usuario devuelve `403 Forbidden`.

---

## Rate Limiting

- Usuarios autenticados: 60 peticiones por minuto (por user_id)
- Usuarios anónimos: 10 peticiones por minuto (por IP)

Al superar el límite se devuelve `429 Too Many Requests` con el header `Retry-After`.

---

## Colección de Postman

La colección `FinTrack-API.postman_collection.json` está incluida en la raíz del repositorio.

### Cómo importar

1. Abrir Postman.
2. Clic en **Import** y seleccionar `FinTrack-API.postman_collection.json`.
3. La colección incluye variables automáticas: `base_url`, `token`, `token_read_only`, `category_id`, `transaction_id`.

### Orden de prueba recomendado

Sigue este orden para que las variables se encadenen correctamente:

**1. Crear un usuario nuevo**

Ejecuta **Auth → Register** con un email nuevo (ejemplo: `test@fintrack.com`). El token se guarda automáticamente en `{{token}}`.

**2. Probar token de solo lectura**

Ejecuta **Auth → Login (Read-Only Token)** con las mismas credenciales. Luego ejecuta **Categories → Create Category (Read-Only Token - Expect 403)** y verifica que devuelve `403 Forbidden`.

**3. Crear datos de prueba en orden**

- **Categories → Create Category** → guarda `{{category_id}}` automáticamente.
- **Transactions → Create Transaction** → guarda `{{transaction_id}}` automáticamente.
- **Transactions → Show / Update / Delete Transaction** → usan `{{transaction_id}}`.

**4. Ver el resumen financiero**

Ejecuta **Summary → Get Summary** y **Summary → Get Summary (Filtered by Date)**.

**5. Probar aislamiento entre usuarios**

Registra un segundo usuario con **Auth → Register** (email diferente). Copia su token manualmente en la variable `{{token}}` e intenta acceder a la categoría del primer usuario usando **Categories → Show Category** con el id del primero → debe devolver `403 Forbidden`.

**6. Probar rate limiting**

Ejecuta **Auth → Login** más de 10 veces seguidas → la petición número 11 devuelve `429 Too Many Requests`.