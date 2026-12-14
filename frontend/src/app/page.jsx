import { Suspense } from 'react';
import AdsCarousel from '@/components/layout/AdsCarousel';
import { Brands, Services, Spotlight, Testimonials } from '@/components/layout/HomeSections';
import ProductsBrowser from '@/components/layout/ProductsBrowser';
import { HOME_DEFAULTS } from '@/lib/home';
import { apiGet } from '@/lib/serverApi';

export default function HomePage() {
  return (
    <Suspense fallback={<HomeSkeleton />}>
      <HomeContent />
    </Suspense>
  );
}

async function HomeContent() {
  const [ads, products, categories, packs, settings] = await Promise.all([apiGet('/advertisements'), apiGet('/products'), apiGet('/categories'), apiGet('/packs').catch(() => []), apiGet('/home').catch(() => null)]);
  const home = { ...HOME_DEFAULTS, ...settings };
  const best = [...(products || [])].sort((a, b) => b.rating - a.rating || b.rating_count - a.rating_count);
  // shortcut: un appel d'avis par produit mis en avant (6) ; prévoir une route « meilleurs avis » si l'accueil ralentit
  const reviews = await Promise.all(best.slice(0, 6).map((p) => apiGet(`/products/${p.id}/reviews`).catch(() => [])));
  const quotes = best.slice(0, 6).flatMap((product, i) => (reviews[i] || []).filter((r) => r.rating >= 4 && r.comment).slice(0, 2).map((r) => ({ ...r, product })));
  // Produit choisi par l'admin ; s'il a disparu du catalogue, on revient au choix automatique
  const star = best.find((p) => p.id === home.spotlight_product_id) || best.find((p) => p.in_stock && p.rating_count > 0);
  const starQuote = star && home.spotlight_visible ? (await apiGet(`/products/${star.id}/reviews`).catch(() => []))?.find((r) => r.rating >= 4 && r.comment) : undefined;
  // Liste gérée par l'admin ; tant qu'il n'en a pas enregistré, les marques du catalogue
  const brands = home.brands ? home.brands.filter((b) => b.active).map((b) => b.name) : [...new Set((products || []).map((p) => p.brand).filter(Boolean))];

  return (
    <>
      <AdsCarousel ads={ads || []} />
      {home.brands_visible && brands.length > 0 && <Brands brands={brands} />}
      <ProductsBrowser products={products || []} categories={categories || []} packs={packs || []} guidance />
      {home.spotlight_visible && star && <Spotlight product={star} quote={starQuote} label={home.spotlight_label} color={home.spotlight_color} />}
      {home.reviews_visible && quotes.length >= 3 && <Testimonials title={home.reviews_title} quotes={quotes.slice(0, 10)} />}
      {home.services_visible && <Services items={home.services} />}
    </>
  );
}

function HomeSkeleton() {
  return (
    <>
      <div className="skeleton sk-ads" />
      <div className="grid">
        {Array.from({ length: 4 }, (_, i) => (
          <div key={i} className="skeleton sk-card" />
        ))}
      </div>
    </>
  );
}
