// Página inicial: estados participantes acendem em sequência e os totais contam de zero.
// Com reduced-motion nada anima: o servidor já entrega os estados acesos e os números finais.
import { animate, stagger } from "https://cdn.jsdelivr.net/npm/motion@15.0.3/+esm";

const dados = JSON.parse(document.getElementById("dados-mapa").textContent);
const mapa = document.querySelector(".mapa");
const dica = mapa.querySelector(".mapa__dica");
const acesos = [...mapa.querySelectorAll("path.aceso")];
const fmt = new Intl.NumberFormat("pt-BR", { maximumFractionDigits: 1 });

if (!matchMedia("(prefers-reduced-motion: reduce)").matches) {
  const css = getComputedStyle(document.documentElement);
  const apagado = css.getPropertyValue("--estado-apagado").trim();
  const contorno = css.getPropertyValue("--estado-contorno").trim();
  const veu = css.getPropertyValue("--acento-veu").trim();
  const acento = css.getPropertyValue("--acento").trim();

  animate(mapa.querySelectorAll("path"), { opacity: [0, 1] }, { duration: 0.6, ease: "easeOut" });
  animate(
    acesos,
    { fill: [apagado, veu], stroke: [contorno, acento] },
    { delay: stagger(0.15, { startDelay: 0.5 }), duration: 0.7, ease: "easeOut" }
  ).then(() => acesos.forEach((p) => { p.style.removeProperty("fill"); p.style.removeProperty("stroke"); }));
  // Sem o estilo inline deixado pela animação, o CSS de hover/foco volta a valer.
  for (const el of document.querySelectorAll("[data-contar]")) {
    const alvo = Number(el.dataset.contar);
    animate(0, alvo, { duration: 1.4, delay: 0.3, ease: "easeOut", onUpdate: (v) => (el.textContent = fmt.format(Math.round(v))) });
  }
}

function mostrar(path) {
  const s = dados.estados[path.dataset.uf];
  dica.innerHTML = `<strong>${s.nome}</strong><span><b>${fmt.format(s.horas)}</b> horas</span><span><b>${fmt.format(s.dias_remidos)}</b> dias remidos</span><span><b>${fmt.format(s.certificados)}</b> certificados</span>`;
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
