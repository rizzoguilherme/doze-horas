<?php
declare(strict_types=1);

function test_e_escapa(): void
{
    eq('&lt;b&gt;', e('<b>'));
    eq('&quot;x&quot; &amp; &#039;y&#039;', e('"x" & \'y\''));
    eq('', e(null));
}

function test_icone_inline(): void
{
    $svg = icone('award', 'ic');
    eq(true, str_starts_with($svg, '<svg'), 'svg');
    eq(true, str_contains($svg, 'class="icone ic"'), 'classe');
    eq(true, str_contains($svg, 'aria-hidden="true"'), 'decorativo');
    eq('', icone('nao-existe'));
}

function test_numero_br(): void
{
    eq('1.592', numero(1592.0));
    eq('12,5', numero(12.5));
}
