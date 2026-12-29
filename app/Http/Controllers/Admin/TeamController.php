<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Actions\ManageStaff;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Permission;
use App\Domain\Identity\Role;
use App\Domain\Locations\Models\Country;
use App\Domain\Safety\Models\CountrySafety;
use App\Domain\Safety\Models\SafetyContact;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TeamController
{
    public function index(): View
    {
        $contacts = SafetyContact::all()->keyBy('role');
        $moderators = User::permission(Permission::ModerateListings->value)->whereNull('suspended_at')->get();
        $filled = CountrySafety::all()->keyBy('country_id');

        return view('admin.team.index', [
            'contacts' => $contacts,
            // Whether each contact could actually open a report.
            'canAct' => $contacts->map(fn (SafetyContact $c) => $c->email !== null
                && $moderators->contains(fn (User $u) => strcasecmp($u->email, $c->email) === 0 && $u->hasEnabledTwoFactorAuthentication())),
            'staff' => User::role(array_map(fn (Role $r) => $r->value, [...ManageStaff::ASSIGNABLE, Role::SuperAdmin]))
                ->with('roles')->orderBy('name')->get(),
            'countries' => Country::orderBy('name')->get(),
            'incomplete' => Country::orderBy('name')->get()->filter(fn (Country $c) => collect(array_keys(CountrySafety::FIELDS))
                ->contains(fn (string $field) => blank($filled->get($c->id)?->getAttribute($field))))->pluck('name'),
        ]);
    }

    public function contacts(Request $request, RecordAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'contacts' => ['required', 'array:'.implode(',', array_keys(SafetyContact::ROLES))],
            'contacts.*.name' => ['nullable', 'string', 'max:100', 'required_with:contacts.*.phone,contacts.*.email'],
            'contacts.*.phone' => ['nullable', 'string', 'max:40'],
            'contacts.*.email' => ['nullable', 'email', 'max:255'],
        ], ['contacts.*.name.required_with' => 'Give a name for each contact you fill in.']);

        DB::transaction(function () use ($data, $audit) {
            foreach ($data['contacts'] as $role => $contact) {
                if (blank($contact['name'] ?? null)) {
                    SafetyContact::where('role', $role)->delete();

                    continue;
                }

                SafetyContact::updateOrCreate(['role' => $role], [
                    'name' => $contact['name'], 'phone' => $contact['phone'] ?? null, 'email' => $contact['email'] ?? null,
                ]);
            }
            $audit('safety.contacts_updated'); // names and numbers stay out of the log
        });

        return back()->with('status', 'Safety contacts saved.');
    }

    public function grant(Request $request, ManageStaff $staff): RedirectResponse
    {
        $data = $request->validate([
            'staff_email' => ['required', 'email'],
            'role' => ['required', Rule::enum(Role::class)->only(ManageStaff::ASSIGNABLE)],
        ]);
        $staff->grant($request->user(), $data['staff_email'], Role::from($data['role']));

        return back()->with('status', 'Access given. They must turn on two-factor authentication before using it.');
    }

    public function revoke(Request $request, User $user, string $role, ManageStaff $staff): RedirectResponse
    {
        $staff->revoke($request->user(), $user, Role::tryFrom($role) ?? abort(404));

        return back()->with('status', 'Access removed.');
    }

    public function country(Country $country): View
    {
        return view('admin.team.country', ['country' => $country, 'safety' => CountrySafety::find($country->id)]);
    }

    public function updateCountry(Request $request, Country $country, RecordAudit $audit): RedirectResponse
    {
        $data = $request->validate(array_map(fn () => ['nullable', 'string', 'max:500'], CountrySafety::FIELDS));
        CountrySafety::updateOrCreate(['country_id' => $country->id], $data);
        $audit('safety.country_updated', $country);

        return redirect()->route('admin.team.index')->with('status', 'Saved for '.$country->name.'.');
    }
}
