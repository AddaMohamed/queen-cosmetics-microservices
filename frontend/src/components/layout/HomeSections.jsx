import Image from 'next/image';
import Link from 'next/link';
import Stars from '@/components/ui/Stars';
import { initial, money } from '@/lib/format';

// Sections de l'accueil (rendues côté serveur), toutes construites à partir du catalogue et des avis réels de l'API

// Pictogrammes des 4 services, dans l'ordre ; les textes viennent des réglages de l'accueil
const SERVICE_ICONS = [
  <><path d="M2 6h11v10H2zM13 9h4l4 4v3h-8" /><circle cx="6" cy="18" r="2" /><circle cx="17" cy="18" r="2" /></>,
  <><rect x="2.5" y="6" width="19" height="12" rx="2" /><circle cx="12" cy="12" r="2.6" /></>,
  <><path d="M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.8 7 11 7 11z" /><circle cx="12" cy="10" r="2.5" /></>,
  <path key="phone" d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z" />,
];

export function Services({ items }) {
  return (
    <ul className="hm-services">
      {items.map((item, i) => (
        <li key={i}>
          <svg viewBox="0 0 24 24" aria-hidden="true">{SERVICE_ICONS[i]}</svg>
          <span><strong>{item.title}</strong><small>{item.text}</small></span>
        </li>
      ))}
    </ul>
  );
}

export function Spotlight({ product: p, quote, label, color }) {
  return (
    <section className="hm hm-spot" aria-labelledby="hm-spot" style={{ background: color, '--spot': color }}>
      <div className="hm-spot-img">
        {p.image_url ? <Image src={p.image_url} alt={p.name} fill sizes="(max-width: 900px) 90vw, 560px" /> : <span className="ph" aria-hidden="true">{initial(p.name)}</span>}
      </div>
      <div className="hm-spot-text">
        <span className="hm-kicker">{label}</span>
        <h2 id="hm-spot">{p.name}</h2>
        {p.rating_count > 0 && <p className="hm-note"><Stars value={p.rating} count={p.rating_count} /> {p.rating} / 5 · {p.rating_count} avis</p>}
        {p.details && <p>{p.details}</p>}
        {quote && <blockquote>« {quote.comment} »<cite>{quote.author}</cite></blockquote>}
        <div className="hm-spot-buy">
          <strong>{money(p.price)}</strong>
          <Link href={`/products/${p.id}`} className="btn btn-gold">Voir le produit</Link>
        </div>
      </div>
    </section>
  );
}

/** Bande défilante en CSS : la seconde copie (masquée aux lecteurs d'écran) assure la boucle */
function Marquee({ className, children }) {
  return (
    <div className={`hm-marquee ${className}`}>
      <div>{children}</div>
      <div aria-hidden="true">{children}</div>
    </div>
  );
}

export function Testimonials({ title, quotes }) {
  return (
    <section className="hm" aria-labelledby="hm-avis">
      <h2 id="hm-avis">{title}</h2>
      <Marquee className="hm-quotes">
        {quotes.map((q) => (
          <figure key={q.id}>
            <Stars value={q.rating} count={1} />
            <blockquote>{q.comment}</blockquote>
            <figcaption>
              <span aria-hidden="true">{initial(q.author)}</span>
              <div><strong>{q.author}</strong><Link href={`/products/${q.product.id}`} tabIndex={-1}>{q.product.name}</Link></div>
            </figcaption>
          </figure>
        ))}
      </Marquee>
    </section>
  );
}

export function Brands({ brands }) {
  return (
    <section className="hm-brands" aria-label="Nos marques">
      <Marquee className="hm-names">
        {brands.map((b) => <span key={b}>{b}</span>)}
      </Marquee>
    </section>
  );
}
