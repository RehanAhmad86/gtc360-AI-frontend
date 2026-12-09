async function check() {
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
            if (!phw) return 'NO PHW AT ALL';
            return {
              outerStart: phw.outerHTML.substring(0, 150),
              childrenCount: phw.children.length,
              innerHTMLStart: phw.innerHTML.substring(0, 150)
            };
          })()
        `,
        returnByValue: true
      }
    }));
  };

  ws.onmessage = evt => {
    const data = JSON.parse(evt.data);
    if (data.id === 1) {
      console.log('PHW DETAILS:', data.result.result.value);
      process.exit(0);
    }
  };
}

check();
