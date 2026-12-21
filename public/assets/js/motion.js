// Motion editorial sutil e acessível (progressive enhancement: tudo já chega visível sem JS).
const reduzido = matchMedia("(prefers-reduced-motion: reduce)").matches;

// 1. Sombra e firmeza na barra flutuante ao rolar a página.
const topo = document.querySelector(".topo");
if (topo) {
  const atualizarTopo = () => topo.classList.toggle("rolado", scrollY > 18);
  atualizarTopo();
  addEventListener("scroll", atualizarTopo, { passive: true });
}

if (!reduzido) {
  // 2. Contagem fluida nos 3 números de impacto da Home.
  const fmtInt = new Intl.NumberFormat("pt-BR");
  for (const el of document.querySelectorAll("[data-contar]")) {
    const alvo = Number(el.dataset.contar);
    if (!Number.isFinite(alvo) || alvo <= 0) continue;
    const inicio = performance.now();
    const duracao = 650;
    const passo = (agora) => {
      const t = Math.min(1, (agora - inicio) / duracao);
      const eased = 1 - Math.pow(1 - t, 3);
      el.textContent = fmtInt.format(Math.round(alvo * eased));
      if (t < 1) requestAnimationFrame(passo);
    };
    requestAnimationFrame(passo);
  }

  // 3. Reveal editorial discreto ao entrar no quadro (nunca oculta conteúdo acima da dobra).
  const alvos = [...document.querySelectorAll(".registro > *, .como__topo, .passos li, .diretorio__item, .prontuario > *")];
  if ("IntersectionObserver" in window && alvos.length) {
    const obs = new IntersectionObserver((entradas) => {
      for (const e of entradas) {
        if (!e.isIntersecting) continue;
        e.target.classList.add("no-quadro");
        obs.unobserve(e.target);
      }
    }, { threshold: 0.08, rootMargin: "0px 0px -30px 0px" });

    alvos.forEach((el, i) => {
      const rect = el.getBoundingClientRect();
      if (rect.top < innerHeight * 0.92) return;
      el.classList.add("js-revelar");
      if (el.matches(".diretorio__item")) {
        el.style.transitionDelay = `${Math.min(i * 40, 200)}ms`;
      }
      if (el.matches(".passos li")) {
        el.style.transitionDelay = `${[...el.parentNode.children].indexOf(el) * 110}ms`;
      }
      obs.observe(el);
    });
  }
}
