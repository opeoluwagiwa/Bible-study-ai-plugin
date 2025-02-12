// Session Management Module
export class SessionManager {
    constructor() {
        this.storageKey = 'bibleStudyAISessions';
    }

    generateId() {
        return 'bsa_' + Date.now().toString(36) + Math.random().toString(36).substr(2);
    }

    save(session) {
        const sessions = this.loadAll();
        const sessionId = session.id || this.generateId();
        
        const newSession = {
            ...session,
            id: sessionId,
            createdAt: new Date().toISOString()
        };

        sessions.unshift(newSession);
        localStorage.setItem(this.storageKey, JSON.stringify(sessions));
        
        return newSession;
    }

    loadAll() {
        const saved = localStorage.getItem(this.storageKey);
        return saved ? JSON.parse(saved) : [];
    }

    getById(id) {
        return this.loadAll().find(session => session.id === id);
    }
}