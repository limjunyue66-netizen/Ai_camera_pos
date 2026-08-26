/**
 * POS camera, AI detect, cart, checkout
 */
(function () {
  const cart = []; // {id, name, sku, price, quantity, stock}
  let detectedItems = [];
  let stream = null;

  const els = {
    video: document.getElementById('cameraPreview'),
    canvas: document.getElementById('captureCanvas'),
    btnOpen: document.getElementById('btnOpenCamera'),
    btnCapture: document.getElementById('btnCapture'),
    upload: document.getElementById('imageUpload'),
    detectStatus: document.getElementById('detectStatus'),
    detectedList: document.getElementById('detectedList'),
    btnAddDetected: document.getElementById('btnAddDetected'),
    cartBody: document.getElementById('cartBody'),
    cartEmpty: document.getElementById('cartEmpty'),
    subtotalText: document.getElementById('subtotalText'),
    grandTotalText: document.getElementById('grandTotalText'),
    discountInput: document.getElementById('discountInput'),
    amountPaid: document.getElementById('amountPaid'),
    changeAmount: document.getElementById('changeAmount'),
    checkoutAlert: document.getElementById('checkoutAlert'),
    btnCheckout: document.getElementById('btnCheckout'),
    btnClear: document.getElementById('btnClearCart'),
    manualProduct: document.getElementById('manualProduct'),
    manualQty: document.getElementById('manualQty'),
    btnManualAdd: document.getElementById('btnManualAdd'),
  };

  function money(n) {
    return 'RM' + (Number(n) || 0).toFixed(2);
  }

  function getPaymentMethod() {
    const el = document.querySelector('input[name="payMethod"]:checked');
    return el ? el.value : 'cash';
  }

  function cartTotals() {
    const subtotal = cart.reduce((s, i) => s + i.price * i.quantity, 0);
    let discount = Math.max(0, Number(els.discountInput.value) || 0);
    if (discount > subtotal) discount = subtotal;
    const grand = Math.max(0, subtotal - discount);
    return { subtotal, discount, grand };
  }

  function updateChange() {
    const { grand } = cartTotals();
    const paid = Number(els.amountPaid.value) || 0;
    const method = getPaymentMethod();
    if (method === 'cash') {
      els.changeAmount.value = money(Math.max(0, paid - grand));
    } else {
      els.amountPaid.value = grand.toFixed(2);
      els.changeAmount.value = money(0);
    }
  }

  function renderCart() {
    const empty = document.getElementById('cartEmpty');
    els.cartBody.querySelectorAll('tr.cart-row').forEach((r) => r.remove());

    if (cart.length === 0) {
      if (empty) empty.classList.remove('d-none');
    } else {
      if (empty) empty.classList.add('d-none');
      cart.forEach((item, idx) => {
        const tr = document.createElement('tr');
        tr.className = 'cart-row';
        tr.innerHTML =
          '<td><div class="fw-semibold">' + escapeHtml(item.name) + '</div>' +
          '<div class="small text-muted">' + escapeHtml(item.sku) + '</div></td>' +
          '<td>' + money(item.price) + '</td>' +
          '<td><input type="number" min="1" max="' + item.stock + '" class="form-control form-control-sm cart-qty" data-idx="' + idx + '" value="' + item.quantity + '"></td>' +
          '<td>' + money(item.price * item.quantity) + '</td>' +
          '<td><button type="button" class="btn btn-sm btn-outline-danger cart-remove" data-idx="' + idx + '">&times;</button></td>';
        els.cartBody.appendChild(tr);
      });
    }

    const t = cartTotals();
    els.subtotalText.textContent = money(t.subtotal);
    els.grandTotalText.textContent = money(t.grand);
    updateChange();
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function addToCart(product, qty) {
    qty = Math.max(1, parseInt(qty, 10) || 1);
    const existing = cart.find((c) => c.id === product.id);
    if (existing) {
      const next = existing.quantity + qty;
      if (next > product.stock) {
        alert('Not enough stock for ' + product.name + '. Available: ' + product.stock);
        return;
      }
      existing.quantity = next;
    } else {
      if (qty > product.stock) {
        alert('Not enough stock for ' + product.name + '. Available: ' + product.stock);
        return;
      }
      cart.push({
        id: product.id,
        name: product.name,
        sku: product.sku,
        price: Number(product.price),
        quantity: qty,
        stock: product.stock,
      });
    }
    renderCart();
  }

  let detectDotTimer = null;

  function stopDetectDots() {
    if (detectDotTimer) {
      clearInterval(detectDotTimer);
      detectDotTimer = null;
    }
  }

  function showDetectLoading() {
    stopDetectDots();
    els.btnAddDetected.disabled = true;

    // Clear previous results, show waiting state
    els.detectedList.innerHTML =
      '<div class="detect-loading border rounded-3 p-4 text-center">' +
      '<div class="spinner-border text-brand mb-3" role="status" style="width:2.5rem;height:2.5rem;color:#0d6e6e;"></div>' +
      '<div class="detect-loading-text fw-bold fs-5 mb-1">Detecting<span class="detect-dots"></span></div>' +
      '<div class="text-muted">AI is checking your photo. Please wait...</div>' +
      '</div>';

    // Animated status line under the heading
    els.detectStatus.className = 'alert alert-info mb-2';
    els.detectStatus.classList.remove('d-none');
    let dots = 0;
    const renderDots = () => {
      dots = (dots % 6) + 1;
      const d = '.'.repeat(dots);
      els.detectStatus.textContent = 'Detecting' + d + ' matching product';
      const dotEl = els.detectedList.querySelector('.detect-dots');
      if (dotEl) dotEl.textContent = d;
    };
    renderDots();
    detectDotTimer = setInterval(renderDots, 400);
  }

  function showDetectResultStatus(message, type) {
    stopDetectDots();
    showAlert(els.detectStatus, message, type);
  }

  function renderDetected() {
    els.detectedList.innerHTML = '';
    if (!detectedItems.length) {
      els.detectedList.innerHTML =
        '<div class="detected-item not-found rounded border p-3">' +
        '<strong class="text-danger">Product not found</strong>' +
        '<div class="small text-muted mt-1">Try another photo or use Manual Add.</div>' +
        '</div>';
      els.btnAddDetected.disabled = true;
      return;
    }

    let anyFound = false;
    detectedItems.forEach((item, idx) => {
      const div = document.createElement('div');
      div.className = 'detected-item rounded border p-3 ' + (item.found ? 'found' : 'not-found');
      if (item.found) {
        anyFound = true;
        div.innerHTML =
          '<div class="d-flex justify-content-between gap-2 align-items-center">' +
          '<div>' +
          '<span class="badge text-bg-success mb-1">Matched</span>' +
          '<div><strong>' + escapeHtml(item.name) + '</strong></div>' +
          '<div class="small text-muted">' + escapeHtml(item.sku) + ' · ' + money(item.price) + ' · Stock ' + item.stock + '</div>' +
          '</div>' +
          '<input type="number" min="1" max="' + item.stock + '" class="form-control form-control-sm detect-qty" style="width:70px" data-idx="' + idx + '" value="' + item.quantity + '">' +
          '</div>';
      } else {
        div.innerHTML =
          '<span class="badge text-bg-danger mb-1">Not found</span>' +
          '<div><strong class="text-danger">Product not found</strong></div>' +
          '<div class="small">AI saw: ' + escapeHtml(item.ai_name) + ' (qty ' + item.quantity + ')</div>' +
          '<div class="small text-muted">Use Manual Add below to select the correct product.</div>';
      }
      els.detectedList.appendChild(div);
    });
    els.btnAddDetected.disabled = !anyFound;
  }

  async function openCamera() {
    hideAlert(els.detectStatus);
    try {
      if (stream) {
        stream.getTracks().forEach((t) => t.stop());
      }
      stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: { ideal: 'environment' } },
        audio: false,
      });
      els.video.srcObject = stream;
      els.video.classList.remove('d-none');
      els.btnCapture.disabled = false;
      els.detectedList.innerHTML = '<p class="text-muted small mb-0">Camera ready. Take a photo to detect products.</p>';
    } catch (err) {
      showAlert(els.detectStatus, 'Cannot open camera: ' + err.message + '. You can upload a photo instead.', 'warning');
    }
  }

  function captureFrame() {
    const video = els.video;
    if (!video.srcObject) {
      throw new Error('Camera is not open');
    }
    const canvas = els.canvas;
    canvas.width = video.videoWidth || 1280;
    canvas.height = video.videoHeight || 720;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    return canvas.toDataURL('image/jpeg', 0.85);
  }

  async function detectImage(dataUrlOrBlob) {
    // Keep live camera view — do not show captured photo again
    showDetectLoading();
    els.btnCapture.disabled = true;
    els.btnAddDetected.disabled = true;

    try {
      const fd = new FormData();
      fd.append('csrf_token', window.CSRF_TOKEN);
      if (typeof dataUrlOrBlob === 'string') {
        fd.append('image', dataUrlOrBlob);
      } else {
        fd.append('image', dataUrlOrBlob, 'upload.jpg');
      }

      const res = await fetch(window.APP_BASE + '/pos/api/detect.php', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': window.CSRF_TOKEN },
        body: fd,
      });
      const data = await res.json();
      if (!res.ok) {
        throw new Error(data.error || 'Detection failed');
      }

      detectedItems = data.items || [];
      renderDetected();
      const foundCount = detectedItems.filter((i) => i.found).length;
      const missing = detectedItems.length - foundCount;
      if (!detectedItems.length) {
        showDetectResultStatus('Result: Product not found', 'warning');
      } else if (foundCount && !missing) {
        showDetectResultStatus('Result: Matched ' + foundCount + ' product(s)', 'success');
      } else if (foundCount && missing) {
        showDetectResultStatus('Result: Matched ' + foundCount + ', Not found ' + missing, 'warning');
      } else {
        showDetectResultStatus('Result: Product not found', 'danger');
      }
    } catch (err) {
      stopDetectDots();
      showDetectResultStatus('Detect failed: ' + err.message, 'danger');
      detectedItems = [];
      els.detectedList.innerHTML =
        '<div class="detected-item not-found rounded border p-3">' +
        '<strong class="text-danger">Detect failed</strong>' +
        '<div class="small text-muted mt-1">Take another photo and try again.</div>' +
        '</div>';
      els.btnAddDetected.disabled = true;
    } finally {
      els.btnCapture.disabled = !stream;
    }
  }

  // Events
  els.btnOpen?.addEventListener('click', openCamera);

  els.btnCapture?.addEventListener('click', async () => {
    try {
      const dataUrl = captureFrame();
      await detectImage(dataUrl);
    } catch (err) {
      showAlert(els.detectStatus, err.message, 'danger');
    }
  });

  els.upload?.addEventListener('change', async (e) => {
    const file = e.target.files && e.target.files[0];
    if (!file) return;
    await detectImage(file);
    e.target.value = '';
  });

  els.detectedList?.addEventListener('change', (e) => {
    if (e.target.classList.contains('detect-qty')) {
      const idx = Number(e.target.dataset.idx);
      if (detectedItems[idx]) {
        detectedItems[idx].quantity = Math.max(1, parseInt(e.target.value, 10) || 1);
      }
    }
  });

  els.btnAddDetected?.addEventListener('click', () => {
    detectedItems.forEach((item, idx) => {
      if (!item.found) return;
      const qtyInput = els.detectedList.querySelector('.detect-qty[data-idx="' + idx + '"]');
      const qty = qtyInput ? parseInt(qtyInput.value, 10) : item.quantity;
      addToCart(
        { id: item.id, name: item.name, sku: item.sku, price: item.price, stock: item.stock },
        qty
      );
    });
    showAlert(els.detectStatus, 'Matched products added to cart.', 'success');
  });

  els.btnManualAdd?.addEventListener('click', () => {
    const opt = els.manualProduct.selectedOptions[0];
    if (!opt || !opt.value) {
      alert('Select a product first.');
      return;
    }
    addToCart(
      {
        id: Number(opt.value),
        name: opt.dataset.name,
        sku: opt.dataset.sku,
        price: Number(opt.dataset.price),
        stock: Number(opt.dataset.stock),
      },
      els.manualQty.value
    );
  });

  els.cartBody?.addEventListener('click', (e) => {
    if (e.target.classList.contains('cart-remove')) {
      const idx = Number(e.target.dataset.idx);
      cart.splice(idx, 1);
      renderCart();
    }
  });

  els.cartBody?.addEventListener('change', (e) => {
    if (e.target.classList.contains('cart-qty')) {
      const idx = Number(e.target.dataset.idx);
      let qty = Math.max(1, parseInt(e.target.value, 10) || 1);
      if (cart[idx]) {
        if (qty > cart[idx].stock) {
          qty = cart[idx].stock;
          e.target.value = qty;
          alert('Max stock is ' + cart[idx].stock);
        }
        cart[idx].quantity = qty;
        renderCart();
      }
    }
  });

  els.discountInput?.addEventListener('input', renderCart);
  els.amountPaid?.addEventListener('input', updateChange);
  document.querySelectorAll('input[name="payMethod"]').forEach((el) => {
    el.addEventListener('change', updateChange);
  });

  els.btnClear?.addEventListener('click', () => {
    if (cart.length && !confirm('Clear the cart?')) return;
    cart.length = 0;
    renderCart();
    hideAlert(els.checkoutAlert);
  });

  els.btnCheckout?.addEventListener('click', async () => {
    hideAlert(els.checkoutAlert);
    if (!cart.length) {
      showAlert(els.checkoutAlert, 'Cart is empty.', 'warning');
      return;
    }

    const t = cartTotals();
    const method = getPaymentMethod();
    let paid = Number(els.amountPaid.value) || 0;
    if (method === 'cash' && paid < t.grand) {
      showAlert(els.checkoutAlert, 'Cash received is less than grand total.', 'danger');
      return;
    }

    els.btnCheckout.disabled = true;
    els.btnCheckout.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';

    try {
      const res = await fetch(window.APP_BASE + '/pos/api/checkout.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': window.CSRF_TOKEN,
        },
        body: JSON.stringify({
          items: cart.map((c) => ({ id: c.id, quantity: c.quantity })),
          discount: t.discount,
          payment_method: method,
          amount_paid: paid,
        }),
      });
      const data = await res.json();
      if (!res.ok) {
        throw new Error(data.error || 'Checkout failed');
      }
      cart.length = 0;
      renderCart();
      showAlert(els.checkoutAlert, 'Checkout successful! Receipt: ' + data.receipt_no, 'success');
      window.location.href = data.receipt_url;
    } catch (err) {
      showAlert(els.checkoutAlert, err.message, 'danger');
    } finally {
      els.btnCheckout.disabled = false;
      els.btnCheckout.innerHTML = '<i class="bi bi-bag-check"></i> Checkout';
    }
  });

  // Stop camera when leaving
  window.addEventListener('beforeunload', () => {
    if (stream) stream.getTracks().forEach((t) => t.stop());
  });

  renderCart();
})();
