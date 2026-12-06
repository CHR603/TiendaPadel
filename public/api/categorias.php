<?php

// 1. DEPENDENCIAS

require_once __DIR__ . '/../../vendor/autoload.php';

require_once __DIR__ . '/../../src/config/Config.php';
require_once __DIR__ . '/../../src/services/CategoriasService.php';

use config\Config;
use services\CategoriasService;
use models\Categoria;


// 2. CABECERA JSON

header('Content-Type: application/json; charset=utf-8');


// 3. FUNCIONES AUXILIARES

// Envía una respuesta JSON con su código HTTP
function responder(int $codigo, $datos = null): void
{
    http_response_code($codigo);

    if ($datos !== null) {
        echo json_encode(
            $datos,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_PRETTY_PRINT
        );
    }

    exit;
}


// Convierte una categoría en un array para enviarla como JSON
function categoriaToArray(Categoria $c): array
{
    return [
        'id'         => $c->id,
        'nombre'     => $c->nombre,
        'created_at' => $c->createdAt,
        'updated_at' => $c->updatedAt
    ];
}


// 4. PROGRAMA PRINCIPAL

try {

    // Obtenemos la conexión a la base de datos
    $config = Config::getInstance();

    // Creamos el servicio de categorías
    $categoriasService = new CategoriasService($config->db);

} catch (Throwable $e) {

    responder(500, ['error' => 'No se ha podido conectar con la base de datos']);
}


// 5. ENRUTADOR

$metodo = $_SERVER['REQUEST_METHOD'];

try {

    switch ($metodo) {

        case 'GET':

            // Comprobamos si se ha indicado un nombre
            if (isset($_GET['nombre'])) {

                $nombre = trim($_GET['nombre']);

                // Buscamos la categoría por su nombre
                $categoria = $categoriasService->findByName($nombre);

                // Si no existe, devolvemos 404
                if (!$categoria) {
                    responder(404, ['error' => 'No existe la categoría']);
                }

                // Devolvemos la categoría encontrada
                responder(200, categoriaToArray($categoria));
            }

            // Si no se indica nombre, obtenemos todas las categorías
            $categorias = $categoriasService->findAll();

            // Convertimos los objetos en arrays
            responder(200, array_map('categoriaToArray', $categorias));

            break;


        default:

            // Indicamos los métodos permitidos
            header('Allow: GET');

            responder(405, ['error' => "Método $metodo no permitido"]);
    }

} catch (Throwable $e) {

    responder(500, ['error' => 'Error interno del servidor']);
}

?>
