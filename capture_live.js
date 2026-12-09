import fs from 'fs';

async function main() {
  const tabsRes = await fetch('http://127.0.0.1:9222/json');
  const tabs = await tabsRes.json();
  const target = tabs.find(t => t.url.includes('portfolio_index.html'));
  if (!target) {
    console.error('Target tab not found');
    process.exit(1);
  }

  console.log('Connecting to target tab:', target.title, target.webSocketDebuggerUrl);
  const ws = new WebSocket(target.webSocketDebuggerUrl);

  ws.onopen = () => {
    // 1. Reload the page bypassing cache
    ws.send(JSON.stringify({ id: 1, method: 'Page.reload', params: { ignoreCache: true } }));
  };

  ws.onmessage = async (evt) => {
    const msg = JSON.parse(evt.data);

    if (msg.id === 1) {
      console.log('Reload triggered. Waiting 1.5s for page to settle...');
      setTimeout(() => {
        // 2. Evaluate layout metrics
        ws.send(JSON.stringify({
          id: 2,
          method: 'Runtime.evaluate',
          params: {
            expression: `JSON.stringify({
              title: document.title,
              ready: document.body.classList.contains('ready'),
              phw: (el => el ? { w: el.offsetWidth, h: el.offsetHeight, top: el.offsetTop, left: el.offsetLeft, display: getComputedStyle(el).display } : null)(document.querySelector('.phw')),
              img: (el => el ? { w: el.offsetWidth, h: el.offsetHeight, natW: el.naturalWidth, natH: el.naturalHeight, opacity: getComputedStyle(el).opacity, vis: getComputedStyle(el).visibility } : null)(document.querySelector('.phw img')),
              L: (el => el ? { w: el.offsetWidth, h: el.offsetHeight, left: el.offsetLeft } : null)(document.querySelector('.L')),
              panelsCount: document.querySelectorAll('.p').length
            })`
          }
        }));
      }, 1500);
    }

    if (msg.id === 2) {
      console.log('EVAL RESULT:', JSON.parse(msg.result.result.value));
      // 3. Take screenshot
      ws.send(JSON.stringify({
        id: 3,
        method: 'Page.captureScreenshot',
        params: { format: 'png' }
      }));
    }

    if (msg.id === 3) {
      const b64 = msg.result.data;
      const buf = Buffer.from(b64, 'base64');
      const outPath = 'C:\\Users\\PMLS\\.gemini\\antigravity-ide\\brain\\9f4572d9-6f95-49ea-8e58-072160cc9caf\\live_portfolio_screenshot.png';
      fs.writeFileSync(outPath, buf);
      console.log('Screenshot saved to:', outPath);
      ws.close();
      process.exit(0);
    }
  };
}

main();
