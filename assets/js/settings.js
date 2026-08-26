document.getElementById('btnTestAi')?.addEventListener('click', async function () {
  const result = document.getElementById('aiTestResult');
  const btn = this;
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Testing...';
  hideAlert(result);

  try {
    const fd = new FormData();
    fd.append('csrf_token', window.CSRF_TOKEN);
    // Send current form values so admin can test before saving
    fd.append('gemini_api_key', document.getElementById('geminiApiKey').value);
    fd.append('gemini_model', document.getElementById('geminiModel').value);

    const data = await postForm(window.APP_BASE + '/api/test_gemini.php', fd);
    showAlert(result, data.message || 'Connection OK', 'success');
  } catch (err) {
    showAlert(result, err.message || 'Test failed', 'danger');
  } finally {
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-wifi"></i> Test AI Connection';
  }
});
