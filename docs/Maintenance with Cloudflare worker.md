# Maintenance with Cloudflare worker (Free Tier, Route Toggle)

A Worker that serves a maintenance page from Cloudflare's edge, so players see a friendly page even when both Proxmox hosts are rebooting.

The Worker is deployed once and kept **detached** from your domain. To start maintenance you attach it to your routes, and to end maintenance you remove those routes. You can do this from the Cloudflare website or with the `maintenance.sh` script.

## 1. How it works

Cloudflare proxies your domain (orange cloud). While a Worker route is attached, the Worker runs at the edge before the request reaches your origin and answers with the maintenance page. When the route is removed, traffic flows to your origin again as normal.

* The page is served with HTTP `503`, `Retry-After` and `Cache-Control: no-store`, so browsers and crawlers do not cache the maintenance state.
* Your own IP address (or a list of IPs) can bypass the page so you can test the real site while players see the notice.
* Nothing depends on your infrastructure, so it keeps working while both hosts are down.
* Because the Worker is only attached during maintenance, it uses no free tier quota the rest of the time.

Free tier limit to keep in mind: At the time of this writting 100,000 Worker requests per day. During a maintenance window this is normally more than enough. If it is exceeded, set the route failure mode to fail open (see the dashboard section).

## 2. Prerequisites

* A Cloudflare account with your domain active and the relevant DNS records proxied (orange cloud).
* Node.js 18 or newer on your workstation (only needed for the wrangler and script method).
* `curl` and `jq` for the toggle script.
* Your Account ID and Zone ID (Dashboard > your domain > Overview, right sidebar).

### Create an API token (for the script)

Dashboard > My Profile > API Tokens > Create Token. Then:

1. On the Policies list, click **Start from scratch**, then choose **Start with a Zone policy** from the menu that appears.
2. In the resource row, keep **Include** and open the dropdown that says **All zones**. Choose **Specific zone** and select your domain.
3. In the permission list, expand **Developer Platform**, find **Workers Routes**, and tick **Edit** (not Read).
4. Continue to the summary and create the token.

The toggle script only adds and removes routes, so this one permission is all it needs. Cloudflare's "Edit Cloudflare Workers" template also works, but it grants 13 permissions, which is far more than necessary.

For deploying the Worker with wrangler, `npx wrangler login` is enough, so the token does not need any extra permissions.

Store the token somewhere safe, for example in a password manager.

```bash
export CF_API_TOKEN="your-token"
export CF_ACCOUNT_ID="your-account-id"
export CF_ZONE_ID="your-zone-id"
```

## 3. Create and deploy the Worker

You can deploy the Worker with wrangler (3a) or by pasting the code into the dashboard (3b). Both produce the same result. The Worker code is in section 4.

### 3a. With wrangler

```bash
mkdir maintenance-worker && cd maintenance-worker
npm init -y
npm install --save-dev wrangler
mkdir src
npx wrangler login
```

Create `wrangler.toml`:

```toml
name = "maintenance-page"
main = "src/index.js"
compatibility_date = "2025-01-01"
workers_dev = false

[vars]
# Comma separated list of IPs that bypass the maintenance page
BYPASS_IPS = "1.2.3.4"
```

Notes:

* `BYPASS_IPS` is optional. You can set it to an empty string (`BYPASS_IPS = ""`) or delete the whole `[vars]` block, and the Worker will simply show the maintenance page to everyone.
* No `routes` are defined on purpose. The Worker stays detached until you add a route.
* `workers_dev = false` keeps the Worker off the public `*.workers.dev` subdomain.

Save the Worker code from section 4 as `src/index.js`, then deploy:

```bash
npx wrangler deploy
```

### 3b. With the dashboard only

1. Go to Dashboard > Workers & Pages > Create application.
2. On the **Make something new** screen, click **Start with Hello World!**.
3. On the **Deploy Hello World** screen, replace the generated name in the **Worker name** field with `maintenance-page`, leave **Protect with Cloudflare Access** switched off, and click **Deploy**.
4. On the Worker's **Overview** page, click **Edit code** (top right), replace the contents with the code from section 4, and click Deploy.
5. Optional: go to the Worker's Settings > Variables and Secrets > Add, create a text variable named `BYPASS_IPS` with your IP address(es), comma separated, and deploy. If you skip this step, nobody bypasses the maintenance page, including you.

## 4. The Worker code

* With wrangler (3a), save this as `src/index.js`.
* With the dashboard editor (3b), paste it over the contents of the default file, which is named `worker.js`.

```javascript
const MAINTENANCE_HTML = `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Scheduled maintenance</title>
<style>
  :root { color-scheme: light dark; }
  body {
    margin: 0; min-height: 100vh; display: flex; align-items: center;
    justify-content: center; font-family: system-ui, sans-serif;
    background: #0f1115; color: #e6e6e6; text-align: center; padding: 1rem;
  }
  main { max-width: 34rem; }
  h1 { font-size: 2rem; margin-bottom: 0.5rem; }
  p { line-height: 1.6; color: #b5b5b5; }
  a { color: #6cb6ff; }
</style>
</head>
<body>
<main>
  <h1>We will be right back</h1>
  <p>The platform is undergoing scheduled maintenance and infrastructure updates.
     Your progress is safe. Please check back in a little while.</p>
  <p>Updates: <a href="https://discord.gg/YOUR_INVITE">Discord</a></p>
</main>
</body>
</html>`;

function isBypassed(request, env) {
  const list = (env.BYPASS_IPS || "")
    .split(",")
    .map((s) => s.trim())
    .filter(Boolean);
  const ip = request.headers.get("CF-Connecting-IP");
  return Boolean(ip) && list.includes(ip);
}

export default {
  async fetch(request, env) {
    // Admins can reach the real site while maintenance is active
    if (isBypassed(request, env)) {
      return fetch(request);
    }

    return new Response(MAINTENANCE_HTML, {
      status: 503,
      headers: {
        "Content-Type": "text/html; charset=utf-8",
        "Cache-Control": "no-store",
        "Retry-After": "1800",
      },
    });
  },
};
```

Things worth adjusting:

* `Retry-After` is in seconds. Change it to match your expected maintenance window.
* Keep the HTML self-contained (inline CSS, no external assets), because your own infrastructure may be down when it is served.
* Replace the Discord link with your own announcement channel or status page.

## 5. Enable or disable from the Cloudflare website

Route patterns you will use (replace `example.com` with your domain):

* `example.com/*`
* `www.example.com/*`
* Or one wildcard that covers every proxied subdomain: `*.example.com/*` (plus `example.com/*` for the apex, since the wildcard does not match the bare domain).

Only hostnames with a proxied (orange cloud) DNS record can be served by a Worker route.

### Enable maintenance (attach the routes)

Option 1, from the Worker:

1. Log in to the Cloudflare dashboard.
2. Go to Workers & Pages and click the `maintenance-page` Worker.
3. Open Settings > Domains & Routes.
4. Click Add > Route.
5. Select your zone (domain).
6. Enter the route pattern, for example `example.com/*`.
7. Choose the failure mode. **Fail open** is recommended, so that if the free request quota were ever exhausted your site is not replaced by an error.
8. Click Add route. Repeat for each pattern.

Option 2, from the domain:

1. Go to Websites and click your domain.
2. In the left sidebar open Workers Routes.
3. Click Add route.
4. Enter the route pattern, select the `maintenance-page` Worker, and save. Repeat for each pattern.

The maintenance page is live within a few seconds. Verify it from a network that is not in your bypass list.

### Disable maintenance (remove the routes)

1. Open the same page you used above (Worker > Settings > Domains & Routes, or Websites > your domain > Workers Routes).
2. Find each `maintenance-page` route.
3. Click the three dots (or the edit button) next to the route and choose Delete.
4. Confirm. Repeat for every maintenance route.
5. Load your site from an outside network to confirm normal service.

Tip: do not delete the Worker itself between maintenance windows. Only the routes are removed, so enabling it next time takes seconds.

Dashboard layouts change from time to time. If a menu name differs, look for "Domains & Routes" under the Worker or "Workers Routes" under the domain.

## 6. Enable or disable with the script: `maintenance.sh`

```bash
#!/usr/bin/env bash
set -euo pipefail

: "${CF_API_TOKEN:?set CF_API_TOKEN}"
: "${CF_ZONE_ID:?set CF_ZONE_ID}"

WORKER_NAME="${WORKER_NAME:-maintenance-page}"
PATTERNS=("example.com/*" "www.example.com/*")

API="https://api.cloudflare.com/client/v4"
cf() { curl -fsS -H "Authorization: Bearer ${CF_API_TOKEN}" "$@"; }

on() {
  for p in "${PATTERNS[@]}"; do
    cf -X POST "$API/zones/$CF_ZONE_ID/workers/routes" \
      -H "Content-Type: application/json" \
      --data "{\"pattern\":\"$p\",\"script\":\"$WORKER_NAME\"}" >/dev/null
    echo "Route added: $p"
  done
}

off() {
  cf "$API/zones/$CF_ZONE_ID/workers/routes" \
    | jq -r --arg s "$WORKER_NAME" '.result[] | select(.script==$s) | .id' \
    | while read -r id; do
        cf -X DELETE "$API/zones/$CF_ZONE_ID/workers/routes/$id" >/dev/null
        echo "Route removed: $id"
      done
}

status() {
  routes=$(cf "$API/zones/$CF_ZONE_ID/workers/routes" \
    | jq -r --arg s "$WORKER_NAME" '.result[] | select(.script==$s) | .pattern')
  if [ -z "$routes" ]; then
    echo "Maintenance is OFF (no routes attached)."
  else
    echo "Maintenance is ON. Active routes:"
    echo "$routes" | sed 's/^/  /'
  fi
}

case "${1:-}" in
  on) on ;;
  off) off ;;
  status) status ;;
  *) echo "usage: $0 on|off|status"; exit 1 ;;
esac
```

```bash
chmod +x maintenance.sh
./maintenance.sh on
./maintenance.sh status
./maintenance.sh off
```

Edit the `PATTERNS` array to match the routes you want. The script and the dashboard manage the same routes, so you can enable with one and disable with the other.

## 7. Test before you need it

1. Turn maintenance on (dashboard or script).
2. From a device that is not in `BYPASS_IPS` (for example your phone on mobile data), load your site and confirm the maintenance page appears.
3. Check the headers:

```bash
curl -sI https://example.com/ | head -n 20
```

You should see `HTTP/2 503`, `cache-control: no-store` and `retry-after`.

4. From a bypassed IP, confirm the real site loads.
5. Turn maintenance off and confirm normal service returns.

## 8. Runbook for Proxmox patching

1. Announce the maintenance window (Discord, in-app banner) ahead of time.
2. Turn maintenance on:

```bash
./maintenance.sh on
```

   Or add the routes from the dashboard (section 5).

3. Confirm the maintenance page is visible from outside.
4. Patch and reboot the hosts:

```bash
apt update && apt dist-upgrade
reboot
```

5. Wait for the hosts and VMs to come up. Verify db, mui, pui, vpn, docker servers and conductor are healthy. Use the bypass IP to browse the real site.
6. Turn maintenance off:

```bash
./maintenance.sh off
```

   Or delete the routes from the dashboard.

7. Confirm the site loads normally from an outside network.

## 9. Limitations and caveats

* Only HTTP(S) traffic proxied through Cloudflare is covered. The VPN endpoint and any direct TCP or UDP services remain unreachable during a reboot. Mention this in your announcement.
* This mode is manual. It does not show a page automatically for unplanned outages, you have to attach the routes yourself.
* DNS records that are not proxied (grey cloud) bypass Workers entirely.
* Run the toggle script from your workstation, not from the Proxmox hosts you are about to reboot.
* Rotate or restrict the API token if it is stored on shared systems.
* If you redeploy the Worker while maintenance is active, confirm the routes are still attached afterwards.

## 10. Troubleshooting

| Symptom | Likely cause | Fix |
|---|---|---|
| Maintenance page never appears | Route pattern does not match the hostname, or the DNS record is not proxied | Check the pattern and make sure the record is orange cloud |
| Route creation fails with a duplicate error | A route with the same pattern already exists | Delete the existing route first, or run `./maintenance.sh off` |
| Script returns an authentication error | Token missing permissions or wrong zone | Recheck the token permissions and `CF_ZONE_ID` |
| Site shows Cloudflare error 1027 | Daily Worker request limit exceeded | Set the route to fail open, or shorten the maintenance window |
| You see the maintenance page yourself | Your IP changed or you are behind a proxy or VPN | Update `BYPASS_IPS` and redeploy |
| Real site still loads for players | A subdomain is not covered by your patterns | Add the subdomain pattern, or use `*.example.com/*` |
| Page still shows after disabling | Routes were not all removed | Run `./maintenance.sh status` and remove the remaining routes |

## 11. Optional improvements

* Add a Cloudflare Pages status page and link to it from the maintenance HTML.
* Add an estimated end time to the HTML so players know when to return.
* Keep the Worker project in a git repository so the page, script and runbook are versioned together.
