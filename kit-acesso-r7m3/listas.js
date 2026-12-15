// Uma lista por compra: pede confirmação da área, guarda a escolha no servidor e bloqueia as outras.
(function () {
  var API = '/kit-acesso-r7m3/baixar.php';
  var PAG = window.LISTA_PAGINA || 'kit';
  var q = new URLSearchParams(location.search), s = q.get('s') || '';
  try { if (s) localStorage.setItem('ldi_compra', s); else s = localStorage.getItem('ldi_compra') || ''; } catch (e) {}
  var btns = [].slice.call(document.querySelectorAll('[data-a]'));
  var css = document.createElement('style');
  css.textContent = '.ldi-ov{position:fixed;inset:0;background:rgba(0,30,22,.75);display:none;align-items:center;justify-content:center;padding:16px;z-index:50}.ldi-ov.on{display:flex}.ldi-box{background:#FFF3D6;color:#003D2E;border-radius:18px;padding:20px;max-width:420px;width:100%;font:16px/1.45 system-ui,sans-serif}.ldi-box h3{margin:0 0 8px;font-size:22px}.ldi-box .ar{background:#003D2E;color:#FFD447;border-radius:12px;padding:12px 14px;font-weight:800;font-size:18px;margin:10px 0}.ldi-box .w{background:#ffe1c4;border-radius:10px;padding:10px 12px;font-size:14px;margin:8px 0 14px}.ldi-box button{display:block;width:100%;border:0;border-radius:12px;padding:14px;font:800 17px system-ui,sans-serif;margin-top:8px;cursor:pointer}.ldi-sim{background:#003D2E;color:#FFD447}.ldi-nao{background:transparent;color:#003D2E;text-decoration:underline}.btn.ldi-off{opacity:.35;pointer-events:none}.btn.ldi-minha{outline:4px solid #C65A0A}.ldi-msg{background:#003D2E;color:#FFF3D6;border-radius:12px;padding:12px 14px;margin:8px 0;font-size:15px}';
  document.head.appendChild(css);
  var ov = document.createElement('div'); ov.className = 'ldi-ov';
  ov.innerHTML = '<div class="ldi-box" role="dialog" aria-modal="true"><h3>Esta é a sua área?</h3><div class="ar" id="ldi-ar"></div><p>Confirme que é a área em que você tem experiência e sabe trabalhar bem.</p><div class="w">⚠️ Cada compra dá direito a <b>uma lista</b>. Depois de confirmar, não dá para trocar.</div><button class="ldi-sim" id="ldi-sim">Sim, é a minha área. Baixar a lista</button><button class="ldi-nao" id="ldi-nao">Não, quero escolher outra</button></div>';
  document.body.appendChild(ov);
  var msg = document.createElement('div'); msg.className = 'ldi-msg'; msg.style.display = 'none';
  if (btns[0]) btns[0].parentNode.insertBefore(msg, btns[0]);
  function aviso(t) { msg.innerHTML = t; msg.style.display = 'block'; }
  function marca(a, nome) {
    btns.forEach(function (b) { if (b.dataset.a === a) { b.classList.add('ldi-minha'); b.querySelector('b').textContent = 'Baixar de novo ↓'; } else b.classList.add('ldi-off'); });
    aviso('✅ A sua lista: <b>' + nome + '</b>. <a href="' + link(a) + '" style="color:#FFD447;font-weight:800">Toque aqui para abrir a lista</a>. Se não abrir, toque nos 3 pontinhos (⋯) e escolha "Abrir no navegador", ou escreva para contato@alojadoimigrante.com.');
  }
  if (!s) { aviso('Para baixar a sua lista, abra esta página pelo link que apareceu logo após o pagamento. Perdeu o link? Escreva para contato@alojadoimigrante.com com o e-mail da compra.'); btns.forEach(function (b) { b.classList.add('ldi-off'); }); }
  else fetch(API + '?info=1&s=' + encodeURIComponent(s)).then(function (r) { return r.json(); }).then(function (j) { if (j.area) marca(j.area, j.nome); }).catch(function () {});
  var atual = null;
  // abre o PDF no próprio navegador (funciona também dentro do Instagram/Facebook, onde o download direto falha)
  function link(a) { return API + '?s=' + encodeURIComponent(s) + '&a=' + a + '&p=' + PAG + '&ver=1'; }
  function abre(a) { location.href = link(a); }
  function baixa(a, ok) {
    var u = API + '?s=' + encodeURIComponent(s) + '&a=' + a + '&p=' + PAG + (ok ? '&ok=1' : '');
    return fetch(u, { method: 'GET' }).then(function (r) {
      var ct = r.headers.get('Content-Type') || '';
      if (r.ok && ct.indexOf('pdf') > -1) return 'ok';
      return r.json().then(function (j) { return j; });
    });
  }
  btns.forEach(function (b) {
    b.addEventListener('click', function (ev) {
      ev.preventDefault(); if (!s) return;
      if (b.classList.contains('ldi-minha')) { abre(b.dataset.a); return; }
      atual = b; document.getElementById('ldi-ar').textContent = b.dataset.n; ov.classList.add('on');
    });
  });
  document.getElementById('ldi-nao').onclick = function () { ov.classList.remove('on'); };
  document.getElementById('ldi-sim').onclick = function () {
    var b = atual; ov.classList.remove('on'); if (!b) return;
    baixa(b.dataset.a, true).then(function (res) {
      if (res === 'ok') { var n = b.dataset.n; marca(b.dataset.a, n); try { LC.conta('lista_' + b.dataset.a); } catch (e) {} setTimeout(function () { abre(b.dataset.a); }, 400); }
      else if (res && res.erro === 'outra') marca(res.area, res.nome);
      else aviso('Não foi possível baixar agora. Tente de novo ou escreva para contato@alojadoimigrante.com.');
    }).catch(function () { aviso('Sem ligação à internet? Tente de novo daqui a pouco.'); });
  };
})();
