<?php

// Cargamos Composer para utilizar las clases del proyecto
require_once __DIR__ . '/../../vendor/autoload.php';

// Cargamos la configuración y los servicios
require_once __DIR__ . '/../../src/config/Config.php';
require_once __DIR__ . '/../../src/services/ProductosService.php';
require_once __DIR__ . '/../../src/services/UsersService.php';

// Importamos las clases que vamos a utilizar
use config\Config;
use models\Producto;
use models\User;
use services\ProductosService;
use services\UsersService;

// Indicamos que las respuestas serán en formato JSON
header('Content-Type: application/json; charset=utf-8');


// Función para enviar una respuesta JSON
function responder(int $codigo, $datos = null): void
{
    // Indicamos el código HTTP (200, 404, 500...)
    http_response_code($codigo);

    // Si hay datos, los convertimos a JSON y los mostramos
    if ($datos !== null) {
        echo json_encode(
            $datos,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_PRETTY_PRINT
        );
    }

    // Terminamos el programa para no ejecutar más código
    exit;
}


// Convierte un producto en un array para poder enviarlo como JSON
function productoToArray(Producto $p): array
{
    return [
        'id'               => (int) $p->id,
        'uuid'             => $p->uuid,
        'marca'            => $p->marca,
        'modelo'           => $p->modelo,
        'descripcion'      => $p->descripcion,
        'precio'           => (float) $p->precio,
        'stock'            => (int) $p->stock,
        'imagen'           => $p->imagen,
        'categoria_id'     => $p->categoriaId,
        'categoria_nombre' => $p->categoriaNombre,
        'created_at'       => $p->createdAt,
        'updated_at'       => $p->updatedAt,
    ];
}

// Creamos los servicios para trabajar con productos y usuarios
try {
    $config = Config::getInstance();

    $productosService = new ProductosService($config->db);
    $usersService = new UsersService($config->db);

} catch (Throwable $e) {

    // Si falla la conexión, devolvemos un error 500
    responder(500, ['error' => 'No se ha podido conectar con la base de datos']);
}

// Obtenemos el método HTTP de la petición
$metodo = $_SERVER['REQUEST_METHOD'];

// Recogemos el id de la URL si existe
$id = isset($_GET['id'])
    ? filter_var($_GET['id'], FILTER_VALIDATE_INT)
    : null;

// Comprobamos que el id sea un número entero válido
if ($id === false) {
    responder(400, ['error' => 'El id debe ser un número entero']);
}


try {

    // Comprobamos qué método HTTP ha recibido la API
    switch ($metodo) {

        case 'GET':

            // Si recibimos un id, buscamos un producto concreto
            if ($id !== null) {

                // Buscamos el producto por su id
                $producto = $productosService->findById($id);

                // Si no existe, devolvemos un error 404
                if (!$producto) {
                    responder(404, ['error' => 'No existe el producto']);
                }

                // Devolvemos el producto encontrado en formato JSON
                responder(200, productoToArray($producto));
            }

            // Obtenemos el texto que escribe el usuario en el buscador
            $buscar = trim($_GET['buscar'] ?? '');

            // Buscamos los productos que coincidan con el texto
            $productos = $productosService->findAllWithCategoryName($buscar);

            // Convertimos los productos en arrays y los devolvemos
            responder(200, array_map('productoToArray', $productos));

            break;

        default:

            // Indicamos los métodos HTTP permitidos
            header('Allow: GET, POST, PUT, DELETE');

            // Devolvemos un error 405 si el método no está permitido
            responder(405, ['error' => "Método $metodo no permitido"]);
    }

} catch (Throwable $e) {
    // Nunca enseñamos el error interno al cliente (seguridad)
    responder(500, ['error' => 'Error interno del servidor']);
}