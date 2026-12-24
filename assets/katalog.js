// Фильтры каталога: все карточки уже есть в HTML, здесь только прячем лишние
(function () {
  'use strict';
  var cards = Array.prototype.slice.call(document.querySelectorAll('.good'));
  var chips = document.querySelectorAll('.chip');
  var stock = document.getElementById('stock');
  var none = document.querySelector('.none');
  var shown = document.querySelector('.shown');
  var f = { grade: '', brand: '', vol: '', stock: '' };

  function apply() {
    var n = 0;
    cards.forEach(function (c) {
      var ok = Object.keys(f).every(function (k) { return !f[k] || c.dataset[k] === f[k]; });
      c.hidden = !ok;
      if (ok) n++;
    });
    chips.forEach(function (b) { b.setAttribute('aria-pressed', f[b.dataset.k] === b.dataset.v); });
    stock.checked = !!f.stock;
    none.hidden = n > 0;
    shown.textContent = n === cards.length ? '' : shown.dataset.text.replace('{n}', n).replace('{m}', cards.length);
  }

  chips.forEach(function (b) {
    b.addEventListener('click', function () { f[b.dataset.k] = b.dataset.v; apply(); });
  });
  stock.addEventListener('change', function () { f.stock = stock.checked ? '1' : ''; apply(); });
  document.getElementById('reset').addEventListener('click', function () {
    f = { grade: '', brand: '', vol: '', stock: '' };
    apply();
  });
  apply(); // браузер мог запомнить галочку после «Назад»
})();
