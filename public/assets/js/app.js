/* AllocEdu browser enhancements. All requests remain same-origin. */
(() => {
  'use strict';
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

  const menuButton = $('[data-menu-toggle]');
  const navigation = $('[data-primary-nav]');
  if (menuButton && navigation) {
    menuButton.addEventListener('click', () => {
      const open = navigation.classList.toggle('is-open');
      menuButton.setAttribute('aria-expanded', String(open));
    });
  }

  $$('[data-dismiss]').forEach(button => button.addEventListener('click', () => {
    const alert = button.closest('[data-dismissible]');
    if (alert) alert.remove();
  }));

  $$('[data-print]').forEach(button => button.addEventListener('click', () => window.print()));

  $$('[data-confirm]').forEach(form => form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  }));

  const toast = (message, error = false) => {
    const region = $('[data-toast-region]');
    if (!region) return;
    const item = document.createElement('div');
    item.className = 'toast' + (error ? ' error' : '');
    item.setAttribute('role', 'status');
    item.textContent = message;
    region.appendChild(item);
    window.setTimeout(() => item.remove(), 5000);
  };

  $$('[data-demo-account]').forEach(button => button.addEventListener('click', () => {
    const email = $('[name="email"]');
    const password = $('[name="password"]');
    if (email) email.value = button.dataset.email || '';
    if (password) password.value = button.dataset.password || '';
    if (email) email.focus();
  }));

  // Administrator allocation form: narrow choices to the selected teacher's department.
  const allocationForm = $('[data-allocation-form]');
  if (allocationForm) {
    const teacher = $('[name="teacher_id"]', allocationForm);
    const subject = $('[name="subject_id"]', allocationForm);
    const classSelect = $('[name="class_id"]', allocationForm);
    const periods = $('[name="periods_per_week"]', allocationForm);
    const hint = $('[data-workload-hint]', allocationForm);
    const filterOptions = (select, department, preserve = true) => {
      if (!select) return;
      const previous = select.value;
      Array.from(select.options).forEach(option => {
        if (!option.value) return;
        const matches = !department || option.dataset.department === department;
        option.hidden = !matches;
        option.disabled = !matches;
      });
      if (preserve && previous && select.querySelector(`option[value="${CSS.escape(previous)}"]:not([disabled])`)) select.value = previous;
      else if (select.selectedOptions[0]?.disabled) select.value = '';
    };
    const update = (preserve = true) => {
      const selected = teacher?.selectedOptions[0];
      const department = selected?.dataset.department || '';
      filterOptions(subject, department, preserve);
      filterOptions(classSelect, department, preserve);
      if (periods && selected) periods.max = selected.dataset.max || '40';
      if (hint && selected) hint.textContent = `${selected.dataset.workload || '0'} of ${selected.dataset.max || '0'} active periods currently assigned. Server validates again on save.`;
      const subjectOption = subject?.selectedOptions[0];
      if (periods && subjectOption?.dataset.periods) {
        periods.max = subjectOption.dataset.periods;
        if (Number(periods.value) > Number(periods.max)) periods.value = periods.max;
      }
    };
    teacher?.addEventListener('change', () => update(false));
    subject?.addEventListener('change', () => {
      const selected = subject.selectedOptions[0];
      if (periods && selected?.dataset.periods) {
        periods.max = selected.dataset.periods;
        if (Number(periods.value) > Number(periods.max)) periods.value = periods.max;
      }
    });
    update(true);
  }

  const requestForm = $('[data-request-form]');
  if (requestForm) {
    const subject = $('[name="subject_id"]', requestForm);
    const periods = $('[name="periods_per_week"]', requestForm);
    const hint = $('[data-period-hint]', requestForm);
    const updatePeriods = () => {
      const option = subject?.selectedOptions[0];
      const required = Number(option?.dataset.periods || 0);
      if (periods && required) {
        periods.max = String(required);
        if (Number(periods.value) > required) periods.value = String(required);
      }
      if (hint) hint.textContent = required ? `This subject requires up to ${required} periods per week for the selected class.` : 'Select a subject to see its weekly period requirement.';
    };
    subject?.addEventListener('change', updatePeriods);
    updatePeriods();
  }

  // Same-origin JSON polling; no credential or allocation data leaves this local site.
  const statusCard = $('[data-status-card]');
  if (statusCard) {
    const id = statusCard.dataset.allocationId;
    const endpoint = statusCard.dataset.statusUrl;
    const badge = $('[data-live-status]', statusCard);
    const updated = $('[data-live-updated]', statusCard);
    let previousStatus = badge?.textContent.trim() || '';
    const checkStatus = async () => {
      if (document.hidden) return;
      try {
        const response = await fetch(endpoint, {headers: {'Accept': 'application/json'}, credentials: 'same-origin', cache: 'no-store'});
        if (response.status === 401) return;
        if (!response.ok) throw new Error('Status service unavailable');
        const data = await response.json();
        if (!data.success) return;
        if (badge) {
          badge.textContent = data.allocation.status_label;
          badge.className = `badge badge-${data.allocation.status_class}`;
        }
        if (updated) updated.textContent = `Updated ${data.allocation.updated_at}`;
        if (previousStatus && previousStatus !== data.allocation.status_label) toast(`Allocation ${data.allocation.reference}: ${data.allocation.status_label}`);
        previousStatus = data.allocation.status_label;
        statusCard.dataset.pollFailed = 'false';
      } catch (error) {
        if (statusCard.dataset.pollFailed !== 'true') toast('Live status is temporarily unavailable. Refresh to retry.', true);
        statusCard.dataset.pollFailed = 'true';
      }
    };
    window.setInterval(checkStatus, 15000);
    statusCard.dataset.pollFailed = 'false';
  }

  const adminLive = $('[data-live-admin]');
  if (adminLive) {
    const endpoint = adminLive.dataset.endpoint;
    const stamp = $('[data-live-time]', adminLive);
    const updateDashboard = async () => {
      if (document.hidden) return;
      try {
        const response = await fetch(endpoint, {headers: {'Accept': 'application/json'}, credentials: 'same-origin', cache: 'no-store'});
        if (!response.ok) throw new Error('Live service unavailable');
        const data = await response.json();
        if (!data.success) return;
        Object.entries(data.stats || {}).forEach(([key, value]) => {
          const target = $(`[data-stat="${key}"]`, adminLive);
          if (target) target.textContent = String(value);
        });
        if (stamp) stamp.textContent = `Live · checked ${data.server_time}`;
        adminLive.dataset.liveState = 'online';
      } catch (error) {
        if (stamp) stamp.textContent = 'Live update paused · page data remains available';
        adminLive.dataset.liveState = 'offline';
      }
    };
    window.setInterval(updateDashboard, 20000);
  }

  // Auto-submit only explicit filter controls; search still has a submit button.
  $$('[data-auto-submit]').forEach(select => select.addEventListener('change', () => select.form?.submit()));
})();
