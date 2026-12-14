import Button from '@/components/ui/Button';
import FormError from '@/components/ui/FormError';
import { money } from '@/lib/format';

/** Articles (children), total, case « +18 » (revérifiée par Laravel) et envoi. ready = panier revérifié par l'API. */
export default function CheckoutSummary({ children, total, adult, onAdult, adultError, error, sending, ready }) {
  return (
    <aside className="ct-sum">
      <h2>Votre commande</h2>
      {children}
      <dl>
        <div><dt>Livraison</dt><dd className="ct-free">Offerte</dd></div>
        <div className="ct-total"><dt>À la livraison</dt><dd>{money(total)}</dd></div>
      </dl>
      <label className="ck-adult">
        <input type="checkbox" checked={adult} onChange={onAdult} />
        <span>Je confirme avoir 18 ans ou plus.</span>
      </label>
      {adultError && <span className="error-text">{adultError}</span>}
      <FormError message={error} />
      <Button type="submit" block loading={sending} disabled={!ready || sending}>
        {sending ? 'Envoi…' : 'Valider ma commande'}
      </Button>
    </aside>
  );
}
