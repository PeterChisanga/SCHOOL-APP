<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\School;
use App\Jobs\RegisterSchool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Exception;

class SchoolController extends Controller
{
    /** Fields a school's own admin may set on their school's profile. */
    private const PROFILE_FIELDS = ['name', 'address', 'email', 'motto', 'phone'];

    /**
     * Tenant guard: only the logged-in school's own admin may change it.
     * Answers 404 for any other school so other tenants' IDs aren't revealed.
     */
    private function authorizeOwnSchool(School $school): void
    {
        $user = Auth::user();

        abort_unless(
            $user->user_type === 'admin' && (int) $user->school_id === (int) $school->id,
            404
        );
    }

    public function create() {
        try {
            return view('schools.create');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Something went wrong while loading the school creation form.');
        }
    }

    public function store(Request $request) {
        // A user can only open a new school (tenant) while they don't belong
        // to one yet; platform admins never belong to a school. Checked before
        // the try below, whose catch-all would swallow the 403.
        if (Auth::user()->school_id !== null || Auth::user()->isSuperAdmin()) {
            abort(403);
        }

        try {
            $this->validate($request, [
                'name' => 'required|string|max:255',
                'address' => 'required|string|max:255',
            ]);

            $userId = Auth::id();

            // Only profile fields: billing fields (is_premium,
            // subscription_expires_at) are set by the platform, never by a school.
            $schoolData = $request->only(self::PROFILE_FIELDS);
            $schoolData['owner_id'] = $userId;

            $school = School::create($schoolData);

            $user = User::find($userId);
            $user->school_id = $school->id;
            $user->save();

            // Notify the admin that their school has been registered
            RegisterSchool::dispatch([
                'school_name' => $school->name,
                'admin_name' => $user->first_name . ' ' . $user->last_name,
                'admin_email' => $user->email,
                'admin_phone' => $user->phone_number,
            ]);

            return redirect()->route('admin.dashboard')
                ->with('success', 'School registered successfully!');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        } catch (Exception $e) {
            \Log::error('Error storing school: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to register school: ' . $e->getMessage())->withInput();
        }
    }

    public function show() {
        try {
            $schoolId = Auth::user()->school_id;
            $school = School::find($schoolId);
            $school->load('users');

            return view('schools.show', compact('school'));
        } catch (Exception $e) {
            \Log::error('Error showing school: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to load school details.');
        }
    }

    public function edit(School $school) {
        $this->authorizeOwnSchool($school);

        try {
            return view('schools.edit', compact('school'));
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Something went wrong while loading the school edit form.');
        }
    }

    // public function update(Request $request, School $school) {
    //     try {
    //         $this->validate($request, [
    //             'name' => 'required|string|max:255',
    //             'address' => 'required|string|max:255',
    //             'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
    //         ]);

    //         if ($request->hasFile('photo')) {
    //             // Delete old photo if exists
    //             if ($school->photo) {
    //                 \Storage::disk('public')->delete($school->photo);
    //             }

    //             // Store the new photo
    //             $photoPath = $request->file('photo')->store('school_logos', 'public');
    //             $school->photo = $photoPath;
    //         }

    //         $school->update($request->except('photo'));

    //         return redirect()->route('schools.show', $school->id)
    //             ->with('success', 'School updated successfully!');
    //     } catch (ValidationException $e) {
    //         return redirect()->back()->withErrors($e->validator)->withInput();
    //     } catch (Exception $e) {
    //         \Log::error('Error updating school: ' . $e->getMessage());
    //         return redirect()->back()->with('error', 'Failed to update school: ' . $e->getMessage())->withInput();
    //     }
    // }

    public function update(Request $request, School $school) {
        $this->authorizeOwnSchool($school);

        try {
            $this->validate($request, [
                'name' => 'required|string|max:255',
                'address' => 'required|string|max:255',
                'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);

            if ($request->hasFile('photo')) {
                // Delete old photo
                if ($school->photo) {
                    \Storage::disk('public')->delete($school->photo);
                    @unlink(public_path('storage/' . $school->photo)); // Delete from public too
                }

                // Store in storage/app/public (Laravel way)
                $photoPath = $request->file('photo')->store('school_logos', 'public');

                // ALSO COPY TO public/storage (Windows fix)
                $realPath = public_path('storage/' . $photoPath);
                \File::makeDirectory(dirname($realPath), 0755, true, true);
                copy(storage_path('app/public/' . $photoPath), $realPath);

                $school->photo = $photoPath;
            }

            $school->update($request->only(self::PROFILE_FIELDS));

            return redirect()->route('schools.show', $school->id)
                ->with('success', 'School updated successfully!');
        } catch (\Exception $e) {
            \Log::error('School update error: ' . $e->getMessage());
            return back()->with('error', 'Failed: ' . $e->getMessage());
        }
    }

    // No destroy(): deleting a school removes a whole tenant (its users cascade
    // with it), so it is a platform action, not something a school can do.
}
