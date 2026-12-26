/**
 * Shared Ethiopian <-> Gregorian calendar conversion utility.
 * Uses Julian Day Number (JDN) arithmetic with Ethiopian epoch 1723856
 * (1 Meskerem 1 E.C. = 29 August 8 CE Julian).
 * Covered by unit tests against verified reference dates.
 */

export const ETHIOPIAN_EPOCH = 1723856;

export const ETHIOPIAN_MONTHS = {
  en: [
    'Meskerem', 'Tikimt', 'Hidar', 'Tahsas', 'Tir', 'Yekatit',
    'Megabit', 'Miazia', 'Ginbot', 'Sene', 'Hamle', 'Nehase', 'Pagume',
  ],
  am: [
    'መስከረም', 'ጥቅምት', 'ኅዳር', 'ታኅሣሥ', 'ጥር', 'የካቲት',
    'መጋቢት', 'ሚያዝያ', 'ግንቦት', 'ሰኔ', 'ሐምሌ', 'ነሐሴ', 'ጳጉሜ',
  ],
  om: [
    'Fulbaana', 'Onkoloolessa', 'Sadaasa', 'Muddee', 'Amajjii', 'Guraandhala',
    'Bitootessa', 'Ebla', 'Caamsaa', 'Waxabajjii', 'Adoolessa', 'Hagayya', 'Qaammee',
  ],
};

function floorDiv(a, b) {
  return Math.floor(a / b);
}

export function isEthiopianLeapYear(ethYear) {
  return ((ethYear % 4) + 4) % 4 === 3;
}

export function gregorianToJdn(year, month, day) {
  const a = floorDiv(14 - month, 12);
  const y = year + 4800 - a;
  const m = month + 12 * a - 3;
  return (
    day
    + floorDiv(153 * m + 2, 5)
    + 365 * y
    + floorDiv(y, 4)
    - floorDiv(y, 100)
    + floorDiv(y, 400)
    - 32045
  );
}

export function jdnToGregorian(jdn) {
  const a = jdn + 32044;
  const b = floorDiv(4 * a + 3, 146097);
  const c = a - floorDiv(146097 * b, 4);
  const d = floorDiv(4 * c + 3, 1461);
  const e = c - floorDiv(1461 * d, 4);
  const m = floorDiv(5 * e + 2, 153);
  const day = e - floorDiv(153 * m + 2, 5) + 1;
  const month = m + 3 - 12 * floorDiv(m, 10);
  const year = 100 * b + d - 4800 + floorDiv(m, 10);
  return { year, month, day };
}

export function ethiopianToJdn(year, month, day) {
  if (month < 1 || month > 13) {
    throw new RangeError(`Ethiopian month must be between 1 and 13, got ${month}`);
  }
  const maxDay = month === 13 ? (isEthiopianLeapYear(year) ? 6 : 5) : 30;
  if (day < 1 || day > maxDay) {
    throw new RangeError(`Ethiopian day must be between 1 and ${maxDay} for ${year}-${month}, got ${day}`);
  }
  return ETHIOPIAN_EPOCH + 365 * year + floorDiv(year, 4) + 30 * (month - 1) + (day - 1);
}

export function jdnToEthiopian(jdn) {
  const r = (jdn - ETHIOPIAN_EPOCH) % 1461;
  const modR = r < 0 ? r + 1461 : r;
  const n = (modR % 365) + 365 * floorDiv(modR, 1460);
  const year = 4 * floorDiv(jdn - ETHIOPIAN_EPOCH, 1461) + floorDiv(modR, 365) - floorDiv(modR, 1460);
  const month = floorDiv(n, 30) + 1;
  const day = (n % 30) + 1;
  return { year, month, day };
}

export function gregorianToEthiopian(year, month, day) {
  return jdnToEthiopian(gregorianToJdn(year, month, day));
}

export function ethiopianToGregorian(year, month, day) {
  return jdnToGregorian(ethiopianToJdn(year, month, day));
}

export function getEthiopianMonthName(month, locale = 'en') {
  const lang = ETHIOPIAN_MONTHS[locale] ? locale : 'en';
  return ETHIOPIAN_MONTHS[lang][month - 1] || '';
}

export function formatEthiopianDate(isoDate, locale = 'en') {
  if (!isoDate) return '';
  const [y, m, d] = String(isoDate).slice(0, 10).split('-').map(Number);
  if (!y || !m || !d) return '';
  const eth = gregorianToEthiopian(y, m, d);
  const monthName = getEthiopianMonthName(eth.month, locale);
  const era = locale === 'am' ? 'ዓ.ም.' : locale === 'om' ? 'Bara Eth.' : 'E.C.';
  return `${monthName} ${eth.day}, ${eth.year} ${era}`;
}

export function currentEthiopianDate(locale = 'en') {
  const now = new Date();
  const iso = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
  return formatEthiopianDate(iso, locale);
}

export function formatDualDate(isoDate, locale = 'en') {
  if (!isoDate) return '';
  const greg = String(isoDate).slice(0, 10);
  const eth = formatEthiopianDate(greg, locale);
  return `${greg} (${eth})`;
}
