'use client';
import { useEffect, useState } from 'react';
import PageHead from '@/components/layout/PageHead';
import Button from '@/components/ui/Button';
import Field from '@/components/ui/Field';
import FormError from '@/components/ui/FormError';
import { api, errorMessage } from '@/lib/api';
import { useSubmit } from '@/lib/useSubmit';
import styles from './accueil.module.css';

function Show({ id, checked, onChange }) {
  return <label className="theme-check"><input id={id} type="checkbox" checked={checked} onChange={(e) => onChange(e.target.checked)} /> Afficher sur l&apos;accueil</label>;
}

export default function AccueilAdminPage() {
  const [form, setForm] = useState(null);
  const [products, setProducts] = useState([]);
  const [newBrand, setNewBrand] = useState('');
  const save = useSubmit();
  const reset = useSubmit();
  const { errors } = save;
  const { setError: setLoadError } = reset;

  useEffect(() => {
    Promise.all([api.get('/home'), api.get('/manage/products')])
      .then(([h, p]) => {
        const live = p.data.products.filter((x) => !x.deleted);
        setForm(h.data);
        setProducts(live);
      })
      .catch((e) => setLoadError(errorMessage(e)));
  }, [setLoadError]);

  const set = (key) => (value) => setForm((f) => ({ ...f, [key]: value }));
  const input = (key) => (e) => set(key)(e.target.value);
  const service = (i, key) => (e) => set('services')(form.services.map((s, n) => (n === i ? { ...s, [key]: e.target.value } : s)));
  // Tant que l'admin n'a rien enregistré, on part des marques du catalogue
  const brands = form?.brands ?? [...new Set(products.map((p) => p.brand).filter(Boolean))].map((name) => ({ name, active: true }));
  const brand = (i, patch) => set('brands')(brands.map((b, n) => (n === i ? { ...b, ...patch } : b)));

  function addBrand() {
    const name = newBrand.trim();
    if (!name) return;
    set('brands')([...brands, { name, active: true }]);
    setNewBrand('');
  }

  function submit(e) {
    e.preventDefault();
    save.run(() => api.put('/admin/home', { ...form, spotlight_product_id: form.spotlight_product_id || null }), (res) => setForm(res.home));
  }

  function restore() {
    if (!window.confirm("Rétablir l'accueil d'origine ?")) return;
    reset.run(() => api.delete('/admin/home'), (res) => setForm(res.home));
  }

  return (
    <>
      <PageHead title="Accueil">
        <Button variant="ghost" onClick={restore} loading={reset.busy}>Rétablir l&apos;origine</Button>
      </PageHead>
      <FormError message={reset.error} success={reset.success} />
      {!form && !reset.error && <p className="loading-line">Chargement…</p>}

      {form && (
        <form className={styles.form} onSubmit={submit} noValidate>
          <section className="panel">
            <h3>Services</h3>
            <Show id="services_visible" checked={form.services_visible} onChange={set('services_visible')} />
            {form.services.map((s, i) => (
              <div className="row2" key={i}>
                <Field id={`service-title-${i}`} label={`Titre ${i + 1}`} value={s.title} maxLength={60} onChange={service(i, 'title')} error={errors[`services.${i}.title`]} />
                <Field id={`service-text-${i}`} label="Texte" value={s.text} maxLength={100} onChange={service(i, 'text')} error={errors[`services.${i}.text`]} />
              </div>
            ))}
          </section>

          <section className="panel">
            <h3>Produit mis en avant</h3>
            <Show id="spotlight_visible" checked={form.spotlight_visible} onChange={set('spotlight_visible')} />
            <Field id="spotlight_label" label="Étiquette" value={form.spotlight_label} maxLength={80} onChange={input('spotlight_label')} error={errors.spotlight_label} />
            <Field id="spotlight_product_id" label="Produit" error={errors.spotlight_product_id}>
              <select id="spotlight_product_id" value={form.spotlight_product_id || ''} onChange={(e) => set('spotlight_product_id')(Number(e.target.value) || null)}>
                <option value="">Automatique : le mieux noté</option>
                {products.map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}
              </select>
            </Field>
            <Field id="spotlight_color" label="Couleur de fond" error={errors.spotlight_color}>
              <span className="theme-color">
                <input id="spotlight_color" type="color" value={form.spotlight_color} onChange={input('spotlight_color')} />
                <code>{form.spotlight_color}</code>
              </span>
            </Field>
          </section>

          <section className="panel">
            <h3>Avis clients</h3>
            <Show id="reviews_visible" checked={form.reviews_visible} onChange={set('reviews_visible')} />
            <Field id="reviews_title" label="Titre de la section" value={form.reviews_title} maxLength={80} onChange={input('reviews_title')} error={errors.reviews_title} />
          </section>

          <section className="panel">
            <h3>Marques</h3>
            <Show id="brands_visible" checked={form.brands_visible} onChange={set('brands_visible')} />
            {brands.map((b, i) => (
              <div className={styles.brand} key={i}>
                <input aria-label={`Marque ${i + 1}`} value={b.name} maxLength={60} onChange={(e) => brand(i, { name: e.target.value })} />
                <label className="theme-check"><input type="checkbox" checked={b.active} onChange={(e) => brand(i, { active: e.target.checked })} /> Active</label>
                <Button type="button" variant="ghost" onClick={() => set('brands')(brands.filter((_, n) => n !== i))} aria-label={`Supprimer ${b.name}`}>Supprimer</Button>
              </div>
            ))}
            {errors.brands && <p className="error-text" role="alert">{errors.brands}</p>}
            {Object.keys(errors).some((k) => k.startsWith('brands.')) && <p className="error-text" role="alert">Chaque marque doit avoir un nom unique (60 caractères max).</p>}
            <div className={styles.brand}>
              <input aria-label="Nouvelle marque" placeholder="Nouvelle marque" value={newBrand} maxLength={60} onChange={(e) => setNewBrand(e.target.value)} onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addBrand(); } }} />
              <Button type="button" variant="ghost" onClick={addBrand}>Ajouter</Button>
            </div>
          </section>

          <FormError message={save.error} success={save.success} />
          <Button type="submit" loading={save.busy}>Enregistrer</Button>
        </form>
      )}
    </>
  );
}
