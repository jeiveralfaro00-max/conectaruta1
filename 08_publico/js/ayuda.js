// Centro de ayuda y asistente en vivo (Vertex AI)
// Requiere nodos con IDs: openGuide, openHelp, guideModal, guideClose, helpModal, helpClose, helpQuestion, helpSend, chatLog

(function() {
    document.addEventListener('DOMContentLoaded', () => {
        const openGuide = document.getElementById('openGuide');
        const openHelp = document.getElementById('openHelp');
        const guideModal = document.getElementById('guideModal');
        const guideClose = document.getElementById('guideClose');
        const helpModal = document.getElementById('helpModal');
        const helpClose = document.getElementById('helpClose');
        const questionEl = document.getElementById('helpQuestion');
        const chatLogEl = document.getElementById('chatLog');
        const sendBtn = document.getElementById('helpSend');
        const chatKey = 'cr_chat_log';
        let chat = [];

        // cargar historial desde localStorage
        try { chat = JSON.parse(localStorage.getItem(chatKey) || '[]'); } catch (e) { chat = []; }

        function saveChat() {
            try { localStorage.setItem(chatKey, JSON.stringify(chat)); } catch (e) {}
        }

        function renderChat() {
            if (!chatLogEl) return;
            chatLogEl.innerHTML = '';
            chat.forEach(msg => {
                const div = document.createElement('div');
                div.className = `chat-bubble ${msg.role === 'user' ? 'chat-user' : 'chat-bot'}`;
                div.textContent = msg.text;
                chatLogEl.appendChild(div);
            });
            chatLogEl.scrollTop = chatLogEl.scrollHeight;
        }
        renderChat();

        function openModal(modal) { if (modal) modal.classList.add('active'); }
        function closeModal(modal) { if (modal) modal.classList.remove('active'); }

        if (openGuide) openGuide.addEventListener('click', (e) => { e.preventDefault(); openModal(guideModal); });
        if (guideClose) guideClose.addEventListener('click', () => closeModal(guideModal));
        if (guideModal) guideModal.addEventListener('click', (e) => { if (e.target === guideModal) closeModal(guideModal); });

        if (openHelp) openHelp.addEventListener('click', (e) => { e.preventDefault(); openModal(helpModal); renderChat(); if (questionEl) questionEl.focus(); });
        if (helpClose) helpClose.addEventListener('click', () => closeModal(helpModal));
        if (helpModal) helpModal.addEventListener('click', (e) => { if (e.target === helpModal) closeModal(helpModal); });

        async function askHelp() {
            if (!questionEl || !chatLogEl) return;
            const pregunta = questionEl.value.trim();
            if (!pregunta) { return; }
            chat.push({ role: 'user', text: pregunta });
            chat.push({ role: 'model', text: 'Pensando...' });
            saveChat();
            renderChat();
            questionEl.value = '';

            try {
                const res = await fetch(`${window.location.origin}/conectaruta/04_api/ayuda/vertex.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ question: pregunta })
                });
                const data = await res.json();

                const answer =
                    data?.candidates?.[0]?.content?.parts?.[0]?.text ||
                    data?.error?.message ||
                    data?.error?.status ||
                    'No pude generar respuesta ahora.';

                chat[chat.length - 1].text = answer;
            } catch (err) {
                chat[chat.length - 1].text = 'Error al consultar el asistente (revisa consola/CORS).';
            }
            saveChat();
            renderChat();
        }

        if (sendBtn) sendBtn.addEventListener('click', askHelp);
        if (questionEl) questionEl.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                askHelp();
            }
        });
    });
})();
