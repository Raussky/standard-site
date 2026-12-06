(function () {
  'use strict';

  var PHONE = '77756107077';
  var S = { lang: 'ru', dark: true, brand: 'Toyota', model: '', vin: '', part: '', kind: 'o', hot: -1 };

  // Группы деталей: [название RU, название KK, описание RU, описание KK]
  var GROUPS = [
    ['Двигатель', 'Қозғалтқыш', 'Ремни, цепи, прокладки, помпы, опоры', 'Белдіктер, шынжырлар, төсемдер, помпалар, тіректер'],
    ['Подвеска и ходовая', 'Аспа және жүріс бөлігі', 'Амортизаторы, рычаги, шаровые, ступицы, сайлентблоки', 'Амортизаторлар, иінтіректер, шарлы тіректер, күпшектер, сайлентблоктар'],
    ['Рулевое управление', 'Рөлдік басқару', 'Рейки, наконечники, тяги, насосы ГУР', 'Рейкалар, ұштықтар, тартқыштар, ГУР сорғылары'],
    ['Тормозная система', 'Тежегіш жүйесі', 'Колодки, диски, суппорты, шланги', 'Колодкалар, дискілер, суппорттар, шлангілер'],
    ['Топливная система', 'Отын жүйесі', 'Насосы, форсунки, фильтры', 'Сорғылар, бүріккіштер, сүзгілер'],
    ['Трансмиссия', 'Трансмиссия', 'Сцепление, приводы, ШРУСы, сальники', 'Ілініс, жетектер, ШРУС-тар, тығыздағыштар'],
    ['Расходные материалы', 'Шығын материалдары', 'Масла, фильтры, свечи, жидкости', 'Майлар, сүзгілер, оталдыру білтелері, сұйықтықтар']
  ];

  function pad(n) { return String(n).padStart(2, '0'); }
  function wa(text) { return 'https://wa.me/' + PHONE + '?text=' + encodeURIComponent(text); }
  function get(obj, path) {
    return path.split('.').reduce(function (o, k) { return o == null ? undefined : o[k]; }, obj);
  }

  // Все значения, которые подставляются в страницу, считаются из состояния
  function values() {
    var kk = S.lang === 'kk';
    var dark = S.dark;
    function L(ru, kz) { return kk ? kz : ru; }

    // Время в Актау: UTC+5, магазин работает с 09:00 до 18:00
    var now = new Date(Date.now() + 5 * 3600 * 1000);
    var open = now.getUTCHours() >= 9 && now.getUTCHours() < 18;
    var today = pad(now.getUTCDate()) + '.' + pad(now.getUTCMonth() + 1) + '.' + String(now.getUTCFullYear()).slice(2);

    var hello = L('Здравствуйте! ', 'Сәлеметсіз бе! ');
    var car = [S.brand, S.model.trim()].filter(Boolean).join(' ');
    var lines = [hello + L('Нужна деталь.', 'Бөлшек керек.'), L('Авто: ', 'Көлік: ') + car];
    if (S.vin) lines.push('VIN: ' + S.vin);
    if (S.part.trim()) lines.push(L('Деталь: ', 'Бөлшек: ') + S.part.trim());
    var msg = lines.join('\n');

    var vinLen = S.vin.length;
    var vinHint = L('17 знаков, без букв I, O и Q', '17 таңба, I, O және Q әріптерінсіз');
    if (vinLen > 0 && vinLen < 17) vinHint = L('Осталось знаков: ', 'Қалған таңба: ') + (17 - vinLen);
    if (vinLen === 17) vinHint = L('VIN введён полностью', 'VIN толық енгізілді');

    var cats = GROUPS.map(function (g, i) {
      return {
        n: pad(i + 1),
        name: L(g[0], g[1]),
        ex: L(g[2], g[3]),
        href: wa(hello + L('Интересует группа: ', 'Мына топ керек: ') + L(g[0], g[1]) + L('. Авто: ', '. Көлік: ')),
        cls: S.hot === i ? 'hot' : ''
      };
    });
    var hotCat = S.hot >= 0 ? cats[S.hot] : null;

    var kindName = { o: L('оригинал', 'түпнұсқа'), a: L('аналог', 'аналог'), z: L('деталь под заказ', 'тапсырыспен бөлшек') }[S.kind];

    var V = {
      themeCls: dark ? '' : 'light',
      langCls: kk ? 'kk' : '',
      isDark: dark,
      isLight: !dark,
      isRu: !kk,
      isKk: kk,
      ruCls: kk ? '' : 'on',
      kkCls: kk ? 'on' : '',
      a11y: {
        nav: L('Разделы сайта', 'Сайт бөлімдері'),
        lang: L('Язык', 'Тіл'),
        theme: L(dark ? 'Включить светлую тему' : 'Включить тёмную тему', dark ? 'Ашық тақырыпты қосу' : 'Қараңғы тақырыпты қосу'),
        models: L('Модели, на которые подбираем запчасти', 'Бөлшек таңдайтын модельдер'),
        kind: L('Вид детали', 'Бөлшек түрі'),
        scene: L('Белая Toyota Camry едет по трассе в степи на закате', 'Ақ Toyota Camry кешкі далада тас жолмен келе жатыр')
      },
      openCls: open ? 'open' : '',
      statusText: open
        ? L('Сейчас открыто, до 18:00', 'Қазір ашық, 18:00-ге дейін')
        : L('Сейчас закрыто, откроемся в 09:00', 'Қазір жабық, 09:00-де ашыламыз'),
      today: today,
      ph: {
        model: 'Land Cruiser 200, 2015',
        part: L('Например, передние колодки', 'Мысалы, алдыңғы колодкалар')
      },
      model: S.model,
      vin: S.vin,
      part: S.part,
      vinLen: vinLen,
      vinHint: vinHint,
      vinCls: vinLen === 17 ? 'ok' : '',
      isToyota: S.brand === 'Toyota',
      isLexus: S.brand === 'Lexus',
      toyotaCls: S.brand === 'Toyota' ? 'on' : '',
      lexusCls: S.brand === 'Lexus' ? 'on' : '',
      msg: msg,
      waHref: wa(msg),
      waHello: wa(hello + L('Нужна деталь на Toyota / Lexus.', 'Toyota / Lexus көлігіне бөлшек керек.')),
      capNum: hotCat ? hotCat.n + ' / 07' : '01–07',
      capName: hotCat ? hotCat.name : L('Выберите узел на автомобиле', 'Көліктен торапты таңдаңыз'),
      isO: S.kind === 'o',
      isA: S.kind === 'a',
      isZ: S.kind === 'z',
      tabO: S.kind === 'o' ? 'on' : '',
      tabA: S.kind === 'a' ? 'on' : '',
      tabZ: S.kind === 'z' ? 'on' : '',
      kindHref: wa(hello + L('Интересует ', 'Маған керегі: ') + kindName + L('. Авто: ', '. Көлік: '))
    };

    V.hs = {};
    cats.forEach(function (c, i) {
      V['cat' + (i + 1)] = c;
      V.hs['h' + (i + 1)] = c;
    });
    return V;
  }

  // Подстановка {{путь}} в текст и атрибуты
  var BIND_RE = /\{\{\s*([^}]+?)\s*\}\}/g;
  function fill(tpl, V) {
    return tpl.replace(BIND_RE, function (_, k) {
      var v = get(V, k);
      return v == null ? '' : String(v);
    });
  }

  var bindings = [];
  var ifs = [];

  function collect(root) {
    var walker = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT);
    var nodes = [];
    var n;
    while ((n = walker.nextNode())) nodes.push(n);
    nodes.forEach(function (node) {
      if (node.nodeType === 3) {
        if (node.nodeValue.indexOf('{{') >= 0) bindings.push({ node: node, tpl: node.nodeValue, text: true });
        return;
      }
      Array.prototype.forEach.call(node.attributes, function (a) {
        if (a.value.indexOf('{{') >= 0) bindings.push({ el: node, name: a.name, tpl: a.value });
      });
      if (node.hasAttribute('data-if')) ifs.push({ el: node, key: node.getAttribute('data-if') });
    });
  }

  function render() {
    var V = values();
    document.documentElement.lang = S.lang;
    bindings.forEach(function (b) {
      var val = fill(b.tpl, V);
      if (b.text) {
        if (b.node.nodeValue !== val) b.node.nodeValue = val;
      } else if (b.name === 'value') {
        if (b.el.value !== val) b.el.value = val;
      } else if (b.el.getAttribute(b.name) !== val) {
        b.el.setAttribute(b.name, val);
      }
    });
    ifs.forEach(function (r) {
      r.el.style.display = V[r.key] ? '' : 'none';
    });
  }

  function set(patch) {
    Object.keys(patch).forEach(function (k) { S[k] = patch[k]; });
    render();
  }

  function wire() {
    var seg = document.querySelectorAll('.seg button');
    seg[0].addEventListener('click', function () { set({ lang: 'ru' }); });
    seg[1].addEventListener('click', function () { set({ lang: 'kk' }); });

    document.querySelector('.ico').addEventListener('click', function () { set({ dark: !S.dark }); });

    var brands = document.querySelectorAll('.bseg button');
    brands[0].addEventListener('click', function () { set({ brand: 'Toyota' }); });
    brands[1].addEventListener('click', function () { set({ brand: 'Lexus' }); });

    var tabs = document.querySelectorAll('.tab');
    tabs[0].addEventListener('click', function () { set({ kind: 'o' }); });
    tabs[1].addEventListener('click', function () { set({ kind: 'a' }); });
    tabs[2].addEventListener('click', function () { set({ kind: 'z' }); });

    document.getElementById('f-model').addEventListener('input', function (e) {
      set({ model: e.target.value.slice(0, 60) });
    });
    document.getElementById('f-vin').addEventListener('input', function (e) {
      set({ vin: e.target.value.toUpperCase().replace(/[^A-HJ-NPR-Z0-9]/g, '').slice(0, 17) });
    });
    document.getElementById('f-part').addEventListener('input', function (e) {
      set({ part: e.target.value.slice(0, 120) });
    });

    // Точки на машине и строки каталога подсвечивают друг друга
    var hot = function (i) { return function () { set({ hot: i }); }; };
    var cold = function () { set({ hot: -1 }); };
    document.querySelectorAll('.hs').forEach(function (el, i) {
      el.addEventListener('mouseenter', hot(i));
      el.addEventListener('focus', hot(i));
      el.addEventListener('mouseleave', cold);
      el.addEventListener('blur', cold);
    });
    document.querySelectorAll('.rows .row').forEach(function (el, i) {
      el.addEventListener('mouseenter', hot(i));
      el.addEventListener('focus', hot(i));
      el.addEventListener('mouseleave', cold);
      el.addEventListener('blur', cold);
    });

    // Фары включаются, когда сцена с машинами попадает на экран
    var stage = document.querySelector('.stage');
    function light() {
      stage.classList.remove('off');
      stage.classList.add('play');
    }
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) {
        if (entries.some(function (e) { return e.isIntersecting; })) {
          light();
          io.disconnect();
        }
      }, { threshold: 0.35 });
      io.observe(stage);
    } else {
      light();
    }
  }

  collect(document.body);
  wire();
  render();
  setInterval(render, 30000);
})();
