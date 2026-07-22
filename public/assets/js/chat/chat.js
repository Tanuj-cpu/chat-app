document.addEventListener('DOMContentLoaded', () => {
    const wrapper = document.getElementById('chatWrapper');
    const conversationList = document.getElementById('conversationList');
    const backBtn = document.getElementById('chatBackBtn');
    const searchInput = document.getElementById('conversationSearch');
    const eligibleUsersList = document.getElementById('eligibleUsersList');
    const newChatModalEl = document.getElementById('newChatModal');

    let activeChannel = null;
    let activeConversationId = null;
    let activeRecipientId = null;
    const onlineUserIds = new Set();
    let typingTimer = null;
    let isTyping = false;
    let readTimeout = null;

    // Get current user ID from meta tag
    const userIdMeta = document.querySelector('meta[name="user-id"]');
    const currentUserId = userIdMeta ? parseInt(userIdMeta.content) : null;

    const isMobile = () => window.matchMedia('(max-width: 767.98px)').matches;

    /* ---------- Mobile: show chat window / back to list ---------- */
    const openConversationOnMobile = () => {
        if (isMobile() && wrapper) {
            wrapper.classList.add('chat-mobile-active');
        }
    };

    const closeConversationOnMobile = () => {
        if (wrapper) {
            wrapper.classList.remove('chat-mobile-active');
        }
    };

    backBtn?.addEventListener('click', closeConversationOnMobile);

    /* ---------- Initialize Current Active Conversation State ---------- */
    function initActiveConversation() {
        const activeItem = conversationList?.querySelector('.conversation-item.active');
        if (activeItem) {
            activeConversationId = parseInt(activeItem.dataset.id);
            activeRecipientId = parseInt(activeItem.dataset.recipientId);
            
            // Re-bind composer form and text inputs
            bindComposerEvents();
            
            // Scroll message list to bottom
            scrollMessagesToBottom();
            
            // Mark conversation as read on backend
            markConversationAsRead(activeConversationId);

            // Clear active item's unread badge
            const badge = activeItem.querySelector('.chat-unread-badge');
            if (badge) {
                badge.remove();
            }
            updateChatNavbarBadge();

            // Update user status in DB
            updatePresenceStatusInDB(true, activeConversationId);

            // Clear and set notifications read timeout (delay of 1.5 seconds)
            clearTimeout(readTimeout);
            readTimeout = setTimeout(() => {
                markNotificationsAsRead(activeConversationId);
            }, 1500);
        } else {
            // Update user status in DB with no active conversation
            updatePresenceStatusInDB(true, null);
        }
    }

    /* ---------- Conversation Selection ---------- */
    conversationList?.addEventListener('click', (e) => {
        const item = e.target.closest('.conversation-item');
        if (!item) return;

        const conversationId = parseInt(item.dataset.id);
        if (conversationId === activeConversationId) {
            openConversationOnMobile();
            return;
        }

        conversationList.querySelectorAll('.conversation-item').forEach((el) => {
            el.classList.remove('active');
        });
        item.classList.add('active');

        // Fetch conversation history via AJAX
        fetch(`/chat/${conversationId}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then((res) => res.json())
        .then((data) => {
            // Replace chat window container
            const chatWindow = document.getElementById('chatWindow');
            if (chatWindow && data.html) {
                chatWindow.outerHTML = data.html;
            }

            activeConversationId = conversationId;
            activeRecipientId = parseInt(item.dataset.recipientId);

            // Re-bind events in the new DOM
            bindComposerEvents();

            // Clear unread badge in UI
            const badge = item.querySelector('.chat-unread-badge');
            if (badge) {
                badge.remove();
            }
            updateChatNavbarBadge();

            // Mark read on backend
            markConversationAsRead(activeConversationId);

            // Update presence status in DB
            updatePresenceStatusInDB(true, activeConversationId);

            // Clear and set notifications read timeout (delay of 1.5 seconds)
            clearTimeout(readTimeout);
            readTimeout = setTimeout(() => {
                markNotificationsAsRead(conversationId);
            }, 1500);

            // Update UI online dots
            updateOnlineUI(activeRecipientId, onlineUserIds.has(activeRecipientId));

            openConversationOnMobile();
            scrollMessagesToBottom();
        })
        .catch(err => console.error("Error switching conversation:", err));
    });

    /* ---------- Subscribe to Conversation List Channels ---------- */
    function subscribeToConversationListChannels() {
        if (!window.Echo) return;

        conversationList?.querySelectorAll('.conversation-item').forEach(item => {
            const conversationId = parseInt(item.dataset.id);
            const recipientId = parseInt(item.dataset.recipientId);

            const channel = window.Echo.private(`private-chat.${conversationId}`);

            // Listen for new messages
            channel.listen('MessageSent', (e) => {
                console.log('Received MessageSent via Echo:', e);
                if (e.conversation_id === activeConversationId) {
                    appendMessage({
                        from_me: e.user_id === currentUserId,
                        initials: e.initials,
                        body: e.body,
                        time: e.time,
                        read: false
                    });
                    
                    // Immediately notify backend that we've read it (since this conversation is active)
                    markConversationAsRead(activeConversationId);
                    scrollMessagesToBottom();
                }

                // Update the sidebar preview
                updateSidebarPreview(e.conversation_id, e.body, 'Just now', e.user_id !== currentUserId);
            });

            // Listen for read receipts
            channel.listen('MessageSeen', (e) => {
                console.log('Received MessageSeen via Echo:', e);
                if (e.conversation_id === activeConversationId && e.user_id !== currentUserId) {
                    markAllSentMessagesAsReadInUI();
                }
            });

            // Listen for typing whispers
            channel.listenForWhisper('typing', (e) => {
                // Update typing status in sidebar list item
                toggleSidebarItemTyping(conversationId, e.typing);

                // If it is the active conversation, also show the bar above composer
                if (conversationId === activeConversationId && e.userId == activeRecipientId) {
                    showTypingIndicator(e.typing);
                }
            });
        });
    }

    /* ---------- Subscribe to Presence Channel for User Status ---------- */
    function subscribeToPresenceChannel() {
        if (!window.Echo) return;

        window.Echo.join('presence-online')
            .here((users) => {
                users.forEach(u => {
                    if (u.id !== currentUserId) {
                        onlineUserIds.add(u.id);
                        updateOnlineUI(u.id, true);
                    }
                });
            })
            .joining((user) => {
                if (user.id !== currentUserId) {
                    onlineUserIds.add(user.id);
                    updateOnlineUI(user.id, true);
                }
            })
            .leaving((user) => {
                onlineUserIds.delete(user.id);
                updateOnlineUI(user.id, false);
            });
    }

    /* ---------- Typing Indicators (Whisper) ---------- */
    function sendTypingWhisper(typingState) {
        if (!window.Echo || !activeConversationId) return;
        window.Echo.private(`private-chat.${activeConversationId}`).whisper('typing', {
            userId: currentUserId,
            typing: typingState
        });
    }

    function handleTypingEvent() {
        if (!isTyping) {
            isTyping = true;
            sendTypingWhisper(true);
        }

        clearTimeout(typingTimer);
        typingTimer = setTimeout(() => {
            isTyping = false;
            sendTypingWhisper(false);
        }, 1500);
    }

    /* ---------- Composer & Textarea Resizing Events ---------- */
    function bindComposerEvents() {
        const composerForm = document.getElementById('chatComposerForm');
        const composerInput = document.getElementById('chatComposerInput');
        if (!composerForm || !composerInput) return;

        const sendBtn = composerForm.querySelector('.chat-composer-send');

        const autoResize = () => {
            composerInput.style.height = 'auto';
            composerInput.style.height = `${Math.min(composerInput.scrollHeight, 120)}px`;
            if (sendBtn) {
                sendBtn.disabled = composerInput.value.trim().length === 0;
            }
        };

        composerInput.removeEventListener('input', autoResize);
        composerInput.addEventListener('input', autoResize);

        composerInput.removeEventListener('keydown', handleTypingEvent);
        composerInput.addEventListener('keydown', handleTypingEvent);

        composerInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                composerForm.requestSubmit();
            }
        });

        composerForm.removeEventListener('submit', handleComposerSubmit);
        composerForm.addEventListener('submit', handleComposerSubmit);
    }

    function handleComposerSubmit(e) {
        e.preventDefault();
        const composerForm = e.target;
        const composerInput = document.getElementById('chatComposerInput');
        if (!composerInput) return;

        const body = composerInput.value.trim();
        if (!body) return;

        // Temporarily append locally (optimistic UI)
        appendMessage({
            from_me: true,
            initials: 'YO',
            body,
            time: new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }),
            read: false
        });

        composerInput.value = '';
        const sendBtn = composerForm.querySelector('.chat-composer-send');
        if (sendBtn) sendBtn.disabled = true;
        composerInput.style.height = 'auto';
        scrollMessagesToBottom();

        // Clear typing indicator state
        isTyping = false;
        sendTypingWhisper(false);

        // Fetch headers including standard Socket ID to prevent Echo duplicate broadcasts
        const socketId = window.Echo ? window.Echo.socketId() : null;
        const headers = {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        };
        if (socketId) {
            headers['X-Socket-ID'] = socketId;
        }

        // Send to backend
        fetch(composerForm.dataset.endpoint, {
            method: 'POST',
            headers: headers,
            body: JSON.stringify({ body }),
        })
        .then(res => res.json())
        .then(data => {
            // Update latest appended message status checkmark or replace it
            // Simple approach: refresh UI message lists or replace the latest bubble status checkmark
            // Since .toOthers() filters the broadcast, we can just replace read/time elements
            const messageItems = document.getElementById('chatMessageList')?.children;
            if (messageItems && messageItems.length > 0) {
                const latest = messageItems[messageItems.length - 1];
                const readIcon = latest.querySelector('.read-status-icon');
                if (readIcon && data.message) {
                    readIcon.className = `bi ${data.message.read ? 'bi-check2-all text-primary' : 'bi-check2'} ms-1 read-status-icon`;
                }
            }

            // Update the sidebar preview
            updateSidebarPreview(activeConversationId, body, 'Just now', false);
        })
        .catch(err => console.error("Error sending message:", err));
    }

    /* ---------- API Operations ---------- */
    function markConversationAsRead(conversationId) {
        fetch(`/chat/${conversationId}/read`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            }
        })
        .catch(err => console.warn('Failed to mark conversation read:', err));
    }

    function markNotificationsAsRead(conversationId) {
        fetch('/chat/notifications/read', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ conversation_id: conversationId })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Update badge count locally
                const badge = document.getElementById('unread-count-badge');
                if (badge) {
                    badge.textContent = data.unread_count > 99 ? '99+' : data.unread_count;
                    if (data.unread_count > 0) {
                        badge.classList.remove('d-none');
                    } else {
                        badge.classList.add('d-none');
                    }
                }

                // Remove corresponding items from the dropdown list locally
                const listContainer = document.getElementById('notification-list-container');
                if (listContainer) {
                    const itemsToRemove = listContainer.querySelectorAll(`.notification-item[data-conversation-id="${conversationId}"]`);
                    itemsToRemove.forEach(item => item.remove());

                    const remaining = listContainer.querySelectorAll('.notification-item');
                    if (remaining.length === 0) {
                        listContainer.innerHTML = `
                            <li id="no-notifications-item">
                                <div class="dropdown-item text-center text-muted py-3">
                                    No notifications found.
                                </div>
                            </li>
                        `;
                    }
                }
            }
        })
        .catch(err => console.warn('Failed to mark notifications read:', err));
    }

    function loadEligibleUsers() {
        if (!eligibleUsersList) return;

        fetch('/chat/users')
            .then(res => res.json())
            .then(users => {
                if (users.length === 0) {
                    eligibleUsersList.innerHTML = `<div class="text-center py-4 text-muted">No other users found.</div>`;
                    return;
                }

                eligibleUsersList.innerHTML = users.map(user => {
                    const initials = user.name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();
                    return `
                        <button type="button" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 new-chat-user-item" data-user-id="${user.id}">
                            <span class="chat-avatar">${initials}</span>
                            <div>
                                <div class="fw-semibold text-dark">${escapeHtml(user.name)}</div>
                                <small class="text-muted d-block">${escapeHtml(user.email)}</small>
                            </div>
                        </button>
                    `;
                }).join('');
            })
            .catch(err => {
                console.error("Error fetching users:", err);
                eligibleUsersList.innerHTML = `<div class="text-center py-4 text-danger">Failed to load users.</div>`;
            });
    }

    /* ---------- New Chat Modal Action ---------- */
    newChatModalEl?.addEventListener('show.bs.modal', loadEligibleUsers);

    eligibleUsersList?.addEventListener('click', (e) => {
        const btn = e.target.closest('.new-chat-user-item');
        if (!btn) return;

        const userId = btn.dataset.userId;

        fetch('/chat/conversations', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ user_id: userId })
        })
        .then(res => res.json())
        .then(data => {
            // Close modal
            const closeBtn = newChatModalEl.querySelector('.btn-close');
            if (closeBtn) closeBtn.click();

            // Redirect to chat index with the active conversation selected
            window.location.href = `/chat?conversation_id=${data.conversation_id}`;
        })
        .catch(err => console.error("Error starting conversation:", err));
    });

    /* ---------- Sidebar UI Update helpers ---------- */
    function updateSidebarPreview(conversationId, messageBody, timeString, isIncoming) {
        const item = conversationList?.querySelector(`.conversation-item[data-id="${conversationId}"]`);
        if (item) {
            // Update preview text
            const preview = item.querySelector('.conversation-preview');
            if (preview) {
                if (preview.classList.contains('text-primary') && preview.textContent === 'typing...') {
                    preview.dataset.originalText = messageBody;
                } else {
                    preview.textContent = messageBody;
                }
            }

            // Update preview time
            const time = item.querySelector('.conversation-time');
            if (time) {
                time.textContent = timeString;
            }

            // If incoming and not active, increment unread badge
            if (isIncoming && conversationId !== activeConversationId) {
                let badge = item.querySelector('.chat-unread-badge');
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'badge rounded-pill chat-unread-badge';
                    item.querySelector('.conversation-item-bottom')?.appendChild(badge);
                }
                const count = parseInt(badge.textContent) || 0;
                badge.textContent = count + 1;
                updateChatNavbarBadge();
            }

            // Prepend/move to top of list
            conversationList.prepend(item);
        } else {
            // Conversation item does not exist in sidebar (e.g. first message in a newly created thread)
            // Reload page to re-render sidebar properly with new relationship data
            window.location.reload();
        }
    }

    function updateChatNavbarBadge() {
        const badge = document.getElementById('chat-unread-count-badge');
        if (!badge) return;

        let count = 0;
        conversationList?.querySelectorAll('.conversation-item').forEach(item => {
            const itemBadge = item.querySelector('.chat-unread-badge');
            if (itemBadge && parseInt(itemBadge.textContent) > 0) {
                count++;
            }
        });

        badge.textContent = count > 99 ? '99+' : count;
        if (count > 0) {
            badge.classList.remove('d-none');
        } else {
            badge.classList.add('d-none');
        }
    }

    function toggleSidebarItemTyping(conversationId, typing) {
        const item = conversationList?.querySelector(`.conversation-item[data-id="${conversationId}"]`);
        if (item) {
            const preview = item.querySelector('.conversation-preview');
            if (preview) {
                if (typing) {
                    if (!preview.dataset.originalText) {
                        preview.dataset.originalText = preview.textContent;
                    }
                    preview.textContent = 'typing...';
                    preview.classList.add('text-primary');
                } else {
                    if (preview.dataset.originalText !== undefined) {
                        if (preview.dataset.originalText) {
                            preview.textContent = preview.dataset.originalText;
                        }
                        preview.dataset.originalText = '';
                    }
                    preview.classList.remove('text-primary');
                }
            }
        }
    }

    function showTypingIndicator(typing) {
        const bar = document.getElementById('chatTypingIndicatorBar');
        if (!bar) return;

        if (typing) {
            const nameSpan = document.getElementById('chatTypingText');
            if (nameSpan) {
                const activeItem = conversationList?.querySelector('.conversation-item.active');
                nameSpan.textContent = activeItem ? activeItem.dataset.name : 'Someone';
            }
            bar.classList.remove('d-none');
            scrollMessagesToBottom();
        } else {
            bar.classList.add('d-none');
        }
    }

    function updateOnlineUI(userId, isOnline) {
        // 1. Sidebar items
        const item = conversationList?.querySelector(`.conversation-item[data-recipient-id="${userId}"]`);
        if (item) {
            const avatar = item.querySelector('.chat-avatar');
            if (avatar) {
                let statusDot = avatar.querySelector('.chat-avatar-status');
                if (isOnline) {
                    if (!statusDot) {
                        statusDot = document.createElement('span');
                        statusDot.className = 'chat-avatar-status';
                        statusDot.setAttribute('aria-label', 'Online');
                        avatar.appendChild(statusDot);
                    }
                } else {
                    if (statusDot) statusDot.remove();
                }
            }
            item.dataset.online = isOnline;
        }

        // 2. Chat window header
        if (activeRecipientId === userId) {
            const headerAvatar = document.querySelector('#chatWindow .chat-avatar');
            if (headerAvatar) {
                let statusDot = headerAvatar.querySelector('.chat-avatar-status');
                if (isOnline) {
                    if (!statusDot) {
                        statusDot = document.createElement('span');
                        statusDot.className = 'chat-avatar-status';
                        statusDot.setAttribute('aria-label', 'Online');
                        headerAvatar.appendChild(statusDot);
                    }
                } else {
                    if (statusDot) statusDot.remove();
                }
            }

            const typingText = document.querySelector('#chatWindow .chat-typing');
            if (typingText) {
                typingText.textContent = isOnline ? 'online' : 'last seen recently';
            }
        }
    }

    function markAllSentMessagesAsReadInUI() {
        const messageList = document.getElementById('chatMessageList');
        if (!messageList) return;
        messageList.querySelectorAll('.read-status-icon').forEach(icon => {
            icon.className = 'bi bi-check2-all text-primary ms-1 read-status-icon';
            icon.title = 'Read';
        });
    }

    /* ---------- Helpers & Common ---------- */
    function appendMessage({ from_me, initials, body, time, read }) {
        const messageList = document.getElementById('chatMessageList');
        if (!messageList) return;

        const wrapperEl = document.createElement('div');
        wrapperEl.className = `chat-message ${from_me ? 'chat-message-out' : 'chat-message-in'}`;

        const readIconHtml = from_me 
            ? `<i class="bi ${read ? 'bi-check2-all text-primary' : 'bi-check2'} ms-1 read-status-icon" title="${read ? 'Read' : 'Sent'}"></i>`
            : '';

        wrapperEl.innerHTML = `
            ${!from_me ? `<span class="chat-avatar chat-avatar-sm">${initials}</span>` : ''}
            <div class="chat-bubble">
                <p class="chat-bubble-text mb-0"></p>
                <span class="chat-bubble-time">${time} ${readIconHtml}</span>
            </div>
        `;

        wrapperEl.querySelector('.chat-bubble-text').textContent = body;
        messageList.appendChild(wrapperEl);
    }

    function scrollMessagesToBottom() {
        const messageList = document.getElementById('chatMessageList');
        if (messageList) {
            messageList.scrollTop = messageList.scrollHeight;
        }
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/&/g, "&amp;")
                  .replace(/</g, "&lt;")
                  .replace(/>/g, "&gt;")
                  .replace(/"/g, "&quot;")
                  .replace(/'/g, "&#039;");
    }

    // Conversation Search Filter
    searchInput?.addEventListener('input', (e) => {
        const term = e.target.value.trim().toLowerCase();
        conversationList?.querySelectorAll('.conversation-item').forEach((item) => {
            const name = item.dataset.name?.toLowerCase() ?? '';
            item.style.display = name.includes(term) ? '' : 'none';
        });
    });

    function updatePresenceStatusInDB(isOnline, activeConvId) {
        fetch('/chat/status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                is_online: isOnline,
                active_conversation_id: activeConvId
            })
        })
        .catch(err => console.warn('Failed to update presence status:', err));
    }

    // Handle browser unload/refresh
    window.addEventListener('beforeunload', () => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const payload = JSON.stringify({
            is_online: false,
            active_conversation_id: null,
            _token: csrfToken
        });
        navigator.sendBeacon('/chat/status', new Blob([payload], { type: 'application/json' }));
    });

    /* ---------- Startup Init ---------- */
    initActiveConversation();
    subscribeToPresenceChannel();
    subscribeToConversationListChannels();
});