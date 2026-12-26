import React from 'react';
import { FlatList, Pressable, Text, View } from 'react-native';
import { useAuth } from '../auth';
import { Button, s } from '../ui';
import { C } from '../theme';

export default function Venues() {
  const { me, pickVenue, signOut } = useAuth();
  const venues = me?.venues || [];
  return (
    <View style={{ flex: 1, backgroundColor: C.bg }}>
      <FlatList
        data={venues}
        keyExtractor={(v) => v.slug}
        contentContainerStyle={{ padding: 20, paddingTop: 70, gap: 10 }}
        ListHeaderComponent={
          <View style={{ marginBottom: 14 }}>
            <Text style={s.h1}>Choose a business</Text>
            <Text style={[s.muted, { marginTop: 6 }]}>Hi {me?.user.name?.split(' ')[0]}. Which one are you working at?</Text>
          </View>
        }
        ListEmptyComponent={<Text style={s.muted}>You aren’t part of any business yet. Ask the owner to add you on booksuite.net.</Text>}
        renderItem={({ item }) => (
          <Pressable onPress={() => pickVenue(item)} style={({ pressed }) => [{ backgroundColor: '#fff', borderRadius: 14, borderWidth: 1, borderColor: C.line, padding: 16, flexDirection: 'row', alignItems: 'center', opacity: pressed ? 0.8 : 1 }]}>
            <View style={{ width: 40, height: 40, borderRadius: 10, backgroundColor: item.colour, alignItems: 'center', justifyContent: 'center', marginRight: 14 }}>
              <Text style={{ color: item.ink, fontWeight: '800', fontSize: 18 }}>{item.name.slice(0, 1)}</Text>
            </View>
            <View style={{ flex: 1 }}>
              <Text style={{ fontSize: 17, fontWeight: '700', color: C.ink }}>{item.name}</Text>
              <Text style={s.muted}>{item.locked ? 'Paused: no plan chosen' : item.role[0].toUpperCase() + item.role.slice(1)}</Text>
            </View>
            <Text style={{ fontSize: 22, color: C.muted }}>›</Text>
          </Pressable>
        )}
        ListFooterComponent={<Button title="Log out" kind="outline" onPress={signOut} style={{ marginTop: 20 }} />}
      />
    </View>
  );
}
