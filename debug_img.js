\async function inspect() {
  const tabsRes = await fetch('http://127.0.0.1:9222/json');
  const tabs = await tabsRes.json();
  const ws = new WebSocket(tabs[0].webSocketDebuggerUrl);

  ws.onopen = () => {
    ws.send(JSON.stringify({
      id: 1,
      method: 'Runtime.evaluate',
      params: {
        expression: `
          (() => {
            const phw = document.querySelector('.phw');
            const img = document.querySelector('.phw img');
            if (!img) return 'NO IMG TAG';
            const cs = getComputedStyle(img);
            const r = img.getBoundingClientRect();
            const phwR = phw.getBoundingClientRect();
            return {
              imgRect: { top: r.top, left: r.left, width: r.width, height: r.height },
              phwRect: { top: phwR.top, left: phwR.left, width: phwR.width, height: phwR.height },
              opacity: cs.opacity,
              visibility: cs.visibility,
              display: cs.display,
              transform: cs.transform,
              naturalWidth: img.naturalWidth,
              naturalHeight: img.naturalHeight,
              currentSrc: img.currentSrc ? img.currentSrc.substring(0, 40) : null,
              complete: img.complete
            };
          })()
        `,
        returnByValue: true
      }
    }));
  };

  ws.onmessage = evt => {
    console.log('LIVE INSPECT:', JSON.parse(evt.data).result.result.value);
    process.exit(0);
  };
}

inspect();
