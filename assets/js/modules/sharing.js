// Social Media Sharing Module
export class SocialSharing {
    constructor(baseUrl) {
        this.baseUrl = baseUrl;
    }

    buildShareUrl(sessionId) {
        return `${this.baseUrl}${sessionId}`;
    }

    share(platform, session) {
        const shareUrl = this.buildShareUrl(session.id);
        const shareText = this.formatShareText(session);
        const shareWindow = this.getShareWindow(platform, shareUrl, shareText);
        
        window.open(shareWindow, '_blank', 'width=600,height=400');
    }

    formatShareText(session) {
        const title = session.title;
        const preview = this.getPreview(session.messages);
        return encodeURIComponent(`📖 ${title}\n\n${preview}`);
    }

    getPreview(messages) {
        const preview = messages.slice(0, 2)
            .map(msg => msg.content.replace('-A Response:', '').trim())
            .join('\n');
        return preview.length > 200 ? preview.substring(0, 197) + '...' : preview;
    }

    getShareWindow(platform, url, text) {
        const urls = {
            twitter: `https://twitter.com/intent/tweet?text=${text}&url=${url}&hashtags=BibleStudy,Faith`,
            linkedin: `https://www.linkedin.com/sharing/share-offsite/?url=${url}&summary=${text}`,
            facebook: `https://www.facebook.com/sharer/sharer.php?u=${url}&quote=${text}`
        };
        return urls[platform];
    }
}