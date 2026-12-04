import { escapeHTML } from "../../services/escape.js";
import { getRatingBadge } from "./utils.js";
import { state } from "../report_analytics/modules/state.js";
import { openModal, closeModal, showConfirmation } from "../../modal/modal.js";
import { fetchAnalytics } from "../report_analytics/api/api.js";
import { renderHistoricalBanner } from "../report_analytics/modules/render/historical_banner.js";
import { nameToInitials } from "./utils.js";
import { getAdjectiveRating } from "../report_analytics/modules/helpers/formatters.js";
import { get, post } from "../../services/http.js";
import { createDataTable } from "./datatable_config.js";

function tableEmptyState(title, description, icon) {
  return `
    <div class="flex min-h-48 flex-col items-center justify-center gap-3 px-6 py-8 text-center">
      <div class="flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400">
        <i class="fa-solid ${icon} text-lg" aria-hidden="true"></i>
      </div>
      <div>
        <p class="text-sm font-medium text-gray-600">${title}</p>
        <p class="mt-1 text-xs text-gray-400">${description}</p>
      </div>
    </div>
  `;
}

// ================================================================
// TEACHER RANKING (same table as production, 11-25-2026 version)
// Helpers below are used by the ranking table only.
// ================================================================

const analyticsTableUI = {
  header: "bg-indigo-50/60",
  cell: "px-4 py-3 align-middle border-b border-slate-100",
  action: `inline-flex h-9 w-9 items-center justify-center rounded-lg
    border border-slate-200 bg-white text-slate-600
    transition-colors hover:border-indigo-200 hover:bg-indigo-50
    hover:text-indigo-700 focus-visible:outline-none
    focus-visible:ring-2 focus-visible:ring-indigo-500`,
};

function tableText(value) {
  return escapeHTML(String(value ?? "—"));
}

function tableInitials(name) {
  return String(name ?? "")
    .trim()
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map(word => word.charAt(0))
    .join("")
    .toUpperCase() || "?";
}

function tablePerson(name, secondary) {
  return `
    <div class="flex min-w-0 items-center gap-3">
      <div class="flex h-10 w-10 shrink-0 items-center justify-center
                  rounded-xl bg-indigo-50 text-xs font-semibold
                  text-indigo-700">
        ${tableText(tableInitials(name))}
      </div>

      <div class="min-w-0">
        <p class="truncate text-sm font-semibold leading-5
                  text-slate-900" title="${tableText(name)}">
          ${tableText(name)}
        </p>
        <p class="mt-0.5 truncate text-xs text-slate-500"
           title="${tableText(secondary)}">
          ${tableText(secondary)}
        </p>
      </div>
    </div>
  `;
}

function tableBadge(label, color = "slate", icon = "") {
  const colors = {
    slate: "bg-slate-100 text-slate-700",
    green: "bg-emerald-50 text-emerald-700",
    amber: "bg-amber-50 text-amber-700",
    red: "bg-rose-50 text-rose-700",
    blue: "bg-blue-50 text-blue-700",
    violet: "bg-violet-50 text-violet-700",
  };

  return `
    <span class="inline-flex items-center justify-center gap-1.5
                 rounded-lg px-2.5 py-1.5 text-xs font-semibold
                 whitespace-nowrap ${colors[color] ?? colors.slate}">
      ${icon ? `<i class="fa-solid ${icon}" aria-hidden="true"></i>` : ""}
      ${tableText(label)}
    </span>
  `;
}

function analyticsHeader(thead) {
  thead.classList.add("bg-indigo-50/60");

  thead.querySelectorAll("th").forEach(th => {
    th.classList.add(
      "px-4", "py-3.5", "text-xs", "font-semibold",
      "text-slate-600", "whitespace-nowrap",
      "border-b", "border-indigo-100"
    );
  });
}

function analyticsRow(row) {
  row.classList.add("group", "transition-colors", "hover:bg-indigo-50/30");

  row.querySelectorAll("td").forEach(td => {
    td.classList.add(
      "px-4", "py-3", "align-middle",
      "border-b", "border-slate-100"
    );
  });
}



// Created through the shared createDataTable() (datatable_config.js) for the
// .se-datatable styling, scroll area and footer. Every option below is the
// production table's own; ordering is turned back on because the shared
// default switches it off and this table ranks by `order`.
export function initRankingTable() {
  const table = createDataTable("#tbl-ranking", {
    pageLength: 10,
    lengthChange: false,
    searching: true,
    ordering: true,

    language: {
      emptyTable: tableEmptyState(
        "No teacher rankings yet",
        "Ranked results will appear when evaluation data is available.",
        "fa-chart-column"
      ),
      zeroRecords: tableEmptyState(
        "No matching teachers",
        "Try adjusting your search.",
        "fa-magnifying-glass"
      ),
    },

    headerCallback: analyticsHeader,

    columns: [
      {
        title: "Rank",
        data: null,
        orderable: false,
        searchable: false,
        className: "text-center",
        render: (data, type) => {
          if (type !== "display") return "";
          return `<span class="rank-value"></span>`;
        },
      },

      {
        title: "Teacher",
        data: "employee_id",
        orderable: false,
        className: "min-w-56",
        render: (value, type, row) => {
          if (type !== "display") {
            return `${row.full_name ?? ""} ${value ?? ""}`;
          }

          return tablePerson(row.full_name, value);
        },
      },

      {
        title: "Mean Score",
        data: "mean_score",
        orderable: false,
        className: "text-center",
        render: (value, type) => {
          const score = Number(value);

          if (type !== "display") {
            return Number.isFinite(score) ? score : -1;
          }

          if (value == null || !Number.isFinite(score)) {
            return "—";
          }

          return `
            <span class="inline-flex items-baseline gap-1 rounded-lg
                         bg-violet-50 px-3 py-1.5 text-violet-800">
              <span class="text-sm font-bold tabular-nums">
                ${score.toFixed(2)}
              </span>
              <span class="text-xs font-medium text-violet-500">
                / 5.00
              </span>
            </span>
          `;
        },
      },

      {
        title: "Rating",
        data: "mean_score",
        orderable: false,
        className: "text-center",
        render: (value, type) => {
           const score = Number(value);

            if (value === null || value === "" ||
                !Number.isFinite(score)) {
              return type === "display"
                ? tableBadge("No Data", "slate")
                : "No Data";
            }
        
            const rating = getAdjectiveRating(score);
        
            if (type !== "display") {
              return rating;
            }
        
            const variants = {
              "Outstanding": {
                color: "green",
                icon: "fa-trophy",
              },
              "Very Satisfactory": {
                color: "blue",
                icon: "fa-circle-check",
              },
              "Satisfactory": {
                color: "slate",
                icon: "fa-check",
              },
              "Fair": {
                color: "amber",
                icon: "fa-minus",
              },
              "Poor": {
                color: "red",
                icon: "fa-circle-exclamation",
              },
            };
        
            const config = variants[rating];
        
            return tableBadge(
              rating,
              config.color,
              config.icon
            );
          },
      },

      {
        title: "Evaluators",
        data: "total_evaluated",
        orderable: false,
        className: "text-center",
        render: (value, type) => {
          const count = Number(value);

          if (type !== "display") {
            return Number.isFinite(count) ? count : 0;
          }

          return `
            <span class="inline-flex items-center justify-center gap-2
                         text-sm font-semibold tabular-nums text-slate-800">
              <i class="fa-solid fa-users text-xs text-indigo-400"
                 aria-hidden="true"></i>
              ${Number.isFinite(count) ? count.toLocaleString() : "—"}
            </span>
          `;
        },
      },

      {
        title: "Actions",
        data: null,
        orderable: false,
        searchable: false,
        className: "text-center",
        render: (data, type, row) => {
          if (type !== "display") return "";

          const teacherId = tableText(row.teacher_id);
          const teacherName = tableText(row.full_name);
          const mean = tableText(row.mean_score);

          return `
            <div class="flex items-center justify-center gap-2">
              <button
                type="button"
                class="comment-btn btn-view ${analyticsTableUI.action} cursor-pointer"
                data-id="${teacherId}"
                data-name="${teacherName}"
                data-mean="${mean}"
                title="View Comments"
                aria-label="View comments for ${teacherName}">
                <i class="fa-regular fa-comment-dots text-sm"
                   aria-hidden="true"></i>
              </button>

              <button
                type="button"
                class="btn-teacher-report ${analyticsTableUI.action} cursor-pointer"
                data-id="${teacherId}"
                data-name="${teacherName}"
                title="View Teacher Report"
                aria-label="View report for ${teacherName}">
                <i class="fa-regular fa-eye text-sm" aria-hidden="true"></i>
              </button>
            </div>
          `;
        },
      },
    ],

    order: [
      [2, "desc"],
      [4, "desc"],
    ],

    createdRow: analyticsRow,

    drawCallback: function () {
      const api = this.api();
      const page = api.page.info();

      api.rows({ page: "current" }).every(function (rowIndex, tableLoop, rowLoop) {
        const rank = page.start + rowLoop + 1;
        const cell = this.node()?.querySelector(".rank-value");

        if (!cell) return;

        const styles = {
          1: "bg-amber-50 text-amber-700",
          2: "bg-slate-100 text-slate-700",
          3: "bg-orange-50 text-orange-700",
        };

        const icons = {
          1: "fa-crown",
          2: "fa-medal",
          3: "fa-award",
        };

        cell.className = `
          rank-value inline-flex min-w-10 items-center justify-center
          gap-1.5 rounded-lg px-2.5 py-1.5
          text-xs font-bold tabular-nums
          ${styles[rank] ?? "bg-slate-50 text-slate-600"}
        `;

        cell.innerHTML = `
          ${icons[rank] ? `<i class="fa-solid ${icons[rank]}" aria-hidden="true"></i>` : ""}
          ${rank}
        `;
      });
    },
  });

  return table;
}



export function initNotEvaluatedTable() {
  const tableEl = "#tbl-not-evaluated";

  if ($.fn.DataTable.isDataTable(tableEl)) {
    return $(tableEl).DataTable();
  }

  return $("#tbl-not-evaluated").DataTable({
    pageLength: 8,
    lengthChange: false,
    searching: true,
    dom: "tip",
    language: {
      emptyTable: tableEmptyState(
        "No students awaiting evaluation",
        "All students have not yet completed their evaluation for this department and period.",
        "fa-clipboard-check",
      ),
      zeroRecords: tableEmptyState(
        "No matching students",
        "The current search does not match any students awaiting evaluation.",
        "fa-magnifying-glass",
      ),
    },
    columns: [
      {
        data: null,
        title: "Student ID",
        render: (v, type, row, meta) => `
          <div class="flex justify-center">
            <span class="rank-pill rank-n">${meta.row + 1}</span>
          </div>`,
      },
      {
        data: "full_name",
        title: "Student Name", // ✅ fixed from "Student"
        render: (v, _, row) => {
          const initials = v
            .split(" ")
            .map((w) => w[0])
            .join("")
            .slice(0, 2)
            .toUpperCase();
          return `
            <div class="flex items-center gap-2.5">
              <div class="avatar-init" style="background:#E6F1FB;color:#0C447C;">${escapeHTML(initials)}</div>
              <div class="flex flex-col">
                <span class="font-medium text-sm whitespace-nowrap">${escapeHTML(v)}</span>
                <span class="text-xs text-gray-400">${escapeHTML(row.student_id)}</span>
              </div>
            </div>`;
        },
      },
      {
        data: "email",
        title: "Email",
        render: (v) => `
          <div class="flex justify-center">
            <a href="mailto:${escapeHTML(v)}" class="text-xs text-blue-500 hover:underline whitespace-nowrap">${escapeHTML(v)}</a>
          </div>`,
      },
      {
        data: "program_name",
        title: "Program",
        render: (v) => `
          <div class="flex justify-center items-center">
            <span class="text-xs text-gray-500 whitespace-nowrap">${escapeHTML(v)}</span>
          </div>`,
      },
      {
        data: "notification_status",
        title: "Notification Status",
        orderable: true,
        render: (value, type) => {
          const statuses = {
            pending: {
              label: "Pending",
              classes: "bg-amber-50 text-amber-700 ring-amber-600/20",
              dot: "bg-amber-500",
            },
            processing: {
              label: "Processing",
              classes: "bg-blue-50 text-blue-700 ring-blue-600/20",
              dot: "bg-blue-500",
            },
            sent: {
              label: "Sent",
              classes: "bg-emerald-50 text-emerald-700 ring-emerald-600/20",
              dot: "bg-emerald-500",
            },
            failed: {
              label: "Failed",
              classes: "bg-red-50 text-red-700 ring-red-600/20",
              dot: "bg-red-500",
            },
            skipped: {
              label: "Skipped",
              classes: "bg-purple-50 text-purple-700 ring-purple-600/20",
              dot: "bg-purple-500",
            },
          };

          const key = String(value ?? "").toLowerCase();
          const status = statuses[key] ?? {
            label: "Not Notified",
            classes: "bg-slate-50 text-slate-600 ring-slate-500/20",
            dot: "bg-slate-400",
          };

          // Return plain text for sorting and filtering.
          if (type !== "display") {
            return status.label;
          }

          return `
          <div class="flex justify-center">
            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1
                        text-xs font-medium ring-1 ring-inset ${status.classes}">
              <span class="h-1.5 w-1.5 rounded-full ${status.dot}"></span>
              ${status.label}
            </span>
          </div>
        `;
        },
      },
    ],
    order: [[1, "asc"]],
  });
}

export function initAbandonedTable() {
  const tableEl = "#tbl-abandoned";

  if ($.fn.DataTable.isDataTable(tableEl)) {
    return $(tableEl).DataTable();
  }

  return $("#tbl-abandoned").DataTable({
    pageLength: 8,
    lengthChange: false,
    searching: true,
    dom: "tip",
    language: {
      emptyTable: tableEmptyState(
        "No incomplete students",
        "Incomplete evaluation students will appear here when available.",
        "fa-clipboard-check",
      ),
      zeroRecords: tableEmptyState(
        "No matching records",
        "Try adjusting your search to find a record.",
        "fa-magnifying-glass",
      ),
    },
    columns: [
      {
        data: null,
        title: "Student ID",
        render: (v, type, row, meta) => `
          <div class="flex justify-center">
            <span class="rank-pill rank-n">${meta.row + 1}</span>
          </div>`,
      },
      {
        data: "full_name",
        title: "Student Name",
        render: (v, _, row) => {
          const initials = v
            .split(" ")
            .map((w) => w[0])
            .join("")
            .slice(0, 2)
            .toUpperCase();
          return `
            <div class="flex items-center gap-2.5">
              <div class="avatar-init" style="background:#FEF3C7;color:#92400E;">${escapeHTML(initials)}</div>
              <div class="flex flex-col">
                <span class="font-medium text-sm whitespace-nowrap">${escapeHTML(v)}</span>
                <span class="text-xs text-gray-400">${escapeHTML(row.employee_id ?? "")}</span>
              </div>
            </div>`;
        },
      },
      {
        data: "email",
        title: "Email",
        render: (v) => `
          <a href="mailto:${escapeHTML(v)}" class="text-xs text-blue-500 hover:underline whitespace-nowrap">${escapeHTML(v)}</a>`,
      },
      {
        data: "program_name",
        title: "Program",
        render: (v) => `
          <div class="flex justify-center">
            <span class="text-xs text-gray-500 whitespace-nowrap">${escapeHTML(v)}</span>
          </div>`,
      },
      {
        data: null,
        title: "Status",
        orderable: false,
        render: () => `
          <div class="flex justify-center">
            <span class="badge-pill" style="background:#FEF3C7;border:0.5px solid #F59E0B;color:#92400E;">
              <span style="width:5px;height:5px;border-radius:50%;background:#F59E0B;flex-shrink:0;display:inline-block;margin-right:4px;"></span>
              Abandoned
            </span>
          </div>`,
      },
    ],
    order: [[1, "asc"]],
  });
}

export function initHistoryTable(periodId) {
  if ($.fn.DataTable.isDataTable("#tbl-history")) {
    $("#tbl-history").DataTable().destroy();
  }

  return $("#tbl-history").DataTable({
    pageLength: 5,
    lengthChange: false,
    searching: true,
    dom: "tip",
    language: {
      emptyTable: "No evaluation history found.",
      paginate: {
        previous: "Prev",
        next: "Next",
      },
    },
    columns: [
      {
        data: "academic_year",
        title: "Academic Year",
        render: (v) =>
          `<div class="flex items-center gap-2 justify-center">
            <span class="font-medium text-sm text-gray-700">${escapeHTML(v)}</span>
          </div>
          `,
      },
      {
        data: "semester",
        title: "Semester",
        render: (v) => `
        <div class="flex items-center gap-2 justify-center">
          <span class="text-sm text-gray-600">${escapeHTML(v)}</span>
        </div>
        `,
      },
      {
        data: "final_average",
        title: "Mean Score",
        render: (v) => `
          <div class="flex items-center gap-2 justify-center">
            <span class="font-bold text-gray-800">${Number(v || 0).toFixed(2)}</span>
          </div>`,
      },
      {
        data: "period_id",
        title: "Action",
        orderable: false,
        searchable: false,
        className: "text-center",
        render: function (v, type, row) {
          if (type !== "display") return v;

          const activePeriodId = new URLSearchParams(
            window.location.search,
          ).get("period_id");
          const isLoaded = String(v) === String(activePeriodId);

          return `
      <button 
        class="btn-load-period inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold
               ${
                 isLoaded
                   ? "bg-green-50 text-green-700 border border-green-200 cursor-default"
                   : "bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-600 hover:text-white hover:border-indigo-600 cursor-pointer"
               }
               transition-all duration-150"
        data-id="${escapeHTML(v)}"
        data-state="${isLoaded ? "loaded" : "idle"}"
        ${isLoaded ? "disabled" : ""}
        title="Load Historical Data"
      >
        ${
          isLoaded
            ? `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
               <polyline points="20 6 9 17 4 12"/>
             </svg>
             Loaded`
            : `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
               <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
               <circle cx="12" cy="12" r="3"/>
             </svg>
             Load Data`
        }
      </button>`;
        },
      },
    ],
    order: [[0, "desc"]],
  });
}

export function initTableButtonEvents(dept) {
  document.addEventListener("click", function (e) {
    const commentBtn = e.target.closest(".comment-btn");
    if (commentBtn) {
      const teacherId = commentBtn.dataset.id;
      const name = commentBtn.dataset.name;
      const mean = commentBtn.dataset.mean;
      const commentContainer = document.getElementById("comment-container");
      const initialEl = document.getElementById("initial");
      const nameEl = document.getElementById("tName");
      const meanEl = document.getElementById("mean");
      const exportEl = document.querySelector(".btn-export-comment");

      if (initialEl) {
        initialEl.textContent = nameToInitials(name);
      }

      if (nameEl) {
        nameEl.textContent = name;
      }

      if (meanEl) {
        meanEl.textContent = mean;
      }

      exportEl.dataset.id = teacherId;
      exportEl.dataset.name = name;

      if (commentContainer) {
        const currentPeriodId = new URLSearchParams(window.location.search).get(
          "period_id",
        );

        fetch(
          `/Smart-Eval/app/Controllers/reportAnalytics/AnalyticsController.php?action=teacherComments&teacher_id=${teacherId}&dept=${dept}&period_id=${currentPeriodId || ""}`,
        )
          .then((res) => res.json())
          .then((res) => {
            if (res.status === "success") {
              console.log(res.data);
              commentContainer.innerHTML = res.data
                .map(
                  (c) => `
                  <div class="bg-white hover:bg-gray-100 transition border border-gray-200 rounded-lg p-4" id="comment-card">
                    <p style="font-size:11px;color:#94A3B8;margin:0 0 8px;">Evaluator's comment</p>
                    <p id="comment" style="font-size:13px;color:#334155;line-height:1.65;margin:0;">${escapeHTML(c)}</p>
                    </div>
                  </div>`,
                )
                .join("");
            }
          });
      }

      openModal("commentModal");

      document.getElementById("closeComment").addEventListener("click", () => {
        closeModal("commentModal");
      });
    }

    const exportCommentBtn = e.target.closest(".btn-export-comment");
    if (exportCommentBtn) {
      const teacherId = exportCommentBtn.dataset.id;
      const name = exportCommentBtn.dataset.name;
      const currentPeriodId = new URLSearchParams(window.location.search).get(
        "period_id",
      );

      const url =
        `/Smart-Eval/app/Controllers/reportAnalytics/AnalyticsController.php?` +
        `action=exportComments` +
        `&teacher_id=${teacherId}` +
        `&period_id=${currentPeriodId || ""}` +
        `&dept=${dept}` +
        `&name=${encodeURIComponent(name)}`;

      window.location.href = url;
    }

    const viewBtn = e.target.closest(".btn-view");
    if (viewBtn) {
      const teacherId = viewBtn.dataset.id;
      return;
    }

    // View teacher report: opens the PDF in a new tab right away (no confirmation).
    const reportBtn = e.target.closest(".btn-teacher-report");
    if (reportBtn) {
      const teacherId = reportBtn.dataset.id;
      const name = reportBtn.dataset.name;

      const currentPeriodId = state.lastData?.period?.period_id;

      if (!currentPeriodId) {
        console.error("No evaluation period available for teacher report.");

        showConfirmation({
          title: "Report Unavailable",
          message: "No evaluation period is available for this report.",
          onConfirm: () => {},
        });

        return;
      }

      const url =
        `report/teacher-report` +
        `?teacher_id=${encodeURIComponent(teacherId)}` +
        `&period_id=${encodeURIComponent(currentPeriodId)}` +
        `&teacher_name=${encodeURIComponent(name)}`;

      window.open(url, "_blank", "noopener");
      return;
    }

    const loadBtn = e.target.closest(".btn-load-period");
    if (loadBtn) {
      if (
        loadBtn.dataset.state === "loaded" ||
        loadBtn.dataset.state === "loading"
      )
        return;

      const selectedId = loadBtn.dataset.id;

      document.querySelectorAll(".btn-load-period").forEach((b) => {
        if (b !== loadBtn) setLoadBtnState(b, "idle");
      });

      setLoadBtnState(loadBtn, "loading");

      const url = new URL(window.location.href);
      url.searchParams.set("period_id", selectedId);
      window.history.pushState({}, "", url);

      const safetyTimer = setTimeout(() => {
        setLoadBtnState(loadBtn, "loaded");
      }, 8000);

      fetchAnalytics(dept, selectedId)
        .then(() => {
          clearTimeout(safetyTimer);
          setLoadBtnState(loadBtn, "loaded");
          renderHistoricalBanner();
          closeModal("viewHistoryModal");
        })
        .catch(() => {
          clearTimeout(safetyTimer);
          setLoadBtnState(loadBtn, "idle");
        });

      return;
    }
  });
}

//loading helpers
function setLoadBtnState(btn, state) {
  btn.classList.remove(
    "bg-indigo-50",
    "text-indigo-700",
    "border-indigo-200",
    "hover:bg-indigo-600",
    "hover:text-white",
    "hover:border-indigo-600",
    "bg-green-50",
    "text-green-700",
    "border-green-200",
    "bg-gray-50",
    "text-gray-400",
    "border-gray-200",
    "cursor-pointer",
    "cursor-default",
    "cursor-not-allowed",
  );

  if (state === "idle") {
    btn.disabled = false;
    btn.dataset.state = "idle";
    btn.classList.add(
      "bg-indigo-50",
      "text-indigo-700",
      "border-indigo-200",
      "hover:bg-indigo-600",
      "hover:text-white",
      "hover:border-indigo-600",
      "cursor-pointer",
    );
    btn.innerHTML = `
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
        <circle cx="12" cy="12" r="3"/>
      </svg>
      Load Data`;
  } else if (state === "loading") {
    btn.disabled = true;
    btn.dataset.state = "loading";
    btn.classList.add(
      "bg-gray-50",
      "text-gray-400",
      "border-gray-200",
      "cursor-not-allowed",
    );
    btn.innerHTML = `
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="animate-spin">
        <path d="M21 12a9 9 0 1 1-6.219-8.56"/>
      </svg>
      Loading...`;
  } else if (state === "loaded") {
    btn.disabled = true;
    btn.dataset.state = "loaded";
    btn.classList.add(
      "bg-green-50",
      "text-green-700",
      "border-green-200",
      "cursor-default",
    );
    btn.innerHTML = `
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="20 6 9 17 4 12"/>
      </svg>
      Loaded`;
  }

  btn.dataset.state = state;
}
