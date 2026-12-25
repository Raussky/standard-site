#!/usr/bin/env python3
"""Собирает главную (/ и /kk/) из glavnaya.html, посадочные страницы «Запчасти <модель> в Актау» на русском и казахском (/kk/...) и sitemap.xml.

Запуск из корня сайта: python3 tools/build_models.py
Править тексты и поколения нужно здесь, в MODELS, а казахские тексты в kk.py, но не в готовых HTML: они перезаписываются.
"""
import json
import os
import re
import subprocess
import sys
from datetime import datetime, timedelta, timezone
from html import escape
from urllib.parse import quote

sys.dont_write_bytecode = True
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import prerender  # noqa: E402
from kk import KK, PARTS_KK  # noqa: E402

SITE = 'https://stdparts.kz'
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
WA = 'https://wa.me/77756107077'

# Порядок = популярность в Актау (объявления Kolesa.kz и Яндекс Вордстат по Мангистауской области, декабрь 2026).
# Названия в sub/aka/ru — так, как их пишут в поиске: «камри 45», «крузак 105», «лексус 570», «лексус рх».
# Поколение: (как называют в Актау, код кузова, годы, двигатели)
MODELS = [
    dict(
        slug='zapchasti-toyota-camry', brand='Toyota', model='Camry', short='Camry',
        sub='Camry 20, 30, 35, 40, 45, 50, 55, 70, 75, 80', ru='Тойота Камри',
        aka='Тойота Камри 20, 30, 35, 40, 45, 50, 55, 70, 75 и 80',
        intro='Камри — самая частая Toyota в Актау, и запчасти на неё спрашивают чаще всего. '
              'Подбираем детали на Camry от 20-го до 80-го кузова — американцы, европейцы и арабы: тормоза, подвеску, рулевое, двигатель, оптику и всё для ТО.',
        often='Чаще всего по Камри в Актау ищут фары, датчики, стартер и генератор, амортизаторы, '
              'тормоза, рулевой вал на Камри 50 и 55 и расходники к ТО.',
        gens=[
            ('Camry 20', 'XV20', '1996–2001', ['5S-FE 2.2', '1MZ-FE 3.0']),
            ('Camry 30 и 35', 'XV30', '2001–2006', ['2AZ-FE 2.4', '1MZ-FE 3.0', '3MZ-FE 3.3']),
            ('Camry 40 и 45', 'XV40', '2006–2011', ['2AZ-FE 2.4', '2GR-FE 3.5']),
            ('Camry 50 и 55', 'XV50 / XV55', '2011–2017', ['6AR-FSE 2.0', '2AR-FE 2.5', '2GR-FE 3.5']),
            ('Camry 70 и 75', 'XV70', '2017–2024', ['6AR-FSE 2.0', 'A25A-FKS 2.5', '2GR-FKS 3.5']),
            ('Camry 80', 'XV80', '2024 — н. в.', ['2.5 бензин и гибрид']),
        ],
        faq=[('Подойдут ли детали от Camry 50 на Camry 55?',
              'Многие подойдут: Camry 55 — это обновлённая Camry 50, и ходовая у них в основном общая. '
              'Бампера, оптика и часть отделки отличаются. Точно скажем по VIN.'),
             ('Камри американец, европеец и араб — запчасти разные?',
              'Двигатель, тормоза и большая часть ходовой обычно общие. А фары, бампера, решётка и часть электрики '
              'у американских Camry свои, поэтому кузовные детали и оптику подбираем только по VIN.')],
    ),
    dict(
        slug='zapchasti-toyota-land-cruiser-prado', brand='Toyota', model='Land Cruiser Prado', short='Prado',
        sub='Prado 90, 95, 120, 150, 250', ru='Тойота Прадо', aka='Тойота Прадо 90, 95, 120, 150 и 250',
        intro='Прадо — самый продаваемый внедорожник в Казахстане и второй по числу машин Toyota в Актау. '
              'Подбираем запчасти на Prado 95, 120, 150 и 250 с бензиновыми и дизельными моторами.',
        often='Чаще всего по Прадо в Актау ищут печку и радиаторы, лобовое стекло, пороги и их кронштейны, '
              'туманки, амортизаторы и расходники к ТО.',
        gens=[
            ('Prado 90 и 95', 'J90', '1996–2002', ['3RZ-FE 2.7', '5VZ-FE 3.4', '1KZ-TE 3.0 дизель']),
            ('Prado 120', 'J120', '2002–2009', ['2TR-FE 2.7', '1GR-FE 4.0', '1KD-FTV 3.0 дизель']),
            ('Prado 150', 'J150', '2009–2023', ['2TR-FE 2.7', '1GR-FE 4.0', '1KD-FTV 3.0 дизель', '1GD-FTV 2.8 дизель']),
            ('Prado 250', 'J250', '2024 — н. в.', ['T24A-FTS 2.4 турбо', '1GD-FTV 2.8 дизель']),
        ],
        faq=('Есть ли у Prado общие детали с Lexus GX и 4Runner?',
             'Да: GX 470 и 4Runner 215 построены на базе Prado 120, GX 460 и 4Runner 285 — на базе Prado 150. '
             'Многие детали подвески и тормозов общие, но не все, поэтому номер проверяем по VIN.'),
    ),
    dict(
        slug='zapchasti-toyota-land-cruiser', brand='Toyota', model='Land Cruiser', short='Land Cruiser',
        sub='Land Cruiser 100, 105, 200, 300', ru='Тойота Ленд Крузер', aka='Ленд Крузер (Крузак) 100, 105, 200 и 300',
        intro='Запчасти на Ленд Крузер — Крузак 100, 105, 200 и 300, бензиновые и дизельные. '
              'Подбираем расходники к ТО, детали подвески, тормозов, рулевого и трансмиссии.',
        often='Чаще всего по Крузаку в Актау ищут решётку и передние детали кузова, раздатку и вискомуфту, '
              'детали климата и печки, тормоза, подвеску и расходники к ТО.',
        gens=[
            ('Land Cruiser 100 и 105', 'J100 / J105', '1998–2007', ['2UZ-FE 4.7', '1FZ-FE 4.5', '1HD-FTE 4.2 дизель']),
            ('Land Cruiser 200', 'J200', '2007–2021', ['1UR-FE 4.6', '2UZ-FE 4.7', '3UR-FE 5.7', '1VD-FTV 4.5 дизель']),
            ('Land Cruiser 300', 'J300', '2021 — н. в.', ['V35A-FTS 3.5 турбо', 'F33A-FTV 3.3 дизель']),
        ],
        faq=('Подходят ли детали от Lexus LX на Land Cruiser?',
             'Во многом да: LX 470 построен на базе Land Cruiser 100, LX 570 — на базе Land Cruiser 200. '
             'Часть подвески, тормозов и двигателя общая, но моторы и комплектации отличаются, поэтому сверяем по VIN.'),
    ),
    dict(
        slug='zapchasti-toyota-rav4', brand='Toyota', model='RAV4', short='RAV4',
        sub='RAV4 30, 40, 50', ru='Тойота Рав 4', aka='Тойота Рав 4 (RAV4) 30, 40 и 50',
        intro='Запчасти на Рав 4 30, 40 и 50: тормоза, подвеска, рулевое, детали двигателя и расходники к ТО. '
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
        slug='zapchasti-toyota-highlander', brand='Toyota', model='Highlander', short='Highlander',
        sub='Highlander XU20, XU40, XU50, XU70', ru='Тойота Хайлендер', aka='Тойота Хайлендер всех поколений',
        intro='Запчасти на Хайлендер всех поколений, от первого XU20 до нового XU70. '
              'Тормоза, подвеска, рулевое и детали для ТО — подбираем по VIN, ответ в WhatsApp.',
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
        slug='zapchasti-toyota-4runner', brand='Toyota', model='4Runner', short='4Runner',
        sub='4Runner 185, 215, 285', ru='Тойота Фораннер', aka='Тойота 4Раннер (Фораннер) 185, 215 и 285',
        intro='Запчасти на 4Runner третьего, четвёртого и пятого поколений. В Актау это частый внедорожник, '
              'и многие детали у него общие с Prado, поэтому подобрать их обычно несложно.',
        often='На 4Runner чаще всего спрашивают колодки и диски, амортизаторы, шаровые и сайлентблоки, '
              'ступичные подшипники и фильтры.',
        gens=[
            ('4Runner 185', 'N180', '1995–2002', ['3RZ-FE 2.7', '5VZ-FE 3.4']),
            ('4Runner 215', 'N210', '2002–2009', ['1GR-FE 4.0', '2UZ-FE 4.7']),
            ('4Runner 285', 'N280', '2009–2024', ['1GR-FE 4.0']),
        ],
        faq=('Подходят ли детали от Prado на 4Runner?',
             'Многие подходят: 4Runner 215 построен на одной платформе с Prado 120, 4Runner 285 — с Prado 150, '
             'а мотор 1GR-FE 4.0 у них общий. Кузов и часть подвески отличаются, поэтому сверяем по VIN.'),
    ),
    dict(
        slug='zapchasti-toyota-sienna', brand='Toyota', model='Sienna', short='Sienna',
        sub='Sienna XL20, XL30, XL40', ru='Тойота Сиенна', aka='Тойота Сиенна 2, 3 и 4 поколения',
        intro='Запчасти на Сиенну — минивэн, который в Актау возят из США. Подбираем детали тормозов, '
              'подвески и двигателя по VIN, в том числе на американские комплектации.',
        often='На Sienna чаще всего спрашивают колодки и диски, стойки стабилизатора, амортизаторы, '
              'опоры двигателя и фильтры.',
        gens=[
            ('Sienna 2', 'XL20', '2003–2010', ['3MZ-FE 3.3', '2GR-FE 3.5']),
            ('Sienna 3', 'XL30', '2010–2020', ['1AR-FE 2.7', '2GR-FE 3.5', '2GR-FKS 3.5']),
            ('Sienna 4', 'XL40', '2020 — н. в.', ['A25A-FXS 2.5 гибрид']),
        ],
        faq=('Подбираете запчасти на Sienna из США?',
             'Да. У американских машин 17-значный VIN, и по нему мы находим номер детали так же, как для местных. '
             'Мотор 2GR у Sienna общий с Camry 3.5 и Highlander, поэтому многие детали двигателя есть в наличии чаще.'),
    ),
    dict(
        slug='zapchasti-toyota-previa', brand='Toyota', model='Previa', short='Previa',
        sub='Previa и Estima 30, 40, 50', ru='Тойота Превия', aka='Тойота Превия и Эстима',
        intro='Превия — частый минивэн в Актау, особенно второго поколения с мотором 2.4. '
              'Подбираем запчасти на Previa и японскую Estima: двигатель, подвеску, тормоза и всё для ТО.',
        often='Чаще всего по Превии ищут детали мотора 2AZ-FE 2.4, сдвижных дверей, подвески, '
              'тормоза и расходники к ТО.',
        gens=[
            ('Previa 2', 'XR30 / XR40', '2000–2006', ['2AZ-FE 2.4', '1MZ-FE 3.0']),
            ('Previa 3', 'XR50', '2006–2019', ['2AZ-FE 2.4', '2GR-FE 3.5']),
        ],
        faq=('Подходят ли детали от Estima на Previa?',
             'Previa — экспортное название Estima, по сути это одна машина. Но у японских Estima правый руль '
             'и свои комплектации, поэтому сверяем по VIN или номеру кузова.'),
    ),
    dict(
        slug='zapchasti-toyota-hilux', brand='Toyota', model='Hilux', short='Hilux',
        sub='Hilux с 2004 года', ru='Тойота Хайлюкс', aka='Тойота Хайлюкс 7 и 8 поколения',
        intro='Хайлюкс — самый продаваемый пикап в Казахстане и рабочая машина, которой важно не простаивать. '
              'Подберём детали подвески, тормозов, сцепления и всё для ТО бензиновых и дизельных версий.',
        often='Чаще всего по Хайлюксу в Актау ищут радиатор и печку, передний кардан, дворники, '
              'детали подвески, тормоза и расходники к ТО.',
        gens=[
            ('Hilux 2004–2015', 'AN10 / AN20', '2004–2015', ['2TR-FE 2.7', '2KD-FTV 2.5 дизель', '1KD-FTV 3.0 дизель']),
            ('Hilux 2015+', 'AN120 / AN130', '2015 — н. в.', ['2TR-FE 2.7', '2GD-FTV 2.4 дизель', '1GD-FTV 2.8 дизель']),
        ],
        faq=('Есть ли у Hilux общие детали с Fortuner и Prado?',
             'С Fortuner у Hilux общая платформа, а моторы 2TR-FE и 1GD-FTV стоят и на Prado 150. '
             'Многие детали пересекаются, но проверяем каждую по VIN.'),
    ),
    dict(
        slug='zapchasti-toyota-alphard', brand='Toyota', model='Alphard', short='Alphard',
        sub='Alphard 10, 20, 30, 40', ru='Тойота Альфард', aka='Тойота Альфард всех поколений',
        intro='Запчасти на Альфард, в том числе на праворульные машины из Японии. '
              'Подбираем детали тормозов, подвески и двигателя по VIN или номеру кузова.',
        often='На Alphard чаще всего спрашивают колодки и диски, амортизаторы, стойки стабилизатора, '
              'детали сдвижных дверей и фильтры.',
        gens=[
            ('Alphard 10', 'AH10', '2002–2008', ['2AZ-FE 2.4', '1MZ-FE 3.0']),
            ('Alphard 20', 'AH20', '2008–2015', ['2AZ-FE 2.4', '2GR-FE 3.5']),
            ('Alphard 30', 'AH30', '2015–2023', ['2AR-FE 2.5', '2GR-FE 3.5', '2GR-FKS 3.5']),
            ('Alphard 40', 'AH40', '2023 — н. в.', ['A25A-FXS 2.5 гибрид', 'T24A-FTS 2.4 турбо']),
        ],
        faq=('У моего Alphard нет VIN, только номер кузова. Подберёте?',
             'Да. У машин для японского рынка вместо 17-значного VIN часто стоит номер кузова, например ANH20-0123456. '
             'Пришлите его или фото техпаспорта — по нему тоже находим каталожный номер детали.'),
    ),
    dict(
        slug='zapchasti-toyota-avalon', brand='Toyota', model='Avalon', short='Avalon',
        sub='Avalon 30, 40, 50', ru='Тойота Авалон', aka='Тойота Авалон 30, 40 и 50',
        intro='Запчасти на Авалон — большой седан Toyota, который часто везут из США. '
              'У него много общего с Камри, поэтому большую часть деталей подберём быстро.',
        often='На Avalon чаще всего берут колодки и диски, стойки стабилизатора, амортизаторы с опорами, '
              'помпу и фильтры.',
        gens=[
            ('Avalon 30', 'XX30', '2004–2012', ['2GR-FE 3.5']),
            ('Avalon 40', 'XX40', '2012–2018', ['2GR-FE 3.5']),
            ('Avalon 50', 'XX50', '2018–2022', ['2GR-FKS 3.5']),
        ],
        faq=('Подходят ли детали от Camry на Avalon?',
             'Многие подходят: Avalon построен на платформе Camry, а мотор 2GR 3.5 у них общий. '
             'Кузов, оптика и часть подвески отличаются, поэтому каждую деталь сверяем по VIN.'),
    ),
    dict(
        slug='zapchasti-toyota-corolla', brand='Toyota', model='Corolla', short='Corolla',
        sub='Corolla 150, 180, 210', ru='Тойота Королла', aka='Тойота Королла 150, 180 и 210',
        intro='Запчасти на Короллу 150, 180 и 210 — от колодок и фильтров до подвески и рулевого. '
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
        slug='zapchasti-toyota-fortuner', brand='Toyota', model='Fortuner', short='Fortuner',
        sub='Fortuner 1 и 2 поколения', ru='Тойота Фортунер', aka='Тойота Фортунер 1 и 2 поколения',
        intro='Запчасти на Фортунер — рамный внедорожник на базе Hilux. Подбираем детали подвески, '
              'тормозов и двигателя для бензиновых и дизельных версий.',
        often='На Fortuner чаще всего берут колодки и диски, детали передней подвески, амортизаторы '
              'и фильтры к ТО.',
        gens=[
            ('Fortuner 1', 'AN50 / AN60', '2004–2015', ['2TR-FE 2.7', '1GR-FE 4.0', '1KD-FTV 3.0 дизель']),
            ('Fortuner 2', 'AN150 / AN160', '2015 — н. в.', ['2TR-FE 2.7', '1GR-FE 4.0', '1GD-FTV 2.8 дизель']),
        ],
        faq=('Подходят ли детали от Hilux на Fortuner?',
             'Многие подходят: у Fortuner и Hilux общая платформа и моторы. Задняя подвеска у них разная — '
             'у Fortuner пружины, у Hilux рессоры, — поэтому сверяем по VIN.'),
    ),
    dict(
        slug='zapchasti-lexus-es', brand='Lexus', model='ES', short='Lexus ES',
        sub='ES 300, 330, 350, 250', ru='Лексус ЕС', aka='Лексус ЕС 250, 300, 330 и 350 (ES)',
        intro='Lexus ES — самый частый Лексус в Актау. Он построен на базе Камри, поэтому многие детали '
              'подбираются быстро, а оригинал и аналоги стоят разумно.',
        often='На ES чаще всего спрашивают колодки и диски, стойки стабилизатора, амортизаторы с опорами, '
              'сайлентблоки и фильтры.',
        gens=[
            ('ES 300', 'XV20', '1996–2001', ['1MZ-FE 3.0']),
            ('ES 300 и 330', 'XV30', '2001–2006', ['1MZ-FE 3.0', '3MZ-FE 3.3']),
            ('ES 350', 'XV40', '2006–2012', ['2GR-FE 3.5']),
            ('ES 250 и 350', 'XV60', '2012–2018', ['2AR-FE 2.5', '2GR-FE 3.5']),
            ('ES 250 и 350', 'XZ10', '2018 — н. в.', ['A25A-FKS 2.5', '2GR-FKS 3.5']),
        ],
        faq=('Подходят ли детали от Camry на Lexus ES?',
             'Многие подходят: каждое поколение ES построено на платформе Camry тех же лет, моторы общие. '
             'Кузов, оптика, салон и часть подвески у Lexus свои, поэтому сверяем по VIN.'),
    ),
    dict(
        slug='zapchasti-lexus-lx', brand='Lexus', model='LX', short='Lexus LX',
        sub='LX 470, 570, 600', ru='Лексус 570', aka='Лексус ЛХ 470, 570 и 600 (LX)',
        intro='Запчасти на Лексус LX 470, 570 и 600 — оригинал и проверенные аналоги. '
              'Подбираем по VIN под вашу комплектацию.',
        often='Чаще всего по Лексусу 570 и 470 в Актау ищут фонари, рулевую рейку, радиаторы, '
              'детали двигателя 5.7, тормоза и расходники к ТО.',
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
        slug='zapchasti-lexus-rx', brand='Lexus', model='RX', short='Lexus RX',
        sub='RX 300, 330, 350, 270, 200t', ru='Лексус РХ', aka='Лексус РХ 300, 330, 350 и новее (RX)',
        intro='Запчасти на Лексус RX 300, 330, 350 и новее. Подбираем детали тормозов, подвески '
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
    dict(
        slug='zapchasti-lexus-gx', brand='Lexus', model='GX', short='Lexus GX',
        sub='GX 470, 460, 550', ru='Лексус GX 470', aka='Лексус GX 470, 460 и 550',
        intro='Запчасти на Лексус GX 470 и GX 460: подвеска, тормоза, рулевое, детали двигателя и расходники. '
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
]


# Каталог деталей на страницах моделей: так люди и ищут — «амортизаторы камри», «датчик коленвала прадо»
PARTS = [
    ('Двигатель', ['Ремень ГРМ', 'Цепь ГРМ', 'Натяжитель цепи', 'Успокоитель цепи', 'Помпа', 'Термостат',
                   'Прокладка ГБЦ', 'Прокладка клапанной крышки', 'Сальник коленвала', 'Опоры двигателя',
                   'Ремень генератора', 'Натяжной и обводной ролик']),
    ('Подвеска и ходовая', ['Амортизаторы', 'Опоры амортизаторов', 'Пружины', 'Стойки стабилизатора',
                            'Втулки стабилизатора', 'Рычаги', 'Сайлентблоки', 'Шаровые опоры',
                            'Ступичный подшипник', 'Ступица']),
    ('Рулевое управление', ['Рулевая рейка', 'Рулевые тяги', 'Рулевые наконечники', 'Насос ГУР',
                            'Рулевой вал и карданчик', 'Пыльники рейки']),
    ('Тормозная система', ['Тормозные колодки', 'Тормозные диски', 'Суппорт', 'Ремкомплект суппорта',
                           'Тормозные шланги', 'Датчик ABS']),
    ('Датчики и электрика', ['Датчик коленвала', 'Датчик распредвала', 'Лямбда-зонд', 'Датчик температуры',
                             'Катушка зажигания', 'Стартер', 'Генератор', 'Реле и предохранители']),
    ('Охлаждение и печка', ['Радиатор', 'Радиатор печки', 'Вентилятор радиатора', 'Патрубки',
                            'Бачок расширительный', 'Антифриз']),
    ('Трансмиссия', ['Сцепление', 'ШРУС', 'Пыльник ШРУСа', 'Крестовина кардана', 'Сальники', 'Масло АКПП']),
    ('Топливная система', ['Бензонасос', 'Топливный фильтр', 'Форсунки', 'Дроссельная заслонка']),
    ('Для ТО', ['Масляный фильтр', 'Воздушный фильтр', 'Салонный фильтр', 'Моторное масло', 'Свечи зажигания',
                'Щётки стеклоочистителя']),
]

# Магазин для поисковиков: адрес, часы и телефон в карточке компании
STORE = json.loads('''{
  "@type": "AutoPartsStore",
  "@id": "https://stdparts.kz/#store",
  "name": "Standard",
  "alternateName": "Стандарт",
  "currenciesAccepted": "KZT",
  "url": "https://stdparts.kz/",
  "image": "https://stdparts.kz/assets/og.jpg",
  "telephone": "+77756107077",
  "geo": {
    "@type": "GeoCoordinates",
    "latitude": 43.644424,
    "longitude": 51.178673
  },
  "hasMap": "https://2gis.kz/aktau/firm/70000001050197102",
  "address": {
    "@type": "PostalAddress",
    "streetAddress": "21-й микрорайон, 2/1, рынок Алем-Т, 1 этаж",
    "addressLocality": "Актау",
    "addressRegion": "Мангистауская область",
    "addressCountry": "KZ"
  },
  "openingHoursSpecification": {
    "@type": "OpeningHoursSpecification",
    "dayOfWeek": [
      "Monday",
      "Tuesday",
      "Wednesday",
      "Thursday",
      "Friday",
      "Saturday",
      "Sunday"
    ],
    "opens": "09:00",
    "closes": "18:00"
  },
  "areaServed": "Актау",
  "brand": [
    {
      "@type": "Brand",
      "name": "Toyota"
    },
    {
      "@type": "Brand",
      "name": "Lexus"
    }
  ],
  "sameAs": [
    "https://instagram.com/standard.aktau",
    "https://2gis.kz/aktau/firm/70000001050197102"
  ]
}''')

# Буквы Қ, Ө, Ә лежат в отдельном файле шрифта: без этого заголовок на миг показывается чужим шрифтом
KK_FONT = ('<link rel="preload" href="/assets/fonts/fira-sans-extra-condensed-800-cyrillic-ext.woff2" '
           'as="font" type="font/woff2" crossorigin>\n')

ARROW = ('<svg class="arr" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
         'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         '<path d="M5 12h14M13 6l6 6-6 6"></path></svg>')


LANG = 'ru'  # main() собирает страницы сначала на русском, потом на казахском


def t(ru, kk):
    return kk if LANG == 'kk' else ru


def local(m):
    """Модель с текстами текущего языка. Названия поколений и моторов переводим заменой слов."""
    if LANG == 'ru':
        return m
    def tr(s):
        return s.replace(' и ', ' және ').replace('н. в.', 'қазір')
    return {**m, 'aka': tr(m['aka']), 'sub': tr(m['sub']),
            'gens': [(tr(n), code, tr(years), [tr(e) for e in eng]) for n, code, years, eng in m['gens']],
            **KK[m['slug']]}


def path(m, lang=None):
    return ('/kk/' if (lang or LANG) == 'kk' else '/') + m['slug'] + '/'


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
            f'<span class="gen-c m">{t("Кузов " + escape(code), escape(code) + " шанағы")}</span>'
            f'<ul class="gen-e m" aria-label="{t("Двигатели", "Қозғалтқыштар")}">{eng}</ul></li>')
    return '\n          '.join(out)


def faqs(m):
    n = name(m)
    own = m['faq'] if isinstance(m['faq'], list) else [m['faq']]
    if LANG == 'kk':
        return own + [
            ('Модельді білсем, VIN не үшін керек?',
             f'Әр жылғы {m["ru"]} көліктерінің моторы мен комплектациясы әртүрлі, сондықтан бір бөлшектің бірнеше '
             'каталог нөмірі болуы мүмкін. VIN бойынша дәл сіздің көлігіңізге сай нөмірді табамыз.'),
            (f'{m["ru"]} бөлшектері қоймада бар ма?',
             'Бөлшектердің бір бөлігі дүкенде бар, қалғанын тапсырыспен әкелеміз. Дәл қазір не бар екенін WhatsApp-та '
             'айтамыз, тапсырыстың бағасы мен мерзімін төлемге дейін хабарлаймыз.'),
            ('Бүгін алып кетуге немесе жеткізуге тапсырыс беруге бола ма?',
             'Алем-Т базарындағы дүкеннен алып кетуге болады: 21 ш/а, 2/1, бірінші қабат, 09:00-ден 18:00-ге дейін. '
             'Ақтау бойынша жеткізіп береміз.'),
        ]
    return own + [
        (f'Зачем нужен VIN, если я знаю модель?',
         f'У {m["ru"]} разных лет разные моторы и комплектации, и одна и та же деталь может иметь несколько '
         f'каталожных номеров. По VIN мы находим номер именно под вашу машину.'),
        (f'Есть ли запчасти на {m["ru"]} в наличии?',
         'Часть деталей есть в магазине, остальное привезём под заказ. Что есть прямо сейчас, ответим в WhatsApp, '
         'а цену и срок заказа называем до оплаты.'),
        ('Можно ли забрать сегодня или заказать доставку?',
         'Забрать можно в магазине на рынке Алем-Т, 21 мкр, 2/1, первый этаж, с 09:00 до 18:00. По Актау привезём.'),
    ]


def catalog(m):
    car = name(m)
    groups = []
    for group, parts in t(PARTS, PARTS_KK):
        items = ''.join(
            f'<li><a href="{WA}?text={quote(t("Здравствуйте! Нужна деталь: ", "Сәлеметсіз бе! Бөлшек керек: ") + p.lower() + t(". Авто: ", ". Көлік: ") + car)}" '
            f'target="_blank" rel="noopener nofollow">{escape(p)}</a></li>' for p in parts)
        groups.append(f'<div class="cat-g"><h3 class="d">{escape(group)}</h3><ul>{items}</ul></div>')
    return '\n        '.join(groups)


def other_links(m=None):
    return '\n        '.join(
        f'<a class="mcard" href="{path(o)}"><span class="mcard-n d">{escape(o["short"])}</span>'
        f'<span class="mcard-g">{escape(o["sub"])}</span></a>'
        for o in map(local, MODELS) if not m or o['slug'] != m['slug'])


def page(m):
    n = name(m)
    url = SITE + path(m)
    title = titled(t(f'Запчасти {n} ({m["ru"]}) в Актау', f'Ақтауда {n} ({m["ru"]}) бөлшектері'))
    head = t(f'Запчасти {n} в Актау', f'Ақтауда {n} бөлшектері')
    desc = t(f'Запчасти на {m["aka"]} в Актау: оригинал, аналоги и под заказ. Подбор по VIN в WhatsApp. Рынок Алем-Т, 21 мкр.',
             f'{m["aka"]}: Ақтауда қосалқы бөлшектер, түпнұсқа және аналог. WhatsApp-та VIN бойынша таңдау. Алем-Т базары, 21 ш/а.')
    fq = faqs(m)
    ld = [
        {'@context': 'https://schema.org', '@type': 'BreadcrumbList', 'itemListElement': [
            {'@type': 'ListItem', 'position': 1, 'name': 'Standard', 'item': SITE + t('/', '/kk/')},
            {'@type': 'ListItem', 'position': 2, 'name': t(f'Запчасти {n}', f'{n} бөлшектері'), 'item': url}]},
        {'@context': 'https://schema.org', '@type': 'WebPage', 'name': title, 'url': url,
         'about': {'@type': 'Car', 'brand': {'@type': 'Brand', 'name': m['brand']}, 'model': m['model']},
         'provider': {'@id': SITE + '/#store'}},
        {'@context': 'https://schema.org', '@type': 'FAQPage', 'mainEntity': [
            {'@type': 'Question', 'name': q, 'acceptedAnswer': {'@type': 'Answer', 'text': a}} for q, a in fq]},
    ]
    faq_html = '\n        '.join(
        f'<details class="faq-i"><summary>{escape(q)}</summary><p>{escape(a)}</p></details>' for q, a in fq)

    return f'''<!doctype html>
<html lang="{LANG}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{escape(title)}</title>
<meta name="description" content="{escape(desc)}">
{alternates(path(m, 'ru'), path(m, 'kk'))}
{''.join(jsonld(x) for x in ld)}
<meta name="theme-color" content="#121518">
<link rel="icon" type="image/png" href="/assets/icon.png">
<link rel="apple-touch-icon" href="/assets/icon.png">
<meta property="og:type" content="website">
<meta property="og:locale" content="{t('ru_RU', 'kk_KZ')}">
<meta property="og:title" content="{escape(head)}">
<meta property="og:description" content="{escape(desc)}">
<meta property="og:url" content="{url}">
<meta property="og:image" content="{SITE}/assets/og.jpg">
<meta name="twitter:card" content="summary_large_image">
<link rel="preload" href="/assets/fonts/fira-sans-extra-condensed-800-cyrillic.woff2" as="font" type="font/woff2" crossorigin>
{KK_FONT if LANG == "kk" else ""}<link rel="preload" href="/assets/fonts/fira-sans-400-cyrillic.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/site.css?v=9">
</head>
<body>
<!-- Сгенерировано tools/build_models.py. Правки вносите в скрипт. -->
<div id="top" class="page {{{{themeCls}}}} {{{{langCls}}}}" data-brand="{m['brand']}" data-model="{escape(m['model'])}">

  <header class="hd">
    <div class="wrap hd-in">
      <a href="{t('/', '/kk/')}" class="logo d" aria-label="{t('Standard, на главную', 'Standard, басты бетке')}">Standard<i aria-hidden="true"></i></a>
      <nav class="nav" id="nav" aria-label="{{{{a11y.nav}}}}">
        <a href="#detali-modeli">{t('Запчасти', 'Бөлшектер')}</a>
        <a href="{t('/', '/kk/')}#modeli">{t('Модели', 'Модельдер')}</a>
        <a href="{{{{oils}}}}">{t('Масла', 'Майлар')}</a>
        <a href="#voprosy">{t('Вопросы', 'Сұрақтар')}</a>
        <a href="#kontakty">{t('Контакты', 'Байланыс')}</a>
        <button type="button" class="nav-t">{{{{a11y.theme}}}}</button>
      </nav>
      <div class="tools">
        <div class="seg" role="group" aria-label="{{{{a11y.lang}}}}">
{lang_links(path(m, 'ru'), path(m, 'kk'))}
        </div>
        <button type="button" class="ico" aria-label="{{{{a11y.theme}}}}">
          <span class="sx" data-if="isDark"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"></path></svg></span>
          <span class="sx" data-if="isLight"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"></path></svg></span>
        </button>
        <a class="hd-tel m" href="tel:+77756107077">+7 775 610 70 77</a>
        <a class="btn btn-p hd-wa" href="{{{{waHello}}}}" target="_blank" rel="noopener" aria-label="WhatsApp">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20l1.3-4.2A8 8 0 1 1 8.4 19L4 20z"></path></svg>
          <span>WhatsApp</span>
        </a>
        <button type="button" class="ico menu" aria-expanded="false" aria-controls="nav" aria-label="{{{{a11y.menu}}}}">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
        </button>
      </div>
    </div>
  </header>

  <section class="hero">
    <div class="hero-bg" aria-hidden="true"></div>
    <div class="wrap hero-in">
      <div class="hero-l">
        <nav class="crumbs m" aria-label="Навигация"><a href="{t('/', '/kk/')}">{t('Главная', 'Басты бет')}</a><span aria-hidden="true">/</span><span aria-current="page">{escape(n)}</span></nav>
        <h1 class="mh d">{t(f'Запчасти {escape(n)} в&nbsp;Актау', escape(head))}<span class="sq" aria-hidden="true"></span></h1>
        <p class="aka m">{escape(m['aka'])}</p>
        <p class="lead">{escape(m['intro'])}</p>
        <div class="facts">
          <a class="fact" href="https://2gis.kz/aktau/firm/70000001050197102" target="_blank" rel="noopener"><span class="d">5.0</span><span>{t('оценка в 2ГИС', '2ГИС-тегі рейтинг')}</span></a>
          <div class="fact"><span class="d">09–18</span><span>{t('время работы', 'жұмыс уақыты')}</span></div>
          <div class="fact"><span class="d">VIN</span><span>{t('подбор по номеру кузова', 'шанақ нөмірі бойынша таңдау')}</span></div>
        </div>
      </div>

      <div class="tagw" id="podbor">
        <div class="tag {{{{vinCls}}}}">
          <div class="hole" aria-hidden="true"></div>
          <div class="tag-h m"><span>STANDARD / AKTAU</span><span>{{{{today}}}}</span></div>
          <h2 class="tag-t d">{t('Заявка на ' + escape(m['short']), escape(m['short']) + ' үшін өтінім')}</h2>
          <div class="fld">
            <span class="lab" id="lab-brand">Марка</span>
            <div class="bseg" role="group" aria-labelledby="lab-brand">
              <button type="button" class="{{{{toyotaCls}}}}" aria-pressed="{{{{isToyota}}}}">Toyota</button>
              <button type="button" class="{{{{lexusCls}}}}" aria-pressed="{{{{isLexus}}}}">Lexus</button>
            </div>
          </div>
          <div class="fld">
            <label for="f-model">{t('Модель и год', 'Модель және жылы')}</label>
            <input id="f-model" type="text" autocomplete="off" placeholder="{escape(m['gens'][-1][0])}, 2018" value="{{{{model}}}}">
          </div>
          <div class="fld vinf">
            <label for="f-vin">VIN-код</label>
            <input id="f-vin" class="vin" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="JTM•••••••••••••••" value="{{{{vin}}}}" aria-describedby="f-vin-hint">
            <div class="flap" aria-hidden="true"></div>
            <span class="okst d" aria-hidden="true">{t('Принято', 'Қабылданды')}</span>
            <div id="f-vin-hint" class="hint {{{{vinCls}}}}"><span>{{{{vinHint}}}}</span><span class="m">{{{{vinLen}}}}/17</span></div>
          </div>
          <div class="fld">
            <label for="f-part">{t('Какая деталь нужна', 'Қандай бөлшек керек')}</label>
            <input id="f-part" type="text" autocomplete="off" placeholder="{{{{ph.part}}}}" value="{{{{part}}}}">
          </div>
          <div class="fld">
            <span class="lab">{t('Сообщение', 'Хабарлама')}</span>
            <div class="msg m" aria-live="polite">{{{{msg}}}}</div>
          </div>
          <a class="btn btn-p" href="{{{{waHref}}}}" target="_blank" rel="noopener">{t('Отправить в WhatsApp', 'WhatsApp-қа жіберу')} {ARROW}</a>
          <p class="note">{t('Откроется WhatsApp с этим текстом. Отправляете вы сами, номер магазина: +7 775 610 70 77.', 'Осы мәтінмен WhatsApp ашылады. Хабарламаны өзіңіз жібересіз, дүкен нөмірі: +7 775 610 70 77.')}</p>
          <div class="bar" aria-hidden="true"></div>
        </div>
      </div>
    </div>
  </section>

  <section class="sec alt" id="pokoleniya">
    <div class="wrap">
      <div class="sh">
        <h2 class="h2 d">{t('Какие ' + escape(m['short']) + ' знаем', 'Біз білетін ' + escape(m['short']) + ' буындары')}</h2>
        <p>{t('Поколения и моторы, на которые подбираем детали. Не нашли свой год или двигатель — напишите, проверим по VIN.', 'Бөлшек таңдайтын буындар мен моторлар. Өз жылыңызды немесе моторыңызды таппасаңыз, жазыңыз, VIN бойынша тексереміз.')}</p>
      </div>
      <ul class="gens">
          {gen_cards(m)}
      </ul>
    </div>
  </section>

  <section class="sec" id="detali-modeli">
    <div class="wrap">
      <div class="sh">
        <h2 class="h2 d">{t('Детали на ' + escape(m['short']), escape(m['short']) + ' бөлшектері')}</h2>
        <p>{escape(m['often'])} {t('Нажмите на деталь, и в WhatsApp откроется запрос на ' + escape(n) + '.', 'Бөлшекті бассаңыз, WhatsApp-та ' + escape(n) + ' үшін сұрау ашылады.')}</p>
      </div>
      <div class="cat">
        {catalog(m)}
      </div>
    </div>
  </section>

  <section class="sec alt" id="voprosy">
    <div class="wrap faq">
      <h2 class="h2 d">{t('Вопросы про ' + escape(m['short']), escape(m['short']) + ' туралы сұрақтар')}</h2>
      <div class="faq-l">
        {faq_html}
      </div>
    </div>
  </section>

  <section class="sec" id="kontakty">
    <div class="wrap">
      <p class="addr d">{t('21 мкр, 2/1. Рынок Алем-Т, 1 этаж', '21 ш/а, 2/1. Алем-Т базары, 1-қабат')}</p>
      <div class="info">
        <div class="cell">
          <span class="k">{t('Время работы', 'Жұмыс уақыты')}</span>
          <span class="v m">09:00 – 18:00</span>
          <span class="status m"><span class="dot {{{{openCls}}}}" aria-hidden="true"></span><b>{{{{statusText}}}}</b></span>
        </div>
        <div class="cell">
          <span class="k">Телефон</span>
          <a class="v m" href="tel:+77756107077">+7 775 610 70 77</a>
          <a class="lnk" href="{{{{waHello}}}}" target="_blank" rel="noopener">{t('Написать в WhatsApp', 'WhatsApp-қа жазу')}</a>
        </div>
        <div class="cell">
          <span class="k">{t('Как доехать', 'Қалай жетуге болады')}</span>
          <span class="v">{t('Актау, 21-й микрорайон, 2/1', 'Ақтау, 21-шағын аудан, 2/1')}</span>
          <a class="lnk" href="https://2gis.kz/aktau/firm/70000001050197102" target="_blank" rel="noopener">{t('Открыть карту в 2ГИС', 'Картаны 2ГИС-те ашу')}</a>
        </div>
      </div>
      <div class="cta" style="margin-top: 40px">
        <a class="btn btn-p" href="#podbor">{t('Подобрать деталь на ' + escape(m['short']), escape(m['short']) + ' үшін бөлшек таңдау')} {ARROW}</a>
      </div>
    </div>
  </section>

  <section class="sec alt" id="drugie">
    <div class="wrap">
      <h2 class="h2 d">{t('Другие модели', 'Басқа модельдер')}</h2>
      <div class="mlist">
        {other_links(m)}
      </div>
    </div>
  </section>

  <footer class="ft">
    <div class="wrap ft-in">
      <span>{t('© 2026 Standard. Автозапчасти Toyota и Lexus, Актау.', '© 2026 Standard. Toyota мен Lexus қосалқы бөлшектері, Ақтау.')}</span>
      <span>{t('ИП Мамыров Д', 'ЖК Мамыров Д')} · <a href="/privacy/" style="color:inherit">{t('Политика конфиденциальности', 'Құпиялылық саясаты (орыс тілінде)')}</a></span>
      <span>{t('Toyota и Lexus — товарные знаки их правообладателей.', 'Toyota және Lexus — өз иелерінің тауар белгілері.')}</span>
    </div>
  </footer>

</div>
<script src="/app.js?v=9"></script>
</body>
</html>
'''


def lang_links(ru, kk):
    """Кнопки РУС и ҚАЗ: у каждого языка свой адрес, поэтому это ссылки."""
    on = ' class="on" aria-current="true"'
    return (f'          <a href="{ru}" hreflang="ru"{t(on, "")}>РУС</a>\n'
            f'          <a href="{kk}" hreflang="kk"{t("", on)}>ҚАЗ</a>')


def alternates(ru, kk):
    return (f'<link rel="canonical" href="{SITE}{t(ru, kk)}">\n'
            f'<link rel="alternate" hreflang="ru" href="{SITE}{ru}">\n'
            f'<link rel="alternate" hreflang="kk" href="{SITE}{kk}">\n'
            f'<link rel="alternate" hreflang="x-default" href="{SITE}{ru}">')


def titled(s):
    """Имя магазина дописываем, только если заголовок не обрежется в поиске."""
    return s + ' | Standard' if len(s) <= 54 else s


def only(html, drop):
    """Оставляет в исходнике главной один язык: вырезает элементы с lang="<drop>" вместе с содержимым."""
    while True:
        m = re.search(rf'<(\w+)\b[^>]*\slang="{drop}"[^>]*>', html)
        if not m:
            return re.sub(r'(<(?!html)\w+\b[^>]*?)\slang="(?:ru|kk)"', r'\1', html)
        depth = 1
        for x in re.finditer(rf'<(/?){m[1]}\b[^>]*>', html[m.end():]):
            depth += -1 if x[1] else 1
            if not depth:
                break
        assert not depth, f'не закрыт тег: {m[0]}'
        html = html[:m.start()] + html[m.end() + x.end():]


def home():
    title = t('Запчасти Toyota и Lexus в Актау: Камри, Прадо, Крузак', 'Ақтауда Toyota және Lexus қосалқы бөлшектері')
    desc = t('Магазин автозапчастей Toyota и Lexus в Актау: Камри, Прадо, Крузак, Хайлюкс, RAV4, Лексус 570, РХ, ЕС. '
             'Оригинал и аналоги, подбор по VIN в WhatsApp.',
             'Ақтаудағы Toyota және Lexus автобөлшектер дүкені: Камри, Прадо, Крузак, Хайлюкс, RAV4, Лексус 570. '
             'Түпнұсқа және аналог, WhatsApp-та VIN бойынша таңдау.')
    store = {
        '@context': 'https://schema.org', **STORE,
        'description': t('Запчасти для Toyota и Lexus в Актау: оригинал, аналоги и под заказ. Подбор по VIN.',
                         'Ақтауда Toyota және Lexus қосалқы бөлшектері: түпнұсқа, аналог және тапсырыспен. VIN бойынша таңдау.')}
    # По WebSite Google подписывает сайт в выдаче
    site = {'@context': 'https://schema.org', '@type': 'WebSite', '@id': SITE + '/#website', 'url': SITE + '/',
            'name': 'Standard', 'alternateName': ['Standard Актау', 'stdparts.kz'], 'inLanguage': ['ru', 'kk'],
            'publisher': {'@id': SITE + '/#store'}}
    head = f'''<title>{escape(titled(title))}</title>
<meta name="description" content="{escape(desc)}">
{alternates('/', '/kk/')}
{jsonld(store)}{jsonld(site)}
<meta property="og:locale" content="{t('ru_RU', 'kk_KZ')}">
<meta property="og:title" content="{escape(title)}">
<meta property="og:description" content="{t('Мы любим и знаем Toyota и Lexus. Подберём деталь по VIN и ответим в WhatsApp.', 'Toyota мен Lexus-ты жақсы көреміз әрі білеміз. Бөлшекті VIN бойынша таңдап, WhatsApp-та жауап береміз.')}">
<meta property="og:url" content="{SITE}{t('/', '/kk/')}">'''
    s = open(os.path.join(ROOT, 'tools', 'glavnaya.html')).read()
    for mark, text in [('<!-- head -->', head), ('<!-- lang -->', lang_links('/', '/kk/')), ('<!-- models -->', other_links())]:
        assert s.count(mark) == 1, f'в glavnaya.html нет метки {mark}'
        s = s.replace(mark, text)
    if LANG == 'kk':
        s = s.replace('<link rel="preload"', KK_FONT + '<link rel="preload"', 1)
    s = re.sub(r'<!-- Исходник главной.*?-->', '<!-- Собрано из tools/glavnaya.html. Правки вносите туда. -->', s)
    return only(s.replace('<html lang="ru">', f'<html lang="{LANG}">'), t('kk', 'ru'))


def lastmod(path):
    """Дата последнего изменения страницы: из git, а если файл ещё не закоммичен или изменён — сегодня."""
    rel = os.path.relpath(path, ROOT)
    run = lambda *a: subprocess.run(['git', '-C', ROOT, *a], capture_output=True, text=True)
    changed = run('status', '--porcelain', '--', rel).stdout.strip()
    date = run('log', '-1', '--format=%cs', '--', rel).stdout.strip()
    if changed or not date:
        return datetime.now(timezone(timedelta(hours=5))).date().isoformat()  # Актау, UTC+5
    return date


def main():
    global LANG
    assert [len(p) for _, p in PARTS] == [len(p) for _, p in PARTS_KK], 'списки деталей в PARTS и PARTS_KK разошлись'
    pages = []
    for LANG in ('ru', 'kk'):
        for url, make in [(t('/', '/kk/'), home)] + [(path(m), lambda m=m: page(local(m))) for m in MODELS]:
            f = os.path.join(ROOT, url.strip('/'), 'index.html')
            os.makedirs(os.path.dirname(f), exist_ok=True)
            with open(f, 'w') as out:
                out.write(make())
            pages.append((url, f))

    # Значения вместо {{…}} в HTML, чтобы бот видел настоящие ссылки и тексты без JS
    prerender.main()

    with open(os.path.join(ROOT, 'sitemap.xml'), 'w') as f:
        f.write('<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n')
        f.writelines(f'  <url><loc>{SITE}{u}</loc><lastmod>{lastmod(p)}</lastmod></url>\n' for u, p in pages)
        f.write('</urlset>\n')
    print(f'главная и {len(MODELS)} моделей на двух языках, sitemap: {len(pages)} адресов')


if __name__ == '__main__':
    main()
