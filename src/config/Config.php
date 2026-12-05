<?php

namespace config; // Coincide con la carpeta src/config/ (autoload PSR-4)


use Dotenv\Dotenv; // Librería que lee el archivo .env
use PDO;           // Clase de PHP para conectar con la base de datos


// Singleton: solo existe un objeto Config en toda la aplicación
class Config
{
    private static ?Config $instance; // Guarda la única instancia (Config o null)
    private string $postgresDb;
    private string $postgresUser;
    private string $postgresPassword;
    private string $postgresHost;
    private string $postgresPort;
    private PDO $db;                  // Aquí se guarda la conexión PDO

    private string $rootPath;    // Raíz del proyecto (donde están .env y composer.json)
    private string $uploadPath;  // Carpeta public/uploads/ (ruta en el servidor)
    private string $uploadUrl = 'http://localhost:8080/uploads/';

    // Constructor privado: impide hacer new Config() desde fuera
    private function __construct()
    {

        // dirname(__DIR__, 2) sube dos carpetas desde src/config/: la raíz del proyecto
        $this->rootPath = dirname(__DIR__, 2) . '/';
        $this->uploadPath = $this->rootPath . 'public/uploads/';
        // Carga el archivo .env que está en rootPath
        $dotenv = Dotenv::createImmutable($this->rootPath);
        $dotenv->load();

        // Cargar las variables de entorno y almacenarlas en las propiedades.
        $this->postgresDb = getenv('POSTGRES_DB') ?? 'default_db';
        $this->postgresUser = getenv('POSTGRES_USER') ?? 'default_user';
        $this->postgresPassword = getenv('POSTGRES_PASSWORD') ?? 'default_password';
        $this->postgresHost = getenv('POSTGRES_HOST') ?? 'localhost';
        $this->postgresPort = getenv('POSTGRES_PORT') ?? '5432';

        // Abre la conexión con PostgreSQL (la cadena "pgsql:..." es el DSN)
        $this->db = new PDO("pgsql:host={$this->postgresHost};port={$this->postgresPort};dbname={$this->postgresDb}", $this->postgresUser, $this->postgresPassword);
    }

    // Devuelve siempre el mismo objeto: lo crea solo la primera vez
    public static function getInstance(): Config
    {
        if (!isset(self::$instance)) {
            self::$instance = new Config();
        }
        return self::$instance;
    }


    // Magic methos for get and set
    // __get permite leer propiedades privadas: $config->db
    public function __get(string $name): mixed
    {
        return $this->$name;
    }

    // __set permite modificar propiedades privadas: $config->uploadUrl = '...'
    public function __set(string $name, mixed $value): void
    {
        $this->$name = $value;
    }

}