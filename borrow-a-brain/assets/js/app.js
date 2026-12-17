/**
 * Borrow a Brain – Vanilla JavaScript Controller (XAMPP PHP Version)
 */

(function () {
  'use strict';

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const baseUrl = (document.querySelector('meta[name="base-url"]')?.getAttribute('content') || '').replace(/\/$/, '');

  function appUrl(path) {
    const clean = path.replace(/^\/+/, '');
    return `${baseUrl}/${clean}`;
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function showToast(message) {
    const container = document.getElementById('toast-container');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3500);
  }

  const navToggle = document.getElementById('nav-toggle');
  const navMenu = document.getElementById('nav-menu');
  if (navToggle && navMenu) {
    navToggle.addEventListener('click', () => {
      const open = navMenu.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  document.querySelectorAll('.alert-close').forEach((btn) => {
    btn.addEventListener('click', () => btn.closest('.alert')?.remove());
  });

  function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.add('open');
  }

  function closeAllModals() {
    document.querySelectorAll('.modal-overlay.open').forEach((m) => m.classList.remove('open'));
  }

  document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
    trigger.addEventListener('click', () => openModal(trigger.getAttribute('data-modal-open')));
  });

  document.querySelectorAll('[data-modal-close]').forEach((btn) => {
    btn.addEventListener('click', closeAllModals);
  });

  document.querySelectorAll('.modal-overlay').forEach((overlay) => {
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) closeAllModals();
    });
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeAllModals();
  });

  document.querySelectorAll('.btn-edit-answer').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('edit-ans-id').value = btn.dataset.id || '';
      document.getElementById('edit-ans-body').value = btn.dataset.body || '';
      openModal('edit-answer-modal');
    });
  });

  document.querySelectorAll('.btn-edit-expertise').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('edit-exp-id').value = btn.dataset.id || '';
      document.getElementById('edit-exp-subject-label').textContent = btn.dataset.subject || '';
      document.getElementById('edit-exp-grade').value = btn.dataset.grade || '';
      document.getElementById('edit-exp-note').value = btn.dataset.note || '';
      openModal('edit-expertise-modal');
    });
  });

  document.querySelectorAll('.btn-edit-subject').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('edit-subj-id').value = btn.dataset.id || '';
      document.getElementById('edit-subj-name').value = btn.dataset.name || '';
      document.getElementById('edit-subj-code').value = btn.dataset.code || '';
      document.getElementById('edit-subj-year').value = btn.dataset.year || '1';
      document.getElementById('edit-subj-sem').value = btn.dataset.semester || '1';
      openModal('edit-subject-modal');
    });
  });

  document.querySelectorAll('.btn-leave-review').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('rev-request-id').value = btn.dataset.requestId || '';
      document.getElementById('rev-senior-label').textContent =
        `Reviewing ${btn.dataset.seniorName || 'Senior'} for ${btn.dataset.subject || ''}`;
      openModal('review-modal');
    });
  });

  document.querySelectorAll('[data-confirm]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      const msg = btn.getAttribute('data-confirm') || 'Are you sure?';
      if (btn.dataset.confirmed === '1') {
        btn.dataset.confirmed = '';
        return;
      }
      e.preventDefault();
      btn.dataset.confirmed = '1';
      const original = btn.textContent;
      btn.textContent = 'Confirm?';
      showToast(msg + ' Click again to confirm.');
      setTimeout(() => {
        btn.dataset.confirmed = '';
        btn.textContent = original;
      }, 3500);
    });
  });

  document.querySelectorAll('[data-tabs]').forEach((tabBar) => {
    const buttons = tabBar.querySelectorAll('.tab-btn');
    const activateTab = (tabId) => {
      buttons.forEach((b) => b.classList.toggle('active', b.dataset.tab === tabId));
      buttons.forEach((b) => {
        const panel = document.getElementById(b.dataset.tab);
        if (panel) panel.classList.toggle('active', b.dataset.tab === tabId);
      });
    };

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        activateTab(btn.dataset.tab);
        history.replaceState(null, '', `#${btn.dataset.tab}`);
      });
    });

    const hashId = window.location.hash.replace('#', '');
    if (hashId && document.getElementById(hashId)) {
      activateTab(hashId);
    }
  });

  const regRole = document.getElementById('reg-role');
  const regYear = document.getElementById('reg-year');
  if (regRole && regYear) {
    regRole.addEventListener('change', () => {
      regYear.value = regRole.value === 'senior' ? '3' : '1';
    });
  }

  document.querySelectorAll('form[data-validate="true"]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      let valid = true;
      form.querySelectorAll('input, textarea, select').forEach((field) => {
        const errorSpan = field.closest('.form-group')?.querySelector('.form-error');
        let message = '';
        const val = field.value.trim();

        if (field.hasAttribute('required') && val === '') {
          message = 'This field is required.';
        } else if (field.type === 'email' && val !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
          message = 'Please enter a valid email address.';
        } else if (field.hasAttribute('minlength')) {
          const min = parseInt(field.getAttribute('minlength'), 10);
          if (val.length > 0 && val.length < min) {
            message = `Must be at least ${min} characters.`;
          }
        } else if (field.dataset.match) {
          const target = form.querySelector(field.dataset.match);
          if (target && field.value !== target.value) {
            message = 'Passwords do not match.';
          }
        }

        if (message !== '') {
          valid = false;
          field.classList.add('is-invalid');
          if (errorSpan) errorSpan.textContent = message;
        } else {
          field.classList.remove('is-invalid');
          if (errorSpan) errorSpan.textContent = '';
        }
      });

      if (!valid) {
        e.preventDefault();
        showToast('Please fix the highlighted form fields.');
      }
    });
  });

  const seniorForm = document.getElementById('senior-filter-form');
  const seniorsGrid = document.getElementById('seniors-grid');
  if (seniorForm && seniorsGrid) {
    const qInput = document.getElementById('senior-q');
    const subSelect = document.getElementById('senior-subject');
    const ratSelect = document.getElementById('senior-rating');
    const resetBtn = document.getElementById('senior-reset-btn');
    let timer = null;

    const renderStarsHtml = (rating) => {
      const rounded = Math.round(rating * 2) / 2;
      let html = '<span class="stars-display">';
      for (let i = 1; i <= 5; i++) {
        const cls = rounded >= i ? 'filled' : rounded >= i - 0.5 ? 'half' : '';
        html += `<span class="star ${cls}">&#9733;</span>`;
      }
      return html + '</span>';
    };

    const loadSeniors = async () => {
      const params = new URLSearchParams({
        q: qInput.value.trim(),
        subject_id: subSelect.value,
        min_rating: ratSelect.value,
      });

      try {
        const res = await fetch(appUrl(`api/seniors_search.php?${params.toString()}`));
        const data = await res.json();
        if (!data.ok) return;

        if (data.seniors.length === 0) {
          seniorsGrid.innerHTML = `<div class="empty-state" style="grid-column: 1 / -1;"><h3>No Matching Seniors</h3><p>Try another subject or lower the minimum star rating filter.</p></div>`;
          return;
        }

        seniorsGrid.innerHTML = data.seniors.map((s) => {
          const avatar = s.avatar_url
            ? `<span class="avatar avatar-md"><img src="${escapeHtml(s.avatar_url)}" alt="${escapeHtml(s.name)}"></span>`
            : `<span class="avatar avatar-initials palette-${s.palette} avatar-md">${escapeHtml(s.initials)}</span>`;

          const badges = [
            s.is_verified ? '<span class="badge badge-verified">&#10003; Verified Senior</span>' : '',
            s.is_top_helper ? '<span class="badge badge-top-helper">&#9733; Top Helper</span>' : '',
          ].join('');

          const subjTags = s.subjects.length
            ? s.subjects.map((sb) => `<span class="badge badge-subject" title="${escapeHtml(sb.name)}">${escapeHtml(sb.code)}</span>`).join('')
            : '<span class="badge badge-subject">General Advice</span>';

          const bio = s.bio.length > 115 ? `${s.bio.slice(0, 115)}...` : s.bio;

          return `
            <article class="glass-card hover-glow">
              <div class="senior-meta">
                ${avatar}
                <div>
                  <h3 style="margin-bottom: 0.15rem; font-size: 1.08rem;">
                    <a href="${escapeHtml(appUrl(`senior-profile.php?id=${s.id}`))}">${escapeHtml(s.name)}</a>
                  </h3>
                  <small style="color: var(--text-secondary);">${escapeHtml(s.year_label)}</small>
                </div>
              </div>
              <div class="badge-row" style="margin-bottom: 0.75rem;">${badges}</div>
              <p style="font-size: 0.9rem; margin-bottom: 0.85rem;">${escapeHtml(bio)}</p>
              <div class="badge-row" style="margin-bottom: 0.9rem;">${subjTags}</div>
              <div class="senior-stats-row">
                <span>${renderStarsHtml(s.avg_rating)} (${s.review_count})</span>
                <span>&#9650; ${s.helpful_votes} votes</span>
              </div>
              <div style="margin-top: 1rem;">
                <a href="${escapeHtml(appUrl(`senior-profile.php?id=${s.id}`))}" class="btn btn-secondary btn-sm btn-block">View Profile &amp; Request</a>
              </div>
            </article>`;
        }).join('');
      } catch {
        showToast('Could not refresh seniors list.');
      }
    };

    qInput.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(loadSeniors, 240); });
    subSelect.addEventListener('change', loadSeniors);
    ratSelect.addEventListener('change', loadSeniors);
    resetBtn?.addEventListener('click', () => {
      qInput.value = '';
      subSelect.value = '0';
      ratSelect.value = '0';
      loadSeniors();
    });
  }

  const qFilterForm = document.getElementById('question-filter-form');
  const qList = document.getElementById('questions-list');
  if (qFilterForm && qList) {
    const qInput = document.getElementById('question-q');
    const subSelect = document.getElementById('question-subject');
    const statusSelect = document.getElementById('question-status');
    const resetBtn = document.getElementById('question-reset-btn');
    let timer = null;

    const loadQuestions = async () => {
      const params = new URLSearchParams({
        q: qInput.value.trim(),
        subject_id: subSelect.value,
        status: statusSelect.value,
      });

      try {
        const res = await fetch(appUrl(`api/questions_search.php?${params.toString()}`));
        const data = await res.json();
        if (!data.ok) return;

        if (data.questions.length === 0) {
          qList.innerHTML = `<div class="empty-state"><h3>No Matching Questions</h3><p>Try another keyword or clear your filters.</p></div>`;
          return;
        }

        qList.innerHTML = data.questions.map((q) => `
          <article class="glass-card hover-glow">
            <div class="card-header-flex" style="margin-bottom: 0.6rem; flex-wrap: wrap;">
              <div class="badge-row">
                <span class="badge badge-code">${escapeHtml(q.subject_code)}</span>
                <span class="badge badge-subject">${escapeHtml(q.subject_name)}</span>
                <span class="badge badge-status-${escapeHtml(q.status)}">${escapeHtml(q.status.charAt(0).toUpperCase() + q.status.slice(1))}</span>
              </div>
              <small style="color: var(--text-muted);">${escapeHtml(q.time_ago)}</small>
            </div>
            <h3 style="font-size: 1.2rem;">
              <a href="${escapeHtml(appUrl(`question-detail.php?id=${q.id}`))}">${escapeHtml(q.title)}</a>
            </h3>
            <p style="margin-bottom: 0.85rem;">${escapeHtml(q.excerpt)}</p>
            <div class="senior-stats-row" style="margin-top: 0;">
              <span>Asked by <strong>${escapeHtml(q.author_name)}</strong> (${escapeHtml(q.author_year)})</span>
              <span>${q.answer_count} answers</span>
            </div>
          </article>
        `).join('');
      } catch {
        showToast('Could not filter questions.');
      }
    };

    qInput.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(loadQuestions, 240); });
    subSelect.addEventListener('change', loadQuestions);
    statusSelect.addEventListener('change', loadQuestions);
    resetBtn?.addEventListener('click', () => {
      qInput.value = '';
      subSelect.value = '0';
      statusSelect.value = 'all';
      loadQuestions();
    });
  }

  document.querySelectorAll('.btn-vote[data-answer-id]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const answerId = parseInt(btn.dataset.answerId || '0', 10);
      if (!answerId) return;

      try {
        const res = await fetch(appUrl('api/vote_answer.php'), {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
          body: JSON.stringify({ answer_id: answerId }),
        });

        const data = await res.json();
        if (!res.ok || !data.ok) {
          showToast(data.error || 'Could not record vote.');
          return;
        }

        btn.classList.toggle('voted', Boolean(data.voted));
        const countEl = btn.querySelector('.vote-count');
        if (countEl) countEl.textContent = String(data.helpful_votes);
        showToast(data.voted ? 'Marked answer as helpful!' : 'Helpful vote removed.');
      } catch {
        showToast('Network error while voting.');
      }
    });
  });
})();
