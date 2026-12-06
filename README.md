# Tienda online de pádel (PHP puro)

**Estado:** proyecto desarrollado. Aplicación web con gestión de productos, categorías, usuarios y API REST.

## Descripción

Aplicación web para gestionar una tienda online de productos de pádel, desarrollada en PHP puro (sin frameworks), con una arquitectura modular basada en modelos, servicios y vistas.

Permite gestionar un catálogo de productos y categorías, con autenticación de usuarios y control de permisos mediante roles.

## Funcionalidades principales

- **Autenticación:** inicio y cierre de sesión con contraseñas cifradas.
- **Roles:** usuarios (`USER`) y administradores (`ADMIN`).
- **Productos:** listado, búsqueda por marca o modelo y consulta de detalles.
- **Gestión de productos:** creación, modificación, cambio de imagen y eliminación.
- **Categorías:** consulta y organización de productos por categorías.
- **Validación:** comprobación de los datos antes de guardarlos.
- **API REST:** operaciones CRUD sobre productos y consulta de categorías.
- **URLs bonitas:** acceso a los recursos de la API mediante rutas amigables.

## Tecnologías utilizadas

| Tecnología | Uso |
|---|---|
| PHP 8.2 con Apache | Lenguaje y servidor web |
| PostgreSQL 12 | Base de datos |
| PDO | Acceso a la base de datos |
| Docker y Docker Compose | Entorno de ejecución |
| Composer | Dependencias y autoload PSR-4 |
| Bootstrap 5 | Diseño de la aplicación |
| vlucas/phpdotenv | Variables de entorno |
| ramsey/uuid | Generación de UUID |
| Adminer | Administración de la base de datos |

## Estructura del proyecto

```text
TiendaPadel/
├── database/
│   └── init.sql
│
├── public/
│   ├── api/
│   │   ├── productos.php
│   │   ├── categorias.php
│   │   └── .htaccess
│   │
│   ├── uploads/
│   │
│   ├── index.php
│   ├── details.php
│   ├── create.php
│   ├── update.php
│   ├── delete.php
│   ├── login.php
│   └── logout.php
│
├── src/
│   ├── config/
│   │   └── Config.php
│   ├── models/
│   │   ├── Producto.php
│   │   ├── Categoria.php
│   │   └── User.php
│   └── services/
│       ├── ProductosService.php
│       ├── CategoriasService.php
│       └── UsersService.php
│
├── api-productos.http
├── .env
├── .env.example
├── composer.json
├── composer.lock
├── Dockerfile
├── docker-compose.yml
└── README.md
```

- **Models:** clases que representan los datos de la aplicación.
- **Services:** contienen las consultas SQL y la lógica de acceso a la base de datos.
- **Public:** contiene los recursos públicos, la API y las imágenes subidas.
- **Database:** contiene la estructura y los datos iniciales de la base de datos.

## Requisitos previos

- Docker Desktop (incluye Docker Compose).
- Git.
- Puertos 8080, 8081 y 5432 disponibles.

PHP, PostgreSQL y Composer se ejecutan dentro de los contenedores.

## Instalación

1. Clonar el repositorio:

   ```bash
   git clone https://github.com/CHR603/TiendaPadel.git
   cd TiendaPadel
   ```

2. Crear el archivo de configuración:

   ```bash
   cp .env.example .env
   ```

   En Windows PowerShell:

   ```powershell
   copy .env.example .env
   ```

3. Crear la carpeta para las imágenes si no existe:

   ```bash
   mkdir public/uploads
   ```

4. Levantar los contenedores:

   ```bash
   docker compose up -d --build
   ```

5. Instalar las dependencias:

   ```bash
   docker exec -it php_app composer install
   ```

## Uso de la aplicación

- Aplicación web: <http://localhost:8080>
- Adminer: <http://localhost:8081>

### Usuarios de prueba

| Usuario | Contraseña | Rol |
|---|---|---|
| admin | Admin1 | Administrador |
| user | User1234 | Usuario |
| test | test1234 | Usuario |

## API REST de productos

La API permite consultar, crear, modificar y eliminar productos mediante peticiones HTTP.

URL base:

```text
http://localhost:8080/api/productos.php
```

Todas las respuestas se devuelven en formato JSON.

### Endpoints de productos

| Método | Endpoint | Descripción | Permisos |
|---|---|---|---|
| GET | `/api/productos.php` | Listar productos | Público |
| GET | `/api/productos.php?buscar=Nox` | Buscar productos | Público |
| GET | `/api/productos.php?id=3` | Consultar un producto | USER / ADMIN |
| POST | `/api/productos.php` | Crear producto | ADMIN |
| PUT | `/api/productos.php?id=3` | Modificar producto completo | ADMIN |
| PATCH | `/api/productos.php?id=3` | Modificar campos concretos | ADMIN |
| DELETE | `/api/productos.php?id=3` | Eliminar producto | ADMIN |

### Autenticación y permisos

La API utiliza autenticación HTTP Basic.

- Las consultas del listado y las búsquedas no necesitan autenticación.
- Para consultar un producto concreto es necesario iniciar sesión.
- Para crear, modificar o eliminar productos es obligatorio tener el rol `ADMIN`.
- Un usuario sin credenciales recibe un error `401 Unauthorized`.
- Un usuario autenticado sin permisos de administrador recibe un error `403 Forbidden`.

### Validación y respuestas HTTP

La API comprueba los datos recibidos mediante JSON y devuelve los errores correspondientes.

| Código | Significado |
|---|---|
| 200 | Operación correcta |
| 201 | Producto creado |
| 204 | Producto eliminado correctamente, sin contenido |
| 400 | Petición incorrecta o JSON no válido |
| 401 | Falta autenticación o las credenciales son incorrectas |
| 403 | No se tienen permisos suficientes |
| 404 | Producto o recurso no encontrado |
| 405 | Método HTTP no permitido |
| 422 | Datos recibidos no válidos |
| 500 | Error interno del servidor |

### Ejemplos de peticiones

Consultar el listado:

```http
GET http://localhost:8080/api/productos.php
```

Consultar un producto:

```http
GET http://localhost:8080/api/productos.php?id=3
Authorization: Basic user:User1234
```

Crear un producto:

```http
POST http://localhost:8080/api/productos.php
Authorization: Basic admin:Admin1
Content-Type: application/json

{
    "marca": "Babolat",
    "modelo": "Pista rápida",
    "descripcion": "Zapatilla de pádel",
    "precio": 49.90,
    "stock": 10
}
```

Modificar un producto parcialmente:

```http
PATCH http://localhost:8080/api/productos.php?id=3
Authorization: Basic admin:Admin1
Content-Type: application/json

{
    "precio": 59.90,
    "stock": 5
}
```

Eliminar un producto:

```http
DELETE http://localhost:8080/api/productos.php?id=3
Authorization: Basic admin:Admin1
```

Al eliminar un producto también se elimina su imagen subida a `public/uploads/`.

## API REST de categorías

La API de categorías permite consultar las categorías almacenadas en la base de datos.

URL base:

```text
http://localhost:8080/api/categorias.php
```

### Endpoints de categorías

| Método | Endpoint | Descripción |
|---|---|---|
| GET | `/api/categorias.php` | Obtener todas las categorías |
| GET | `/api/categorias.php?nombre=DEPORTES` | Buscar una categoría por su nombre |

Las consultas son públicas y no necesitan autenticación.

### Respuestas HTTP

- `200 OK`: categorías encontradas correctamente.
- `404 Not Found`: la categoría solicitada no existe.
- `405 Method Not Allowed`: método HTTP no permitido.

### Ejemplos

Obtener todas las categorías:

```http
GET http://localhost:8080/api/categorias.php
```

Buscar una categoría por nombre:

```http
GET http://localhost:8080/api/categorias.php?nombre=DEPORTES
```

## URLs bonitas

Se ha configurado el archivo `.htaccess` dentro de `public/api/` para permitir acceder a los recursos mediante URLs más sencillas, sin necesidad de escribir el nombre del archivo PHP ni utilizar el parámetro `id`.

Por ejemplo, estas dos direcciones realizan la misma consulta:

```text
http://localhost:8080/api/productos.php?id=3
```

```text
http://localhost:8080/api/productos/3
```

Ambas devuelven el mismo producto y mantienen las mismas condiciones de autenticación y permisos.

Esta configuración utiliza las reglas de reescritura de Apache mediante `mod_rewrite`.

## Pruebas de la API

Las pruebas se han realizado con la extensión REST Client de Visual Studio Code, utilizando el archivo `api-productos.http`.

Se han realizado 20 comprobaciones para verificar tanto las operaciones correctas como los errores de autenticación, permisos, validación y recursos inexistentes.

### Resultados de las pruebas

| Nº | Prueba | Credenciales | Código esperado | Código obtenido |
|---|---|---|---|---|
| 01 | GET listado | Ninguna | 200 | 200 |
| 02 | GET `?buscar=Nox` | Ninguna | 200 | 200 |
| 03 | GET `?id=2` | Ninguna | 401 | 401 |
| 04 | GET `?id=2` | user / User1234 | 200 | 200 |
| 05 | GET `?id=9999` | user / User1234 | 404 | 404 |
| 06 | GET `?id=abc` | Ninguna | 400 | 400 |
| 07 | GET `?id=2` (contraseña incorrecta) | user / contraseña incorrecta | 401 | 401 |
| 08 | POST con datos correctos | admin / Admin1 | 201 | 201 |
| 09 | POST | user / User1234 | 403 | 403 |
| 10 | POST | Ninguna | 401 | 401 |
| 11 | POST con marca vacía y precio negativo | admin / Admin1 | 422 | 422 |
| 12 | POST con texto que no es JSON | admin / Admin1 | 400 | 400 |
| 13 | PUT `?id=` (producto creado) | admin / Admin1 | 200 | 200 |
| 14 | PUT sin `?id=` | admin / Admin1 | 400 | 400 |
| 15 | PUT `?id=9999` | admin / Admin1 | 404 | 404 |
| 16 | PUT `?id=` (producto creado) | user / User1234 | 403 | 403 |
| 17 | DELETE `?id=` (producto creado) | user / User1234 | 403 | 403 |
| 18 | DELETE `?id=` (producto creado) | admin / Admin1 | 204 | 204 |
| 19 | DELETE del mismo id otra vez | admin / Admin1 | 404 | 404 |
| 20 | OPTIONS | Ninguna | 405 | 405 |

**Resultado:** las 20 pruebas de la API de productos han finalizado correctamente. Todos los códigos HTTP obtenidos coinciden con los esperados.

### Pruebas de las ampliaciones obligatorias

También se han comprobado las cuatro ampliaciones:

- **Ampliación 1:** `PATCH` modifica únicamente los campos enviados, devuelve 200 cuando la operación es correcta, 422 cuando los datos no son válidos y 403 cuando el usuario no tiene permisos.
- **Ampliación 2:** `DELETE` elimina el producto y también su imagen correspondiente de `public/uploads/`.
- **Ampliación 3:** la API de categorías permite consultar el listado y buscar por nombre, devolviendo 200, 404 y 405 según corresponda.
- **Ampliación 4:** las URLs bonitas funcionan correctamente. Por ejemplo, `/api/productos/3` devuelve el mismo resultado que `/api/productos.php?id=3`.

Todas las comprobaciones realizadas han sido satisfactorias.

## Autor y créditos

Christian Velasco

Proyecto del módulo de Programación Web en Servidor, 2.º DAW semipresencial, IES Juan de Garay.

Repositorio de GitHub: <https://github.com/CHR603/TiendaPadel>

## Licencia

Proyecto de uso educativo.
