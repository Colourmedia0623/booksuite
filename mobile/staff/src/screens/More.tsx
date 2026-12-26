import React from 'react';
import { Pressable, ScrollView, Text, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import { useAuth } from '../auth';
import { Button, s } from '../ui';
import { C } from '../theme';

// Everything the app doesn't do itself opens the full BookSuite website, already signed in.
const PAGES: [string, string, string | null][] = [
  ['Diary and timeline', 'diary', 'catering'],
  ['Live floor plan', 'floor', 'catering'],
  ['Guests', 'guests', 'catering'],
  ['Waitlist', 'waitlist', 'catering'],
  ['Rooms and stays', 'stays', 'accommodation'],
  ['Holiday lets', 'lets', 'lets'],
  ['Spa', 'spa?area=spa', 'spa'],
  ['Golf', 'spa?area=golf', 'golf'],
  ['Facilities', 'spa?area=facilities', 'facilities'],
  ['Activities', 'spa?area=activities', 'activities'],
  ['Functions and conferences', 'functions', 'conferencing'],
  ['Weddings', 'functions', 'weddings'],
  ['Shop orders', 'shop-orders', 'shop'],
  ['Members', 'members', 'memberships'],
  ['Loyalty', 'loyalty', 'loyalty'],
  ['Till', 'till', 'catering'],
  ['Reports', 'reports', null],
  ['Settings', 'settings', null],
];

export default function More() {
  const { venue, me, pickVenue, signOut } = useAuth();
  const nav = useNavigation<any>();
  const open = (title: string, path: string) => nav.navigate('Web', { title, to: `/app/${venue!.slug}/${path}` });
  const pages = PAGES.filter(([, , mod]) => !mod || venue?.modules.includes(mod));
  return (
    <ScrollView style={{ flex: 1, backgroundColor: C.bg }} contentContainerStyle={{ padding: 16, paddingBottom: 40 }}>
      <Text style={[s.muted, { marginBottom: 10 }]}>Opens BookSuite in full, without logging in again.</Text>
      <View style={{ backgroundColor: '#fff', borderRadius: 14, borderWidth: 1, borderColor: C.line }}>
        {pages.map(([title, path], i) => (
          <Pressable key={title} onPress={() => open(title, path)} style={({ pressed }) => ({ flexDirection: 'row', justifyContent: 'space-between', padding: 15, borderTopWidth: i ? 1 : 0, borderTopColor: C.line, opacity: pressed ? 0.7 : 1 })}>
            <Text style={{ fontSize: 16, color: C.ink }}>{title}</Text>
            <Text style={{ color: C.muted, fontSize: 18 }}>›</Text>
          </Pressable>
        ))}
      </View>
      <Text style={[s.muted, { marginTop: 24, marginBottom: 8 }]}>Signed in as {me?.user.email}</Text>
      {(me?.venues.length || 0) > 1 && <Button title="Switch business" kind="outline" onPress={() => pickVenue(null)} style={{ backgroundColor: '#fff', marginBottom: 10 }} />}
      <Button title="Log out" kind="outline" onPress={signOut} style={{ backgroundColor: '#fff' }} />
    </ScrollView>
  );
}
