// Small helpers shared by the Settings page modules.
// StatusModal is loaded globally (common/modal.js).

/** Shows server field errors ({field: message}) next to [data-error-for] in the form. */
export function showErrors(root, errors = {}) {
  clearErrors(root);
  let first = null;
  for (const [field, message] of Object.entries(errors)) {
    const slot = root.querySelector(`[data-error-for="${CSS.escape(field)}"]`);
    if (!slot) continue;
    slot.textContent = message;
    slot.hidden = false;
    const holder = slot.closest("[data-setting]") ?? slot.parentElement;
    holder?.querySelectorAll("input, textarea, select").forEach((el) => el.setAttribute("aria-invalid", "true"));
    first ??= holder?.querySelector("input, textarea, select");
  }
  first?.focus({ preventScroll: false });
  return Boolean(first);
}

export function clearErrors(root) {
  root.querySelectorAll("[data-error-for]").forEach((slot) => {
    slot.hidden = true;
    slot.textContent = "";
  });
  root.querySelectorAll('[aria-invalid="true"]').forEach((el) => el.removeAttribute("aria-invalid"));
}

/** Disables a submit button and swaps its <span> text while a request runs. */
export function setBusy(button, busy, label = "Saving…") {
  if (!button) return;
  const text = button.querySelector("span");
  button.disabled = busy;
  if (!text) return;
  if (busy) {
    button.dataset.label ??= text.textContent;
    text.textContent = label;
  } else if (button.dataset.label) {
    text.textContent = button.dataset.label;
    delete button.dataset.label;
  }
}

/** Field errors → inline; anything else → error modal. */
export function handleError(root, error) {
  if (error?.status === 422 && error.data?.errors && showErrors(root, error.data.errors)) return;
  StatusModal.show("Error", error?.message || "Something went wrong. Please try again.", "error");
}

export function formatDate(value) {
  if (!value) return "—";
  const date = new Date(String(value).replace(" ", "T"));
  return Number.isNaN(date.getTime())
    ? String(value)
    : date.toLocaleString(undefined, { month: "short", day: "numeric", year: "numeric", hour: "numeric", minute: "2-digit" });
}
