// Разбирает строку вроде «Castrol Edge 5W-30 4 л 12 500» на поля товара. Проверка: node tools/test_razbor.js
function razbor(s, brands) {
  'use strict';
  var r = {};
  function take(re, key, fn) {
    if (key in r) return;
    s = s.replace(re, function () {
      r[key] = fn.apply(null, arguments);
      return ' | '; // метка: здесь было что-то ещё
    });
  }
  s = ' ' + s.replace(/[\s\u00a0,;]+(?=\D)|[\s\u00a0]+/g, ' ') + ' ';
  take(/ аналог\S* /i, 'orig', function () { return '0'; });
  take(/ оригинал\S* /i, 'orig', function () { return '1'; });
  // W, набранную в русской раскладке, тоже понимаем
  take(/ (\d{1,2}) ?[wвц][ -]?(\d{2}) /i, 'grade', function (_, a, b) { return a + 'W-' + b; });
  take(/ (?:dot|дот)[ -]?(\d)(?:[.,](\d))? /i, 'grade', function (_, a, b) { return 'DOT ' + a + (b ? '.' + b : ''); });
  take(/ (\d+(?:[.,]\d+)?) ?(?:литр\S*|л|l)\.? /i, 'vol', function (_, a) { return a.replace('.', ','); });
  take(/ (\d+) ?(?:мл|ml)\.? /i, 'vol', function (_, a) { return String(a / 1000).replace('.', ','); });
  take(/ (\d{5}-[\dA-Z]{5}) /i, 'sku', function (_, a) { return a.toUpperCase(); });
  // Допусков бывает несколько подряд: API SP, ILSAC GF-6A
  var spec = [];
  s = s.replace(/ (API|ILSAC|ACEA|JASO|FMVSS) ([\w\/-]+)(?= )/gi, function (_, a, b) { spec.push((a + ' ' + b).toUpperCase()); return ' |'; });
  if (spec.length) r.spec = spec.join(', ');
  // Цена — число с валютой, в самом конце строки или от пяти цифр. Иначе это часть названия: Top Tec 4200
  [/ (\d{1,3}(?: \d{3})+|\d{3,7}) ?(?:₸|тг|тенге|kzt)\.? /i, / (\d{1,3}(?: \d{3})+|\d{3,7}) $/, / (\d{1,3} \d{3}|\d{5,7}) /].forEach(function (re) {
    take(re, 'price', function (_, a) { return a.replace(/ /g, '').replace(/\B(?=(\d{3})+$)/g, ' '); });
  });
  s = s.replace(/ (?:(?:моторн|тормозн)\S*|масл[оа]|жидкост[ьи]|для)(?= )/gi, ' ').replace(/[| ]+/g, ' ').trim();
  if (!s) return r;
  // Известный бренд узнаём и из двух слов, иначе брендом считаем первое слово
  var low = s.toLowerCase() + ' ', known = brands.filter(function (b) { return low.indexOf(b.toLowerCase() + ' ') === 0; })
    .sort(function (a, b) { return b.length - a.length; })[0];
  r.brand = known || s.split(' ')[0].replace(/^./, function (c) { return c.toUpperCase(); });
  var line = s.slice(r.brand.length).trim();
  if (line) r.line = line;
  return r;
}
if (typeof module !== 'undefined') module.exports = razbor;
