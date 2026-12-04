import { post } from "../../services/http.js";
import { logout } from "../shared/logout.js";
import { initAccount } from "./account.js";
import { initSections } from "./sections.js";
import { setBusy } from "./shared.js";

/**
 * Settings page (views/admin/settings.view.php).
 * Tabs: My Account (everyone) · Evaluation · Security · System Information (super admin).
 * The open tab is kept in the URL hash (#security) so a reload stays on it.
 */

window.logout = logout;

initAccount();
if (window.SETTINGS_PAGE?.isSuper) {
  initSections();
  initTestEmail();
}
initTabs();

function initTabs() {
  const tabs = [...document.querySelectorAll("[data-tab]")];
  const panels = [...document.querySelectorAll("[data-panel]")];
  const crumb = document.getElementById("crumbTab");
  if (!tabs.length) return;

  function show(id, focus = false) {
    const tab = tabs.find((t) => t.dataset.tab === id) ?? tabs[0];
    tabs.forEach((t) => {
      const active = t === tab;
      t.setAttribute("aria-selected", String(active));
      t.tabIndex = active ? 0 : -1;
    });
    panels.forEach((panel) => (panel.hidden = panel.dataset.panel !== tab.dataset.tab));
    if (crumb) crumb.textContent = tab.textContent.trim();
    if (focus) tab.focus();
    history.replaceState(null, "", `#${tab.dataset.tab}`);
  }

  tabs.forEach((tab, index) => {
    tab.addEventListener("click", () => show(tab.dataset.tab));
    tab.addEventListener("keydown", (event) => {
      const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
      if (step) {
        event.preventDefault();
        show(tabs[(index + step + tabs.length) % tabs.length].dataset.tab, true);
      } else if (event.key === "Home" || event.key === "End") {
        event.preventDefault();
        show(tabs[event.key === "Home" ? 0 : tabs.length - 1].dataset.tab, true);
      }
    });
  });

  // Banner shortcuts (e.g. "View system information").
  document.querySelectorAll("[data-go-tab]").forEach((link) =>
    link.addEventListener("click", () => {
      show(link.dataset.goTab, true);
      document.getElementById("settingsTabs")?.scrollIntoView({ behavior: "smooth", block: "start" });
    }),
  );

  show(location.hash.slice(1) || "account");
}

function initTestEmail() {
  const button = document.getElementById("testEmailBtn");
  button?.addEventListener("click", async () => {
    setBusy(button, true, "Sending…");
    try {
      const result = await post("admin/settings/test_email.php", {});
      StatusModal.show("Test email sent", `Check the inbox of ${result.data.email}.`, "success");
    } catch (error) {
      StatusModal.show("Email not sent", error.message || "The test email could not be sent.", "error");
    } finally {
      setBusy(button, false);
    }
  });
}
