// Import the functions you need from the SDKs you need
import { initializeApp } from "firebase/app";
import { getAnalytics } from "firebase/analytics";
import { getMessaging, getToken, isSupported, onMessage } from "firebase/messaging";

// Your web app's Firebase configuration
// For Firebase JS SDK v7.20.0 and later, measurementId is optional
const firebaseConfig = {
  apiKey: "AIzaSyAGDZ9wmuJnZDclzrV917b1QMJd-zp1c3I",
  authDomain: "laravel-chat-demo-18064.firebaseapp.com",
  projectId: "laravel-chat-demo-18064",
  storageBucket: "laravel-chat-demo-18064.firebasestorage.app",
  messagingSenderId: "379113998495",
  appId: "1:379113998495:web:1b355de66296917a317aaa",
  measurementId: "G-M1MQD9K4MT"
};

let app;
try {
  app = initializeApp(firebaseConfig);
  getAnalytics(app);
} catch {
  console.warn('Firebase initialization unavailable');
}

export async function requestFcmToken() {
  if (!app || !('Notification' in window) || !(await isSupported())) return null;

  const permission = Notification.permission === 'default'
    ? await Notification.requestPermission()
    : Notification.permission;
  if (permission !== 'granted') {
    console.warn('Notification permission denied');
    return null;
  }

  const messaging = getMessaging(app);

  onMessage(messaging, ({ notification, data, messageId }) => {
    if (Notification.permission !== 'granted') return;
    const title = notification?.title || data?.title || 'New message';
    const options = {
      body: notification?.body || data?.body || '',
      icon: '/assets/icons/chat-bubble.png',
      tag: messageId,
    };
    try {
      new Notification(title, options);
    } catch {
      console.warn('Foreground notification unavailable');
    }
  });

  const token = await getToken(messaging, {
    vapidKey: "BPlJCJ-hYFgS-hNWE5EW7e4BAbCcMxp5Dnn_lKPFTQfIbVBtuzQHPzYzox2wDKU7-_JoFTlzzUEMyYRwxJ2qsq4",
  });

  if (!token) {
    console.warn("No FCM token received");
    return null;
  }

  const response = await fetch("/firebase/token", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
      Accept: "application/json",
    },
    body: JSON.stringify({ token }),
  });

  if (!response.ok || !(await response.json()).success) {
    throw new Error('FCM registration rejected');
  }

  return token;
}
