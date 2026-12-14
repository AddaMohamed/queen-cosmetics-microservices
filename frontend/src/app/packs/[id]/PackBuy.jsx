'use client';
import { useState } from 'react';
import FormError from '@/components/ui/FormError';
import QuantityInput from '@/components/ui/QuantityInput';
import { MAX_QTE, useCartStore } from '@/store/cartStore';

export default function PackBuy({ pack }) {
  const addPack = useCartStore((s) => s.addPack);
  const max = Math.min(pack.stock, MAX_QTE);
  const [qty, setQty] = useState(1);
  const [notice, setNotice] = useState(null);

  function add() {
    setNotice(addPack(pack, qty));
  }

  return (
    <>
      {pack.stock > 0 && pack.stock <= 5 && <span className="status low">Plus que {pack.stock} en stock</span>}
      <div className="pp-buy">
        {max > 0 && <QuantityInput value={qty} max={max} onChange={setQty} />}
        <button type="button" className="pp-add" onClick={add} disabled={max <= 0}>{max > 0 ? 'Ajouter au panier' : 'Indisponible'}</button>
      </div>
      <FormError message={notice?.ok ? '' : notice?.message} success={notice?.ok ? notice.message : ''} />
    </>
  );
}
