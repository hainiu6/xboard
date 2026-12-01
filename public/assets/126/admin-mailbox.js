export function MailboxComposer({ react, submit, selectedEmail }) {
  const h = react.createElement;
  const dialog = react.useRef(null);
  const form = react.useRef(null);
  const sending = react.useRef(false);
  const previous = react.useRef(null);
  const [busy, setBusy] = react.useState(false);
  const [error, setError] = react.useState('');
  const [sent, setSent] = react.useState('');

  function open() {
    form.current.reset();
    form.current.elements.recipient.value = selectedEmail || '';
    previous.current = null;
    setError('');
    setSent('');
    dialog.current.showModal();
  }

  async function send(event) {
    event.preventDefault();
    if (sending.current || sent) return;
    const fields = new FormData(event.currentTarget);
    const data = Object.fromEntries(['recipient', 'subject', 'body'].map(name => [name, String(fields.get(name) ?? '').trim()]));
    if (Object.values(data).some(value => !value)) {
      setError('请填写收件邮箱、主题和正文。');
      return;
    }
    const fingerprint = JSON.stringify(data);
    if (previous.current?.fingerprint !== fingerprint) {
      previous.current = { fingerprint, id: window.crypto.randomUUID() };
    }
    sending.current = true;
    setBusy(true);
    setError('');
    try {
      const response = await submit({ ...data, request_id: previous.current.id });
      setSent(response.data.recipient);
    } catch (failure) {
      setError(failure.response?.data?.message || failure.message || '发送失败，请重试。');
    } finally {
      sending.current = false;
      setBusy(false);
    }
  }

  return h(react.Fragment, null,
    h('button', { type: 'button', className: 'supplement-admin-trigger mailbox-compose-trigger', onClick: open }, '发送私信'),
    h('dialog', {
      ref: dialog, className: 'supplement-admin-dialog mailbox-compose', 'aria-labelledby': 'mailbox-compose-title',
      onCancel: event => { if (sending.current) event.preventDefault(); },
    }, h('form', { ref: form, onSubmit: send },
      h('h2', { id: 'mailbox-compose-title' }, '发送站内私信'),
      sent ? h('p', { role: 'status' }, `已发送给 ${sent}。`) : null,
      h('fieldset', { disabled: busy || Boolean(sent), hidden: Boolean(sent) },
        h('label', null, '收件用户邮箱', h('input', { name: 'recipient', type: 'email', required: true, maxLength: 64 })),
        h('label', null, '主题', h('input', { name: 'subject', required: true, maxLength: 120 })),
        h('label', null, '正文', h('textarea', { name: 'body', required: true, rows: 7, maxLength: 6000 })),
      ),
      error ? h('p', { className: 'supplement-admin-error', role: 'alert' }, error) : null,
      h('footer', null,
        h('button', { type: 'button', disabled: busy, onClick: () => dialog.current.close() }, '关闭'),
        sent ? null : h('button', { type: 'submit', className: 'supplement-admin-primary', disabled: busy }, busy ? '正在发送…' : '发送私信'),
      ),
    )),
  );
}

const adminDate = new Intl.DateTimeFormat('zh-CN', { dateStyle: 'short', timeStyle: 'short' });
const formatTime = value => value ? adminDate.format(new Date(value)) : '';
const displayCount = count => count > 99 ? '99+' : String(count);

const ticketChange = 'xboard:ticket-change';

export function refreshPendingTickets(response) {
  if (response?.data === true) window.dispatchEvent(new Event(ticketChange));
  return response;
}

export function TicketPendingLink({ react, Link, icon, load }) {
  const h = react.createElement;
  const [count, setCount] = react.useState(0);

  react.useEffect(() => {
    let current = 0;
    async function refresh() {
      if (document.visibilityState !== 'visible') return;
      const request = ++current;
      try {
        const { data } = await load();
        if (current === request) setCount(Math.max(0, Number(data?.count) || 0));
      } catch {
        // Keep the most recent count if the network is unavailable.
      }
    }
    void refresh();
    const timer = window.setInterval(refresh, 30000);
    window.addEventListener(ticketChange, refresh);
    document.addEventListener('visibilitychange', refresh);
    return () => {
      current++;
      window.clearInterval(timer);
      window.removeEventListener(ticketChange, refresh);
      document.removeEventListener('visibilitychange', refresh);
    };
  }, [load]);

  if (count === 0) return null;
  return h(Link, { to: '/user/ticket', className: 'admin-ticket-alert', 'aria-label': `${count} 条待处理工单` },
    icon, h('span', { className: 'admin-ticket-alert-label' }, '待处理工单'),
    h('span', { className: 'admin-count-badge', 'aria-hidden': true }, displayCount(count)),
  );
}

export function MailboxInbox({ react, get, post }) {
  const h = react.createElement;
  const dialog = react.useRef(null);
  const history = react.useRef(null);
  const locked = react.useRef(false);
  const countRequest = react.useRef(0);
  const drafts = react.useRef(new Map());
  const [unread, setUnread] = react.useState(0);
  const [messages, setMessages] = react.useState([]);
  const [thread, setThread] = react.useState(null);
  const [page, setPage] = react.useState(1);
  const [more, setMore] = react.useState(false);
  const [body, setBody] = react.useState('');
  const [busy, setBusy] = react.useState(false);
  const [error, setError] = react.useState('');

  async function refreshUnread() {
    const request = ++countRequest.current;
    try {
      const { data } = await get('/unread');
      if (request === countRequest.current) setUnread(Number(data.unread) || 0);
    } catch {
      // Keep the most recent unread state on transient failures.
    }
  }

  react.useEffect(() => {
    function resume() {
      if (document.visibilityState === 'visible') void refreshUnread();
    }
    resume();
    const timer = window.setInterval(resume, 30000);
    document.addEventListener('visibilitychange', resume);
    return () => {
      countRequest.current++;
      window.clearInterval(timer);
      document.removeEventListener('visibilitychange', resume);
    };
  }, []);

  async function run(action, fallback) {
    if (locked.current) return;
    locked.current = true;
    setBusy(true);
    setError('');
    try {
      await action();
    } catch (failure) {
      setError(failure.response?.data?.message || fallback);
    } finally {
      locked.current = false;
      setBusy(false);
    }
  }

  function scrollLatest() {
    requestAnimationFrame(() => {
      if (history.current) history.current.scrollTop = history.current.scrollHeight;
    });
  }

  async function openThread(id) {
    const { data } = await post(`/${id}/read`, {});
    setThread(data);
    setBody(drafts.current.get(id)?.body ?? '');
    setMessages(items => items.map(item => item.id === id ? { ...item, has_unread_reply: false } : item));
    void refreshUnread();
    scrollLatest();
  }

  function load(target = 1, retained) {
    return run(async () => {
      const { data } = await get(`?page=${target}`);
      setMessages(data.messages);
      setMore(data.has_more);
      setPage(target);
      if (retained && data.messages.some(item => item.id === retained)) await openThread(retained);
      else setThread(null);
      void refreshUnread();
    }, '无法读取私信会话，请重试。');
  }

  function earlier() {
    return run(async () => {
      const previousHeight = history.current.scrollHeight;
      const { data } = await post(`/${thread.id}/read`, { before: thread.messages[0].id });
      setThread({ ...thread, messages: [...data.messages, ...thread.messages], has_more: data.has_more });
      requestAnimationFrame(() => {
        if (history.current) history.current.scrollTop += history.current.scrollHeight - previousHeight;
      });
    }, '无法读取更早的消息，请重试。');
  }

  function send(event) {
    event.preventDefault();
    const content = body.trim();
    if (!content) return;
    return run(async () => {
      const previous = drafts.current.get(thread.id);
      const id = previous?.sentBody === content ? previous.id : crypto.randomUUID();
      drafts.current.set(thread.id, { body, id, sentBody: content });
      const { data } = await post(`/${thread.id}/reply`, { body: content, request_id: id });
      if (!thread.messages.some(item => item.id === data.id)) {
        setThread({ ...thread, messages: [...thread.messages, data] });
      }
      drafts.current.delete(thread.id);
      setBody('');
      setMessages(items => {
        const current = items.find(item => item.id === thread.id);
        return [{ ...current, updated_at: data.created_at }, ...items.filter(item => item.id !== thread.id)];
      });
      scrollLatest();
    }, '回复发送失败，请重试。');
  }

  return h(react.Fragment, null,
    h('button', {
      type: 'button', className: 'supplement-admin-trigger mailbox-compose-trigger mailbox-admin-inbox-trigger',
      'aria-label': unread ? `私信信箱，${unread} 条未读回复` : '私信信箱',
      onClick: () => { dialog.current.showModal(); void load(); },
    }, '私信信箱', unread ? h('span', { className: 'admin-count-badge', 'aria-hidden': true }, displayCount(unread)) : null),
    h('dialog', {
      ref: dialog, className: 'supplement-admin-dialog mailbox-compose mailbox-admin-inbox',
      'aria-labelledby': 'mailbox-admin-title', onCancel: event => { if (locked.current) event.preventDefault(); },
    },
    h('header', { className: 'mailbox-admin-actions' },
      h('h2', { id: 'mailbox-admin-title' }, '私信信箱'),
      h('button', { type: 'button', disabled: busy, onClick: () => load(page, thread?.id) }, '刷新'),
      h('button', { type: 'button', disabled: busy, onClick: () => dialog.current.close() }, '关闭'),
    ),
    error ? h('p', { className: 'supplement-admin-error', role: 'alert' }, error) : null,
    h('div', { className: 'mailbox-admin-grid' },
      h('section', { className: 'mailbox-admin-list', 'aria-label': '会话列表' },
        messages.length ? messages.map(item => h('button', {
          key: item.id, type: 'button', disabled: busy, 'aria-pressed': item.id === thread?.id,
          onClick: () => run(() => openThread(item.id), '无法打开这段会话，请重试。'),
        },
        h('strong', null, item.subject,
          item.has_unread_reply ? h('span', { className: 'mailbox-admin-dot', role: 'img', 'aria-label': '未读' }) : null),
        h('small', null, item.recipient?.email || '已删除的用户'),
        h('time', { dateTime: item.updated_at }, formatTime(item.updated_at)),
        )) : h('p', null, busy ? '正在读取会话…' : '暂时没有私信会话。'),
        page > 1 || more ? h('div', { className: 'mailbox-admin-actions' },
          h('button', { type: 'button', disabled: busy || page <= 1, onClick: () => load(page - 1) }, '上一页'),
          h('button', { type: 'button', disabled: busy || !more, onClick: () => load(page + 1) }, '下一页'),
        ) : null,
      ),
      h('section', { className: 'mailbox-admin-reader', 'aria-label': '私信会话' }, thread ? [
        h('h3', { key: 'title' }, thread.subject),
        h('p', { key: 'recipient' }, thread.recipient || '已删除的用户'),
        thread.has_more ? h('button', { key: 'earlier', type: 'button', disabled: busy, onClick: earlier }, '查看更早消息') : null,
        h('ol', { key: 'history', ref: history, tabIndex: 0, 'aria-label': '消息记录', 'aria-live': 'polite' }, thread.messages.map(message =>
          h('li', { key: message.id, className: message.from_user ? '' : 'is-outgoing' },
            h('small', null, message.from_user ? '用户 · ' : '管理员 · ', formatTime(message.created_at)),
            h('p', null, message.body),
          ),
        )),
        h('form', { key: 'reply', onSubmit: send },
          h('label', null, '回复私信', h('textarea', {
            rows: 3, required: true, maxLength: 6000, value: body, disabled: busy || !thread.recipient,
            onChange: event => {
              setBody(event.target.value);
              drafts.current.set(thread.id, { ...drafts.current.get(thread.id), body: event.target.value });
            },
          })),
          h('footer', null, h('button', {
            type: 'submit', disabled: busy || !body.trim() || !thread.recipient, className: 'supplement-admin-primary',
          }, '发送回复')),
        ),
      ] : h('p', null, '选择一段会话查看消息。')),
    )),
  );
}
