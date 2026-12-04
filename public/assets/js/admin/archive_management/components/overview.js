import { fetchOverview } from "../api/api.js";
import { byId, announce, setOptions } from "./ui.js";
import * as render from "./archiveRender.js";
import { countUp } from "../../shared/count_up.js";

let overviewRequest = 0;
export async function loadOverview() {
  const current = ++overviewRequest;
  byId("archive-overview").setAttribute("aria-busy", "true");
  try {
    const { data } = await fetchOverview();
    if (current !== overviewRequest) return;
    for (const element of document.querySelectorAll("[data-metric]")) {
      const value = data.metrics[element.dataset.metric];
      if (value === null || !Number.isFinite(Number(value))) {
        element.dataset.countValue = "0";
        element.textContent = value === null ? "Unavailable" : render.count(value);
      } else {
        // Same count-up as the other management pages.
        countUp(element, Number(value));
      }
    }
    renderBanner(data.metrics);
    setOptions("archive-year", data.filters.years, String, String);
    setOptions("archive-semester", data.filters.semesters, String, String);
    setOptions(
      "logs-period_id",
      data.filters.periods,
      (p) =>
        `#${p.period_id} · ${p.academic_year} · ${render.department(p.target_dept)}`,
      (p) => String(p.period_id),
    );
  } catch (error) {
    if (current !== overviewRequest) return;
    document.querySelectorAll("[data-metric]").forEach((el) => {
      el.textContent = "Unavailable";
    });
    renderBanner(null);
    announce(error.message + " Use Refresh to try again.", true);
  } finally {
    if (current === overviewRequest)
      byId("archive-overview").setAttribute("aria-busy", "false");
  }
}

// ================================================================
// BANNER: archive health chip and verified-backup coverage
// ================================================================

const fmt = new Intl.NumberFormat();
const num = (value) => (Number.isFinite(Number(value)) ? Number(value) : 0);

function setText(id, value) {
  const el = byId(id);
  if (el) el.textContent = value;
}

function setChip(tone, text) {
  const dot = byId("hero-chip-dot");
  if (dot) dot.className = `h-2 w-2 rounded-full ${tone}`;
  setText("hero-chip-text", text);
}

function renderBanner(metrics) {
  if (!metrics) {
    setChip("bg-rose-400", "Archive status unavailable");
    ["hero-rate", "hero-issues", "hero-recoveries"].forEach((id) => setText(id, "—"));
    return;
  }

  const periods = num(metrics.archived_periods);
  const verified = num(metrics.verified_backups);
  const issues = num(metrics.archive_issues);
  const rate = periods > 0 ? Math.min(100, Math.round((verified / periods) * 1000) / 10) : 0;

  setText("hero-rate", periods > 0 ? `${rate}%` : "—");
  setText("hero-verified", fmt.format(verified));
  setText("hero-periods", fmt.format(periods));
  setText("hero-issues", fmt.format(issues));
  setText("hero-recoveries", metrics.recovery_operations === null ? "—" : fmt.format(num(metrics.recovery_operations)));

  const bar = byId("hero-bar");
  if (bar) bar.style.width = `${rate}%`;
  byId("hero-track")?.setAttribute("aria-valuenow", String(Math.round(rate)));

  if (issues > 0) {
    setChip("bg-amber-400", `${fmt.format(issues)} archive issue${issues === 1 ? "" : "s"} need attention`);
  } else if (periods === 0) {
    setChip("bg-white/60", "No archived periods yet");
  } else {
    setChip("bg-emerald-400", "All archived periods are healthy");
  }
}
