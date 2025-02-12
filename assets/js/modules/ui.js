// UI Components Module
export class ShareUI {
    constructor(container, sharing) {
        this.container = container;
        this.sharing = sharing;
        this.init();
    }

    init() {
        this.renderShareButtons();
        this.attachEventListeners();
    }

    renderShareButtons() {
        const buttonsHtml = `
            <div class="share-buttons-container">
                <button class="bsa-share-btn bsa-twitter" title="Share on X">
                    <i data-feather="twitter"></i>
                </button>
                <button class="bsa-share-btn bsa-linkedin" title="Share on LinkedIn">
                    <i data-feather="linkedin"></i>
                </button>
                <button class="bsa-share-btn bsa-facebook" title="Share on Facebook">
                    <i data-feather="facebook"></i>
                </button>
            </div>
        `;
        
        this.container.innerHTML = buttonsHtml;
        
        // Initialize Feather icons if available
        if (window.feather) {
            feather.replace();
        }
    }

    attachEventListeners() {
        const buttons = this.container.querySelectorAll('.bsa-share-btn');
        
        buttons.forEach(button => {
            button.addEventListener('click', (e) => {
                const platform = this.getPlatformFromButton(e.currentTarget);
                this.handleShare(platform);
            });
        });
    }

    getPlatformFromButton(button) {
        if (button.classList.contains('bsa-twitter')) return 'twitter';
        if (button.classList.contains('bsa-linkedin')) return 'linkedin';
        if (button.classList.contains('bsa-facebook')) return 'facebook';
        return null;
    }

    handleShare(platform) {
        // Get current session data
        const session = this.getCurrentSession();
        if (!session) {
            alert('Please save your session before sharing.');
            return;
        }

        this.sharing.share(platform, session);
    }

    getCurrentSession() {
        // Implementation depends on how sessions are stored
        const title = document.querySelector('#bsa-title').value;
        const messages = Array.from(document.querySelectorAll('.bsa-message'))
            .map(el => ({
                type: el.classList.contains('bsa-message-user') ? 'user' : 'ai',
                content: el.textContent.replace('-A Response:', '').trim()
            }));

        if (!title || messages.length === 0) return null;

        return { title, messages };
    }
}