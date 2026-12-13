'use client';
import { useEffect, useState } from 'react';
import PageHead from '@/components/layout/PageHead';
import FormError from '@/components/ui/FormError';
import { api, errorMessage } from '@/lib/api';
import { dateTime } from '@/lib/format';

export default function AdminReportsPage() {
  const [rows, setRows] = useState(null);
  const [loadError, setLoadError] = useState('');

  useEffect(() => {
    api.get('/admin/reports').then(({ data }) => { setRows(data); setLoadError(''); }).catch((e) => setLoadError(errorMessage(e)));
  }, []);

  return (
    <>
      <PageHead title="Reports" note={rows ? `${rows.length} report${rows.length > 1 ? 's' : ''}` : ''} />
      <FormError message={loadError} />
      <div className="panel tablewrap">
        <table className="tbl">
          <thead><tr><th>Date</th><th>Client</th><th>Sujet</th><th>Message</th></tr></thead>
          <tbody>
            {!rows && <tr><td colSpan={4} className="empty-row">Chargement…</td></tr>}
            {rows?.length === 0 && <tr><td colSpan={4} className="empty-row">Aucun report pour le moment.</td></tr>}
            {rows?.map((r) => (
              <tr key={r.id}>
                <td style={{ whiteSpace: 'nowrap' }}>{dateTime(r.date)}</td>
                <td>{r.author}{r.email && <small>{r.email}</small>}</td>
                <td><strong>{r.subject}</strong></td>
                <td className="report-msg">{r.message}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </>
  );
}
