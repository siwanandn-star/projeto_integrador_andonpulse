<?php 
// dados para entrar no banco de dados 

$host = 'localhost';
$dbname = getenv('DBNAME');
$usuario = getenv('DBUSER');
$senha = getenv('DBPASSWORD');

// try/catch  

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $usuario,
        $senha,
        [
        PDO::ATTR_ERRMODE=> PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE
    ]
);
} catch (PDOExeption $erro) {
    exit('não foi possivel conectar ao Banco de dados.');
}