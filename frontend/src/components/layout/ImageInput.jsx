'use client';
import { useEffect, useMemo } from 'react';

const IMAGE_TYPES = 'image/jpeg,image/png,image/webp,image/gif';

/**
 * Zone d'envoi d'image avec aperçu (le vrai contrôle du fichier est fait par le service).
 * `rules` et `accept` : à préciser quand les limites diffèrent (ex. le logo : 2 Mo, sans GIF).
 */
export default function ImageInput({ file, onChange, current, label = 'Image', rules = 'JPG, PNG, WEBP · 3 Mo max', accept = IMAGE_TYPES }) {
  const preview = useMemo(() => (file ? URL.createObjectURL(file) : null), [file]);
  useEffect(() => () => preview && URL.revokeObjectURL(preview), [preview]);

  const shown = preview || current;
  return (
    <div className="field">
      <label>{label} <small>({rules}{current ? ' · vide = image actuelle' : ''})</small></label>
      <label className="drop">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        {shown ? <img src={shown} alt="Aperçu" /> : <span>Cliquer pour choisir une image</span>}
        <input type="file" accept={accept} hidden onChange={(e) => onChange(e.target.files?.[0] || null)} />
      </label>
    </div>
  );
}
