// BookSuite colours: solid, no gradients.
export const C = {
  brand: '#5f6b50',
  brandDark: '#4b5640',
  ink: '#1f2420',
  muted: '#6b6f68',
  line: '#e4e0d6',
  bg: '#f8f5ef',
  card: '#ffffff',
  red: '#b3412e',
  amber: '#b7791f',
  blue: '#2f6690',
  green: '#3d7a4f',
};

export const statusColour: Record<string, string> = {
  pending: C.amber,
  awaiting_payment: C.amber,
  confirmed: C.blue,
  arrived: C.green,
  seated: C.green,
  completed: C.muted,
  cancelled: C.red,
  no_show: C.red,
  expired: C.muted,
  new: C.amber,
  preparing: C.blue,
  ready: C.green,
  done: C.muted,
};
