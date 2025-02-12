export class SessionViewer {
    constructor(container, sessionId) {
        this.container = container;
        this.sessionId = sessionId;
        this.init();
    }

    async init() {
        try {
            const session = await this.loadSession();
            if (session) {
                this.renderSession(session);
            } else {
                this.showError();
            }
        } catch (error) {
            console.error('Error loading session:', error);
            this.showError();
        }
    }

    loadSession() {
        // For now, we're using localStorage, but this could be extended to use an API
        const sessions = JSON.parse(localStorage.getItem('bibleStudyAISessions') || '[]');
        return sessions.find(s => s.id === this.sessionId);
    }

    renderSession(session) {
        const titleEl = this.container.querySelector('#session-title');
        const contentEl = this.container.querySelector('#session-content');

        titleEl.textContent = session.title;
        
        session.messages.forEach(msg => {
            const messageEl = document.createElement('div');
            messageEl.className = `bsa-message ${msg.type === 'user' ? 'bsa-message-user' : 'bsa-message-ai'}`;
            messageEl.textContent = msg.content;
            contentEl.appendChild(messageEl);
        });
    }

    showError() {
        const titleEl = this.container.querySelector('#session-title');
        const contentEl = this.container.querySelector('#session-content');

        titleEl.textContent = 'Session Not Found';
        contentEl.innerHTML = `
            <div class="bsa-text-center bsa-text-gray-500 bsa-py-8">
                This session may have expired or been deleted.
            </div>
        `;
    }
}