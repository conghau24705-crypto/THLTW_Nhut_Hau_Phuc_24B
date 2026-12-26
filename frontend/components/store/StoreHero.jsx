import Link from "next/link";
import StoreIcon from "./StoreIcon";

function MarketArtwork() {
  return <svg className="market-art" viewBox="0 0 520 300" role="img" aria-label="Minh họa các hộp sản phẩm của THLTW Market">
    <defs>
      <linearGradient id="art-bg" x2="1" y2="1"><stop stopColor="#245f50"/><stop offset="1" stopColor="#12392f"/></linearGradient>
      <linearGradient id="art-front" x2="1" y2="1"><stop stopColor="#e4f1ae"/><stop offset="1" stopColor="#a6d66d"/></linearGradient>
      <linearGradient id="art-side" x2="1" y2="1"><stop stopColor="#76ac54"/><stop offset="1" stopColor="#447c42"/></linearGradient>
      <linearGradient id="art-top" x2="1" y2="1"><stop stopColor="#f1f7c8"/><stop offset="1" stopColor="#bbdf86"/></linearGradient>
      <pattern id="art-grid" width="24" height="24" patternUnits="userSpaceOnUse"><path d="M24 0H0V24" fill="none" stroke="#a8d6ae" strokeOpacity=".14" strokeWidth="1"/></pattern>
      <filter id="art-shadow" x="-40%" y="-40%" width="180%" height="180%"><feGaussianBlur stdDeviation="12"/></filter>
    </defs>
    <rect width="520" height="300" rx="24" fill="url(#art-bg)"/>
    <rect width="520" height="300" rx="24" fill="url(#art-grid)"/>
    <circle cx="335" cy="143" r="116" fill="none" stroke="#b7e48d" strokeOpacity=".26"/>
    <circle cx="335" cy="143" r="88" fill="none" stroke="#b7e48d" strokeOpacity=".22"/>
    <path d="M22 263h476M22 36h476" stroke="#b7e48d" strokeOpacity=".17"/>
    <ellipse cx="292" cy="252" rx="153" ry="20" fill="#09281f" opacity=".65" filter="url(#art-shadow)"/>
    <g transform="translate(310 86)">
      <path d="m0 27 66-25 62 24-66 26Z" fill="#f3a871"/>
      <path d="M0 27v94l62 27V52Z" fill="#d77c48"/>
      <path d="m62 52 66-26v94l-66 28Z" fill="#b75c35"/>
      <path d="m78 69 33-13v26L78 95Z" fill="#f7c49b" opacity=".8"/>
    </g>
    <g transform="translate(111 46)">
      <path d="m0 43 120-41 100 40-119 45Z" fill="url(#art-top)"/>
      <path d="M0 43v130l101 48V87Z" fill="url(#art-front)"/>
      <path d="m101 87 119-45v132l-119 47Z" fill="url(#art-side)"/>
      <path d="m37 30 101 41 19-7L56 24Z" fill="#8dbc65" opacity=".65"/>
      <path d="m37 30 19-6 101 40-19 7Z" fill="#d2e8a0"/>
      <path d="m23 87 27-15 28 14-27 16Z" fill="#285c40"/>
      <path d="m23 94 28 15 27-16v14l-27 16-28-15Z" fill="#477c45"/>
      <path d="m22 140 54 26m-54-17 36 17" stroke="#56844b" strokeWidth="3" strokeLinecap="round"/>
      <path d="m126 133 62-24m-62 33 42-16" stroke="#315f37" strokeWidth="3" strokeLinecap="round" opacity=".6"/>
    </g>
    <g fill="#cbe6ae" fontFamily="Arial, sans-serif" fontSize="9" letterSpacing="2">
      <text x="22" y="25">THLTW / MARKET</text><text x="22" y="282">COLLECTION 01</text>
    </g>
    <path d="M482 17v14m-7-7h14M35 240v12m-6-6h12" stroke="#b7e48d" strokeWidth="1.5"/>
  </svg>;
}
export default function StoreHero() {
  return <section className="store-hero">
    <div className="store-hero-copy">
      <div className="store-eyebrow"><span/> CỬA HÀNG THLTW</div>
      <h1>Khám phá<br/>sản phẩm<span>.</span></h1>
      <p>Xem các sản phẩm đang có tại cửa hàng, tìm hiểu thông tin và chọn món phù hợp với bạn.</p>
      <Link href="/products" className="store-primary">Xem sản phẩm <StoreIcon name="arrow" size={19}/></Link>
    </div>
    <div className="store-hero-art"><MarketArtwork/></div>
  </section>;
}
