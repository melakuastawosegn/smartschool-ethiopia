# 05 — Brand Palette & Central CSS (`SSE-LARAVEL-v1.3`)

One shared CSS layer lives in **`frontend/src/styles/`**:
- `tokens.css` — all color, font, spacing, radius & shadow CSS variables
- `base.css` — reset, Forest/Emerald sidebar app shell, responsive drawer & print styles
- `components.css` — variable-based `.btn*`, `.card`, `.table`, `.pill`, `.banner`, `.modal`, `.donut`, `.chart`

## 60 / 30 / 10 Rule
- **60% Dominant:** Smoke White (`#F5F5F5`) & Pure White (`#FFFFFF`)
- **30% Secondary:** Pale Mint (`#DAF1DE`) & soft emerald tints
- **10% Accent:** Forest Green (`#235347`) & Dark Emerald (`#0B2B26`)

## Complete Palette (16 Swatches)
| Group | Token / Name | Hex |
| :--- | :--- | :--- |
| Brand | Dark Forest (`--color-dark-forest`) | `#051F20` |
| Brand | Dark Emerald (`--color-dark-emerald`) | `#0B2B26` |
| Brand | Deep Green (`--color-deep-green`) | `#163832` |
| Brand | Forest Green (`--color-forest-green`) | `#235347` |
| Brand | Sage Green (`--color-sage-green`) | `#8EB69B` |
| Brand | Pale Mint (`--color-pale-mint`) | `#DAF1DE` |
| Neutral | Smoke White (`--color-bg`) | `#F5F5F5` |
| Neutral | Pure White (`--color-surface`) | `#FFFFFF` |
| Neutral | Soft Gray (`--color-border`) | `#E5E7E5` |
| Neutral | Gray Green (`--color-text-muted`) | `#94A39A` |
| Neutral | Text Secondary (`--color-text-secondary`) | `#526B5D` |
| Semantic | Success (`--color-success-bg` / `--color-success` / strong) | `#E8F5EC` / `#216A3B` (`#21834A`) |
| Semantic | Warning (`--color-warning-bg` / `--color-warning` / strong) | `#FFF4DE` / `#8A570A` (`#B96C0B`) |
| Semantic | Danger (`--color-danger-bg` / `--color-danger` / strong) | `#FCE9E9` / `#A52F2F` (`#C93D3D`) |
| Semantic | Info / Important (`--color-info-bg` / `--color-info` / strong) | `#E8F0FC` / `#1E4F91` (`#2563EB`) |
| Notice | New Feature (`--color-feature-bg` / `--color-feature`) | `#EDE7F7` / `#5B3A87` |

## How Any Group Integrates (Zero Hex Codes)
Already imported once in `frontend/src/main.jsx`:
```js
import './styles/tokens.css';
import './styles/base.css';
import './styles/components.css';
```
Use shared classes and CSS variables inside any module:
```jsx
<button className="btn btn--primary">Save</button>
<button className="btn btn--accent">Approve</button>
<button className="btn btn--secondary">Cancel</button>
<button className="btn btn--danger">Void</button>
<div style={{ background: 'var(--color-pale-mint)', color: 'var(--color-deep-green)' }}>
  General Notice
</div>
```
