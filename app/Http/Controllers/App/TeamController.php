<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class TeamController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        return view('app.team', ['people' => $restaurant->users()->orderBy('name')->get()]);
    }

    /** Adds someone: existing users are added straight away; new people get a "set your password" email. */
    public function invite(Request $request, Restaurant $restaurant, Notifier $notify)
    {
        $d = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:190', 'role' => 'required|in:staff,manager,owner']);
        if ($d['role'] === 'owner' && ! $request->user()->can_($restaurant, 'owner')) {
            return back()->withErrors(['role' => 'Only an owner can add another owner.']);
        }
        $email = strtolower($d['email']);
        $max = $restaurant->limit('staff');
        if ($max !== null && $restaurant->users()->where('email', '!=', $email)->count() >= $max) {
            return back()->withErrors(['email' => 'Your plan includes ' . $max . ' logins. Move to Growth for unlimited staff logins.']);
        }
        $user = User::where('email', $email)->first();
        $new = ! $user;
        if ($new) {
            $user = User::create(['name' => $d['name'], 'email' => $email, 'password' => Str::random(40)]);
        }
        $restaurant->users()->syncWithoutDetaching([$user->id => ['role' => $d['role']]]);
        $link = $new
            ? route('password.reset', ['token' => Password::createToken($user), 'email' => $email])
            : route('login');
        $notify->mail($email, "You’ve been added to {$restaurant->name} on BookSuite", 'mail.invite', [
            'r' => $restaurant, 'by' => $request->user(), 'link' => $link, 'new' => $new, 'role' => $d['role'],
        ]);
        return back()->with('ok', $d['name'] . ' has been added. We’ve emailed them ' . ($new ? 'a link to set their password.' : 'to let them know.'));
    }

    public function role(Request $request, Restaurant $restaurant, User $user)
    {
        $role = $request->validate(['role' => 'required|in:staff,manager,owner'])['role'];
        if (($role === 'owner' || $user->roleAt($restaurant) === 'owner') && ! $request->user()->can_($restaurant, 'owner')) {
            return back()->withErrors(['role' => 'Only an owner can change owners.']);
        }
        if ($user->roleAt($restaurant) === 'owner' && $role !== 'owner' && $restaurant->users()->wherePivot('role', 'owner')->count() < 2) {
            return back()->withErrors(['role' => 'There must always be at least one owner.']);
        }
        $restaurant->users()->updateExistingPivot($user->id, ['role' => $role]);
        return back()->with('ok', $user->name . ' is now ' . ($role === 'owner' ? 'an owner' : 'a ' . $role) . '.');
    }

    public function remove(Request $request, Restaurant $restaurant, User $user)
    {
        if ($user->roleAt($restaurant) === 'owner' && ($restaurant->users()->wherePivot('role', 'owner')->count() < 2 || ! $request->user()->can_($restaurant, 'owner'))) {
            return back()->withErrors(['role' => 'You can’t remove the only owner.']);
        }
        $restaurant->users()->detach($user->id);
        return $user->id === $request->user()->id ? redirect()->route('app') : back()->with('ok', $user->name . ' has been removed.');
    }
}
