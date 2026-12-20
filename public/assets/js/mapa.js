// Página inicial: os estados participantes acendem em sequência (a única animação do site).
// Sem JS ou com reduced-motion nada anima: o servidor já entrega os estados acesos.
import { animate, stagger } from "https://cdn.jsdelivr.net/npm/motion@15.0.3/+esm";

const dados = JSON.parse(document.getElementById("dados-mapa").textContent);
const mapa = document.querySelector(".mapa");
const dica = mapa.querySelector(".mapa__dica");
const acesos = [...mapa.querySelectorAll("path.aceso")];
const fmt = new Intl.NumberFormat("pt-BR", { maximumFractionDigits: 1 });

if (!matchMedia("(prefers-reduced-motion: reduce)").matches) {
  const css = getComputedStyle(document.documentElement);
  const v = (nome) => css.getPropertyValue(nome).trim();
  animate(
    acesos,
    { fill: [v("--color-uf"), v("--color-accent-veil")], stroke: [v("--color-uf-borda"), v("--color-accent")] },
    { delay: stagger(0.18, { startDelay: 0.4 }), duration: 0.7, ease: "easeOut" }
  ).then(() => acesos.forEach((p) => { p.style.removeProperty("fill"); p.style.removeProperty("stroke"); }));
  // Sem o estilo inline deixado pela animação, o CSS de hover/foco volta a valer.
}

function mostrar(path) {
  const s = dados.estados[path.dataset.uf];
  dica.innerHTML = `<strong>${s.nome}</strong><span><b>${fmt.format(s.horas)}</b> horas válidas</span><span><b>${fmt.format(s.dias_remidos)}</b> dias remidos</span><span><b>${fmt.format(s.certificados)}</b> certificados</span>`;
  const caixa = path.getBoundingClientRect();
  const base = mapa.getBoundingClientRect();
  dica.style.left = `${caixa.left - base.left + caixa.width / 2}px`;
  dica.style.top = `${caixa.top - base.top}px`;
  dica.hidden = false;
}
const esconder = () => (dica.hidden = true);

for (const p of acesos) {
  p.addEventListener("mouseenter", () => mostrar(p));
  p.addEventListener("focus", () => mostrar(p));
  p.addEventListener("mouseleave", esconder);
  p.addEventListener("blur", esconder);
}
