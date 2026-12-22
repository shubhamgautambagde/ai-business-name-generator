// Progressive enhancement only — every core flow also works without JS
// except live domain checks, which need Fetch.
(function () {
  'use strict';
  var csrf = '';
  var meta = document.querySelector('meta[name="csrf-token"]');
  var field = document.querySelector('input[name="_csrf"]');
  csrf = meta ? meta.getAttribute('content') : (field ? field.value : '');

  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var name = btn.getAttribute('data-copy');
      if (navigator.clipboard) {
        navigator.clipboard.writeText(name).then(function () {
          btn.textContent = 'Copied';
          setTimeout(function () { btn.textContent = 'Copy'; }, 1500);
        });
      }
    });
  });

  document.querySelectorAll('[data-domain]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var card = btn.closest('article, td, .card') || document;
      var out = card.querySelector('.domain-result');
      var fixed = btn.getAttribute('data-tld-fixed');
      var select = card.querySelector('[data-tld]');
      var tld = fixed || (select ? select.value : 'com');
      var body = new URLSearchParams({
        label: btn.getAttribute('data-domain'),
        tld: tld,
        suggestion_id: btn.getAttribute('data-suggestion') || '',
        _csrf: csrf
      });
      btn.disabled = true;
      if (out) { out.textContent = 'Checking ' + btn.getAttribute('data-domain') + '.' + tld + ' via RDAP…'; out.className = 'domain-result unknown'; }
      fetch('index.php?r=domain', { method: 'POST', body: body, headers: { 'X-CSRF-Token': csrf } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!out) return;
          out.textContent = d.domain + ' — ' + d.message + ' (checked ' + d.checked_at + ')';
          out.className = 'domain-result ' + (d.status === 'likely_available' ? 'ok' : (d.status === 'registered' ? 'bad' : 'unknown'));
        })
        .catch(function () {
          if (out) { out.textContent = 'Availability unknown — lookup failed. Try again later.'; out.className = 'domain-result unknown'; }
        })
        .finally(function () { btn.disabled = false; });
    });
  });

  // Compare: cap selection at 4.
  var boxes = document.querySelectorAll('input[name="ids[]"]');
  boxes.forEach(function (box) {
    box.addEventListener('change', function () {
      var checked = document.querySelectorAll('input[name="ids[]"]:checked');
      if (checked.length > 4) { box.checked = false; alert('Compare up to 4 names at a time.'); }
    });
  });
})();
