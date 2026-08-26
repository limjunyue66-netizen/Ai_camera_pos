/* Shared JS helpers */
function showAlert(el, message, type) {
  if (!el) return;
  el.className = 'alert alert-' + (type || 'info');
  el.textContent = message;
  el.classList.remove('d-none');
}

function hideAlert(el) {
  if (!el) return;
  el.classList.add('d-none');
}

async function postForm(url, formData) {
  if (window.CSRF_TOKEN && !formData.has('csrf_token')) {
    formData.append('csrf_token', window.CSRF_TOKEN);
  }
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': window.CSRF_TOKEN || '' },
    body: formData,
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    throw new Error(data.error || 'Request failed');
  }
  return data;
}

function formatMoney(amount) {
  const n = Number(amount) || 0;
  return 'RM' + n.toFixed(2);
}
