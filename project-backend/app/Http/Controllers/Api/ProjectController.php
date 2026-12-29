<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProjectController extends Controller
{
    // ១. បង្ហាញបញ្ជី Projects ដែល User ជាម្ចាស់, ជាសមាជិក Team របស់ Project, ឬជា Admin (Read - Index)
    public function index(Request $request)
    {
        // ១. ចាប់ផ្តើម Query ពី projects របស់ user ដែលកំពុង login
        $user = $request->user();
        $query = Project::query()
            ->with(['tasks', 'team:id,name,owner_id', 'user:id,name,email,role']);
        if ($user->role !== 'admin') {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('team', function ($teamQuery) use ($user) {
                        $teamQuery->where('owner_id', $user->id)
                            ->orWhereHas('members', function ($memberQuery) use ($user) {
                                $memberQuery->where('users.id', $user->id);
                            });
                    });
            });
        }

        // ២. Filter តាមពាក្យ search បើមានបញ្ជូនមក
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }
        // Filter តាម team_id បើមានបញ្ជូនមក
        if ($request->filled('team_id')) {
            $query->where('team_id', $request->team_id);
        }

        // ៣. Execute $query ជាមួយ paginate(10)
        $projects = $query->latest()->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $projects
        ], 200);
    }

    // ២. ២. បង្កើត Project ថ្មី (អាចភ្ជាប់ team_id ជាមួយ Team ដែល User ជាម្ចាស់ ឬជាសមាជិក)
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|string|in:pending,in_progress,completed',
            'team_id' => 'nullable|integer|exists:teams,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();
        $teamId = $request->team_id;

            if ($teamId) {
                $team = Team::find($teamId);
                if (!$team || !$this->canAccessTeam($user, $team)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'You do not have access to assign a project to this team.',
                    ], 403);
                }
            }
        

        // បង្កើត Project ដោយភ្ជាប់ user_id ជាមួយ User ដែលកំពុង Login
        $project = Project::create([
            'name' => $request->name,
            'description' => $request->description,
            'user_id' => $user->id,
            'team_id' => $teamId,
        ]);

        $project->load(['tasks', 'team:id,name,owner_id', 'user:id,name,email,role']);

        return response()->json([
            'success' => true,
            'message' => 'Project created successfully.',
            'data' => $project
        ], 201);
    }

    // ៣. បង្ហាញព័ត៌មានលម្អិតរបស់ Project (ម្ចាស់, សមាជិក Team, ឬ Admin)
    public function show(Request $request, Project $project)
    {
        // ពិនិត្យមើលថាតើ User មានសិទ្ធិមើល Project នេះឬអត់
        if (!$this->canViewProject($request->user(), $project)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this project.',
            ], 403);
        }

        $project->load(['tasks', 'team:id,name,owner_id', 'user:id,name,email,role']);

        return response()->json([
            'success' => true,
            'data' => $project,
        ], 200);
    }

    // ៤. កែប្រែ Project (ម្ចាស់ Project, Team Lead/Owner, ឬ Admin)
    public function update(Request $request, Project $project)
    {
        $user = $request->user();

        if (!$this->canManageProject($user, $project)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to update this project.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|string|in:pending,in_progress,completed',
            'team_id' => 'nullable|integer|exists:teams,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $payload = [];
        if ($request->has('name')) {
            $payload['name'] = $request->name;
        }
        if ($request->has('description')) {
            $payload['description'] = $request->description;
        }
        if ($request->has('team_id')) {
            if ($request->team_id !== null) {
                $team = Team::find($request->team_id);
                if (!$team || !$this->canAccessTeam($user, $team)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'You do not have access to move this project to the selected team.',
                    ], 403);
                }
            }
            $payload['team_id'] = $request->team_id;
        }

        if (!empty($payload)) {
            $project->update($payload);
        }

        $project->load(['tasks', 'team:id,name,owner_id', 'user:id,name,email,role']);

        return response()->json([
            'success' => true,
            'message' => 'Project updated successfully.',
            'data' => $project,
        ], 200);
    }

    // ៥. លុប Project (ម្ចាស់ Project, Team Owner, ឬ Admin)
   public function destroy(Request $request, Project $project)
    {
        $user = $request->user();

        //ពិនិត្យថា User បច្ចុប្បន្នជា Owner របស់ Team ដែល Project នេះស្ថិតនៅឬអត់។
        $isTeamOwner = $project->team && (int) $project->team->owner_id === (int) $user->id;

        //ពិនិត្យថា User ដែល Login ជាម្ចាស់ Project ដែរឬទេ។
        $isOwner = (int) $project->user_id === (int) $user->id;

        //ពិនិត្យសិទ្ធិលុប Project
        if (!$isOwner && !$isTeamOwner && $user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to delete this project.',
            ], 403);
        }

        $project->delete();

        return response()->json([
            'success' => true,
            'message' => 'Project deleted successfully!!',
        ], 200);
    }

    //canAccessTeam() – ពិនិត្យសិទ្ធិ Team
    private function canAccessTeam($user, Team $team): bool
    {
        if ($user->role === 'admin' || (int) $team->owner_id === (int) $user->id) {
            return true;
        }

        return $team->members()->where('users.id', $user->id)->exists();
    }

    //canViewProject() – ពិនិត្យសិទ្ធិមើល Project
    private function canViewProject($user, Project $project): bool
    {
        if ($user->role === 'admin' || (int) $project->user_id === (int) $user->id) {
            return true;
        }

        //ពិនិត្យថា Project មាន team_id ដែរឬទេ។
        if ($project->team_id) {
            $project->loadMissing('team');

            //បើមាន Team ID នោះបន្តទៅពិនិត្យ Team។
            if ($project->team) {
                return $this->canAccessTeam($user, $project->team);
            }
        }

        return false;
    }

    //canManageProject() – ពិនិត្យសិទ្ធិគ្រប់គ្រង Project
    private function canManageProject($user, Project $project): bool
    {
        if ($user->role === 'admin' || (int) $project->user_id === (int) $user->id) {
            return true;
        }

        //ពិនិត្យថា Project មាន Team ID ឬអត់។
        if ($project->team_id) {
            $project->loadMissing('team');
            $team = $project->team;
            //ពិនិត្យថា Team មានឬអត់
            if (!$team) {
                return false;
            }

            //ពិនិត្យ Team Owner
            if ((int) $team->owner_id === (int) $user->id) {
                return true;
            }

            //ពិនិត្យ Team Member(ស្វែងរក User ក្នុង Team Members។)
            $member = $team->members()->where('users.id', $user->id)->first();
            if ($member && in_array($member->pivot->role, ['lead', 'member'], true)) {
                return true;
            }
        }

        return false;
    }
}
