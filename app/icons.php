<?php
// Ícones Lucide (lucide-static 0.469.0, licença ISC) inline, para herdar currentColor.
declare(strict_types=1);

function icone(string $nome, string $classe = ''): string
{
    static $cache = [];
    if (!preg_match('/^[a-z0-9-]+$/', $nome)) return '';
    if (!array_key_exists($nome, $cache)) {
        $arq = APP_ROOT . "/app/icons/$nome.svg";
        $svg = is_file($arq) ? file_get_contents($arq) : '';
        $svg = preg_replace('/<!--.*?-->\s*/s', '', $svg);
        $cache[$nome] = preg_replace('/\sclass="[^"]*"/', '', $svg, 1) ?? '';
    }
    if ($cache[$nome] === '') return '';
    $cls = trim("icone $classe");
    return preg_replace('/^<svg/', '<svg class="' . $cls . '" aria-hidden="true" focusable="false"', $cache[$nome], 1);
}
