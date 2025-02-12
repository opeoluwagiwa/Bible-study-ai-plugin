jQuery(document).ready(function($) {
    const app = $('#bible-study-ai-root');
    if (!app.length) return;

    // Initialize UI elements
    const chatArea = $('#bsa-chat-area');
    const titleInput = $('#bsa-title');
    const sessionsList = $('#bsa-sessions-list');
    const shareButtons = $('#bsa-share-buttons');
    const messageInput = $('#bsa-input');

    // Track current session and changes
    let currentSessionId = null;
    let hasUnsavedChanges = false;
    let initialState = { title: '', messages: [] };

    // Load saved sessions from localStorage
    const loadSessions = () => {
        const saved = localStorage.getItem('bibleStudyAISessions');
        return saved ? JSON.parse(saved) : [];
    };

    // Save sessions to localStorage
    const saveSessions = (sessions) => {
        localStorage.setItem('bibleStudyAISessions', JSON.stringify(sessions));
    };

    // Generate unique session ID
    const generateSessionId = () => {
        return 'bsa_' + Date.now().toString(36) + Math.random().toString(36).substr(2);
    };

    // Format message content for display
    const formatMessageContent = (content) => {
        // Remove any existing formatting first
        content = content.replace(/<\/?[^>]+(>|$)/g, '');
        
        // Split into paragraphs and format each
        const paragraphs = content.split(/\n\s*\n/);
        return paragraphs
            .map(para => {
                // Handle line breaks within paragraphs
                para = para.replace(/\n/g, '<br>');
                // Handle multiple spaces
                para = para.replace(/\s{2,}/g, ' &nbsp;');
                // Add Bible Gateway links
                para = para.replace(/\(([\w\s]+\s\d+:\d+(?:-\d+)?)\)/g, (match, reference) => {
                    const encodedRef = encodeURIComponent(reference);
                    return `(<a href="https://www.biblegateway.com/passage/?search=${encodedRef}&version=NIV" class="bible-reference" target="_blank" rel="noopener noreferrer">${reference}</a>)`;
                });
                return `<p>${para}</p>`;
            })
            .join('');
    };

    // Add message to chat area
    const addMessageToChat = (content, type, preserveFormatting = false) => {
        const messageClass = type === 'user' ? 'bsa-message-user' : 
                           type === 'ai' ? 'bsa-message-ai' : 
                           'bsa-message-error';

        // Format the content appropriately
        const formattedContent = preserveFormatting ? content : formatMessageContent(content);

        const messageHtml = `
            <div class="bsa-message ${messageClass}">
                <div class="bsa-message-content">
                    ${formattedContent}
                </div>
                ${type === 'ai' ? `
                    <div class="bsa-message-actions">
                        <button class="bsa-action-btn bsa-feedback-btn" data-feedback="up" title="This was helpful">
                            <i class="fas fa-thumbs-up"></i>
                        </button>
                        <button class="bsa-action-btn bsa-feedback-btn" data-feedback="down" title="This wasn't helpful">
                            <i class="fas fa-thumbs-down"></i>
                        </button>
                        <button class="bsa-action-btn bsa-copy-btn" title="Copy response">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                ` : ''}
            </div>
        `;

        chatArea.append(messageHtml);
        chatArea.scrollTop(chatArea[0].scrollHeight);

        if (type === 'ai') {
            const newMessage = chatArea.children().last();
            attachMessageEventListeners(newMessage);
        }

        checkUnsavedChanges();
    };

    // Attach event listeners to message actions
    const attachMessageEventListeners = (messageElement) => {
        // Feedback buttons
        messageElement.find('.bsa-feedback-btn').on('click', function() {
            const button = $(this);
            const feedback = button.data('feedback');
            const content = button.closest('.bsa-message').find('.bsa-message-content').html();
            
            button.closest('.bsa-message-actions').find('.bsa-feedback-btn').removeClass('active');
            button.addClass('active');
            
            $.ajax({
                url: bibleStudyAI.ajaxurl,
                type: 'POST',
                data: {
                    action: 'bible_study_ai_feedback',
                    nonce: bibleStudyAI.nonce,
                    feedback,
                    content,
                    session_id: currentSessionId
                }
            });
        });

        // Copy button
        messageElement.find('.bsa-copy-btn').on('click', function() {
            const button = $(this);
            const messageContent = button.closest('.bsa-message').find('.bsa-message-content');
            
            // Create a temporary container to process the content
            const tempDiv = $('<div>').html(messageContent.html());
            
            // Process the content for copying
            const processedContent = formatContentForCopy(tempDiv);
            
            // Copy to clipboard
            navigator.clipboard.writeText(processedContent).then(() => {
                const icon = button.find('i');
                const originalClass = icon.attr('class');
                icon.attr('class', 'fas fa-check bsa-copy-success');
                setTimeout(() => icon.attr('class', originalClass), 2000);
                
                showToast('Content copied to clipboard');
            }).catch(() => {
                showToast('Failed to copy content');
            });
        });
    };

    // Format content for copying
    const formatContentForCopy = (container) => {
        // Remove any existing formatting classes
        container.find('*').removeAttr('class');
        
        // Process paragraphs
        const paragraphs = [];
        container.find('p').each(function() {
            const $p = $(this);
            
            // Convert <br> tags to newlines
            const text = $p.html()
                .replace(/<br\s*\/?>/gi, '\n')
                .replace(/&nbsp;/g, ' ');
            
            // Clean up any remaining HTML tags except links
            let cleanText = text.replace(/<(?!a\s|\/a>)[^>]+>/g, '');
            
            // Process Bible reference links
            cleanText = cleanText.replace(/<a[^>]*>([^<]+)<\/a>/g, '$1');
            
            // Add the cleaned paragraph text
            if (cleanText.trim()) {
                paragraphs.push(cleanText.trim());
            }
        });
        
        // Join paragraphs with double newlines
        return paragraphs.join('\n\n');
    };

    // Handle AI request
    const handleAIRequest = async (content) => {
        if (!content) return;

        try {
            addMessageToChat(content, 'user');
            messageInput.val('');

            const response = await $.ajax({
                url: bibleStudyAI.ajaxurl,
                type: 'POST',
                data: {
                    action: 'bible_study_ai_request',
                    nonce: bibleStudyAI.nonce,
                    prompt: content,
                    session_id: currentSessionId
                }
            });

            if (response.success && response.data) {
                if (response.data.response) {
                    addMessageToChat(response.data.response, 'ai');
                } else if (response.data.error) {
                    addMessageToChat('Error: ' + response.data.error, 'error');
                }
            } else {
                addMessageToChat('Error: Unable to get AI response', 'error');
            }
        } catch (error) {
            console.error('AI Request Error:', error);
            let errorMessage = 'Error making AI request. Please try again.';
            if (error.responseJSON?.data?.error) {
                errorMessage = error.responseJSON.data.error;
            }
            addMessageToChat('Error: ' + errorMessage, 'error');
        }
    };

    // Show toast notification
    const showToast = (message, duration = 3000) => {
        $('.bsa-toast').remove();
        
        const toast = $(`<div class="bsa-toast">${message}</div>`);
        $('body').append(toast);
        
        toast[0].offsetHeight;
        toast.addClass('show');
        
        setTimeout(() => {
            toast.removeClass('show');
            setTimeout(() => toast.remove(), 300);
        }, duration);
    };

    // Save current session
    const saveCurrentSession = () => {
        const title = titleInput.val().trim();
        const messages = [];
        
        chatArea.find('.bsa-message').each(function() {
            const type = $(this).hasClass('bsa-message-user') ? 'user' : 
                        $(this).hasClass('bsa-message-ai') ? 'ai' : 'error';
            const content = $(this).find('.bsa-message-content').html();
            if (type !== 'error') {
                messages.push({ type, content });
            }
        });

        if (!title || messages.length === 0) {
            alert('Please provide a title and have some conversation content.');
            return false;
        }

        const sessions = loadSessions();
        currentSessionId = currentSessionId || generateSessionId();
        
        const sessionData = {
            id: currentSessionId,
            title,
            messages,
            createdAt: new Date().toISOString()
        };

        const existingIndex = sessions.findIndex(s => s.id === currentSessionId);
        if (existingIndex >= 0) {
            sessions[existingIndex] = sessionData;
        } else {
            sessions.unshift(sessionData);
        }

        saveSessions(sessions);
        renderSessions();
        shareButtons.removeClass('bsa-hidden').data('session-id', currentSessionId);
        updateInitialState();
        
        showToast('Session saved successfully');
        return true;
    };

    // Load session
    const loadSession = (session) => {
        if (hasUnsavedChanges && !confirm('You have unsaved changes. Are you sure you want to load another session?')) {
            return;
        }

        titleInput.val(session.title);
        chatArea.empty();
        currentSessionId = session.id;
        
        session.messages.forEach(msg => {
            // Pass the formatted content directly
            addMessageToChat(msg.content, msg.type, true);
        });
        
        shareButtons.removeClass('bsa-hidden').data('session-id', session.id);
        updateInitialState();
    };

    // Check for unsaved changes
    const checkUnsavedChanges = () => {
        const currentTitle = titleInput.val();
        const currentMessages = [];
        
        chatArea.find('.bsa-message').each(function() {
            const type = $(this).hasClass('bsa-message-user') ? 'user' : 'ai';
            const content = $(this).find('.bsa-message-content').html();
            currentMessages.push({ type, content });
        });

        const titleChanged = currentTitle !== initialState.title;
        const messagesChanged = currentMessages.length !== initialState.messages.length ||
            JSON.stringify(currentMessages) !== JSON.stringify(initialState.messages);

        hasUnsavedChanges = titleChanged || messagesChanged;
        return hasUnsavedChanges;
    };

    // Update initial state
    const updateInitialState = () => {
        initialState.title = titleInput.val();
        initialState.messages = [];
        
        chatArea.find('.bsa-message').each(function() {
            const type = $(this).hasClass('bsa-message-user') ? 'user' : 'ai';
            const content = $(this).find('.bsa-message-content').html();
            initialState.messages.push({ type, content });
        });

        hasUnsavedChanges = false;
    };

    // Clear session
    const clearSession = () => {
        if (hasUnsavedChanges && !confirm('You have unsaved changes. Are you sure you want to start a new session?')) {
            return;
        }
        titleInput.val('');
        chatArea.empty();
        messageInput.val('');
        shareButtons.addClass('bsa-hidden').removeData('session-id');
        currentSessionId = null;
        updateInitialState();
    };

    // Event Handlers
    $('#bsa-save-session').on('click', saveCurrentSession);

    $('#bsa-send').on('click', function() {
        const content = messageInput.val().trim();
        if (content) {
            currentSessionId = currentSessionId || generateSessionId();
            handleAIRequest(content);
        }
    });

    messageInput.on('keypress', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            $('#bsa-send').click();
        }
    });

    $('#bsa-new-session').on('click', clearSession);

    titleInput.on('input', checkUnsavedChanges);

    $(window).on('beforeunload', function(e) {
        if (hasUnsavedChanges) {
            const message = 'You have unsaved changes. Are you sure you want to leave?';
            e.returnValue = message;
            return message;
        }
    });

    // Render sessions list
    const renderSessions = () => {
        const sessions = loadSessions();
        sessionsList.empty();

        sessions.forEach(session => {
            const sessionEl = $(`
                <div class="bsa-session-item">
                    <div class="bsa-session-content" data-id="${session.id}">
                        <h3 class="bsa-session-title">${session.title}</h3>
                        <p class="bsa-session-date">${new Date(session.createdAt).toLocaleDateString()}</p>
                    </div>
                    <div class="bsa-session-actions">
                        <button class="bsa-delete-session" title="Delete Session" data-id="${session.id}">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </div>
            `);

            sessionEl.find('.bsa-session-content').on('click', function() {
                loadSession(session);
            });

            sessionEl.find('.bsa-delete-session').on('click', function(e) {
                e.stopPropagation();
                deleteSession(session.id);
            });

            sessionsList.append(sessionEl);
        });
    };

    // Delete session
    const deleteSession = (sessionId) => {
        if (!confirm('Are you sure you want to delete this session?')) return;

        const sessions = loadSessions();
        saveSessions(sessions.filter(s => s.id !== sessionId));
        renderSessions();

        if (currentSessionId === sessionId) {
            clearSession();
        }
    };

    // Initialize
    const urlParams = new URLSearchParams(window.location.search);
    const sessionId = urlParams.get('session');
    if (sessionId) {
        const session = loadSessions().find(s => s.id === sessionId);
        if (session) {
            loadSession(session);
        }
    }

    renderSessions();
    updateInitialState();
});