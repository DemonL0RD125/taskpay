const SDK = "https://www.gstatic.com/firebasejs/10.14.1";
const $ = (id) => document.getElementById(id);
const form = $("form");

const VIEWS = {
  login: { title: "Welcome back", lead: "Log in with your Gmail account.", submit: "Log in" },
  signup: { title: "Create your account", lead: "Sign up with your Gmail address.", submit: "Sign up" },
  forgot: { title: "Reset password", lead: "We'll email you a reset link.", submit: "Send reset link" },
};
const MESSAGES = {
  "auth/invalid-credential": "Wrong email or password.",
  "auth/email-already-in-use": "That email already has an account. Log in instead.",
  "auth/too-many-requests": "Too many attempts. Try again later.",
  "auth/popup-closed-by-user": "Google sign-in was cancelled.",
  "auth/popup-blocked": "Allow pop-ups for this site, then try again.",
  "auth/network-request-failed": "No connection. Check your internet.",
};

let view = "login";
let firebase;

// Current PHP session: { csrf, user }. Null if the server is unreachable.
const session = fetch("auth.php")
  .then((response) => (response.ok ? response.json() : null))
  .catch(() => null);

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

function setStatus(message, isError = false) {
  const status = $("status");
  status.textContent = message;
  status.classList.toggle("is-error", isError);
}

function serverError(message) {
  return Object.assign(new Error(message), { userMessage: message });
}

async function callServer(body) {
  const current = await session;
  if (!current) throw serverError("Cannot reach the server. Is PHP running?");

  const response = await fetch("auth.php", {
    method: "POST",
    headers: { "Content-Type": "application/json", "X-CSRF-Token": current.csrf },
    body: JSON.stringify(body),
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok || !data.ok) throw serverError(data.error ?? "Server error. Try again.");
}

async function run(action) {
  const buttons = [$("submit"), $("google")];
  buttons.forEach((button) => (button.disabled = true));
  setStatus("Please wait…");
  try {
    await action(await loadFirebase());
  } catch (error) {
    setStatus(error.userMessage ?? MESSAGES[error.code] ?? "Something went wrong. Try again.", true);
  } finally {
    buttons.forEach((button) => (button.disabled = false));
  }
}

// PHP verifies the token and starts the session.
async function startSession(fb, user) {
  try {
    await callServer({ action: "login", idToken: await user.getIdToken() });
  } catch (error) {
    await fb.signOut(fb.auth);
    throw error;
  }
  location.replace("select.html");
}

function clearMessages() {
  setStatus("");
  form.querySelectorAll(".error").forEach((el) => (el.textContent = ""));
  form.querySelectorAll("input").forEach((el) => el.removeAttribute("aria-invalid"));
}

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
  $("password").value = $("confirm").value = "";
  clearMessages();
  if (moveFocus) $("title").focus();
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

async function submitForm(fb) {
  const email = $("email").value.trim();
  const password = $("password").value;

  if (view === "forgot") {
    await fb.sendPasswordResetEmail(fb.auth, email);
    setStatus("If that account exists, a reset link is on its way. Check spam too.");
  } else if (view === "signup") {
    const { user } = await fb.createUserWithEmailAndPassword(fb.auth, email, password);
    await fb.updateProfile(user, { displayName: $("name").value.trim() });
    await fb.sendEmailVerification(user);
    await fb.signOut(fb.auth);
    setStatus("Account created. Open the link we emailed you, then log in.");
  } else {
    const { user } = await fb.signInWithEmailAndPassword(fb.auth, email, password);
    if (user.emailVerified) return startSession(fb, user);
    await fb.sendEmailVerification(user);
    await fb.signOut(fb.auth);
    setStatus("Verify your email first. We sent a new link.", true);
  }
}

async function signInWithGoogle(fb) {
  const { user } = await fb.signInWithPopup(fb.auth, new fb.GoogleAuthProvider());
  if (isGmail(user.email)) return startSession(fb, user);
  await fb.signOut(fb.auth);
  setStatus("Please use a @gmail.com account.", true);
}

function togglePassword() {
  const show = $("password").type === "password";
  $("password").type = show ? "text" : "password";
  $("toggle").textContent = show ? "Hide" : "Show";
  $("toggle").setAttribute("aria-pressed", String(show));
  $("toggle").setAttribute("aria-label", show ? "Hide password" : "Show password");
}

form.addEventListener("submit", (event) => {
  event.preventDefault();
  if (validate()) run(submitForm);
});
$("google").addEventListener("click", () => {
  clearMessages();
  run(signInWithGoogle);
});
$("toggle").addEventListener("click", togglePassword);
// Fields stay read-only until used, so the browser does not autofill them.
["email", "password"].forEach((id) => {
  $(id).addEventListener("focus", () => ($(id).readOnly = false));
});
window.addEventListener("hashchange", () => showView(true));

showView(false);
session.then((current) => current?.user && location.replace("select.html"));
// Load early so the Google pop-up opens straight from the click (avoids blockers).
loadFirebase().catch(() => {});