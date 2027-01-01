"""Gera /noticias/index.html e uma página por notícia a partir de noticias/dados.json.
Uso: python3 noticias/build.py
Nova notícia: acrescente no topo de dados.json (com corpo, fontes e capa), rode capa.py <slug> e depois este script."""
import json, os, re, html
from urllib.parse import quote
from datetime import date

AQUI = os.path.dirname(os.path.abspath(__file__))
SITE = "https://alojadoimigrante.com/noticias/"
MES = "jan fev mar abr mai jun jul ago set out nov dez".split()
CATN = {"portugal": "Portugal", "espanha": "Espanha", "brasil": "Brasil", "mundo": "Mundo", "checagem": "Checagens"}
FILTROS = [("todas", "Todas"), ("portugal", "🇵🇹 Portugal"), ("espanha", "🇪🇸 Espanha"), ("brasil", "🇧🇷 Brasil"), ("checagem", "Fato ou fake"), ("mundo", "Mundo")]
CTA = {
    "portugal": ("Precisa de ajuda com a sua residência em Portugal?", "Na orientação de 30 minutos você sai com os próximos passos por escrito. Se não sair, devolvemos os 35 €.", "../consultoria/", "Quero a orientação · 35 €", "../checklist/", "Kit Residência Permanente · 9,90 €"),
    "espanha": ("Mora na Espanha e tem dúvidas sobre os papéis?", "Arraigo, NIE, nacionalidade: na orientação de 30 minutos você sai com o plano por escrito, com garantia.", "../consultoria/", "Quero a orientação · 35 €", "../calculadora.html", "Calculadora grátis de prazos"),
    "brasil": ("Pensando em sair do Brasil?", "Portugal ou Espanha? Escolha o kit do país que combina com você. Pagamento único e acesso na hora.", "../kit-brasil/", "Kit Trabalhar em Portugal · R$ 47", "../espanha-2027/", "Kit Espanha 2027 · R$ 49,90"),
    "trabalho": ("Quer trabalhar em Portugal?", "Desde 31/07/2026 quem pede o visto de trabalho no Brasil é a empresa. O kit traz o seu currículo europeu feito por nós, a lista de empresas da sua área e o guia do visto e de golpes.", "../kit-brasil/", "Kit Trabalhar em Portugal · R$ 47", "../consultoria/", "Já mora em Portugal? Orientação · 35 €"),
}
CTA["mundo"] = CTA["checagem"] = CTA["portugal"]

esc = lambda s: html.escape(s, quote=True)


def inl(s):
    s = esc(s)
    return re.sub(r"\*\*(.+?)\*\*", r"<strong>\1</strong>", s)


def dlabel(iso):
    a, m, d = iso.split("-")
    return f"{int(d)} {MES[int(m)-1]} {a}"


def url_of(n):
    return n.get("link") or (n["slug"] + ".html")


def capa_of(n, from_article=False):
    c = n["capa"]
    return c  # caminhos relativos a /noticias/ (mesma pasta das páginas)


FONTS = '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@500;700&display=swap">'

CSS = """
:root{--bg:#0c0c0b;--panel:#161614;--panel2:#1d1c19;--line:#2b2a26;--ink:#f3efe4;--mute:#a29d90;--yel:#ffd447;--red:#d62828;
--ok:#8ad49a;--warn:#ffb15c;--bad:#ff7d6e;--info:#cfcabd;--body:"Inter","Helvetica Neue",Arial,sans-serif;--mono:"JetBrains Mono",ui-monospace,Menlo,monospace;color-scheme:dark}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.6 var(--body);-webkit-font-smoothing:antialiased}
a{color:inherit}
a:focus-visible,button:focus-visible{outline:2px solid var(--yel);outline-offset:2px}
.w{max-width:1040px;margin:0 auto;padding-left:max(16px,env(safe-area-inset-left,0px));padding-right:max(16px,env(safe-area-inset-right,0px))}
.mast{border-bottom:1px solid var(--line)}
.mast .w{display:flex;align-items:center;justify-content:space-between;gap:12px;padding-block:14px}
.logo{display:flex;align-items:center;gap:10px;text-decoration:none;min-width:0}
.logo img{width:40px;height:40px;border-radius:50%;background:#fff;flex:none}
.logo b{display:block;font:900 19px/1 var(--body);letter-spacing:-.02em}
.logo small{display:block;font:700 10.5px/1.4 var(--mono);letter-spacing:.14em;text-transform:uppercase;color:var(--yel)}
.today{font:600 12px/1.3 var(--mono);color:var(--mute);text-align:right;text-transform:uppercase;letter-spacing:.06em}
.tick{display:flex;align-items:stretch;background:var(--red);color:#fff;overflow:hidden;font:800 14px/1 var(--body)}
.tick .lb{flex:none;display:flex;align-items:center;gap:8px;padding:11px 14px;background:#a51d1d;text-transform:uppercase;letter-spacing:.06em;font-weight:900;z-index:1}
.tick .lb i{width:9px;height:9px;border-radius:50%;background:#fff;animation:pulse 1.2s infinite}
.tick .run{flex:1;overflow:hidden;display:flex;align-items:center}
.tick .tr{display:inline-flex;white-space:nowrap;animation:run 38s linear infinite;padding-left:100%}
.tick .tr a{text-decoration:none;padding:0 26px}
.tick .tr a::before{content:"▸ ";opacity:.75}
.tick .tr a:hover{text-decoration:underline}
@keyframes run{to{transform:translateX(-100%)}}
@keyframes pulse{50%{opacity:.3}}
.hero{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1fr);gap:26px;padding-block:26px 8px;text-decoration:none;align-items:center}
.hero img{width:100%;aspect-ratio:4/5;object-fit:cover;border-radius:16px;border:1px solid var(--line);display:block}
.hero h1{font:900 clamp(30px,5.4vw,52px)/1.02 var(--body);letter-spacing:-.03em;margin:10px 0 12px;text-wrap:balance}
.hero p{margin:0;color:var(--mute);font-size:17px}
.hero .more{display:inline-block;margin-top:16px;font:800 15px/1 var(--body);color:#141414;background:var(--yel);padding:12px 16px;border-radius:999px}
.meta{display:flex;gap:8px;align-items:center;flex-wrap:wrap;font:700 11px/1 var(--mono);letter-spacing:.08em;text-transform:uppercase;color:var(--mute)}
.v{display:inline-flex;padding:6px 8px;border-radius:6px;border:1px solid currentColor}
.v.ok{color:var(--ok)}.v.warn{color:var(--warn)}.v.bad{color:var(--bad)}.v.info{color:var(--info)}
.v.hot{color:#fff;background:var(--red);border-color:var(--red)}
.cat{color:var(--yel)}
.filt{display:flex;gap:8px;overflow-x:auto;padding-block:22px 18px;scrollbar-width:none}
.filt::-webkit-scrollbar{display:none}
.chip{flex:none;font:700 13px/1 var(--body);padding:10px 14px;border-radius:999px;border:1px solid var(--line);background:transparent;color:var(--ink);cursor:pointer}
.chip[aria-pressed=true]{background:var(--yel);color:#141414;border-color:var(--yel)}
.sec{font:700 12px/1 var(--mono);letter-spacing:.2em;text-transform:uppercase;color:var(--yel);margin:0;padding-top:6px;border-top:3px solid var(--yel);display:inline-block}
.list{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:12px 22px;padding-block:16px 10px}
.it{display:grid;grid-template-columns:92px minmax(0,1fr);gap:14px;align-items:start;text-decoration:none;padding:12px 0;border-bottom:1px solid var(--line)}
.it img{width:92px;height:115px;object-fit:cover;border-radius:10px;background:var(--panel)}
.it h3{margin:8px 0 0;font:800 17px/1.25 var(--body);letter-spacing:-.01em;text-wrap:balance}
.it:hover h3{color:var(--yel)}
.empty{color:var(--mute);display:none;padding:20px 0}
.box{margin:30px 0;border:1px solid var(--yel);border-radius:16px;padding:18px 20px;display:grid;gap:10px;background:linear-gradient(180deg,#1a180f,var(--panel))}
.box h2{margin:0;font:900 21px/1.2 var(--body);letter-spacing:-.01em}
.box p{margin:0;color:var(--mute);font-size:15px}
.box .bt{display:flex;gap:10px;flex-wrap:wrap}
.btn{display:inline-block;background:var(--yel);color:#141414;font:800 15px/1 var(--body);padding:13px 16px;border-radius:999px;text-decoration:none}
.btn.gh{background:transparent;color:var(--ink);border:1px solid var(--line)}
.foot{margin-top:40px;border-top:1px solid var(--line);color:var(--mute);font-size:13.5px}
.foot .w{padding-block:24px 40px;display:grid;gap:10px}
.foot a{color:var(--ink);text-underline-offset:3px;text-decoration-color:var(--yel)}
/* artigo */
.art{max-width:720px;margin:0 auto;padding-block:22px 10px}
.crumb{font:700 12px/1 var(--mono);letter-spacing:.1em;text-transform:uppercase;color:var(--mute);text-decoration:none}
.art h1{font:900 clamp(30px,6vw,46px)/1.05 var(--body);letter-spacing:-.03em;margin:14px 0 14px;text-wrap:balance}
.lede{font-size:19px;line-height:1.5;color:#d9d4c7;margin:0 0 20px}
.art figure{margin:0 0 24px}
.art figure img{width:100%;max-width:420px;display:block;border-radius:14px;border:1px solid var(--line)}
.txt p{margin:0 0 16px;font-size:17.5px;line-height:1.65}
.txt h2{font:900 21px/1.25 var(--body);margin:28px 0 10px;letter-spacing:-.01em}
.txt ul{margin:0 0 16px;padding-left:22px;font-size:17px}
.txt li{margin-bottom:8px}
.txt strong{color:#fff;background:linear-gradient(transparent 62%,rgba(255,212,71,.28) 0)}
.src{border-top:1px solid var(--line);padding-top:18px;margin-top:10px}
.src h2{font:700 12px/1 var(--mono);letter-spacing:.2em;text-transform:uppercase;color:var(--yel);margin:0 0 12px}
.src ol{margin:0;padding-left:20px;display:grid;gap:8px;font-size:15px}
.src a{overflow-wrap:anywhere;text-underline-offset:3px;text-decoration-color:var(--yel)}
.share{display:flex;gap:10px;flex-wrap:wrap;margin:22px 0 0}
.note{font-size:13px;color:var(--mute);margin:18px 0 0}
@media (max-width:720px){.hero{grid-template-columns:1fr;gap:0}.hero img{display:none}.today{display:none}}
@media (prefers-reduced-motion:reduce){.tick .tr{animation:none;padding-left:0}.tick .lb i{animation:none}}
"""

CF = """<!-- Cloudflare Web Analytics --><script type='module' src='https://static.cloudflareinsights.com/beacon.min.js' data-cf-beacon='{"token": "21872373fe264540a79be1f6ea406933"}'></script>"""


def shell(title, desc, body, og_img, canon, extra_js=""):
    return f"""<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>{esc(title)}</title>
<meta name="description" content="{esc(desc)}">
<meta property="og:title" content="{esc(title)}">
<meta property="og:description" content="{esc(desc)}">
<meta property="og:image" content="{esc(og_img)}">
<meta property="og:type" content="article">
<link rel="canonical" href="{esc(canon)}">
<link rel="icon" href="../logo.png">
{FONTS}
<style>{CSS}</style>
</head>
<body>
{body}
{CF}
<script>window.LC_PAGINA = 'noticias';</script>
<script src="/contador/c.js"></script>
{extra_js}
</body>
</html>
"""


def masthead(today):
    return f"""<header class="mast"><div class="w">
  <a class="logo" href="./"><img src="../logo.png" alt=""><span><b>Notícias da Loja</b><small>para quem vive fora</small></span></a>
  <span class="today">{esc(today)}</span>
</div></header>"""


def ticker(items):
    hot = [n for n in items if n.get("urgente")] or items
    links = "".join(f'<a href="{esc(url_of(n))}">{esc(n.get("ticker") or n["titulo"])}</a>' for n in hot[:6])
    return f'<div class="tick" role="region" aria-label="Última hora"><span class="lb"><i></i>Última hora</span><div class="run"><div class="tr">{links}{links}</div></div></div>'


def selo(n):
    s = f'<span class="v {n["selo"][0]}">{esc(n["selo"][1])}</span>'
    if n.get("urgente"):
        s = '<span class="v hot">● Última hora</span>' + s
    return s


def cta_box(cat, ev):
    t, p, u1, b1, u2, b2 = CTA.get(cat, CTA["portugal"])
    return f"""<aside class="box"><h2>{esc(t)}</h2><p>{esc(p)}</p><div class="bt"><a class="btn" href="{u1}" data-c="{ev}_cta1">{esc(b1)}</a><a class="btn gh" href="{u2}" data-c="{ev}_cta2">{esc(b2)}</a></div></aside>"""


FOOT = """<footer class="foot"><div class="w">
  <span><a href="../">alojadoimigrante.com</a> · <a href="../checagens/">Fatos e Fontes</a> · <a href="https://www.instagram.com/alojadoimigrante.pt/" target="_blank" rel="noopener">Instagram</a> · <a href="../whatsapp.html" target="_blank" rel="noopener">WhatsApp</a></span>
  <span>Conteúdo informativo e apartidário, com as fontes de cada notícia. A Loja do Imigrante presta consultoria e apoio documental e não é escritório de advocacia. Encontrou um erro? Mande uma mensagem no Instagram.</span>
</div></footer>"""


def render_corpo(lines):
    out, ul = [], []
    def flush():
        if ul:
            out.append("<ul>" + "".join(f"<li>{inl(x)}</li>" for x in ul) + "</ul>"); ul.clear()
    for l in lines:
        if l.startswith("- "):
            ul.append(l[2:]); continue
        flush()
        if l.startswith("## "):
            out.append(f"<h2>{inl(l[3:])}</h2>")
        else:
            out.append(f"<p>{inl(l)}</p>")
    flush()
    return "\n".join(out)


def main():
    items = json.load(open(os.path.join(AQUI, "dados.json")))
    items.sort(key=lambda n: n["data"], reverse=True)
    d = date.today()
    today = f"{d.day} {MES[d.month-1]} {d.year}"
    top, rest = items[0], items[1:]

    lis = "".join(f'''<a class="it" href="{esc(url_of(n))}" data-cat="{n["cat"]}"><img src="{esc(n["capa"])}" alt="" loading="lazy"><span><span class="meta">{selo(n)}<span class="cat">{CATN.get(n["cat"], "")}</span><span>{dlabel(n["data"])}</span></span><h3>{esc(n["titulo"])}</h3></span></a>''' for n in rest)
    chips = "".join(f'<button class="chip" data-f="{k}" aria-pressed="{"true" if k == "todas" else "false"}">{v}</button>' for k, v in FILTROS)
    body = f"""{masthead(today)}
{ticker(items)}
<main class="w">
  <a class="hero" href="{esc(url_of(top))}" data-c="destaque">
    <img src="{esc(top["capa"])}" alt="">
    <span><span class="meta">{selo(top)}<span class="cat">{CATN.get(top["cat"], "")}</span><span>{dlabel(top["data"])}</span></span>
    <h1>{esc(top["titulo"])}</h1><p>{esc(top.get("chamada", ""))}</p><span class="more">Ler a notícia →</span></span>
  </a>
  <nav class="filt" aria-label="Filtrar notícias">{chips}</nav>
  <h2 class="sec">Mais notícias</h2>
  <div class="list" id="list">{lis}</div>
  <p class="empty" id="empty">Ainda não temos notícias nesta seção. Volte amanhã!</p>
  {cta_box("portugal", "home")}
</main>
{FOOT}"""
    js = """<script>
try{LC.contaUmaVez('noticias_abriu')}catch(e){}
var ch=document.querySelectorAll('.chip'),its=document.querySelectorAll('#list .it'),em=document.getElementById('empty');
ch.forEach(function(c){c.addEventListener('click',function(){ch.forEach(function(x){x.setAttribute('aria-pressed',x===c)});var f=c.dataset.f,n=0;
its.forEach(function(i){var s=f==='todas'||i.dataset.cat===f;i.style.display=s?'':'none';if(s)n++});em.style.display=n?'none':'block';try{LC.conta('noticias_filtro_'+f)}catch(e){}})});
</script>"""
    og = SITE + top["capa"]
    open(os.path.join(AQUI, "index.html"), "w").write(shell("Notícias da Loja do Imigrante", "Notícias do dia para imigrantes em Portugal e na Espanha, com fontes oficiais. Fato ou fake, atualizações da AIMA, extranjería e mais.", body, og, SITE, js))

    for n in items:
        if n.get("link"):
            continue
        outros = [x for x in items if x is not n][:4]
        mais = "".join(f'''<a class="it" href="{esc(url_of(x))}"><img src="{esc(x["capa"])}" alt="" loading="lazy"><span><span class="meta">{selo(x)}<span>{dlabel(x["data"])}</span></span><h3>{esc(x["titulo"])}</h3></span></a>''' for x in outros)
        fontes = "".join(f'<li><a href="{esc(u)}" target="_blank" rel="noopener">{esc(t)}</a></li>' for t, u in n["fontes"])
        url = SITE + n["slug"] + ".html"
        wa = "https://wa.me/?text=" + quote(n["titulo"] + " " + url)
        body = f"""{masthead(today)}
{ticker(items)}
<main class="w"><article class="art">
  <a class="crumb" href="./">← Todas as notícias</a>
  <h1>{esc(n["titulo"])}</h1>
  <div class="meta" style="margin-bottom:18px">{selo(n)}<span class="cat">{CATN.get(n["cat"], "")}</span><span>{dlabel(n["data"])}</span></div>
  <p class="lede">{esc(n["chamada"])}</p>
  <div class="txt">{render_corpo(n["corpo"])}</div>
  {cta_box(n.get("cta", n["cat"]), "art")}
  <section class="src"><h2>Fontes</h2><ol>{fontes}</ol></section>
  <div class="share"><a class="btn gh" href="{wa}" target="_blank" rel="noopener" data-c="art_partilhar">Mandar para um amigo no WhatsApp</a></div>
  <p class="note">Informação atualizada em {dlabel(n["data"])}. As regras podem mudar: confirme sempre no site oficial antes de fazer o seu pedido.</p>
  <h2 class="sec" style="margin-top:34px">Leia também</h2>
  <div class="list">{mais}</div>
</article></main>
{FOOT}"""
        js = f"<script>try{{LC.contaUmaVez('noticia_{n['slug'][:40]}')}}catch(e){{}}</script>"
        open(os.path.join(AQUI, n["slug"] + ".html"), "w").write(shell(n["titulo"] + " · Notícias da Loja", n["chamada"], body, SITE + n["capa"], url, js))
    print(len(items), "notícias")


if __name__ == "__main__":
    main()
