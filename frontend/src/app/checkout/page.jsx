'use client';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { useEffect, useState } from 'react';
import RequireRole from '@/components/layout/RequireRole';
import { api, errorMessage } from '@/lib/api';
import { useSubmit } from '@/lib/useSubmit';
import { useAuthStore } from '@/store/authStore';
import { useCartStore } from '@/store/cartStore';
import CheckoutSummary from './CheckoutSummary';
import OrderLines from './OrderLines';
import ShippingFields from './ShippingFields';

export default function CheckoutPage() {
  return (
    <RequireRole roles={['client']}>
      <Checkout />
    </RequireRole>
  );
}

/** Confirmation : paiement à la livraison + adresse + case « +18 » (revérifiée par Laravel) */
function Checkout() {
  const router = useRouter();
  const user = useAuthStore((s) => s.user);
  const { items, payload, clear, syncFromServer, keyFor } = useCartStore();
  const [form, setForm] = useState({ nom: user?.name || '', telephone: '', ville: '', adresse: '', majeur: false });
  const order = useSubmit();
  const { errors, busy: sending, setError: setCheckError } = order;
  const [checked, setChecked] = useState(null);

  // Récapitulatif calculé par l'API (prix réels) ; sans lui, le bouton reste bloqué : l'erreur doit donc se voir
  useEffect(() => {
    const body = payload();
    if (!body.length) {
      router.replace('/cart');
      return;
    }
    api.post('/cart/check', { items: body })
      .then(({ data }) => {
        syncFromServer(data.lines);
        setChecked(data);
      })
      .catch((e) => setCheckError(errorMessage(e)));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value }));

  function submit(e) {
    e.preventDefault();
    if (!form.majeur) {
      order.setErrors({ majeur: 'Vous devez confirmer avoir 18 ans ou plus pour passer commande.' });
      return;
    }
    const headers = { 'Idempotency-Key': keyFor(user?.id) }; // renvoi = même commande
    order.run(() => api.post('/orders', { ...form, items: payload() }, { headers }), () => {
      clear();
      router.push('/profile/orders');
    });
  }

  return (
    <div className="ct">
      <Link href="/cart" className="ct-link">← Retour au panier</Link>
      <header className="ct-head">
        <h1 className="h-serif">Confirmation</h1>
      </header>

      <form className="ct-layout" onSubmit={submit} noValidate>
        <div>
          <ShippingFields form={form} set={set} errors={errors} />

          <section className="ck-sec">
            <h2>Paiement</h2>
            <p className="ck-pay">
              <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="6" width="19" height="12" rx="2" /><circle cx="12" cy="12" r="2.6" /></svg>
              <span><strong>Paiement à la livraison</strong><small>En espèces, à la remise du colis</small></span>
            </p>
          </section>
        </div>

        <CheckoutSummary
          total={checked?.total ?? 0}
          adult={form.majeur}
          onAdult={set('majeur')}
          adultError={errors.majeur}
          error={order.error}
          sending={sending}
          ready={!!checked}
        >
          <OrderLines lines={checked?.lines || items} warnings={checked?.warnings} error={errors.items} />
        </CheckoutSummary>
      </form>
    </div>
  );
}
