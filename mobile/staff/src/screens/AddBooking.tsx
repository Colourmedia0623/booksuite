import React, { useEffect, useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, ScrollView, Switch, Text, View } from 'react-native';
import { useNavigation, useRoute } from '@react-navigation/native';
import { api } from '../api';
import { useAuth } from '../auth';
import { Button, Field, Message, s } from '../ui';
import { C } from '../theme';

const ymd = (d: Date) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');

export default function AddBooking() {
  const { venue } = useAuth();
  const nav = useNavigation<any>();
  const p = (useRoute().params || {}) as any;
  const walkin = !!p.walkin;
  const [date, setDate] = useState<string>(p.date || ymd(new Date()));
  const [party, setParty] = useState(2);
  const [time, setTime] = useState('');
  const [slots, setSlots] = useState<{ time: string; ok: boolean }[]>([]);
  const [slotMsg, setSlotMsg] = useState('');
  const [tables, setTables] = useState<{ id: number; name: string; seats: string }[]>([]);
  const [table, setTable] = useState<number | null>(null);
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [email, setEmail] = useState('');
  const [notes, setNotes] = useState('');
  const [sendEmail, setSendEmail] = useState(true);
  const [busy, setBusy] = useState(false);
  const [err, setErr] = useState('');

  useEffect(() => {
    nav.setOptions({ title: walkin ? 'Walk-in' : 'New booking' });
    api(`/venues/${venue!.slug}/tables`).then((t) => setTables(t.tables)).catch(() => {});
  }, []);

  useEffect(() => {
    if (walkin) return;
    setTime('');
    api(`/venues/${venue!.slug}/availability?date=${date}&party=${party}`)
      .then((r) => {
        setSlots(r.slots || []);
        setSlotMsg(r.message || '');
      })
      .catch((e) => setSlotMsg(e.message));
  }, [date, party]);

  const shift = (n: number) => {
    const [y, m, d] = date.split('-').map(Number);
    const nd = new Date(y, m - 1, d + n);
    if (ymd(nd) >= ymd(new Date())) setDate(ymd(nd));
  };

  const save = async () => {
    setErr('');
    setBusy(true);
    try {
      await api(`/venues/${venue!.slug}/bookings`, {
        method: 'POST',
        body: walkin
          ? { source: 'walkin', date: ymd(new Date()), party, name: name || undefined, table_id: table ? String(table) : undefined, notes: notes || undefined }
          : { source: 'phone', date, time, party, name, phone: phone || undefined, email: email || undefined, notes: notes || undefined, table_id: table ? String(table) : undefined, send_email: sendEmail && !!email },
      });
      nav.goBack();
    } catch (e: any) {
      setErr(e.message);
    } finally {
      setBusy(false);
    }
  };

  const chip = (label: string, on: boolean, onPress: () => void, dim = false) => (
    <Pressable key={label} onPress={onPress} style={{ paddingHorizontal: 14, paddingVertical: 10, borderRadius: 10, borderWidth: 1, borderColor: on ? C.brand : C.line, backgroundColor: on ? C.brand : '#fff', opacity: dim ? 0.45 : 1 }}>
      <Text style={{ color: on ? '#fff' : C.ink, fontWeight: '700' }}>{label}</Text>
    </Pressable>
  );
  const dateLabel = new Date(date + 'T12:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' });

  return (
    <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1, backgroundColor: C.bg }}>
      <ScrollView contentContainerStyle={{ padding: 16, paddingBottom: 40 }} keyboardShouldPersistTaps="handled">
        <Text style={s.label}>Party size</Text>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 16, marginBottom: 16 }}>
          <Button title="−" kind="outline" onPress={() => setParty(Math.max(1, party - 1))} style={{ width: 56, backgroundColor: '#fff' }} />
          <Text style={{ fontSize: 24, fontWeight: '800', color: C.ink, minWidth: 40, textAlign: 'center' }}>{party}</Text>
          <Button title="+" kind="outline" onPress={() => setParty(Math.min(99, party + 1))} style={{ width: 56, backgroundColor: '#fff' }} />
        </View>
        {!walkin && (
          <>
            <Text style={s.label}>Date</Text>
            <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 16 }}>
              <Button title="‹" kind="outline" onPress={() => shift(-1)} style={{ width: 56, backgroundColor: '#fff' }} />
              <Text style={s.h2}>{dateLabel}</Text>
              <Button title="›" kind="outline" onPress={() => shift(1)} style={{ width: 56, backgroundColor: '#fff' }} />
            </View>
            <Text style={s.label}>Time</Text>
            {!!slotMsg && <Text style={[s.muted, { marginBottom: 8 }]}>{slotMsg}</Text>}
            <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: 16 }}>
              {slots.map((sl) => chip(sl.time, time === sl.time, () => setTime(sl.time), !sl.ok))}
            </View>
          </>
        )}
        {tables.length > 0 && (
          <>
            <Text style={s.label}>Table (optional)</Text>
            <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: 16 }}>
              {chip('Any', table === null, () => setTable(null))}
              {tables.map((t) => chip(t.name, table === t.id, () => setTable(t.id)))}
            </View>
          </>
        )}
        <Field label={walkin ? 'Name (optional)' : 'Name'} value={name} onChangeText={setName} autoCapitalize="words" />
        {!walkin && (
          <>
            <Field label="Phone" value={phone} onChangeText={setPhone} keyboardType="phone-pad" />
            <Field label="Email" value={email} onChangeText={setEmail} keyboardType="email-address" autoCapitalize="none" />
            {!!email && (
              <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 14 }}>
                <Text style={{ fontSize: 15, color: C.ink }}>Email the guest a confirmation</Text>
                <Switch value={sendEmail} onValueChange={setSendEmail} trackColor={{ true: C.brand }} />
              </View>
            )}
          </>
        )}
        <Field label="Notes" value={notes} onChangeText={setNotes} multiline />
        <Message text={err} />
        <Button title={walkin ? 'Seat walk-in' : 'Add booking'} onPress={save} busy={busy} disabled={!walkin && (!time || !name)} />
      </ScrollView>
    </KeyboardAvoidingView>
  );
}
