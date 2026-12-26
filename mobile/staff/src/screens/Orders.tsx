import React, { useCallback, useState } from 'react';
import { FlatList, RefreshControl, Text, View } from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import { api } from '../api';
import { useAuth } from '../auth';
import { Button, Card, Message, Pill, s } from '../ui';
import { C, statusColour } from '../theme';

type O = { id: number; number: string; where: string; name: string; phone: string; status: string; paid: boolean; total: string; notes: string | null; placed: number; items: { qty: number; name: string; options: any; notes: string | null }[] };
const LABEL: Record<string, string> = { new: 'New', preparing: 'Being prepared', ready: 'Ready', done: 'Done', cancelled: 'Cancelled' };
const NEXT: Record<string, [string, string]> = { new: ['preparing', 'Start preparing'], preparing: ['ready', 'Mark ready'], ready: ['done', 'Done'] };

export default function Orders() {
  const { venue } = useAuth();
  const [orders, setOrders] = useState<O[]>([]);
  const [err, setErr] = useState('');
  const [busy, setBusy] = useState<number | null>(null);
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    try {
      const r = await api(`/venues/${venue!.slug}/orders`);
      setOrders(r.orders);
      setErr('');
    } catch (e: any) {
      setErr(e.message);
    }
  }, [venue]);

  useFocusEffect(useCallback(() => {
    load();
    const t = setInterval(load, 15000);
    return () => clearInterval(t);
  }, [load]));

  const set = async (o: O, status: string, paid?: boolean) => {
    setBusy(o.id);
    try {
      await api(`/venues/${venue!.slug}/orders/${o.id}/status`, { method: 'POST', body: { status, paid } });
      await load();
    } catch (e: any) {
      setErr(e.message);
    } finally {
      setBusy(null);
    }
  };

  const open = orders.filter((o) => ['new', 'preparing', 'ready'].includes(o.status));
  const optText = (opts: any) => (Array.isArray(opts) ? opts.map((x: any) => (typeof x === 'string' ? x : x?.name || x?.label)).filter(Boolean).join(', ') : '');

  return (
    <FlatList
      style={{ flex: 1, backgroundColor: C.bg }}
      data={open}
      keyExtractor={(o) => String(o.id)}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={async () => { setRefreshing(true); await load(); setRefreshing(false); }} />}
      contentContainerStyle={{ padding: 16, gap: 12, paddingBottom: 40 }}
      ListHeaderComponent={<Message text={err} />}
      ListEmptyComponent={<Text style={[s.muted, { textAlign: 'center', marginTop: 40 }]}>No open orders. New ones appear here by themselves.</Text>}
      renderItem={({ item: o }) => (
        <Card style={{ borderLeftWidth: 5, borderLeftColor: statusColour[o.status] || C.muted }}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start' }}>
            <View style={{ flex: 1, paddingRight: 8 }}>
              <Text style={s.h2}>#{o.number} · {o.name}</Text>
              <Text style={s.muted}>{o.where}</Text>
            </View>
            <Pill text={LABEL[o.status] || o.status} colour={statusColour[o.status] || C.muted} />
          </View>
          <View style={{ marginVertical: 10 }}>
            {o.items.map((i, n) => (
              <Text key={n} style={{ fontSize: 15, color: C.ink, marginBottom: 3 }}>
                <Text style={{ fontWeight: '800' }}>{i.qty}× </Text>{i.name}
                {optText(i.options) ? <Text style={s.muted}> ({optText(i.options)})</Text> : null}
                {i.notes ? <Text style={{ color: C.red }}> “{i.notes}”</Text> : null}
              </Text>
            ))}
            {!!o.notes && <Text style={{ color: C.red, marginTop: 4 }}>Note: {o.notes}</Text>}
          </View>
          <Text style={[s.muted, { marginBottom: 10 }]}>{o.total} · {o.paid ? 'Paid' : 'Not paid yet'}</Text>
          <View style={{ flexDirection: 'row', gap: 8 }}>
            {NEXT[o.status] && <Button title={NEXT[o.status][1]} busy={busy === o.id} onPress={() => set(o, NEXT[o.status][0])} style={{ flex: 1 }} />}
            {!o.paid && <Button title="Paid" kind="outline" onPress={() => set(o, o.status, true)} style={{ backgroundColor: '#fff' }} />}
          </View>
        </Card>
      )}
    />
  );
}
