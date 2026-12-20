<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

class TeamController extends Controller
{
    // ១. បង្ហាញ Teams ដែល User កំពុង login ជាម្ចាស់ ឬជាសមាជិក
     public function index(Request $request)
    {
        $user = $request->user();

        $teams = Team::query()
            ->where('owner_id', $user->id)
            ->orWhereHas('members', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->with(['owner:id,name,email,role', 'members:id,name,email,role'])
            ->withCount(['members', 'projects'])
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $teams,
        ], 200);
    }

    // ២. បង្កើត Team ថ្មី (ហើយដាក់អ្នកបង្កើតចូលជា lead ក្នុង teams_user ដោយស្វ័យប្រវត្តិ)
    public function store(Request $request){
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string'
        ]);

        if ($validator->fails()){
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();

        $team = Team::create([
            'name' =>$request->name,
            'description' => $request->description,
            'owner_id' => $user->id,
        ]);
        $team->members()->attach($user->id, [
            'role' => 'lead'
        ]);

        
        // បន្ថែម owner ចូលក្នុង teams_user ជា lead
        $team->load(['owner:id,name,email,role', 'members:id,name,email,role']);

        return response()->json([
            'success' => true,
            'message' => 'Team created successfully.',
            'data' => $team, 
        ]);
    }

}
