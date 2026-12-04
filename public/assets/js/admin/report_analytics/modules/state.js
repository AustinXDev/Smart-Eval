export const urlParams = new URLSearchParams(window.location.search);
export const dept = urlParams.get("dept");
// period_id as it was when the page loaded. Loading a past period from View History
// changes the URL with pushState (no reload), so code that runs later must call
// currentPeriodId() instead.
export const periodId = urlParams.get("period_id");

/** The period shown right now (reads the URL each time). */
export function currentPeriodId() {
  const id = new URLSearchParams(window.location.search).get("period_id");
  return id && id !== "null" ? id : "";
}

export const state = {
  isFetching: false,
  isActive: false,
  isClosed: false,
  lastData: null,
  historyTable: null,
};

export const chartInstances = {
  trend: null,
  participation: null,
  category: null,
  ratingDistribution: null,
};

export const tableInstances = {
  ranking: null,
  not_evaluated: null,
  abandoned: null,
};

export function hasChanged(newData, key) {
  if (!state.lastData) return true;
  return JSON.stringify(state.lastData[key]) !== JSON.stringify(newData[key]);
}

export function destroyChart(key) {
  if (chartInstances[key]) {
    chartInstances[key].destroy();
    chartInstances[key] = null;
  }
}
