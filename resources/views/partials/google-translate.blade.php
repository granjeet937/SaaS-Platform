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
    function setTranslateCookie(lang) {
        const host = window.location.hostname;
        const cookieNames = [
            `googtrans=; path=/; max-age=0`,
            `googtrans=; path=/; domain=${host}; max-age=0`,
            `googtrans=; path=/; domain=.${host}; max-age=0`
        ];
        cookieNames.forEach(cookie => { document.cookie = cookie; });

        const targetLang = lang === 'hi' ? 'hi' : 'en';
        document.cookie = `googtrans=/en/${targetLang}; path=/; max-age=31536000; SameSite=Lax`;

        // Parent domains are required for Google Translate when the app runs on a subdomain.
        const parts = host.split('.');
        if (parts.length >= 2) {
            document.cookie = `googtrans=/en/${targetLang}; path=/; domain=.${parts.slice(-2).join('.')}; max-age=31536000; SameSite=Lax`;
        }
    }

    function updateLangButtons(lang) {
        // Segmented pill buttons (EN / हिंदी) ke liye
        document.querySelectorAll('.lang-switch-btn').forEach(btn => {
            const isActive = btn.dataset.lang === lang;
            btn.classList.toggle('btn-primary', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('shadow-sm', isActive);
            btn.classList.toggle('text-secondary', !isActive);
        });

        // Single toggle button (#langSingleLabel) ke liye
        const label = document.getElementById('langSingleLabel');
        if (label) {
            label.textContent = lang === 'en' ? 'हिंदी' : 'EN';
            label.classList.add('notranslate');
        }
    }

    function toggleLanguage() {
        const current = localStorage.getItem('lmsp_lang') || 'en';
        const next = current === 'en' ? 'hi' : 'en';
        changeLanguage(next);
    }

    function changeLanguage(lang) {
        localStorage.setItem('lmsp_lang', lang);
        setTranslateCookie(lang);
        updateLangButtons(lang);
        window.location.reload();
    }

    function googleTranslateElementInit() {
        const savedLang = localStorage.getItem('lmsp_lang') || 'en';
        setTranslateCookie(savedLang);

        new google.translate.TranslateElement({
            pageLanguage: 'en',
            includedLanguages: 'en,hi',
            autoDisplay: false
        }, 'google_translate_element');

        updateLangButtons(savedLang);

        let attempts = 0;
        const applySavedLanguage = window.setInterval(() => {
            const select = document.querySelector('.goog-te-combo');
            if (select) {
                select.value = savedLang === 'hi' ? 'hi' : 'en';
                select.dispatchEvent(new Event('change'));
            }

            attempts += 1;
            if (attempts >= 20) {
                window.clearInterval(applySavedLanguage);
            }
        }, 100);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const savedLang = localStorage.getItem('lmsp_lang') || 'en';
        setTranslateCookie(savedLang);
        updateLangButtons(savedLang);
    });
</script>
<script src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
