{{-- Author: Lai Chee Kit · Module 4: filters apply by themselves.
     A dropdown applies as soon as it changes; the search box applies when the user stops typing.
     The Apply button stays for browsers without JavaScript. --}}
<script>
  document.querySelectorAll('form[data-auto-apply]').forEach((form) => {
    const apply = () => form.requestSubmit ? form.requestSubmit() : form.submit();
    let timer = null;

    form.querySelectorAll('select').forEach((select) => {
      select.addEventListener('change', () => {
        // A custom date range needs both dates first, so wait for them
        if (select.name === 'preset' && select.value === 'custom') {
          if (!form.elements.from?.value || !form.elements.to?.value) return;
        }
        apply();
      });
    });

    form.querySelectorAll('input[type=date]').forEach((input) => {
      input.addEventListener('change', () => {
        if (!form.elements.from.value || !form.elements.to.value) return;
        if (form.elements.preset) form.elements.preset.value = 'custom';
        apply();
      });
    });

    form.querySelectorAll('input[type=search], input[name=q]').forEach((input) => {
      let last = input.value;
      input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
          if (input.value.trim() === last.trim()) return;
          last = input.value;
          apply();
        }, 500);
      });
    });

    // After the page reloads from a search, keep typing where the user left off
    const q = form.elements.q;
    if (q && sessionStorage.getItem('m4-search-focus') === '1') {
      q.focus();
      q.setSelectionRange(q.value.length, q.value.length);
    }
    form.addEventListener('submit', () => {
      sessionStorage.setItem('m4-search-focus', document.activeElement === q ? '1' : '0');
    });
  });
</script>
