import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';
import en from './locales/en.json';
import am from './locales/am.json';
import om from './locales/om.json';

const savedLang = typeof window !== 'undefined' ? window.localStorage.getItem('smis_locale') : null;

i18n.use(initReactI18next).init({
  resources: {
    en: { translation: en },
    am: { translation: am },
    om: { translation: om },
  },
  lng: savedLang && ['en', 'am', 'om'].includes(savedLang) ? savedLang : 'en',
  fallbackLng: 'en',
  interpolation: {
    escapeValue: false,
  },
});

export function setAppLanguage(locale) {
  const next = ['en', 'am', 'om'].includes(locale) ? locale : 'en';
  if (typeof window !== 'undefined') {
    window.localStorage.setItem('smis_locale', next);
  }
  return i18n.changeLanguage(next);
}

export default i18n;
