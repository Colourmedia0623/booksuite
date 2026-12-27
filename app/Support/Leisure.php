<?php

namespace App\Support;

use App\Models\Restaurant;

/**
 * The bookable areas of a venue that run on the calendar: the spa, golf, tennis, archery and so on.
 * Each has its own hours, staff, rooms and facilities, bookings and wording.
 */
class Leisure
{
    /** key => [name, one booking, bookings, a staff member, staff, rooms, facilities, default hours, example] */
    public const AREAS = [
        'spa' => ['Spa', 'treatment', 'treatments', 'therapist', 'Therapists', 'Treatment rooms', 'Facilities', ['08:00', '20:00'], 'Massages, facials, thermal suite', 'leaf'],
        'golf' => ['Golf', 'tee time', 'tee times', 'pro', 'Golf pros', 'Simulators & bays', 'Tees & courses', ['07:00', '18:00'], 'Tee times, lessons, simulators', 'flag'],
        'tennis' => ['Tennis & racket sports', 'court booking', 'court bookings', 'coach', 'Coaches', 'Indoor courts', 'Courts', ['07:00', '21:00'], 'Tennis, padel and squash courts, coaching', 'target'],
        'archery' => ['Archery & shooting', 'session', 'sessions', 'instructor', 'Instructors', 'Lanes', 'Ranges', ['09:00', '17:00'], 'Archery, clay shooting, air rifles', 'target'],
        'salon' => ['Hair & beauty', 'appointment', 'appointments', 'stylist', 'Stylists & therapists', 'Chairs & stations', 'Rooms', ['09:00', '18:00'], 'Haircuts, colour, barbering, nails, brows and lashes', 'scissors'],
        'wellness' => ['Wellness', 'session', 'sessions', 'teacher', 'Teachers & practitioners', 'Studios & rooms', 'Sauna, pools & spaces', ['07:00', '21:00'], 'Yoga, pilates, sauna, cold plunge and sound baths', 'heart'],
        'club' => ['Swimming pool, gym & classes', 'booking', 'bookings', 'instructor', 'Instructors', 'Studios', 'Pool & gym', ['06:30', '21:30'], 'Lane swims, family swims, swimming lessons, gym inductions and classes', 'heart'],
        'activities' => ['Activities', 'booking', 'bookings', 'guide', 'Guides & instructors', 'Rooms', 'Facilities', ['09:00', '18:00'], 'Fishing, bikes, guided walks, paddleboards', 'compass'],
    ];

    /** What a place within an area is called: a golf club has courses. */
    public const SITE = ['spa' => ['Building', 'e.g. Main spa'], 'golf' => ['Course', 'e.g. Championship course'], 'tennis' => ['Centre', 'e.g. Indoor centre'],
        'archery' => ['Ground', 'e.g. North field'], 'club' => ['Building', 'e.g. Leisure club'], 'salon' => ['Salon', 'e.g. High Street salon'], 'wellness' => ['Studio', 'e.g. Wellness studio'], 'activities' => ['Place', 'e.g. The lake']];

    /** Areas switched on for this venue (the spa unless set otherwise). */
    public static function enabled(Restaurant $r): array
    {
        $allowed = \App\Support\Modules::areas($r);
        $on = array_values(array_intersect(array_keys(self::AREAS), (array) ($r->setting('leisure_areas') ?: ['spa']), $allowed));
        return $on ?: [$allowed[0] ?? 'spa'];
    }

    /** Everything about one area, with its wording ready to use. */
    public static function area(Restaurant $r, ?string $key): array
    {
        $key = in_array($key, self::enabled($r), true) ? $key : self::enabled($r)[0];
        [$name, $one, $many, $staff1, $staff, $rooms, $fac, $hours, $eg, $icon] = self::AREAS[$key];
        return ['key' => $key, 'name' => $name, 'one' => $one, 'many' => $many, 'One' => ucfirst($one), 'Many' => ucfirst($many),
            'staff1' => $staff1, 'staff' => $staff, 'rooms' => $rooms, 'facilities' => $fac, 'eg' => $eg, 'icon' => $icon,
            'kinds' => ['staff' => $staff, 'room' => $rooms, 'facility' => $fac], 'hours' => self::hours($r, $key),
            'site' => self::SITE[$key][0], 'sites' => self::SITE[$key][0] . 's', 'siteEg' => self::SITE[$key][1]];
    }

    /** The area picked from the link, or the last one used, or the first. */
    public static function current(Restaurant $r): array
    {
        $q = request()->query('area');
        $key = is_string($q) && in_array($q, self::enabled($r), true) ? $q : session('leisure_area.' . $r->id);
        $a = self::area($r, $key);
        session(['leisure_area.' . $r->id => $a['key']]);
        return $a;
    }

    public static function hours(Restaurant $r, string $key): array
    {
        if ($key === 'spa') {
            return [$r->setting('spa_open') ?: '08:00', $r->setting('spa_close') ?: '20:00'];
        }
        $h = (array) ($r->setting('leisure_hours') ?: []);
        return [$h[$key][0] ?? self::AREAS[$key][7][0], $h[$key][1] ?? self::AREAS[$key][7][1]];
    }

    /** Whether guests pay online when they book this area (the venue takes card payments, and hasn't chosen pay on arrival). */
    public static function paysOnline(\App\Models\Restaurant $r, string $area): bool
    {
        return $r->takesOrderPayments() && ! in_array($area, (array) ($r->setting('leisure_arrival') ?: []), true);
    }
}
