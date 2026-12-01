import { post } from "../../services/http.js";
import { clearErrors, handleError, setBusy } from "./shared.js";

/**
 * Evaluation and Security tabs: one <form data-section> each. Controls are
 * [data-setting="key"][data-type="int|labels|starters"]. Values come from
 * window.SETTINGS_PAGE.sections[section] = { values, defaults }.
 */
export function initSections() {
  const sections = window.SETTINGS_PAGE?.sections ?? {};
  const forms = [...document.querySelectorAll("form[data-section]")];
  const controllers = forms.map((form) => createSection(form, sections[form.dataset.section]));

  window.addEventListener("beforeunload", (event) => {
    if (controllers.some((c) => c.isDirty())) {
      event.preventDefault();
      event.returnValue = "";
    }
  });

  return { isDirty: (section) => controllers.find((c) => c.section === section)?.isDirty() ?? false };
}

function createSection(form, config = { values: {}, defaults: {} }) {
  const section = form.dataset.section;
  const fields = [...form.querySelectorAll("[data-setting]")];
  const saveButton = form.querySelector('button[type="submit"]');
  const discardButton = form.querySelector("[data-discard]");
  const status = form.querySelector("[data-status]");
  let saved = structuredClone(config.values);

  /* ---------- read / write controls ---------- */

  function fill(values) {
    fields.forEach((field) => {
      const key = field.dataset.setting;
      const value = values[key];
      if (field.dataset.type === "int") field.querySelector("input").value = value ?? "";
      if (field.dataset.type === "labels")
        field.querySelectorAll("input[data-index]").forEach((input) => (input.value = value?.[input.dataset.index] ?? ""));
      if (field.dataset.type === "starters") renderStarters(field, value ?? []);
    });
    clearErrors(form);
    refresh();
  }

  function collect() {
    const values = {};
    fields.forEach((field) => {
      const key = field.dataset.setting;
      if (field.dataset.type === "int") {
        const raw = field.querySelector("input").value.trim();
        values[key] = /^\d+$/.test(raw) ? Number(raw) : raw;
      }
      if (field.dataset.type === "labels")
        values[key] = [...field.querySelectorAll("input[data-index]")].map((input) => input.value.trim());
      if (field.dataset.type === "starters")
        values[key] = [...field.querySelectorAll("[data-starter]")].map((item) => ({
          label: item.querySelector("[data-starter-label]").value.trim(),
          text: item.querySelector("[data-starter-text]").value.trim(),
        }));
    });
    return values;
  }

  const isDirty = () => JSON.stringify(collect()) !== JSON.stringify(saved);

  function refresh() {
    const dirty = isDirty();
    saveButton.disabled = !dirty;
    discardButton.disabled = !dirty;
    if (status) status.classList.toggle("text-amber-600", dirty);
    if (status && dirty) status.textContent = "You have unsaved changes.";
    else if (status && status.dataset.saved) status.textContent = status.dataset.saved;
  }
  if (status) status.dataset.saved = status.textContent;

  /* ---------- quick starters ---------- */

  function renderStarters(field, starters) {
    const list = field.querySelector("[data-starter-list]");
    list.replaceChildren(...starters.map((starter, i) => starterItem(starter, i)));
    syncStarters(field);
  }

  function starterItem(starter = { label: "", text: "" }) {
    const li = document.createElement("li");
    li.dataset.starter = "";
    li.className = "rounded-xl border border-slate-200 p-3 sm:p-4";
    li.innerHTML = `
      <div class="flex items-start gap-3">
        <span class="mt-2 flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-violet-100 text-[11px] font-bold text-violet-700" data-starter-number></span>
        <div class="grid min-w-0 flex-1 grid-cols-1 gap-3 sm:grid-cols-[220px_1fr]">
          <label class="block">
            <span class="se-label">Chip label</span>
            <input class="se-input" maxlength="30" data-starter-label placeholder="e.g. Clear explanations">
          </label>
          <label class="block">
            <span class="se-label">Comment text</span>
            <textarea class="se-textarea" style="min-height:72px" rows="2" maxlength="200" data-starter-text placeholder="Text placed in the comment box"></textarea>
          </label>
        </div>
        <button type="button" class="mt-6 rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500" data-starter-remove aria-label="Remove quick starter">
          <i class="fa-solid fa-trash-can text-sm" aria-hidden="true"></i>
        </button>
      </div>`;
    li.querySelector("[data-starter-label]").value = starter.label;
    li.querySelector("[data-starter-text]").value = starter.text;
    return li;
  }

  function syncStarters(field) {
    const items = field.querySelectorAll("[data-starter]");
    items.forEach((item, i) => {
      item.querySelector("[data-starter-number]").textContent = i + 1;
      item.querySelector("[data-starter-remove]").setAttribute("aria-label", `Remove quick starter ${i + 1}`);
    });
    field.querySelector("[data-starter-empty]").hidden = items.length > 0;
    field.querySelector("[data-starter-add]").hidden = items.length >= Number(field.dataset.max);
  }

  form.addEventListener("click", (event) => {
    const field = event.target.closest('[data-type="starters"]');
    if (!field) return;
    if (event.target.closest("[data-starter-add]")) {
      const item = starterItem();
      field.querySelector("[data-starter-list]").appendChild(item);
      syncStarters(field);
      item.querySelector("[data-starter-label]").focus();
      refresh();
    }
    const remove = event.target.closest("[data-starter-remove]");
    if (remove) {
      remove.closest("[data-starter]").remove();
      syncStarters(field);
      refresh();
    }
  });

  /* ---------- actions ---------- */

  form.addEventListener("input", refresh);

  discardButton.addEventListener("click", () => fill(saved));

  form.querySelector("[data-reset]").addEventListener("click", () =>
    StatusModal.confirm(
      "Restore defaults",
      "Fill this tab with the default values? Nothing changes until you click Save changes.",
      () => fill(config.defaults),
    ),
  );

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!isDirty()) return;
    clearErrors(form);
    setBusy(saveButton, true);
    try {
      const result = await post("admin/settings/save.php", { section, values: collect() });
      saved = result.data.values;
      if (status) status.dataset.saved = "Saved just now.";
      fill(saved);
      StatusModal.show("Settings saved", `${result.data.changed} setting${result.data.changed === 1 ? "" : "s"} updated.`, "success");
    } catch (error) {
      handleError(form, error);
    } finally {
      setBusy(saveButton, false);
      refresh();
    }
  });

  fill(saved);
  return { section, isDirty };
}
