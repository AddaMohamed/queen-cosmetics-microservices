/**
 * Lecture de l'API Laravel depuis les Server Components (accueil, catalogue, fiche produit).
 * Pas de cache : prix, promos et stock doivent toujours être à jour.
 */
export const API_URL = (process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000').replace(/\/$/, '');

// Adresse utilisée par le SERVEUR Next.js : dans Docker, la Gateway est joignable à http://gateway:8000
// (localhost y désigne le conteneur du frontend). Le navigateur garde API_URL.
export const API_SERVER_URL = (process.env.API_INTERNAL_URL || API_URL).replace(/\/$/, '');

export async function apiGet(path) {
  const res = await fetch(`${API_SERVER_URL}/api${path}`, {
    headers: { Accept: 'application/json' },
    cache: 'no-store',
  });
  if (res.status === 404) return null;
  if (!res.ok) throw new Error(`API ${res.status} sur ${path}`);
  return res.json();
}
