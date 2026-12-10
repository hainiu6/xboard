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
replace_once('zr("div",JN,[It(t).logo?', 'zr("div",{...JN,style:G({height:It(K$).height+"px"})},[It(t).logo?')
menu_toggle = 'Rr(i,{size:"20","cursor-pointer":"",onClick:It(t).switchCollapsed},{default:hn((()=>[It(t).collapsed?(_r(),Rr(o,{key:0})):(_r(),Rr(r,{key:1}))])),_:1},8,["onClick"])'
replace_once(menu_toggle,
    'Rr("button",{type:"button",class:"portal-menu-toggle","aria-label":"侧边菜单","aria-expanded":!It(t).collapsed,onClick:It(t).switchCollapsed},[Lr(i,{size:18,"aria-hidden":"true"},{default:()=>[It(t).collapsed?Lr(o):Lr(r)]})],8,["aria-expanded","onClick"])')

replace_once('Qj={class:"cus-scroll-y wh-full flex-col bg-[#f5f6fb] p-1 dark:bg-hex-121212 md:p-4"}',
    'Qj={class:"portal-page cus-scroll-y wh-full flex-col"}')
replace_once('Ir("header",{class:"flex items-center bg-white px-4",dark:"bg-dark border-0",',
    'Ir("header",{class:"portal-toolbar flex items-center px-4",')
replace_once('vq={class:"mb-1 md:mb-10"}', 'vq={class:"dashboard-grid"}')
replace_once('Lr(E,{title:e.$t("我的订阅"),class:"mt-1 rounded-md md:mt-5"}',
    'Lr(E,{title:e.$t("我的订阅"),class:"dashboard-subscription"}')
if 'class:"dashboard-actions"' not in source:
    replace_once('Lr(E,{title:e.$t("捷径"),class:"mt-5 rounded-md","content-style":"padding: 0"}',
        'Lr(E,{title:e.$t("捷径"),class:"dashboard-shortcuts","content-style":"padding: 0"}')

# Keep field labels visible when users enter account details.
auth_fields = [
    ('vQ', '邮箱', 'email', 'autocomplete:"email"'),
    ('mQ', '邮箱验证码', 'email-code', 'autocomplete:"one-time-code"'),
    ('gQ', '密码', 'password', 'autocomplete:$.value==="login"?"current-password":"new-password"'),
    ('bQ', '再次输入密码', 'confirmation', 'autocomplete:"new-password"'),
    ('yQ', '邀请码', 'invite', ''),
]
for wrapper, label, name, attributes in auth_fields:
    field_id = 'auth-' + name
    field_start = 'Ir("div",'+wrapper+',['
    label_node = f'Ir("label",{{for:"{field_id}",class:"auth-field-label"}},oe(e.$t("{label}")),1),'
    if field_start + label_node not in source:
        replace_once(field_start, field_start + label_node)
    start = source.index(field_start + label_node)
    placeholder = source.index('placeholder:', start)
    end = source.index('},null,8,', placeholder)
    props = '"input-props":{id:"'+field_id+'"' + (',' + attributes if attributes else '') + '}'
    if 'id:"'+field_id+'"' not in source[start:end]:
        before = source[start:end]
        if name in ('email', 'password'):
            updated = re.sub(r'"input-props":\{autocomplete:"[^"]+"\}', lambda _: props, before, count=1)
        else:
            updated = before.replace('placeholder:', props + ',placeholder:', 1)
        if before == updated:
            raise SystemExit('Cannot label auth field: ' + name)
        source = source[:start] + updated + source[end:]
        if name == 'password':
            keys = source.index('["value","placeholder"]', start + len(updated))
            source = source[:keys] + '["value","placeholder","input-props"]' + source[keys + len('["value","placeholder"]'):]

# Keep the client importer and its dismissal control.
dashboard_import_state = 'const u=Et(!1),d=Et(!1),p=Et(""),h=Et(["auto"])'
import_handlers = ',openSubscription=()=>{u.value=!0},closeSubscription=()=>{u.value=!1}'
if dashboard_import_state + import_handlers not in source:
    replace_once(dashboard_import_state, dashboard_import_state + import_handlers)
import_help = 'Dr(oe(e.$t("不会使用，查看使用教程")),1)])),_:1})'
replace_once(import_help+'])])),_:1})])),_:1},8,["show"])',
    import_help+',Lr(_,{class:"dashboard-close-import w-full",onClick:closeSubscription},{default:()=>e.$t("关闭")})'+'])])),_:1})])),_:1},8,["show"])')
# Group subscription status, usage and the existing actions in a single card.
subscription_start = 'Lr(E,{title:e.$t("我的订阅"),class:"dashboard-subscription"}'
subscription_end = ',Lr(E,{title:e.$t("捷径"),class:"dashboard-shortcuts"'
dashboard_overview = '''Lr(E,{title:e.$t("我的订阅"),class:"dashboard-subscription"},{
  default:()=>{
    const subscription=b.value;
    if(!subscription) return Lr($,null,{default:()=>[
      Lr(D,{height:"20px",width:"33%"}),
      Lr(D,{height:"20px",width:"66%"}),
      Lr(D,{height:"20px"})
    ]});
    if(!subscription.plan_id) return Lr("div",{class:"dashboard-empty-state"},[
      Lr("p",null,e.$t("暂无订阅")),
      Lr("button",{type:"button",class:"dashboard-plan-empty",onClick:()=>It(qN).push("/plan")},
        e.$t("购买订阅"))
    ]);
    const {expired_at:expiry,next_reset_at:resetAt,plan,subscribe_url:subscribeUrl}=subscription;
    const expires=Number(expiry)>0;
    const secondsLeft=expires?Number(expiry)-Date.now()/1000:0;
    const expired=expires&&secondsLeft<0;
    const expiryText=expired?e.$t("已过期"):expires?e.$tc("于 {date} 到期，距离到期还有 {day} 天。",{
      date:It(qf)(expiry),day:Math.floor(secondsLeft/86400)
    }):expiry===null?e.$t("该订阅长期有效"):"";
    const used=Number(subscription.u||0)+Number(subscription.d||0);
    const total=Number(subscription.transfer_enable||0);
    const gigabytes=bytes=>It(Kf)(bytes/1024/1024/1024)+" GB";
    const usage=e.$tc("已用 {used} / 总计 {total}",{used:gigabytes(used),total:gigabytes(total)});
    return Lr("div",{class:"dashboard-overview"},[
      Lr("div",{class:"dashboard-overview-plan"},[
        Lr("h2",{class:"dashboard-plan-name"},plan?.name||""),
        expiryText?Lr("p",{class:["dashboard-expiry",expired&&"is-expired"]},expiryText):null,
        Lr("div",{class:"dashboard-subscription-actions"},[
          expired?Lr(_,{type:"primary",onClick:()=>It(qN).push("/plan/"+subscription.plan_id)},
            {default:()=>e.$t("续费订阅")}):null,
          subscribeUrl?Lr(_,{type:expired?"default":"primary",class:"dashboard-import",onClick:openSubscription},
            {default:()=>e.$t("一键订阅")}):null
        ])
      ]),
      Lr("div",{class:"dashboard-overview-traffic"},[
        Lr("a",{class:"dashboard-traffic-link",href:"/#/traffic"},e.$t("流量明细")+" →"),
        Lr("div",{class:"dashboard-traffic-summary"},usage),
        Lr(N,{type:"line",percentage:Math.max(0,Math.min(w.value,100)),color:T.value}),
        !expired&&resetAt?Lr("p",{class:"dashboard-reset-date"},e.$t("已用流量将在 {time} 重置",{
          time:It(Vf)(resetAt,"YYYY-MM-DD HH:mm")
        })):null,
        !expired&&w.value>=70?Lr(_,{text:true,type:"primary",onClick:A},
          {default:()=>e.$t("重置已用流量")}):null
      ])
    ]);
  }
})'''
if dashboard_overview not in source:
    start = source.index(subscription_start)
    end = source.index(subscription_end, start)
    source = source[:start] + dashboard_overview + source[end:]

# Keep shortcuts keyboard-accessible, with the same routes as the surrounding portal.
shortcut_start = 'Lr(E,{title:e.$t("捷径"),class:"dashboard-shortcuts","content-style":"padding: 0"}'
dashboard_shortcuts = '''Lr(E,{title:e.$t("捷径"),class:"dashboard-shortcuts"},{
  default:()=>Lr("div",{class:"dashboard-actions"},[
    {title:"查看教程",open:()=>It(qN).push("/knowledge")},
    {title:b.value?.plan_id?"续费订阅":"购买订阅",open:()=>It(qN).push(It(i).plan_id?"/plan/"+It(i).plan_id:"/plan")},
    {title:"我的订单",open:()=>It(qN).push("/order")},
    {title:"我的工单",open:()=>It(qN).push("/ticket")}
  ].map(({title,open})=>Lr("button",{type:"button",key:title,onClick:open},[
    Lr("span",null,e.$t(title)),
    Lr("span",{"aria-hidden":"true",class:"dashboard-action-arrow"},"→")
  ])))
})'''
if dashboard_shortcuts not in source:
    start = source.index(shortcut_start)
    shortcut_end = ',8,["title"])])]})),_:1})}}}),jq='
    end = source.index(shortcut_end, start)
    source = source[:start] + dashboard_shortcuts + source[end + len(',8,["title"])'):]

# Reuse the subscription response and the existing configuration documentation.
dashboard_extra = ''',
Lr(E,{title:e.$t("连接指南"),class:"dashboard-connect"},{
  default:()=>[
    Lr("ol",{class:"dashboard-setup-steps"},[
      ["安装客户端","在使用文档里选择对应设备的教程。"],
      ["导入订阅",b.value?.plan_id?"通过「一键订阅」导入客户端，或复制链接后手动导入。":"选购套餐后，在仪表盘使用「一键订阅」。"],
      ["连接节点","在客户端选择所需节点，开启连接。"]
    ].map(([title,detail],index)=>Lr("li",{key:title},[
      Lr("span",{class:"dashboard-step-number","aria-hidden":"true"},String(index+1)),
      Lr("div",null,[Lr("strong",null,e.$t(title)),Lr("p",null,e.$t(detail))])
    ]))),
    Lr("a",{class:"dashboard-connect-link",href:"/#/knowledge"},e.$t("使用文档")+" →")
  ]
}),
b.value?.plan_id?Lr(E,{title:e.$t("订阅详情"),class:"dashboard-details"},{
  default:()=>{
    const {u,d,device_limit:deviceLimit,speed_limit:speedLimit}=b.value;
    const rows=[
      ["上传流量",It(Kf)(Number(u||0)/1024/1024/1024)+" GB"],
      ["下载流量",It(Kf)(Number(d||0)/1024/1024/1024)+" GB"],
      ["设备上限",deviceLimit===null?e.$t("不限"):deviceLimit===undefined?"—":String(deviceLimit)],
      ["速率上限",speedLimit===null?e.$t("不限"):speedLimit===undefined?"—":speedLimit+" Mbps"]
    ];
    return Lr("dl",{class:"dashboard-detail-grid"},rows.map(([label,value])=>
      Lr("div",{key:label},[Lr("dt",null,e.$t(label)),Lr("dd",null,value)])));
  }
}):null'''
if dashboard_shortcuts + dashboard_extra not in source:
    source = source.replace(dashboard_shortcuts, dashboard_shortcuts + dashboard_extra, 1)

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
home_guard = detail_guard.replace('(?:plan|', '(?:plan|knowledge|ticket|')
previous_guard = next((guard for guard in [detail_guard, purchase_guard, supplement_guard, anonymous_guard] if guard in source), anonymous_guard)
replace_once(previous_guard, home_guard)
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

# Keep homepage destinations when a visitor switches between signing in and signing up.
auth_redirect = 'qN.currentRoute.value.query.redirect'
auth_home_destination = '["/plan","/knowledge","/ticket"].includes('+auth_redirect+')'
for prefix, path in [('', '/register'), ('key:1,', '/login')]:
    original = prefix+'to:"'+path+'",class:"text-gray-500"'
    previous = prefix+'to:{path:"'+path+'",query:'+auth_redirect+'==="/plan"?{redirect:"/plan"}:{}},class:"text-gray-500"'
    replacement = prefix+'to:{path:"'+path+'",query:'+auth_home_destination+'?{redirect:'+auth_redirect+'}:{}},class:"text-gray-500"'
    replace_once(previous if previous in source else original, replacement)
register_auth = 'PN(l.auth_data),f.value="",n.push('
replace_once(register_auth+(auth_redirect+'==="/plan"?"/plan":"/")' if register_auth+auth_redirect in source else '"/")'),
    register_auth+auth_home_destination+'?'+auth_redirect+':"/")')


# The common page layout renders an inline announcement, including on route changes.
notice_component = 'window.Xboard126&&window.Xboard126.createNotice?(window.Xboard126.Notice||(window.Xboard126.Notice=window.Xboard126.createNotice({h:Lr,ref:Et,onMounted:Dn,onUnmounted:Wn,api:{get:e=>EN.get(e)},getPath:()=>qN.currentRoute.value.path,renderMarkdown:e=>new qV({html:!0,breaks:!0,linkify:!0}).render(e)}))):null'
replace_once('const o=Yj,r=$E;return _r(),Rr(vi', 'const o=Yj,r=$E,a='+notice_component+';return _r(),Rr(vi')
notice_slot = 'Ir("section",Qj,[a?Lr(a):null,to(t.$slots,"default"),e.showFooter?'
workspace_slot = '''Ir("section",workspace?{class:Qj.class+" portal-workspace","data-page":routeName}:Qj,[
  a?Lr(a):null,
  ...(workspace&&routeName!=="Order"&&routeName!=="Inbox"?[Ir("div",{class:"portal-workspace-heading"},[
    Ir("h1",null,t.$t(route.meta.title))
  ])]:[]),
  to(t.$slots,"default"),e.showFooter?'''
replace_once('Ir("section",Qj,[to(t.$slots,"default"),e.showFooter?',
    notice_slot if workspace_slot not in source else workspace_slot)
# Limit the workspace to account pages. Purchase and payment pages keep their existing layout.
workspace_routes = '["dashboard","Knowledge","Order","Invite","Profile","Ticket","TicketDetail","Inbox","Traffic","Node"]'
replace_once('default:!1}},setup:e=>(t,n)=>{const o=Yj,r=$E,a='+notice_component+';return _r(),Rr(vi',
    'default:!1}},setup:e=>{const route=Yl(),routeName=route.name,workspace='+workspace_routes+'.includes(routeName);return(t,n)=>{const o=Yj,r=$E,a='+notice_component+';return _r(),Rr(vi')
replace_once(notice_slot, workspace_slot)
replace_once('Lr(r,{bottom:20,class:"z-99999"})])])),_:3})}}),Jj=',
    'Lr(r,{bottom:20,class:"z-99999"})])])),_:3})}}}),Jj=')

# Keep the existing article endpoints and Markdown renderer in the document directory.
knowledge_search = 'Rr(x,{"show-footer":!1},{default:hn((()=>[Lr(p,null,{default:hn((()=>[Lr(c,{placeholder:e.$t("使用文档"),value:a.value'
replace_once(knowledge_search, knowledge_search.replace('Lr(p,null', 'Lr(p,{class:"knowledge-search"}')
    .replace('placeholder:e.$t("使用文档")', 'placeholder:e.$t("搜索文档"),"input-props":{"aria-label":e.$t("搜索文档")}'))
replace_once('title:n,class:"mt-5 rounded-md",contentStyle:"padding:0"', 'title:n,class:"knowledge-group",contentStyle:"padding:0"')
knowledge_row = 'Rr(v,{key:t.id,onClick:e=>i(t.id)},{default:hn((()=>[Ir("div",yK,[Ir("div",xK,oe(t.title),1),Ir("div",CK,oe(e.$t("最后更新"))+" "+oe(It(qf)(t.updated_at)),1)])])),_:2},1032,["onClick"])'
replace_once(knowledge_row, '''Rr(v,{key:t.id,class:"knowledge-item"},{default:hn((()=>[
    Lr("button",{type:"button",class:"knowledge-entry",onClick:()=>i(t.id)},[
      Lr("span",{class:"knowledge-title"},t.title),
      t.updated_at?Lr("span",{class:"knowledge-date"},e.$t("最后更新")+" "+It(qf)(t.updated_at)):null,
      Lr("span",{class:"knowledge-arrow","aria-hidden":"true"},"›")
    ])
  ])),_:2},1024)''')
knowledge_drawer = 'Lr(y,{show:o.value,"onUpdate:show":t[3]||(t[3]=e=>o.value=e),width:"80%",placement:"right"}'
replace_once(knowledge_drawer, knowledge_drawer.replace('width:"80%"', 'width:"min(880px, 100vw)",class:"knowledge-drawer"'))
replace_once('class:"custom-html-style markdown-body"},null,8,wK)', 'class:"custom-html-style markdown-body knowledge-article"},null,8,wK)')
knowledge_groups = 'eo(s.value,((t,n)=>(_r(),Rr(g,{key:n,title:n,class:"knowledge-group"'
replace_once(')):$r("",!0),(_r(!0),zr(yr,null,'+knowledge_groups,
    ')):$r("",!0),!l.value&&!Object.keys(s.value??{}).length?Lr("p",{class:"knowledge-empty",role:"status"},e.$t(a.value?"未找到相关文档":"暂无文档")):null,(_r(!0),zr(yr,null,'+knowledge_groups)

old_notice = 'M=()=>v(this,null,(function*(){const{data:e}=yield EN.get("/user/notice/fetch");z.value=e;const t=e.find((e=>{var t;return null==(t=e.tags)?void 0:t.includes("弹窗")}));t&&(s.value=!0,c.value=t)}))'
replace_once(old_notice, 'M=()=>Promise.resolve()/*126_INLINE_NOTICE*/')
mailbox_helper = '''/*126_MAILBOX*/
mailboxUi126=()=>{
    const portal = window.Xboard126;
    if (!portal?.createMailbox) return null;
    return portal.Mailbox ??= portal.createMailbox({
      h:Lr, ref:Et, onMounted:Dn, onUnmounted:Wn, Layout:Zj,
      api:{get:path=>EN.get(path),post:(path,data)=>EN.post(path,data)},
      icon:()=>j$("mdi-email-outline",{size:18})(),
      ticketIcon:()=>j$("mdi-comment-alert-outline",{size:18})()
    });
},
ticketPost126=(path,data)=>EN.post(path,data).then(result=>{
    if(result?.data===true) void mailboxUi126()?.refreshTickets();
    return result;
}),
/*126_END_MAILBOX*/
'''
if '/*126_MAILBOX*/' not in source:
    side_logo = 'JN={class:"portal-side-logo h-15 f-c-c relative"}'
    replace_once(side_logo, mailbox_helper + side_logo)
else:
    source = re.sub(r'/\*126_MAILBOX\*/.*?/\*126_END_MAILBOX\*/\n', lambda _: mailbox_helper, source, count=1, flags=re.S)
mailbox_menu_label = 'label:n(l),key:u,path:s(t,a)'
old_mailbox_menu_label = 'label:u==="Inbox"?()=>Lr("span",{class:"mailbox-menu-label"},[n(l),mailboxUi126()?Lr(mailboxUi126().Badge):null]):n(l),key:u,path:s(t,a)'
if old_mailbox_menu_label in source:
    source = source.replace(old_mailbox_menu_label, mailbox_menu_label)
replace_once(mailbox_menu_label,
    'label:["Inbox","Ticket"].includes(u)?()=>Lr("span",{class:"portal-count-label"},[Lr("span",null,n(l)),mailboxUi126()?Lr(u==="Inbox"?mailboxUi126().Badge:mailboxUi126().TicketBadge):null]):n(l),key:u,path:s(t,a)')
mailbox_toolbar = '/*126_END_HOME*/Lr($j),Lr(Oj),Lr(xj),Lr(Aj)'
old_mailbox_toolbar = '/*126_END_HOME*/mailboxUi126()?Lr(mailboxUi126().Toolbar):null,Lr($j),Lr(Oj),Lr(xj),Lr(Aj)'
if old_mailbox_toolbar in source:
    source = source.replace(old_mailbox_toolbar, mailbox_toolbar)
replace_once(mailbox_toolbar,
    '/*126_END_HOME*/mailboxUi126()?Lr(mailboxUi126().Toolbar):null,Lr($j),Lr(Oj),Lr(xj,{class:"portal-fullscreen"}),Lr(Aj)')
for action in ('save', 'reply', 'close', 'withdraw'):
    replace_once(f'EN.post("/user/ticket/{action}",', f'ticketPost126("/user/ticket/{action}",')
replace_once('const n=li("div",{class:["h-1.5 w-1.5 rounded-full mr-1.3",1===e.status?"bg-green-500":0===e.reply_status?"bg-blue-500":"bg-red-500"]});return li("div",{class:"flex items-center"},[n,1===e.status?t("已关闭"):0===e.reply_status?t("已回复"):t("待回复")])',
    'const n=Number(e.status)===1?"closed":Number(e.reply_status)===1?"replied":"pending";return li("span",{class:["portal-ticket-status","is-"+n]},t(n==="closed"?"已关闭":n==="replied"?"已回复":"待回复"))')
replace_once('Lr(h,{class:"rounded-md",title:e.$t("工单历史")}', 'Lr(h,{class:"portal-ticket-history",title:e.$t("工单历史")}')
replace_once('RY={class:"relative",style:{height:"calc(100% - 70px)"}},EY={class:"mb-2 mt-2 text-sm text-gray-500"},OY={class:"mb-2 inline-block rounded-md bg-gray-50 pb-8 pl-4 pr-4 pt-2"}',
    'RY={class:"portal-ticket-thread"},EY={class:"portal-ticket-time"},OY={class:"portal-ticket-message"}')
replace_once('p=i.value)?void 0:p.subject,class:"h-full overflow-hidden"', 'p=i.value)?void 0:p.subject,class:"portal-ticket-conversation"')
replace_once('class:"absolute right-0 h-full",ref_key:"scrollbarRef"', 'class:"portal-ticket-scroll",ref_key:"scrollbarRef"')
replace_once('e.is_me?"text-right":"text-left"', 'e.is_me?"portal-ticket-entry is-own":"portal-ticket-entry"')
replace_once('Lr(u,{size:"large",class:"mt-8"', 'Lr(u,{size:"large",class:"portal-ticket-compose"')
replace_once('class:"portal-home-button"},"返回首页"', 'class:"portal-home-button","aria-label":"返回首页"},"返回首页"')
inbox_route = '{name:"Inbox",path:"inbox",component:{setup:()=>mailboxUi126()?.Page.setup()??(()=>Lr(Zj,null,{default:()=>"信箱暂时无法使用。"}))},meta:{title:"信箱",icon:"mdi-email-outline",order:1,group:{key:"user",label:"用户"}}}'
mailbox_module = 'Object.freeze(Object.defineProperty({__proto__:null,default:{name:"mailbox",path:"/",component:()=>Zl(()=>Promise.resolve(qj),void 0),redirect:"/inbox",meta:{isHidden:!1},children:['+inbox_route+']}},Symbol.toStringTag,{value:"Module"}))'
module_entry = '"/src/views/ticket/route.ts":fs'
replace_once(module_entry+',"/src/views/traffic/route.ts":ms', module_entry+',"/src/views/inbox/route.ts":'+mailbox_module+',"/src/views/traffic/route.ts":ms')
bundle.write_text(source)

# Generate an isolated admin entry; never modify the upstream Git submodule.
import json
manifest = json.loads((root / 'public/assets/admin/manifest.json').read_text())
entry = manifest['index.html']['file']
admin = (root / 'public/assets/admin' / entry).read_text()
login_storage = 'Mf.set(Af,e,259200)'
if admin.count(login_storage) != 1:
    raise SystemExit('Cannot locate the admin login storage lifetime.')
admin = admin.replace(login_storage, 'Mf.set(Af,e,31536000)')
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
user_toolbar = 'children:[Q.jsx(u8t,{refetch:t}),Q.jsx(u8e,{placeholder:i("filter.email_search")'
if admin.count(user_toolbar) != 1:
    raise SystemExit('Cannot locate the admin user toolbar.')
mailbox_button = (
    'Q.jsx(MailboxInbox,{react:H,get:e=>IL(sT+"/mailbox"+e),post:(e,n)=>RL(sT+"/mailbox"+e,n)}),'
    'Q.jsx(MailboxComposer,{react:H,selectedEmail:a===1?o.rows[0].original.email:"",submit:e=>RL(sT+"/mailbox/send",e)}),'
)
admin = admin.replace(user_toolbar, user_toolbar.replace('children:[', 'children:['+mailbox_button))
digest = hashlib.sha256((root / 'public/assets/126/admin-mailbox.js').read_bytes()).hexdigest()[:12]
ticket_toolbar = '},[e]),Q.jsxs(Q.Fragment,{children:[Q.jsx(Lf,{size:"icon",variant:"ghost",className:"rounded-full"'
ticket_actions = 'xT=e=>RL(vT+"/ticket/reply",e),wT=e=>RL(vT+"/ticket/close",{id:e})'
if admin.count(ticket_toolbar) != 1 or admin.count(ticket_actions) != 1:
    raise SystemExit('Cannot locate admin ticket toolbar or actions.')
ticket_link = 'Q.jsx(TicketPendingLink,{react:H,Link:jg,icon:Q.jsx(wf,{size:17}),load:loadPendingTickets126}),'
admin = admin.replace(ticket_toolbar, ticket_toolbar.replace('children:[', 'children:['+ticket_link))
admin = 'const loadPendingTickets126=()=>IL(vT+"/ticket/pendingCount");' + admin
admin = admin.replace(ticket_actions, 'xT=e=>RL(vT+"/ticket/reply",e).then(refreshPendingTickets),wT=e=>RL(vT+"/ticket/close",{id:e}).then(refreshPendingTickets)')
admin = 'import{MailboxComposer,MailboxInbox,TicketPendingLink,refreshPendingTickets}from"/assets/126/admin-mailbox.js?v='+digest+'";' + admin
# Worker and lazy asset URLs still resolve relative to the original admin entry.
admin = admin.replace('import.meta.url', 'new URL('+json.dumps('/assets/admin/'+entry, ensure_ascii=False, separators=(',', ':'))+',window.location.origin).href')
output = root / 'public/theme/126-admin'
output.mkdir(parents=True, exist_ok=True)
filename = 'admin-app.' + hashlib.sha256(admin.encode()).hexdigest()[:20] + '.js'
(output / filename).write_text(admin)
print('126 admin preview entry is ready: /theme/126-admin/' + filename)
