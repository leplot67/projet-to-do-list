<?php
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=to_do_list;charset=utf8mb4",
        "root",
        "1234",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    // Détail technique uniquement dans le journal des erreurs PHP
    // (on ne logge que le message : la trace contiendrait le mot de passe)
    error_log('Connexion BDD impossible : ' . $exception->getMessage());

    http_response_code(500);
    exit('Le service est momentanément indisponible. Veuillez réessayer plus tard.');
}