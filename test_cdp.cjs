const { spawn } = require('child_process');
const http = require('http');

async function main() {
  const chrome = spawn('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe', [
    '--headless=new',
    '--disable-gpu',
    '--no-sandbox',
    '--remote-debugging-port=9222',
    'file:///C:/Users/PMLS/Documents/gtc360-AI-frontend-main/portfolio_index.html'
  ]);

  // wait 1 sec for port to open
  await new Promise(r => setTimeout(r, 1000));

  try {
    const res = await fetch('http://127.0.0.1:9222/json');
    const tabs = await res.json();
    console.log('Open tabs:', tabs.length);
    const wsUrl = tabs[0].webSocketDebuggerUrl;
    console.log('WebSocket URL:', wsUrl);

    const ws = new WebSocket(wsUrl);
    ws.onopen = () => {
      ws.send(JSON.stringify({
        id: 1,
        method: 'Runtime.evaluate',
        params: {
          expression: `JSON.stringify({
            ready: document.body.classList.contains('ready'),
            phw: (el => el ? { w: el.offsetWidth, h: el.offsetHeight, top: el.offsetTop, left: el.offsetLeft, display: getComputedStyle(el).display, opacity: getComputedStyle(el).opacity, vis: getComputedStyle(el).visibility } : null)(document.querySelector('.phw')),
            img: (el => el ? { w: el.offsetWidth, h: el.offsetHeight, natW: el.naturalWidth, natH: el.naturalHeight, opacity: getComputedStyle(el).opacity, vis: getComputedStyle(el).visibility, complete: el.complete } : null)(document.querySelector('.phw img')),
            L: (el => el ? { w: el.offsetWidth, h: el.offsetHeight, left: el.offsetLeft } : null)(document.querySelector('.L'))
          })`
        }
      }));
    };

    ws.onmessage = (event) => {
      const data = JSON.parse(event.data);
      if (data.id === 1) {
        console.log('ELEMENT DETAILS:\n', JSON.parse(data.result.result.value));
        ws.close();
        chrome.kill();
        process.exit(0);
      }
    };
  } catch (err) {
    console.error('Error connecting to Chrome:', err);
    chrome.kill();
    process.exit(1);
  }
}

main();
