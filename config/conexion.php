<?php

// Datos de conexión a la base de datos
$servidor = "127.0.0.1";
$usuario = "root";
$contrasena = "";
$base_datos = "comida";
$puerto = 3307;

// Crear la conexión
$conexion = new mysqli(
    $servidor,
    $usuario,
    $contrasena,
    $base_datos,
    $puerto
);

// Comprobar la conexión
if ($conexion->connect_error) {
    die("Error de conexión con la base de datos.");
}

// Configurar la codificación de caracteres
$conexion->set_charset("utf8mb4");