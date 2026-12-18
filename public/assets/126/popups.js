import { noticeDocument } from './notices.js';

async function showAnnouncements() {
  const response = await fetch('/api/v1/guest/notice/popups', {
    cache: 'no-store', credentials: 'omit', headers: { Accept: 'application/json' },
  });
  if (!response.ok) return;
  const { data } = await response.json();
  if (!Array.isArray(data) || !data.length) return;
  const modal = document.createElement('dialog');
  modal.setAttribute('aria-labelledby', 'public-notice-title');
  modal.style.cssText = 'position:fixed;inset:0;margin:auto;width:min(92vw,540px);max-height:88vh;padding:0;border:0;border-radius:20px;color:#1c2a4a;background:white;box-shadow:0 22px 80px #13255040';
  modal.innerHTML = `<style>dialog[data-announcements]::backdrop{background:#101d3d77;backdrop-filter:blur(3px)}</style>
    <div style="padding:22px 24px;display:flex;flex-direction:column;max-height:86vh;box-sizing:border-box">
      <h2 id="public-notice-title" style="font-size:20px;line-height:1.45;margin:0 0 14px;overflow-wrap:anywhere;overflow:auto;max-height:18vh"></h2>
      <iframe sandbox="allow-popups allow-popups-to-escape-sandbox" title="公告内容" style="width:100%;border:0;height:min(42vh,360px);min-height:0"></iframe>
      <div style="display:flex;align-items:center;gap:12px;margin-top:16px;color:#526383">
        <span style="flex:1"></span>
        <button type="button" style="border:0;background:none;color:#475677;cursor:pointer;padding:10px">关闭</button>
        <button type="button" style="border:0;background:#4759d3;color:white;border-radius:10px;padding:11px 24px;cursor:pointer"></button>
      </div>
    </div>`;
  modal.dataset.announcements = '';
  const [close, next] = modal.querySelectorAll('button');
  const frame = modal.querySelector('iframe');
  let index = 0;
  function render() {
    const item = data[index];
    modal.querySelector('h2').textContent = item.title;
    const doc = new DOMParser().parseFromString(noticeDocument(item.content), 'text/html');
    for (const link of doc.querySelectorAll('a')) link.target = '_blank';
    doc.body.style.whiteSpace = 'pre-line';
    frame.srcdoc = '<!doctype html>' + doc.documentElement.outerHTML;
    modal.querySelector('span').textContent = data.length > 1 ? `公告 ${index + 1} / ${data.length}` : '公告';
    close.hidden = index === data.length - 1;
    next.textContent = close.hidden ? '我知道了' : '下一条';
  }
  close.onclick = () => modal.close();
  next.onclick = () => ++index < data.length ? render() : modal.close();
  modal.onclose = () => modal.remove();
  render();
  document.body.append(modal);
  modal.showModal();
}

showAnnouncements().catch(() => { /* An unavailable notice feed must not block the site. */ });
