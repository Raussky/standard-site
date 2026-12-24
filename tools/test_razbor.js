// Проверка assets/razbor.js: node tools/test_razbor.js
const same = require('assert').deepStrictEqual, razbor = require('../assets/razbor.js');
const B = ['Toyota', 'Castrol', 'Liqui Moly', 'Лукойл'], t = (s, want) => same(razbor(s, B), want, s);
t('Castrol Edge 5W-30 4 л 12 500', { grade: '5W-30', vol: '4', price: '12 500', brand: 'Castrol', line: 'Edge' });
t('toyota 0w20 4л 12500тг оригинал 08880-83264', { orig: '1', grade: '0W-20', vol: '4', sku: '08880-83264', price: '12 500', brand: 'Toyota' });
t('Масло моторное liqui moly Top Tec 4200 5W-30 5л', { grade: '5W-30', vol: '5', brand: 'Liqui Moly', line: 'Top Tec 4200' });
t('Motul 8100 X-cess 5w-40 12500 4л', { grade: '5W-40', vol: '4', price: '12 500', brand: 'Motul', line: '8100 X-cess' });
t('Лукойл Люкс 10в40 1 литр 2 900 ₸ аналог API SN, ACEA A3/B4', { orig: '0', grade: '10W-40', vol: '1', spec: 'API SN, ACEA A3/B4', price: '2 900', brand: 'Лукойл', line: 'Люкс' });
t('Тормозная жидкость TRW DOT 5.1 0,5 л', { grade: 'DOT 5.1', vol: '0,5', brand: 'TRW' });
t('ate dot4 500 мл 3200', { grade: 'DOT 4', vol: '0,5', price: '3 200', brand: 'Ate' });
t('  ', {});
t('zic', { brand: 'Zic' });
console.log('ok');
