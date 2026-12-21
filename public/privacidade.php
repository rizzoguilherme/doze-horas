<?php
require __DIR__ . '/bootstrap.php';

layout_inicio('Privacidade e LGPD', 'privacidade.php');
?>
<div class="cabeca">
  <div>
    <h1>Privacidade e LGPD</h1>
    <p>Como o Doze Horas trataria os dados de pessoas presas e egressas numa implantação real. Nesta demonstração todos os dados são fictícios, inclusive o encarregado.</p>
  </div>
</div>

<section class="bloco" aria-labelledby="t-quem">
  <h2 id="t-quem">Quem trata os dados e por quê</h2>
  <p><strong>Controlador:</strong> a secretaria estadual de administração penitenciária de cada estado. Unidades, Escritórios Sociais e gestores agem em nome dela.</p>
  <p><strong>Bases legais (Lei 13.709/2018):</strong></p>
  <ul>
    <li>Horas de estudo, livros, remição, falta grave, extrato e relatório para a VEP: cumprimento de obrigação legal da LEP (arts. 126 a 129) e execução de política pública (LGPD, art. 7º, II e III, e art. 23).</li>
    <li>Perfil anônimo na vitrine e contato com empresas: consentimento da pessoa (art. 7º, I), que pode ser retirado a qualquer momento.</li>
  </ul>
  <p>A LGPD não se aplica ao tratamento feito só para segurança pública ou repressão penal (art. 4º, III). Remição pelo estudo e ponte para o emprego vão além disso, então o sistema segue a LGPD.</p>
</section>

<section class="bloco bloco--espaco" aria-labelledby="t-dados">
  <h2 id="t-dados">Quais dados e quem vê</h2>
  <ul>
    <li><strong>Unidade prisional:</strong> nome, código de perfil, horas, livros, certificados e falta grave das pessoas da própria unidade.</li>
    <li><strong>Escritório Social:</strong> só pessoas egressas do próprio estado, sem falta grave.</li>
    <li><strong>Empresa:</strong> só o perfil anônimo (<span class="num">P-XXXX</span>) de quem autorizou e tem certificado. Nome e contato aparecem apenas depois que a pessoa aceita aquele contato.</li>
    <li><strong>Público:</strong> a verificação de certificado mostra curso, horas, instituição e data, nunca o nome nem o código de perfil.</li>
    <li><strong>Gestor estadual e equipe técnica:</strong> catálogo de cursos e acessos. Não abrem a ficha das pessoas.</li>
  </ul>
</section>

<section class="bloco bloco--espaco" aria-labelledby="t-direitos">
  <h2 id="t-direitos">Direitos da pessoa (art. 18)</h2>
  <p>A pessoa pode pedir, pela unidade ou pelo Escritório Social, acesso aos dados, correção, retirada do consentimento da vitrine e informação sobre com quem os dados foram compartilhados.</p>
  <p>Para responder a esse último pedido, a ficha mostra o histórico de consentimento: o que foi autorizado, quando, por quem, e cada vez que uma empresa viu o nome da pessoa (art. 37).</p>
  <p>Registro errado não é apagado: é estornado com motivo, para que a correção também fique documentada.</p>
</section>

<section class="bloco bloco--espaco" aria-labelledby="t-seguranca">
  <h2 id="t-seguranca">Segurança (art. 46)</h2>
  <ul>
    <li>Senhas guardadas com <span class="num">password_hash</span>. A sessão fica num cookie que o JavaScript não lê e que outros sites não enviam.</li>
    <li>Política de segurança de conteúdo que bloqueia scripts de terceiros e impede que o site seja aberto dentro de outro.</li>
    <li>Permissão conferida no servidor a cada ação, por papel, e trilha de auditoria de cada alteração e de cada consulta à ficha.</li>
    <li>Banco fora da pasta pública do servidor.</li>
  </ul>
</section>

<section class="bloco bloco--espaco" aria-labelledby="t-guarda">
  <h2 id="t-guarda">Por quanto tempo</h2>
  <p>Os dados da execução penal seguem a tabela de temporalidade do órgão. Certificados continuam verificáveis enquanto valerem. O perfil sai da vitrine no momento em que a pessoa retira a autorização.</p>
  <p><strong>Encarregado (fictício):</strong> <span class="num">encarregado@exemplo.invalid</span></p>
</section>
<?php layout_fim();
