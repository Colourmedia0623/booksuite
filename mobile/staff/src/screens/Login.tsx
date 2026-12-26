import React, { useState } from 'react';
import { KeyboardAvoidingView, Platform, ScrollView, Text, View, Linking } from 'react-native';
import * as Device from 'expo-device';
import { api, Me } from '../api';
import { useAuth } from '../auth';
import { Button, Field, Message, s } from '../ui';
import { C } from '../theme';

export default function Login() {
  const { signIn } = useAuth();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [code, setCode] = useState('');
  const [needCode, setNeedCode] = useState(false);
  const [busy, setBusy] = useState(false);
  const [err, setErr] = useState('');

  const go = async () => {
    setErr('');
    setBusy(true);
    try {
      const res = await api<Me & { token: string }>('/login', {
        method: 'POST',
        body: { email: email.trim(), password, code: code || undefined, device: Device.deviceName || Device.modelName || 'Phone', platform: Platform.OS === 'ios' ? 'ios' : 'android' },
      });
      await signIn(res.token, res);
    } catch (e: any) {
      if (e.data?.two_step) setNeedCode(true);
      setErr(e.message);
    } finally {
      setBusy(false);
    }
  };

  return (
    <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1, backgroundColor: C.bg }}>
      <ScrollView contentContainerStyle={{ padding: 24, paddingTop: 90 }} keyboardShouldPersistTaps="handled">
        <View style={{ width: 52, height: 52, borderRadius: 14, backgroundColor: C.brand, alignItems: 'center', justifyContent: 'center', marginBottom: 22 }}>
          <Text style={{ color: '#fff', fontSize: 26, fontWeight: '800' }}>B</Text>
        </View>
        <Text style={s.h1}>Welcome back</Text>
        <Text style={[s.muted, { marginTop: 6, marginBottom: 26 }]}>Log in to your BookSuite account.</Text>
        <Field label="Email" value={email} onChangeText={setEmail} autoCapitalize="none" autoComplete="email" keyboardType="email-address" textContentType="username" />
        <Field label="Password" value={password} onChangeText={setPassword} secureTextEntry autoComplete="password" textContentType="password" />
        {needCode && <Field label="Code from your authenticator app" value={code} onChangeText={setCode} keyboardType="number-pad" autoComplete="one-time-code" textContentType="oneTimeCode" maxLength={6} />}
        <Message text={err} />
        <Button title="Log in" onPress={go} busy={busy} disabled={!email || !password} />
        <Button title="Forgotten your password?" kind="plain" onPress={() => Linking.openURL('https://booksuite.net/forgot')} style={{ marginTop: 10 }} />
      </ScrollView>
    </KeyboardAvoidingView>
  );
}
