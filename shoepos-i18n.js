/**
 * Shoe POS — language switcher (Urdu / English).
 */
(function (window) {
    'use strict';

    const STORAGE_KEY = 'shoepos_lang';

    function getShoeposLang() {
        const stored = localStorage.getItem(STORAGE_KEY);
        return stored === 'en' ? 'en' : 'ur';
    }

    function setShoeposLang(lang) {
        localStorage.setItem(STORAGE_KEY, lang === 'en' ? 'en' : 'ur');
    }

    function shoeposT(key, params) {
        const lang = getShoeposLang();
        const dict = window.SHOEPOS_I18N || {};
        let text = (dict[lang] && dict[lang][key]) || (dict.ur && dict.ur[key]) || key;
        if (params) {
            Object.keys(params).forEach(function (k) {
                text = text.split('{' + k + '}').join(String(params[k]));
            });
        }
        return text;
    }

    function applyShoeposLanguage(lang) {
        setShoeposLang(lang);
        document.documentElement.lang = lang === 'en' ? 'en' : 'ur';
        document.documentElement.dir = lang === 'en' ? 'ltr' : 'rtl';
        if (document.body) {
            document.body.dir = lang === 'en' ? 'ltr' : 'rtl';
        }

        document.querySelectorAll('[data-i18n]:not([data-i18n-dynamic])').forEach(function (el) {
            const key = el.getAttribute('data-i18n');
            if (!key) return;
            if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
                if (el.hasAttribute('data-i18n-placeholder')) {
                    el.placeholder = shoeposT(el.getAttribute('data-i18n-placeholder'));
                }
            } else if (el.tagName === 'OPTION') {
                el.textContent = shoeposT(key);
            } else {
                el.textContent = shoeposT(key);
            }
        });

        document.querySelectorAll('[data-i18n-placeholder]').forEach(function (el) {
            const key = el.getAttribute('data-i18n-placeholder');
            if (key) el.placeholder = shoeposT(key);
        });

        const selector = document.getElementById('lang-select-handler');
        if (selector) {
            selector.value = lang === 'en' ? 'en' : 'ur';
            selector.setAttribute('title', lang === 'en' ? 'Select language' : 'زبان منتخب کریں');
        }

        const toggle = document.getElementById('lang-toggle-handler');
        if (toggle) {
            toggle.textContent = shoeposT('lang_toggle');
            toggle.setAttribute('title', lang === 'en' ? 'Switch to Urdu' : 'Switch to English');
        }

        const badge = document.getElementById('billing-mode-badge');
        if (badge && window.shoeposGetBillingMode) {
            const mode = window.shoeposGetBillingMode();
            badge.textContent = mode === 'Wholesale' ? shoeposT('wholesale_mode') : shoeposT('retail_mode');
        }

        document.dispatchEvent(new CustomEvent('shoepos:langchange', { detail: { lang: lang } }));
    }

    function initShoeposLanguage() {
        applyShoeposLanguage(getShoeposLang());
        const selector = document.getElementById('lang-select-handler');
        if (selector) {
            selector.addEventListener('change', function () {
                applyShoeposLanguage(selector.value === 'en' ? 'en' : 'ur');
            });
        }

        const btn = document.getElementById('lang-toggle-handler');
        if (btn) {
            btn.addEventListener('click', function () {
                applyShoeposLanguage(getShoeposLang() === 'en' ? 'ur' : 'en');
            });
        }
    }

    window.getShoeposLang = getShoeposLang;
    window.setShoeposLang = setShoeposLang;
    window.shoeposT = shoeposT;
    window.applyShoeposLanguage = applyShoeposLanguage;
    window.initShoeposLanguage = initShoeposLanguage;
})(window);
