// Only logged-in users stay on this page.
const session = fetch("auth.php")
  .then((response) => (response.ok ? response.json() : null))
  .catch(() => null);

session.then((current) => {
  if (!current?.user) location.replace("index.html");
});

document.getElementById("logout").addEventListener("click", async () => {
  const current = await session;
  const response = await fetch("auth.php", {
    method: "POST",
    headers: { "Content-Type": "application/json", "X-CSRF-Token": current?.csrf ?? "" },
    body: JSON.stringify({ action: "logout" }),
  }).catch(() => null);

  if (!response?.ok) {
    document.getElementById("status").textContent = "Could not log out. Try again.";
    return;
  }
  location.replace("index.html");
});