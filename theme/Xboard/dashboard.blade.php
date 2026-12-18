<!doctype html>
<html lang="zh-CN" data-surface="home">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="description" content="{{ $description }}" />
  <meta name="theme-color" content="#234cd5" />
  @php($brandIcon = '/assets/126/logo.png?v=' . filemtime(public_path('assets/126/logo.png')))
  <link rel="icon" type="image/png" href="{{ $brandIcon }}" />
  <link rel="apple-touch-icon" href="{{ $brandIcon }}" />
  <title>{{ $title }}</title>
  <script>
    window.routerBase = "/";
    window.settings = {
      title: @json($title),
      assets_path: @json('/theme/' . $theme . '/assets'),
      theme: { color: @json($theme_config['theme_color'] ?? 'default') },
      version: @json($version),
      bundle_version: '{{ filemtime(base_path("theme/Xboard/assets/umi.js")) }}',
      catalog_version: '{{ filemtime(public_path("assets/126/plan-catalog.js")) }}',
      orders_version: '{{ filemtime(public_path("assets/126/orders.js")) }}',
      mailbox_version: '{{ filemtime(public_path("assets/126/mailbox.js")) }}',
      background_url: @json($theme_config['background_url'] ?? ''),
      description: @json($description),
      i18n: ['zh-CN', 'en-US', 'ja-JP', 'vi-VN', 'ko-KR', 'zh-TW', 'fa-IR'],
      logo: @json($brandIcon)
    };
    // Decide before first paint. Existing hash routes and invitation links stay intact.
    (function () {
      var route = location.hash.split('?')[0];
      if (route.indexOf('#/') === 0 && route !== '#/' && route !== '#/home') {
        document.documentElement.dataset.surface = /^#\/(login|register|forgetpassword)$/.test(route) ? 'auth' : 'portal';
      }
    })();
  </script>
  <link rel="stylesheet" href="/assets/126/theme.css?v={{ filemtime(public_path('assets/126/theme.css')) }}" />
  <link rel="stylesheet" href="/assets/126/home.css?v={{ filemtime(public_path('assets/126/home.css')) }}" />
  <script type="module" src="/assets/126/portal.js?v={{ filemtime(public_path('assets/126/portal.js')) }}"></script>
  <script type="module" src="/assets/126/popups.js?v={{ filemtime(public_path('assets/126/popups.js')) }}"></script>
</head>
<body>
  <div id="site-home">
    @include('theme::Xboard.home')
  </div>
  <div id="portal-chrome">
    <a class="portal-brand" href="/" aria-label="返回首页"><img class="brand-logo" src="{{ $brandIcon }}" width="40" height="40" alt="" />{{ $title }}</a>
    <a class="portal-back" href="/">返回首页 <span aria-hidden="true">↗</span></a>
  </div>
  <div id="portal-stage">
    <aside id="auth-story" aria-labelledby="auth-story-title">
      <h2 id="auth-story-title">家宽 VPN</h2>
      <p>双 ISP 原生 IP，为 AI 对话与编程优化。</p>
      <img src="/assets/126/vpn-region-map.png" width="1440" height="560" alt="" loading="lazy">
    </aside>
    <div id="portal-content">
      <div id="auth-account-heading"><h1 id="auth-welcome">登录账号</h1><p id="auth-subtitle">登录你的 {{ $title }} 账号</p></div>
      <div id="app"></div>
    </div>
  </div>
  <div id="portal-load-error" hidden role="alert">
    <h1>页面暂时没有加载完成</h1>
    <p>请检查网络后重试，你的账户数据不会受到影响。</p>
    <button type="button" onclick="location.reload()">重新加载</button>
    <a href="/">返回首页</a>
  </div>
  <noscript><p class="noscript-note">首页可以直接浏览。登录和用户中心需要启用 JavaScript。</p></noscript>
  {!! $theme_config['custom_html'] ?? '' !!}
</body>
</html>
