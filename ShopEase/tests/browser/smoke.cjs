const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { spawn } = require('node:child_process');
const { once } = require('node:events');
const { setTimeout: delay } = require('node:timers/promises');

const [baseUrl, fixtureDirectory] = process.argv.slice(2);
const profile = path.join(fixtureDirectory, 'chrome-profile');
const accounts = JSON.parse(process.env.SHOPEASE_ACCOUNTS);
const shouldCapture = process.env.SHOPEASE_CAPTURE === '1';

const chrome = spawn(process.env.SHOPEASE_CHROME, [
  '--headless=new',
  '--disable-gpu',
  '--no-first-run',
  '--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1',
  '--remote-debugging-port=0',
  '--user-data-dir=' + profile,
  '--no-sandbox',
  'about:blank',
], { windowsHide: true, stdio: 'ignore' });

async function eventually(check, description) {
  for (let i = 0; i < 120; i++) {
    if (await check()) {
      return;
    }
    await delay(75);
  }
  throw new Error('Timed out waiting for ' + description);
}

async function connect() {
  let endpoint;
  await eventually(async () => {
    try {
      const [port] = fs.readFileSync(path.join(profile, 'DevToolsActivePort'), 'utf8').split(/\r?\n/);
      const pages = await (await fetch('http://127.0.0.1:' + port + '/json/list', {
        signal: AbortSignal.timeout(750),
      })).json();
      endpoint = pages.find((page) => page.type === 'page')?.webSocketDebuggerUrl;
      return Boolean(endpoint);
    } catch {
      return false;
    }
  }, 'Chrome DevTools');

  const socket = new WebSocket(endpoint);
  await once(socket, 'open', { signal: AbortSignal.timeout(4000) });
  return socket;
}

function createSamplePng(filename) {
  const pngBytes = Buffer.from(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
    'base64'
  );
  const fullPath = path.join(fixtureDirectory, filename);
  fs.writeFileSync(fullPath, pngBytes);
  return fullPath;
}

async function run(socket) {
  let seq = 0;
  const pending = new Map();
  const runtimeErrors = [];
  const cspViolations = [];

  socket.addEventListener('message', ({ data }) => {
    const msg = JSON.parse(data);
    if (msg.id && pending.has(msg.id)) {
      pending.get(msg.id)(msg);
      return;
    }
    if (msg.method === 'Runtime.exceptionThrown') {
      runtimeErrors.push(msg.params?.exceptionDetails?.text || 'Runtime exception');
    }
    if (msg.method === 'Log.entryAdded' && msg.params?.entry?.source === 'security') {
      cspViolations.push(msg.params.entry.text);
    }
  });

  const send = (method, params = {}) => new Promise((resolve, reject) => {
    const id = ++seq;
    const timer = setTimeout(() => {
      pending.delete(id);
      reject(new Error('Timeout: ' + method));
    }, 8000);
    pending.set(id, ({ result, error }) => {
      clearTimeout(timer);
      pending.delete(id);
      error ? reject(new Error(error.message)) : resolve(result);
    });
    socket.send(JSON.stringify({ id, method, params }));
  });

  const evaluate = async (expression) => {
    const { result, exceptionDetails } = await send('Runtime.evaluate', {
      expression,
      returnByValue: true,
    });
    if (exceptionDetails) {
      throw new Error(exceptionDetails.text);
    }
    return result.value;
  };

  const viewport = async (width, height, mobile = false) => {
    await send('Emulation.setDeviceMetricsOverride', {
      width,
      height,
      deviceScaleFactor: 1,
      mobile,
    });
    await eventually(() => evaluate(`window.innerWidth === ${width}`), `${width}px viewport`);
  };

  const assertLayoutHealthy = async (label) => {
    const check = await evaluate(`(() => {
      const imgs = Array.from(document.querySelectorAll('img'));
      const brokenImgs = imgs.filter(img => !img.complete || img.naturalWidth === 0).map(img => img.src);
      const overflow = document.documentElement.scrollWidth > window.innerWidth;
      return { brokenImgs, overflow, scrollWidth: document.documentElement.scrollWidth, innerWidth: window.innerWidth };
    })()`);
    assert.deepEqual(check.brokenImgs, [], `Broken images on ${label}: ${check.brokenImgs.join(', ')}`);
    assert.equal(check.overflow, false, `Horizontal overflow on ${label}: ${check.scrollWidth} > ${check.innerWidth}`);
  };

  const visit = async (route, expectedText) => {
    await send('Page.navigate', { url: new URL(route, baseUrl).href });
    await eventually(
      () => evaluate(`document.readyState === 'complete' && document.body && document.body.innerText.toLowerCase().includes(${JSON.stringify(expectedText.toLowerCase())})`),
      `${route} containing "${expectedText}"`
    );
    await delay(150);
    await assertLayoutHealthy(route);
  };

  const snap = async (name) => {
    if (!shouldCapture) {
      return;
    }
    await evaluate(`(() => {
      const tb = document.getElementById('toolbarContainer');
      if (tb) tb.style.display = 'none';
    })()`);
    const dir = path.resolve('docs', 'screenshots');
    fs.mkdirSync(dir, { recursive: true });
    const { data } = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync(path.join(dir, name + '.png'), Buffer.from(data, 'base64'));
  };

  const submitLogin = async (email, password, expectedPath, expectedText) => {
    await visit('/login', 'Login Pengguna');
    await evaluate(`(() => {
      document.querySelector('main [name=email]').value = ${JSON.stringify(email)};
      document.querySelector('main [name=password]').value = ${JSON.stringify(password)};
      document.querySelector('main form button[type=submit]').click();
    })()`);
    await eventually(
      () => evaluate(`document.readyState === 'complete' && location.pathname === ${JSON.stringify(expectedPath)} && document.body.innerText.toLowerCase().includes(${JSON.stringify(expectedText.toLowerCase())})`),
      `login -> ${expectedPath}`
    );
    await delay(150);
    await assertLayoutHealthy(expectedPath);
  };

  const logout = async () => {
    await evaluate(`document.querySelector('header form[action$="/logout"] button[type=submit]').click()`);
    await eventually(
      () => evaluate(`document.readyState === 'complete' && location.pathname === '/login' && document.body.innerText.includes('Anda berhasil logout.')`),
      'logout redirect to /login'
    );
    await delay(150);
  };

  await send('Page.enable');
  await send('DOM.enable');
  await send('Log.enable');
  await viewport(1440, 900);

  // 1. DB-Backed Landing Page
  await visit('/', 'Headphone Bluetooth Pro ANC');
  await snap('01-landing-db');

  // 2. DB-Backed Catalog
  await visit('/katalog', 'Katalog Produk ShopEase');
  await snap('02-catalog-pagination');

  // 3. Product Detail & Add to Cart as Guest
  await visit('/produk/headphone-bluetooth-pro-anc', 'Tambah ke Keranjang');
  await snap('03-product-detail');

  await evaluate(`(() => {
    document.querySelector('#detail-qty').value = '2';
    document.querySelector('main form[action$="/keranjang/tambah"] button[type=submit]').click();
  })()`);
  await eventually(
    () => evaluate(`document.readyState === 'complete' && document.body.innerText.includes('berhasil ditambahkan ke keranjang.')`),
    'add to cart alert'
  );
  await delay(150);

  // 4. Customer Login -> Session Cart auto-merges into persistent DB Cart
  await submitLogin(accounts.customer.email, accounts.customer.password, '/', 'Profil Saya');
  await visit('/keranjang', 'Lanjut ke Checkout');
  await snap('04-cart-persistent');

  // 5. Checkout Page
  await visit('/checkout', 'Checkout Pesanan');
  await snap('05-checkout');

  // Submit Checkout
  await evaluate(`(() => {
    document.querySelector('#co-recipient').value = 'Budi Customer';
    document.querySelector('#co-phone').value = '081234567890';
    document.querySelector('#co-address').value = 'Jl. Mawar No. 15, Gubeng, Surabaya';
    document.querySelector('#co-city').value = 'Surabaya';
    document.querySelector('#co-province').value = 'Jawa Timur';
    document.querySelector('#co-postal').value = '60281';
    document.querySelector('main form[action$="/checkout/proses"] button[type=submit]').click();
  })()`);
  await eventually(
    () => evaluate(`document.readyState === 'complete' && location.pathname.startsWith('/pesanan/SE-') && document.body.innerText.includes('berhasil dibuat!')`),
    'order created detail page'
  );
  await delay(150);
  const orderPath = await evaluate(`location.pathname`);

  // 6. Customer uploads Payment Proof (with CSP-safe preview)
  const proofPath = createSamplePng('bukti-transfer-demo.png');
  const doc = await send('DOM.getDocument');
  const proofInput = await send('DOM.querySelector', {
    nodeId: doc.root.nodeId,
    selector: '#proof-file',
  });
  await send('DOM.setFileInputFiles', {
    nodeId: proofInput.nodeId,
    files: [proofPath],
  });
  await delay(150);
  await evaluate(`document.querySelector('main form[action$="/bayar"] button[type=submit]').click()`);
  await eventually(
    () => evaluate(`document.readyState === 'complete' && document.body.innerText.includes('Bukti pembayaran berhasil diunggah')`),
    'payment proof uploaded'
  );
  await delay(150);
  await snap('06-order-customer-payment');

  await logout();

  // 7. Admin Login -> Order Management & Verify Payment
  await submitLogin(accounts.admin.email, accounts.admin.password, '/admin', 'Dashboard Admin ShopEase');
  await visit('/admin/orders', 'Manajemen Pesanan');
  await snap('07-admin-orders');

  const adminOrderHref = await evaluate(`document.querySelector('tbody tr a[href*="/admin/orders/"]').getAttribute('href')`);
  await visit(adminOrderHref, 'Setujui & Verifikasi Pembayaran');
  await evaluate(`(() => {
    window.confirm = () => true;
    document.querySelector('form[action$="/verify-payment"] button[type=submit]').click();
  })()`);
  await eventually(
    () => evaluate(`document.readyState === 'complete' && document.body.innerText.includes('Pembayaran berhasil diverifikasi.')`),
    'admin payment verified'
  );
  await delay(150);
  await snap('08-admin-verify-payment');
  await logout();

  // 8. Operator Login -> Fulfillment & Shipment with Tracking Number
  await submitLogin(accounts.operator.email, accounts.operator.password, '/operator', 'Dashboard Operator ShopEase');
  await visit(adminOrderHref, 'Pemenuhan & Pengiriman');
  await evaluate(`(() => {
    document.querySelector('#ship-status').value = 'shipped';
    document.querySelector('#ship-courier').value = 'JNE Express';
    document.querySelector('#ship-tracking').value = 'JNE2026889900';
    document.querySelector('form[action$="/shipment"] button[type=submit]').click();
  })()`);
  await eventually(
    () => evaluate(`document.readyState === 'complete' && document.body.innerText.includes('Data pengiriman berhasil diperbarui.')`),
    'operator shipped order'
  );
  await delay(150);
  await snap('09-operator-shipment');
  await logout();

  // 9. Customer Confirms Delivery -> Completed
  await submitLogin(accounts.customer.email, accounts.customer.password, '/', 'Profil Saya');
  await visit(orderPath, 'Pesanan Diterima (Selesai)');
  await evaluate(`(() => {
    window.confirm = () => true;
    document.querySelector('form[action$="/selesai"] button[type=submit]').click();
  })()`);
  await eventually(
    () => evaluate(`document.readyState === 'complete' && document.body.innerText.includes('Pesanan telah ditandai sebagai Selesai.')`),
    'customer confirmed delivery'
  );
  await delay(150);
  await snap('10-order-completed');
  await logout();

  // 10. Admin Sales Report
  await submitLogin(accounts.admin.email, accounts.admin.password, '/admin', 'Dashboard Admin ShopEase');
  await visit('/admin/reports', 'Laporan Penjualan ShopEase');
  await snap('11-admin-sales-report');
  await logout();

  // 11. Mobile 390px Responsive Check
  await viewport(390, 844, true);
  await visit('/katalog', 'Katalog Produk ShopEase');
  await snap('12-mobile-catalog');

  assert.deepEqual(runtimeErrors, [], 'Runtime console exceptions: ' + runtimeErrors.join('; '));
  assert.deepEqual(cspViolations, [], 'CSP violations detected: ' + cspViolations.join('; '));
  console.log('Chrome FP E-Commerce & CSP smoke test passed all scenarios cleanly (0 runtime errors, 0 CSP violations).');
}

(async () => {
  const socket = await connect();
  try {
    await run(socket);
  } finally {
    socket.close();
  }
})()
  .catch((error) => {
    console.error(error);
    process.exitCode = 1;
  })
  .finally(() => {
    chrome.kill('SIGKILL');
  });
