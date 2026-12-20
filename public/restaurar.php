<?php
require __DIR__ . '/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('entrar.php');
csrf_ok();
restaurar_demo(db());
sair();
flash('Dados de demonstração restaurados.');
redirecionar('entrar.php');
