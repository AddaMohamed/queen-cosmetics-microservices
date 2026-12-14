'use client';
import Link from 'next/link';
import { useEffect, useRef, useState } from 'react';
import { api } from '@/lib/api';
import NavIcon from './NavIcon';

const link = (cat, sub) => `/products?cat=${encodeURIComponent(cat)}${sub ? `&sub=${encodeURIComponent(sub)}` : ''}`;

/** « Catégories » : une colonne par catégorie avec ses sous-catégories. Ouvert au survol, au clic ou au clavier ; fermé par Échap ou clic ailleurs. */
export default function ProductsMenu({ active }) {
  const [open, setOpen] = useState(false);
  const [categories, setCategories] = useState([]);
  const [products, setProducts] = useState([]);
  const ref = useRef(null);
  const close = () => setOpen(false);

  useEffect(() => {
    api.get('/categories').then(({ data }) => setCategories(data)).catch(() => {});   // sans catégories, « Tout le catalogue » reste
    // shortcut: sous-catégories déduites de la liste des produits, à fournir par l'API si le catalogue grossit
    api.get('/products').then(({ data }) => setProducts(data)).catch(() => {});
    const outside = (e) => ref.current && !ref.current.contains(e.target) && close();
    document.addEventListener('pointerdown', outside);
    return () => document.removeEventListener('pointerdown', outside);
  }, []);

  const subsOf = (c) => [...new Set(products.filter((p) => p.category === c).map((p) => p.sub_category).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'fr'));

  return (
    <li
      className="cnav-products"
      ref={ref}
      onPointerEnter={(e) => e.pointerType === 'mouse' && setOpen(true)}
      onPointerLeave={(e) => e.pointerType === 'mouse' && close()}
      onBlur={(e) => !e.currentTarget.contains(e.relatedTarget) && close()}
      onKeyDown={(e) => e.key === 'Escape' && close()}
    >
      {/* À la souris le survol a déjà ouvert : le clic ne doit pas refermer. Au doigt et au clavier, il bascule. */}
      <button type="button" className={`cnav-link${active ? ' active' : ''}`} aria-expanded={open} onClick={(e) => setOpen(e.detail && matchMedia('(hover:hover)').matches ? true : !open)}>
        <span className="cnav-icon"><NavIcon name="grid" /></span>
        <span className="cnav-label">Catégories</span>
        <svg className="cnav-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
      </button>
      {open && (
        <div className="cnav-panel">
          <ul className="cnav-cols">
            {categories.map((c) => (
              <li key={c}>
                <Link href={link(c)} onClick={close}><strong>{c}</strong></Link>
                <ul>
                  {subsOf(c).map((s) => <li key={s}><Link href={link(c, s)} onClick={close}>{s}</Link></li>)}
                </ul>
              </li>
            ))}
          </ul>
          <Link href="/products" className="cnav-all" onClick={close}>Tout le catalogue →</Link>
        </div>
      )}
    </li>
  );
}
