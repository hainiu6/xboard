<div class="hn-page">
  <a class="hn-skip" href="#main-content">跳至主要内容</a>
  <header class="hn-header hn-container">
    <a class="hn-brand" href="/" aria-label="{{ $title }} 首页">
      <img src="/assets/126/logo.svg" alt="" width="34" height="34">
      <span>{{ $title }}</span>
    </a>
    <nav class="hn-nav" aria-label="首页导航">
      <a href="#advantages">线路优势</a>
      <a href="#getting-started">如何使用</a>
      <a href="#questions">常见问题</a>
    </nav>
    <div class="hn-account">
      <a class="hn-login" href="/#/login">登录</a>
      <a class="hn-button hn-register" href="/#/register?redirect=/plan">注册</a>
    </div>
  </header>

  <main id="main-content" tabindex="-1">
    <div class="hn-masthead">
      <section class="hn-hero hn-container" aria-labelledby="hero-title">
        <div>
          <h1 id="hero-title">为 AI 优化的<br><em>家宽 VPN</em></h1>
          <p class="hn-description">双 ISP 原生 IP，高纯净度家宽线路，适合 AI 对话、编程和长任务。</p>
          <div class="hn-actions">
            <a class="hn-button" href="/#/register?redirect=/plan">立即注册 <span aria-hidden="true">→</span></a>
            <a class="hn-secondary" href="/#/login">已有账号？登录</a>
          </div>
        </div>
        <div class="hn-art">
          <img src="/assets/126/network-loop.webp" width="960" height="720" alt="" fetchpriority="high">
        </div>
        <p class="hn-compatibility"><strong>支持设备</strong> Windows · macOS · iOS · Android</p>
      </section>
    </div>

    <div class="hn-container">
      <section id="advantages" class="hn-section" aria-labelledby="advantages-title">
        <h2 id="advantages-title">选择适合你的家宽线路</h2>
        <div class="hn-features">
          <article><h3>家宽线路</h3><p>通过住宅网络接入，可按套餐选择美国、日本、台湾等地区的线路。</p></article>
          <article><h3>双 ISP 原生 IP</h3><p>原生 IP 的归属地与线路所在地一致，高纯净度 IP 适合对网络环境有要求的服务。</p></article>
          <article><h3>AI 连接优化</h3><p>针对 AI 对话、编程助手和长任务的连接需求优化线路。</p></article>
        </div>
      </section>

      <section id="getting-started" class="hn-section hn-start" aria-labelledby="start-title">
        <h2 id="start-title">三步开始使用</h2>
        <ol class="hn-steps">
          <li><span aria-hidden="true">1</span><div><h3>注册账号</h3><p>使用邮箱创建账号。</p></div></li>
          <li><span aria-hidden="true">2</span><div><h3>选择套餐</h3><p>对比线路、流量和设备数。</p></div></li>
          <li><span aria-hidden="true">3</span><div><h3>导入订阅</h3><p>按用户中心的教程配置客户端。</p></div></li>
        </ol>
      </section>

      <section id="questions" class="hn-section hn-faq" aria-labelledby="faq-title">
        <div><h2 id="faq-title">常见问题</h2><a class="hn-secondary" href="/#/knowledge">查看使用文档 <span aria-hidden="true">↗</span></a></div>
        <div class="hn-faq-list">
          <details><summary>哪些套餐有家宽和双 ISP 原生 IP？<span aria-hidden="true"></span></summary><p>线路配置、流量和设备数因套餐而异。<a class="hn-secondary" href="/#/plan">登录查看套餐详情</a>，选择包含所需线路的套餐。</p></details>
          <details><summary>手机和电脑都能用吗？<span aria-hidden="true"></span></summary><p>可以。请按对应系统的教程设置客户端。同时在线的设备数以所选套餐为准。</p></details>
          <details><summary>连接遇到问题怎么办？<span aria-hidden="true"></span></summary><p>可先更新订阅或切换节点。若问题持续，请在用户中心提交工单。</p></details>
        </div>
      </section>

      <section class="hn-section hn-cta" aria-labelledby="cta-title">
        <h2 id="cta-title">注册后即可查看线路和套餐价格</h2>
        <div class="hn-actions">
          <a class="hn-button" href="/#/register?redirect=/plan">立即注册 <span aria-hidden="true">→</span></a>
          <a class="hn-secondary" href="/#/login">登录</a>
        </div>
      </section>
    </div>
  </main>

  <footer class="hn-footer hn-container">
    <small>© {{ date('Y') }} {{ $title }}</small>
    <a href="/#/plan">查看套餐 <span aria-hidden="true">→</span></a>
  </footer>
</div>
