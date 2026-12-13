/**
 * Idempotency-Key d'une commande : même client et même panier = même clé (double clic, réponse perdue),
 * sinon nouvelle clé. `saved` est la valeur retournée la fois précédente.
 */
export function orderKey(saved, client, items, newId = uuid) {
  const cart = JSON.stringify([client, items]);
  return saved?.cart === cart ? saved : { cart, key: newId() };
}

// crypto.randomUUID n'existe qu'en https ou sur localhost
function uuid() {
  if (crypto.randomUUID) return crypto.randomUUID();
  const b = crypto.getRandomValues(new Uint8Array(16));
  b[6] = (b[6] & 0x0f) | 0x40;
  b[8] = (b[8] & 0x3f) | 0x80;
  const h = [...b].map((x) => x.toString(16).padStart(2, '0')).join('');
  return `${h.slice(0, 8)}-${h.slice(8, 12)}-${h.slice(12, 16)}-${h.slice(16, 20)}-${h.slice(20)}`;
}
