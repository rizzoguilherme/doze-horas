<?php
require __DIR__ . '/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('entrar.php');
// Só o papel dev apaga e recria a demonstração.
exigir('dev');
exigir_permissao('demo.restaurar');
csrf_ok();
restaurar_demo(db());
sair();
flash('Dados de demonstração restaurados.');
redirecionar('entrar.php');
