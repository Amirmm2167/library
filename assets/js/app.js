// ================================================================
// کتابخانه آنلاین — JavaScript اصلی
// ================================================================

document.addEventListener('DOMContentLoaded', function () {

  // ---- سایدبار موبایل ----
  const sidebar    = document.querySelector('.sidebar');
  const menuToggle = document.querySelector('.menu-toggle');
  if (menuToggle && sidebar) {
    menuToggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', e => {
      if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
        sidebar.classList.remove('open');
      }
    });
  }

  // ---- مودال‌ها ----
  document.querySelectorAll('[data-modal-open]').forEach(btn => {
    btn.addEventListener('click', () => {
      const modal = document.getElementById(btn.dataset.modalOpen);
      if (modal) modal.classList.add('is-open');
    });
  });
  document.querySelectorAll('[data-modal-close], .modal-overlay').forEach(el => {
    el.addEventListener('click', function (e) {
      if (e.target === this || el.matches('[data-modal-close]')) {
        el.closest('.modal-overlay')?.classList.remove('is-open');
      }
    });
  });

  // ---- نوع امانت: انتخاب ----
  const loanTypeCards = document.querySelectorAll('.loan-type-card');
  const loanTypeInput = document.getElementById('loan_type_input');
  const loanForms     = document.querySelectorAll('[data-loan-form]');

  function showLoanForm(type) {
    loanForms.forEach(f => {
      f.style.display = f.dataset.loanForm === type ? 'block' : 'none';
    });
  }

  if (loanTypeCards.length) {
    loanTypeCards.forEach(card => {
      card.addEventListener('click', () => {
        loanTypeCards.forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        const type = card.dataset.type;
        if (loanTypeInput) loanTypeInput.value = type;
        showLoanForm(type);
      });
    });
    // نمایش اولیه
    const firstCard = loanTypeCards[0];
    if (firstCard) firstCard.click();
  }

  // ---- حذف با تأیید ----
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', function (e) {
      if (!confirm(this.dataset.confirm || 'آیا مطمئن هستید؟')) e.preventDefault();
    });
  });

  // ---- Auto-dismiss alert ----
  document.querySelectorAll('.alert[data-auto-dismiss]').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .4s';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 400);
    }, parseInt(el.dataset.autoDismiss) || 4000);
  });

  // ---- تب‌ها ----
  document.querySelectorAll('.tabs').forEach(tabs => {
    tabs.querySelectorAll('.tab[data-target]').forEach(tab => {
      tab.addEventListener('click', function (e) {
        e.preventDefault();
        tabs.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
        const targetId = this.dataset.target;
        document.querySelectorAll('.tab-panel').forEach(panel => {
          panel.style.display = panel.id === targetId ? 'block' : 'none';
        });
      });
    });
  });

  // ---- پیش‌نمایش تصویر ----
  const coverInput   = document.getElementById('cover_input');
  const coverPreview = document.getElementById('cover_preview');
  if (coverInput && coverPreview) {
    coverInput.addEventListener('change', function () {
      if (this.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
          coverPreview.src  = e.target.result;
          coverPreview.style.display = 'block';
        };
        reader.readAsDataURL(this.files[0]);
      }
    });
  }

  // ---- نوتیف تعداد ----
  function formatNum(n) {
    return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }
  document.querySelectorAll('[data-format-num]').forEach(el => {
    const n = parseInt(el.textContent.replace(/,/g, ''));
    if (!isNaN(n)) el.textContent = formatNum(n);
  });

  // ---- بستن مودال با Escape ----
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-overlay.is-open').forEach(m => m.classList.remove('is-open'));
    }
  });

});
