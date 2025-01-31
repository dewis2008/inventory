const config = {
  proxy: {
    target: "http://localhost:80/inventory/public/dashboard",
    proxyReq: [
      function (proxyReq) {
        proxyReq.setHeader("Host", "localhost");
      },
    ],
  },
  port: 3000,
  files: ["**/*.php", "**/*.css", "**/*.js", "!node_modules/**/*"],
  notify: true,
  open: true,
  reloadDelay: 500,
  watchOptions: {
    ignored: "node_modules/**",
    ignoreInitial: true,
  },
  ghostMode: {
    clicks: true,
    forms: true,
    scroll: true,
  },
  https: false,
  browser: ["google chrome"],
  reloadDebounce: 100,
};

module.exports = config;
