#!/usr/bin/env python3
"""Подставляет в HTML значения по умолчанию вместо шаблонов {{путь}}.

Зачем: без этого в исходном HTML лежат ссылки вида href="{{cat1.href}}" и пустые
названия групп. Поисковый бот видит их до запуска JS (Яндекс почти всегда так и видит),
а адреса из шаблонов Google пытается обойти и получает 404.

Как работает: шаблон переезжает в атрибут data-tpl-<имя> (для текста — data-tpl-text),
а в сам атрибут или текст пишется значение для состояния по умолчанию:
язык из <html lang>, тёмная тема, марка и модель из data-brand / data-model страницы.
app.js при загрузке берёт шаблоны из data-tpl-* и дальше обновляет всё как раньше.

Скрипт идемпотентный: повторный запуск пересчитывает значения из data-tpl-*.
Запуск из корня сайта: python3 tools/prerender.py
(build_models.py вызывает его сам в конце.)
"""
import json
import os
import re
from html import escape, unescape
from urllib.parse import quote

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))

# Телефон и группы деталей берём из app.js, чтобы не держать их в двух местах
_app = open(os.path.join(ROOT, 'app.js'), encoding='utf-8').read()
PHONE = re.search(r"var PHONE = '(\d+)';", _app).group(1)
_g = _app[_app.index('var GROUPS = [') + len('var GROUPS = '):]
GROUPS = json.loads(_g[:_g.index('];') + 1].replace("'", '"'))

BIND_RE = re.compile(r'\{\{\s*([^}]+?)\s*\}\}')


def wa(text):
    # то же, что encodeURIComponent в app.js
    return f'https://wa.me/{PHONE}?text=' + quote(text, safe="-_.!~*'()")


def pad(n):
    return f'{n:02d}'


def values(brand, model, kk=False):
    """Повторяет values() из app.js для состояния по умолчанию (тёмная тема, ничего не введено)."""
    def L(ru, kz):
        return kz if kk else ru
    hello = L('Здравствуйте! ', 'Сәлеметсіз бе! ')
    car = ' '.join(x for x in [brand, model] if x)
    msg = '\n'.join([hello + L('Нужна деталь.', 'Бөлшек керек.'), L('Авто: ', 'Көлік: ') + car])
    cats = [{
        'n': pad(i + 1),
        'name': L(g[0], g[1]),
        'ex': L(g[2], g[3]),
        'href': wa(hello + L('Интересует группа: ', 'Мына топ керек: ') + L(g[0], g[1]) + L('. Авто: ', '. Көлік: ') + (car if model else '')),
        'cls': '',
    } for i, g in enumerate(GROUPS)]

    def kind(name):
        return wa(hello + L('Интересует ', 'Маған керегі: ') + name + L('. Авто: ', '. Көлік: ') + (car if model else ''))

    V = {
        'themeCls': '', 'langCls': L('', 'kk'),
        'oils': L('/motornoe-maslo/', '/kk/motornoe-maslo/'), 'brake': L('/tormoznaya-zhidkost/', '/kk/tormoznaya-zhidkost/'),
        'isDark': True, 'isLight': False,
        'a11y': {
            'nav': L('Разделы сайта', 'Сайт бөлімдері'), 'menu': L('Меню', 'Мәзір'), 'lang': L('Язык', 'Тіл'),
            'theme': L('Включить светлую тему', 'Ашық тақырыпты қосу'),
            'models': L('Модели, на которые подбираем запчасти', 'Бөлшек таңдайтын модельдер'),
            'scene': L('Белая Toyota Camry едет по трассе в степи на закате', 'Ақ Toyota Camry кешкі далада тас жолмен келе жатыр'),
            'map': L('Магазин Standard на карте 2ГИС', 'Standard дүкені 2ГИС картасында'),
        },
        # Время меняется, поэтому в HTML пишем нейтральный текст, точный статус ставит app.js
        'openCls': '',
        'statusText': L('Ежедневно с 09:00 до 18:00', 'Күн сайын 09:00-ден 18:00-ге дейін'),
        'today': '',
        'ph': {'model': 'Land Cruiser 200, 2015', 'part': L('Например, передние колодки', 'Мысалы, алдыңғы колодкалар')},
        'model': model, 'vin': '', 'part': '',
        'vinLen': 0, 'vinHint': L('17 знаков, без букв I, O и Q', '17 таңба, I, O және Q әріптерінсіз'), 'vinCls': '',
        'isToyota': brand == 'Toyota', 'isLexus': brand == 'Lexus',
        'toyotaCls': 'on' if brand == 'Toyota' else '', 'lexusCls': 'on' if brand == 'Lexus' else '',
        'msg': msg,
        'waHref': wa(msg),
        'waHello': wa(hello + (L('Нужна деталь на ', 'Мына көлікке бөлшек керек: ') + brand + ' ' + model + '.' if model
                               else L('Нужна деталь на Toyota / Lexus.', 'Toyota / Lexus көлігіне бөлшек керек.'))),
        'capNum': '01–07', 'capName': L('Выберите узел на автомобиле', 'Көліктен торапты таңдаңыз'), 'xr': '',
        'kindHref': {'o': kind(L('оригинал', 'түпнұсқа')), 'a': kind(L('аналог', 'аналог')),
                     'z': kind(L('деталь под заказ', 'тапсырыспен бөлшек'))},
        'hs': {},
    }
    for i, c in enumerate(cats):
        V[f'cat{i + 1}'] = c
        V['hs'][f'h{i + 1}'] = c
    return V


def get(obj, path):
    for k in path.split('.'):
        if not isinstance(obj, dict) or k not in obj:
            return None
        obj = obj[k]
    return obj


def fill(tpl, V):
    def one(m):
        v = get(V, m.group(1))
        if v is None:
            raise KeyError(f'нет значения для {{{{{m.group(1)}}}}}')
        if isinstance(v, bool):
            return 'true' if v else 'false'  # как String(true) в JS
        return str(v)
    return BIND_RE.sub(one, tpl)


TAG_RE = re.compile(r'<([a-zA-Z][\w-]*)(\s[^<>]*?)?(/?)>')
ATTR_RE = re.compile(r'([^\s=]+)="([^"]*)"')
# Элемент, у которого внутри только текст с шаблоном: <b>{{statusText}}</b>
TEXT_RE = re.compile(r'<([a-zA-Z][\w-]*)(\s[^<>]*?)?>([^<]*\{\{[^<]*)</\1>')
# Элемент, у которого шаблон текста уже в data-tpl-text: пересчитать текст
TEXT_DONE_RE = re.compile(r'<([a-zA-Z][\w-]*)(\s(?:[^<>]*?\s)?data-tpl-text="([^"]*)"[^<>]*?)>([^<]*)</\1>')


def process_tag(m, V):
    name, attrs, slash = m.group(1), m.group(2) or '', m.group(3)
    pairs = ATTR_RE.findall(attrs)
    if not any('{{' in v for _, v in pairs):
        return m.group(0)
    tpls = {k[len('data-tpl-'):]: unescape(v) for k, v in pairs if k.startswith('data-tpl-')}
    for k, v in pairs:
        if '{{' in v and not k.startswith('data-tpl-'):
            tpls[k] = unescape(v)
    out = []
    seen = set()
    for k, v in pairs:
        if k.startswith('data-tpl-'):
            continue
        if k in tpls:
            v = escape(fill(tpls[k], V), quote=True)
            seen.add(k)
        out.append(f'{k}="{v}"')
    for k, t in tpls.items():
        if k != 'text' and k not in seen:
            out.append(f'{k}="{escape(fill(t, V), quote=True)}"')
    for k, t in tpls.items():
        out.append(f'data-tpl-{k}="{escape(t, quote=True)}"')
    # атрибуты без значения (hidden, disabled) ATTR_RE не ловит — сохраняем их
    bare = re.sub(r'[^\s=]+="[^"]*"', '', attrs).split()
    return f'<{name} ' + ' '.join(out + bare) + f'{slash}>'


def prerender(html, V):
    # 1. Текст: шаблон в data-tpl-text открывающего тега
    def text_new(m):
        tag, attrs, tpl = m.group(1), m.group(2) or '', m.group(3)
        return f'<{tag}{attrs} data-tpl-text="{escape(tpl, quote=True)}">{escape(fill(tpl, V), quote=False)}</{tag}>'
    html = TEXT_RE.sub(text_new, html)

    def text_done(m):
        tag, attrs, tpl = m.group(1), m.group(2), unescape(m.group(3))
        return f'<{tag}{attrs}>{escape(fill(tpl, V), quote=False)}</{tag}>'
    html = TEXT_DONE_RE.sub(text_done, html)

    # 2. Атрибуты: шаблон в data-tpl-<имя>, значение в сам атрибут
    html = TAG_RE.sub(lambda m: process_tag(m, V), html)

    # Шаблоны должны остаться только в data-tpl-*
    rest = re.sub(r'data-tpl-[\w-]+="[^"]*"', '', html)
    left = BIND_RE.findall(rest)
    assert not left, f'остались необработанные шаблоны: {left[:5]}'
    return html


def page_preset(html):
    m = re.search(r'<div[^>]*class="page[^"]*"[^>]*>', html)
    tag = m.group(0) if m else ''
    b = re.search(r'data-brand="([^"]*)"', tag)
    md = re.search(r'data-model="([^"]*)"', tag)
    return (b.group(1) if b else 'Toyota'), (md.group(1) if md else '')


def html_files():
    for d, dirs, files in os.walk(ROOT):
        dirs[:] = [x for x in dirs if not x.startswith('.') and x not in ('tools', 'assets', 'node_modules')]
        for f in files:
            if f.endswith('.html'):
                yield os.path.join(d, f)


def check_texts():
    """Русские тексты из values() должны дословно быть в app.js, иначе бот и посетитель увидят разное."""
    import inspect
    own = {'Ежедневно с 09:00 до 18:00', 'Күн сайын 09:00-ден 18:00-ге дейін'}  # есть только в HTML без JS
    src = inspect.getsource(values)
    stale = [t for t in re.findall(r"'([^'\n]*[А-Яа-яЁё][^'\n]*)'", src) if t not in _app and t not in own]
    assert not stale, f'тексты в tools/prerender.py разошлись с app.js, поправьте values(): {stale}'


def main():
    check_texts()
    n = 0
    for p in sorted(html_files()):
        s = open(p, encoding='utf-8').read()
        if '{{' not in s:
            continue
        brand, model = page_preset(s)
        out = prerender(s, values(brand, model, '<html lang="kk"' in s))
        if out != s:
            open(p, 'w', encoding='utf-8').write(out)
            n += 1
    print(f'prerender: обновлено файлов {n}')


if __name__ == '__main__':
    main()
