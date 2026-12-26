import React, { useEffect, useRef } from 'react';
import { ActivityIndicator, Text, View } from 'react-native';
import { StatusBar } from 'expo-status-bar';
import * as Notifications from 'expo-notifications';
import { NavigationContainer, createNavigationContainerRef } from '@react-navigation/native';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { AuthProvider, useAuth } from './src/auth';
import { registerPush } from './src/push';
import { C } from './src/theme';
import Login from './src/screens/Login';
import Venues from './src/screens/Venues';
import Today from './src/screens/Today';
import Booking from './src/screens/Booking';
import AddBooking from './src/screens/AddBooking';
import Orders from './src/screens/Orders';
import More from './src/screens/More';
import Web from './src/screens/Web';

const Stack = createNativeStackNavigator();
const Tabs = createBottomTabNavigator();
export const navRef = createNavigationContainerRef<any>();

const header = { headerStyle: { backgroundColor: C.bg }, headerTintColor: C.ink, headerTitleStyle: { fontWeight: '800' as const }, headerShadowVisible: false };
const icon = (t: string) => ({ color }: { color: string }) => <Text style={{ color, fontSize: 18 }}>{t}</Text>;

function Home() {
  const { venue } = useAuth();
  const orders = venue?.modules.includes('fulfilment');
  return (
    <Tabs.Navigator screenOptions={{ ...header, tabBarActiveTintColor: C.brand, tabBarInactiveTintColor: C.muted, tabBarStyle: { backgroundColor: '#fff', borderTopColor: C.line }, tabBarLabelStyle: { fontSize: 12, fontWeight: '700' } }}>
      <Tabs.Screen name="Today" component={Today} options={{ title: venue?.name || 'Today', tabBarLabel: 'Bookings', tabBarIcon: icon('▦') }} />
      {orders && <Tabs.Screen name="Orders" component={Orders} options={{ tabBarIcon: icon('◉') }} />}
      <Tabs.Screen name="More" component={More} options={{ tabBarIcon: icon('☰') }} />
    </Tabs.Navigator>
  );
}

function Root() {
  const { ready, me, venue } = useAuth();
  const answered = useRef(false);

  // Phone alerts: register once signed in; tapping one opens the booking or the orders.
  useEffect(() => {
    if (me) registerPush().catch(() => {});
  }, [me?.user.id]);
  useEffect(() => {
    const open = (data: any) => {
      if (!navRef.isReady() || !data) return;
      if (data.type === 'booking' && data.id) navRef.navigate('Booking', { id: data.id });
      else if (data.type === 'order') navRef.navigate('Home', { screen: 'Orders' });
      else if (data.type === 'shop-order' && venue) navRef.navigate('Web', { title: 'Shop orders', to: `/app/${venue.slug}/shop-orders` });
      else if (data.type === 'enquiry' && venue) navRef.navigate('Web', { title: 'Enquiries', to: `/app/${venue.slug}/inbox` });
    };
    const sub = Notifications.addNotificationResponseReceivedListener((r) => open(r.notification.request.content.data));
    if (!answered.current && venue) {
      answered.current = true;
      const last = Notifications.getLastNotificationResponse();
      if (last) setTimeout(() => open(last.notification.request.content.data), 600);
    }
    return () => sub.remove();
  }, [venue?.slug]);

  if (!ready) return <View style={{ flex: 1, justifyContent: 'center', backgroundColor: C.bg }}><ActivityIndicator color={C.brand} /></View>;
  return (
    <Stack.Navigator screenOptions={header}>
      {!me ? (
        <Stack.Screen name="Login" component={Login} options={{ headerShown: false }} />
      ) : !venue ? (
        <Stack.Screen name="Venues" component={Venues} options={{ headerShown: false }} />
      ) : (
        <>
          <Stack.Screen name="Home" component={Home} options={{ headerShown: false }} />
          <Stack.Screen name="Booking" component={Booking} options={{ title: 'Booking' }} />
          <Stack.Screen name="AddBooking" component={AddBooking} options={{ title: 'New booking', presentation: 'modal' }} />
          <Stack.Screen name="Web" component={Web} />
        </>
      )}
    </Stack.Navigator>
  );
}

export default function App() {
  return (
    <SafeAreaProvider>
      <AuthProvider>
        <NavigationContainer ref={navRef}>
          <StatusBar style="dark" />
          <Root />
        </NavigationContainer>
      </AuthProvider>
    </SafeAreaProvider>
  );
}
