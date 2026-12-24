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
        ],201 );
    }

     // ៣. មើលព័ត៌មានលម្អិតរបស់ Team (ទាល់តែជា owner ឬ member ឬ admin)
    public function show(Request $request, Team $team)
    {
        $user = $request->user();

        $isMember = $team->members()->where('users.id', $user->id)->exists();
        if ($team->owner_id !== $user->id && !$isMember && $user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this team.',
            ], 403);
        }

        $team->load([
            'owner:id,name,email,role',
            'members:id,name,email,role',
            'projects:id,name,description,user_id,team_id,created_at',
        ]);

        return response()->json([
            'success' => true,
            'data' => $team,
        ], 200);
    }

    // ៤. បន្ថែមសមាជិកចូល Team (បានតែ Team owner ឬ admin)
    public function addMember(Request $request, Team $team)
    {
        $user = $request->user();

        if ($team->owner_id !== $user->id && $user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Only the team owner or admin can add members.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'role' => 'nullable|string|in:lead,member',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $memberRole = $request->role ?? 'member';

        $team->members()->syncWithoutDetaching([
            $request->user_id => ['role' => $memberRole],
        ]);

        $team->load('members:id,name,email,role');

        return response()->json([
            'success' => true,
            'message' => 'Member added to team successfully.',
            'data' => $team->members,
        ], 200);
    }

    // ៥. ដកសមាជិកចេញពី Team (មិនអាចដក owner ចេញបានទេ)
    public function removeMember(Request $request, Team $team, User $member)
    {
        $user = $request->user();

        if ($team->owner_id !== $user->id && $user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Only the team owner or admin can remove members.',
            ], 403);
        }

        if ((int) $member->id === (int) $team->owner_id) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot remove the team owner.',
            ], 422);
        }

        $team->members()->detach($member->id);

        return response()->json([
            'success' => true,
            'message' => 'Member removed from team successfully.',
        ], 200);
    }

}
