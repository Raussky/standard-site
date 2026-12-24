// Админка: проверка полей, список с поиском и быстрой правкой, карточка с фото и предпросмотром
(function () {
  'use strict';
  var $ = function (s) { return document.querySelector(s); };
  var each = function (s, fn) { Array.prototype.forEach.call(document.querySelectorAll(s), fn); };

  var toast = $('#toast'), hide;
  function say(text) {
    if (text) toast.textContent = text;
    toast.setAttribute('data-on', '');
    clearTimeout(hide);
    hide = setTimeout(function () { toast.removeAttribute('data-on'); }, Math.max(5000, toast.textContent.length * 90));
  }
  if (toast.hasAttribute('data-on')) {
    say();
    // Чтобы после обновления страницы сообщение не всплыло снова
    history.replaceState(null, '', location.pathname + location.search.replace(/([?&])m=\w+(&t=[\w-]+)?/, '$1').replace(/[?&]+$/, '').replace('?&', '?'));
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
  var rows = document.querySelectorAll('.it'), q = $('#q'), flag = '';
  function has(r, f) {
    if (f === 'foto') return r.hasAttribute('data-foto');
    if (f === 'cena') return !r.querySelector('[name=price]').value.trim();
    return f !== 'zakaz' || !r.querySelector('.sw').checked;
  }
  function filter() {
    var words = q.value.toLowerCase().trim().split(/\s+/), n = 0;
    Array.prototype.forEach.call(rows, function (r) {
      var ok = has(r, flag) && words.every(function (w) { return r.dataset.q.indexOf(w) >= 0; });
      r.hidden = !ok;
      if (ok) n++;
    });
    $('#nof').hidden = n > 0;
    each('#flags .ch', function (b) {
      var c = Array.prototype.filter.call(rows, function (r) { return has(r, b.dataset.f); }).length;
      b.lastElementChild.textContent = c;
      b.setAttribute('aria-pressed', b.dataset.f === flag);
      b.hidden = !c && b.dataset.f !== flag;
    });
  }
  if (q) {
    q.addEventListener('input', filter);
    each('#flags .ch', function (b) { b.addEventListener('click', function () { flag = b.dataset.f; filter(); }); });
    $('#all').addEventListener('click', function () { flag = ''; q.value = ''; filter(); });
    filter();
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
      }, function (e) {
        msg.textContent = e.message;
        f.price.setAttribute('aria-invalid', true);
      });
    });
    f.addEventListener('submit', function (e) { e.preventDefault(); document.activeElement.blur(); });
  });

  // Карточка товара
  var frm = $('#frm');
  if (!frm) return;
  var pv = $('#pv'), ph = $('#ph'), no = $('#nophoto'), pnote = $('#n-photo');
  var photo = frm.dataset.photo, timer, last = 0, dirty = false, busy = false;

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
    $('label[for=photo] span').textContent = photo ? 'Заменить фото' : 'Выбрать фото';
  }
  frm.addEventListener('input', function (e) {
    dirty = true;
    if (e.target.type === 'file') return;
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

  var dlg = $('#dlg');
  if (dlg) {
    $('#del').addEventListener('click', function () { dlg.showModal(); });
    $('#keep').addEventListener('click', function () { dlg.close(); });
  }
  frm.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    if (busy) {
      e.preventDefault();
      photoNote('Фото ещё готовится, нажмите через секунду', true);
      return;
    }
    dirty = false;
  });
  addEventListener('beforeunload', function (e) { if (dirty) e.preventDefault(); });
  preview();
})();
