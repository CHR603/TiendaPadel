<?php

// 1. DEPENDENCIAS (paso 1)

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


// 2. CABECERA JSON (paso 2)

// Indicamos que las respuestas serán en formato JSON
header('Content-Type: application/json; charset=utf-8');


// 3. FUNCIONES AUXILIARES

// 3.1 responder() (paso 3)

// Función para enviar una respuesta JSON
// @return never indica al analizador que la función siempre termina la ejecución y nunca devuelve el control.
/**
 * @return never
 */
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

    // Terminamos el programa
    exit;
}


// 3.2 productoToArray() (paso 4)

// Convierte un producto en un array para enviarlo como JSON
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



 // 3.3 autenticar() (paso 7) - Error 401

// Comprueba las credenciales del usuario mediante HTTP Basic
function autenticar(UsersService $usersService): User
{
    // Recogemos el usuario y la contraseña enviados por el cliente
    $usuario  = $_SERVER['PHP_AUTH_USER'] ?? null;
    $password = $_SERVER['PHP_AUTH_PW'] ?? null;

    // Si faltan las credenciales, solicitamos autenticación
    if ($usuario === null || $password === null) {
        header('WWW-Authenticate: Basic realm="API Productos"');
        responder(401, ['error' => 'Debes autenticarte']);
    }

    try {
        // Comprobamos si el usuario y la contraseña son correctos
        return $usersService->authenticate($usuario, $password);

    } catch (Exception $e) {

        // Si son incorrectos, devolvemos un error 401
        header('WWW-Authenticate: Basic realm="API Productos"');
        responder(401, ['error' => 'Usuario o contraseña incorrectos']);
    }
}


// 3.4 exigirAdmin() (paso 8) - Error 403

// Comprueba que el usuario tenga permisos de administrador
function exigirAdmin(User $usuario): void
{
    // Comprobamos si el usuario tiene el rol ADMIN
    if (!in_array('ADMIN', $usuario->roles)) {
        responder(403, ['error' => 'No tienes permisos de administrador']);
    }
}

// 3.5 leerJson() (paso 10)

// Lee el cuerpo de la petición y lo convierte de JSON a array PHP
function leerJson(): array
{
    // Obtenemos el contenido que envía el cliente en la petición HTTP
    $contenido = file_get_contents('php://input');

    // Convertimos el JSON recibido en un array asociativo
    $datos = json_decode($contenido, true);

    // Comprobamos si el JSON tiene un formato válido
    if (json_last_error() !== JSON_ERROR_NONE) {
        responder(400, ['error' => 'El cuerpo de la petición no contiene un JSON válido']);
    }

    // Comprobamos que el resultado sea un array
    if (!is_array($datos)) {
        responder(400, ['error' => 'El cuerpo JSON debe ser un objeto']);
    }

    // Devolvemos los datos convertidos en array
    return $datos;
}



 // 3.6 validarProducto() (paso 11)

// Comprueba que los datos recibidos del producto sean correctos
// Devuelve un array con los errores encontrados
function validarProducto(array $d): array
{
    // Inicializamos el array de errores
    $errores = [];

    // Comprobamos que la marca sea un texto y no esté vacía
    if (!is_string($d['marca'] ?? null) || trim($d['marca']) === '') {
        $errores['marca'] = 'La marca es obligatoria';
    }

    // Comprobamos que el modelo sea un texto y no esté vacío
    if (!is_string($d['modelo'] ?? null) || trim($d['modelo']) === '') {
        $errores['modelo'] = 'El modelo es obligatorio';
    }

    // Si existe descripción, comprobamos que sea un texto
    if (isset($d['descripcion']) && !is_string($d['descripcion'])) {
        $errores['descripcion'] = 'La descripción debe ser un texto';
    }

    // Comprobamos que el precio sea numérico y no negativo
    if (!isset($d['precio']) || !is_numeric($d['precio']) || $d['precio'] < 0) {
        $errores['precio'] = 'El precio debe ser un número mayor o igual que 0';
    }

    // Comprobamos que el stock sea un entero y no negativo
    if (!isset($d['stock']) || is_array($d['stock'])
        || filter_var($d['stock'], FILTER_VALIDATE_INT) === false || $d['stock'] < 0) {
        $errores['stock'] = 'El stock debe ser un número entero mayor o igual que 0';
    }

    // La categoría es opcional, pero si viene debe tener formato UUID
    if (!empty($d['categoria_id']) && (!is_string($d['categoria_id'])
        || !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $d['categoria_id']))) {
        $errores['categoria_id'] = 'La categoría debe ser un UUID válido';
    }

    // Devolvemos todos los errores encontrados
    return $errores;
}

// AMPLIACIÓN UNO
// Valida únicamente los campos que llegan en una petición PATCH
function validarPatch(array $d): array
{
    $errores = [];

    // Campos que se pueden modificar
    $permitidos = [
        'marca',
        'modelo',
        'descripcion',
        'precio',
        'stock',
        'categoria_id'
    ];

    // Comprobamos que no se envíen campos desconocidos
    foreach ($d as $campo => $valor) {
        if (!in_array($campo, $permitidos, true)) {
            $errores[$campo] = 'Este campo no se puede modificar';
        }
    }

    // Marca: solo se valida si viene en el JSON
    if (array_key_exists('marca', $d)) {
        if (!is_string($d['marca']) || trim($d['marca']) === '') {
            $errores['marca'] = 'La marca no puede estar vacía';
        }
    }

    // Modelo
    if (array_key_exists('modelo', $d)) {
        if (!is_string($d['modelo']) || trim($d['modelo']) === '') {
            $errores['modelo'] = 'El modelo no puede estar vacío';
        }
    }

    // Descripción
    if (array_key_exists('descripcion', $d)) {
        if (!is_string($d['descripcion'])) {
            $errores['descripcion'] = 'La descripción debe ser un texto';
        }
    }

    // Precio
    if (array_key_exists('precio', $d)) {
        if (!is_numeric($d['precio']) || $d['precio'] < 0) {
            $errores['precio'] = 'El precio debe ser mayor o igual que 0';
        }
    }

    // Stock
    if (array_key_exists('stock', $d)) {
        if (
            is_array($d['stock']) ||
            filter_var($d['stock'], FILTER_VALIDATE_INT) === false ||
            $d['stock'] < 0
        ) {
            $errores['stock'] = 'El stock debe ser un entero mayor o igual que 0';
        }
    }

    // Categoría
    if (array_key_exists('categoria_id', $d)) {
        if (
            $d['categoria_id'] !== null &&
            $d['categoria_id'] !== '' &&
            (
                !is_string($d['categoria_id']) ||
                !preg_match(
                    '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
                    $d['categoria_id']
                )
            )
        ) {
            $errores['categoria_id'] = 'La categoría debe ser un UUID válido';
        }
    }

    return $errores;
}




// 4. PROGRAMA PRINCIPAL

// 4.1 Servicios, método e id (paso 5)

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


// 4.2 ENRUTADOR: switch ($metodo) (paso 6)

try {

    // Comprobamos qué método HTTP ha recibido la API
    switch ($metodo) {

        case 'GET':

            // Si recibimos un id, buscamos un producto concreto
            if ($id !== null) {
                // Comprobamos que el usuario esté autenticado
                autenticar($usersService);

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
        
        
        case 'POST':

            // Primero comprobamos quién eres y después si eres ADMIN
            exigirAdmin(autenticar($usersService));

            // Leemos y validamos el JSON recibido
            $datos   = leerJson();
            $errores = validarProducto($datos);

            // Si hay errores, devolvemos un 422
            if ($errores) {
                responder(422, [
                    'error' => 'Datos no válidos',
                    'detalles' => $errores
                ]);
            }

            // Creamos un producto vacío
            $producto = new Producto();

            // Rellenamos sus propiedades con los datos recibidos
            $producto->marca       = trim($datos['marca']);
            $producto->modelo      = trim($datos['modelo']);
            $producto->descripcion = trim($datos['descripcion'] ?? '');
            $producto->precio      = (float) $datos['precio'];
            $producto->stock       = (int) $datos['stock'];
            $producto->categoriaId = $datos['categoria_id'] ?? null;

            // Guardamos el producto en la base de datos
            $productosService->save($producto);

            // Recuperamos el id asignado por la base de datos
            $nuevoId = (int) $config->db->lastInsertId();

            // Indicamos dónde se encuentra el nuevo producto
            header("Location: productos.php?id=$nuevoId");

            // Devolvemos el producto creado con código 201
            responder(201, productoToArray($productosService->findById($nuevoId)));

            break;
        
        case 'PUT':

            // Comprobamos que el usuario esté autenticado y sea ADMIN
            exigirAdmin(autenticar($usersService));

            // Comprobamos que se haya indicado un id
            if ($id === null) {
                responder(400, ['error' => 'Falta el id del producto (?id=)']);
            }

            // Buscamos el producto que queremos modificar
            $producto = $productosService->findById($id);

            // Si no existe, devolvemos un error 404
            if (!$producto) {
                responder(404, ['error' => "No existe el producto con id $id"]);
            }

            // Leemos los datos JSON recibidos
            $datos = leerJson();

            // Validamos los datos del producto
            $errores = validarProducto($datos);

            // Si hay errores, devolvemos un 422
            if ($errores) {
                responder(422, [
                    'error' => 'Datos no válidos',
                    'detalles' => $errores
                ]);
            }

            // Actualizamos las propiedades del producto
            $producto->marca       = trim($datos['marca']);
            $producto->modelo      = trim($datos['modelo']);
            $producto->descripcion = trim($datos['descripcion'] ?? '');
            $producto->precio      = (float) $datos['precio'];
            $producto->stock       = (int) $datos['stock'];
            $producto->categoriaId = $datos['categoria_id'] ?? $producto->categoriaId;

            // Guardamos los cambios en la base de datos
            $productosService->update($producto);

            // Volvemos a leer el producto actualizado y lo devolvemos
            responder(200, productoToArray($productosService->findById($id)));

            break;

        case 'PATCH':

            // Primero comprobamos que sea ADMIN
            exigirAdmin(autenticar($usersService));

            // Comprobamos que se haya indicado el id
            if ($id === null) {
                responder(400, ['error' => 'Falta el id del producto (?id=)']);
            }

            // Buscamos el producto
            $producto = $productosService->findById($id);

            // Si no existe, devolvemos 404
            if (!$producto) {
                responder(404, ['error' => "No existe el producto con id $id"]);
            }

            // Leemos el JSON
            $datos = leerJson();

            // Validamos únicamente los campos recibidos
            $errores = validarPatch($datos);

            if ($errores) {
                responder(422, [
                    'error' => 'Datos no válidos',
                    'detalles' => $errores
                ]);
            }

            // Actualizamos solamente los campos enviados
            if (array_key_exists('marca', $datos)) {
                $producto->marca = trim($datos['marca']);
            }

            if (array_key_exists('modelo', $datos)) {
                $producto->modelo = trim($datos['modelo']);
            }

            if (array_key_exists('descripcion', $datos)) {
                $producto->descripcion = trim($datos['descripcion']);
            }

            if (array_key_exists('precio', $datos)) {
                $producto->precio = (float) $datos['precio'];
            }

            if (array_key_exists('stock', $datos)) {
                $producto->stock = (int) $datos['stock'];
            }

            if (array_key_exists('categoria_id', $datos)) {
                $producto->categoriaId = $datos['categoria_id'] ?: null;
            }

            // Guardamos los cambios
            $productosService->update($producto);

            // Devolvemos el producto actualizado
            responder(200, productoToArray($productosService->findById($id)));

            break;
        
        case 'DELETE':

            exigirAdmin(autenticar($usersService));

            if ($id === null) {
                responder(400, ['error' => 'Falta el id del producto (?id=)']);
            }

            // Buscamos el producto antes de eliminarlo
            $producto = $productosService->findById($id);

            if (!$producto) {
                responder(404, ['error' => "No existe el producto con id $id"]);
            }

            // Guardamos la ruta de la imagen
            $imagen = $producto->imagen;

            // Eliminamos el producto de la base de datos
            $productosService->deleteById($id);

            // Comprobamos si tiene una imagen propia
            if ($imagen) {

                // Obtenemos solamente el nombre del archivo
                $nombreImagen = basename(parse_url($imagen, PHP_URL_PATH));

                // Construimos la ruta dentro de public/uploads
                $rutaImagen = __DIR__ . '/../uploads/' . $nombreImagen;

                // Eliminamos la imagen si existe
                if (is_file($rutaImagen)) {
                    unlink($rutaImagen);
                }
            }

            responder(204);

            break;


        default:

            // Indicamos los métodos HTTP permitidos
            header('Allow: GET, POST, PUT, PATCH, DELETE');

            // Devolvemos un error 405 si el método no está permitido
            responder(405, ['error' => "Método $metodo no permitido"]);
    }

} catch (Throwable $e) {

    // Nunca enseñamos el error interno al cliente
    responder(500, ['error' => 'Error interno del servidor']);
}

