// Entrada única da grade de perfis (Motion stagger). Sem animação com reduced-motion.
import { animate, stagger } from "https://cdn.jsdelivr.net/npm/motion@15.0.3/+esm";

const fichas = document.querySelectorAll(".ficha");
if (fichas.length && !matchMedia("(prefers-reduced-motion: reduce)").matches) {
  animate(fichas, { opacity: [0, 1], y: [12, 0] }, { delay: stagger(0.05), duration: 0.4, ease: "easeOut" });
}
