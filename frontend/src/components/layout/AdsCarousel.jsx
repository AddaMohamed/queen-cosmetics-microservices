'use client';
import Image from 'next/image';
import Link from 'next/link';
import { useCallback, useEffect, useRef, useState } from 'react';
import { useEntrance } from '@/lib/useReveal';

/** Une publicité ; side = petite tuile, entièrement cliquable */
function Slide({ ad, priority, side }) {
  const Title = side ? 'h3' : 'h2';
  return (
    <article className={`ad-slide${side ? ' ad-side' : ''}`}>
      {ad.image_url && <Image src={ad.image_url} alt="" fill sizes={side ? '(max-width: 900px) 50vw, 33vw' : '(max-width: 900px) 100vw, 66vw'} priority={priority} style={{ zIndex: -2, objectFit: 'cover' }} />}
      <div className="ad-shade" />
      <div className="ad-content">
        {!side && <span className="eyebrow gold">{ad.fallback ? 'Haute beauté & parfums' : 'Offre exclusive'}</span>}
        <Title>{ad.title}</Title>
        <Link href={ad.product_id ? `/products/${ad.product_id}` : '/products'} className={side ? 'ad-more' : 'btn btn-light'}>
          {ad.product_id ? 'Voir le produit' : 'Découvrir la collection'}
        </Link>
      </div>
      {ad.reduction > 0 && (
        <div className="ad-badge">
          <small>jusqu&apos;à</small>
          <strong>-{ad.reduction}%</strong>
        </div>
      )}
    </article>
  );
}

/** À partir de 3 publicités : un grand carrousel et les 2e et 3e à côté, visibles d'un coup d'œil */
export default function AdsCarousel({ ads }) {
  const track = useRef(null);
  const [index, setIndex] = useState(0);
  const hero = useRef(null);
  useEntrance(hero, '.ad-slide:first-child .ad-content > *, .ad-slide:first-child .ad-badge');
  const slides = ads.length ? ads : [{ id: 0, title: "L'élégance royale au cœur de votre beauté", reduction: 0, image_url: null, fallback: true }];
  const [main, sides] = slides.length >= 3 ? [[slides[0], ...slides.slice(3)], slides.slice(1, 3)] : [slides, []];
  const count = main.length;
  const multi = count > 1;

  const go = useCallback(
    (i) => {
      const n = (i + count) % count;
      track.current?.scrollTo({ left: n * track.current.clientWidth, behavior: 'smooth' });
      setIndex(n);
    },
    [count]
  );

  useEffect(() => {
    if (!multi) return;
    const t = setInterval(() => go(index + 1), 5500);
    return () => clearInterval(t);
  }, [index, multi, go]);

  return (
    <section className={`ads${sides.length ? ' ads-grid' : ''}`} ref={hero} aria-label="Offres QUEEN">
      <div className="ads-main" aria-roledescription={multi ? 'carrousel' : undefined}>
        <div className="ads-track" ref={track}>
          {main.map((ad, i) => <Slide key={ad.id} ad={ad} priority={i === 0} />)}
        </div>
        {multi && (
          <div className="ads-dots">
            {main.map((ad, i) => (
              <button key={ad.id} type="button" className={i === index ? 'on' : ''} aria-label={`Publicité ${i + 1}`} onClick={() => go(i)} />
            ))}
          </div>
        )}
      </div>
      {sides.map((ad) => <Slide key={ad.id} ad={ad} priority side />)}
    </section>
  );
}
