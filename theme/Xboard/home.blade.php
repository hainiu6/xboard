<div class="hn-page">
  <a class="skip-link" href="#hn-top">跳至主要内容</a>
  <svg xmlns="http://www.w3.org/2000/svg" class="icon-sheet" aria-hidden="true">
    <defs>
      <symbol id="hn-mark" viewBox="0 0 32 32">
        <path d="M6 18 17 5l-3 10h12L15 28l3-10z" fill="white" stroke="white" stroke-linejoin="round" stroke-width="1.5"/>
      </symbol>
      <symbol id="hn-arrow" viewBox="0 0 24 24">
        <path d="M4 12h15m-6-6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
      </symbol>
      <symbol id="hn-ai" viewBox="0 0 24 24">
        <g fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
          <rect x="5" y="5" width="14" height="14" rx="3"/>
          <path d="M9 2v3m6-3v3M9 19v3m6-3v3M2 9h3m-3 6h3m14-6h3m-3 6h3M8.5 14.5l2-5 2 5m-3.3-1.6h2.6m3.7-3.4v5"/>
        </g>
      </symbol>
      <symbol id="hn-home" viewBox="0 0 24 24">
        <g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
          <path d="m3 10 9-7 9 7M5 9v11h14V9M9 20v-6h6v6"/>
          <path d="M9 10c2-2 4-2 6 0m-4 2c.7-.7 1.3-.7 2 0"/>
        </g>
      </symbol>
      <symbol id="hn-shield" viewBox="0 0 24 24">
        <path d="M12 3 4.5 6v5.5c0 4.5 3 7.3 7.5 9.5 4.5-2.2 7.5-5 7.5-9.5V6L12 3Z M8.5 12l2.4 2.4 4.7-4.7" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
      </symbol>
    </defs>
  </svg>
  <header class="home-header">
    <nav class="nav hn-container" aria-label="主导航">
      <a class="brand" href="/" aria-label="{{ $title }} 首页">
        <span class="logo"><svg aria-hidden="true"><use href="#hn-mark"/></svg></span>{{ $title }}
      </a>
      <div class="navlinks" id="hn-navlinks">
        <a href="#hn-features">线路优势</a>
        <a href="#hn-start">如何开始</a>
        <a href="#hn-charity">公益助学</a>
      </div>
      <div class="navright">
        <a class="login" href="/#/login">登录</a>
        <a class="btn small" href="/#/register?redirect=/plan">注册</a>
        <button class="menu" id="hn-menu" type="button" aria-expanded="false" aria-controls="hn-navlinks" aria-label="导航菜单">
          <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
            <path d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
        </button>
      </div>
    </nav>
  </header>

  <main id="hn-top" tabindex="-1">
    <div class="hero-stage">
      <section class="hn-hero hn-container" aria-labelledby="hn-hero-title">
        <div class="hero-copy">
          <h1 id="hn-hero-title">原生家宽 VPN<br><span>为 AI 工作优化</span></h1>
          <p class="hero-lede">高纯净度双 ISP 原生 IP，适合日常 AI 对话、编程协作和跨地区办公。</p>
          <div class="actions">
            <a class="btn" href="/#/register?redirect=/plan">立即注册 <svg aria-hidden="true"><use href="#hn-arrow"/></svg></a>
            <a class="hero-details" href="#hn-features">了解线路 <svg aria-hidden="true"><use href="#hn-arrow"/></svg></a>
          </div>
          <p class="hero-note">先注册，再比较套餐。注册无需付款。</p>
        </div>
        <section class="visual" data-scene="ai" aria-labelledby="hn-scene-title">
          <h2 id="hn-scene-title">连接场景示意</h2>
          <svg class="globe" viewBox="0 30 560 375" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <defs>
              <path id="hn-route-ai" pathLength="100" d="M168 181Q276 43 391 173"/>
              <path id="hn-route-code" pathLength="100" d="M168 181Q244 172 291 214Q344 286 408 278"/>
              <path id="hn-route-office" pathLength="100" d="M391 173Q342 100 291 214Q235 345 408 278"/>
              <radialGradient id="hn-sphere" cx="35%" cy="22%" r="85%">
                <stop stop-color="#f5f9ff"/>
                <stop offset=".5" stop-color="#c0d6fc"/>
                <stop offset="1" stop-color="#7fa6ee"/>
              </radialGradient>
              <linearGradient id="hn-orbit" x1="0" y1="0" x2="1" y2="1">
                <stop stop-color="#2e68e3"/>
                <stop offset="1" stop-color="#87b2ff" stop-opacity=".3"/>
              </linearGradient>
              <clipPath id="hn-earth">
                <circle cx="280" cy="222" r="152"/>
              </clipPath>
              <pattern id="hn-dots" width="6" height="6" patternUnits="userSpaceOnUse">
                <circle cx="2" cy="2" r="1.4" fill="#3974df" opacity=".65"/>
              </pattern>
              <filter id="hn-blur">
                <feGaussianBlur stdDeviation="8"/>
              </filter>
            </defs>
            <ellipse cx="278" cy="382" rx="123" ry="14" fill="#6a8cce" opacity=".20" filter="url(#hn-blur)"/>
            <ellipse cx="280" cy="221" rx="216" ry="167" stroke="#a5bde9" stroke-dasharray="3 7" opacity=".65" transform="rotate(-23 280 221)"/>
            <ellipse cx="280" cy="221" rx="225" ry="108" stroke="#a6bee8" opacity=".65" transform="rotate(28 280 221)"/>
            <circle cx="280" cy="222" r="152" fill="url(#hn-sphere)" stroke="#a3bdec" stroke-width="1.3"/>
            <g clip-path="url(#hn-earth)" stroke="#f5f9ff" stroke-opacity=".58" stroke-width="1">
              <ellipse cx="280" cy="222" rx="120" ry="152"/>
              <ellipse cx="280" cy="222" rx="74" ry="152"/>
              <ellipse cx="280" cy="222" rx="26" ry="152"/>
              <path d="M128 222h304M139 168q141 32 282 0M139 276q141-32 282 0M169 118q111 45 222 0M169 326q111-45 222 0"/>
              <g fill="url(#hn-dots)" stroke="none">
                <path d="m132 126 22-26 33-4 21 15 28-6 18 16-5 17-25 10-3 14-16 6-8 25-17 4-13-15-14 1-8-18-17-8zM192 197l18 9 21 5 12 18-8 12 13 9-9 28-14 18-5 27-14 9-10-26-7-26 2-22-16-21 3-23zM257 111l12-19 24 2 5 15-18 19-20 3zM268 149l17-11 20 3 11-14 29-7 18 6 28-2 19 16 31 4 13 22-13 19-12-6-20 17-6 21-13 1-13 23-13-15-7-17-18-5-12-15-15 7-12-14-15 2-8-11-19 7-6-15zM285 192l25-1 17 18 9 24-10 24-8 25-16 14-14-20-5-23-14-13-8-19 11-17zM385 270l20-11 22 4 14 16-1 20-21 8-16-9-22-5z"/>
              </g>
            </g>
            <g class="network-routes" stroke-linecap="round">
              <path d="M86 258C132 327 286 340 416 256c51-33 75-63 61-87" stroke="url(#hn-orbit)" stroke-width="2"/>
              <g class="route route-ai"><use href="#hn-route-ai" class="route-line"/><use href="#hn-route-ai" class="route-signal"/></g>
              <g class="route route-code"><use href="#hn-route-code" class="route-line"/><use href="#hn-route-code" class="route-signal"/></g>
              <g class="route route-office"><use href="#hn-route-office" class="route-line"/><use href="#hn-route-office" class="route-signal"/></g>
            </g>
            <g fill="#fff" stroke="#275ddd" stroke-width="2">
              <circle cx="168" cy="181" r="6"/>
              <circle cx="291" cy="214" r="6"/>
              <circle cx="391" cy="173" r="6"/>
              <circle cx="408" cy="278" r="5"/>
            </g>
            <g fill="#3c70dc">
              <circle cx="116" cy="280" r="3"/>
              <circle cx="452" cy="229" r="4"/>
              <circle cx="247" cy="76" r="3"/>
            </g>
          </svg>
          <div class="scene-panel" hidden>
            <div class="scene-switch" role="group" aria-label="切换连接场景">
              <button type="button" data-scene="ai" data-summary="为常用 AI 对话和创作工具的连接场景优化。" aria-pressed="true" aria-controls="hn-scene-description">AI 对话</button>
              <button type="button" data-scene="code" data-summary="支持日常代码辅助、开发工具与团队协作场景。" aria-pressed="false" aria-controls="hn-scene-description">编程协作</button>
              <button type="button" data-scene="office" data-summary="面向跨地区办公和日常网络访问场景。" aria-pressed="false" aria-controls="hn-scene-description">全球办公</button>
            </div>
            <p id="hn-scene-description" aria-live="polite">为常用 AI 对话和创作工具的连接场景优化。</p>
          </div>
        </section>
      </section>
    </div>

    <section class="benefits hn-container" id="hn-features" aria-labelledby="hn-benefits-title">
      <h2 id="hn-benefits-title">线路优势</h2>
      <div class="features">
        <article class="feature">
          <span class="ficon"><svg aria-hidden="true"><use href="#hn-home"/></svg></span>
          <h3>双 ISP 家宽线路</h3>
          <p>采用家宽出口，双 ISP 原生 IP 线路可按套餐选择。</p>
        </article>
        <article class="feature">
          <span class="ficon"><svg aria-hidden="true"><use href="#hn-shield"/></svg></span>
          <h3>高纯净度原生 IP</h3>
          <p>重视出口 IP 信誉，尽量减少异常网络验证对日常使用的干扰。</p>
        </article>
        <article class="feature">
          <span class="ficon"><svg aria-hidden="true"><use href="#hn-ai"/></svg></span>
          <h3>面向 AI 应用优化</h3>
          <p>为 ChatGPT、Claude、Gemini 等常用 AI 服务的连接场景优化。</p>
        </article>
      </div>
    </section>

    <section class="start hn-container" id="hn-start" aria-labelledby="hn-start-title">
      <h2 id="hn-start-title">从注册到连接，只需三步</h2>
      <ol class="steps" role="list">
        <li><span class="step-number" aria-hidden="true">1</span><div><h3>注册账号</h3><p>用邮箱创建账号，注册后直接进入套餐页。</p></div></li>
        <li><span class="step-number" aria-hidden="true">2</span><div><h3>选择套餐</h3><p>比较线路、流量和设备数量，选好后再付款。</p></div></li>
        <li><span class="step-number" aria-hidden="true">3</span><div><h3>导入订阅</h3><p>在客户端导入订阅并连接。<a href="/#/knowledge">查看配置教程</a></p></div></li>
      </ol>
    </section>

    <section class="charity" id="hn-charity" aria-labelledby="hn-charity-title">
      <div class="charity-inner hn-container">
        <div class="charity-text">
          <h2 id="hn-charity-title">公益助学</h2>
          <p>我们将部分收入用于资助贫困学生，帮助他们获得更多学习机会。</p>
        </div>
        <div class="charity-stat">
          <strong>20<span>%</span></strong>
          <span>收入用于公益助学</span>
        </div>
      </div>
    </section>

    <section class="signup hn-container" aria-labelledby="hn-signup-title">
      <div>
        <h2 id="hn-signup-title">找到适合你的连接方案</h2>
        <p>注册后查看可选线路、价格和订阅周期。</p>
      </div>
      <div class="signup-actions">
        <a class="btn" href="/#/register?redirect=/plan">立即注册 <svg aria-hidden="true"><use href="#hn-arrow"/></svg></a>
        <a class="account-link" href="/#/plan">已有账号，查看套餐</a>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="foot hn-container">
      <a class="brand" href="/" aria-label="{{ $title }} 首页">
        <span class="logo"><svg aria-hidden="true"><use href="#hn-mark"/></svg></span>{{ $title }}
      </a>
      <div class="footlinks">
        @if (!empty($homeLinks['terms']))
          <a href="{{ $homeLinks['terms'] }}">服务条款</a>
        @endif
        @if (!empty($homeLinks['privacy']))
          <a href="{{ $homeLinks['privacy'] }}">隐私政策</a>
        @endif
        <a href="/assets/126/client.html">客户端版本</a>
        <a href="/#/ticket">联系我们</a>
      </div>
      <small class="copyright">© {{ date('Y') }} {{ $title }}</small>
    </div>
  </footer>
</div>
<script type="module" src="/assets/126/home.js?v={{ filemtime(public_path('assets/126/home.js')) }}"></script>
