# AI Agency HQ — 3D office for your AI agents

A real-time 3D penthouse office (Three.js, runs in any modern browser) where your AI team works:

| Who | Where | What you see |
|---|---|---|
| **Facebook Media Buyer** | Blue desk | Ads Manager dashboard (spend, revenue, ROAS, CPA, campaigns) + creative grid |
| **TikTok Media Buyer** | Pink desk | TikTok Ads dashboard + UGC creative preview |
| **Web Technician** | Green desk + server racks | Site status, live server logs, CPU/RAM gauges |
| **Manager** | Glass office (north-west) | Walks over to each agent's desk to check their work, then returns |
| **You (CEO)** | Corner office (north-east) | Big company-overview TV, your desk, view over the team and the city |

Features: sunset / day / night lighting, soft shadows through the windows, bloom, reflections,
a procedural city skyline, live monitor screens, speech bubbles, activity feed, walk mode (WASD).

> Ad numbers are a **real 7-day snapshot** from the connected Meta (USD) and TikTok (MAD) ad accounts, stored in `js/realdata.js`. Site/server numbers are still demo data.

## Run

```bash
python3 -m http.server 8000
```

Then open http://localhost:8000. URL options: `?time=night`, `?view=ceo`, `?q=low`, `?speed=3`.

## Files

- `js/world.js` – building, furniture, sky, city
- `js/people.js` – characters and animation
- `js/sim.js` – agent data, events, monitor screens (rename the company in `COMPANY`)
- `js/main.js` – rendering, cameras, manager AI, UI
- `vendor/` – three.js r170 (MIT)

---

# CallMe website (`website/`)

Marketing site for CallMe, the order confirmation center for COD sellers. It is one static file, `website/index.html`, in Arabic/Darija (the default), French and English. Visitors switch language in the top bar, and their choice is remembered.

Before going live, edit the `CONFIG` block at the top of the script:

- `price`: the one-time price in MAD. It is a placeholder (3 900).
- `whatsapp`: the number that demo requests go to. It is a placeholder.
- `founderSeats` / `founderTaken`: how many founding-seller spots to show.

To host it on Hostinger, upload `website/index.html` to `public_html`. When the promo video is ready, follow the comment in the hero to replace the app mock-up with it.
