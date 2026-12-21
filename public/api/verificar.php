<?php
// API pública: GET /api/verificar?codigo=DH-XXXX-XXXX → JSON. Sem nome nem código de perfil.
require __DIR__ . '/../bootstrap.php';
[$status, $corpo] = resposta_verificacao(app_db(), (string) ($_GET['codigo'] ?? ''));
http_response_code($status);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store');
echo json_encode($corpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
