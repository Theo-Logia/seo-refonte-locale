"""Contrôle des titres Elementor sur une liste d'URL, en 1920 et 1366 px (et tablette en option).

Règles (validées avec l'équipe) :
  - H1 : 1 ligne, ou 2 lignes avec 2 à 3 mots sur la 2e ligne (jamais un mot seul) ;
  - H2 : 2 lignes maximum, pas de mot seul en dernière ligne.
Usage : python3 verifier-titres.py urls.txt [--host exemple.fr] [--cookies /chemin/.cookie.json] [--tablette]
Sortie : une ligne par problème, puis un résumé.
"""
import json, sys, os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from cdp import Browser
args = sys.argv[1:]
urls = [u.strip() for u in open(args[0]) if u.strip()]
host = args[args.index('--host') + 1] if '--host' in args else None
cookies = args[args.index('--cookies') + 1] if '--cookies' in args else None
largeurs = [(1920, False), (1366, False)] + ([(820, True)] if '--tablette' in args else [])
def ok(lines, h1):
    if not lines: return True
    if h1: return len(lines) == 1 or (len(lines) == 2 and 2 <= len(lines[-1].split()) <= 3)
    return len(lines) <= 2 and (len(lines) == 1 or len(lines[-1].split()) >= 2)
b = Browser(host=host); pb = 0
if cookies: b.login_cookies(cookies)
try:
    for u in urls:
        for w, mob in largeurs:
            b.open(u, w=w, h=1000, mobile=mob)
            lv = b.eval("Object.fromEntries([...document.querySelectorAll('h1.elementor-heading-title')].map(h=>[h.closest('.elementor-element').dataset.id,1]))")
            for eid, lines in b.headings().items():
                if not ok(lines, eid in lv):
                    pb += 1; print(f'{w}px  {u}  {eid}  {" / ".join(lines)}', flush=True)
            if b.eval('document.documentElement.scrollWidth>innerWidth'): pb += 1; print(f'{w}px  {u}  DÉBORDEMENT HORIZONTAL')
finally: b.close()
print(f'{len(urls)} pages contrôlées, {pb} problème(s)')
