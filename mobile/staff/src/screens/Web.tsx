import React, { useEffect, useState } from 'react';
import { ActivityIndicator, Linking, View } from 'react-native';
import { WebView } from 'react-native-webview';
import { useNavigation, useRoute } from '@react-navigation/native';
import { api } from '../api';
import { Message } from '../ui';
import { C } from '../theme';

const OURS = /^https:\/\/(booksuite\.net|booksuite\.co\.uk|js\.stripe\.com|[a-z0-9-]+\.stripe\.com)(\/|$)/;

export default function Web() {
  const nav = useNavigation<any>();
  const { to, title } = useRoute().params as any;
  const [url, setUrl] = useState<string | null>(null);
  const [err, setErr] = useState('');

  useEffect(() => {
    nav.setOptions({ title: title || 'BookSuite' });
    api('/web-link', { method: 'POST', body: { to } })
      .then((r) => setUrl(r.url))
      .catch((e) => setErr(e.message));
  }, [to]);

  if (err) return <View style={{ flex: 1, padding: 20, backgroundColor: C.bg }}><Message text={err} /></View>;
  if (!url) return <View style={{ flex: 1, justifyContent: 'center', backgroundColor: C.bg }}><ActivityIndicator color={C.brand} /></View>;
  return (
    <WebView
      source={{ uri: url }}
      sharedCookiesEnabled
      startInLoadingState
      renderLoading={() => <View style={{ position: 'absolute', inset: 0, justifyContent: 'center' }}><ActivityIndicator color={C.brand} /></View>}
      onShouldStartLoadWithRequest={(req) => {
        // Other websites, phone numbers and emails open outside the app.
        if (OURS.test(req.url) || req.url === 'about:blank') return true;
        Linking.openURL(req.url).catch(() => {});
        return false;
      }}
      setSupportMultipleWindows={false}
    />
  );
}
