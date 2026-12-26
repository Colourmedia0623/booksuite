import React, { useCallback, useState } from 'react';
import { Alert, Linking, ScrollView, Text, View } from 'react-native';
import { useFocusEffect, useNavigation, useRoute } from '@react-navigation/native';
import { api } from '../api';
import { useAuth } from '../auth';
import { Button, Card, Message, Pill, s } from '../ui';
import { C, statusColour } from '../theme';

// What staff can do next, for each status.
const NEXT: Record<string, [string, string, 'primary' | 'outline' | 'danger'][]> = {
  awaiting_payment: [['confirmed', 'Confirm without deposit', 'outline'], ['cancelled', 'Cancel', 'danger']],
  pending: [['confirmed', 'Confirm', 'primary'], ['cancelled', 'Decline', 'danger']],
  confirmed: [['arrived', 'Arrived', 'primary'], ['seated', 'Seated', 'outline'], ['no_show', 'No-show', 'outline'], ['cancelled', 'Cancel', 'danger']],
  arrived: [['seated', 'Seated', 'primary'], ['confirmed', 'Not arrived yet', 'outline']],
  seated: [['completed', 'Finished', 'primary'], ['arrived', 'Back to arrived', 'outline']],
  completed: [['seated', 'Still seated', 'outline']],
  cancelled: [['confirmed', 'Reinstate', 'outline']],
  no_show: [['arrived', 'They’re here after all', 'outline']],
};

export default function Booking() {
  const { venue } = useAuth();
  const nav = useNavigation<any>();
  const id = (useRoute().params as any).id;
  const [b, setB] = useState<any>(null);
  const [err, setErr] = useState('');
  const [busy, setBusy] = useState('');

  const load = useCallback(() => {
    api(`/venues/${venue!.slug}/bookings/${id}`).then(setB).catch((e) => setErr(e.message));
  }, [id]);
  useFocusEffect(load);

  const setStatus = (status: string, label: string) => {
    const go = async () => {
      setBusy(status);
      setErr('');
      try {
        await api(`/venues/${venue!.slug}/bookings/${id}/status`, { method: 'POST', body: { status } });
        load();
      } catch (e: any) {
        setErr(e.message);
      } finally {
        setBusy('');
      }
    };
    if (status === 'cancelled' || status === 'no_show') {
      Alert.alert(label + '?', status === 'cancelled' ? `This cancels ${b.name}’s booking. Any deposit is refunded by your cancellation settings.` : `Mark ${b.name} as a no-show?`, [
        { text: 'Keep it', style: 'cancel' },
        { text: label, style: 'destructive', onPress: go },
      ]);
    } else go();
  };

  if (!b) return <View style={{ flex: 1, backgroundColor: C.bg, padding: 20 }}><Message text={err} /></View>;

  const row = (k: string, v?: string | null, onPress?: () => void) =>
    v ? (
      <View style={{ flexDirection: 'row', paddingVertical: 9, borderBottomWidth: 1, borderBottomColor: C.line }}>
        <Text style={[s.muted, { width: 110 }]}>{k}</Text>
        <Text onPress={onPress} style={{ flex: 1, fontSize: 15, color: onPress ? C.brand : C.ink, fontWeight: onPress ? '700' : '400' }}>{v}</Text>
      </View>
    ) : null;

  return (
    <ScrollView style={{ flex: 1, backgroundColor: C.bg }} contentContainerStyle={{ padding: 16, paddingBottom: 40 }}>
      <Card>
        <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start' }}>
          <View style={{ flex: 1, paddingRight: 10 }}>
            <Text style={s.h1}>{b.name}</Text>
            <Text style={[s.muted, { marginTop: 4, fontSize: 16 }]}>{b.who} · {b.dateLabel} · {b.start}–{b.end}</Text>
          </View>
          <Pill text={b.statusLabel} colour={statusColour[b.status] || C.muted} />
        </View>
        {!!b.allergies && <Text style={{ color: C.red, fontWeight: '700', marginTop: 12 }}>Allergies: {b.allergies}</Text>}
        <View style={{ marginTop: 10 }}>
          {row('Table', b.table || 'No table yet')}
          {row('Phone', b.phone, () => Linking.openURL('tel:' + b.phone))}
          {row('Email', b.email, () => Linking.openURL('mailto:' + b.email))}
          {row('Booked via', b.source)}
          {row('Deposit', b.deposit)}
          {row('Visits', b.visits > 1 ? `${b.visits} visits` : 'First visit')}
          {row('Tags', b.tags?.length ? b.tags.join(', ') : null)}
          {row('Guest’s notes', b.notes)}
          {row('Staff notes', b.staffNotes)}
          {row('Confirmed', b.guestConfirmed ? 'The guest confirmed they’re coming' : null)}
        </View>
      </Card>
      <Message text={err} />
      <View style={{ gap: 10, marginTop: 14 }}>
        {(NEXT[b.status] || []).map(([st, label, kind]) => (
          <Button key={st} title={label} kind={kind} busy={busy === st} onPress={() => setStatus(st, label)} style={kind === 'outline' ? { backgroundColor: '#fff' } : undefined} />
        ))}
        <Button title="Edit or move on the website" kind="plain" onPress={() => nav.navigate('Web', { to: `/app/${venue!.slug}/diary?day=${b.date}`, title: 'Diary' })} />
      </View>
    </ScrollView>
  );
}
