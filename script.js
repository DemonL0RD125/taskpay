const SDK = "https://www.gstatic.com/firebasejs/10.14.1";
const $ = (id) => document.getElementById(id);
const form = $("form");

const VIEWS = {
  login: { title: "Welcome back", lead: "Log in with your Gmail account.", submit: "Log in" },
  signup: { title: "Create your account", lead: "Sign up with your Gmail address.", submit: "Sign up" },
  forgot: { title: "Reset password", lead: "We'll email you a reset link.", submit: "Send reset link" },
};
let view = "login";

function showView(moveFocus) {
  const hash = location.hash.slice(1);
  view = Object.hasOwn(VIEWS, hash) ? hash : "login";
  const { title, lead, submit } = VIEWS[view];
  $("title").textContent = title;
  $("lead").textContent = lead;
  $("submit").textContent = submit;
  document.title = `${submit} · TaskPay`;
  document.querySelectorAll("[data-views]").forEach((el) => {
    el.hidden = !el.dataset.views.split(" ").includes(view);
  });
  $("google").hidden = $("divider").hidden = view === "forgot";
  $("password").autocomplete = view === "signup" ? "new-password" : "current-password";
  $("password").value = $("confirm").value = "";
  clearMessages();
  if (moveFocus) $("title").focus();
}

function clearMessages() {
  setStatus("");
  form.querySelectorAll(".error").forEach((el) => (el.textContent = ""));
  form.querySelectorAll("input").forEach((el) => el.removeAttribute("aria-invalid"));
}

function setStatus(message, isError = false) {
  $("status").textContent = message;
  $("status").classList.toggle("is-error", isError);
}

const isGmail = (email) => /^[^\s@]+@gmail\.com$/i.test(email);

function validate() {
  clearMessages();
  const errors = {};
  if (view === "signup" && !$("name").value.trim()) errors.name = "Enter your name.";
  if (!isGmail($("email").value.trim())) errors.email = "Enter a Gmail address (name@gmail.com).";
  if (view === "login" && !$("password").value) errors.password = "Enter your password.";
  if (view === "signup") {
    if ($("password").value.length < 8) errors.password = "Use at least 8 characters.";
    if ($("confirm").value !== $("password").value) errors.confirm = "Passwords do not match.";
  }
  for (const [id, message] of Object.entries(errors)) {
    $(id).setAttribute("aria-invalid", "true");
    $(id).setAttribute("aria-describedby", `${id}-error`);
    $(`${id}-error`).textContent = message;
  }
  const first = Object.keys(errors)[0];
  if (first) $(first).focus();
  return !first;
}

let firebase;
async function loadFirebase() {
  if (!firebase) {
    const [sdk, { auth }] = await Promise.all([
      import(`${SDK}/firebase-auth.js`),
      import("./firebase-config.js"),
    ]);
    firebase = { ...sdk, auth };
  }
  return firebase;
}

const MESSAGES = {
  "auth/invalid-credential": "Wrong email or password.",
  "auth/email-already-in-use": "That email already has an account. Log in instead.",
  "auth/too-many-requests": "Too many attempts. Try again later.",
  "auth/popup-closed-by-user": "Google sign-in was cancelled.",
  "auth/popup-blocked": "Allow pop-ups for this site, then try again.",
  "auth/network-request-failed": "No connection. Check your internet.",
};

async function run(action) {
  const buttons = [$("submit"), $("google")];
  buttons.forEach((b) => (b.disabled = true));
  setStatus("Please wait…");
  try {
    await action(await loadFirebase());
  } catch (error) {
    setStatus(MESSAGES[error.code] ?? "Something went wrong. Try again.", true);
  } finally {
    buttons.forEach((b) => (b.disabled = false));
  }
}

async function onSignedIn(user) {
  const response = await fetch("auth.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-CSRF-Token": document.querySelector('meta[name="csrf"]').content,
    },
    body: JSON.stringify({ idToken: await user.getIdToken() }),
  });
  const data = await response.json().catch(() => ({}));
  await firebase.signOut(firebase.auth); // PHP session is the only login state
  if (!response.ok || !data.redirect) return setStatus(data.error ?? "Server error. Try again.", true);
  location.assign(data.redirect);
}

form.addEventListener("submit", (event) => {
  event.preventDefault();
  if (!validate()) return;
  const email = $("email").value.trim();
  const password = $("password").value;
  const name = $("name").value.trim();

  run(async (fb) => {
    if (view === "forgot") {
      await fb.sendPasswordResetEmail(fb.auth, email);
      setStatus("If that account exists, a reset link is on its way. Check spam too.");
    } else if (view === "signup") {
      const { user } = await fb.createUserWithEmailAndPassword(fb.auth, email, password);
      await fb.updateProfile(user, { displayName: name });
      await fb.sendEmailVerification(user);
      await fb.signOut(fb.auth);
      setStatus("Account created. Open the link we emailed you, then log in.");
    } else {
      const { user } = await fb.signInWithEmailAndPassword(fb.auth, email, password);
      if (user.emailVerified) return onSignedIn(user);
      await fb.sendEmailVerification(user);
      await fb.signOut(fb.auth);
      setStatus("Verify your email first. We sent a new link.", true);
    }
  });
});

$("google").addEventListener("click", () => {
  clearMessages();
  run(async (fb) => {
    const { user } = await fb.signInWithPopup(fb.auth, new fb.GoogleAuthProvider());
    if (isGmail(user.email)) return onSignedIn(user);
    await fb.signOut(fb.auth);
    setStatus("Please use a @gmail.com account.", true);
  });
});

$("toggle").addEventListener("click", () => {
  const show = $("password").type === "password";
  $("password").type = show ? "text" : "password";
  $("toggle").textContent = show ? "Hide" : "Show";
  $("toggle").setAttribute("aria-pressed", String(show));
  $("toggle").setAttribute("aria-label", show ? "Hide password" : "Show password");
});

window.addEventListener("hashchange", () => showView(true));
showView(false);
// Load early so the Google pop-up opens straight from the click (avoids blockers).
loadFirebase().catch(() => {});