"""Mini client CDP (stdlib, sans dépendance) : pilote Chromium headless pour mesurer les retours à la ligne
des titres Elementor, tester un texte ou une largeur sans rien écrire, et faire des captures.

  from cdp import Browser, shot
  b = Browser(host='exemple.fr')            # host : résout le domaine sur 127.0.0.1 (site servi en local)
  b.login_cookies('/chemin/.cookie.json')   # optionnel : voir les pages programmées / brouillons
  b.open('https://exemple.fr/page/', w=1920)
  b.headings()                               # {id_element: [ligne1, ligne2]}
  b.test('e73cdac', 'Texte <span>coloré</span>', 1100)   # lignes obtenues, page non modifiée
  shot(b, '/tmp/x.png', '[data-id="c431d21"]')
  b.close()

Limites connues : les animations CSS ne progressent pas toujours en headless (opacité figée) ; vérifier
alors dans le navigateur de l'app. Les sections Elementor « invisibles » (animations d'entrée) doivent être
révélées avant une capture : b.eval("document.querySelectorAll('.elementor-invisible').forEach(e=>e.classList.remove('elementor-invisible'))").
"""
import socket, base64, os, json, struct, subprocess, time, urllib.request, sys

class WS:
    def __init__(s, url):
        assert url.startswith('ws://'); hp, path = url[5:].split('/', 1); h, p = hp.split(':')
        s.sock = socket.create_connection((h, int(p)), timeout=120)
        key = base64.b64encode(os.urandom(16)).decode()
        s.sock.send(f"GET /{path} HTTP/1.1\r\nHost: {hp}\r\nUpgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Key: {key}\r\nSec-WebSocket-Version: 13\r\n\r\n".encode())
        buf = b''
        while b'\r\n\r\n' not in buf: buf += s.sock.recv(4096)
        s.buf = buf.split(b'\r\n\r\n', 1)[1]; s.id = 0
    def _recvn(s, n):
        while len(s.buf) < n: s.buf += s.sock.recv(65536)
        d, s.buf = s.buf[:n], s.buf[n:]; return d
    def send(s, obj):
        data = json.dumps(obj).encode(); m = os.urandom(4); l = len(data)
        hdr = b'\x81' + (bytes([0x80 | l]) if l < 126 else (b'\xfe' + struct.pack('>H', l) if l < 65536 else b'\xff' + struct.pack('>Q', l)))
        s.sock.send(hdr + m + bytes(b ^ m[i % 4] for i, b in enumerate(data)))
    def recv(s):
        msg = b''
        while True:
            b1, b2 = self_b = s._recvn(2)
            l = b2 & 0x7f
            if l == 126: l = struct.unpack('>H', s._recvn(2))[0]
            elif l == 127: l = struct.unpack('>Q', s._recvn(8))[0]
            msg += s._recvn(l)
            if b1 & 0x80: return json.loads(msg)
    def call(s, method, **params):
        s.id += 1; i = s.id; s.send({'id': i, 'method': method, 'params': params})
        while True:
            r = s.recv()
            if r.get('id') == i: return r.get('result', r)

JS_L = r"""window.__L=h=>{const o=h.innerHTML;const txt=h.textContent.trim().split(/[ \t\n]+/);h.innerHTML=txt.map(w=>'<i style="font-style:normal">'+w+'</i>').join(' ');const M={};[...h.querySelectorAll('i')].forEach((i,k)=>{const t=Math.round(i.getBoundingClientRect().top);(M[t]=M[t]||[]).push(txt[k])});h.innerHTML=o;return Object.values(M).map(l=>l.join(' '))};"""

class Browser:
    def __init__(s, port=9333, host=None):
        args = ['chromium', '--headless', '--no-sandbox', '--disable-gpu', f'--remote-debugging-port={port}',
            f'--user-data-dir=/tmp/chr-cdp-{port}', '--ignore-certificate-errors']
        if host: args.append(f'--host-resolver-rules=MAP {host} 127.0.0.1')
        s.p = subprocess.Popen(args + ['about:blank'],
            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        for _ in range(50):
            try: tl = json.load(urllib.request.urlopen(f'http://127.0.0.1:{port}/json/list')); break
            except Exception: time.sleep(0.2)
        s.ws = WS([t for t in tl if t['type'] == 'page'][0]['webSocketDebuggerUrl'])
        s.ws.call('Page.enable'); s.ws.call('Runtime.enable')
    def open(s, url, w=1920, h=1080, mobile=False):
        s.ws.call('Emulation.setDeviceMetricsOverride', width=w, height=h, deviceScaleFactor=1, mobile=mobile)
        s.ws.call('Page.navigate', url=url)
        s.eval("new Promise(r=>{const c=()=>document.readyState==='complete'?r(1):setTimeout(c,100);c()})")
        s.eval("document.fonts.ready.then(()=>new Promise(r=>setTimeout(r,800)))")
        s.eval(JS_L)
    def eval(s, expr):
        r = s.ws.call('Runtime.evaluate', expression=expr, awaitPromise=True, returnByValue=True)
        return r.get('result', {}).get('value', r)
    def headings(s):
        return s.eval("Object.fromEntries([...document.querySelectorAll('h1.elementor-heading-title,h2.elementor-heading-title')].map(h=>[h.closest('.elementor-element').dataset.id,__L(h)]))")
    def test(s, eid, html, w=None):
        return s.eval("(()=>{const h=document.querySelector('[data-id=\"%s\"] .elementor-heading-title');if(!h)return null;const wd=h.closest('.elementor-widget');const o=h.innerHTML,os=wd.getAttribute('style')||'';h.innerHTML=%s;%s;const r=__L(h);h.innerHTML=o;wd.setAttribute('style',os);return r})()" % (eid, json.dumps(html), (f"wd.style.width='{w}px';wd.style.maxWidth='{w}px'" if w else '')))
    def login_cookies(s, path):
        """Cookies d'admin WordPress générés par : wp eval (voir SKILL.md, étape vérification)."""
        c = json.load(open(path)); dom = c.pop('_domain')
        for name, val in c.values(): s.ws.call('Network.setCookie', name=name, value=val, domain=dom, path='/', secure=True)
    def close(s): s.p.kill()

if __name__ == '__main__':
    # python3 cdp.py URL [largeur] [host] : affiche les lignes de chaque H1/H2 Elementor
    b = Browser(host=sys.argv[3] if len(sys.argv) > 3 else None)
    try:
        b.open(sys.argv[1], w=int(sys.argv[2]) if len(sys.argv) > 2 else 1920)
        print(json.dumps(b.headings(), ensure_ascii=False, indent=0))
    finally: b.close()

def shot(b, path, sel=None, full=False):
    import base64
    if sel:
        b.eval("(()=>{const e=document.querySelector(%s);e.scrollIntoView({block:'center'});})()" % json.dumps(sel))
        b.eval("new Promise(r=>setTimeout(r,1500))")
        r = b.eval("(()=>{const x=document.querySelector(%s).getBoundingClientRect();return {x:x.left+scrollX,y:x.top+scrollY,w:x.width,h:x.height}})()" % json.dumps(sel))
        clip = {'x': max(r['x']-20,0), 'y': max(r['y']-20,0), 'width': r['w']+40, 'height': r['h']+40, 'scale': 1}
        res = b.ws.call('Page.captureScreenshot', format='png', clip=clip, captureBeyondViewport=True)
    else:
        res = b.ws.call('Page.captureScreenshot', format='png', captureBeyondViewport=full)
    open(path, 'wb').write(base64.b64decode(res['data']))
