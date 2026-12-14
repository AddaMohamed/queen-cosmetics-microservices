'use client';
import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { createContext, useContext, useEffect, useLayoutEffect, useRef, useState } from 'react';
import RequireRole from '@/components/layout/RequireRole';
import { api } from '@/lib/api';
import { logout } from '@/lib/auth';
import { toast } from '@/store/toastStore';

const NAV = [
  ['/', 'Accueil'],
  ['/profile', 'Mon compte'],
  ['/profile/orders', 'Mes commandes'],
  ['/profile/favorites', 'Mes favoris'],
  ['/profile/report', 'Signaler'],
];

const SERVICES = [
  ['whatsapp', 'WhatsApp', (v) => v],
  ['facebook', 'Facebook', (v) => v],
  ['instagram', 'Instagram', (v) => v],
  ['twitter', 'Twitter', (v) => v],
  ['gmail', 'Gmail', (v) => `mailto:${v}`],
];

export const LeaveContext = createContext(() => {});

export default function ProfileShell({ children, logo }) {
  // Next garde la page quittée dans le DOM (masquée) : sans ce marqueur, le CSS :has(.pf-shell) cacherait encore la navbar
  const shellRef = useRef(null);
  const [leaving, setLeaving] = useState(false);
  useLayoutEffect(() => {
    const shell = shellRef.current;
    shell.classList.remove('pf-left');
    return () => {
      shell.classList.add('pf-left');
      setLeaving(false);
    };
  }, []);

  // Déconnexion volontaire : RequireRole ne doit pas rediriger vers /login en voyant la session disparaître
  return (
    <div className="pf-shell" ref={shellRef}>
      <LeaveContext.Provider value={() => setLeaving(true)}>
        {!leaving && (
          <RequireRole roles={['client']}>
            <Shell logo={logo}>{children}</Shell>
          </RequireRole>
        )}
      </LeaveContext.Provider>
    </div>
  );
}

function Shell({ children, logo }) {
  const pathname = usePathname();
  const router = useRouter();
  const leave = useContext(LeaveContext);
  const [links, setLinks] = useState({});
  const [unread, setUnread] = useState(0);

  useEffect(() => {
    api.get('/service-links').then(({ data }) => setLinks(data)).catch(() => {});
  }, []);

  useEffect(() => {
    if (pathname === '/profile/orders') return;
    api.get('/notifications/count').then(({ data }) => setUnread(data.count)).catch(() => {});
  }, [pathname]);

  async function onLogout() {
    leave();
    await logout();
    toast.success('Vous êtes déconnecté.');
    router.push('/');
  }

  return (
    <>
      <header className="pf-top">
        <div className="pf-top-row">
          <Link href="/" className="pf-logo" aria-label="Retour à l'accueil">
            {logo}
          </Link>
          <button type="button" className="pf-logout" onClick={onLogout}>
            Déconnexion
          </button>
        </div>
        <nav className="pf-nav" aria-label="Mon compte">
          {NAV.map(([href, label]) => (
            <Link key={href} href={href} className={pathname === href ? 'active' : ''} aria-current={pathname === href ? 'page' : undefined}>
              <span>{label}</span>
              {href === '/profile/orders' && pathname !== href && unread > 0 && <b className="badge">{unread}</b>}
            </Link>
          ))}
        </nav>
      </header>

      <section className="pf-main">{children}</section>

      <footer className="pf-service">
        <strong>Service client</strong>
        {SERVICES.map(([key, label, href]) => (links[key]
          ? <a key={key} href={href(links[key])} target="_blank" rel="noopener noreferrer"><span>{label}</span></a>
          : <span key={key} className="pf-off" aria-disabled="true" title="Bientôt disponible"><span>{label}</span></span>
        ))}
      </footer>
    </>
  );
}
