#!/usr/bin/env python3
"""Bridge maintained 126 UI source to the shipped Xboard frontend; idempotent.
Run after an upstream theme update. Fail if its component boundary changes.
"""
from pathlib import Path
import re
import hashlib

root = Path(__file__).resolve().parents[1]
bundle = root / 'theme/Xboard/assets/umi.js'
source = bundle.read_text()
bridge = '''/*126_PLAN_CATALOG*/(window.Xboard126&&typeof window.Xboard126.createPlansPage==="function"?window.Xboard126.createPlansPage({h:Lr,ref:Et,onMounted:Dn,onUnmounted:Wn,Layout:Zj,QRCode:h$,Modal:RI,api:{get:e=>EN.get(e),post:(e,t)=>EN.post(e,t)},getConfig:()=>_N().appConfig,getUser:()=>BN().userInfo,refreshUser:()=>BN().getUserInfo(),confirm:e=>Promise.resolve(window.confirm(e)),openPayment:e=>window.location.assign(e),navigate:e=>qN.push(e)}):OX)/*126_END*/'''
if '/*126_PLAN_CATALOG*/' in source:
    source, count = re.subn(r'/\*126_PLAN_CATALOG\*/.*?/\*126_END\*/', lambda _: bridge, source)
else:
    marker = 'MX=Object.freeze(Object.defineProperty({__proto__:null,default:OX},Symbol.toStringTag,{value:"Module"}))'
    count = source.count(marker)
    source = source.replace(marker, marker.replace('default:OX', 'default:' + bridge))
if count != 1:
    raise SystemExit('Cannot locate the plan catalog component. Review the upstream frontend before building.')
source = re.sub(r';/\*126_SELECTED_PERIOD\*/.*?/\*126_END_PERIOD\*/', '', source)
# Keep the homepage action in the existing application toolbar.
header_original = 'Ir("div",jj,[Lr($j),Lr(Oj),Lr(xj),Lr(Aj)])'
header_replacement = 'Ir("div",jj,[/*126_HOME_LINK*/Ir("a",{href:"/",class:"portal-home-button"},"返回首页"),/*126_END_HOME*/Lr($j),Lr(Oj),Lr(xj),Lr(Aj)])'
if '/*126_HOME_LINK*/' not in source:
    if source.count(header_original) != 1:
        raise SystemExit('Cannot locate the application toolbar. Review the upstream frontend.')
    source = source.replace(header_original, header_replacement)
source = source.replace('Wj={class:"flex flex-col flex-1 overflow-hidden"}', 'Wj={class:"portal-app-main flex flex-col flex-1 overflow-hidden"}')
def replace_once(old, new):
    global source
    if old in source:
        if source.count(old) != 1:
            raise SystemExit('Ambiguous frontend boundary: ' + old[:70])
        source = source.replace(old, new)
    elif new not in source:
        raise SystemExit('Cannot locate frontend boundary: ' + old[:70])

# User credentials already expire after one year on the server.
replace_once('function PN(e){sd.set("access_token",e,21600)}', 'function PN(e){sd.set("access_token",e,31536000)}')
replace_once('redirect:"/node",meta:{isHidden:!1}', 'redirect:"/node",meta:{isHidden:!0}')
replace_once('title:"购买订阅",icon:"mdi-shopping-outline",order:10,group:{key:"subscribe",label:"订阅"}', 'title:"购买订阅",icon:"mdi-shopping-outline",order:11')
replace_once('JN={class:"h-15 f-c-c relative"}', 'JN={class:"portal-side-logo h-15 f-c-c relative"}')

replace_once('Qj={class:"cus-scroll-y wh-full flex-col bg-[#f5f6fb] p-1 dark:bg-hex-121212 md:p-4"}',
    'Qj={class:"portal-page cus-scroll-y wh-full flex-col"}')
replace_once('Ir("header",{class:"flex items-center bg-white px-4",dark:"bg-dark border-0",',
    'Ir("header",{class:"portal-toolbar flex items-center px-4",')
replace_once('vq={class:"mb-1 md:mb-10"}', 'vq={class:"dashboard-grid"}')
replace_once('Lr(E,{title:e.$t("我的订阅"),class:"mt-1 rounded-md md:mt-5"}',
    'Lr(E,{title:e.$t("我的订阅"),class:"dashboard-subscription"}')
replace_once('Lr(E,{title:e.$t("捷径"),class:"mt-5 rounded-md","content-style":"padding: 0"}',
    'Lr(E,{title:e.$t("捷径"),class:"dashboard-shortcuts","content-style":"padding: 0"}')
replace_once('zr("div",{key:2,class:"cursor-pointer pt-5 text-center",onClick:t[10]',
    'zr("button",{key:2,type:"button",class:"dashboard-plan-empty",onClick:t[10]')
replace_once('wq={class:"text-block mb-4 pt-5 text-xl font-semibold"}',
    'wq={class:"dashboard-plan-name"}')

orders_bridge = '/*126_ORDERS*/(window.Xboard126&&window.Xboard126.createOrdersPage?window.Xboard126.createOrdersPage({h:Lr,ref:Et,onMounted:Dn,Layout:Zj,api:{get:e=>EN.get(e),post:(e,t)=>EN.post(e,t)},getConfig:()=>_N().appConfig,navigate:e=>qN.push(e),confirm:e=>Promise.resolve(window.confirm(e))}):UK)/*126_END_ORDERS*/'
if '/*126_ORDERS*/' in source:
    source = re.sub(r'/\*126_ORDERS\*/.*?/\*126_END_ORDERS\*/', lambda _: orders_bridge, source)
else:
    replace_once('VK=Object.freeze(Object.defineProperty({__proto__:null,default:UK},Symbol.toStringTag,{value:"Module"}))', 'VK=Object.freeze(Object.defineProperty({__proto__:null,default:'+orders_bridge+'},Symbol.toStringTag,{value:"Module"}))')

# Give each order its own checkout instance, including navigation between order IDs.
old_checkout = 'window.Xboard126.createSupplementPage({h:Lr,ref:Et,onMounted:Dn,onUnmounted:Wn,Layout:Zj,QRCode:h$,api:{get:e=>EN.get(e),post:(e,t)=>EN.post(e,t)},getConfig:()=>_N().appConfig,navigate:e=>qN.push(e),'
checkout = old_checkout.replace('createSupplementPage', 'createOrderCheckout').replace(
    'navigate:e=>qN.push(e),', 'navigate:e=>qN.push(e),confirm:e=>Promise.resolve(window.confirm(e)),openPayment:e=>window.location.assign(e),refreshUser:()=>BN().getUserInfo(),'
)
order_setup = 'fX=zn({__name:"detail",setup(e){const t=_N(),n=BN(),o=Yl(),r=e=>jf.global.t(e);'
old_order = order_setup+'if(/^SUP[a-f0-9]{29}$/.test(o.params.trade_no))return '+old_checkout+'tradeNo:o.params.trade_no});function i(e){'
replace_once(old_order if old_order in source else order_setup+'function i(e){',
    order_setup+'if(window.Xboard126?.createOrderCheckout){const checkout=zn({setup:()=>'+checkout+'tradeNo:o.params.trade_no})});return ()=>Lr(checkout,{key:o.params.trade_no})}function i(e){')
order_module = 'vX=Object.freeze(Object.defineProperty({__proto__:null,default:fX},Symbol.toStringTag,{value:"Module"})),'
product_module = 'SupplementProductModule126=Object.freeze(Object.defineProperty({__proto__:null,default:zn({name:"SupplementProduct126",setup(){return '+checkout+'productCode:Yl().params.product_code})}})},Symbol.toStringTag,{value:"Module"})),'
old_product_module = product_module.replace(checkout, old_checkout)
if product_module not in source:
    if old_product_module in source:
        replace_once(old_product_module, product_module)
    else:
        replace_once(order_module+'mX=', order_module+product_module+'mX=')
order_route = 'name:"OrderDetail",path:"order/:trade_no",component:()=>Zl((()=>Promise.resolve().then((()=>vX))),void 0),meta:{title:"订单详情",icon:"mdi:doc",order:1,isHidden:!0}}'
product_route = '{name:"SupplementProduct",path:"supplement/:product_code",component:()=>Zl((()=>Promise.resolve().then((()=>SupplementProductModule126))),void 0),meta:{title:"补差价",isHidden:!0}}'
replace_once(order_route+']},ss=', order_route+','+product_route+']},ss=')
anonymous_guard = 'UN.includes(o.path)?i():i({path:"/login"})'
supplement_guard = r'UN.includes(o.path)?i():i({path:"/login",query:/^\/(?:supplement\/[a-f0-9]{32}|order\/SUP[a-f0-9]{29})$/.test(o.path)?{redirect:o.path}:{}})'
purchase_guard = supplement_guard.replace('(?:supplement', '(?:plan|supplement')
detail_guard = purchase_guard.replace(r'order\/SUP[a-f0-9]{29}', r'order\/[a-zA-Z0-9_-]{1,36}')
previous_guard = next((guard for guard in [purchase_guard, supplement_guard, anonymous_guard] if guard in source), anonymous_guard)
replace_once(previous_guard, detail_guard)
guard_start = 'e.beforeEach(((o,r,i)=>v(this,null,(function*(){var r,a;dd().value?'
legacy_checkout = 'if(o.path==="/plan"&&typeof o.query.trade_no==="string"&&/^[a-zA-Z0-9_-]{1,36}$/.test(o.query.trade_no))return i({path:"/order/"+o.query.trade_no,replace:!0});'
replace_once(guard_start, guard_start.replace('dd().value?', legacy_checkout+'dd().value?'))

# The dashboard keeps the ticket and traffic alerts, with payment actions in order history.
dashboard_payment_alert = 'R.value[0]&&R.value[0]>0?(_r(),Rr(I,{key:1,type:"error","show-icon":!1,bordered:!0,closable:"",class:"mb-1"},{default:hn((()=>[Dr(oe(e.$t("还有没支付的订单"))+" ",1),Lr(_,{text:"",strong:"",onClick:t[6]||(t[6]=e=>It(qN).push("/order"))},{default:hn((()=>[Dr(oe(e.$t("立即支付")),1)])),_:1})])),_:1})):$r("",!0),'
replace_once(dashboard_payment_alert, '/*126_ORDER_ALERT_REMOVED*/')
replace_once('R.value[1]&&R.value[1]>0||R.value[0]&&R.value[0]>0?(_r(),zr("div",mq,',
    'R.value[1]>0||w.value>=70?(_r(),zr("div",mq,')
reset_order_gate = 'const o=null==(e=yield MN())?void 0:e.data,r=null==o?void 0:o.find((e=>e.status===ZV.PENDING));if(r){if(!(yield window.$dialog.confirm({title:t("注意"),type:"info",content:t("你还有未完成的订单，购买前需要先进行取消，确定取消先前的订单吗？"),positiveText:t("确认取消"),negativeText:t("返回我的订单"),showIcon:!1})))return void qN.push("order");{const e=r.trade_no;if(!(yield FN(e)))return}}'
replace_once(reset_order_gate, '/*126_RESET_TRAFFIC_ORDER*/')

# Keep the purchase destination when a visitor switches between signing in and signing up.
replace_once('to:"/register",class:"text-gray-500"', 'to:{path:"/register",query:qN.currentRoute.value.query.redirect==="/plan"?{redirect:"/plan"}:{}},class:"text-gray-500"')
replace_once('key:1,to:"/login",class:"text-gray-500"', 'key:1,to:{path:"/login",query:qN.currentRoute.value.query.redirect==="/plan"?{redirect:"/plan"}:{}},class:"text-gray-500"')
replace_once('PN(l.auth_data),f.value="",n.push("/")', 'PN(l.auth_data),f.value="",n.push(qN.currentRoute.value.query.redirect==="/plan"?"/plan":"/")')


# The common page layout renders an inline announcement, including on route changes.
notice_component = 'window.Xboard126&&window.Xboard126.createNotice?(window.Xboard126.Notice||(window.Xboard126.Notice=window.Xboard126.createNotice({h:Lr,ref:Et,onMounted:Dn,onUnmounted:Wn,api:{get:e=>EN.get(e)},getPath:()=>qN.currentRoute.value.path,renderMarkdown:e=>new qV({html:!0,breaks:!0,linkify:!0}).render(e)}))):null'
replace_once('const o=Yj,r=$E;return _r(),Rr(vi', 'const o=Yj,r=$E,a='+notice_component+';return _r(),Rr(vi')
replace_once('Ir("section",Qj,[to(t.$slots,"default"),e.showFooter?', 'Ir("section",Qj,[a?Lr(a):null,to(t.$slots,"default"),e.showFooter?')
old_notice = 'M=()=>v(this,null,(function*(){const{data:e}=yield EN.get("/user/notice/fetch");z.value=e;const t=e.find((e=>{var t;return null==(t=e.tags)?void 0:t.includes("弹窗")}));t&&(s.value=!0,c.value=t)}))'
replace_once(old_notice, 'M=()=>Promise.resolve()/*126_INLINE_NOTICE*/')
bundle.write_text(source)

# Generate an isolated admin entry; never modify the upstream Git submodule.
import json
manifest = json.loads((root / 'public/assets/admin/manifest.json').read_text())
entry = manifest['index.html']['file']
admin = (root / 'public/assets/admin' / entry).read_text()
patches = json.loads((root / 'resources/ui/admin-notice-bridge.json').read_text())
start = admin.find(patches['start'])
end = admin.find(patches['end'], start)
if start < 0 or end < 0:
    raise SystemExit('Cannot locate the admin notice form. Review the upstream admin frontend.')
form = admin[start:end]
for old, new in patches['replacements']:
    if form.count(old) != 1:
        raise SystemExit('Cannot locate the admin notice form boundary: ' + old[:60])
    form = form.replace(old, new)
admin = admin[:start] + form + admin[end:]
digest = hashlib.sha256((root / 'public/assets/126/admin-notice.js').read_bytes()).hexdigest()[:12]
admin = 'import{noticePageField as renderNoticePages}from"/assets/126/admin-notice.js?v='+digest+'";' + admin
supplement_toolbar = 'children:[Q.jsx(f6t,{refetch:t}),Q.jsx(u8e,{placeholder:n("search.placeholder")'
if admin.count(supplement_toolbar) != 1:
    raise SystemExit('Cannot locate the admin order toolbar.')
supplement_button = 'Q.jsx(SupplementOrderButton,{react:H,submit:e=>RL(jD+"/order/supplement",e),list:()=>IL(jD+"/order/supplement")}),'
admin = admin.replace(supplement_toolbar, supplement_toolbar.replace('children:[', 'children:['+supplement_button))
digest = hashlib.sha256((root / 'public/assets/126/admin-supplement.js').read_bytes()).hexdigest()[:12]
admin = 'import{SupplementOrderButton}from"/assets/126/admin-supplement.js?v='+digest+'";' + admin
# Worker and lazy asset URLs still resolve relative to the original admin entry.
admin = admin.replace('import.meta.url', 'new URL('+json.dumps('/assets/admin/'+entry, ensure_ascii=False, separators=(',', ':'))+',window.location.origin).href')
output = root / 'public/theme/126-admin'
output.mkdir(parents=True, exist_ok=True)
filename = 'admin-app.' + hashlib.sha256(admin.encode()).hexdigest()[:20] + '.js'
(output / filename).write_text(admin)
print('126 admin preview entry is ready: /theme/126-admin/' + filename)
