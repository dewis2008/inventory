const targetHost = process.env.BS_TARGET_HOST || "127.0.0.1";
const bindHost = process.env.BS_HOST || "0.0.0.0";

const config = {
  proxy: {
    target: `http://${targetHost}:80/inventory/public/dashboard`,
    proxyReq: [
      function (proxyReq, req) {
        // Preserve the original host so cookies and absolute URLs work externally
        const incomingHost = req.headers.host || `${targetHost}:3000`;
        proxyReq.setHeader("Host", incomingHost);
        proxyReq.setHeader("X-Forwarded-Host", incomingHost);
        proxyReq.setHeader("X-Forwarded-Proto", "http");
      },
    ],
    proxyRes: [
      function (proxyRes) {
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
  host: bindHost,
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
