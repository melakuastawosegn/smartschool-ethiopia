import test from 'node:test';
import assert from 'node:assert/strict';
import {
  gregorianToEthiopian,
  ethiopianToGregorian,
  isEthiopianLeapYear,
  getEthiopianMonthName,
  formatEthiopianDate,
} from './ethiopianCalendar.js';

const VERIFIED_DATES = [
  { greg: [2023, 9, 11], eth: [2015, 13, 6], label: 'Pagume 6 leap day 2015 E.C.' },
  { greg: [2023, 9, 12], eth: [2016, 1, 1], label: 'Enkutatash 2016 E.C. (Gregorian 2024 leap)' },
  { greg: [2024, 9, 11], eth: [2017, 1, 1], label: 'Enkutatash 2017 E.C.' },
  { greg: [2025, 1, 7], eth: [2017, 4, 29], label: 'Genna 2017 E.C.' },
  { greg: [2025, 1, 19], eth: [2017, 5, 11], label: 'Timket 2017 E.C.' },
  { greg: [2026, 9, 11], eth: [2019, 1, 1], label: 'Enkutatash 2019 E.C.' },
  { greg: [2026, 9, 27], eth: [2019, 1, 17], label: 'Meskel 2019 E.C.' },
  { greg: [2027, 1, 7], eth: [2019, 4, 29], label: 'Genna 2019 E.C.' },
  { greg: [2027, 1, 19], eth: [2019, 5, 11], label: 'Timket 2019 E.C.' },
];

test('gregorianToEthiopian matches verified reference dates', () => {
  for (const { greg, eth, label } of VERIFIED_DATES) {
    const actual = gregorianToEthiopian(greg[0], greg[1], greg[2]);
    assert.deepEqual(actual, { year: eth[0], month: eth[1], day: eth[2] }, label);
  }
});

test('ethiopianToGregorian round-trips verified reference dates', () => {
  for (const { greg, eth, label } of VERIFIED_DATES) {
    const actual = ethiopianToGregorian(eth[0], eth[1], eth[2]);
    assert.deepEqual(actual, { year: greg[0], month: greg[1], day: greg[2] }, label);
  }
});

test('isEthiopianLeapYear identifies leap years accurately', () => {
  assert.equal(isEthiopianLeapYear(2015), true);
  assert.equal(isEthiopianLeapYear(2019), true);
  assert.equal(isEthiopianLeapYear(2016), false);
  assert.equal(isEthiopianLeapYear(2017), false);
  assert.equal(isEthiopianLeapYear(2018), false);
});

test('invalid Pagume 6 on non-leap year throws RangeError', () => {
  assert.throws(() => ethiopianToGregorian(2018, 13, 6), RangeError);
});

test('localized Ethiopian month names and date formatting work for en, am, om', () => {
  assert.equal(getEthiopianMonthName(1, 'en'), 'Meskerem');
  assert.equal(getEthiopianMonthName(1, 'am'), 'መስከረም');
  assert.equal(getEthiopianMonthName(1, 'om'), 'Fulbaana');
  assert.equal(formatEthiopianDate('2026-09-11', 'en'), 'Meskerem 1, 2019 E.C.');
  assert.equal(formatEthiopianDate('2026-09-11', 'am'), 'መስከረም 1, 2019 ዓ.ም.');
  assert.equal(formatEthiopianDate('2026-09-11', 'om'), 'Fulbaana 1, 2019 Bara Eth.');
});

test('Gregorian -> Ethiopian -> Gregorian round-trips every day from 2022-01-01 to 2027-12-31', () => {
  // Covers Ethiopian leap years 2015 E.C. (ends 2023-09-11) & 2019 E.C. (ends 2027-09-11),
  // Gregorian leap day 2024-02-29, and every month/year boundary.
  const start = Date.UTC(2022, 0, 1);
  const end = Date.UTC(2027, 11, 31);
  let checked = 0;

  for (let ms = start; ms <= end; ms += 86400000) {
    const dt = new Date(ms);
    const gy = dt.getUTCFullYear();
    const gm = dt.getUTCMonth() + 1;
    const gd = dt.getUTCDate();

    const eth = gregorianToEthiopian(gy, gm, gd);
    const roundTrip = ethiopianToGregorian(eth.year, eth.month, eth.day);
    assert.deepEqual(
      roundTrip,
      { year: gy, month: gm, day: gd },
      `Round-trip failed for ${gy}-${gm}-${gd} via ${eth.year}-${eth.month}-${eth.day}`
    );
    checked += 1;
  }

  assert.equal(checked, 2191);
});

test('explicit boundary checks for 2015 E.C. and 2016 E.C. transition', () => {
  assert.deepEqual(gregorianToEthiopian(2022, 9, 11), { year: 2015, month: 1, day: 1 });
  assert.deepEqual(gregorianToEthiopian(2023, 9, 11), { year: 2015, month: 13, day: 6 });
  assert.deepEqual(gregorianToEthiopian(2023, 9, 12), { year: 2016, month: 1, day: 1 });
  assert.deepEqual(gregorianToEthiopian(2024, 9, 10), { year: 2016, month: 13, day: 5 });
  assert.deepEqual(gregorianToEthiopian(2024, 9, 11), { year: 2017, month: 1, day: 1 });
});
