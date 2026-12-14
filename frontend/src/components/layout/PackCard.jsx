'use client';
import Image from 'next/image';
import Link from 'next/link';
import { money } from '@/lib/format';

export default function PackCard({ pack: p }) {
  const saving = p.value > p.price ? p.value - p.price : 0;
  const products = p.products || [];
  return (
    <Link href={`/packs/${p.id}`} className="pk-card">
      <span className="pk-shots">
        {products.slice(0, 3).map((it) => (
          <span key={it.id} className="pk-shot">
            {it.image_url && <Image src={it.image_url} alt="" fill sizes="140px" />}
          </span>
        ))}
        {saving > 0 && <b className="pk-off">-{Math.round((saving / p.value) * 100)}%</b>}
        {p.stock <= 0 && <b className="pk-out">Indisponible</b>}
      </span>
      <span className="pk-body">
        <strong className="pk-name">{p.name}</strong>
        {p.description && <span className="pk-sum">{p.description}</span>}
        <span className="pk-list">
          {products.map((it) => <span key={it.id}>{it.quantity > 1 && `${it.quantity} × `}{it.name}</span>)}
        </span>
        {p.price > 0 && (
          <span className="pk-price">
            <b>{money(p.price)}</b>
            {saving > 0 && <del>{money(p.value)}</del>}
            {saving > 0 && <small>Vous économisez {money(saving)}</small>}
          </span>
        )}
        <span className="pk-cta" style={{ background: p.background, color: p.color }}>{p.button}</span>
      </span>
    </Link>
  );
}
