"""Gera a capa (1080x1350, para o site) e o story (1080x1920, para o Instagram) de uma notícia.
Uso: python3 noticias/capa.py <slug> [pasta_do_story]"""
import json, os, sys
from PIL import Image, ImageDraw, ImageFont

AQUI = os.path.dirname(os.path.abspath(__file__))
F = "/usr/share/fonts/opentype/inter/Inter-{}.otf"
BG, INK, MUTE, YEL, RED, PANEL = (12, 12, 11), (243, 239, 228), (162, 157, 144), (255, 212, 71), (214, 40, 40), (22, 22, 20)
PAIS = {"portugal": "🇵🇹 PORTUGAL", "espanha": "ESPANHA", "brasil": "BRASIL", "mundo": "MUNDO", "checagem": "CHECAGEM"}
PAIS_TXT = {"portugal": "PORTUGAL", "espanha": "ESPANHA", "brasil": "BRASIL", "mundo": "MUNDO", "checagem": "CHECAGEM"}


def font(w, s):
    return ImageFont.truetype(F.format(w), s)


def wrap(d, text, f, maxw):
    lines, cur = [], ""
    for w in text.split():
        t = (cur + " " + w).strip()
        if d.textlength(t, font=f) <= maxw:
            cur = t
        else:
            lines.append(cur); cur = w
    if cur:
        lines.append(cur)
    return lines


def fit_title(d, text, maxw, maxh, start, minsize=54):
    s = start
    while s >= minsize:
        f = font("Black", s)
        ls = wrap(d, text, f, maxw)
        h = len(ls) * int(s * 1.08)
        if h <= maxh:
            return f, ls, s
        s -= 4
    f = font("Black", minsize)
    return f, wrap(d, text, f, maxw), minsize


def render(n, W, H, story=False):
    im = Image.new("RGB", (W, H), BG)
    d = ImageDraw.Draw(im)
    M = 80
    # faixa vermelha de última hora
    top = 150 if story else 70
    bar_h = 86
    d.rectangle([0, top, W, top + bar_h], fill=RED)
    label = "ÚLTIMA HORA" if n.get("urgente") else n["selo"][1]
    d.text((M, top + bar_h / 2), "● " + label, font=font("Black", 40), fill=(255, 255, 255), anchor="lm")
    d.text((W - M, top + bar_h / 2), PAIS_TXT.get(n["cat"], ""), font=font("Bold", 30), fill=(255, 225, 225), anchor="rm")
    # data
    y = top + bar_h + 60
    a, m, dd = n["data"].split("-")
    MES = "jan fev mar abr mai jun jul ago set out nov dez".split()
    d.text((M, y), f"{int(dd)} {MES[int(m)-1]} {a}".upper(), font=font("Bold", 30), fill=YEL)
    y += 70
    # título
    foot = 360 if story else 230
    maxh = H - y - foot - (330 if story else 190)
    f, ls, s = fit_title(d, n["titulo"], W - 2 * M, maxh, 108 if story else 96)
    for l in ls:
        d.text((M, y), l, font=f, fill=INK)
        y += int(s * 1.08)
    # linha amarela
    y += 30
    d.rectangle([M, y, M + 140, y + 10], fill=YEL)
    y += 50
    # chamada curta
    fc = font("Medium", 38 if story else 34)
    for l in wrap(d, n["chamada"], fc, W - 2 * M)[:4 if story else 3]:
        d.text((M, y), l, font=fc, fill=MUTE)
        y += 52 if story else 46
    # rodapé
    if story:
        by = H - 470
        d.rounded_rectangle([M, by, W - M, by + 130], radius=65, fill=YEL)
        d.text((W / 2, by + 65), "TOQUE NO LINK E LEIA TUDO", font=font("Black", 44), fill=(20, 20, 20), anchor="mm")
        d.text((W / 2, by + 180), "alojadoimigrante.com/noticias", font=font("Bold", 34), fill=INK, anchor="mm")
    logo = Image.open(os.path.join(AQUI, "..", "logo.png")).convert("RGBA")
    ls_ = 92
    logo = logo.resize((ls_, ls_))
    mask = Image.new("L", (ls_, ls_), 0); ImageDraw.Draw(mask).ellipse([0, 0, ls_, ls_], fill=255)
    circ = Image.new("RGB", (ls_, ls_), (255, 255, 255)); circ.paste(logo, (0, 0), logo)
    fy = H - (200 if story else 140)
    im.paste(circ, (M, fy), mask)
    d.text((M + ls_ + 24, fy + 22), "A LOJA DO IMIGRANTE", font=font("Black", 30), fill=INK)
    d.text((M + ls_ + 24, fy + 60), "Notícias para quem vive fora · com fontes", font=font("Medium", 24), fill=MUTE)
    return im


if __name__ == "__main__":
    slug = sys.argv[1]
    dados = json.load(open(os.path.join(AQUI, "dados.json")))
    n = next(x for x in dados if x["slug"] == slug)
    render(n, 1080, 1350).save(os.path.join(AQUI, "capas", slug + ".jpg"), quality=88)
    if len(sys.argv) > 2:
        render(n, 1080, 1920, story=True).save(os.path.join(sys.argv[2], slug + "_story.png"))
    print("ok", slug)
