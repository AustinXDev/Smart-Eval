<!-- Change the end date of the ACTIVE evaluation period (components/periodEndDate.js).
     Only the end date can change; the server also blocks overlaps with other
     scheduled periods of the same department. -->
<div id="endDateModal" class="se-modal hidden" role="dialog" aria-modal="true" aria-labelledby="endDateTitle">
  <div class="se-modal__panel se-modal__panel--md">

    <header class="se-modal__header">
      <span class="se-modal__icon" aria-hidden="true">
        <i class="fa-solid fa-calendar-plus"></i>
      </span>
      <div class="se-modal__heading">
        <h2 id="endDateTitle" class="se-modal__title">Change End Date</h2>
        <p class="se-modal__subtitle" id="endDatePeriodLabel">Active evaluation period</p>
      </div>
      <button type="button" data-close-modal="endDateModal" class="se-modal__close" aria-label="Close">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
      </button>
    </header>

    <form id="endDateForm" class="se-modal__form" novalidate>
      <input type="hidden" name="period_id" id="end_period_id">

      <div class="se-modal__body">

        <section class="se-modal__section">
          <h3 class="se-modal__section-title">Current schedule</h3>
          <div class="se-grid">
            <div>
              <p class="se-label">Started</p>
              <p id="endDateCurrentStart" class="text-sm font-semibold text-slate-800">—</p>
            </div>
            <div>
              <p class="se-label">Ends</p>
              <p id="endDateCurrentEnd" class="text-sm font-semibold text-slate-800">—</p>
            </div>
          </div>
        </section>

        <section class="se-modal__section">
          <h3 class="se-modal__section-title">New end date</h3>
          <p class="se-modal__section-hint">
            You can extend or shorten the period. The start date, department, semester and question set stay the same.
          </p>

          <label for="end_date_input" class="se-label">End Date &amp; Time <span class="se-required">*</span></label>
          <input type="datetime-local" id="end_date_input" name="end_date" class="se-input" required>

          <div class="mt-3 flex flex-wrap gap-2" role="group" aria-label="Quick extend">
            <button type="button" data-extend-days="1" class="se-btn se-btn--secondary">+1 day</button>
            <button type="button" data-extend-days="3" class="se-btn se-btn--secondary">+3 days</button>
            <button type="button" data-extend-days="7" class="se-btn se-btn--secondary">+1 week</button>
          </div>

          <p class="se-help" id="endDateRule">
            Must be at least 15 minutes from now and must not overlap another scheduled period for this department.
          </p>
          <p class="se-help hidden text-rose-600" id="endDateError" role="alert"></p>
        </section>

      </div>

      <footer class="se-modal__footer">
        <button type="button" data-close-modal="endDateModal" class="se-btn se-btn--secondary">Cancel</button>
        <button type="submit" class="se-btn se-btn--primary">
          <i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i>
          Save End Date
        </button>
      </footer>
    </form>

  </div>
</div>
