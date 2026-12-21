// Página inicial: clique num estado aceso aproxima o mapa dele e mostra os números ao lado.
// Sem JS, o mapa chega aceso do servidor e a tabela abaixo traz os mesmos números.
const svg = document.querySelector(".mapa__svg");
const links = [...document.querySelectorAll(".mapa__lista a")];
const acesos = [...svg.querySelectorAll("path.aceso")];
const reduzido = matchMedia("(prefers-reduced-motion: reduce)").matches;
const NS = "http://www.w3.org/2000/svg";
const INTEIRO = [0, 0, 1000, 1000];
const ajusteSigla = { RJ: [16, 8], RN: [10, 2], BA: [-6, 0], MG: [6, 8] };

function novo(tag, attrs) {
  const el = document.createElementNS(NS, tag);
  for (const [k, v] of Object.entries(attrs)) el.setAttribute(k, v);
  return el;
}

// Ponto pulsando e sigla no centro de cada estado participante, como marcadores de mapa.
const caixas = {};
for (const path of acesos) {
  const uf = path.dataset.uf;
  const bb = path.getBBox();
  caixas[uf] = bb;
  const [dx, dy] = ajusteSigla[uf] || [0, 0];
  const cx = bb.x + bb.width / 2 + dx, cy = bb.y + bb.height / 2 + dy;
  svg.append(
    novo("circle", { class: "mapa__onda", cx, cy, r: 5, "aria-hidden": "true" }),
    novo("circle", { class: "mapa__ponto", cx, cy, r: 4.5, "aria-hidden": "true" }),
  );
  const sigla = novo("text", { class: "mapa__sigla", x: cx, y: cy - 18, "aria-hidden": "true" });
  sigla.textContent = uf;
  svg.append(sigla);
}

// Aproximação: anima o viewBox até a caixa do estado (com folga), ou volta ao Brasil inteiro.
let atual = [...INTEIRO];
let animacao = 0;
function enquadrar(alvo) {
  cancelAnimationFrame(animacao);
  if (reduzido) {
    atual = alvo;
    svg.setAttribute("viewBox", alvo.join(" "));
    return;
  }
  const de = [...atual], inicio = performance.now(), dur = 900;
  const passo = (agora) => {
    const t = Math.min(1, (agora - inicio) / dur);
    const e = 1 - Math.pow(1 - t, 4);
    atual = de.map((v, i) => v + (alvo[i] - v) * e);
    svg.setAttribute("viewBox", atual.map((v) => v.toFixed(1)).join(" "));
    if (t < 1) animacao = requestAnimationFrame(passo);
  };
  animacao = requestAnimationFrame(passo);
}

function caixaDe(uf) {
  const bb = caixas[uf];
  const lado = Math.max(bb.width, bb.height) * 1.7 + 90; // folga para mostrar os vizinhos
  return [bb.x + bb.width / 2 - lado / 2, bb.y + bb.height / 2 - lado / 2, lado, lado];
}

function ativar(uf) {
  svg.dataset.ativo = uf || "";
  for (const p of acesos) {
    const sel = p.dataset.uf === uf;
    p.classList.toggle("selecionado", sel);
    p.setAttribute("aria-pressed", String(sel));
  }
  for (const a of links) a.classList.toggle("ativo", a.dataset.uf === uf);
  for (const tr of document.querySelectorAll("tr[data-uf]")) tr.classList.toggle("ativa", tr.dataset.uf === uf);
  enquadrar(uf && caixas[uf] ? caixaDe(uf) : INTEIRO);
}

// Clique no estado, na lista ou na tabela aproxima o mapa e mostra os números; clicar de novo volta ao Brasil.
const infos = [...document.querySelectorAll(".mapa__info")];
let atualUf = "";
function selecionar(uf) {
  atualUf = uf === atualUf ? "" : uf;
  ativar(atualUf);
  for (const i of infos) i.hidden = i.dataset.uf !== atualUf;
}
for (const p of acesos) {
  p.addEventListener("click", () => selecionar(p.dataset.uf));
  p.addEventListener("keydown", (e) => {
    if (e.key === "Enter" || e.key === " ") { e.preventDefault(); selecionar(p.dataset.uf); }
  });
}
for (const a of links) a.addEventListener("click", (e) => { e.preventDefault(); selecionar(a.dataset.uf); });
for (const b of document.querySelectorAll(".mapa__voltar")) b.addEventListener("click", () => selecionar(""));
for (const tr of document.querySelectorAll("tr[data-uf]")) {
  tr.addEventListener("click", () => {
    if (atualUf !== tr.dataset.uf) selecionar(tr.dataset.uf);
    document.getElementById("mapa").scrollIntoView({ behavior: reduzido ? "auto" : "smooth" });
  });
}
document.addEventListener("keydown", (e) => { if (e.key === "Escape" && atualUf) selecionar(""); });
