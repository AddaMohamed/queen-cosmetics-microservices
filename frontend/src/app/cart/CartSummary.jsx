import Link from 'next/link';
import Button from '@/components/ui/Button';
import { money } from '@/lib/format';

/** Récapitulatif + bouton de commande. checked = panier revérifié par Laravel ; le personnel ne peut pas commander. */
export default function CartSummary({ items, user, checked }) {
  const total = items.reduce((s, i) => s + i.price * i.quantity, 0);

  return (
    <aside className="ct-sum">
      <h2>Récapitulatif</h2>
      <dl>
        <div><dt>Sous-total</dt><dd>{money(total)}</dd></div>
        <div><dt>Livraison</dt><dd className="ct-free">Offerte</dd></div>
        <div className="ct-total"><dt>Total</dt><dd>{money(total)}</dd></div>
      </dl>
      {user && user.role !== 'client' ? (
        <p>Connecté en tant que personnel : la commande est réservée aux comptes clients.</p>
      ) : (
        <Button href={user ? '/checkout' : '/login?next=/checkout'} target={user ? undefined : '_blank'} rel={user ? undefined : 'noopener'} block aria-disabled={!checked}>Confirmer la commande</Button>
      )}
      <p>Paiement à la livraison</p>
      <Link href="/products" className="ct-link">Continuer mes achats</Link>
    </aside>
  );
}
