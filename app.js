(function () {
  'use strict';

  var PHONE = '77756107077';
  var html = document.documentElement;
  // Язык помним только для страниц с выбором языка: страницы моделей всегда на русском
  var saved = null;
  try { saved = localStorage.getItem('lang'); } catch (e) { /* хранилище закрыто в настройках браузера */ }
  var start = html.lang === 'kk' || (saved === 'kk' && document.querySelector('.seg button')) ? 'kk' : 'ru';
  var S = { lang: start, dark: true, brand: 'Toyota', model: '', vin: '', part: '', hot: -1 };
  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  var $ = function (sel) { return document.querySelector(sel); };
  // Страница модели задаёт марку и модель заранее: <div class="page" data-brand="Toyota" data-model="Camry">
  var preset = $('.page').dataset;
  if (preset.brand) S.brand = preset.brand;
  if (preset.model) S.model = preset.model;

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
        href: wa(hello + L('Интересует группа: ', 'Мына топ керек: ') + L(g[0], g[1]) + L('. Авто: ', '. Көлік: ') + (S.model.trim() ? car : '')),
        cls: S.hot === i ? 'hot' : ''
      };
    });
    var hotCat = S.hot >= 0 ? cats[S.hot] : null;
    function kindHref(name) { return wa(hello + L('Интересует ', 'Маған керегі: ') + name + L('. Авто: ', '. Көлік: ') + (S.model.trim() ? car : '')); }

    var V = {
      themeCls: dark ? '' : 'light',
      langCls: kk ? 'kk' : '',
      oils: L('/motornoe-maslo/', '/kk/motornoe-maslo/'),
      isDark: dark,
      isLight: !dark,
      isRu: !kk,
      isKk: kk,
      ruCls: kk ? '' : 'on',
      kkCls: kk ? 'on' : '',
      a11y: {
        nav: L('Разделы сайта', 'Сайт бөлімдері'),
        menu: L('Меню', 'Мәзір'),
        lang: L('Язык', 'Тіл'),
        theme: L(dark ? 'Включить светлую тему' : 'Включить тёмную тему', dark ? 'Ашық тақырыпты қосу' : 'Қараңғы тақырыпты қосу'),
        models: L('Модели, на которые подбираем запчасти', 'Бөлшек таңдайтын модельдер'),
        scene: L('Белая Toyota Camry едет по трассе в степи на закате', 'Ақ Toyota Camry кешкі далада тас жолмен келе жатыр'),
        map: L('Магазин Standard на карте 2ГИС', 'Standard дүкені 2ГИС картасында')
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
      waHello: wa(hello + (preset.model
        ? L('Нужна деталь на ', 'Мына көлікке бөлшек керек: ') + preset.brand + ' ' + preset.model + '.'
        : L('Нужна деталь на Toyota / Lexus.', 'Toyota / Lexus көлігіне бөлшек керек.'))),
      capNum: hotCat ? hotCat.n + ' / 07' : '01–07',
      capName: hotCat ? hotCat.name : L('Выберите узел на автомобиле', 'Көліктен торапты таңдаңыз'),
      xr: hotCat ? 'xr xr' + (S.hot + 1) : '',
      kindHref: {
        o: kindHref(L('оригинал', 'түпнұсқа')),
        a: kindHref(L('аналог', 'аналог')),
        z: kindHref(L('деталь под заказ', 'тапсырыспен бөлшек'))
      }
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
      // Шаблоны, которые tools/prerender.py вынес в data-tpl-*: в самом атрибуте и тексте уже стоят
      // значения по умолчанию, чтобы бот видел настоящие ссылки и названия без запуска JS
      Array.prototype.forEach.call(node.attributes, function (a) {
        if (a.name.indexOf('data-tpl-') === 0) {
          var target = a.name.slice(9);
          if (target === 'text') bindings.push({ el: node, tpl: a.value, text: true });
          else bindings.push({ el: node, name: target, tpl: a.value });
          return;
        }
        if (a.value.indexOf('{{') >= 0) bindings.push({ el: node, name: a.name, tpl: a.value });
      });
      if (node.hasAttribute('data-if')) ifs.push({ el: node, key: node.getAttribute('data-if') });
    });
  }

  function render() {
    var V = values();
    html.lang = S.lang;
    if ($('.seg')) try { localStorage.setItem('lang', S.lang); } catch (e) { /* не запомнится, и ладно */ }
    bindings.forEach(function (b) {
      var val = fill(b.tpl, V);
      if (b.text && b.el) {
        if (b.el.textContent !== val) b.el.textContent = val;
      } else if (b.text) {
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
    if (seg.length) {
      seg[0].addEventListener('click', function () { set({ lang: 'ru' }); });
      seg[1].addEventListener('click', function () { set({ lang: 'kk' }); });
    }

    // Меню на узких экранах: закрывается ссылкой, нажатием мимо и клавишей Esc
    var menu = $('.menu'), nav = $('.nav');
    if (menu) {
      var openMenu = function (on) {
        nav.classList.toggle('open', on);
        menu.setAttribute('aria-expanded', on);
      };
      document.addEventListener('click', function (e) {
        openMenu(menu.contains(e.target) && !nav.classList.contains('open'));
      });
      document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' || !nav.classList.contains('open')) return;
        openMenu(false);
        menu.focus();
      });
    }

    // Смена темы: новая тема раскрывается кругом от кнопки, как свет фар
    var switchTheme = function (e) {
      var flip = function () { set({ dark: !S.dark }); };
      if (!document.startViewTransition || reduced.matches) return flip();
      var r = e.currentTarget.getBoundingClientRect();
      var x = r.left + r.width / 2, y = r.top + r.height / 2;
      var end = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
      document.startViewTransition(flip).ready.then(function () {
        document.documentElement.animate(
          { clipPath: ['circle(0 at ' + x + 'px ' + y + 'px)', 'circle(' + end + 'px at ' + x + 'px ' + y + 'px)'] },
          { duration: 700, easing: 'cubic-bezier(.2,.8,.2,1)', pseudoElement: '::view-transition-new(root)' }
        );
      });
    };
    document.querySelectorAll('.ico:not(.menu), .nav-t').forEach(function (b) { b.addEventListener('click', switchTheme); });

    var brands = document.querySelectorAll('.bseg button');
    if (brands.length) {
      brands[0].addEventListener('click', function () { set({ brand: 'Toyota' }); });
      brands[1].addEventListener('click', function () { set({ brand: 'Lexus' }); });
      $('#f-model').addEventListener('input', function (e) {
        set({ model: e.target.value.slice(0, 60) });
      });
      $('#f-vin').addEventListener('input', function (e) {
        set({ vin: e.target.value.toUpperCase().replace(/[^A-HJ-NPR-Z0-9]/g, '').slice(0, 17) });
        flapTo(S.vin);
      });
      $('#f-part').addEventListener('input', function (e) {
        set({ part: e.target.value.slice(0, 120) });
      });
    }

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

    // Фары включаются, когда сцена с машинами попадает на экран.
    // Где браузер умеет анимации по прокрутке, машины ведёт CSS, а здесь только снимаем скрытие.
    var stage = $('.stage');
    if (!stage) return;
    function light() {
      stage.classList.remove('off');
      stage.classList.add('play');
    }
    if (window.CSS && CSS.supports('animation-timeline: view()')) {
      stage.classList.remove('off');
    } else if ('IntersectionObserver' in window) {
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

  // VIN как табло: ячейка перелистывается, когда в ней меняется знак; вставленный VIN бежит по очереди
  var flap = $('.flap');
  if (flap) for (var i = 0; i < 17; i++) flap.appendChild(document.createElement('i'));
  function flapTo(v) {
    if (!flap) return;
    var n = 0;
    Array.prototype.forEach.call(flap.children, function (c, i) {
      var ch = v[i] || '';
      if (c.textContent === ch) return;
      c.textContent = ch;
      if (ch && !reduced.matches) {
        c.animate([{ transform: 'rotateX(-90deg)' }, { transform: 'none' }],
          { duration: 260, delay: 30 * n++, easing: 'cubic-bezier(.3,1.4,.5,1)', fill: 'backwards' });
      }
    });
  }

  // Цифры набегают с нуля, как одометр, когда попадают на экран
  function countUp(el) {
    var fin = el.dataset.to, to = parseFloat(fin), dec = (fin.split('.')[1] || '').length, t0;
    requestAnimationFrame(function tick(t) {
      t0 = t0 || t;
      var k = Math.min((t - t0) / 1400, 1);
      el.textContent = k < 1 ? (to * (1 - Math.pow(1 - k, 3))).toFixed(dec).padStart(fin.length, '0') : fin;
      if (k < 1) requestAnimationFrame(tick);
    });
  }
  if ('IntersectionObserver' in window && !reduced.matches) {
    var co = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (!e.isIntersecting) return;
        co.unobserve(e.target);
        countUp(e.target);
      });
    }, { threshold: 0.6 });
    document.querySelectorAll('.cnt').forEach(function (el) {
      if (!el.getClientRects().length) return; // текст на скрытом языке не трогаем, иначе он останется нулями
      el.dataset.to = el.textContent;
      el.textContent = el.textContent.replace(/\d/g, '0');
      co.observe(el);
    });
  }

  // Видео на первом экране запускаем только без «уменьшить движение», иначе остаётся постер
  var vid = $('.vband-v video');
  if (vid && !reduced.matches) {
    // видео (1.5 МБ) качаем только после загрузки страницы, до этого виден постер
    var start = function () { var p = vid.play(); if (p) p.catch(function () {}); };
    if (document.readyState === 'complete') start(); else addEventListener('load', start);
  }

  collect(document.body);
  wire();
  render();
  setInterval(render, 30000);
})();
