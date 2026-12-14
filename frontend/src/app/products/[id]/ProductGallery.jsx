'use client';
import Image from 'next/image';
import { useState } from 'react';
import { initial } from '@/lib/format';

/** Image principale + vignettes (à gauche sur grand écran, dessous sur mobile) */
export default function ProductGallery({ images, name, promo }) {
  const [index, setIndex] = useState(0);
  const move = (step) => setIndex((i) => (i + step + images.length) % images.length);

  return (
    <div className="pp-gallery">
      {images.length > 1 && (
        <div className="pp-thumbs">
          {images.map((src, i) => (
            <button key={src} type="button" className={i === index ? 'on' : ''} onClick={() => setIndex(i)} aria-label={`Image ${i + 1}`} aria-pressed={i === index}>
              <Image src={src} alt="" fill sizes="80px" />
            </button>
          ))}
        </div>
      )}
      <div className="pp-image">
        <span className="ph" aria-hidden="true">{initial(name)}</span>
        {images[index] && <Image src={images[index]} alt={name} fill sizes="(max-width: 900px) 100vw, 560px" priority onError={(e) => { e.currentTarget.style.display = 'none'; }} />}
        {promo > 0 && <span className="pc-promo">-{promo}%</span>}
        {images.length > 1 && (
          <>
            <button type="button" className="pp-arrow prev" onClick={() => move(-1)} aria-label="Image précédente">‹</button>
            <button type="button" className="pp-arrow next" onClick={() => move(1)} aria-label="Image suivante">›</button>
          </>
        )}
      </div>
    </div>
  );
}
