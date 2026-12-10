// ================================================================
// CHANGE END DATE (active period only)
// Opened by the calendar-plus button on an Active row (table.js).
// The server repeats every rule (api/evaluation/update_end_date.php):
// active period, at least 15 minutes from now, no overlap in the department.
// ================================================================

import { openModal, closeModal } from "../../../modal/modal.js";
import { updatePeriodEndDate } from "../api/api.js";
import { loadDashboard } from "../table.js";
import { setLoading } from "../../shared/Loader.js";

const MIN_REMAINING_MS = 15 * 60 * 1000;

const fmt = new Intl.DateTimeFormat(undefined, {
  month: "short",
  day: "numeric",
  year: "numeric",
  hour: "numeric",
  minute: "2-digit",
});

const byId = (id) => document.getElementById(id);

function parseDate(value) {
  if (!value) return null;
  const date = new Date(String(value).replace(" ", "T"));
  return Number.isNaN(date.getTime()) ? null : date;
}

/** Date -> "YYYY-MM-DDTHH:MM" in local time, for datetime-local inputs. */
function toInputValue(date) {
  const pad = (n) => String(n).padStart(2, "0");
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function showError(message) {
  const el = byId("endDateError");
  el.textContent = message;
  el.classList.toggle("hidden", !message);
}

/** Client-side check before asking the server (same rules, friendlier timing). */
function validate(value, start) {
  const end = parseDate(value);
  if (!end) return "Choose a new end date and time.";
  if (end.getTime() < Date.now() + MIN_REMAINING_MS) {
    return "The new end date must be at least 15 minutes from now.";
  }
  if (start && end <= start) return "The end date must be later than the start date.";
  return "";
}

let current = null;

export function openEndDateModal(button) {
  const start = parseDate(button.dataset.start);
  const end = parseDate(button.dataset.end);
  current = { id: button.dataset.id, start, end };

  byId("end_period_id").value = button.dataset.id;
  byId("endDatePeriodLabel").textContent = [button.dataset.dept, button.dataset.label]
    .filter(Boolean)
    .join(" · ");
  byId("endDateCurrentStart").textContent = start ? fmt.format(start) : "—";
  byId("endDateCurrentEnd").textContent = end ? fmt.format(end) : "—";

  const input = byId("end_date_input");
  input.min = toInputValue(new Date(Date.now() + MIN_REMAINING_MS));
  input.value = end ? toInputValue(end) : "";
  showError("");

  openModal("endDateModal");
  input.focus();
}

export function initEndDateForm() {
  const form = byId("endDateForm");
  if (!form) return;

  // Quick extend: add days to the date in the field (or the current end).
  form.addEventListener("click", (e) => {
    const quick = e.target.closest("[data-extend-days]");
    if (!quick) return;
    const input = byId("end_date_input");
    const base = parseDate(input.value) ?? current?.end ?? new Date();
    const next = new Date(base.getTime() + Number(quick.dataset.extendDays) * 86_400_000);
    input.value = toInputValue(next);
    showError("");
  });

  byId("end_date_input").addEventListener("input", () => showError(""));

  form.addEventListener("submit", (e) => {
    e.preventDefault();
    const value = byId("end_date_input").value;
    const problem = validate(value, current?.start);
    if (problem) return showError(problem);

    const newEnd = parseDate(value);
    if (current?.end && newEnd.getTime() === current.end.getTime()) {
      return showError("The end date is unchanged.");
    }

    const verb = current?.end && newEnd < current.end ? "shorten" : "extend";
    StatusModal.confirm(
      "Change End Date",
      `This will ${verb} the active evaluation period to ${fmt.format(newEnd)}. Continue?`,
      () => submit(form, value),
    );
  });
}

async function submit(form, value) {
  setLoading();
  try {
    const result = await updatePeriodEndDate(byId("end_period_id").value, value);

    if (result.status === "success") {
      closeModal("endDateModal");
      StatusModal.show("End Date Updated", result.message, "success");
      await loadDashboard();
    } else {
      // Keep the modal open so the admin can pick another date.
      showError(result.message || "The end date could not be updated.");
    }
  } catch (error) {
    console.error("Error while changing the end date", error);
    showError(error.message || "The end date could not be updated.");
  } finally {
    setLoading("", false);
  }
}
