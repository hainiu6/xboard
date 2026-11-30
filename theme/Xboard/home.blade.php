<div class="hn-page">
  <a class="hn-skip" href="#main-content">跳至主要内容</a>
  <header class="hn-header hn-container">
    <a class="hn-brand" href="/" aria-label="{{ $title }} 首页">
      <img src="/assets/126/logo.svg" alt="" width="34" height="34">
      <span>{{ $title }}</span>
    </a>
    <nav class="hn-nav" aria-label="首页导航">
      <a href="#getting-started">如何使用</a>
      <a href="#questions">常见问题</a>
    </nav>
    <a class="hn-login" href="/#/login">登录</a>
  </header>

  <main id="main-content" tabindex="-1">
    <div class="hn-masthead">
      <section class="hn-hero hn-container" aria-labelledby="hero-title">
        <div>
          <h1 id="hero-title">跨境 AI 网络<br><em>从对话到长任务</em></h1>
          <p class="hn-description">连接常用 AI 工具、开发服务与协作平台。按你的流量需求、设备数量和使用周期选择套餐。</p>
          <div class="hn-actions">
            <a class="hn-button" href="/#/plan">查看套餐 <span aria-hidden="true">→</span></a>
            <a class="hn-secondary" href="/#/register?redirect=/plan">注册账号</a>
          </div>
          <p class="hn-note">登录后可查看价格和购买周期。</p>
        </div>

        <div class="hn-art">
          <img src="/assets/126/network-loop.webp" width="960" height="720" alt="" fetchpriority="high">
        </div>
      </section>
      <dl class="hn-fit hn-container" aria-label="线路与设备">
        <div><dt>使用场景</dt><dd>AI 对话、Agent 长任务、远程协作</dd></div>
        <div><dt>线路选择</dt><dd>美国、日本、台湾等多区域线路</dd></div>
        <div><dt>支持设备</dt><dd class="hn-platforms"><span>Windows</span><span>macOS</span><span>iOS</span><span>Android</span></dd></div>
      </dl>
    </div>

    <div class="hn-container">
      <section id="getting-started" class="hn-section" aria-labelledby="start-title">
        <h2 id="start-title">三步开始使用</h2>
        <ol class="hn-steps">
          <li><span aria-hidden="true">1</span><div><h3>创建账号</h3><p>使用邮箱注册。</p></div></li>
          <li><span aria-hidden="true">2</span><div><h3>选择套餐</h3><p>对比流量、设备数和价格。</p></div></li>
          <li><span aria-hidden="true">3</span><div><h3>导入订阅</h3><p>跟着用户中心的教程配置客户端。</p></div></li>
        </ol>
      </section>

      <section id="questions" class="hn-section hn-faq" aria-labelledby="faq-title">
        <div><h2 id="faq-title">常见问题</h2><a class="hn-secondary" href="/#/knowledge">查看使用文档 <span aria-hidden="true">↗</span></a></div>
        <div class="hn-faq-list">
          <details><summary>手机和电脑都能用吗？<span aria-hidden="true"></span></summary><p>可以。请按对应系统的教程设置客户端。同时在线的设备数以所选套餐为准。</p></details>
          <details><summary>套餐之间有什么区别？<span aria-hidden="true"></span></summary><p>主要区别是流量、设备数、线路和购买周期。登录后可以在套餐页对比当前价格和详情。</p></details>
          <details><summary>连接遇到问题怎么办？<span aria-hidden="true"></span></summary><p>可先更新订阅或切换节点。若问题持续，请在用户中心提交工单。</p></details>
        </div>
      </section>
    </div>
  </main>

  <footer class="hn-footer">
    <div class="hn-container">
      <small>© {{ date('Y') }} {{ $title }}</small>
      <a href="/#/plan">查看套餐 <span aria-hidden="true">→</span></a>
    </div>
  </footer>
</div>
