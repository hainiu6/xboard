const dateFormat = new Intl.DateTimeFormat(document.documentElement.lang || 'zh-CN', {
  dateStyle: 'medium', timeStyle: 'short',
});

function messageDate(value) {
  const date = new Date(value);
  return value && Number.isFinite(date.getTime()) ? dateFormat.format(date) : '';
}

export function createMailbox({ h, ref, onMounted, onUnmounted, Layout, api, icon, ticketIcon }) {
  const unread = ref(0);
  const tickets = ref(0);
  let countRequest = 0;
  let ticketRequest = 0;

  async function refreshUnread() {
    const request = ++countRequest;
    try {
      const { data } = await api.get('/user/mailbox/unread');
      if (request === countRequest) unread.value = Math.max(0, Number(data?.unread) || 0);
    } catch {
      // Keep the last unread count when a background refresh fails.
    }
  }

  async function refreshTickets() {
    const request = ++ticketRequest;
    try {
      const { data } = await api.get('/user/ticket/openCount');
      if (request === ticketRequest) tickets.value = Math.max(0, Number(data?.count) || 0);
    } catch {
      // Keep the last count when a background refresh fails.
    }
  }

  function countBadge(count, description, hidden) {
    return count > 0 ? h('span', {
      class: 'portal-count-badge',
      role: hidden ? undefined : 'img',
      'aria-label': hidden ? undefined : description,
      'aria-hidden': hidden ? 'true' : undefined,
    }, count > 99 ? '99+' : String(count)) : null;
  }

  const unreadLabel = () => `${unread.value} 封未读私信`;
  const ticketLabel = () => `${tickets.value} 条未关闭工单`;
  const Badge = { setup: () => () => countBadge(unread.value, unreadLabel(), false) };
  const TicketBadge = { setup: () => () => countBadge(tickets.value, ticketLabel(), false) };

  const Toolbar = {
    setup() {
      let timer;
      function resume() {
        if (document.visibilityState !== 'visible') return;
        void refreshUnread();
        void refreshTickets();
      }
      onMounted(() => {
        resume();
        timer = window.setInterval(resume, 30000);
        document.addEventListener('visibilitychange', resume);
      });
      onUnmounted(() => {
        window.clearInterval(timer);
        document.removeEventListener('visibilitychange', resume);
        countRequest++;
        ticketRequest++;
        unread.value = 0;
        tickets.value = 0;
      });
      return () => h('div', { class: 'portal-support-links' }, [
        h('a', {
          class: 'portal-inbox-link', href: '/#/inbox',
          'aria-label': unread.value ? `信箱，${unreadLabel()}` : '信箱',
          title: '信箱',
        }, [icon(), h('span', { class: 'portal-inbox-text' }, '信箱'), countBadge(unread.value, unreadLabel(), true)]),
        h('a', {
          class: 'portal-inbox-link portal-tickets-link', href: '/#/ticket',
          'aria-label': tickets.value ? `我的工单，${ticketLabel()}` : '我的工单',
          title: '我的工单',
        }, [ticketIcon(), h('span', { class: 'portal-inbox-text' }, '工单'), countBadge(tickets.value, ticketLabel(), true)]),
      ]);
    },
  };

  const Page = {
    setup() {
      const messages = ref([]);
      const active = ref(null);
      const reader = ref(null);
      const history = ref(null);
      const page = ref(1);
      const more = ref(false);
      const busy = ref(false);
      const sending = ref(false);
      const draft = ref('');
      const error = ref('');
      const drafts = new Map();
      let disposed = false;

      const isUnread = message => !message.read_at || message.has_unread_reply;

      async function load(target = page.value) {
        if (busy.value || sending.value) return;
        const retained = target === page.value ? active.value?.id : null;
        busy.value = true;
        error.value = '';
        try {
          const { data } = await api.get(`/user/mailbox?page=${target}`);
          if (disposed) return;
          messages.value = data.messages;
          more.value = data.has_more;
          page.value = target;
          if (!messages.value.some(item => item.id === retained)) active.value = null;
          void refreshUnread();
        } catch {
          error.value = '暂时无法读取信箱，请重试。';
        } finally {
          busy.value = false;
        }
        const current = retained && messages.value.find(item => item.id === retained);
        if (current && !disposed && !error.value) await open(current, false);
      }

      async function open(message, moveFocus = true) {
        if (busy.value || sending.value) return;
        busy.value = true;
        error.value = '';
        try {
          const { data } = await api.post(`/user/mailbox/${message.id}/read`, {});
          if (disposed) return;
          draft.value = drafts.get(message.id)?.body ?? '';
          active.value = data;
          messages.value = messages.value.map(item => item.id === message.id
            ? { ...item, read_at: data.read_at, has_unread_reply: false } : item);
          void refreshUnread();
          requestAnimationFrame(() => {
            if (moveFocus) reader.value?.focus();
            if (history.value) history.value.scrollTop = history.value.scrollHeight;
          });
        } catch {
          error.value = '暂时无法打开这封私信，请重试。';
        } finally {
          busy.value = false;
        }
      }

      async function loadEarlier() {
        if (busy.value || sending.value) return;
        busy.value = true;
        error.value = '';
        try {
          const thread = active.value;
          const previousHeight = history.value.scrollHeight;
          const { data } = await api.post(`/user/mailbox/${thread.id}/read`, { before: thread.messages[0].id });
          if (!disposed) active.value = { ...thread, messages: [...data.messages, ...thread.messages], has_more: data.has_more };
          requestAnimationFrame(() => {
            if (history.value) history.value.scrollTop += history.value.scrollHeight - previousHeight;
          });
        } catch {
          error.value = '无法读取更早的消息，请重试。';
        } finally {
          busy.value = false;
        }
      }

      async function reply(event) {
        event.preventDefault();
        const thread = active.value;
        const body = draft.value.trim();
        if (!body || busy.value || sending.value) return;
        const previous = drafts.get(thread.id);
        const requestId = previous?.sentBody === body ? previous.id : crypto.randomUUID();
        drafts.set(thread.id, { body: draft.value, sentBody: body, id: requestId });
        sending.value = true;
        error.value = '';
        try {
          const { data } = await api.post(`/user/mailbox/${thread.id}/reply`, { body, request_id: requestId });
          if (disposed) return;
          if (!thread.messages.some(item => item.id === data.id)) {
            active.value = { ...thread, messages: [...thread.messages, data] };
          }
          drafts.delete(thread.id);
          draft.value = '';
          const current = messages.value.find(item => item.id === thread.id);
          messages.value = [{ ...current, updated_at: data.created_at }, ...messages.value.filter(item => item.id !== thread.id)];
          requestAnimationFrame(() => {
            if (history.value) history.value.scrollTop = history.value.scrollHeight;
          });
        } catch (failure) {
          error.value = failure.response?.data?.message || '回复发送失败，请重试。';
          requestAnimationFrame(() => reader.value?.focus());
        } finally {
          sending.value = false;
        }
      }

      onMounted(() => load());
      onUnmounted(() => { disposed = true; });

      return () => h(Layout, {}, { default: () => h('section', { class: 'mailbox-page', 'aria-labelledby': 'mailbox-title' }, [
        h('header', { class: 'mailbox-heading' }, [
          h('div', {}, [
            h('h1', { id: 'mailbox-title' }, '信箱'),
            unread.value > 0 ? h('p', { class: 'mailbox-unread', role: 'status' }, `${unread.value} 封未读私信`) : null,
          ]),
          h('button', { class: 'mailbox-secondary', type: 'button', disabled: busy.value || sending.value, onClick: () => load() }, '刷新'),
        ]),
        error.value ? h('p', { class: 'mailbox-error', role: 'alert' }, error.value) : null,
        h('div', { class: 'mailbox-grid' }, [
          h('section', { class: 'mailbox-list', 'aria-label': '私信会话列表', 'aria-busy': busy.value }, [
            messages.value.length ? h('ul', {}, messages.value.map(message => h('li', { key: message.id }, [
              h('button', {
                type: 'button', class: ['mailbox-message', active.value?.id === message.id && 'is-open'],
                disabled: busy.value || sending.value, 'aria-pressed': active.value?.id === message.id,
                onClick: () => open(message),
              }, [
                h('span', { class: 'mailbox-subject' }, [
                  isUnread(message) ? h('span', { class: 'mailbox-dot', role: 'img', 'aria-label': '未读' }) : null,
                  h('strong', {}, message.subject),
                ]),
                h('time', { datetime: message.updated_at || message.created_at }, messageDate(message.updated_at || message.created_at)),
              ]),
            ]))) : h('p', { class: 'mailbox-placeholder' }, busy.value ? '正在读取私信…' : error.value ? '点击刷新重试。' : '暂时没有私信。'),
            page.value > 1 || more.value ? h('footer', { class: 'mailbox-pagination' }, [
              h('button', { class: 'mailbox-secondary', type: 'button', disabled: busy.value || sending.value || page.value <= 1, onClick: () => load(page.value - 1) }, '上一页'),
              h('span', {}, `第 ${page.value} 页`),
              h('button', { class: 'mailbox-secondary', type: 'button', disabled: busy.value || sending.value || !more.value, onClick: () => load(page.value + 1) }, '下一页'),
            ]) : null,
          ]),
          h('article', { class: 'mailbox-reader', ref: reader, tabindex: -1, 'aria-label': '私信会话' },
            active.value ? [
              h('h2', {}, active.value.subject),
              active.value.has_more ? h('button', {
                type: 'button', class: 'mailbox-secondary mailbox-earlier', disabled: busy.value || sending.value, onClick: loadEarlier,
              }, '查看更早消息') : null,
              h('ol', { class: 'mailbox-messages', ref: history, tabindex: 0, 'aria-label': '消息记录', 'aria-live': 'polite' }, active.value.messages.map(message =>
                h('li', { key: message.id, class: ['mailbox-bubble', message.from_user && 'is-outgoing'] }, [
                  h('p', { class: 'mailbox-meta' }, [
                    message.from_user ? '我 · ' : '管理员 · ',
                    h('time', { datetime: message.created_at }, messageDate(message.created_at)),
                  ]),
                  h('p', { class: 'mailbox-body' }, message.body),
                ])
              )),
              h('form', { class: 'mailbox-reply', onSubmit: reply }, [
                h('label', { for: 'mailbox-reply-input' }, '回复私信'),
                h('textarea', {
                  id: 'mailbox-reply-input', rows: 3, maxlength: 6000, required: true, value: draft.value,
                  disabled: sending.value, placeholder: '输入你想回复的内容',
                  onInput: event => {
                    draft.value = event.target.value;
                    drafts.set(active.value.id, { ...drafts.get(active.value.id), body: draft.value });
                  },
                }),
                h('button', { type: 'submit', class: 'mailbox-send', disabled: busy.value || sending.value || !draft.value.trim() },
                  sending.value ? '发送中…' : '发送回复'),
              ]),
            ] : h('p', { class: 'mailbox-placeholder' }, messages.value.length ? '选择一封私信查看内容。' : '')
          ),
        ]),
      ]) });
    },
  };

  return { Badge, TicketBadge, Toolbar, Page, refreshTickets };
}
