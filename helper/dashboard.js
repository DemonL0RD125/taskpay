// Sample data. Replace with tasks from MySQL (through PHP) later.
const SAMPLES = [
  ["Carry groceries up 3 floors", 150, "Help bring grocery bags from the gate to the 3rd floor."],
  ["Clean a swimming pool", 500, "Skim leaves and brush the sides of a small pool."],
  ["Tutor Grade 8 math", 250, "One hour of help with algebra homework."],
  ["Move boxes into a truck", 400, "Load about 15 packed boxes into a rented truck."],
  ["Line up to pay a water bill", 100, "Pay at the water office and bring back the receipt."],
  ["Clean a front yard", 300, "Sweep leaves and bag the trash."],
  ["Walk a dog", 120, "A 30-minute walk in the afternoon."],
  ["Wash a motorcycle", 80, "Soap, rinse and dry."],
  ["Buy medicine at the pharmacy", 90, "Pick up an order and deliver it."],
  ["Fix a leaking faucet", 350, "Replace the washer on a kitchen faucet."],
];
const PLACES = ["Brgy. San Isidro", "Poblacion", "Brgy. Mabini", "Brgy. Rizal"];
const POSTERS = ["Maria S.", "Jun D.", "Ana R.", "Paolo C."];

const tasks = Array.from({ length: 20 }, (_, i) => {
  const [title, amount, description] = SAMPLES[i % SAMPLES.length];
  return {
    title,
    amount: `₱${amount}`,
    description,
    location: PLACES[i % PLACES.length],
    date: `Jan ${(i % 20) + 2}, 2027`,
    payment: i % 2 ? "GCash" : "Cash on hand",
    poster: POSTERS[i % POSTERS.length],
    accepted: false,
  };
});

const $ = (id) => document.getElementById(id);
const dialog = $("dialog");
let selected; // { task, card }

function showAccepted(task) {
  $("accept").disabled = task.accepted;
  $("accept").textContent = task.accepted ? "Accepted" : "Accept task";
  $("d-status").textContent = task.accepted ? "Waiting for the poster to confirm." : "";
}

function openDetails(task, card) {
  selected = { task, card };
  for (const field of ["amount", "title", "description", "location", "date", "payment", "poster"]) {
    $(`d-${field}`).textContent = task[field];
  }
  showAccepted(task);
  dialog.showModal();
}

for (const task of tasks) {
  const card = $("card").content.firstElementChild.cloneNode(true);
  card.querySelector('[data-field="amount"]').textContent = task.amount;
  card.querySelector('[data-field="title"]').textContent = task.title;
  const button = card.querySelector("button");
  button.setAttribute("aria-label", `Details: ${task.title}, ${task.amount}`);
  button.addEventListener("click", () => openDetails(task, card));
  $("tasks").append(card);
}

$("accept").addEventListener("click", () => {
  selected.task.accepted = true;
  selected.card.querySelector('[data-field="state"]').hidden = false;
  showAccepted(selected.task);
});
$("close").addEventListener("click", () => dialog.close());
// A click on the dark backdrop also exits.
dialog.addEventListener("click", (event) => {
  if (event.target !== dialog) return;
  const box = dialog.getBoundingClientRect();
  const outside = event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom;
  if (outside) dialog.close();
});