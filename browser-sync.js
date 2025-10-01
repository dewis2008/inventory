const config = {
  proxy: {
    target: "http://localhost:80/inventory/public/dashboard",
    proxyReq: [
      function (proxyReq) {
        proxyReq.setHeader("Host", "localhost");
        // Preserve origin for session handling
        proxyReq.setHeader("X-Forwarded-Host", "localhost:3000");
        proxyReq.setHeader("X-Forwarded-Proto", "http");
      },
    ],
    proxyRes: [
      function (proxyRes, req, res) {
        // Ensure cookies work correctly with proxy
        const setCookieHeader = proxyRes.headers["set-cookie"];
        if (setCookieHeader) {
          proxyRes.headers["set-cookie"] = setCookieHeader.map((cookie) => {
            return cookie
              .replace(/Domain=[^;]+;?/i, "")
              .replace(/Secure;?/i, "");
          });
        }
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
  middleware: [
    {
      route: "",
      handle: function (req, res, next) {
        // Add headers to help with session handling
        res.setHeader("Cache-Control", "no-cache, no-store, must-revalidate");
        res.setHeader("Pragma", "no-cache");
        res.setHeader("Expires", "0");
        next();
      },
    },
  ],
};

module.exports = config;
