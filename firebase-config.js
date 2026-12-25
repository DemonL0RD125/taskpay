import { initializeApp } from "https://www.gstatic.com/firebasejs/10.14.1/firebase-app.js";
import { getAuth } from "https://www.gstatic.com/firebasejs/10.14.1/firebase-auth.js";
import { getAnalytics, isSupported } from "https://www.gstatic.com/firebasejs/10.14.1/firebase-analytics.js";

// Web config is public by design. Protect data with PHP token checks, not by hiding this.
const firebaseConfig = {
  apiKey: "AIzaSyD9f54hYa-TfzAOgFeZJ1MbMMogyyPWtPk",
  authDomain: "taskpay-b58c3.firebaseapp.com",
  projectId: "taskpay-b58c3",
  storageBucket: "taskpay-b58c3.firebasestorage.app",
  messagingSenderId: "916939383509",
  appId: "1:916939383509:web:569fd9cb4402a4ecc1785c",
  measurementId: "G-C0PPW6154F",
};

const app = initializeApp(firebaseConfig);
export const auth = getAuth(app);

// Analytics is optional: skip it where the browser does not support it.
isSupported().then((ok) => ok && getAnalytics(app)).catch(() => {});