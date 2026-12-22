importScripts("https://www.gstatic.com/firebasejs/12.10.0/firebase-app-compat.js");
importScripts("https://www.gstatic.com/firebasejs/12.10.0/firebase-messaging-compat.js");

firebase.initializeApp({
  apiKey: "AIzaSyAGDZ9wmuJnZDclzrV917b1QMJd-zp1c3I",
  authDomain: "laravel-chat-demo-18064.firebaseapp.com",
  projectId: "laravel-chat-demo-18064",
  storageBucket: "laravel-chat-demo-18064.firebasestorage.app",
  messagingSenderId: "379113998495",
  appId: "1:379113998495:web:1b355de66296917a317aaa",
  measurementId: "G-M1MQD9K4MT"
});

const messaging = firebase.messaging();

messaging.onBackgroundMessage((payload) => {
  // Firebase already displays notification payloads in the background.
  if (payload.notification) return;
  const title = payload.data?.title || payload.notification?.title || 'New Message';
  const body = payload.data?.body || payload.notification?.body || '';
  const icon = payload.data?.sender_avatar || '/assets/icons/chat-bubble.png';
  const url = payload.data?.url || '/chat';

  return self.registration.showNotification(title, {
    body: body,
    icon: icon,
    data: { url: url },
  });
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const targetUrl = event.notification.data?.url || '/chat';

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
      // If a window is already open with this app, try focusing it and navigating
      for (let i = 0; i < windowClients.length; i++) {
        const client = windowClients[i];
        if (client.url.includes('/chat') && 'focus' in client) {
          client.navigate(targetUrl);
          return client.focus();
        }
      }
      
      // Otherwise open a new window
      if (clients.openWindow) {
        return clients.openWindow(targetUrl);
      }
    })
  );
});