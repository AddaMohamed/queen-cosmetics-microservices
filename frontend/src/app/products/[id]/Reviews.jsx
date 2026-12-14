'use client';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { useEffect, useState } from 'react';
import Avatar from '@/components/ui/Avatar';
import Button from '@/components/ui/Button';
import FormError from '@/components/ui/FormError';
import Stars from '@/components/ui/Stars';
import { api } from '@/lib/api';
import { dayDate } from '@/lib/format';
import { useHydrated } from '@/lib/useHydrated';
import { useSubmit } from '@/lib/useSubmit';
import { useAuthStore } from '@/store/authStore';
import RatingSummary from './RatingSummary';

export default function Reviews({ productId, reviews, rating, count }) {
  const router = useRouter();
  const hydrated = useHydrated();
  const user = useAuthStore((s) => s.user);
  const [note, setNote] = useState(0);
  const [commentaire, setCommentaire] = useState('');
  const send = useSubmit();
  const removal = useSubmit();
  const [mine, setMine] = useState(null);   // l'avis du client : il le voit même avant la validation
  const isClient = hydrated && user?.role === 'client';

  useEffect(() => {
    if (!isClient) return;
    api.get(`/products/${productId}/reviews/mine`).then(({ data }) => {
      if (!data) return;
      setMine(data);
      setNote(data.rating);
      setCommentaire(data.comment || '');
    }).catch(() => {});
  }, [isClient, productId]);

  function submit(e) {
    e.preventDefault();
    if (!note) return send.setError('Choisissez une note de 1 à 5.');
    send.run(() => api.post(`/products/${productId}/reviews`, { note, commentaire }), () => setMine({ rating: note, comment: commentaire, approved: false, date: new Date().toLocaleDateString('sv') }));
  }

  function remove() {
    if (!window.confirm('Supprimer votre avis ?')) return;
    removal.run(() => api.delete(`/products/${productId}/reviews/mine`), () => {
      setMine(null);
      setNote(0);
      setCommentaire('');
      send.reset();
      router.refresh();
    });
  }

  return (
    <section className="rv" id="avis">
      <div className="rv-side">
        <h2>Avis clients</h2>
        <RatingSummary rating={rating} count={count} reviews={reviews} />
        {hydrated && !user && <p className="muted"><Link href="/login" target="_blank" rel="noopener" style={{ textDecoration: 'underline' }}>Connectez-vous</Link> pour laisser un avis.</p>}
      </div>

      <div className="rv-main">
        {reviews.length === 0 && !mine && <p className="rv-empty">Pas encore d’avis sur ce produit.</p>}
        {mine && !mine.approved && (
          <article className="rv-item">
            <header>
              <div>
                <strong>Votre avis</strong>
                {mine.date && <time dateTime={mine.date}>{dayDate(mine.date)}</time>}
              </div>
              <span className="pill pill-role">En attente de validation</span>
              <Stars value={mine.rating} count={1} />
            </header>
            {mine.comment && <p>{mine.comment}</p>}
          </article>
        )}
        {reviews.map((r) => (
          <article key={r.id} className="rv-item">
            <header>
              <Avatar src={r.author_image} name={r.author} className="review-photo" />
              <div>
                <strong>{r.author}</strong>
                {r.date && <time dateTime={r.date}>{dayDate(r.date)}</time>}
              </div>
              <Stars value={r.rating} count={1} />
            </header>
            {r.comment && <p>{r.comment}</p>}
          </article>
        ))}

        {isClient && (
          <form className="review-form" onSubmit={submit}>
            <strong>{mine ? 'Modifier votre avis' : 'Donnez votre avis'}</strong>
            <div className="star-pick" role="radiogroup" aria-label="Note">
              {[1, 2, 3, 4, 5].map((i) => (
                <button key={i} type="button" className={i <= note ? 'on' : ''} onClick={() => setNote(i)} aria-label={`${i} sur 5`}>★</button>
              ))}
            </div>
            <textarea value={commentaire} onChange={(e) => setCommentaire(e.target.value)} maxLength={1000} placeholder="Votre commentaire (optionnel)" aria-label="Votre commentaire" />
            <FormError message={send.error || send.errors.note || send.errors.commentaire || removal.error} success={send.success || removal.success} />
            <div className="review-actions">
              <Button type="submit" size="sm" loading={send.busy}>{mine ? 'Mettre à jour' : 'Envoyer mon avis'}</Button>
              {mine && <Button type="button" variant="danger" size="sm" loading={removal.busy} onClick={remove}>Supprimer mon avis</Button>}
            </div>
            <small className="muted">Les avis sont publiés après validation{mine ? ' : une modification repasse en attente' : ''}.</small>
          </form>
        )}
      </div>
    </section>
  );
}
