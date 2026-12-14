'use client';
import Link from 'next/link';
import { useEffect, useState } from 'react';
import PageHead from '@/components/layout/PageHead';
import FormError from '@/components/ui/FormError';
import { api, errorMessage } from '@/lib/api';
import { money } from '@/lib/format';

const STAT_ICONS = {
  cash: <><rect x="2.5" y="6" width="19" height="12" rx="2" /><circle cx="12" cy="12" r="2.6" /></>,
  clock: <><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></>,
  bag: <><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" /><path d="M3 6h18M16 10a4 4 0 0 1-8 0" /></>,
  users: <><circle cx="9" cy="8" r="4" /><path d="M2 21a7 7 0 0 1 14 0M16 4a4 4 0 0 1 0 8M18 15a6 6 0 0 1 4 6" /></>,
  box: <><path d="M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8" /></>,
  alert: <><path d="M12 3 2 20h20zM12 10v4M12 17.5v.5" /></>,
};

function Stat({ label, value, note, icon, tone = '' }) {
  return (
    <div className={`stat ${tone}`}>
      <svg className="stat-ico" viewBox="0 0 24 24" aria-hidden="true">{STAT_ICONS[icon]}</svg>
      <span className="stat-label">{label}</span>
      <strong>{value}</strong>
      <small>{note}</small>
    </div>
  );
}

export default function AdminDashboard() {
  const [d, setD] = useState(null);
  const [loadError, setLoadError] = useState('');
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    api.get('/admin/dashboard')
      .then(({ data }) => { setD(data); setLoadError(''); })
      .catch((e) => setLoadError(errorMessage(e)));
  }, [attempt]);

  // Un des services (catalogue, commandes, identite) ne répond pas : message clair du serveur (503) et bouton pour réessayer.
  if (!d && loadError) {
    return (
      <>
        <PageHead title="Tableau de bord" />
        <FormError message={loadError} />
        <button type="button" className="btn-ghost" onClick={() => { setLoadError(''); setAttempt((n) => n + 1); }}>Réessayer</button>
      </>
    );
  }
  if (!d) return <p className="loading-line">Chargement…</p>;
  const o = d.orders || {};
  return (
    <>
      <PageHead title="Tableau de bord" />
      <FormError message={loadError} />
      <div className="stats">
        <Stat tone="gold" icon="cash" label="Encaissé" value={money(d.finance.encaisse)} note={`dont ${money(d.finance.mois)} ce mois`} />
        <Stat icon="clock" label="À encaisser" value={money(d.finance.a_encaisser)} note="commandes acceptées" />
        <Stat icon="bag" label="Commandes" value={d.orders_total} note={`${o['En attente'] || 0} en attente · ${o.Acceptee || 0} acceptées · ${o.Livree || 0} livrées`} />
        <Stat icon="users" label="Utilisateurs" value={d.users_total} note={`${d.roles.client || 0} clients · ${(d.roles.responsable_produits || 0) + (d.roles.responsable_commandes || 0)} responsables`} />
        <Stat icon="box" label="Produits" value={d.products.total} note={`${d.products.unites} unités en stock`} />
        <Stat tone="warn" icon="alert" label="Alertes stock" value={d.products.rupture + d.products.faible} note={`${d.products.rupture} en rupture · ${d.products.faible} faibles`} />
      </div>
      <div className="shortcuts">
        <Link className="short" href="/admin/finances"><b>Finances</b><span>Paiements encaissés et à encaisser</span></Link>
        <Link className="short" href="/admin/publicites"><b>Publicités</b><span>Carrousel de l&apos;accueil et promotions</span></Link>
        <Link className="short" href="/admin/utilisateurs"><b>Utilisateurs</b><span>Clients et responsables</span></Link>
      </div>
    </>
  );
}
