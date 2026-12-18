export const noticePages = [
  ['dashboard', '仪表盘'], ['plan', '购买订阅'], ['order', '我的订单'],
  ['knowledge', '使用文档'], ['profile', '个人中心'], ['invite', '我的邀请'],
  ['ticket', '我的工单'], ['traffic', '流量明细'],
];

// Receives the admin application's existing React JSX runtime and form field.
export function noticePageField(jsx, field) {
  if (field.name === 'popup') {
    return jsx.jsxs('label', { style: { display: 'flex', alignItems: 'center', gap: 10, cursor: 'pointer' }, children: [
      jsx.jsx('input', { type: 'checkbox', checked: !!field.value, onChange: e => field.onChange(e.target.checked) }),
      jsx.jsx('strong', { children: '弹窗公告' }),
      jsx.jsx('span', { style: { fontSize: 12, opacity: .8 }, children: '启用后，所有人（含未登录访客）打开网站或 App 时都会看到，内容将公开。' }),
    ] });
  }
  const selected = Array.isArray(field.value) ? field.value : ['dashboard'];
  return jsx.jsxs('fieldset', { style: { border: '1px solid #dce3ee', borderRadius: 10, padding: 16 }, children: [
    jsx.jsx('legend', { style: { fontWeight: 700, fontSize: 14, padding: '0 5px' }, children: '显示页面' }),
    jsx.jsx('p', { style: { fontSize: 12, opacity: .7, margin: '0 0 12px' }, children: '可多选；每个页面只直接展示排序最靠前的一条已启用公告。不勾选则不在页面内展示，不影响弹窗。' }),
    jsx.jsx('div', { style: { display: 'flex', flexWrap: 'wrap', gap: '12px 22px' }, children: noticePages.map(([value, label]) => jsx.jsxs('label', {
      style: { display: 'inline-flex', alignItems: 'center', gap: 7, cursor: 'pointer', fontSize: 13 },
      children: [jsx.jsx('input', { type: 'checkbox', checked: selected.includes(value), onChange: event => field.onChange(event.target.checked ? [...selected, value] : selected.filter(page => page !== value)) }), label],
    }, value)) }),
  ] });
}
