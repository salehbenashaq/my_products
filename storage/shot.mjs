import { spawn } from "node:child_process";
import fs from "node:fs";
import path from "node:path";

const CHROME = "C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe";
const [, , urlArg, widthArg, outArg, modeArg] = process.argv;
const url = urlArg || "http://127.0.0.1:8000/__preview";
const width = Number(widthArg || 390);
const out = outArg || "D:\\my_products\\storage\\shot.png";
const mode = modeArg || "full";

const profile = path.join("D:\\my_products\\storage", "chrome-cdp-" + Date.now());
const port = 9333;

const chrome = spawn(CHROME, [
  "--headless=new",
  "--disable-gpu",
  "--hide-scrollbars",
  "--no-first-run",
  "--no-default-browser-check",
  `--remote-debugging-port=${port}`,
  `--user-data-dir=${profile}`,
  "--force-prefers-reduced-motion",
  "--window-size=1200,900",
  "about:blank",
], { stdio: "ignore" });

async function waitForEndpoint() {
  for (let i = 0; i < 100; i++) {
    try {
      const res = await fetch(`http://127.0.0.1:${port}/json/version`);
      if (res.ok) return await res.json();
    } catch {}
    await new Promise((r) => setTimeout(r, 100));
  }
  throw new Error("Chrome debug endpoint not ready");
}

const version = await waitForEndpoint();
const targets = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json();
const pageTarget = targets.find((t) => t.type === "page");
if (!pageTarget) throw new Error("No page target");
const ws = new WebSocket(pageTarget.webSocketDebuggerUrl);
await new Promise((resolve, reject) => {
  ws.onopen = resolve;
  ws.onerror = reject;
});

let id = 0;
const pending = new Map();
ws.onmessage = (event) => {
  const msg = JSON.parse(event.data);
  if (msg.id && pending.has(msg.id)) {
    const { resolve, reject } = pending.get(msg.id);
    pending.delete(msg.id);
    msg.error ? reject(new Error(JSON.stringify(msg.error))) : resolve(msg.result);
  }
};
function send(method, params = {}) {
  const msgId = ++id;
  return new Promise((resolve, reject) => {
    pending.set(msgId, { resolve, reject });
    ws.send(JSON.stringify({ id: msgId, method, params }));
  });
}

await send("Page.enable");
await send("Runtime.enable");
await send("Emulation.setDeviceMetricsOverride", {
  width,
  height: 900,
  deviceScaleFactor: 1,
  mobile: width < 600,
  screenWidth: width,
  screenHeight: 900,
});

await send("Page.navigate", { url });
await new Promise((resolve) => setTimeout(resolve, 2500));

const metrics = await send("Page.getLayoutMetrics");
const content = metrics.cssContentSize || metrics.contentSize;
const height = Math.ceil(content.height);

const overflow = await send("Runtime.evaluate", {
  expression: `(() => {
    const vw = innerWidth;
    const offenders = [...document.querySelectorAll('body *')].map(el => {
      const r = el.getBoundingClientRect();
      return { tag: el.tagName, cls: el.className && String(el.className).slice(0,80), left: Math.round(r.left), right: Math.round(r.right), w: Math.round(r.width) };
    }).filter(x => x.w > 0 && (x.right > vw + 1 || x.left < -1)).slice(0, 25);
    return JSON.stringify({ vw, sw: document.documentElement.scrollWidth, sh: document.documentElement.scrollHeight, offenders });
  })()`,
  returnByValue: true,
});

const shot = await send("Page.captureScreenshot", {
  format: "png",
  captureBeyondViewport: true,
  clip: { x: 0, y: 0, width, height: mode === "full" ? height : 900, scale: 1 },
});
fs.writeFileSync(out, Buffer.from(shot.data, "base64"));

console.log(JSON.stringify({ width, height, out, overflow: JSON.parse(overflow.result.value) }, null, 2));

ws.close();
chrome.kill();
setTimeout(() => process.exit(0), 300);
