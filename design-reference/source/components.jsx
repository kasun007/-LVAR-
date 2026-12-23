import search from 'lucide-static/icons/search.svg'; import user from 'lucide-static/icons/user.svg'; import bag from 'lucide-static/icons/shopping-bag.svg';
import heart from 'lucide-static/icons/heart.svg'; import x from 'lucide-static/icons/x.svg'; import menu from 'lucide-static/icons/menu.svg';
import plus from 'lucide-static/icons/plus.svg'; import minus from 'lucide-static/icons/minus.svg'; import chevron from 'lucide-static/icons/chevron-down.svg';
import check from 'lucide-static/icons/check.svg'; import alert from 'lucide-static/icons/circle-alert.svg'; import zoom from 'lucide-static/icons/zoom-in.svg';
const React = window.React; const { useState, useRef, useEffect, useId } = React;
const ICONS = { search, user, bag, heart, x, menu, plus, minus, chevron, check, alert, zoom };
const inner = s => s.replace(/<!--[\s\S]*?-->/g, '').replace(/^[\s\S]*?<svg[^>]*>/, '').replace(/<\/svg>\s*$/, '');
const cx = (...a) => a.filter(Boolean).join(' ');
export const formatLKR = n => 'LKR ' + Number(n).toLocaleString('en-US');

export function Icon({ name, size = 20, filled }) {
  return <svg className={cx('lf-icon', filled && 'is-filled')} width={size} height={size} viewBox="0 0 24 24" aria-hidden="true" dangerouslySetInnerHTML={{ __html: inner(ICONS[name] || '') }} />;
}

/* ---- Plate: the stand-in for photography ---- */
const hex = h => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16));
const shade = (h, k) => '#' + hex(h).map(v => Math.round(k < 0 ? v * (1 + k) : v + (255 - v) * k)).map(v => v.toString(16).padStart(2, '0')).join('');
const SHAPES = {
  dress: { front: 'M118 62 L124 62 Q150 118 176 62 L182 62 L190 112 Q184 150 190 176 Q222 262 232 356 Q150 372 68 356 Q78 262 110 176 Q116 150 110 112Z', back: 'M118 62 L124 62 Q150 168 176 62 L182 62 L190 122 Q184 152 190 176 Q222 262 232 356 Q150 372 68 356 Q78 262 110 176 Q116 152 110 122Z' },
  shirt: { front: 'M124 76 L150 104 L176 76 Q206 84 222 98 L254 218 L222 228 L206 164 L208 306 Q150 316 92 306 L94 164 L78 228 L46 218 L78 98 Q94 84 124 76Z', back: 'M124 76 Q150 86 176 76 Q206 84 222 98 L254 218 L222 228 L206 164 L208 306 Q150 316 92 306 L94 164 L78 228 L46 218 L78 98 Q94 84 124 76Z' },
  top: { front: 'M106 92 L122 92 Q150 150 178 92 L194 92 Q194 138 212 158 Q204 220 208 286 Q150 296 92 286 Q96 220 88 158 Q106 138 106 92Z', back: 'M106 92 L122 92 Q150 122 178 92 L194 92 Q194 138 212 158 Q204 220 208 286 Q150 296 92 286 Q96 220 88 158 Q106 138 106 92Z' },
  trousers: { front: 'M108 56 L192 56 Q206 120 212 200 L222 358 L160 362 L150 168 L140 362 L78 358 L88 200 Q94 120 108 56Z', back: 'M108 52 L192 56 Q208 120 214 200 L224 358 L162 362 L150 180 L138 362 L76 358 L86 200 Q92 120 108 52Z' },
  skirt: { front: 'M114 84 L186 84 Q204 150 214 220 L226 338 Q150 352 74 338 L86 220 Q96 150 114 84Z', back: 'M114 84 L186 84 Q204 150 214 220 L226 338 L158 344 L150 260 L142 344 L74 338 L86 220 Q96 150 114 84Z' },
  bag: { front: 'M66 190 Q104 214 150 210 Q196 214 234 190 Q256 262 228 306 Q150 330 72 306 Q44 262 66 190Z', back: 'M62 200 Q150 190 238 200 Q256 262 228 306 Q150 330 72 306 Q44 262 62 200Z' },
};
const drapes = {};
function drape(tone, W, H, n, amp, seed) {
  const key = [tone, W, H, n, amp, seed].join(); if (drapes[key]) return drapes[key];
  const X = (i, y) => { const u = i / n, v = y / H; return (W + 80) * u - 40 + amp * Math.sin(v * 3.1 + u * 5 + seed) + amp * .5 * Math.sin(v * 5.3 - u * 9 + seed * 2); };
  const ys = Array.from({ length: 9 }, (_, k) => k * H / 8), out = [];
  for (let i = 0; i < n; i++) {
    const u = i / n; const l = Math.sin(u * 23 + seed) * .55 + Math.sin(u * 51 + seed * 3) * .3 + Math.sin(u * 9) * .3;
    const c = shade(tone, l > 0 ? l * .2 : l * .3);
    const a = ys.map(y => X(i, y).toFixed(1) + ' ' + y.toFixed(1)), b = ys.map(y => X(i + 3, y).toFixed(1) + ' ' + y.toFixed(1)).reverse();
    out.push(<path key={i} d={'M' + a.concat(b).join('L') + 'Z'} fill={c} />);
  }
  return (drapes[key] = out);
}
export function Plate({ garment = 'dress', view = 'front', tone = '#5b5047', ground = 'beige', ratio = '3 / 4', alt = '', className }) {
  const id = 'p' + useId().replace(/[^a-z0-9]/gi, '');
  const full = garment === 'drape' || view === 'detail';
  const s = SHAPES[garment] && (SHAPES[garment][view] || SHAPES[garment].front);
  return <div className={cx('lf-plate', 'on-' + ground, className)} style={{ aspectRatio: ratio }} role={alt ? 'img' : undefined} aria-label={alt || undefined} aria-hidden={alt ? undefined : true}>
    {full
      ? <svg viewBox={garment === 'drape' ? '0 0 1600 800' : '0 0 300 400'} preserveAspectRatio="xMidYMid slice">{garment === 'drape' ? drape(tone, 1600, 800, 190, 70, 1.4) : drape(tone, 300, 400, 90, 22, 2.2)}</svg>
      : <svg viewBox="0 0 300 400" preserveAspectRatio="xMidYMid meet">
          <defs><clipPath id={id}><path d={s} /></clipPath></defs>
          {garment === 'bag' && <path d="M92 204 Q98 92 150 92 Q202 92 208 204" fill="none" stroke={shade(tone, -.15)} strokeWidth="9" />}
          <g clipPath={`url(#${id})`}>{drape(tone, 300, 400, 74, garment === 'trousers' ? 5 : 11, view === 'back' ? 3.3 : .7)}
            {(garment === 'trousers' || garment === 'skirt') && <rect x="80" y={garment === 'skirt' ? 80 : 50} width="140" height="17" fill={shade(tone, -.12)} />}
            {garment === 'shirt' && view === 'front' && <path d="M150 104V312" stroke={shade(tone, -.32)} strokeWidth="1.2" />}
          </g>
          {garment === 'shirt' && view === 'front' && <path d="M124 76L150 104L138 124L112 82ZM176 76L150 104L162 124L188 82Z" fill={shade(tone, .1)} stroke={shade(tone, -.22)} strokeWidth=".8" />}
        </svg>}
  </div>;
}

/* ---- Actions ---- */
export function Button({ variant = 'primary', size, full, busy, onDark, href, children, className, ...p }) {
  const c = cx('lf-btn', variant === 'line' ? 'caps' : 'ui', 'is-' + variant, size === 'sm' && 'is-sm', full && 'is-full', onDark && 'on-dark', className);
  return href ? <a className={c} href={href} {...p}>{children}</a> : <button type="button" className={c} aria-busy={busy || undefined} disabled={busy || p.disabled} {...p}>{busy ? 'Adding…' : children}</button>;
}
export function IconButton({ icon, label, count, pressed, ...p }) {
  return <button type="button" className="lf-iconbtn" aria-label={count != null ? `${label}, ${count} ${count === 1 ? 'item' : 'items'}` : label} aria-pressed={pressed} {...p}>
    <Icon name={icon} filled={pressed} />{count > 0 && <span className="lf-count micro">{count}</span>}</button>;
}

/* ---- Selection ---- */
export function ColourSwatches({ colours, value, onChange, small, label = 'Colour' }) {
  const [v, set] = useState(value || (colours[0] && colours[0].name)); const cur = value ?? v;
  return <div className={cx('lf-swatches', small && 'is-small')} role="group" aria-label={label}>
    {!small && <p className="small lf-optlabel"><span>{label}</span> <span className="lf-muted">{cur}</span></p>}
    <div className="lf-swatches__row">{colours.map(c => <button key={c.name} type="button" className="lf-swatch" aria-label={c.name} aria-pressed={c.name === cur} onClick={() => { set(c.name); onChange && onChange(c.name); }}><span style={{ background: c.hex }} /></button>)}</div></div>;
}
export function SizeSelector({ sizes = ['XS', 'S', 'M', 'L', 'XL'], soldOut = [], value, onChange, onGuide, error }) {
  const [v, set] = useState(value); const cur = value ?? v;
  return <div className="lf-sizes" role="group" aria-label="Size">
    <p className="small lf-optlabel"><span>Size</span>{onGuide && <button type="button" className="lf-link small" onClick={onGuide}>Size guide</button>}</p>
    <div className="lf-sizes__row">{sizes.map(s => { const out = soldOut.includes(s); return <button key={s} type="button" className="lf-size ui" disabled={out} aria-pressed={s === cur} aria-label={out ? `${s}, sold out` : s} onClick={() => { set(s); onChange && onChange(s); }}>{s}</button>; })}</div>
    {error && <p className="lf-error small" role="alert"><Icon name="alert" size={16} />{error}</p>}</div>;
}
export function QuantityStepper({ value = 1, min = 1, max = 10, onChange, label = 'Quantity' }) {
  return <div className="lf-qty" role="group" aria-label={label}>
    <button type="button" aria-label="Remove one" disabled={value <= min} onClick={() => onChange && onChange(value - 1)}><Icon name="minus" size={16} /></button>
    <output className="ui">{value}</output>
    <button type="button" aria-label="Add one" disabled={value >= max} onClick={() => onChange && onChange(value + 1)}><Icon name="plus" size={16} /></button></div>;
}
export function Field({ label, hint, error, options, optional, ...p }) {
  const id = useId(); const d = (hint || error) ? id + 'd' : undefined; const a = { id, 'aria-invalid': !!error || undefined, 'aria-describedby': d, className: 'body', ...p };
  return <div className={cx('lf-field', error && 'has-error')}><label className="small" htmlFor={id}>{label}{optional && <span className="lf-muted"> (optional)</span>}</label>
    {options ? <span className="lf-select"><select {...a}>{options.map(o => <option key={o}>{o}</option>)}</select><Icon name="chevron" size={18} /></span> : <input {...a} />}
    {error ? <p id={d} className="lf-error small"><Icon name="alert" size={16} />{error}</p> : hint && <p id={d} className="small lf-muted">{hint}</p>}</div>;
}
export function ChoiceList({ legend, name, options, value, onChange }) {
  const [v, set] = useState(value ?? options[0].id);
  return <fieldset className="lf-choices"><legend className="small">{legend}</legend>{options.map(o => <label key={o.id} className={cx('lf-choice', v === o.id && 'is-on')}>
    <input type="radio" name={name} checked={v === o.id} onChange={() => { set(o.id); onChange && onChange(o.id); }} /><span><span className="ui">{o.label}</span>{o.note && <span className="small lf-muted">{o.note}</span>}</span>{o.price != null && <span className="small lf-num">{o.price === 0 ? 'Free' : formatLKR(o.price)}</span>}</label>)}</fieldset>;
}

/* ---- Product ---- */
export function ProductCard({ product: p, onAdd, onWish, onQuickView, wished: w0 = false, open: o0 = false, ratio }) {
  const [wished, wish] = useState(w0); const [open, setOpen] = useState(o0); const [c, setC] = useState(p.colours[0].name);
  const tone = (p.colours.find(q => q.name === c) || p.colours[0]).hex; const sizes = p.sizes || ['XS', 'S', 'M', 'L', 'XL'];
  const add = s => { setOpen(false); onAdd && onAdd(p, c, s); };
  return <article className={cx('lf-card', open && 'is-open')}>
    <div className="lf-card__media">
      <a href={p.href || '#'} aria-label={p.name} onClick={e => p.href || e.preventDefault()}>
        {p.image ? <img src={p.image} alt={p.name} /> : <Plate garment={p.garment} tone={tone} alt={p.name + ', front'} ratio={ratio} />}
        <span className="lf-card__alt">{p.imageAlt ? <img src={p.imageAlt} alt="" /> : <Plate garment={p.garment} tone={tone} view="back" ground="ivory" ratio={ratio} />}</span></a>
      {p.label && <span className="lf-label caps">{p.label}</span>}
      <span className="lf-card__wish"><IconButton icon="heart" label={wished ? 'Remove from wishlist' : 'Add to wishlist'} pressed={wished} onClick={() => { wish(!wished); onWish && onWish(p, !wished); }} /></span>
      <div className="lf-card__quick">{open
        ? <div className="lf-card__sizes" role="group" aria-label={'Choose a size for ' + p.name}>{sizes.map(s => <button key={s} type="button" className="ui" disabled={(p.soldOut || []).includes(s)} onClick={() => add(s)}>{s}</button>)}</div>
        : <div className="lf-card__acts"><button type="button" className="ui lf-card__add" onClick={() => sizes.length === 1 ? add(sizes[0]) : setOpen(true)}>Quick add</button><button type="button" className="ui lf-card__add is-view" onClick={() => onQuickView && onQuickView(p)}>Quick view</button></div>}</div>
    </div>
    <div className="lf-card__text"><h3 className="ui"><a href={p.href || '#'} onClick={e => p.href || e.preventDefault()}>{p.name}</a></h3><p className="small lf-num">{formatLKR(p.price)}</p></div>
    <ColourSwatches small colours={p.colours} value={c} onChange={setC} label={'Colours for ' + p.name} />
  </article>;
}
export function FilterBar({ categories = ['All products', 'Dresses', 'Tops', 'Shirts', 'Trousers', 'Skirts', 'Accessories'], value, onChange, sort = 'Featured', onSort, count }) {
  const [v, set] = useState(value || categories[0]);
  return <div className="lf-filter"><div className="lf-filter__cats" role="group" aria-label="Category">{categories.map(c => <button key={c} type="button" className="ui" aria-pressed={c === v} onClick={() => { set(c); onChange && onChange(c); }}>{c}</button>)}</div>
    <div className="lf-filter__end small">{count != null && <span className="lf-muted" aria-live="polite">{count} {count === 1 ? 'piece' : 'pieces'}</span>}<label>Sort by <span className="lf-select"><select className="small" defaultValue={sort} onChange={e => onSort && onSort(e.target.value)}>{['Featured', 'Newest', 'Price: low to high', 'Price: high to low', 'Bestselling'].map(o => <option key={o}>{o}</option>)}</select><Icon name="chevron" size={16} /></span></label></div></div>;
}
export function Accordion({ items, open = 0 }) {
  return <div className="lf-acc">{items.map((i, k) => <details key={i.title} open={k === open}><summary className="ui">{i.title}<Icon name="plus" size={18} /></summary><div className="body">{i.body}</div></details>)}</div>;
}

export function QuickView({ product: p, onAdd, onClose, onDetails }) {
  const [c, setC] = useState(p.colours[0].name); const [z, setZ] = useState(); const [err, setErr] = useState();
  const tone = p.colours.find(q => q.name === c).hex;
  return <section className="lf-quick" role="dialog" aria-label={'Quick view, ' + p.name} onKeyDown={e => e.key === 'Escape' && onClose && onClose()}>
    {p.image ? <img src={p.image} alt={p.name} /> : <Plate garment={p.garment} tone={tone} alt={p.name + ', front'} ratio="4 / 5" />}
    <div className="lf-quick__body"><span className="lf-quick__x"><IconButton icon="x" label="Close quick view" onClick={onClose} /></span><div><h2 className="title-sm">{p.name}</h2><p className="body lf-num">{formatLKR(p.price)}</p></div>
      <ColourSwatches colours={p.colours} value={c} onChange={setC} /><SizeSelector sizes={p.sizes} soldOut={p.soldOut} value={z} error={err} onChange={v => { setZ(v); setErr(); }} />
      <div><Button full onClick={() => z ? onAdd && onAdd(p, c, z) : setErr('Choose a size to add this to your bag.')}>Add to bag</Button><Button full variant="quiet" onClick={onDetails}>View full details</Button></div></div></section>;
}

/* ---- Navigation ---- */
export function AnnouncementBar({ children, href }) { return <div className="lf-announce caps">{href ? <a href={href} onClick={e => href === '#' && e.preventDefault()}>{children}</a> : children}</div>; }
export function CampaignHero({ image, alt = '', title, subtitle, links = [], children }) {
  return <section className="lf-hero">{image ? <img src={image} alt={alt} /> : <Plate garment="drape" tone="#4a4039" ground="charcoal" ratio="auto" />}{children}
    <div className="lf-hero__text"><h1 className="campaign">{title}</h1>{subtitle && <p className="body">{subtitle}</p>}<div className="lf-hero__links">{links.map(l => <Button key={l.label} variant="line" onDark href={l.href || '#'} onClick={e => l.href || e.preventDefault()}>{l.label}</Button>)}</div></div></section>;
}
export const NAV = ['New Arrivals', 'Clothing', 'Dresses', 'Tops', 'Collections', 'About Us'];
export function Header({ brand = 'Luxury Fashion', links = NAV, split = 4, current, bagCount = 0, onBag, onSearch, onAccount, overlay, menuOpen: m0 = false }) {
  const [m, setM] = useState(m0); const stop = e => e.preventDefault();
  const nav = l => <a key={l} href="#" className="caps" aria-current={l === current ? 'page' : undefined} onClick={stop}>{l}</a>;
  return <header className={cx('lf-header', overlay && !m && 'is-overlay')}><div className="lf-header__bar">
    <div className="lf-header__side"><span className="lf-phone"><IconButton icon={m ? 'x' : 'menu'} label={m ? 'Close menu' : 'Menu'} aria-expanded={m} onClick={() => setM(!m)} /></span><nav className="lf-header__nav" aria-label="Shop">{links.slice(0, split).map(nav)}</nav></div>
    <a href="#" className="lf-logo" onClick={stop}>{brand}</a>
    <div className="lf-header__side is-end"><nav className="lf-header__nav" aria-label="Brand">{links.slice(split).map(nav)}</nav><div className="lf-header__icons"><IconButton icon="search" label="Search" onClick={onSearch} /><span className="lf-desk"><IconButton icon="user" label="Account" onClick={onAccount} /></span><IconButton icon="bag" label="Shopping bag" count={bagCount} onClick={onBag} /></div></div></div>
    {m && <nav className="lf-menu" aria-label="Menu">{links.map(l => <a key={l} href="#" className="title" onClick={stop}>{l}</a>)}<div className="lf-menu__foot ui"><a href="#" onClick={stop}>My account</a><a href="#" onClick={stop}>Wishlist</a><a href="#" onClick={stop}>Contact us</a></div></nav>}
  </header>;
}
export function SearchPanel({ query = '', products = [], suggestions = [], onChange }) {
  const [q, set] = useState(query);
  const hits = products.filter(p => q && p.name.toLowerCase().includes(q.toLowerCase()));
  return <div className="lf-search" role="search"><label className="lf-search__in"><Icon name="search" /><input className="title-sm" value={q} aria-label="Search products" placeholder="Search" onChange={e => { set(e.target.value); onChange && onChange(e.target.value); }} />{q && <IconButton icon="x" label="Clear search" onClick={() => set('')} />}</label>
    <div className="lf-search__body"><div><p className="small lf-muted">Suggestions</p>{suggestions.map(s => <button key={s} type="button" className="ui lf-search__s" onClick={() => set(s)}>{s}</button>)}</div>
      <div aria-live="polite"><p className="small lf-muted">{hits.length ? 'Products' : q ? `Nothing matches “${q}”. Try a category or a fabric.` : 'Start typing to see products.'}</p><div className="lf-search__hits">{hits.slice(0, 4).map(p => <a key={p.name} href="#" onClick={e => e.preventDefault()}><Plate garment={p.garment} tone={p.colours[0].hex} /><span className="ui">{p.name}</span><span className="small lf-num">{formatLKR(p.price)}</span></a>)}</div></div></div></div>;
}
export function Footer({ brand = 'Luxury Fashion' }) {
  const cols = { Shop: ['New Arrivals', 'Clothing', 'Collections', 'Wishlist'], Help: ['Contact Us', 'FAQ', 'Shipping & Returns', 'Size guide'], Company: ['About Us', 'My Account'] };
  return <footer className="lf-footer"><p className="lf-footer__name display-lg">{brand}</p>{Object.entries(cols).map(([h, l]) => <div key={h}><h2 className="small lf-muted">{h}</h2><ul className="ui">{l.map(i => <li key={i}><a href="#" onClick={e => e.preventDefault()}>{i}</a></li>)}</ul></div>)}</footer>;
}

/* ---- Bag ---- */
export function BagLine({ line: l, onQty, onRemove }) {
  return <li className="lf-line">{l.image ? <img src={l.image} alt="" /> : <Plate garment={l.garment} tone={l.tone} />}<div className="lf-line__main"><h3 className="ui">{l.name}</h3><p className="small lf-muted">{l.colour}, size {l.size}</p><p className="small lf-num">{formatLKR(l.price)}</p>
    <div className="lf-line__act"><QuantityStepper value={l.qty} label={'Quantity of ' + l.name} onChange={q => onQty && onQty(l, q)} /><button type="button" className="lf-link small" onClick={() => onRemove && onRemove(l)}>Remove</button></div></div><p className="ui lf-num">{formatLKR(l.price * l.qty)}</p></li>;
}
export function OrderTotals({ subtotal, delivery, deliveryLabel = 'Delivery' }) {
  return <dl className="lf-totals"><div className="small"><dt>Subtotal</dt><dd>{formatLKR(subtotal)}</dd></div><div className="small"><dt>{deliveryLabel}</dt><dd>{delivery == null ? 'Calculated at checkout' : delivery === 0 ? 'Free' : formatLKR(delivery)}</dd></div><div className="lf-totals__sum ui"><dt>Total</dt><dd>{formatLKR(subtotal + (delivery || 0))}</dd></div></dl>;
}
const NO_LINES = [];
export function BagDrawer({ open = true, lines: l0 = NO_LINES, delivery, onClose, onCheckout, onChange, inline }) {
  const [lines, setLines] = useState(l0); const ref = useRef();
  useEffect(() => { setLines(l0); }, [l0]);
  useEffect(() => { if (open && !inline && ref.current) ref.current.focus(); }, [open, inline]);
  const put = n => { setLines(n); onChange && onChange(n); };
  const key = e => { if (e.key === 'Escape') onClose && onClose(); if (e.key === 'Tab' && !inline) { const f = ref.current.querySelectorAll('button:not(:disabled),a[href]'); const a = f[0], z = f[f.length - 1]; if (e.shiftKey && (document.activeElement === a || document.activeElement === ref.current)) { e.preventDefault(); z.focus(); } else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); } } };
  const n = lines.reduce((a, b) => a + b.qty, 0), sub = lines.reduce((a, b) => a + b.qty * b.price, 0);
  return <div className={cx('lf-drawer', open && 'is-open', inline && 'is-inline')} aria-hidden={!open || undefined}><div className="lf-drawer__scrim" onClick={onClose} />
    <section className="lf-drawer__panel" role="dialog" aria-modal={!inline || undefined} aria-label="Shopping bag" tabIndex={-1} ref={ref} onKeyDown={key}>
      <header><h2 className="title-sm">Your bag{n > 0 && <span className="lf-muted"> ({n})</span>}</h2><IconButton icon="x" label="Close bag" onClick={onClose} /></header>
      {lines.length ? <><ul>{lines.map((l, i) => <BagLine key={l.name + l.size + l.colour} line={l} onQty={(_, q) => put(lines.map((m, j) => j === i ? { ...m, qty: q } : m))} onRemove={() => put(lines.filter((_, j) => j !== i))} />)}</ul>
        <footer><OrderTotals subtotal={sub} delivery={delivery} /><Button full onClick={onCheckout}>Proceed to checkout</Button><Button full variant="quiet" onClick={onClose}>Continue shopping</Button></footer></>
        : <EmptyState kind="bag" action="Shop new arrivals" onAction={onClose} />}
    </section></div>;
}

/* ---- Feedback ---- */
export function Toast({ product, tone, garment, title = 'Added to your bag', detail, action = 'View bag', onAction, onClose }) {
  return <div className="lf-toast" role="status">{garment && <Plate garment={garment} tone={tone} />}<div><p className="ui">{title}</p><p className="small lf-muted">{product}{detail && <><br />{detail}</>}</p><button type="button" className="lf-link small" onClick={onAction}>{action}</button></div><IconButton icon="x" label="Dismiss" onClick={onClose} /></div>;
}
export function ProductSkeleton() { return <div className="lf-skel" aria-hidden="true"><i style={{ aspectRatio: '3 / 4' }} /><i style={{ height: 14, width: '62%' }} /><i style={{ height: 14, width: '34%' }} /></div>; }
export function EmptyState({ kind = 'bag', title, text, action, onAction }) {
  const d = kind === 'bag' ? ['Your bag is empty', 'Pieces you add will wait here, even if you leave and come back.'] : ['Nothing saved yet', 'Tap the heart on any piece to keep it here.'];
  return <div className="lf-empty"><svg viewBox="0 0 200 150" aria-hidden="true">{kind === 'bag'
    ? <><path className="f" d="M52 60H148L158 138H42Z" /><path d="M52 60H148L158 138H42ZM76 78V44Q76 18 100 18Q124 18 124 44V78" /><path d="M20 138H180" /></>
    : <><path className="f" d="M84 58L116 58Q112 80 132 138H68Q88 80 84 58Z" /><path d="M20 16H180M100 16Q110 16 110 25Q110 32 100 36V42L140 60H60L100 42" /><path d="M84 58Q88 80 68 138H132Q112 80 116 58" /></>}</svg>
    <h2 className="title-sm">{title || d[0]}</h2><p className="body lf-muted">{text || d[1]}</p>{action && <Button variant="secondary" onClick={onAction}>{action}</Button>}</div>;
}

/* ---- Admin ---- */
const STATUS = { Placed: 'plain', 'Payment pending': 'caution', Confirmed: 'plain', Packed: 'plain', Shipped: 'plain', Delivered: 'success', Cancelled: 'danger', Returned: 'plain', 'In stock': 'success', 'Low stock': 'caution', 'Sold out': 'danger' };
export function StatusText({ status }) { return <span className={cx('lf-status small', 'is-' + (STATUS[status] || 'plain'))}><i />{status}</span>; }
export function DataTable({ columns, rows, caption }) {
  return <div className="lf-tablewrap"><table className="lf-table small"><caption className="lf-sr">{caption}</caption><thead><tr>{columns.map(c => <th key={c.key} scope="col" className={cx('micro', c.num && 'is-num')}>{c.label}</th>)}</tr></thead><tbody>{rows.map((r, i) => <tr key={i}>{columns.map(c => <td key={c.key} className={c.num ? 'is-num' : undefined}>{c.status ? <StatusText status={r[c.key]} /> : r[c.key]}</td>)}</tr>)}</tbody></table></div>;
}

/* ---- Sample data for previews and mockups ---- */
const K = { black: { name: 'Black', hex: '#2b2927' }, ecru: { name: 'Ecru', hex: '#d6cab6' }, clay: { name: 'Clay', hex: '#8d6a55' }, olive: { name: 'Olive', hex: '#6a6751' }, bone: { name: 'Bone', hex: '#ece6da' }, tobacco: { name: 'Tobacco', hex: '#6b4a36' }, slate: { name: 'Slate', hex: '#5d6468' } };
export const SAMPLE = [
  { name: 'Bias slip dress', garment: 'dress', price: 24500, label: 'New arrival', category: 'Dresses', colours: [K.tobacco, K.black, K.bone] },
  { name: 'Poplin camp shirt', garment: 'shirt', price: 14900, category: 'Shirts', colours: [K.bone, K.slate] },
  { name: 'Wide pleat trousers', garment: 'trousers', price: 18900, label: 'Bestseller', category: 'Trousers', colours: [K.black, K.olive, K.ecru], soldOut: ['XS'] },
  { name: 'Column midi skirt', garment: 'skirt', price: 16500, category: 'Skirts', colours: [K.olive, K.clay] },
  { name: 'Scoop knit top', garment: 'top', price: 7900, label: 'New arrival', category: 'Tops', colours: [K.clay, K.black, K.bone] },
  { name: 'Linen column dress', garment: 'dress', price: 27900, category: 'Dresses', colours: [K.slate, K.ecru] },
  { name: 'Soft fold bag', garment: 'bag', price: 21500, label: 'Bestseller', category: 'Accessories', colours: [K.black, K.tobacco], sizes: ['One size'] },
  { name: 'Washed silk shirt', garment: 'shirt', price: 22900, category: 'Shirts', colours: [K.olive, K.black] }];
export const SAMPLE_BAG = [
  { name: 'Bias slip dress', garment: 'dress', tone: K.tobacco.hex, colour: 'Tobacco', size: 'S', price: 24500, qty: 1 },
  { name: 'Wide pleat trousers', garment: 'trousers', tone: K.black.hex, colour: 'Black', size: 'M', price: 18900, qty: 2 }];
