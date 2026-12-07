/* MBS Event Forms — runs inside (function(CFG){ ... })(config). No libraries. */
var root = document.getElementById(CFG.id);
if (!root) return;
var form = root.querySelector('.mbs-ef-form');
var errBox = root.querySelector('.mbs-ef-err');
var btn = root.querySelector('.mbs-ef-form .mbs-ef-btn');
var started = Date.now();
var busy = false;

function field(name) { return form.querySelector('[name="' + name + '"]'); }
function mark(name, bad) {
  var wrap = form.querySelector('.mbs-ef-field[data-f="' + name + '"]');
  if (wrap) wrap.classList.toggle('bad', !!bad);
}
function showErr(msg, name) {
  errBox.textContent = msg;
  errBox.hidden = false;
  if (name) { mark(name, true); var el = field(name); if (el) el.focus(); }
}
function clearErr() {
  errBox.hidden = true; errBox.textContent = '';
  ['first', 'last', 'email'].forEach(function (n) { mark(n, false); });
}
function validEmail(v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v); }

['first', 'last', 'email'].forEach(function (n) {
  var el = field(n);
  if (el) el.addEventListener('input', function () { mark(n, false); });
});

form.addEventListener('submit', function (e) {
  e.preventDefault();
  if (busy) return;
  clearErr();
  var first = field('first').value.trim(), last = field('last').value.trim(), email = field('email').value.trim();
  if (!first) return showErr(CFG.msg.first, 'first');
  if (!last) return showErr(CFG.msg.last, 'last');
  if (!validEmail(email)) return showErr(CFG.msg.email, 'email');

  var data = new FormData(form);
  data.set('action', 'mbs_ef_submit');
  data.set('t', String(Date.now() - started));
  busy = true; btn.disabled = true;
  var label = btn.textContent; btn.textContent = '…';

  fetch(CFG.ajax, { method: 'POST', body: data, credentials: 'same-origin' })
    .then(function (r) { return r.json(); })
    .then(function (res) {
      busy = false; btn.disabled = false; btn.textContent = label;
      if (!res || !res.ok) return showErr((res && res.error) || CFG.msg.fail, res && res.field);
      var thanks = root.querySelector('.mbs-ef-step-thanks');
      var gal = thanks.querySelector('.mbs-ef-gallery');
      var onScreen = thanks.querySelector('.mbs-ef-thanks-text');
      var byEmail = thanks.querySelector('.mbs-ef-thanks-email');
      if (res.mode === 'email') {
        // "We've sent it to jane@…" — their own address back, so a typo is obvious. Text nodes
        // only: the address is never parsed as HTML.
        var walk = document.createTreeWalker(byEmail, NodeFilter.SHOW_TEXT, null, false), n;
        while ((n = walk.nextNode())) n.nodeValue = n.nodeValue.split('{email}').join(email);
        byEmail.hidden = false; if (onScreen) onScreen.hidden = true; gal.hidden = true;
      } else {
        byEmail.hidden = true;
        if (res.gallery) { gal.href = res.gallery; gal.hidden = false; } else { gal.hidden = true; }
      }
      root.querySelector('.mbs-ef-step-form').hidden = true;
      thanks.hidden = false;
      try { root.scrollIntoView({ behavior: 'smooth', block: 'start' }); } catch (x) {}
    })
    .catch(function () {
      busy = false; btn.disabled = false; btn.textContent = label;
      showErr(CFG.msg.fail);
    });
});
