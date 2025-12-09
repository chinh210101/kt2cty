<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Note;
use Illuminate\Http\Request;

class NoteController extends Controller
{
    public function index()
    {
        $notes = Note::orderBy('created_at', 'desc')->get();
        
        return response()->json([
            'status' => true,
            'data' => $notes,
            'message' => 'Success'
        ]);
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'title' => 'required|string|max:255',
                'content' => 'nullable|string',
            ]);

            $note = Note::create([
                'title' => $request->title,
                'content' => $request->content,
            ]);

            return response()->json([
                'status' => true,
                'data' => $note,
                'message' => 'Note created successfully'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $note = Note::find($id);
            
            if (!$note) {
                return response()->json([
                    'status' => false,
                    'message' => 'Note not found'
                ], 404);
            }

            $request->validate([
                'title' => 'required|string|max:255',
                'content' => 'nullable|string',
            ]);

            $note->update([
                'title' => $request->title,
                'content' => $request->content,
            ]);

            return response()->json([
                'status' => true,
                'data' => $note,
                'message' => 'Note updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $note = Note::find($id);
            
            if (!$note) {
                return response()->json([
                    'status' => false,
                    'message' => 'Note not found'
                ], 404);
            }

            $note->delete();

            return response()->json([
                'status' => true,
                'message' => 'Note deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}