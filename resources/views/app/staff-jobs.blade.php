<datalist id="jobs">@foreach (array_merge(['Manager', 'General manager', 'Supervisor', 'Head chef', 'Chef', 'Kitchen porter', 'Server', 'Bar', 'Host', 'Barista', 'Runner'],
  $restaurant->allows('stays') ? ['Receptionist', 'Night porter', 'Reservations', 'Housekeeper', 'Head housekeeper', 'Maintenance'] : [],
  $restaurant->allows('leisure') ? ['Spa manager', 'Therapist', 'Senior therapist', 'Beauty therapist', 'Spa receptionist'] : []) as $j)<option value="{{ $j }}">@endforeach</datalist>
