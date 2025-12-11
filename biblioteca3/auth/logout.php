<?php
require_once '../config.php';

// Destruir sessão
session_destroy();

// Redirecionar para index com mensagem
header('Location: ../index.php?status=logout');
exit;