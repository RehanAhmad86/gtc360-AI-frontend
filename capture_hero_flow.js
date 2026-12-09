import fs from 'fs';

async function main() {
  const tabsRes = await fetch('http://127.0.0.1:9222/json');
  const tabs = await tabsRes.json();
  const target = tabs.find(t => t.url.includes('portfolio_index.html'));
  if (!target) {
    console.error('Target tab not found');
    process.exit(1);
  }

  const ws = new WebSocket(target.webSocketDebuggerUrl);

  const send = (method, params = {}) => new Promise((resolve) => {
    const id = Math.floor(Math.random() * 1000000);
    const handler = (evt) => {
      const msg = JSON.parse(evt.data);
      if (msg.id === id) {
        ws.removeEventListener('message', handler);
        resolve(msg.result);
      }
    };
    ws.addEventListener('message', handler);
    ws.send(JSON.stringify({ id, method, params }));
  });

  ws.onopen = async () => {
    console.log('Connected to Chrome tab!');

    // Desktop mode
    await send('Emulation.setDeviceMetricsOverride', {
      width: 1280,
      height: 800,
      deviceScaleFactor: 1,
      mobile: false
    });

    // Reload tab to get latest HTML
    await send('Page.reload', { ignoreCache: true });
    await new Promise(r => setTimeout(r, 1200));

    // Force scroll to top instantly
    await send('Runtime.evaluate', {
      expression: `window.scrollTo({ top: 0, behavior: 'instant' });`
    });
    await new Promise(r => setTimeout(r, 400));

    // 1. Desktop Panel 1 (About)
    const s1 = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync('C:\\Users\\PMLS\\.gemini\\antigravity-ide\\brain\\9f4572d9-6f95-49ea-8e58-072160cc9caf\\desktop_hero_panel1.png', Buffer.from(s1.data, 'base64'));
    console.log('Saved desktop_hero_panel1.png');

    // 2. Desktop Panel 2 (Web Apps)
    await send('Runtime.evaluate', {
      expression: `
        const T = document.querySelector('.track');
        window.scrollTo({ top: T.offsetTop + (T.offsetHeight - window.innerHeight) * (1.5 / 7), behavior: 'instant' });
      `
    });
    await new Promise(r => setTimeout(r, 400));
    const s2 = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync('C:\\Users\\PMLS\\.gemini\\antigravity-ide\\brain\\9f4572d9-6f95-49ea-8e58-072160cc9caf\\desktop_hero_panel2.png', Buffer.from(s2.data, 'base64'));
    console.log('Saved desktop_hero_panel2.png');

    // 3. Desktop Panel 3 (AI)
    await send('Runtime.evaluate', {
      expression: `
        const T = document.querySelector('.track');
        window.scrollTo({ top: T.offsetTop + (T.offsetHeight - window.innerHeight) * (2.5 / 7), behavior: 'instant' });
      `
    });
    await new Promise(r => setTimeout(r, 400));
    const s3 = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync('C:\\Users\\PMLS\\.gemini\\antigravity-ide\\brain\\9f4572d9-6f95-49ea-8e58-072160cc9caf\\desktop_hero_panel3.png', Buffer.from(s3.data, 'base64'));
    console.log('Saved desktop_hero_panel3.png');

    // 4. Projects section
    await send('Runtime.evaluate', {
      expression: `
        const workSec = document.getElementById('work');
        window.scrollTo({ top: workSec.offsetTop - 40, behavior: 'instant' });
      `
    });
    await new Promise(r => setTimeout(r, 400));
    const sWork = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync('C:\\Users\\PMLS\\.gemini\\antigravity-ide\\brain\\9f4572d9-6f95-49ea-8e58-072160cc9caf\\desktop_work_projects.png', Buffer.from(sWork.data, 'base64'));
    console.log('Saved desktop_work_projects.png');

    // 5. Mobile (375x667) Panel 1
    await send('Emulation.setDeviceMetricsOverride', {
      width: 375,
      height: 667,
      deviceScaleFactor: 2,
      mobile: true
    });
    await send('Runtime.evaluate', {
      expression: `window.scrollTo({ top: 0, behavior: 'instant' });`
    });
    await new Promise(r => setTimeout(r, 500));
    const sMob375 = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync('C:\\Users\\PMLS\\.gemini\\antigravity-ide\\brain\\9f4572d9-6f95-49ea-8e58-072160cc9caf\\mobile_375_hero_panel1.png', Buffer.from(sMob375.data, 'base64'));
    console.log('Saved mobile_375_hero_panel1.png');

    // 6. Mobile 320x568 (Ultra-compact / user device test)
    await send('Emulation.setDeviceMetricsOverride', {
      width: 320,
      height: 568,
      deviceScaleFactor: 2,
      mobile: true
    });
    await send('Runtime.evaluate', {
      expression: `window.scrollTo({ top: 0, behavior: 'instant' });`
    });
    await new Promise(r => setTimeout(r, 500));
    const sMob320 = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync('C:\\Users\\PMLS\\.gemini\\antigravity-ide\\brain\\9f4572d9-6f95-49ea-8e58-072160cc9caf\\mobile_320_hero_panel1.png', Buffer.from(sMob320.data, 'base64'));
    console.log('Saved mobile_320_hero_panel1.png');

    // Restore desktop
    await send('Emulation.setDeviceMetricsOverride', {
      width: 1280,
      height: 800,
      deviceScaleFactor: 1,
      mobile: false
    });
    await send('Runtime.evaluate', {
      expression: `window.scrollTo({ top: 0, behavior: 'instant' });`
    });

    ws.close();
    console.log('All comprehensive captures completed!');
    process.exit(0);
  };
}

main();
