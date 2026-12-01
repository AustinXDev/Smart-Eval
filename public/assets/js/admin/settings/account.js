import { get, post } from "../../services/http.js";
import { clearErrors, formatDate, handleError, setBusy, showErrors } from "./shared.js";

/** My Account: profile, password, trusted devices, PIN (super admin) and theme. */
export function initAccount() {
  initProfile();
  initPassword();
  initPin();
  initDevices();
  initAppearance();
}

const values = (form) => Object.fromEntries(new FormData(form).entries());

function initProfile() {
  const form = document.getElementById("profileForm");
  if (!form) return;

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    clearErrors(form);
    const data = values(form);
    const errors = {};
    if (data.full_name.trim().length < 2) errors.full_name = "Enter your full name (2–100 characters).";
    if (!/^\S+@\S+\.\S+$/.test(data.email.trim())) errors.email = "Enter a valid email address.";
    if (showErrors(form, errors)) return;

    const button = form.querySelector('[type="submit"]');
    setBusy(button, true);
    try {
      const result = await post("admin/settings/profile.php", data);
      const { full_name: name, email } = result.data;
      form.full_name.value = name;
      form.email.value = email;
      document.getElementById("profileName").textContent = name;
      document.getElementById("profileInitials").textContent = name
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0] ?? "")
        .join("")
        .toUpperCase();
      StatusModal.show("Saved", "Your profile was updated.", "success");
    } catch (error) {
      handleError(form, error);
    } finally {
      setBusy(button, false);
    }
  });
}

function initPassword() {
  const form = document.getElementById("passwordForm");
  if (!form) return;

  form.querySelector("[data-show-passwords]")?.addEventListener("change", (event) => {
    form.querySelectorAll('input[name$="password"]').forEach((input) => {
      input.type = event.target.checked ? "text" : "password";
    });
  });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    clearErrors(form);
    const data = values(form);
    const errors = {};
    if (!data.current_password) errors.current_password = "Enter your current password.";
    if (data.new_password.length < 8 || !/[A-Za-z]/.test(data.new_password) || !/\d/.test(data.new_password)) {
      errors.new_password = "Use 8–72 characters with at least one letter and one number.";
    } else if (data.new_password !== data.confirm_password) {
      errors.confirm_password = "The passwords do not match.";
    }
    if (showErrors(form, errors)) return;

    const button = form.querySelector('[type="submit"]');
    setBusy(button, true, "Changing…");
    try {
      await post("admin/settings/password.php", data);
      form.reset();
      StatusModal.show("Password changed", "Use your new password the next time you sign in.", "success");
    } catch (error) {
      if (/signed out/i.test(error.message || "")) {
        StatusModal.show("Signed out", error.message, "error");
        setTimeout(() => (window.location.href = `${window.BASE_URL}admin-login`), 2500);
        return;
      }
      handleError(form, error);
    } finally {
      setBusy(button, false);
    }
  });
}

function initPin() {
  const form = document.getElementById("pinForm");
  if (!form) return;

  form.querySelectorAll('input[inputmode="numeric"]').forEach((input) =>
    input.addEventListener("input", () => (input.value = input.value.replace(/\D/g, "").slice(0, 6))),
  );

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    clearErrors(form);
    const data = values(form);
    const errors = {};
    if (!data.account_password) errors.pin_password = "Enter your account password.";
    if (!/^\d{6}$/.test(data.pin)) errors.new_pin = "The PIN must be exactly 6 digits.";
    else if (data.pin !== data.pin_confirm) errors.new_pin = "The PINs do not match.";
    if (showErrors(form, errors)) return;

    const button = form.querySelector('[type="submit"]');
    setBusy(button, true);
    try {
      await post("admin/settings/pin.php", data);
      form.reset();
      button.querySelector("span").textContent = "Change PIN";
      delete button.dataset.label;
      StatusModal.show("PIN saved", "Use the new PIN to open Account Management.", "success");
    } catch (error) {
      handleError(form, error);
    } finally {
      setBusy(button, false);
    }
  });
}

/* ---------------- Trusted devices ---------------- */

function initDevices() {
  const list = document.getElementById("deviceList");
  const removeAll = document.getElementById("revokeAllDevices");
  if (!list) return;

  const empty = (text) => {
    const li = document.createElement("li");
    li.className = "px-5 py-6 text-center text-sm text-slate-500 sm:px-6";
    li.textContent = text;
    return li;
  };

  async function load() {
    try {
      const { data } = await get("admin/settings/devices.php");
      render(data.devices ?? []);
    } catch (error) {
      list.replaceChildren(empty(error.message || "Could not load your devices."));
    }
  }

  function render(devices) {
    removeAll.hidden = devices.length < 2;
    if (!devices.length) {
      list.replaceChildren(empty("No trusted devices. You'll get a verification code at every sign-in."));
      return;
    }
    list.replaceChildren(
      ...devices.map((device) => {
        const li = document.createElement("li");
        li.className = "flex items-start gap-3 px-5 py-3.5 sm:px-6";
        li.innerHTML = `
          <i class="fa-solid fa-display mt-1 w-4 text-center text-sm text-slate-400" aria-hidden="true"></i>
          <div class="min-w-0 flex-1">
            <p class="flex flex-wrap items-center gap-2 text-sm font-medium text-slate-800">
              <span class="truncate" data-name></span>
              ${device.is_current ? '<span class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-emerald-700">This browser</span>' : ""}
            </p>
            <p class="mt-0.5 text-xs text-slate-500" data-meta></p>
          </div>
          <button type="button" class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500" aria-label="Remove this device">
            <i class="fa-solid fa-trash-can text-sm" aria-hidden="true"></i>
          </button>`;
        li.querySelector("[data-name]").textContent = device.device_name;
        li.querySelector("[data-meta]").textContent =
          `Last used ${formatDate(device.last_used_at ?? device.created_at)} · expires ${formatDate(device.expires_at)}`;
        li.querySelector("button").addEventListener("click", () =>
          StatusModal.confirm(
            "Remove device",
            `Stop trusting "${device.device_name}"? It will need a verification code at the next sign-in.`,
            () => revoke({ device_id: device.device_id }),
          ),
        );
        return li;
      }),
    );
  }

  async function revoke(payload) {
    try {
      await post("admin/settings/revoke_device.php", payload);
      await load();
    } catch (error) {
      StatusModal.show("Error", error.message || "Could not remove the device.", "error");
    }
  }

  removeAll?.addEventListener("click", () =>
    StatusModal.confirm(
      "Remove all devices",
      "Stop trusting every browser? Each one will need a verification code at the next sign-in.",
      () => revoke({ all: true }),
    ),
  );

  load();
}

/* ---------------- Appearance ---------------- */

function initAppearance() {
  const choices = [...document.querySelectorAll("[data-theme-choice]")];
  if (!choices.length) return;

  const current = () =>
    window.SmartEvalTheme?.get() ?? (document.documentElement.dataset.theme === "dark" ? "dark" : "light");
  const sync = () => choices.forEach((b) => b.setAttribute("aria-checked", String(b.dataset.themeChoice === current())));

  choices.forEach((button) =>
    button.addEventListener("click", () => {
      window.SmartEvalTheme?.set(button.dataset.themeChoice);
      sync();
    }),
  );
  window.addEventListener("se:themechange", sync);
  sync();
}
