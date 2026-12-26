import React, { useCallback, useEffect, useMemo, useState } from 'react';
import { FlatList, Pressable, RefreshControl, Text, View } from 'react-native';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { api } from '../api';
import { useAuth } from '../auth';
import { Button, Card, Message, Pill, s } from '../ui';
import { C, statusColour } from '../theme';

type B = { id: number; name: string; party: number; start: string; end: string; status: string; statusLabel: string; tables: number[]; notes: string | null; allergies: string | null; deposit: string | null; visits: number; source: string };

const ymd = (d: Date) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');

export default function Today() {
  const { venue } = useAuth();
  const nav = useNavigation<any>();
  const [day, setDay] = useState(new Date());
  const [list, setList] = useState<B[]>([]);
  const [summary, setSummary] = useState<any>(null);
  const [tables, setTables] = useState<Record<number, string>>({});
  const [busy, setBusy] = useState(false);
  const [err, setErr] = useState('');
  const tablesOn = venue?.modules.includes('catering');

  const load = useCallback(async () => {
    if (!venue) return;
    setErr('');
    try {
      const [sum, feed] = await Promise.all([
        api(`/venues/${venue.slug}/summary`),
        tablesOn ? api(`/venues/${venue.slug}/bookings?day=${ymd(day)}`) : Promise.resolve({ bookings: [] }),
      ]);
      setSummary(sum);
      setList(feed.bookings);
    } catch (e: any) {
      setErr(e.message);
    }
  }, [venue, day]);

  useEffect(() => {
    if (tablesOn && venue) api(`/venues/${venue.slug}/tables`).then((t) => setTables(Object.fromEntries(t.tables.map((x: any) => [x.id, x.name])))).catch(() => {});
  }, [venue]);

  useFocusEffect(useCallback(() => {
    load();
    const t = setInterval(load, 30000);
    return () => clearInterval(t);
  }, [load]));

  const refresh = async () => {
    setBusy(true);
    await load();
    setBusy(false);
  };

  const move = (n: number) => setDay(new Date(day.getFullYear(), day.getMonth(), day.getDate() + n));
  const isToday = ymd(day) === ymd(new Date());
  const dayLabel = day.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });
  const live = useMemo(() => list.filter((b) => !['cancelled', 'no_show', 'expired'].includes(b.status)), [list]);
  const covers = live.reduce((n, b) => n + b.party, 0);

  return (
    <View style={{ flex: 1, backgroundColor: C.bg }}>
      <FlatList
        data={list}
        keyExtractor={(b) => String(b.id)}
        refreshControl={<RefreshControl refreshing={busy} onRefresh={refresh} />}
        contentContainerStyle={{ padding: 16, paddingBottom: 120, gap: 10 }}
        ListHeaderComponent={
          <View style={{ marginBottom: 6 }}>
            <Message text={err} />
            {summary?.orders != null && (
              <Pressable onPress={() => nav.navigate('Orders')}>
                <Card style={{ marginBottom: 12, flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' }}>
                  <Text style={{ fontSize: 16, fontWeight: '700', color: C.ink }}>{summary.orders} open order{summary.orders === 1 ? '' : 's'}</Text>
                  <Text style={{ color: C.brand, fontWeight: '700' }}>Orders ›</Text>
                </Card>
              </Pressable>
            )}
            {tablesOn ? (
              <>
                <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 10 }}>
                  <Pressable onPress={() => move(-1)} hitSlop={12}><Text style={{ fontSize: 26, color: C.brand, paddingHorizontal: 8 }}>‹</Text></Pressable>
                  <Pressable onPress={() => setDay(new Date())} style={{ alignItems: 'center' }}>
                    <Text style={s.h2}>{isToday ? 'Today' : dayLabel}</Text>
                    {isToday && <Text style={s.muted}>{dayLabel}</Text>}
                  </Pressable>
                  <Pressable onPress={() => move(1)} hitSlop={12}><Text style={{ fontSize: 26, color: C.brand, paddingHorizontal: 8 }}>›</Text></Pressable>
                </View>
                <View style={{ flexDirection: 'row', gap: 10, marginBottom: 6 }}>
                  {[['Bookings', live.length], ['Covers', covers], ['To confirm', list.filter((b) => b.status === 'pending').length]].map(([k, v]) => (
                    <Card key={k as string} style={{ flex: 1, padding: 12 }}>
                      <Text style={{ fontSize: 22, fontWeight: '800', color: C.ink }}>{v as number}</Text>
                      <Text style={s.muted}>{k as string}</Text>
                    </Card>
                  ))}
                </View>
              </>
            ) : (
              <Card><Text style={s.muted}>Table bookings aren’t switched on for {venue?.name}. Use More to open the rest of BookSuite.</Text></Card>
            )}
          </View>
        }
        ListEmptyComponent={tablesOn ? <Text style={[s.muted, { textAlign: 'center', marginTop: 30 }]}>No bookings {isToday ? 'today' : 'on this day'} yet.</Text> : undefined}
        renderItem={({ item: b }) => (
          <Pressable onPress={() => nav.navigate('Booking', { id: b.id })} style={({ pressed }) => ({ opacity: pressed ? 0.85 : 1 })}>
            <Card style={{ flexDirection: 'row', borderLeftWidth: 5, borderLeftColor: statusColour[b.status] || C.muted }}>
              <View style={{ width: 62 }}>
                <Text style={{ fontSize: 18, fontWeight: '800', color: C.ink }}>{b.start}</Text>
                <Text style={s.muted}>{b.party} {b.party === 1 ? 'guest' : 'guests'}</Text>
              </View>
              <View style={{ flex: 1 }}>
                <Text style={{ fontSize: 16, fontWeight: '700', color: C.ink }} numberOfLines={1}>{b.name}</Text>
                <Text style={s.muted} numberOfLines={1}>
                  {b.tables.length ? b.tables.map((id) => tables[id] || '?').join(' + ') : 'No table'}
                  {b.visits > 1 ? ` · ${b.visits} visits` : ''}
                  {b.deposit ? ` · Deposit ${b.deposit}` : ''}
                </Text>
                {!!b.allergies && <Text style={{ color: C.red, fontSize: 13, marginTop: 2 }} numberOfLines={1}>Allergies: {b.allergies}</Text>}
                {!!b.notes && <Text style={[s.muted, { fontSize: 13, marginTop: 2 }]} numberOfLines={1}>“{b.notes}”</Text>}
              </View>
              <Pill text={b.statusLabel} colour={statusColour[b.status] || C.muted} />
            </Card>
          </Pressable>
        )}
      />
      {tablesOn && (
        <View style={{ position: 'absolute', left: 16, right: 16, bottom: 16, flexDirection: 'row', gap: 10 }}>
          <Button title="+ Booking" onPress={() => nav.navigate('AddBooking', { date: ymd(day) })} style={{ flex: 1 }} />
          <Button title="+ Walk-in" kind="outline" onPress={() => nav.navigate('AddBooking', { walkin: true })} style={{ flex: 1, backgroundColor: '#fff' }} />
        </View>
      )}
    </View>
  );
}
