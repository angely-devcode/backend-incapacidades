<?php
use Illuminate\Database\Capsule\Manager as Capsule;
use Dotenv\Dotenv;

//Cargar variable de entorno desde el archivo .env ubicado en la raíz del microservicio
$dotenv = Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->safeLoad();

//Inicializar el gestor de base de datos (Eloquent)
$capsule = new Capsule;

$capsule->addConnection([
        'driver' => 'mysql',
        'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
        'port' => $_ENV['DB_PORT'] ?? '3306',
        'database' => $_ENV['DB_DATABASE'] ?? 'db_empleados',
        'username' => $_ENV['DB_USERNAME'] ?? 'root',
        'password' => $_ENV['DB_PASSWORD'] ?? '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
    ]);

//Hacer que la instancia Eloquent esté disponible globalmente e iniciarla
$capsule->setAsGlobal();
$capsule->bootEloquent();