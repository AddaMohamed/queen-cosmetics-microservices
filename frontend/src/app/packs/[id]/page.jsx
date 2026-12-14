import Image from 'next/image';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import { Suspense } from 'react';
import ScrollTop from '@/components/layout/ScrollTop';
import { money } from '@/lib/format';
import { apiGet } from '@/lib/serverApi';
import PackBuy from './PackBuy';

export async function generateMetadata({ params }) {
  const { id } = await params;
  const p = /^\d+$/.test(id) ? await apiGet(`/packs/${id}`) : null;
  return { title: p?.name || 'Pack introuvable' };
}

export default function PackPage({ params }) {
  return (
    <>
      <ScrollTop />
      <Suspense fallback={<div className="pp-hero"><div className="skeleton" style={{ height: 420 }} /><div className="skeleton" style={{ height: 420 }} /></div>}>
        <PackDetail params={params} />
      </Suspense>
    </>
  );
}

async function PackDetail({ params }) {
  const { id } = await params;
  if (!/^\d+$/.test(id)) notFound();
  const p = await apiGet(`/packs/${id}`);
  if (!p) notFound();

  return (
    <>
      <nav className="pp-crumbs" aria-label="Fil d'Ariane">
        <Link href="/">Accueil</Link>
        <Link href="/packs">Les Packs</Link>
        <span aria-current="page">{p.name}</span>
      </nav>

      <div className="pp-hero">
        <div className="pk-stage" aria-hidden="true">
          {p.products.map((it) => (
            <span key={it.id}>{it.image_url && <Image src={it.image_url} alt="" fill sizes="(max-width: 900px) 33vw, 200px" priority />}</span>
          ))}
        </div>

        <div className="pp-info">
          <span className="pp-brand">Pack · {p.products.length} produits</span>
          <h1 className="pp-name">{p.name}</h1>
          {p.description && <p className="pk-desc">{p.description}</p>}
          <div className="pk-total">
            <strong>{money(p.price)}</strong>
            {p.value > p.price && <del>{money(p.value)}</del>}
            {p.value > p.price && <span>-{money(p.value - p.price)}</span>}
          </div>
          <PackBuy pack={p} />

          <h2 className="pk-in-title">Dans ce pack</h2>
          <ul className="pk-in">
            {p.products.map((it) => (
              <li key={it.id}>
                <Link href={`/products/${it.id}`}>
                  <span className="pk-in-img">{it.image_url && <Image src={it.image_url} alt="" fill sizes="56px" />}</span>
                  <span className="pk-in-name">{it.name}{it.quantity > 1 && ` × ${it.quantity}`}</span>
                  <small>{money(it.price)}</small>
                </Link>
              </li>
            ))}
          </ul>
        </div>
      </div>
    </>
  );
}
