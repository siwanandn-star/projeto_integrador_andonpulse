<?php

session_start();

$_SESSION = []; //ESVAZIA O CRACHA  OU A SESSAO DO USUARIO
session_destroy(); // DESTROI A SESSAO POR COMPLETO

header('location: ../index.php');
exit;