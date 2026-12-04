import { get, post } from "../../../services/http.js";
import { state, hasChanged } from "../modules/state.js";
import { renderHeaderInfo } from "../modules/render/header.js";
import { renderParticipationFunnel } from "../modules/render/funnel.js";
import { renderCharts } from "../modules/render/charts.js";
import { renderQuestionBreakDown } from "../modules/render/question_breakdown.js";
import { renderRanking } from "../modules/render/table.js";
import { renderHistoricalBanner } from "../modules/render/historical_banner.js";
import { renderAnalyticsOverview } from "../modules/render/overview.js";

function renderEmptyState() {
  renderAnalyticsOverview(null);
  renderHeaderInfo(null);
  renderParticipationFunnel(null);
  renderCharts(null);
  renderQuestionBreakDown(null);
  renderRanking(null);
  state.lastData = null;
}

export async function fetchAnalytics(deptParam, pidParam, renderTables = true) {
  if (state.isFetching) return null;

  state.isFetching = true;

  try {
    let url = `admin/analytics/analytics.php?dept=${deptParam}`;

    if (pidParam) {
      url += `&period_id=${pidParam}`;
    }

    const response = await get(url);

    if (response.status === "error") {
      throw new Error(`HTTP ${response.status}`);
    }

    const data = response.data;

    if (!data || Object.keys(data).length === 0 || data.error) {
      renderEmptyState();
      return null;
    }

    // Set state BEFORE table initialization
    state.isClosed = Boolean(data.is_closed);
    state.isActive = Boolean(data.period?.is_active);

    // ------------------------------------------------
    // Other analytics rendering
    // ------------------------------------------------

    if (data.period && hasChanged(data, "period")) {
      renderHeaderInfo(data, data.period);
    }

    if (hasChanged(data, "overview")) {
      renderAnalyticsOverview(data.overview);
    }

    if (data.funnel && hasChanged(data, "funnel")) {
      renderParticipationFunnel(data.funnel);
    }

    if (
      hasChanged(data, "mean_score_trend") ||
      hasChanged(data, "year_participation") ||
      hasChanged(data, "category_performance")
    ) {
      setTimeout(() => renderCharts(data), 50);
    }

    if (data.question_breakdown && hasChanged(data, "question_breakdown")) {
      renderQuestionBreakDown(data);
    }

    // ------------------------------------------------
    // Tables
    // ------------------------------------------------

    if (renderTables) {
      if (hasChanged(data, "teacher_ranking")) {
        renderRanking(data.teacher_ranking);
      }

    }

    renderHistoricalBanner();

    state.lastData = data;

    return data;
  } catch (error) {
    console.error("Error fetching analytics:", error);
    return null;
  } finally {
    state.isFetching = false;
  }
}

export async function notifyAll(department) {
  try {
    return await post("notification/notification.php", {
      department: department,
    });
  } catch (error) {
    return {
      status: "error",
      message: error.message,
    };
  }
}

export async function fetchHistory(department) {
  try {
    return await get(
      // The API reads ?department= (not ?dept=). Without it the API
      // returns every department's periods.
      `/api/admin/analytics/evaluation-history.php?department=${encodeURIComponent(department ?? "")}`,
    );
  } catch (error) {
    console.error("Error fetching history:", error);
    return {
      status: "error",
      message: error.message,
    };
  }
}
