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
