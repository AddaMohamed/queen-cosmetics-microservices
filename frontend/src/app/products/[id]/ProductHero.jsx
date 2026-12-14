'use client';
import { useRef, useState } from 'react';
import FormError from '@/components/ui/FormError';
import QuantityInput from '@/components/ui/QuantityInput';
import Stars from '@/components/ui/Stars';
import { money } from '@/lib/format';
import { useEntrance } from '@/lib/useReveal';
import { MAX_QTE, useCartStore } from '@/store/cartStore';
import ProductGallery from './ProductGallery';
import VariantPicker from './VariantPicker';
import { useFavorite } from './useFavorite';

const unique = (values) => [...new Set(values.filter(Boolean))];

/** children : description et caractéristiques, sous le bouton d'achat */
export default function ProductHero({ product: p, children }) {
  const heroRef = useRef(null);
  useEntrance(heroRef, '.pp-gallery, .pp-info');
  const add = useCartStore((s) => s.add);
  const [notice, setNotice] = useState(null);
  const { fav, loves, toggle } = useFavorite(p.id, p.loves, (message) => setNotice({ ok: false, message }));

  const images = unique([p.image_url, ...(p.gallery || []).map((g) => g.url)]);
  const variants = p.variants || [];
  const [selected, setSelected] = useState(() => variants.find((v) => v.stock > 0) || variants[0] || null);

  const stock = selected ? selected.stock : p.stock;
  // Chaque version a son prix ; sans variante, celui du produit
  const price = selected?.price ?? p.price;
  const originalPrice = selected?.original_price ?? p.original_price;
  const maxQty = Math.min(stock, MAX_QTE);
  const [qtyWanted, setQty] = useState(1);
  const qty = Math.min(qtyWanted, Math.max(maxQty, 1));

  return (
    <div className="pp-hero" ref={heroRef}>
      <ProductGallery images={images} name={p.name} promo={p.promo} />

      <div className="pp-info">
        {p.brand && <span className="pp-brand">{p.brand}</span>}
        <h1 className="pp-name">{p.name}</h1>
        <p className="pp-meta">
          <a href="#avis"><Stars value={p.rating} count={p.rating_count} /> {p.rating_count || 0} avis</a>
          <span>{p.buyers || 0} {p.buyers > 1 ? 'personnes l’ont acheté' : 'personne l’a acheté'}</span>
          <span>{loves} {loves > 1 ? 'favoris' : 'favori'}</span>
        </p>
        <div className="pp-price">
          <strong>{money(price)}</strong>
          {p.promo > 0 && <del>{money(originalPrice)}</del>}
        </div>

        <VariantPicker variants={variants} selected={selected} onSelect={setSelected} productName={p.name} />
        {stock <= 0 && <span className="status out">Rupture de stock</span>}
        {stock > 0 && stock <= 5 && <span className="status low">Plus que {stock} en stock</span>}

        <div className="pp-buy">
          <QuantityInput value={qty} max={maxQty} onChange={setQty} disabled={stock <= 0} />
          <button type="button" className="pp-add" onClick={() => setNotice(add(p, qty, selected))} disabled={stock <= 0}>{stock > 0 ? 'Ajouter au panier' : 'Indisponible'}</button>
          <button type="button" className={`pp-fav${fav ? ' on' : ''}`} onClick={toggle} aria-pressed={fav} aria-label="Favoris" title="Favoris">
            <span aria-hidden="true">{fav ? '♥' : '♡'}</span>
          </button>
        </div>
        <FormError message={notice?.ok ? '' : notice?.message} success={notice?.ok ? notice.message : ''} />
        {children}
      </div>
    </div>
  );
}
