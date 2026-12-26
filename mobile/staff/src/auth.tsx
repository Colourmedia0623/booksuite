import React, { createContext, useContext, useEffect, useState } from 'react';
import * as SecureStore from 'expo-secure-store';
import { api, loadToken, saveToken, whenSignedOut, Me, Venue } from './api';

type Ctx = {
  ready: boolean;
  me: Me | null;
  venue: Venue | null;
  signIn: (token: string, me: Me) => Promise<void>;
  signOut: () => Promise<void>;
  pickVenue: (v: Venue | null) => Promise<void>;
  refreshMe: () => Promise<void>;
};

const AuthCtx = createContext<Ctx>({} as Ctx);
export const useAuth = () => useContext(AuthCtx);
const VENUE_KEY = 'booksuite.venue';

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [ready, setReady] = useState(false);
  const [me, setMe] = useState<Me | null>(null);
  const [venue, setVenue] = useState<Venue | null>(null);

  const choose = async (m: Me) => {
    const saved = await SecureStore.getItemAsync(VENUE_KEY);
    const v = m.venues.find((x) => x.slug === saved) || (m.venues.length === 1 ? m.venues[0] : null);
    setVenue(v || null);
  };

  useEffect(() => {
    whenSignedOut(() => {
      setMe(null);
      setVenue(null);
    });
    (async () => {
      if (await loadToken()) {
        try {
          const m = await api<Me>('/me');
          setMe(m);
          await choose(m);
        } catch {}
      }
      setReady(true);
    })();
  }, []);

  const value: Ctx = {
    ready,
    me,
    venue,
    signIn: async (token, m) => {
      await saveToken(token);
      setMe(m);
      await choose(m);
    },
    signOut: async () => {
      try {
        await api('/logout', { method: 'POST' });
      } catch {}
      await saveToken(null);
      setMe(null);
      setVenue(null);
    },
    pickVenue: async (v) => {
      if (v) await SecureStore.setItemAsync(VENUE_KEY, v.slug);
      else await SecureStore.deleteItemAsync(VENUE_KEY);
      setVenue(v);
    },
    refreshMe: async () => {
      const m = await api<Me>('/me');
      setMe(m);
      if (venue) setVenue(m.venues.find((x) => x.slug === venue.slug) || null);
    },
  };
  return <AuthCtx.Provider value={value}>{children}</AuthCtx.Provider>;
}
