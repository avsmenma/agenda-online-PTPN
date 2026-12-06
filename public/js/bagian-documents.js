(() => {
  const form = document.querySelector('[data-page-jump]');
  if (form) {
    const input = form.elements.page;
    const error = document.getElementById('bagianPageError');
    form.noValidate = true;
    form.addEventListener('submit', (event) => {
      const page = Number(input.value);
      const valid = input.value.trim() !== '' && Number.isInteger(page) && page >= 1 && page <= Number(form.dataset.lastPage);
      error.hidden = valid;
      input.setAttribute('aria-invalid', String(!valid));
      if (!valid) {
        event.preventDefault();
        error.textContent = `Masukkan nomor halaman antara 1 dan ${form.dataset.lastPage}.`;
        input.focus();
      }
    });
    input.addEventListener('input', () => {
      error.hidden = true;
      input.removeAttribute('aria-invalid');
    });
  }

  // Both search entry points submit independently; keep their text in sync.
  const searchFields = document.querySelectorAll('.bagian-documents-page input[name="search"]');
  searchFields.forEach((field) => field.addEventListener('input', () => {
    searchFields.forEach((other) => { if (other !== field) other.value = field.value; });
  }));
})();
