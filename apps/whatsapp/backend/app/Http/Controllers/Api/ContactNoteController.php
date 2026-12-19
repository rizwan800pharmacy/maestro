<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactNote;
use App\Services\CRM\ContactNoteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ContactNoteController extends Controller
{
    public function __construct(
        private readonly ContactNoteService $contactNoteService
    ) {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, string $contactId)
    {
        $this->authorize('viewAny', ContactNote::class);

        $perPage = (int) $request->query('per_page', 100);

        // Implement logic to retrieve and return contact notes with pagination
        $notes = ContactNote::query()
            ->with('agent:id,name,department_id')
            ->where('contact_id', $contactId)
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return $notes->through(function ($note) {
            return [
                'id'         => $note->id,
                'contact_id'=> $note->contact_id,
                'agent_id'  => $note->agent_id,
                'agent'     => $note->agent ? [
                    'id'        => $note->agent->id,
                    'name'      => $note->agent->name,
                    'department_id' => $note->agent->department_id,
                ] : null,
                'note'      => $note->note,
                'created_at'=> $note->created_at,
                'updated_at'=> $note->updated_at,
            ];
        });
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, string $contactId)
    {
        $this->authorize('create', ContactNote::class);

        $validatedData = $request->validate([
            'note' => 'required|string',
        ]);

        try {
            $note = $this->contactNoteService->addNote(
                (int) $contactId,
                (int) $request->user()->id,
                $validatedData['note']
            );
            //$note->loadMissing('agent:id,name,lastname,department_id');
            return $note;
        } catch (\Throwable $th) {
            Log::error('Error creating contact note: ' . $th->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to create contact note',
                // 'error' => $th->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $contactId, string $id)
    {
        try {
            $note = ContactNote::with(['agent:id,name,department_id'])->where('contact_id', $contactId)->findOrFail($id);
            $this->authorize('view', $note);
            return $note;
        } catch (\Throwable $th) {
            //throw $th;
            Log::error('Error retrieving contact note: ' . $th->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve contact note',
                // 'error' => $th->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $contactId, string $id)
    {
        $validatedData = $request->validate([
            'note' => 'required|string',
        ]);

        try {
            $note = ContactNote::where('contact_id', $contactId)->findOrFail($id);
            $this->authorize('update', $note);
            $note->update($validatedData);
            return $note;
        } catch (\Throwable $th) {
            Log::error('Error updating contact note: ' . $th->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update contact note',
                // 'error' => $th->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $contactId, string $id)
    {
        try {
            $note = ContactNote::where('contact_id', $contactId)->findOrFail($id);
            $this->authorize('delete', $note);
            $note->delete();
            return response()->json([
                'success' => true,
                'message' => 'Contact note deleted successfully'
            ]);
        } catch (\Throwable $th) {
            Log::error('Error deleting contact note: ' . $th->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete contact note',
                // 'error' => $th->getMessage()
            ], 500);
        }
    }
}
