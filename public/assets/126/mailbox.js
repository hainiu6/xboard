const dateFormat = new Intl.DateTimeFormat(document.documentElement.lang || 'zh-CN', {
  dateStyle: 'medium', timeStyle: 'short',
});

function messageDate(value) {
  const date = new Date(value);
  return value && Number.isFinite(date.getTime()) ? dateFormat.format(date) : '';
}

export function createMailbox({ h, ref, onMounted, onUnmounted, Layout, api, icon }) {
  const unread = ref(0);
  let countRequest = 0;

  async function refreshUnread() {
    const request = ++countRequest;
    try {
      const { data } = await api.get('/user/mailbox/unread');
      if (request === countRequest) unread.value = Math.max(0, Number(data?.unread) || 0);
    } catch {
      // Keep the last unread count when a background refresh fails.
    }
  }

  const Badge = {
    setup: () => () => unread.value > 0 ? h('span', { class: 'mailbox-dot', 'aria-hidden': 'true' }) : null,
  };

  const Toolbar = {
    setup() {
      let timer;
      function resume() {
        if (document.visibilityState === 'visible') void refreshUnread();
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
        unread.value = 0;
      });
      return () => h('a', {
        class: 'portal-inbox-link', href: '/#/inbox',
        'aria-label': unread.value ? `信箱，${unread.value} 封未读私信` : '信箱',
        title: '信箱',
      }, [icon(), h('span', { class: 'portal-inbox-text' }, '信箱'), h(Badge)]);
    },
  };

  const Page = {
    setup() {
      const messages = ref([]);
      const active = ref(null);
      const reader = ref(null);
      const page = ref(1);
      const more = ref(false);
      const busy = ref(false);
      const error = ref('');
      let disposed = false;

      async function load(target = page.value) {
        if (busy.value) return;
        busy.value = true;
        error.value = '';
        try {
          const { data } = await api.get(`/user/mailbox?page=${target}`);
          if (disposed) return;
          messages.value = data.messages;
          more.value = data.has_more;
          page.value = target;
          active.value = null;
          void refreshUnread();
        } catch {
          error.value = '暂时无法读取信箱，请重试。';
        } finally {
          busy.value = false;
        }
      }

      async function open(message) {
        if (busy.value) return;
        busy.value = true;
        error.value = '';
        try {
          const { data } = await api.post(`/user/mailbox/${message.id}/read`, {});
          if (disposed) return;
          active.value = data;
          messages.value = messages.value.map(item => item.id === message.id ? { ...item, read_at: data.read_at } : item);
          if (!message.read_at) unread.value = Math.max(0, unread.value - 1);
          void refreshUnread();
          requestAnimationFrame(() => reader.value?.focus());
        } catch {
          error.value = '暂时无法打开这封私信，请重试。';
        } finally {
          busy.value = false;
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
          h('button', { class: 'mailbox-secondary', type: 'button', disabled: busy.value, onClick: () => load() }, '刷新'),
        ]),
        error.value ? h('p', { class: 'mailbox-error', role: 'alert' }, error.value) : null,
        h('div', { class: 'mailbox-grid' }, [
          h('section', { class: 'mailbox-list', 'aria-label': '私信列表', 'aria-busy': busy.value }, [
            messages.value.length ? h('ul', {}, messages.value.map(message => h('li', { key: message.id }, [
              h('button', {
                type: 'button', class: ['mailbox-message', active.value?.id === message.id && 'is-open'],
                disabled: busy.value, 'aria-pressed': active.value?.id === message.id,
                onClick: () => open(message),
              }, [
                h('span', { class: 'mailbox-subject' }, [
                  !message.read_at ? h('span', { class: 'mailbox-dot', role: 'img', 'aria-label': '未读' }) : null,
                  h('strong', {}, message.subject),
                ]),
                h('time', { datetime: message.created_at }, messageDate(message.created_at)),
              ]),
            ]))) : h('p', { class: 'mailbox-placeholder' }, busy.value ? '正在读取私信…' : error.value ? '点击刷新重试。' : '暂时没有私信。'),
            page.value > 1 || more.value ? h('footer', { class: 'mailbox-pagination' }, [
              h('button', { class: 'mailbox-secondary', type: 'button', disabled: busy.value || page.value <= 1, onClick: () => load(page.value - 1) }, '上一页'),
              h('span', {}, `第 ${page.value} 页`),
              h('button', { class: 'mailbox-secondary', type: 'button', disabled: busy.value || !more.value, onClick: () => load(page.value + 1) }, '下一页'),
            ]) : null,
          ]),
          h('article', { class: 'mailbox-reader', ref: reader, tabindex: -1, 'aria-label': '私信正文' },
            active.value ? [
              h('h2', {}, active.value.subject),
              h('p', { class: 'mailbox-meta' }, [
                '管理员 · ', h('time', { datetime: active.value.created_at }, messageDate(active.value.created_at)),
              ]),
              h('p', { class: 'mailbox-body' }, active.value.body),
            ] : h('p', { class: 'mailbox-placeholder' }, messages.value.length ? '选择一封私信查看内容。' : '')
          ),
        ]),
      ]) });
    },
  };

  return { Badge, Toolbar, Page };
}
