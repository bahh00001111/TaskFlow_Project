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

    // ៣. បង្ហាញព័ត៌មានលម្អិតរបស់ Project ណាមួយ (Read - Show)
    public function show(Request $request, Project $project)
    {
        // ពិនិត្យមើលថាតើ Project នេះជារបស់ User ហ្នឹងមែន ឬអត់
        if ($project->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this project.'
            ], 403);
        }
        // បង្ហាញ tasks ទាំងអស់ដែលស្ថិតក្នុង Project នេះ
        $project->load('tasks');

        return response()->json([
            'success' => true,
            'data' => $project
        ], 200);
    }

    // ៤. កែប្រែ Project (Update)
    public function update(Request $request, Project $project)
    {
        // ពិនិត្យសិទ្ធិម្ចាស់ Project
        if ($project->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this project.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|string|in:pending,in_progress,completed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $project->update($request->only(['title', 'description', 'status']));

        return response()->json([
            'success' => true,
            'message' => 'Project updated successfully.',
            'data' => $project
        ], 200);
    }

    // ៥. លុប Project (Delete - Destroy)
    public function destroy(Request $request, Project $project)
    {
        // ពិនិត្យសិទ្ធិម្ចាស់ Project
        if ($project->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this project.'
            ], 403);
        }

        $project->delete();
        return response()->json([
            'success' => true,
            'message' => 'Project deleted successfully!!'
        ], 200);
    }
}
