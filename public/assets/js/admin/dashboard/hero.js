// ================================================================
// EVALUATION BANNER (#hero)
//   active   : a period is running; counts down to its end date
//   upcoming : nothing running, one is scheduled; counts down to its start
//   none     : nothing running or scheduled; shows the last closed period
//
// Times come from the server as ISO 8601 with the +08:00 offset, and the
// clock is corrected by the server's generated_at, so the countdown is right
// even when the viewer's computer clock or time zone is off.
// ================================================================

const $ = (id) => document.getElementById(id);
const TZ = "Asia/Manila";

const dateFmt = new Intl.DateTimeFormat(undefined, { month: "short", day: "numeric", year: "numeric", timeZone: TZ });
const dateTimeFmt = new Intl.DateTimeFormat(undefined, {
  month: "short", day: "numeric", year: "numeric", hour: "numeric", minute: "2-digit", timeZone: TZ,
});

let timer = null;
let clockSkew = 0;        // server time - browser time, in ms
let boundaryFired = null; // target timestamp already reported to onBoundary
let lastSrMinute = null;

const now = () => Date.now() + clockSkew;

function toTime(iso) {
  const t = iso ? Date.parse(iso) : NaN;
  return Number.isNaN(t) ? null : t;
}

function setText(id, value) {
  const el = $(id);
  if (el && el.textContent !== value) el.textContent = value;
}

function show(id, visible, display = "inline-flex") {
  const el = $(id);
  if (!el) return;
  el.classList.toggle("hidden", !visible);
  el.classList.toggle(display, visible);
}

function range(startIso, endIso) {
  const s = toTime(startIso);
  const e = toTime(endIso);
  return s && e ? `${dateFmt.format(s)} – ${dateFmt.format(e)}` : "";
}

const CHIP = {
  live: { text: "Live now", dot: "bg-emerald-400", ping: true },
  closing: { text: "Closing", dot: "bg-amber-300", ping: false },
  upcoming: { text: "Upcoming", dot: "bg-amber-300", ping: false },
  none: { text: "Not running", dot: "bg-white/60", ping: false },
};

function setChip(kind) {
  const c = CHIP[kind];
  setText("hero-chip-text", c.text);
  $("hero-chip-dot").className = `relative inline-flex h-2 w-2 rounded-full ${c.dot}`;
  $("hero-chip-ping").classList.toggle("hidden", !c.ping);
}

function parts(ms) {
  const total = Math.max(0, Math.floor(ms / 1000));
  return {
    days: Math.floor(total / 86400),
    hours: Math.floor((total % 86400) / 3600),
    mins: Math.floor((total % 3600) / 60),
    secs: total % 60,
  };
}

const pad = (n) => String(n).padStart(2, "0");

function plural(n, word) {
  return `${n} ${word}${n === 1 ? "" : "s"}`;
}

function paintCountdown(target, srPrefix) {
  const p = parts(target - now());
  setText("cd-days", String(p.days));
  setText("cd-hours", pad(p.hours));
  setText("cd-mins", pad(p.mins));
  setText("cd-secs", pad(p.secs));

  // Screen readers: one update per minute, not per second.
  const minuteKey = `${p.days}:${p.hours}:${p.mins}`;
  if (minuteKey !== lastSrMinute) {
    lastSrMinute = minuteKey;
    setText(
      "hero-sr",
      `${srPrefix} ${plural(p.days, "day")}, ${plural(p.hours, "hour")} and ${plural(p.mins, "minute")}.`,
    );
  }
}

function paintProgress(start, end) {
  const total = end - start;
  if (!(total > 0)) {
    show("hero-progress", false, "block");
    return;
  }
  const elapsed = Math.min(Math.max(now() - start, 0), total);
  const pct = Math.round((elapsed / total) * 100);
  const dayMs = 86_400_000;
  const totalDays = Math.max(1, Math.ceil(total / dayMs));
  const day = Math.min(totalDays, Math.max(1, Math.ceil(elapsed / dayMs)));

  show("hero-progress", true, "block");
  setText("hero-progress-text", `Day ${day} of ${totalDays}`);
  setText("hero-progress-pct", `${pct}% elapsed`);
  $("hero-progress-bar").style.width = `${pct}%`;
  $("hero-progress-track").setAttribute("aria-valuenow", String(pct));
}

function stopTimer() {
  if (timer) clearInterval(timer);
  timer = null;
}

// Runs every second while a countdown is shown.
function startTimer(tick) {
  stopTimer();
  tick();
  timer = setInterval(tick, 1000);
}

function reportBoundary(target, onBoundary) {
  if (boundaryFired === target) return;
  boundaryFired = target;
  // Give the scheduler a moment to open/close the period, then reload.
  setTimeout(() => onBoundary?.(), 5000);
}

function renderActive(period, onBoundary) {
  const start = toTime(period.start_iso);
  const end = toTime(period.end_iso);

  $("hero").dataset.state = "active";
  setText("hero-label", "Active evaluation");
  setText("hero-title", `A.Y. ${period.academic_year}`);
  setText(
    "hero-sub",
    [period.semester, range(period.start_iso, period.end_iso), period.is_forced ? "Opened manually" : ""]
      .filter(Boolean)
      .join(" · "),
  );

  show("hero-count", Boolean(end), "block");
  show("hero-action-monitor", true);
  show("hero-action-schedule", false);
  show("hero-action-manage", true);

  if (!end) {
    setChip("live");
    show("hero-progress", false, "block");
    return;
  }

  setText("hero-count-label", "Ends in");
  setText("hero-count-foot", `Closes ${dateTimeFmt.format(end)}`);

  startTimer(() => {
    const ended = now() >= end;

    // The scheduler closes every period (manual ones too) after its end date.
    if (ended) {
      setChip("closing");
      setText("hero-count-label", "Period ended");
      setText("hero-count-foot", "Closing and saving results shortly");
      reportBoundary(end, onBoundary);
    } else {
      setChip("live");
    }

    paintCountdown(end, "Evaluation ends in");
    if (start) paintProgress(start, end);
  });
}

function renderUpcoming(next, onBoundary) {
  const start = toTime(next.start_iso);

  $("hero").dataset.state = "upcoming";
  setChip("upcoming");
  setText("hero-label", "Next evaluation");
  setText("hero-title", `A.Y. ${next.academic_year}`);
  setText("hero-sub", [next.semester, range(next.start_iso, next.end_iso)].filter(Boolean).join(" · "));

  show("hero-progress", false, "block");
  show("hero-count", Boolean(start), "block");
  show("hero-action-monitor", false);
  show("hero-action-schedule", false);
  show("hero-action-manage", true);

  if (!start) return;

  setText("hero-count-label", "Starts in");
  setText("hero-count-foot", `Opens ${dateTimeFmt.format(start)}`);

  startTimer(() => {
    if (now() >= start) {
      setText("hero-count-label", "Starting now");
      setText("hero-count-foot", "Opening the evaluation period");
      reportBoundary(start, onBoundary);
    }
    paintCountdown(start, "Next evaluation starts in");
  });
}

function renderNone(last) {
  stopTimer();

  $("hero").dataset.state = "none";
  setChip("none");
  setText("hero-label", "Evaluation period");
  setText("hero-title", "No active evaluation");

  const lastEnd = last ? toTime(last.end_iso) : null;
  setText(
    "hero-sub",
    last
      ? `Last evaluation: A.Y. ${last.academic_year} · ${last.semester}${lastEnd ? `, ended ${dateFmt.format(lastEnd)}` : ""}`
      : "No evaluation period has been scheduled yet.",
  );
  setText("hero-sr", "No evaluation is running and none is scheduled.");

  show("hero-progress", false, "block");
  show("hero-count", false, "block");
  show("hero-action-monitor", false);
  show("hero-action-schedule", true);
  show("hero-action-manage", false);
}

/**
 * @param {object}   data          dashboard API data (period, schedule, generated_at)
 * @param {Function} onBoundary    called once when a countdown reaches zero
 */
export function renderHero(data, onBoundary) {
  if (!$("hero")) return;

  const serverNow = toTime(data?.generated_at);
  clockSkew = serverNow ? serverNow - Date.now() : 0;
  lastSrMinute = null;

  if (data?.period) {
    renderActive(data.period, onBoundary);
  } else if (data?.schedule?.upcoming) {
    renderUpcoming(data.schedule.upcoming, onBoundary);
  } else {
    renderNone(data?.schedule?.last ?? null);
  }
}
