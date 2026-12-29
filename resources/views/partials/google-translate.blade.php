<div id="google_translate_element" style="display:none;"></div>

<style>
    /* Google ka top banner bar hide karne ke liye */
    .goog-te-banner-frame.skiptranslate,
    iframe.goog-te-banner-frame,
    .VIpgJd-ZVi9od-ORHb-OEVmcd,
    .VIpgJd-ZVi9od-l4eHX-hSRGPd {
        display: none !important;
        visibility: hidden !important;
    }

    body {
        top: 0px !important;
    }

    /* "Original text / Rate this translation" hover popup hide karne ke liye */
    #goog-gt-tt,
    .goog-gt-tt,
    .goog-tooltip,
    .goog-tooltip:hover,
    .VIpgJd-yAWNEb-L7lbkb,
    .VIpgJd-ZVi9od-aZ2wEe-wOHMyf {
        display: none !important;
        visibility: hidden !important;
        opacity: 0 !important;
        pointer-events: none !important;
    }

    /* Hover karne par peela/blue highlight hatane ke liye */
    .goog-text-highlight,
    font {
        background-color: transparent !important;
        box-shadow: none !important;
        border: none !important;
    }
</style>

<script>
    function toggleLanguage() {
        const current = localStorage.getItem('lmsp_lang') || 'en';
        const next = current === 'en' ? 'hi' : 'en';
        changeLanguage(next);
        const label = document.getElementById('langSingleLabel');
        if (label) label.textContent = next === 'en' ? 'हिंदी' : 'EN';
    }
    function setTranslateCookie(lang) {
        const value = lang === 'hi' ? '/en/hi' : '/en/en';
        document.cookie = `googtrans=${value}; path=/; max-age=31536000; SameSite=Lax`;
        document.cookie =
            `googtrans=${value}; path=/; domain=.${window.location.hostname}; max-age=31536000; SameSite=Lax`;
    }
    function updateLangButtons(lang) {
        document.querySelectorAll('.lang-switch-btn').forEach(btn => {
            const isActive = btn.dataset.lang === lang;
            btn.classList.toggle('btn-primary', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('btn-outline-primary', !isActive);
        });
    }

    function changeLanguage(lang) {
        localStorage.setItem('lmsp_lang', lang);
        setTranslateCookie(lang);
        updateLangButtons(lang);

        const select = document.querySelector('.goog-te-combo');
        if (select) {
            select.value = lang;
            select.dispatchEvent(new Event('change'));
        } else {
            window.location.reload();
        }
    }

    function googleTranslateElementInit() {
        new google.translate.TranslateElement({
            pageLanguage: 'en',
            includedLanguages: 'en,hi',
            autoDisplay: false
        }, 'google_translate_element');

        const savedLang = localStorage.getItem('lmsp_lang') || 'en';
        updateLangButtons(savedLang);

        if (savedLang === 'hi') {
            let tries = 0;
            const timer = setInterval(() => {
                const select = document.querySelector('.goog-te-combo');
                if (select) {
                    if (select.value !== 'hi') {
                        select.value = 'hi';
                        select.dispatchEvent(new Event('change'));
                    }
                    clearInterval(timer);
                }
                if (++tries > 20) clearInterval(timer);
            }, 250);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const savedLang = localStorage.getItem('lmsp_lang') || 'en';
        setTranslateCookie(savedLang);
        updateLangButtons(savedLang);
    });
</script>
<script src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
