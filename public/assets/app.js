// Limits the number of checked boxes
document.querySelectorAll('[data-max]').forEach(group => group.addEventListener('change', e => {
  if (group.querySelectorAll(':checked').length > group.dataset.max) e.target.checked = false;
}));
// Asks for confirmation before deleting
document.querySelectorAll('[data-confirm]').forEach(form => form.addEventListener('submit', e => {
  if (!confirm(form.dataset.confirm)) e.preventDefault();
}));
