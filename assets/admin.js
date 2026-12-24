// Админка: проверка полей, список с поиском и быстрой правкой, карточка с фото и предпросмотром
(function () {
  'use strict';
  var $ = function (s) { return document.querySelector(s); };
  var each = function (s, fn) { Array.prototype.forEach.call(document.querySelectorAll(s), fn); };

  // Мелочи помнит сам браузер: незаконченный товар, поиск и фильтр. Хранилище бывает закрыто
  function store(key, value) {
    try {
      if (value === undefined) return JSON.parse(localStorage.getItem(key));
      if (value === null) localStorage.removeItem(key);
      else localStorage.setItem(key, JSON.stringify(value));
    } catch (e) { /* без памяти всё тоже работает */ }
    return null;
  }

  var toast = $('#toast'), hide;
  function say(text) {
    if (text) toast.textContent = text;
    toast.setAttribute('data-on', '');
    clearTimeout(hide);
    hide = setTimeout(function () { toast.removeAttribute('data-on'); }, toast.querySelector('button') ? 12000 : Math.max(4000, toast.textContent.length * 90));
  }
  if (toast.hasAttribute('data-on')) {
    say();
    if (/[?&]m=ok/.test(location.search)) store('novyi', null);
    // Чтобы после обновления страницы сообщение не всплыло снова
    history.replaceState(null, '', location.pathname + location.search.replace(/([?&])m=\w+(&[tn]=[\w-]+)*/, '$1').replace(/[?&]+$/, '').replace('?&', '?'));
  }

  function send(fd) {
    return fetch('/admin/', { method: 'POST', body: fd }).then(function (r) {
      if (r.ok) return r;
      return r.json().then(function (j) { throw new Error(j.error); }, function () { throw new Error('Сервер не ответил, попробуйте ещё раз'); });
    }, function () { throw new Error('Нет связи. Изменение не сохранено'); });
  }

  each('.eye', function (b) {
    b.addEventListener('click', function () {
      var i = document.getElementById(b.getAttribute('aria-controls')), show = i.type === 'password';
      i.type = show ? 'text' : 'password';
      b.textContent = show ? 'Скрыть' : 'Показать';
      b.setAttribute('aria-pressed', show);
    });
  });

  // Ошибка появляется под полем, когда из него вышли, и пропадает, как только поправили
  function check(i) {
    var n = document.getElementById('n-' + i.name), bad = !i.checkValidity();
    if (i.type === 'radio') {
      n.textContent = bad ? 'Выберите один вариант' : '';
    } else {
      i.setAttribute('aria-invalid', bad);
      n.textContent = bad ? i.dataset.bad : i.dataset.hint;
    }
    n.classList.toggle('bad', bad);
    return !bad;
  }
  each('[data-check]', function (f) {
    var fields = f.querySelectorAll('[data-bad], [name=grade]');
    f.addEventListener('focusout', function (e) { if (e.target.dataset.bad && e.target.value) check(e.target); });
    f.addEventListener('input', function (e) { if (e.target.getAttribute('aria-invalid') === 'true' || e.target.name === 'grade') check(e.target); });
    f.addEventListener('submit', function (e) {
      if (e.submitter && e.submitter.formNoValidate) return;
      var wrong = Array.prototype.filter.call(fields, function (i) { return !check(i); });
      if (!wrong.length) {
        if (e.submitter) setTimeout(function () { e.submitter.setAttribute('data-wait', ''); });
        return;
      }
      e.preventDefault();
      wrong[0].focus();
      wrong[0].scrollIntoView({ block: 'center' });
    });
  });
  // Кнопка «Назад» возвращает страницу из памяти браузера вместе с нажатой кнопкой
  addEventListener('pageshow', function () { each('[data-wait]', function (b) { b.removeAttribute('data-wait'); }); });

  // Список
  var rows = Array.prototype.slice.call(document.querySelectorAll('.it')), q = $('#q'), flag = '', many = $('#many'), every = $('#every');
  function box(r) { return r.querySelector('.cb input'); }
  function has(r, f) {
    if (f === 'foto') return r.hasAttribute('data-foto');
    if (f === 'cena') return !r.querySelector('[name=price]').value.trim();
    return f !== 'zakaz' || !r.querySelector('.sw').checked;
  }
  function filter() {
    var words = q.value.toLowerCase().trim().split(/\s+/), n = 0;
    rows.forEach(function (r) {
      var ok = has(r, flag) && words.every(function (w) { return r.dataset.q.indexOf(w) >= 0; });
      r.hidden = !ok;
      // Спрятанный товар не должен попасть под общее действие
      if (!ok) box(r).checked = false;
      if (ok) n++;
    });
    $('#nof').hidden = n > 0;
    count();
    store('spisok', q.value || flag ? { u: location.search, q: q.value, f: flag } : null);
    picked();
  }
  function count() {
    each('#flags button', function (b) {
      var c = rows.filter(function (r) { return has(r, b.dataset.f); }).length;
      b.firstElementChild.textContent = c;
      b.style.setProperty('--p', c / rows.length);
      b.setAttribute('aria-pressed', b.dataset.f === flag);
      b.disabled = !c && b.dataset.f !== flag;
    });
  }
  function chosen() { return rows.filter(function (r) { return box(r).checked; }); }
  function picked() {
    var n = chosen().length, seen = rows.filter(function (r) { return !r.hidden; }).length;
    many.hidden = !n;
    $('#many-n').textContent = 'Выбрано: ' + n;
    every.checked = n > 0 && n === seen;
    every.indeterminate = n > 0 && n < seen;
  }
  if (q) {
    // Вернулись из карточки: поиск и фильтр на месте
    var kept = store('spisok');
    if (kept && kept.u === location.search && !$('.it.new')) {
      q.value = kept.q;
      flag = kept.f;
    }
    q.addEventListener('input', filter);
    each('#flags button', function (b) { b.addEventListener('click', function () { flag = b.dataset.f; filter(); }); });
    $('#all').addEventListener('click', function () { flag = ''; q.value = ''; filter(); });
    rows.forEach(function (r) { box(r).addEventListener('change', picked); });
    every.addEventListener('change', function () {
      rows.forEach(function (r) { box(r).checked = every.checked && !r.hidden; });
      picked();
    });
    $('#many-x').addEventListener('click', function () { every.checked = false; every.dispatchEvent(new Event('change')); });
    document.addEventListener('keydown', function (e) {
      if (e.key !== '/' || /INPUT|TEXTAREA/.test(document.activeElement.tagName) || $('dialog[open]')) return;
      e.preventDefault();
      q.focus();
    });
    filter();
    if ($('.it.new')) $('.it.new').scrollIntoView({ block: 'center' });

    // Наценка: окно сразу показывает, что получится. Формула та же, что new_price в lib/tovary.php
    var dlg = $('#pct'), pi = $('#pct-i');
    var money = function (n) { return String(n).replace(/\B(?=(\d{3})+$)/g, '\u00a0') + '\u00a0₸'; };
    var percent = function () {
      var n = Number(pi.value.replace(/[−–]/, '-').replace(/[%\s]/g, ''));
      return n && Number.isInteger(n) && n >= -50 && n <= 100 ? n : 0;
    };
    var show = function () {
      var p = percent(), out = $('#pct-p'), list = chosen().filter(function (r) { return !has(r, 'cena'); });
      out.replaceChildren();
      list.slice(0, 4).forEach(function (r) {
        var was = Number(r.querySelector('[name=price]').value.replace(/\s/g, '')), row = document.createElement('div'), b = document.createElement('b');
        row.textContent = r.querySelector('.it-a > b').textContent + ' ' + r.querySelector('.it-n > span').textContent;
        b.textContent = money(was) + ' → ' + money(Math.max(50, Math.round(was * (100 + p) / 5000) * 50));
        row.append(b);
        out.append(row);
      });
      if (list.length > 4) out.append('И ещё ' + (list.length - 4) + '. ');
      if (!list.length) out.textContent = 'У выбранных товаров нет цены, менять нечего.';
      else if (!p) out.textContent = 'Впишите целое число от −50 до 100, кроме нуля.';
      dlg.querySelector('[value=ok]').disabled = !p || !list.length;
    };
    $('#pct-b').addEventListener('click', function () { dlg.returnValue = ''; show(); dlg.showModal(); pi.select(); });
    pi.addEventListener('input', show);
    dlg.addEventListener('close', function () {
      if (dlg.returnValue !== 'ok') return;
      many.elements.pct.value = percent();
      var a = document.createElement('input');
      a.type = 'hidden';
      a.name = 'a';
      a.value = 'many-price';
      many.append(a);
      many.submit();
    });
  }

  // Цена и наличие сохраняются сами. Запросы одного товара идут по очереди, чтобы последний победил
  each('[data-quick]', function (f) {
    var msg = f.querySelector('.it-m'), queue = Promise.resolve();
    f.addEventListener('change', function () {
      f.stock.nextElementSibling.textContent = f.stock.checked ? 'Есть' : 'Под заказ';
      f.price.value = f.price.value.replace(/\s/g, '').replace(/^(\d+)$/, function (d) { return d.replace(/\B(?=(\d{3})+$)/g, ' '); });
      var fd = new FormData(f);
      queue = queue.then(function () { return send(fd); }).then(function () {
        msg.textContent = '';
        f.price.removeAttribute('aria-invalid');
        say('Сохранено, на сайте уже видно');
        f.parentNode.classList.remove('new', 'done');
        void f.offsetWidth; // иначе вспышка второй раз не сыграет
        f.parentNode.classList.add('done');
        count();
      }, function (e) {
        msg.textContent = e.message;
        f.price.setAttribute('aria-invalid', true);
      });
    });
    f.addEventListener('submit', function (e) { e.preventDefault(); document.activeElement.blur(); });
  });

  each('.chs[data-for]', function (box) {
    var input = document.getElementById(box.dataset.for);
    var mark = function () {
      Array.prototype.forEach.call(box.children, function (b) { b.setAttribute('aria-pressed', b.textContent === input.value.trim()); });
    };
    box.addEventListener('click', function (e) {
      if (e.target === box) return;
      input.value = e.target.textContent;
      input.dispatchEvent(new Event('input', { bubbles: true }));
    });
    input.addEventListener('input', mark);
    mark();
  });

  // Карточка товара
  var frm = $('#frm');
  if (!frm) return;
  var pv = $('#pv'), ph = $('#ph'), no = $('#nophoto'), pnote = $('#n-photo');
  var photo = frm.dataset.photo, timer, last = 0, dirty = false, busy = false, draft = frm.dataset.draft;
  function put(name, value) {
    var i = frm.elements[name];
    if (i instanceof RadioNodeList) {
      i = Array.prototype.filter.call(i, function (r) { return r.value === value; })[0];
      if (!i) return false;
      i.checked = true;
    } else if (i.type === 'checkbox') i.checked = value === '1';
    else i.value = value;
    i.dispatchEvent(new Event('input', { bubbles: true }));
    return true;
  }

  // Чего ещё не хватает карточке
  function ready() {
    var n = 0, all = document.querySelectorAll('#chk li');
    Array.prototype.forEach.call(all, function (li) {
      var k = li.firstElementChild.dataset.go, y = k === 'photo' ? !!photo : !!frm.elements[k].value.trim();
      li.className = y ? 'y' : '';
      li.firstElementChild.setAttribute('aria-label', li.textContent + (y ? ', есть' : ', добавить'));
      if (y) n++;
    });
    $('#chk-t').textContent = 'Заполнено ' + n + ' из ' + all.length;
    $('#chk-t').style.setProperty('--p', n / all.length);
    $('#wr').hidden = !!(frm.about.value.trim() && frm.about_kk.value.trim());
  }
  each('#chk button', function (b) {
    b.addEventListener('click', function () {
      var i = frm.elements[b.dataset.go];
      i.focus({ preventScroll: true });
      (b.dataset.go === 'photo' ? $('#drp') : i).scrollIntoView({ block: 'center', behavior: 'smooth' });
    });
  });

  // Одна строка вместо шести полей. Сам разбор — в razbor.js
  var line = $('#s'), units = { vol: ' л', price: ' ₸' };
  function smart() {
    var r = razbor(line.value, JSON.parse(line.dataset.brands)), out = $('#s-o');
    out.replaceChildren();
    if (r.grade && !frm.querySelector('[name=grade][value="' + r.grade + '"]')) {
      var oil = /W/.test(r.grade);
      if (oil === (line.dataset.other === 'oil')) {
        var a = document.createElement('a');
        a.href = '?r=' + line.dataset.other + '&id=new&s=' + encodeURIComponent(line.value);
        a.textContent = oil ? 'Это масло. Открыть его форму' : 'Это тормозная жидкость. Открыть её форму';
        a.addEventListener('click', function () { dirty = false; store('novyi', null); });
        out.append(a);
        return;
      }
      delete r.grade;
    }
    ['brand', 'line', 'grade', 'vol', 'price', 'orig', 'sku', 'spec'].forEach(function (k) {
      if (!r[k]) return;
      put(k, r[k]);
      var c = document.createElement('span');
      c.textContent = k === 'orig' ? (r[k] === '1' ? 'Оригинал' : 'Аналог') : r[k] + (units[k] || '');
      out.append(c);
    });
  }
  if (line) {
    line.addEventListener('input', function (e) { e.stopPropagation(); smart(); });
    // Enter в этой строке ведёт к полям, а не сохраняет недописанный товар
    line.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      if (!e.isComposing) frm.brand.focus();
    });
  }

  // Готовый текст на двух языках. То, что уже написано, не трогаем
  $('#wr').addEventListener('click', function () {
    var fd = new FormData(frm), n = $('#wr-n');
    fd.set('a', 'text');
    fd.delete('photo');
    send(fd).then(function (r) { return r.json(); }).then(function (t) {
      ['about', 'about_kk'].forEach(function (k) { if (!frm[k].value.trim()) put(k, t[k]); });
      n.textContent = 'Готово. Прочитайте и поправьте, если нужно.';
      n.classList.remove('bad');
      frm.about.focus();
    }, function (e) { n.textContent = e.message; n.classList.add('bad'); });
  });

  // Предпросмотр рисует сервер той же функцией, что и карточку на сайте
  function preview() {
    var fd = new FormData(frm), n = ++last;
    fd.set('a', 'preview');
    fd.delete('photo');
    send(fd).then(function (r) { return r.text(); }).then(function (html) {
      if (n !== last) return;
      pv.innerHTML = html;
      var pic = pv.querySelector('.good-p');
      if (photo) {
        var img = new Image();
        img.src = photo;
        img.alt = '';
        pic.replaceChildren(img);
      }
      ph.innerHTML = pic.innerHTML;
    }, function (e) { pv.textContent = e.message; pv.style.color = '#fff'; });
    no.hidden = !photo;
    $('label[for=photo] span').textContent = photo ? 'Заменить фото' : 'Добавить фото';
    ready();
  }
  frm.addEventListener('input', function (e) {
    dirty = true;
    if (e.target.type === 'file') return;
    if (e.target.name === 'stock') e.target.nextElementSibling.textContent = e.target.checked ? 'Есть' : 'Под заказ';
    ready();
    if (draft) {
      var d = {};
      new FormData(frm).forEach(function (v, k) { if (typeof v === 'string' && !/^(id|sec|drop)$/.test(k)) d[k] = v; });
      store('novyi', { sec: draft, d: d });
    }
    clearTimeout(timer);
    timer = setTimeout(preview, 250);
  });

  // Срезаем пустые белые поля, чтобы канистры на полке были одного роста, и уменьшаем до 900 точек
  function fit(c, g) {
    var d = g.getImageData(0, 0, c.width, c.height).data, l = c.width, r = 0, t = c.height, b = 0;
    for (var y = 0, i = 0; y < c.height; y++) for (var x = 0; x < c.width; x++, i += 4) {
      if (Math.min(d[i], d[i + 1], d[i + 2]) > 240) continue;
      if (x < l) l = x;
      if (x > r) r = x;
      if (y < t) t = y;
      b = y;
    }
    if (r <= l || b <= t) { l = t = 0; r = c.width - 1; b = c.height - 1; }
    var w = r - l + 1, h = b - t + 1, k = Math.min(1, 900 / Math.max(w, h)), out = document.createElement('canvas');
    out.width = Math.round(w * k);
    out.height = Math.round(h * k);
    var o = out.getContext('2d');
    o.imageSmoothingQuality = 'high';
    o.drawImage(c, l, t, w, h, 0, 0, out.width, out.height);
    return out;
  }

  // Фото с телефона весит мегабайты и бывает повёрнуто: готовим прямо в браузере, на сервер уходит уже лёгкое
  function photoNote(text, bad) {
    pnote.textContent = text;
    pnote.classList.toggle('bad', !!bad);
  }
  frm.photo.addEventListener('change', function () {
    var file = frm.photo.files[0];
    if (!file) return;
    photoNote('Готовим фото…');
    busy = dirty = true;
    var img = new Image();
    img.onload = function () {
      var k = Math.min(1, 2400 / Math.max(img.naturalWidth, img.naturalHeight));
      var c = document.createElement('canvas');
      c.width = Math.round(img.naturalWidth * k);
      c.height = Math.round(img.naturalHeight * k);
      var g = c.getContext('2d');
      g.fillStyle = '#fff';
      g.fillRect(0, 0, c.width, c.height);
      g.drawImage(img, 0, 0, c.width, c.height);
      URL.revokeObjectURL(img.src);
      fit(c, g).toBlob(function (b) {
        var dt = new DataTransfer();
        dt.items.add(new File([b], 'photo.jpg', { type: 'image/jpeg' }));
        frm.photo.files = dt.files;
        frm.elements.drop.value = '';
        photo = URL.createObjectURL(b);
        busy = false;
        photoNote('');
        preview();
      }, 'image/jpeg', 0.86);
    };
    img.onerror = function () {
      busy = false;
      frm.photo.value = '';
      photoNote('Этот файл не открывается как картинка. Выберите JPG или PNG', true);
    };
    img.src = URL.createObjectURL(file);
  });
  var drp = $('#drp');
  ['dragover', 'dragleave', 'drop'].forEach(function (t) {
    drp.addEventListener(t, function (e) {
      e.preventDefault();
      drp.classList.toggle('over', t === 'dragover');
      if (t !== 'drop' || !e.dataTransfer.files.length) return;
      frm.photo.files = e.dataTransfer.files;
      frm.photo.dispatchEvent(new Event('change'));
    });
  });
  no.addEventListener('click', function () {
    frm.photo.value = '';
    frm.elements.drop.value = '1';
    photo = '';
    dirty = true;
    preview();
  });

  frm.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    if (busy) {
      e.preventDefault();
      photoNote('Фото ещё готовится, нажмите через секунду', true);
      return;
    }
    dirty = false;
  });
  // Новый товар без фото и так останется в черновике, о нём не переспрашиваем
  addEventListener('beforeunload', function (e) { if (dirty && !(draft && !photo)) e.preventDefault(); });
  document.addEventListener('keydown', function (e) {
    if (!(e.metaKey || e.ctrlKey) || e.code !== 'KeyS') return;
    e.preventDefault();
    frm.requestSubmit(frm.querySelector('[value=save]'));
  });

  var old = draft && !line.value ? store('novyi') : null;
  if (old && old.sec === draft && old.d.brand) {
    if (!old.d.stock) put('stock', '');
    Object.keys(old.d).forEach(function (k) { if (frm.elements[k]) put(k, old.d[k]); });
    say('Вернули товар, который вы не дописали');
    var clear = document.createElement('button');
    clear.type = 'button';
    clear.textContent = 'Начать заново';
    clear.addEventListener('click', function () { store('novyi', null); dirty = false; location.reload(); });
    toast.append(clear);
    say();
  }
  if (line && line.value) smart();
  preview();
})();
