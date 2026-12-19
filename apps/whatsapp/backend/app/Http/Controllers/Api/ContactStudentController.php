<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademyStudent;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactStudentController extends Controller
{
    public function index(Contact $contact)
    {
        return response()->json([
            'success' => true,
            'data' => $contact->academyStudents()
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->orderBy('display_name')
                ->get(),
        ]);
    }

    public function store(Request $request, Contact $contact)
    {
        $validated = $this->validatePayload($request);
        $student = AcademyStudent::create(array_merge($validated, [
            'tenant_id' => $contact->tenant_id,
            'contact_id' => $contact->id,
            'display_name' => $this->displayName($validated),
            'status' => $validated['status'] ?? 'active',
            'guardian_name' => $validated['guardian_name'] ?? trim(($contact->name ?? '') . ' ' . ($contact->lastname ?? '')) ?: null,
            'guardian_phone' => $validated['guardian_phone'] ?? $contact->phone_e164 ?? $contact->wa_id,
        ]));

        return response()->json(['success' => true, 'data' => $student], 201);
    }

    public function update(Request $request, Contact $contact, AcademyStudent $student)
    {
        $this->abortIfWrongContact($contact, $student);
        $validated = $this->validatePayload($request, true);

        if (!isset($validated['display_name']) && (isset($validated['first_name']) || isset($validated['last_name']))) {
            $validated['display_name'] = $this->displayName(array_merge($student->toArray(), $validated));
        }

        $student->update($validated);

        return response()->json(['success' => true, 'data' => $student->fresh()]);
    }

    public function destroy(Contact $contact, AcademyStudent $student)
    {
        $this->abortIfWrongContact($contact, $student);
        $student->update(['status' => 'inactive']);

        return response()->json(['success' => true, 'data' => $student->fresh()]);
    }

    private function validatePayload(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required_without:display_name';

        return $request->validate([
            'first_name' => [$required, 'nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'display_name' => [$partial ? 'sometimes' : 'required_without:first_name', 'nullable', 'string', 'max:191'],
            'avatar_path' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date'],
            'age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'gender' => ['nullable', 'string', 'max:30'],
            'student_phone' => ['nullable', 'string', 'max:50'],
            'guardian_name' => ['nullable', 'string', 'max:191'],
            'guardian_phone' => ['nullable', 'string', 'max:50'],
            'emergency_contact_name' => ['nullable', 'string', 'max:191'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:50'],
            'medical_notes' => ['nullable', 'string'],
            'skill_level' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'paused'])],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function displayName(array $data): string
    {
        $display = trim((string) ($data['display_name'] ?? ''));
        if ($display !== '') {
            return $display;
        }

        return trim(implode(' ', array_filter([
            $data['first_name'] ?? '',
            $data['last_name'] ?? '',
        ]))) ?: 'Student';
    }

    private function abortIfWrongContact(Contact $contact, AcademyStudent $student): void
    {
        if ((int) $student->tenant_id !== (int) $contact->tenant_id || (int) $student->contact_id !== (int) $contact->id) {
            abort(404);
        }
    }
}
