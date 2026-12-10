#!/usr/bin/env python3
"""Генерирует посадочные страницы «Запчасти <модель> в Актау» и sitemap.xml.

Запуск из корня сайта: python3 tools/build_models.py
Править тексты и поколения нужно здесь, в MODELS, а не в готовых HTML: они перезаписываются.
"""
import json
import os
from html import escape

SITE = 'https://stdparts.kz'
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
WA = 'https://wa.me/77756107077'

# Поколение: (как называют в Актау, код кузова, годы, двигатели)
MODELS = [
    dict(
        slug='zapchasti-toyota-camry', sub='Camry 40, 50, 55, 70, 75', brand='Toyota', model='Camry', short='Camry',
        intro='Camry — одна из самых массовых машин в Актау. Подбираем детали на Camry 40, 50, 55, 70 и 75: '
              'тормоза, подвеску, рулевое, детали двигателя и всё для ТО.',
        often='Чаще всего на Camry спрашивают колодки и диски, стойки стабилизатора, амортизаторы с опорами, '
              'сайлентблоки рычагов, помпу и фильтры к ТО.',
        gens=[
            ('Camry 40', 'XV40', '2006–2011', ['2AZ-FE 2.4', '2GR-FE 3.5']),
            ('Camry 50 и 55', 'XV50 / XV55', '2011–2017', ['6AR-FSE 2.0', '2AR-FE 2.5', '2GR-FE 3.5']),
            ('Camry 70 и 75', 'XV70', '2017–2024', ['6AR-FSE 2.0', 'A25A-FKS 2.5', '2GR-FKS 3.5']),
        ],
        faq=('Подойдут ли детали от Camry 50 на Camry 55?',
             'Многие подойдут: Camry 55 — это обновлённая Camry 50, и ходовая у них в основном общая. '
             'Бампера, оптика и часть отделки отличаются. Точно скажем по VIN.'),
    ),
    dict(
        slug='zapchasti-toyota-land-cruiser', sub='Land Cruiser 100, 200, 300', brand='Toyota', model='Land Cruiser', short='Land Cruiser',
        intro='Запчасти на Land Cruiser 100, 200 и 300. Работаем с бензиновыми и дизельными версиями, '
              'подбираем и расходники, и детали подвески, тормозов и трансмиссии.',
        often='На Land Cruiser чаще всего берут тормозные колодки и диски, детали передней подвески, '
              'рулевые тяги и наконечники, фильтры и свечи к ТО.',
        gens=[
            ('Land Cruiser 100', 'J100', '1998–2007', ['2UZ-FE 4.7', '1HD-FTE 4.2 дизель']),
            ('Land Cruiser 200', 'J200', '2007–2021', ['1UR-FE 4.6', '2UZ-FE 4.7', '3UR-FE 5.7', '1VD-FTV 4.5 дизель']),
            ('Land Cruiser 300', 'J300', '2021 — н. в.', ['V35A-FTS 3.5 турбо', 'F33A-FTV 3.3 дизель']),
        ],
        faq=('Подходят ли детали от Lexus LX на Land Cruiser?',
             'Во многом да: LX 470 построен на базе Land Cruiser 100, LX 570 — на базе Land Cruiser 200. '
             'Часть подвески, тормозов и двигателя общая, но моторы и комплектации отличаются, поэтому сверяем по VIN.'),
    ),
    dict(
        slug='zapchasti-toyota-land-cruiser-prado', sub='Prado 120, 150, 250', brand='Toyota', model='Land Cruiser Prado', short='Prado',
        intro='Запчасти на Prado 120, 150 и 250 — с бензиновыми моторами 2.7 и 4.0 и с дизелями. '
              'Подбираем по VIN, потому что у Prado много комплектаций с разной подвеской.',
        often='На Prado чаще всего спрашивают колодки и диски, амортизаторы, сайлентблоки и шаровые, '
              'ступичные подшипники и фильтры к ТО.',
        gens=[
            ('Prado 120', 'J120', '2002–2009', ['2TR-FE 2.7', '1GR-FE 4.0', '1KD-FTV 3.0 дизель']),
            ('Prado 150', 'J150', '2009–2023', ['2TR-FE 2.7', '1GR-FE 4.0', '1KD-FTV 3.0 дизель', '1GD-FTV 2.8 дизель']),
            ('Prado 250', 'J250', '2024 — н. в.', ['T24A-FTS 2.4 турбо']),
        ],
        faq=('Есть ли у Prado общие детали с Lexus GX?',
             'Да: GX 470 построен на базе Prado 120, GX 460 — на базе Prado 150. Многие детали подвески '
             'и тормозов общие, но не все, поэтому номер проверяем по VIN.'),
    ),
    dict(
        slug='zapchasti-toyota-rav4', sub='RAV4 30, 40, 50', brand='Toyota', model='RAV4', short='RAV4',
        intro='Запчасти на RAV4 30, 40 и 50: тормоза, подвеска, рулевое, детали двигателя и расходники к ТО. '
              'Ответим, что есть в наличии, и привезём остальное под заказ.',
        often='На RAV4 чаще всего берут колодки и диски, стойки стабилизатора, амортизаторы, '
              'сайлентблоки задних рычагов и фильтры.',
        gens=[
            ('RAV4 30', 'XA30', '2005–2012', ['1AZ-FE 2.0', '3ZR-FAE 2.0', '2AZ-FE 2.4']),
            ('RAV4 40', 'XA40', '2012–2018', ['3ZR-FAE 2.0', '2AR-FE 2.5']),
            ('RAV4 50', 'XA50', '2018 — н. в.', ['M20A-FKS 2.0', 'A25A-FKS 2.5']),
        ],
        faq=('Чем отличаются RAV4 30, 40 и 50 по запчастям?',
             'Это три разных поколения на разных платформах, так что детали подвески и кузова между ними '
             'почти не совпадают. Поэтому сначала уточняем год и VIN.'),
    ),
    dict(
        slug='zapchasti-toyota-corolla', sub='Corolla 150, 180, 210', brand='Toyota', model='Corolla', short='Corolla',
        intro='Запчасти на Corolla 150, 180 и 210 — от колодок и фильтров до подвески и рулевого. '
              'Подскажем, где хватит аналога, а где лучше взять оригинал.',
        often='На Corolla чаще всего спрашивают колодки и диски, стойки стабилизатора, амортизаторы, '
              'опоры двигателя, свечи и фильтры.',
        gens=[
            ('Corolla 150', 'E150', '2006–2013', ['1ZR-FE 1.6', '2ZR-FE 1.8']),
            ('Corolla 180', 'E180', '2013–2019', ['1ZR-FAE 1.6', '2ZR-FAE 1.8']),
            ('Corolla 210', 'E210', '2018 — н. в.', ['1.6', 'M20A-FKS 2.0']),
        ],
        faq=('Подходят ли детали от Corolla на Auris?',
             'Моторы 1ZR и 2ZR у них общие, и многие расходники подходят. Подвеска и кузов отличаются, '
             'поэтому каждую деталь сверяем по VIN.'),
    ),
    dict(
        slug='zapchasti-toyota-hilux', sub='Hilux с 2004 года', brand='Toyota', model='Hilux', short='Hilux',
        intro='Запчасти на Hilux — рабочую машину, которой важно не простаивать. Подберём детали подвески, '
              'тормозов, сцепления и всё для ТО бензиновых и дизельных версий.',
        often='На Hilux чаще всего берут колодки, детали передней подвески, рессорные втулки, '
              'сцепление и фильтры.',
        gens=[
            ('Hilux 2004–2015', 'AN10 / AN20', '2004–2015', ['2TR-FE 2.7', '2KD-FTV 2.5 дизель', '1KD-FTV 3.0 дизель']),
            ('Hilux 2015+', 'AN120 / AN130', '2015 — н. в.', ['2TR-FE 2.7', '2GD-FTV 2.4 дизель', '1GD-FTV 2.8 дизель']),
        ],
        faq=('Есть ли у Hilux общие детали с Fortuner и Prado?',
             'С Fortuner у Hilux общая платформа, а моторы 2TR-FE и 1GD-FTV стоят и на Prado 150. '
             'Многие детали пересекаются, но проверяем каждую по VIN.'),
    ),
    dict(
        slug='zapchasti-toyota-highlander', sub='Highlander XU20, XU40, XU50, XU70', brand='Toyota', model='Highlander', short='Highlander',
        intro='Запчасти на Highlander всех поколений: тормоза, подвеска, рулевое и детали для ТО. '
              'Подбираем по VIN, ответ — в WhatsApp.',
        often='На Highlander чаще всего спрашивают колодки и диски, стойки стабилизатора, амортизаторы, '
              'помпу и фильтры.',
        gens=[
            ('Highlander XU20', 'XU20', '2000–2007', ['2AZ-FE 2.4', '1MZ-FE 3.0', '3MZ-FE 3.3']),
            ('Highlander XU40', 'XU40', '2007–2013', ['1AR-FE 2.7', '2GR-FE 3.5']),
            ('Highlander XU50', 'XU50', '2013–2019', ['1AR-FE 2.7', '2GR-FE 3.5', '2GR-FKS 3.5']),
            ('Highlander XU70', 'XU70', '2019 — н. в.', ['2GR-FKS 3.5', 'T24A-FTS 2.4 турбо']),
        ],
        faq=('Есть ли у Highlander общие детали с Lexus RX и Camry?',
             'Мотор 2GR-FE стоит и на Highlander, и на Lexus RX 350, и на Camry 3.5, поэтому многие детали '
             'двигателя у них общие. Подвеска отличается, её сверяем по VIN.'),
    ),
    dict(
        slug='zapchasti-lexus-lx', sub='LX 470, 570, 600', brand='Lexus', model='LX', short='Lexus LX',
        intro='Запчасти на Lexus LX 470, 570 и 600 — оригинал и проверенные аналоги. '
              'Подбираем по VIN под вашу комплектацию.',
        often='На LX чаще всего берут колодки и диски, детали передней подвески, рулевые тяги, '
              'свечи и фильтры к ТО.',
        gens=[
            ('LX 470', 'J100', '1998–2007', ['2UZ-FE 4.7']),
            ('LX 570', 'J200', '2007–2021', ['3UR-FE 5.7']),
            ('LX 600', 'J310', '2021 — н. в.', ['V35A-FTS 3.5 турбо']),
        ],
        faq=('Подходят ли детали от Land Cruiser на Lexus LX?',
             'Во многом да: LX 470 построен на базе Land Cruiser 100, LX 570 — на базе Land Cruiser 200. '
             'Часть деталей общая, а часть у Lexus своя, поэтому сверяем по VIN.'),
    ),
    dict(
        slug='zapchasti-lexus-gx', sub='GX 470, 460, 550', brand='Lexus', model='GX', short='Lexus GX',
        intro='Запчасти на Lexus GX 470 и GX 460: подвеска, тормоза, рулевое, детали двигателя и расходники. '
              'Подскажем, что есть в наличии, и привезём остальное под заказ.',
        often='На GX чаще всего спрашивают колодки и диски, амортизаторы, сайлентблоки, '
              'шаровые опоры и фильтры.',
        gens=[
            ('GX 470', 'J120', '2002–2009', ['2UZ-FE 4.7']),
            ('GX 460', 'J150', '2009–2023', ['1UR-FE 4.6']),
            ('GX 550', 'J250', '2023 — н. в.', ['V35A-FTS 3.5 турбо']),
        ],
        faq=('Подходят ли детали от Prado на Lexus GX?',
             'Многие подходят: GX 470 построен на базе Prado 120, GX 460 — на базе Prado 150. '
             'Но двигатели и часть подвески разные, поэтому сверяем по VIN.'),
    ),
    dict(
        slug='zapchasti-lexus-rx', sub='RX 300, 330, 350, 270, 200t', brand='Lexus', model='RX', short='Lexus RX',
        intro='Запчасти на Lexus RX 300, 330, 350 и новее. Подбираем детали тормозов, подвески '
              'и двигателя по VIN, ответ — в WhatsApp.',
        often='На RX чаще всего берут колодки и диски, стойки стабилизатора, амортизаторы, '
              'сайлентблоки и фильтры.',
        gens=[
            ('RX 300', 'XU10', '1997–2003', ['1MZ-FE 3.0']),
            ('RX 300, 330, 350', 'XU30', '2003–2009', ['1MZ-FE 3.0', '3MZ-FE 3.3', '2GR-FE 3.5']),
            ('RX 270, 350', 'AL10', '2008–2015', ['1AR-FE 2.7', '2GR-FE 3.5']),
            ('RX 200t, 300, 350', 'AL20', '2015–2022', ['8AR-FTS 2.0 турбо', '2GR-FKS 3.5']),
        ],
        faq=('Есть ли у Lexus RX общие детали с Highlander и Camry?',
             'Мотор 2GR-FE стоит и на RX 350, и на Highlander, и на Camry 3.5, поэтому многие детали '
             'двигателя общие. Подвеска и кузов у RX свои.'),
    ),
]

ARROW = ('<svg class="arr" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
         'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         '<path d="M5 12h14M13 6l6 6-6 6"></path></svg>')
ROW_ARROW = ('<span class="row-a" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" '
             'stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">'
             '<path d="M7 17L17 7M9 7h8v8"></path></svg></span>')


def name(m):
    return f"{m['brand']} {m['model']}"


def jsonld(obj):
    return '<script type="application/ld+json">' + json.dumps(obj, ensure_ascii=False) + '</script>'


def gen_cards(m):
    out = []
    for local, code, years, engines in m['gens']:
        eng = ''.join(f'<li>{escape(e)}</li>' for e in engines)
        out.append(
            f'<li class="gen"><span class="hole" aria-hidden="true"></span>'
            f'<span class="gen-y m">{escape(years)}</span>'
            f'<h3 class="gen-n d">{escape(local)}</h3>'
            f'<span class="gen-c m">Кузов {escape(code)}</span>'
            f'<ul class="gen-e m" aria-label="Двигатели">{eng}</ul></li>')
    return '\n          '.join(out)


def faqs(m):
    n = name(m)
    return [
        m['faq'],
        (f'Зачем нужен VIN, если я знаю модель?',
         f'У {n} разных лет разные моторы и комплектации, и одна и та же деталь может иметь несколько '
         f'каталожных номеров. По VIN мы находим номер именно под вашу машину.'),
        (f'Есть ли запчасти на {n} в наличии?',
         'Часть деталей есть в магазине, остальное привезём под заказ. Что есть прямо сейчас, ответим в WhatsApp, '
         'а цену и срок заказа называем до оплаты.'),
        ('Можно ли забрать сегодня или заказать доставку?',
         'Забрать можно в магазине на рынке Алем-Т, 21 мкр, 2/1, первый этаж, с 09:00 до 18:00. По Актау привезём.'),
    ]


def other_links(m):
    return '\n        '.join(
        f'<a class="mcard" href="/{o["slug"]}/"><span class="mcard-n d">{escape(o["short"])}</span>'
        f'<span class="mcard-g">{escape(o["sub"])}</span></a>'
        for o in MODELS if o is not m)


def page(m):
    n = name(m)
    url = f"{SITE}/{m['slug']}/"
    gens_short = ', '.join(g[0].replace(m['short'] + ' ', '') for g in m['gens'])
    title = f'Запчасти {n} в Актау | Standard'
    desc = f'Запчасти на {n} ({gens_short}) в Актау: оригинал, аналоги и под заказ. Подбор по VIN в WhatsApp. Рынок Алем-Т, 21 мкр.'
    fq = faqs(m)
    ld = [
        {'@context': 'https://schema.org', '@type': 'BreadcrumbList', 'itemListElement': [
            {'@type': 'ListItem', 'position': 1, 'name': 'Standard', 'item': SITE + '/'},
            {'@type': 'ListItem', 'position': 2, 'name': f'Запчасти {n}', 'item': url}]},
        {'@context': 'https://schema.org', '@type': 'FAQPage', 'mainEntity': [
            {'@type': 'Question', 'name': q, 'acceptedAnswer': {'@type': 'Answer', 'text': a}} for q, a in fq]},
    ]
    faq_html = '\n        '.join(
        f'<details class="faq-i"><summary>{escape(q)}</summary><p>{escape(a)}</p></details>' for q, a in fq)
    rows = '\n        '.join(
        f'<a class="row {{{{cat{i}.cls}}}}" href="{{{{cat{i}.href}}}}" target="_blank" rel="noopener">'
        f'<span class="row-n m">0{i}</span><span class="row-t d">{{{{cat{i}.name}}}}</span>'
        f'<span class="row-x">{{{{cat{i}.ex}}}}</span>{ROW_ARROW}</a>' for i in range(1, 8))

    return f'''<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{escape(title)}</title>
<meta name="description" content="{escape(desc)}">
<link rel="canonical" href="{url}">
{''.join(jsonld(x) for x in ld)}
<meta name="theme-color" content="#121518">
<link rel="icon" type="image/png" href="/assets/icon.png">
<link rel="apple-touch-icon" href="/assets/icon.png">
<meta property="og:type" content="website">
<meta property="og:locale" content="ru_RU">
<meta property="og:title" content="Запчасти {escape(n)} в Актау">
<meta property="og:description" content="{escape(desc)}">
<meta property="og:url" content="{url}">
<meta property="og:image" content="{SITE}/assets/og.jpg">
<meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fira+Mono:wght@500;700&amp;family=Fira+Sans:wght@400;500;600&amp;family=Fira+Sans+Extra+Condensed:wght@600;800&amp;display=swap">
<link rel="stylesheet" href="/assets/site.css?v=1">
</head>
<body>
<!-- Сгенерировано tools/build_models.py. Правки вносите в скрипт. -->
<div id="top" class="page {{{{themeCls}}}}" data-brand="{m['brand']}" data-model="{escape(m['model'])}">

  <header class="hd">
    <div class="wrap hd-in">
      <a href="/" class="logo d" aria-label="Standard, на главную">Standard<i aria-hidden="true"></i></a>
      <nav class="nav" aria-label="Разделы сайта">
        <a href="#detali-modeli">Запчасти</a>
        <a href="/#modeli">Модели</a>
        <a href="#voprosy">Вопросы</a>
        <a href="#kontakty">Контакты</a>
      </nav>
      <div class="tools">
        <button type="button" class="ico" aria-label="{{{{a11y.theme}}}}">
          <span class="sx" data-if="isDark"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"></path></svg></span>
          <span class="sx" data-if="isLight"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"></path></svg></span>
        </button>
        <a class="hd-tel m" href="tel:+77756107077">+7 775 610 70 77</a>
        <a class="btn btn-p hd-wa" href="{{{{waHello}}}}" target="_blank" rel="noopener" aria-label="WhatsApp">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20l1.3-4.2A8 8 0 1 1 8.4 19L4 20z"></path></svg>
          <span>WhatsApp</span>
        </a>
      </div>
    </div>
  </header>

  <section class="hero">
    <div class="hero-bg" aria-hidden="true"></div>
    <div class="wrap hero-in">
      <div class="hero-l">
        <nav class="crumbs m" aria-label="Навигация"><a href="/">Главная</a><span aria-hidden="true">/</span><span aria-current="page">{escape(n)}</span></nav>
        <h1 class="mh d">Запчасти {escape(n)} в&nbsp;Актау<span class="sq" aria-hidden="true"></span></h1>
        <p class="lead">{escape(m['intro'])}</p>
        <div class="facts">
          <a class="fact" href="https://2gis.kz/aktau/firm/70000001050197102" target="_blank" rel="noopener"><span class="d">4.9</span><span>оценка в 2ГИС</span></a>
          <div class="fact"><span class="d">09–18</span><span>время работы</span></div>
          <div class="fact"><span class="d">VIN</span><span>подбор по номеру кузова</span></div>
        </div>
      </div>

      <div class="tagw" id="podbor">
        <div class="tag {{{{vinCls}}}}">
          <div class="hole" aria-hidden="true"></div>
          <div class="tag-h m"><span>STANDARD / AKTAU</span><span>{{{{today}}}}</span></div>
          <h2 class="tag-t d">Заявка на {escape(m['short'])}</h2>
          <div class="fld">
            <span class="lab" id="lab-brand">Марка</span>
            <div class="bseg" role="group" aria-labelledby="lab-brand">
              <button type="button" class="{{{{toyotaCls}}}}" aria-pressed="{{{{isToyota}}}}">Toyota</button>
              <button type="button" class="{{{{lexusCls}}}}" aria-pressed="{{{{isLexus}}}}">Lexus</button>
            </div>
          </div>
          <div class="fld">
            <label for="f-model">Модель и год</label>
            <input id="f-model" type="text" autocomplete="off" placeholder="{escape(m['gens'][-1][0])}, 2018" value="{{{{model}}}}">
          </div>
          <div class="fld vinf">
            <label for="f-vin">VIN-код</label>
            <input id="f-vin" class="vin" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="JTM•••••••••••••••" value="{{{{vin}}}}" aria-describedby="f-vin-hint">
            <div class="flap" aria-hidden="true"></div>
            <span class="okst d" aria-hidden="true">Принято</span>
            <div id="f-vin-hint" class="hint {{{{vinCls}}}}"><span>{{{{vinHint}}}}</span><span class="m">{{{{vinLen}}}}/17</span></div>
          </div>
          <div class="fld">
            <label for="f-part">Какая деталь нужна</label>
            <input id="f-part" type="text" autocomplete="off" placeholder="{{{{ph.part}}}}" value="{{{{part}}}}">
          </div>
          <div class="fld">
            <span class="lab">Сообщение</span>
            <div class="msg m" aria-live="polite">{{{{msg}}}}</div>
          </div>
          <a class="btn btn-p" href="{{{{waHref}}}}" target="_blank" rel="noopener">Отправить в WhatsApp {ARROW}</a>
          <p class="note">Откроется WhatsApp с этим текстом. Отправляете вы сами, номер магазина: +7 775 610 70 77.</p>
          <div class="bar" aria-hidden="true"></div>
        </div>
      </div>
    </div>
  </section>

  <section class="sec alt" id="pokoleniya">
    <div class="wrap">
      <div class="sh">
        <h2 class="h2 d">Какие {escape(m['short'])} знаем</h2>
        <p>Поколения и моторы, на которые подбираем детали. Не нашли свой год или двигатель — напишите, проверим по VIN.</p>
      </div>
      <ul class="gens">
          {gen_cards(m)}
      </ul>
    </div>
  </section>

  <section class="sec" id="detali-modeli">
    <div class="wrap">
      <div class="sh">
        <h2 class="h2 d">Детали на {escape(m['short'])}</h2>
        <p>{escape(m['often'])} Нажмите на группу, и в WhatsApp откроется сообщение с вашей моделью.</p>
      </div>
      <div class="rows">
        {rows}
      </div>
    </div>
  </section>

  <section class="sec alt" id="voprosy">
    <div class="wrap faq">
      <h2 class="h2 d">Вопросы про {escape(m['short'])}</h2>
      <div class="faq-l">
        {faq_html}
      </div>
    </div>
  </section>

  <section class="sec" id="kontakty">
    <div class="wrap">
      <p class="addr d">21 мкр, 2/1. Рынок Алем-Т, 1 этаж</p>
      <div class="info">
        <div class="cell">
          <span class="k">Время работы</span>
          <span class="v m">09:00 – 18:00</span>
          <span class="status m"><span class="dot {{{{openCls}}}}" aria-hidden="true"></span><b>{{{{statusText}}}}</b></span>
        </div>
        <div class="cell">
          <span class="k">Телефон</span>
          <a class="v m" href="tel:+77756107077">+7 775 610 70 77</a>
          <a class="lnk" href="{{{{waHello}}}}" target="_blank" rel="noopener">Написать в WhatsApp</a>
        </div>
        <div class="cell">
          <span class="k">Как доехать</span>
          <span class="v">Актау, 21-й микрорайон, 2/1</span>
          <a class="lnk" href="https://2gis.kz/aktau/firm/70000001050197102" target="_blank" rel="noopener">Открыть карту в 2ГИС</a>
        </div>
      </div>
      <div class="cta" style="margin-top: 40px">
        <a class="btn btn-p" href="#podbor">Подобрать деталь на {escape(m['short'])} {ARROW}</a>
      </div>
    </div>
  </section>

  <section class="sec alt" id="drugie">
    <div class="wrap">
      <h2 class="h2 d">Другие модели</h2>
      <div class="mlist">
        {other_links(m)}
      </div>
    </div>
  </section>

  <footer class="ft">
    <div class="wrap ft-in">
      <span>© 2026 Standard. Автозапчасти Toyota и Lexus, Актау.</span>
      <span>Toyota и Lexus — товарные знаки их правообладателей.</span>
    </div>
  </footer>

</div>
<script src="/app.js"></script>
</body>
</html>
'''


def index_links():
    """Блок ссылок для главной: печатается, чтобы вставить в index.html между маркерами."""
    return '\n'.join(
        f'        <a class="mcard" href="/{m["slug"]}/"><span class="mcard-n d">{escape(m["short"])}</span>'
        f'<span class="mcard-g">{escape(m["sub"])}</span></a>'
        for m in MODELS)


def main():
    for m in MODELS:
        d = os.path.join(ROOT, m['slug'])
        os.makedirs(d, exist_ok=True)
        with open(os.path.join(d, 'index.html'), 'w') as f:
            f.write(page(m))

    urls = [SITE + '/'] + [f"{SITE}/{m['slug']}/" for m in MODELS]
    with open(os.path.join(ROOT, 'sitemap.xml'), 'w') as f:
        f.write('<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n')
        f.writelines(f'  <url><loc>{u}</loc></url>\n' for u in urls)
        f.write('</urlset>\n')

    # Ссылки на главной держим в синхроне с MODELS
    ip = os.path.join(ROOT, 'index.html')
    s = open(ip).read()
    a, b = '<!-- models:start -->', '<!-- models:end -->'
    assert a in s and b in s, 'в index.html нет маркеров models:start/end'
    s = s[:s.index(a) + len(a)] + '\n' + index_links() + '\n        ' + s[s.index(b):]
    open(ip, 'w').write(s)
    print(f'{len(MODELS)} страниц, sitemap: {len(urls)} адресов')


if __name__ == '__main__':
    main()
