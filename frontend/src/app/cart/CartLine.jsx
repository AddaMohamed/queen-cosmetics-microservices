'use client';
import Link from 'next/link';
import { useState } from 'react';
import QuantityInput from '@/components/ui/QuantityInput';
import Thumb from '@/components/ui/Thumb';
import VariantTag from '@/components/ui/VariantTag';
import { money } from '@/lib/format';
import { MAX_QTE } from '@/store/cartStore';

/** Une ligne du panier : produit ou pack (avec son détail dépliable), quantité, retrait */
export default function CartLine({ item: i, onQuantity, onRemove }) {
  const [open, setOpen] = useState(false);
  const href = i.pack_id ? `/packs/${i.pack_id}` : `/products/${i.id}`;

  return (
    <li className="ct-line">
      <Link href={href} className="ct-img" aria-label={i.name}><Thumb src={i.image_url} name={i.name} /></Link>
      <div className="ct-info">
        <div className="ct-top">
          <h2><Link href={href}>{i.name}</Link></h2>
          <strong>{money(i.price * i.quantity)}</strong>
        </div>
        <VariantTag color={i.variant_color} size={i.variant_size} />
        <small>
          {money(i.price)} l’unité
          {i.stock <= 5 && <span> · plus que {i.stock} en stock</span>}
        </small>
        <div className="ct-actions">
          <QuantityInput value={i.quantity} max={Math.min(i.stock, MAX_QTE)} onChange={onQuantity} />
          {i.pack_id && (
            <button type="button" className="ct-link" aria-expanded={open} onClick={() => setOpen((v) => !v)}>
              {open ? 'Masquer le détail' : 'Détail'}
            </button>
          )}
          <button type="button" className="ct-link" onClick={onRemove}>Retirer</button>
        </div>
        {i.pack_id && open && (
          <ul className="ct-pack">
            {(i.products || []).map((it) => (
              <li key={it.id}>
                <Link href={`/products/${it.id}`}><Thumb src={it.image_url} name={it.name} size="xs" /><span>{it.name} × {it.quantity * i.quantity}</span></Link>
              </li>
            ))}
          </ul>
        )}
      </div>
    </li>
  );
}
