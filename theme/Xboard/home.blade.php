<div class="hn-page">
  <a class="hn-skip" href="#main-content">跳至主要内容</a>
  <header class="hn-header">
    <div class="hn-header-inner hn-container">
      <a class="hn-brand" href="/" aria-label="{{ $title }} 首页">
        <img src="/assets/126/logo.svg" alt="" width="34" height="34">
        <span>{{ $title }}</span>
      </a>
      <nav class="hn-nav" aria-label="首页导航">
        <a href="#advantages">线路优势</a>
        <a href="#getting-started">连接指南</a>
        <a href="#questions">常见问题</a>
      </nav>
      <div class="hn-account">
        <a class="hn-login" href="/#/login">登录</a>
        <a class="hn-button hn-register" href="/#/register?redirect=/plan">注册账号</a>
      </div>
    </div>
  </header>

  <main id="main-content" tabindex="-1">
    <div class="hn-masthead">
      <section class="hn-hero hn-container" aria-labelledby="hero-title">
        <div class="hn-hero-copy">
          <h1 id="hero-title">高纯净度家宽 VPN<br><em>为 AI 工作而优化</em></h1>
          <p class="hn-description">通过双 ISP 原生 IP 连接常用的 AI 对话、编程和协作服务。按需选择线路、流量和设备数。</p>
          <div class="hn-actions">
            <a class="hn-button" href="/#/register?redirect=/plan">立即注册 <span aria-hidden="true">→</span></a>
            <a class="hn-button hn-outline" href="/#/plan">比较套餐</a>
          </div>
          <p class="hn-platforms">适用于 Windows、macOS、iOS 和 Android</p>
        </div>
        <section class="hn-network" aria-labelledby="hn-network-title">
          <div class="hn-network-head">
            <h2 id="hn-network-title">家宽线路示意</h2>
            <span class="hn-network-selection" aria-live="polite" hidden>设备端 → 日本</span>
          </div>
          <div class="hn-map" aria-hidden="true">
            <div class="hn-map-view">
              <img src="/assets/126/vpn-region-map.png" width="1440" height="560" alt="">
              <canvas width="1440" height="560"></canvas>
              <span class="hn-map-origin" hidden>设备端</span>
            </div>
          </div>
          <div class="hn-network-foot">
            <div class="hn-regions" role="group" aria-label="切换示意地区" hidden>
              <button type="button" data-region="us" aria-pressed="false">美国</button>
              <button type="button" data-region="jp" aria-pressed="true">日本</button>
              <button type="button" data-region="tw" aria-pressed="false">台湾</button>
            </div>
            <p>实际线路以套餐为准</p>
          </div>
        </section>
      </section>
    </div>

    <section id="advantages" class="hn-section hn-benefits hn-container" aria-labelledby="advantages-title">
      <h2 id="advantages-title">为日常工作选对线路</h2>
      <dl>
        <div><dt>住宅宽带接入</dt><dd>按套餐选择家宽线路、地区和接入设备数。</dd></div>
        <div><dt>双 ISP 原生 IP</dt><dd>高纯净度 IP，适合对网络环境有要求的服务。</dd></div>
        <div><dt>面向 AI 工具优化</dt><dd>覆盖 AI 对话、代码辅助和日常协作场景。</dd></div>
      </dl>
    </section>

    <div class="hn-setup">
      <section id="getting-started" class="hn-section hn-container hn-guide" aria-labelledby="start-title">
        <div>
          <h2 id="start-title">从注册到连线</h2>
          <ol class="hn-steps">
            <li><span aria-hidden="true">1</span><div><h3>注册账号</h3><p>用邮箱创建账号。</p></div></li>
            <li><span aria-hidden="true">2</span><div><h3>选择套餐</h3><p>按线路、流量和设备数选择套餐。</p></div></li>
            <li><span aria-hidden="true">3</span><div><h3>导入订阅</h3><p>在客户端导入订阅链接，选择节点连接。</p></div></li>
          </ol>
        </div>

        <div class="hn-compatibility">
          <h3 id="hn-device-label">按设备查看配置指引</h3>
          <span class="hn-device-list">Windows · macOS · iOS · Android</span>
          <div class="hn-device-controls" role="group" aria-labelledby="hn-device-label" hidden>
            <button type="button" aria-expanded="false" aria-controls="hn-device-guide" data-guide="在 Windows 客户端导入订阅链接，选择节点后连接。">Windows</button>
            <button type="button" aria-expanded="false" aria-controls="hn-device-guide" data-guide="在 macOS 客户端导入订阅，按系统提示允许 VPN 配置。">macOS</button>
            <button type="button" aria-expanded="false" aria-controls="hn-device-guide" data-guide="在 iPhone 或 iPad 安装兼容客户端，按教程导入订阅。">iOS</button>
            <button type="button" aria-expanded="false" aria-controls="hn-device-guide" data-guide="在 Android 客户端导入订阅，按系统提示允许 VPN 连接。">Android</button>
          </div>
          <div class="hn-device-guide" id="hn-device-guide" hidden>
            <p aria-live="polite"></p>
            <a class="hn-secondary" href="/#/knowledge">查看使用文档 <span aria-hidden="true">↗</span></a>
          </div>
        </div>
      </section>
    </div>

    <div class="hn-container">
      <section id="questions" class="hn-section hn-faq" aria-labelledby="faq-title">
        <h2 id="faq-title">常见问题</h2>
        <div class="hn-faq-list">
          <details><summary>哪些套餐有家宽和双 ISP 原生 IP？<span aria-hidden="true"></span></summary><p>线路配置、流量和设备数因套餐而异。<a class="hn-secondary" href="/#/plan">登录查看套餐详情</a>，选择包含所需线路的套餐。</p></details>
          <details><summary>手机和电脑可以同时连接吗？<span aria-hidden="true"></span></summary><p>可以。同时在线的设备数以所选套餐为准，手机与电脑需分别配置客户端。</p></details>
          <details><summary>连接遇到问题怎么办？<span aria-hidden="true"></span></summary><p>可先更新订阅或切换节点。若问题持续，请在用户中心提交工单。</p></details>
        </div>
      </section>

      <section class="hn-section hn-cta" aria-labelledby="cta-title">
        <h2 id="cta-title">找到适合你的家宽线路</h2>
        <div class="hn-actions">
          <a class="hn-button" href="/#/register?redirect=/plan">立即注册 <span aria-hidden="true">→</span></a>
          <a class="hn-button hn-outline" href="/#/plan">查看套餐</a>
        </div>
      </section>
    </div>
  </main>

  <footer class="hn-footer hn-container">
    <small>© {{ date('Y') }} {{ $title }}</small>
    <a href="/#/plan">查看套餐 <span aria-hidden="true">→</span></a>
  </footer>
</div>
<script type="module" src="/assets/126/home.js?v={{ filemtime(public_path('assets/126/home.js')) }}"></script>
