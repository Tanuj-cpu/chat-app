import './bootstrap';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import '../css/app.css';
import Alpine from 'alpinejs';
import { requestFcmToken } from './firebase';

window.Alpine = Alpine;
Alpine.start();

// Helper to escape HTML and prevent XSS
function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/&/g, "&amp;")
              .replace(/</g, "&lt;")
              .replace(/>/g, "&gt;")
              .replace(/"/g, "&quot;")
              .replace(/'/g, "&#039;");
}

// Request FCM Token and set up Echo on page load if user is authenticated
document.addEventListener('DOMContentLoaded', () => {
    const userIdMeta = document.querySelector('meta[name="user-id"]');
    if (userIdMeta) {
        const userId = userIdMeta.content;

        // 1. Fetch/Register FCM Token
        setTimeout(() => {
            requestFcmToken().then(token => {
                if (token) {
                    console.log("FCM Token retrieved and synchronized successfully.");
                }
            }).catch(err => {
                console.error("FCM Token registration failed:", err);
            });
        }, 1000); // 1-second delay to ensure browser load state is stable

        // 2. Setup Real-time Broadcasting via Laravel Echo & Reverb
        const soundUrl = "https://assets.mixkit.co/active_storage/sfx/2869/2869-84.wav";
        const notifSound = new Audio(soundUrl);

        window.Echo.private(`private-user.${userId}`)
            .notification((notification) => {
                console.log('Real-time notification received via Reverb:', notification);

                // Play sound (only if active tab to prevent echoes)
                if (document.visibilityState === 'visible') {
                    notifSound.play().catch(e => console.log('Audio playback blocked:', e));
                }

                // If this is a chat message notification, update the chat badge and return
                if (notification.type === 'chat_message' || notification.conversation_id) {
                    const chatBadge = document.getElementById('chat-unread-count-badge');
                    if (chatBadge && notification.unread_conversations_count !== undefined) {
                        const count = notification.unread_conversations_count;
                        chatBadge.textContent = count > 99 ? '99+' : count;
                        if (count > 0) {
                            chatBadge.classList.remove('d-none');
                        } else {
                            chatBadge.classList.add('d-none');
                        }
                    }
                    return;
                }

                // Update unread count badge
                const badge = document.getElementById('unread-count-badge');
                if (badge) {
                    let currentCount = parseInt(badge.textContent.trim()) || 0;
                    currentCount++;
                    badge.textContent = currentCount > 99 ? '99+' : currentCount;
                    badge.classList.remove('d-none');
                }

                // Prepend to dropdown list
                const listContainer = document.getElementById('notification-list-container');
                if (listContainer) {
                    // Remove "No notifications found" item if it exists
                    const noNotif = document.getElementById('no-notifications-item');
                    if (noNotif) {
                        noNotif.remove();
                    }

                    // Create HTML item
                    const itemHtml = `
                        <li class="notification-item" data-id="${notification.id || ''}" data-conversation-id="${notification.conversation_id || ''}">
                            <a href="${notification.url || '#'}" class="dropdown-item py-2">
                                <div class="fw-semibold text-wrap">
                                    ${escapeHtml(notification.title || 'Notification')}
                                </div>
                                <small class="text-muted d-block text-wrap">
                                    ${escapeHtml(notification.message || '')}
                                </small>
                                <small class="text-muted">
                                    Just now
                                </small>
                            </a>
                        </li>
                    `;

                    // Prepend new item
                    listContainer.insertAdjacentHTML('afterbegin', itemHtml);

                    // Limit dropdown to 5 items
                    const items = listContainer.getElementsByClassName('notification-item');
                    if (items.length > 5) {
                        items[items.length - 1].remove();
                    }
                }
            })
            .listen('.App\\Events\\SystemNotification', (event) => {
                console.log('SystemNotification received:', event);
                if (event.type === 'notifications_read') {
                    // Update badge count
                    const badge = document.getElementById('unread-count-badge');
                    if (badge) {
                        const newCount = event.data.unread_count;
                        badge.textContent = newCount > 99 ? '99+' : newCount;
                        if (newCount > 0) {
                            badge.classList.remove('d-none');
                        } else {
                            badge.classList.add('d-none');
                        }
                    }

                    // Remove notification items matching this conversation_id from the dropdown
                    const conversationId = event.data.conversation_id;
                    const listContainer = document.getElementById('notification-list-container');
                    if (listContainer) {
                        const itemsToRemove = listContainer.querySelectorAll(`.notification-item[data-conversation-id="${conversationId}"]`);
                        itemsToRemove.forEach(item => item.remove());

                        // If no notifications left, restore the "No notifications found" placeholder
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
                } else if (event.type === 'chat_read') {
                    // Update chat badge count
                    const chatBadge = document.getElementById('chat-unread-count-badge');
                    if (chatBadge && event.data.unread_conversations_count !== undefined) {
                        const count = event.data.unread_conversations_count;
                        chatBadge.textContent = count > 99 ? '99+' : count;
                        if (count > 0) {
                            chatBadge.classList.remove('d-none');
                        } else {
                            chatBadge.classList.add('d-none');
                        }
                    }

                    // Synchronize sidebar if on chat page
                    const conversationId = event.data.conversation_id;
                    const sidebarItem = document.querySelector(`.conversation-item[data-id="${conversationId}"]`);
                    if (sidebarItem) {
                        const itemBadge = sidebarItem.querySelector('.chat-unread-badge');
                        if (itemBadge) {
                            itemBadge.remove();
                        }
                    }
                }
            });
    }
});

// Intercept logout and delete FCM token from backend first
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form && form.action && form.action.endsWith('/logout') && !form.dataset.fcmCleaned) {
        e.preventDefault();
        
        // Disable submit button if present to prevent multiple clicks
        const submitBtn = form.querySelector('[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;

        (async () => {
            try {
                const { messaging } = await import('./firebase');
                const { getToken } = await import('firebase/messaging');
                
                // Get current token
                const token = await getToken(messaging);
                if (token) {
                    // Call backend to delete the token
                    await fetch('/firebase/token/delete', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ token })
                    });
                    console.log("FCM Token cleaned up on logout successfully.");
                }
            } catch (err) {
                console.warn('FCM token cleanup failed on logout:', err);
            } finally {
                // Submit the form
                form.dataset.fcmCleaned = 'true';
                form.submit();
            }
        })();
    }
});
