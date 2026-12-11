const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

const initializeVoiceButton = (button) => {
    if (button.dataset.voiceInitialized === '1') return;

    const target = document.querySelector(button.dataset.voiceTarget);
    if (!target) return;

    button.dataset.voiceInitialized = '1';

    if (!SpeechRecognition) {
        button.disabled = true;
        button.title = 'આ બ્રાઉઝરમાં અવાજ દ્વારા લખવાની સુવિધા ઉપલબ્ધ નથી';
        return;
    }

    button.addEventListener('click', () => {
        const languageSelect = button.dataset.voiceLanguageSelect
            ? document.querySelector(button.dataset.voiceLanguageSelect)
            : null;
        const recognition = new SpeechRecognition();
        recognition.lang = languageSelect?.value || button.dataset.voiceLang || 'en-IN';
        recognition.interimResults = true;
        recognition.continuous = false;

        button.classList.add('is-listening');
        button.setAttribute('aria-pressed', 'true');
        button.title = 'સાંભળી રહ્યા છીએ…';

        recognition.onresult = (event) => {
            const transcript = Array.from(event.results)
                .map((result) => result[0].transcript)
                .join(' ')
                .trim();
            target.value = transcript;
            target.dispatchEvent(new Event('input', { bubbles: true }));
            target.dispatchEvent(new Event('change', { bubbles: true }));
            target.dispatchEvent(new CustomEvent('voice:result', { bubbles: true, detail: { transcript } }));
        };

        recognition.onerror = () => {
            button.title = 'અવાજ ઓળખી શકાયો નથી. ફરી પ્રયાસ કરો.';
        };

        recognition.onend = () => {
            button.classList.remove('is-listening');
            button.setAttribute('aria-pressed', 'false');
            if (button.title === 'સાંભળી રહ્યા છીએ…') button.title = 'બોલીને લખો';
            target.focus();
        };

        recognition.start();
    });
};

document.querySelectorAll('[data-voice-input]').forEach(initializeVoiceButton);

new MutationObserver((mutations) => {
    mutations.forEach((mutation) => mutation.addedNodes.forEach((node) => {
        if (!(node instanceof Element)) return;
        if (node.matches('[data-voice-input]')) initializeVoiceButton(node);
        node.querySelectorAll('[data-voice-input]').forEach(initializeVoiceButton);
    }));
}).observe(document.body, { childList: true, subtree: true });
