// Import the functions you need from the SDKs you need
import { initializeApp } from "firebase/app";
import { getAnalytics } from "firebase/analytics";
import { getMessaging, getToken, onMessage } from "firebase/messaging";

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

// Initialize Firebase
const app = initializeApp(firebaseConfig);
const analytics = getAnalytics(app);
const messaging = getMessaging(app);

export async function requestFcmToken() {
  const permission = await Notification.requestPermission();
  if (permission !== "granted") {
    console.warn("Notification permission denied");
    return null;
  }

  const token = await getToken(messaging, {
    vapidKey: "BPlJCJ-hYFgS-hNWE5EW7e4BAbCcMxp5Dnn_lKPFTQfIbVBtuzQHPzYzox2wDKU7-_JoFTlzzUEMyYRwxJ2qsq4",
  });

  if (!token) {
    console.warn("No FCM token received");
    return null;
  }

  await fetch("/firebase/token", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
      Accept: "application/json",
    },
    body: JSON.stringify({ token }),
  });

  return token;
}

// Handle foreground notifications
onMessage(messaging, (payload) => {
  console.log("Foreground message received:", payload);
  if (Notification.permission === "granted") {
    new Notification(payload.notification.title, {
      body: payload.notification.body,
      icon: "/assets/icons/chat-bubble.png"
    });
  }
});

export { messaging };